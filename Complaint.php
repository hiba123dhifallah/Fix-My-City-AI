<?php
declare(strict_types=1);

final class Complaint extends Model
{
    protected static string $table = 'complaints';
    protected static array $fillable = [
        'reference', 'user_id', 'category_id', 'department_id', 'agent_id', 'title', 'description',
        'photo', 'location', 'latitude', 'longitude', 'status', 'priority', 'resolved_at',
    ];

    private const SELECT = 'c.*, cat.name AS category_name, cat.icon AS category_icon, cat.color AS category_color,
        d.name AS department_name, u.full_name AS citizen_name, u.email AS citizen_email, u.phone AS citizen_phone,
        a.full_name AS agent_name';

    private const JOINS = 'FROM complaints c
        JOIN categories cat ON cat.id = c.category_id
        JOIN users u ON u.id = c.user_id
        LEFT JOIN departments d ON d.id = c.department_id
        LEFT JOIN users a ON a.id = c.agent_id';

    /** Crée une réclamation avec sa référence et sa première entrée d'historique. */
    public static function submit(array $data, int $userId): array
    {
        return static::transaction(static function () use ($data, $userId) {
            $data['reference'] = static::nextReference('REC');
            $data['user_id'] = $userId;
            $data['status'] = 'pending';
            $id = static::create($data);
            static::addHistory($id, $userId, null, 'pending', 'Réclamation créée');
            return ['id' => $id, 'reference' => $data['reference']];
        });
    }

    public static function findDetailed(int $id): ?array
    {
        return static::fetchOne('SELECT ' . self::SELECT . ' ' . self::JOINS . ' WHERE c.id = ?', [$id]);
    }

