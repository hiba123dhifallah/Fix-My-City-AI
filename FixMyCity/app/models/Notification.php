<?php
declare(strict_types=1);

final class Notification extends Model
{
    protected static string $table = 'notifications';
    protected static array $fillable = ['user_id', 'type', 'title', 'message', 'link', 'is_read'];

    public static function latestForUser(int $userId, int $limit = 6): array
    {
        return static::fetchAll(
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . (int) $limit,
            [$userId]
        );
    }

    public static function unreadCount(int $userId): int
    {
        return (int) static::fetchValue('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
    }

    public static function paginateForUser(int $userId, int $page, bool $unreadOnly = false): array
    {
        $where = 'WHERE user_id = ?' . ($unreadOnly ? ' AND is_read = 0' : '');
        return static::paginate('*', "FROM notifications $where", [$userId], $page, 'created_at DESC, id DESC', 15);
    }

    /** Marque une notification comme lue (uniquement si elle appartient à l'utilisateur). */
    public static function markRead(int $id, int $userId): ?array
    {
        $notification = static::fetchOne('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [$id, $userId]);
        if ($notification !== null) {
            static::execute('UPDATE notifications SET is_read = 1 WHERE id = ?', [$id]);
        }
        return $notification;
    }

    public static function markAllRead(int $userId): void
    {
        static::execute('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$userId]);
    }

    /** Envoie la même notification à plusieurs utilisateurs. */
    public static function notifyMany(array $userIds, string $title, string $message, ?string $link = null, string $type = 'info'): void
    {
        foreach (array_unique($userIds) as $userId) {
            notify((int) $userId, $title, $message, $link, $type);
        }
    }
}
