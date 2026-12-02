<?php
declare(strict_types=1);

/** Journal des activités de la plateforme (consultable par l'administrateur). */
final class ActivityLog extends Model
{
    protected static string $table = 'activity_logs';
    protected static array $fillable = ['user_id', 'action', 'details', 'ip_address'];

    public static function paginateLatest(int $page, string $q = ''): array
    {
        $where = '1=1';
        $params = [];
        if ($q !== '') {
            $where = '(l.action LIKE ? OR l.details LIKE ? OR u.full_name LIKE ?)';
            $params = ["%$q%", "%$q%", "%$q%"];
        }
        return static::paginate(
            'l.*, u.full_name, u.role',
            "FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id WHERE $where",
            $params,
            $page,
            'l.created_at DESC, l.id DESC',
            15
        );
    }

    public static function latest(int $limit = 8): array
    {
        return static::fetchAll(
            'SELECT l.*, u.full_name FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.created_at DESC, l.id DESC LIMIT ' . (int) $limit
        );
    }
}