    /** Filtres communs (statut, catégorie, recherche texte). */
    private static function filterSql(array $filters, array &$where, array &$params): void
    {
        if (!empty($filters['status'])) {
            $where[] = 'c.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['category'])) {
            $where[] = 'c.category_id = ?';
            $params[] = (int) $filters['category'];
        }
        if (!empty($filters['department'])) {
            $where[] = 'c.department_id = ?';
            $params[] = (int) $filters['department'];
        }
        if (!empty($filters['priority'])) {
            $where[] = 'c.priority = ?';
            $params[] = $filters['priority'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(c.title LIKE ? OR c.reference LIKE ? OR c.location LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like, $like);
        }
    }

    public static function paginateForUser(int $userId, array $filters, int $page): array
    {
        $where = ['c.user_id = ?'];
        $params = [$userId];
        static::filterSql($filters, $where, $params);
        return static::paginate(self::SELECT, self::JOINS . ' WHERE ' . implode(' AND ', $where), $params, $page, 'c.created_at DESC');
    }

    /**
     * Réclamations visibles par un agent : celles de son service, celles qui lui
     * sont affectées et celles non encore orientées (file de tri commune).
     */
    public static function paginateForAgent(array $agent, array $filters, int $page): array
    {
        $where = [];
        $params = [];
        if (($agent['role'] ?? '') !== 'admin') {
            $where[] = '(c.agent_id = ? OR c.department_id = ? OR (c.department_id IS NULL AND c.agent_id IS NULL))';
            $params[] = (int) $agent['id'];
            $params[] = (int) ($agent['department_id'] ?? 0);
        }
        if (!empty($filters['mine'])) {
            $where[] = 'c.agent_id = ?';
            $params[] = (int) $agent['id'];
        }
        static::filterSql($filters, $where, $params);
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $order = "FIELD(c.priority, 'urgent','high','normal','low'), c.created_at DESC";
        return static::paginate(self::SELECT, self::JOINS . $whereSql, $params, $page, $order);
    }

    public static function paginateAll(array $filters, int $page): array
    {
        $where = ['1=1'];
        $params = [];
        static::filterSql($filters, $where, $params);
        if (!empty($filters['agent'])) {
            $where[] = $filters['agent'] === 'none' ? 'c.agent_id IS NULL' : 'c.agent_id = ?';
            if ($filters['agent'] !== 'none') {
                $params[] = (int) $filters['agent'];
            }
        }
        return static::paginate(self::SELECT, self::JOINS . ' WHERE ' . implode(' AND ', $where), $params, $page, 'c.created_at DESC');
    }

    /** Consultation : même périmètre que la liste de l'agent. */
    public static function agentCanView(array $complaint, array $user): bool
    {
        if ($user['role'] === 'admin') {
            return true;
        }
        if ($user['role'] !== 'agent') {
            return false;
        }
        return (int) $complaint['agent_id'] === (int) $user['id']
            || ($complaint['department_id'] !== null && (int) $complaint['department_id'] === (int) ($user['department_id'] ?? 0))
            || ($complaint['department_id'] === null && $complaint['agent_id'] === null);
    }

    /**
     * Modification : une réclamation affectée à un agent n'est modifiable que par
     * lui (ou un administrateur) ; sinon par les agents du service concerné,
     * ou par tout agent si elle n'est pas encore orientée.
     */
    public static function agentCanManage(array $complaint, array $user): bool
    {
        if ($user['role'] === 'admin') {
            return true;
        }
        if ($user['role'] !== 'agent') {
            return false;
        }
        $agentId = (int) $user['id'];
        if ($complaint['agent_id'] !== null) {
            return (int) $complaint['agent_id'] === $agentId;
        }
        return $complaint['department_id'] === null
            || (int) $complaint['department_id'] === (int) ($user['department_id'] ?? 0);
    }

    /** Change le statut et journalise l'opération dans l'historique. */
    public static function changeStatus(int $id, string $oldStatus, string $newStatus, int $userId, ?string $note = null): void
    {
        static::transaction(static function () use ($id, $oldStatus, $newStatus, $userId, $note) {
            static::execute(
                'UPDATE complaints SET status = ?, resolved_at = ' . ($newStatus === 'resolved' ? 'NOW()' : 'NULL') . ' WHERE id = ?',
                [$newStatus, $id]
            );
            static::addHistory($id, $userId, $oldStatus, $newStatus, $note);
        });
    }

    public static function addHistory(int $complaintId, ?int $userId, ?string $old, string $new, ?string $note = null): void
    {
        static::execute(
            'INSERT INTO complaint_history (complaint_id, user_id, old_status, new_status, note) VALUES (?, ?, ?, ?, ?)',
            [$complaintId, $userId, $old, $new, $note]
        );
    }

    public static function history(int $complaintId): array
    {
        return static::fetchAll(
            'SELECT h.*, u.full_name, u.role FROM complaint_history h
             LEFT JOIN users u ON u.id = h.user_id
             WHERE h.complaint_id = ? ORDER BY h.created_at ASC, h.id ASC',
            [$complaintId]
        );
    }

    /** Statistiques d'un citoyen pour son tableau de bord. */
    public static function statsForUser(int $userId): array
    {
        $row = static::fetchOne(
            "SELECT COUNT(*) AS total,
                SUM(status = 'pending') AS pending,
                SUM(status IN ('analysis','accepted','in_progress')) AS in_progress,
                SUM(status = 'resolved') AS resolved
             FROM complaints WHERE user_id = ?",
            [$userId]
        );
        return array_map('intval', $row ?? []);
    }

    public static function statsForAgent(array $agent): array
    {
        $row = static::fetchOne(
            "SELECT COUNT(*) AS received,
                SUM(status IN ('pending','analysis','accepted')) AS to_process,
                SUM(status = 'in_progress') AS in_progress,
                SUM(status = 'resolved') AS resolved,
                SUM(agent_id = ?) AS mine
             FROM complaints
             WHERE agent_id = ? OR department_id = ? OR (department_id IS NULL AND agent_id IS NULL)",
            [(int) $agent['id'], (int) $agent['id'], (int) ($agent['department_id'] ?? 0)]
        );
        return array_map('intval', $row ?? []);
    }

    public static function countByStatus(): array
    {
        $rows = static::fetchAll('SELECT status, COUNT(*) AS total FROM complaints GROUP BY status');
        $result = array_fill_keys(array_keys(status_map('complaint')), 0);
        foreach ($rows as $row) {
            $result[$row['status']] = (int) $row['total'];
        }
        return $result;
    }

    public static function countByCategory(): array
    {
        return static::fetchAll(
            'SELECT cat.name, cat.color, COUNT(c.id) AS total
             FROM categories cat LEFT JOIN complaints c ON c.category_id = cat.id
             GROUP BY cat.id, cat.name, cat.color ORDER BY total DESC'
        );
    }

    /** Nombre de réclamations créées / résolues par mois sur les N derniers mois. */
    public static function monthlyCounts(int $months = 6): array
    {
        $rows = static::fetchAll(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS created, SUM(status = 'resolved') AS resolved
             FROM complaints WHERE created_at >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL ? MONTH)
             GROUP BY ym",
            [$months - 1]
        );
        $indexed = array_column($rows, null, 'ym');
        $result = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $ym = date('Y-m', strtotime(date('Y-m-01') . " -$i month"));
            $result[] = [
                'label'    => FR_MONTHS_SHORT[(int) substr($ym, 5, 2) - 1],
                'created'  => (int) ($indexed[$ym]['created'] ?? 0),
                'resolved' => (int) ($indexed[$ym]['resolved'] ?? 0),
            ];
        }
        return $result;
    }

    public static function averageResolutionDays(): ?float
    {
        $value = static::fetchValue("SELECT AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) / 24 FROM complaints WHERE status = 'resolved' AND resolved_at IS NOT NULL");
        return $value !== null && $value !== false ? round((float) $value, 1) : null;
    }

    public static function latest(int $limit = 5, ?array $agent = null): array
    {
        $where = '';
        $params = [];
        if ($agent !== null && $agent['role'] === 'agent') {
            $where = 'WHERE c.agent_id = ? OR c.department_id = ? OR (c.department_id IS NULL AND c.agent_id IS NULL)';
            $params = [(int) $agent['id'], (int) ($agent['department_id'] ?? 0)];
        }
        return static::fetchAll('SELECT ' . self::SELECT . ' ' . self::JOINS . " $where ORDER BY c.created_at DESC LIMIT " . (int) $limit, $params);
    }

    public static function latestForUser(int $userId, int $limit = 5): array
    {
        return static::fetchAll('SELECT ' . self::SELECT . ' ' . self::JOINS . ' WHERE c.user_id = ? ORDER BY c.updated_at DESC LIMIT ' . (int) $limit, [$userId]);
    }

    /** Agenda agent : réclamations acceptées ou en cours qui lui sont affectées. */
    public static function activeForAgent(int $agentId): array
    {
        return static::fetchAll(
            'SELECT ' . self::SELECT . ' ' . self::JOINS . " WHERE c.agent_id = ? AND c.status IN ('accepted','in_progress') ORDER BY c.updated_at DESC",
            [$agentId]
        );
    }

    /** Export CSV (administration). */
    public static function exportRows(): array
    {
        return static::fetchAll('SELECT ' . self::SELECT . ' ' . self::JOINS . ' ORDER BY c.created_at DESC');
    }
}
