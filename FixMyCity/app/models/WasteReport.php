<?php
declare(strict_types=1);

/** Signalements de déchets (dépôts sauvages, poubelles débordantes...). */
final class WasteReport extends Model
{
    protected static string $table = 'waste_reports';
    protected static array $fillable = [
        'reference', 'user_id', 'waste_category_id', 'report_type', 'description', 'photo',
        'location', 'latitude', 'longitude', 'status', 'agent_id', 'agent_note',
    ];

    private const SELECT = 'w.*, u.full_name AS citizen_name, wc.name AS category_name, a.full_name AS agent_name';
    private const JOINS = 'FROM waste_reports w
        JOIN users u ON u.id = w.user_id
        LEFT JOIN waste_categories wc ON wc.id = w.waste_category_id
        LEFT JOIN users a ON a.id = w.agent_id';

    public static function submit(array $data, int $userId): string
    {
        return static::transaction(static function () use ($data, $userId) {
            $data['reference'] = static::nextReference('DEC');
            $data['user_id'] = $userId;
            $data['status'] = 'pending';
            static::create($data);
            return $data['reference'];
        });
    }

    public static function forUser(int $userId): array
    {
        return static::fetchAll('SELECT ' . self::SELECT . ' ' . self::JOINS . ' WHERE w.user_id = ? ORDER BY w.created_at DESC', [$userId]);
    }

    public static function findDetailed(int $id): ?array
    {
        return static::fetchOne('SELECT ' . self::SELECT . ' ' . self::JOINS . ' WHERE w.id = ?', [$id]);
    }

    public static function paginateAll(array $filters, int $page): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['status'])) {
            $where[] = 'w.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['type'])) {
            $where[] = 'w.report_type = ?';
            $params[] = $filters['type'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(w.reference LIKE ? OR w.location LIKE ? OR w.description LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like, $like);
        }
        $order = "FIELD(w.status, 'pending','in_progress','resolved','rejected'), w.created_at DESC";
        return static::paginate(self::SELECT, self::JOINS . ' WHERE ' . implode(' AND ', $where), $params, $page, $order);
    }

    /** Signalement libre ou déjà pris en charge par cet agent. */
    public static function agentCanManage(array $report, array $user): bool
    {
        return $user['role'] === 'admin'
            || ($user['role'] === 'agent' && ($report['agent_id'] === null || (int) $report['agent_id'] === (int) $user['id']));
    }

    public static function countByStatus(): array
    {
        $rows = static::fetchAll('SELECT status, COUNT(*) AS total FROM waste_reports GROUP BY status');
        $result = array_fill_keys(array_keys(status_map('waste')), 0);
        foreach ($rows as $row) {
            $result[$row['status']] = (int) $row['total'];
        }
        return $result;
    }
}
