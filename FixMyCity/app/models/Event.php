<?php
declare(strict_types=1);

final class Event extends Model
{
    protected static string $table = 'events';
    protected static array $fillable = [
        'title', 'description', 'image', 'category', 'event_date', 'event_time', 'end_time', 'location',
        'capacity', 'available_seats', 'organizer', 'association_id', 'created_by', 'requires_approval', 'status',
    ];

    /** Événements publiés (à venir par défaut), avec filtres. */
    public static function paginatePublic(array $filters, int $page, int $perPage = 9): array
    {
        $where = ["e.status IN ('published','completed')"];
        $params = [];
        if (($filters['when'] ?? 'upcoming') === 'past') {
            $where[] = 'e.event_date < CURDATE()';
            $order = 'e.event_date DESC';
        } else {
            $where[] = 'e.event_date >= CURDATE()';
            $order = 'e.event_date ASC, e.event_time ASC';
        }
        if (!empty($filters['category'])) {
            $where[] = 'e.category = ?';
            $params[] = $filters['category'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(e.title LIKE ? OR e.location LIKE ? OR e.organizer LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like, $like);
        }
        return static::paginate('e.*', 'FROM events e WHERE ' . implode(' AND ', $where), $params, $page, $order, $perPage);
    }

    public static function paginateAdmin(array $filters, int $page): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['status'])) {
            $where[] = 'e.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(e.title LIKE ? OR e.location LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like);
        }
        $select = "e.*, (SELECT COUNT(*) FROM event_reservations r WHERE r.event_id = e.id AND r.status = 'pending') AS pending_count";
        return static::paginate($select, 'FROM events e WHERE ' . implode(' AND ', $where), $params, $page, 'e.event_date DESC');
    }

    public static function findDetailed(int $id): ?array
    {
        return static::fetchOne(
            'SELECT e.*, a.name AS association_name FROM events e LEFT JOIN associations a ON a.id = e.association_id WHERE e.id = ?',
            [$id]
        );
    }

    public static function upcoming(int $limit = 3): array
    {
        return static::fetchAll(
            "SELECT * FROM events WHERE status = 'published' AND event_date >= CURDATE() ORDER BY event_date ASC, event_time ASC LIMIT " . (int) $limit
        );
    }

    /** Nombre de places réservées (en attente + confirmées). */
    public static function reservedSeats(int $eventId): int
    {
        return (int) static::fetchValue(
            "SELECT COALESCE(SUM(seats), 0) FROM event_reservations WHERE event_id = ? AND status IN ('pending','confirmed')",
            [$eventId]
        );
    }

    public static function countOrganized(): int
    {
        return static::count("status IN ('published','completed')");
    }

    public static function isPast(array $event): bool
    {
        return strtotime($event['event_date'] . ' ' . $event['event_time']) < time();
    }
}
