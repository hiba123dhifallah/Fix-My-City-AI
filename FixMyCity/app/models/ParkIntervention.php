<?php
declare(strict_types=1);

/** Signalements et interventions dans les parcs et jardins. */
final class ParkIntervention extends Model
{
    protected static string $table = 'park_interventions';
    protected static array $fillable = [
        'reference', 'user_id', 'team_id', 'agent_id', 'issue_type', 'title', 'description', 'park_name',
        'location', 'latitude', 'longitude', 'photo', 'after_photo', 'status', 'scheduled_date', 'report', 'completed_at',
    ];

    private const SELECT = 'p.*, u.full_name AS citizen_name, u.phone AS citizen_phone, t.name AS team_name, a.full_name AS agent_name';
    private const JOINS = 'FROM park_interventions p
        JOIN users u ON u.id = p.user_id
        LEFT JOIN intervention_teams t ON t.id = p.team_id
        LEFT JOIN users a ON a.id = p.agent_id';

    public static function submit(array $data, int $userId): array
    {
        return static::transaction(static function () use ($data, $userId) {
            $data['reference'] = static::nextReference('PAR');
            $data['user_id'] = $userId;
            $data['status'] = 'pending';
            $id = static::create($data);
            static::addUpdate($id, $userId, 'pending', 'Signalement créé');
            return ['id' => $id, 'reference' => $data['reference']];
        });
    }

    public static function findDetailed(int $id): ?array
    {
        return static::fetchOne('SELECT ' . self::SELECT . ' ' . self::JOINS . ' WHERE p.id = ?', [$id]);
    }

    public static function forUser(int $userId): array
    {
        return static::fetchAll('SELECT ' . self::SELECT . ' ' . self::JOINS . ' WHERE p.user_id = ? ORDER BY p.created_at DESC', [$userId]);
    }

    public static function paginateAll(array $filters, int $page): array
    {
        $where = ['1=1'];
        $params = [];
        foreach (['status' => 'p.status', 'issue_type' => 'p.issue_type'] as $key => $column) {
            if (!empty($filters[$key])) {
                $where[] = "$column = ?";
                $params[] = $filters[$key];
            }
        }
        if (!empty($filters['team'])) {
            $where[] = 'p.team_id = ?';
            $params[] = (int) $filters['team'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(p.title LIKE ? OR p.park_name LIKE ? OR p.reference LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like, $like);
        }
        $order = "FIELD(p.status, 'pending','validated','scheduled','in_progress','completed','rejected'), p.created_at DESC";
        return static::paginate(self::SELECT, self::JOINS . ' WHERE ' . implode(' AND ', $where), $params, $page, $order);
    }

    /**
     * Un agent peut gérer une intervention non attribuée (il en devient responsable)
     * ou une intervention qui lui est attribuée / dont il dirige l'équipe.
     */
    public static function agentCanManage(array $intervention, array $user): bool
    {
        if ($user['role'] === 'admin') {
            return true;
        }
        if ($user['role'] !== 'agent') {
            return false;
        }
        if ($intervention['agent_id'] === null || (int) $intervention['agent_id'] === (int) $user['id']) {
            return true;
        }
        if ($intervention['team_id'] !== null) {
            $leader = static::fetchValue('SELECT leader_id FROM intervention_teams WHERE id = ?', [(int) $intervention['team_id']]);
            return (int) $leader === (int) $user['id'];
        }
        return false;
    }

    public static function addUpdate(int $interventionId, ?int $userId, string $status, ?string $note = null, ?string $photo = null): void
    {
        static::execute(
            'INSERT INTO intervention_updates (intervention_id, user_id, status, note, photo) VALUES (?, ?, ?, ?, ?)',
            [$interventionId, $userId, $status, $note, $photo]
        );
    }

    public static function updates(int $interventionId): array
    {
        return static::fetchAll(
            'SELECT iu.*, u.full_name, u.role FROM intervention_updates iu
             LEFT JOIN users u ON u.id = iu.user_id
             WHERE iu.intervention_id = ? ORDER BY iu.created_at ASC, iu.id ASC',
            [$interventionId]
        );
    }

    /** Interventions programmées ou en cours (agenda). */
    public static function agenda(?int $agentId = null): array
    {
        $where = "p.status IN ('validated','scheduled','in_progress')";
        $params = [];
        if ($agentId !== null) {
            $where .= ' AND (p.agent_id = ? OR t.leader_id = ?)';
            $params = [$agentId, $agentId];
        }
        return static::fetchAll(
            'SELECT ' . self::SELECT . ' ' . self::JOINS . " WHERE $where ORDER BY p.scheduled_date IS NULL, p.scheduled_date ASC",
            $params
        );
    }

    public static function countByStatus(): array
    {
        $rows = static::fetchAll('SELECT status, COUNT(*) AS total FROM park_interventions GROUP BY status');
        $result = array_fill_keys(array_keys(status_map('park')), 0);
        foreach ($rows as $row) {
            $result[$row['status']] = (int) $row['total'];
        }
        return $result;
    }

    public static function countCompleted(): int
    {
        return static::count("status = 'completed'");
    }
}
