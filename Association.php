<?php
declare(strict_types=1);

/** Associations locales et leurs activités publiées. */
final class Association extends Model
{
    protected static string $table = 'associations';
    protected static array $fillable = [
        'user_id', 'name', 'logo', 'description', 'domain', 'address', 'phone', 'email',
        'founded_date', 'status', 'rejection_reason', 'validated_at',
    ];

    public static function paginateApproved(string $q, string $domain, int $page): array
    {
        $where = ["a.status = 'approved'"];
        $params = [];
        if ($q !== '') {
            $where[] = '(a.name LIKE ? OR a.description LIKE ?)';
            array_push($params, "%$q%", "%$q%");
        }
        if ($domain !== '') {
            $where[] = 'a.domain = ?';
            $params[] = $domain;
        }
        $select = "a.*, (SELECT COUNT(*) FROM donation_campaigns dc WHERE dc.association_id = a.id AND dc.status = 'active') AS active_campaigns";
        return static::paginate($select, 'FROM associations a WHERE ' . implode(' AND ', $where), $params, $page, 'a.name ASC', 9);
    }

    public static function domains(): array
    {
        return array_column(static::fetchAll("SELECT DISTINCT domain FROM associations WHERE status = 'approved' ORDER BY domain"), 'domain');
    }

    public static function findDetailed(int $id): ?array
    {
        return static::fetchOne(
            'SELECT a.*, u.full_name AS manager_name FROM associations a JOIN users u ON u.id = a.user_id WHERE a.id = ?',
            [$id]
        );
    }

    public static function findByUser(int $userId): ?array
    {
        return static::fetchOne('SELECT * FROM associations WHERE user_id = ?', [$userId]);
    }

    public static function approvedOptions(): array
    {
        return static::fetchAll("SELECT id, name FROM associations WHERE status = 'approved' ORDER BY name");
    }

    public static function nameExists(string $name, ?int $exceptId = null): bool
    {
        return (int) static::fetchValue('SELECT COUNT(*) FROM associations WHERE name = ? AND id <> ?', [$name, $exceptId ?? 0]) > 0;
    }

    public static function paginateAdmin(array $filters, int $page): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['status'])) {
            $where[] = 'a.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(a.name LIKE ? OR a.email LIKE ? OR u.full_name LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like, $like);
        }
        return static::paginate(
            'a.*, u.full_name AS manager_name, u.email AS manager_email',
            'FROM associations a JOIN users u ON u.id = a.user_id WHERE ' . implode(' AND ', $where),
            $params,
            $page,
            "FIELD(a.status, 'pending','approved','suspended','rejected'), a.created_at DESC"
        );
    }

    // --- Activités ---------------------------------------------------------

    public static function activities(int $associationId, int $limit = 20): array
    {
        return static::fetchAll(
            'SELECT * FROM association_activities WHERE association_id = ? ORDER BY COALESCE(activity_date, created_at) DESC LIMIT ' . (int) $limit,
            [$associationId]
        );
    }

    public static function addActivity(int $associationId, array $data): void
    {
        static::execute(
            'INSERT INTO association_activities (association_id, title, description, activity_date, location) VALUES (?, ?, ?, ?, ?)',
            [$associationId, $data['title'], $data['description'], $data['activity_date'], $data['location']]
        );
    }

    public static function findActivity(int $id): ?array
    {
        return static::fetchOne('SELECT * FROM association_activities WHERE id = ?', [$id]);
    }

    public static function deleteActivity(int $id): void
    {
        static::execute('DELETE FROM association_activities WHERE id = ?', [$id]);
    }

    public static function countByStatus(): array
    {
        $rows = static::fetchAll('SELECT status, COUNT(*) AS total FROM associations GROUP BY status');
        $result = array_fill_keys(array_keys(status_map('association')), 0);
        foreach ($rows as $row) {
            $result[$row['status']] = (int) $row['total'];
        }
        return $result;
    }
}
