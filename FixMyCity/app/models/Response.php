<?php
declare(strict_types=1);

/** Réponses des agents aux réclamations. */
final class Response extends Model
{
    protected static string $table = 'responses';
    protected static array $fillable = ['complaint_id', 'user_id', 'message'];

    public static function forComplaint(int $complaintId): array
    {
        return static::fetchAll(
            'SELECT r.*, u.full_name, u.role FROM responses r
             LEFT JOIN users u ON u.id = r.user_id
             WHERE r.complaint_id = ? ORDER BY r.created_at ASC',
            [$complaintId]
        );
    }

    public static function paginateByAgent(int $agentId, int $page, string $q = ''): array
    {
        $where = 'r.user_id = ?';
        $params = [$agentId];
        if ($q !== '') {
            $where .= ' AND (r.message LIKE ? OR c.reference LIKE ? OR c.title LIKE ?)';
            $like = "%$q%";
            array_push($params, $like, $like, $like);
        }
        return static::paginate(
            'r.*, c.reference, c.title AS complaint_title, c.status AS complaint_status, c.id AS complaint_id',
            "FROM responses r JOIN complaints c ON c.id = r.complaint_id WHERE $where",
            $params,
            $page,
            'r.created_at DESC'
        );
    }
}
