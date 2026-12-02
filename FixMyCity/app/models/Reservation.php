<?php
declare(strict_types=1);

/**
 * Réservations d'événements.
 * Les places sont décomptées dans une transaction avec verrou de ligne
 * (SELECT ... FOR UPDATE) pour éviter les surréservations simultanées.
 */
final class Reservation extends Model
{
    protected static string $table = 'event_reservations';
    protected static array $fillable = ['event_id', 'user_id', 'seats', 'status', 'note'];

    /**
     * @return array{ok:bool, message:string, status?:string}
     */
    public static function reserve(int $eventId, int $userId, int $seats): array
    {
        return static::transaction(static function (PDO $pdo) use ($eventId, $userId, $seats) {
            $stmt = $pdo->prepare('SELECT * FROM events WHERE id = ? FOR UPDATE');
            $stmt->execute([$eventId]);
            $event = $stmt->fetch();

            if (!$event || $event['status'] !== 'published') {
                return ['ok' => false, 'message' => msg('event.closed')];
            }
            if (Event::isPast($event)) {
                return ['ok' => false, 'message' => msg('event.past')];
            }

            $stmt = $pdo->prepare('SELECT * FROM event_reservations WHERE event_id = ? AND user_id = ? FOR UPDATE');
            $stmt->execute([$eventId, $userId]);
            $existing = $stmt->fetch();
            if ($existing && in_array($existing['status'], ['pending', 'confirmed'], true)) {
                return ['ok' => false, 'message' => msg('reservation.exists')];
            }

            if ((int) $event['available_seats'] < $seats) {
                return ['ok' => false, 'message' => msg('event.full')];
            }

            $status = (int) $event['requires_approval'] ? 'pending' : 'confirmed';
            $pdo->prepare('UPDATE events SET available_seats = available_seats - ? WHERE id = ?')->execute([$seats, $eventId]);

            if ($existing) {
                $pdo->prepare('UPDATE event_reservations SET seats = ?, status = ?, note = NULL, created_at = NOW() WHERE id = ?')
                    ->execute([$seats, $status, $existing['id']]);
            } else {
                $pdo->prepare('INSERT INTO event_reservations (event_id, user_id, seats, status) VALUES (?, ?, ?, ?)')
                    ->execute([$eventId, $userId, $seats, $status]);
            }

            return [
                'ok'      => true,
                'status'  => $status,
                'message' => msg($status === 'pending' ? 'reservation.pending' : 'reservation.created'),
            ];
        });
    }

    /** Change le statut et libère les places si la réservation n'est plus active. */
    public static function changeStatus(int $reservationId, string $newStatus, ?string $note = null): ?array
    {
        return static::transaction(static function (PDO $pdo) use ($reservationId, $newStatus, $note) {
            $stmt = $pdo->prepare('SELECT * FROM event_reservations WHERE id = ? FOR UPDATE');
            $stmt->execute([$reservationId]);
            $reservation = $stmt->fetch();
            if (!$reservation) {
                return null;
            }
            $wasActive = in_array($reservation['status'], ['pending', 'confirmed'], true);
            $isActive = in_array($newStatus, ['pending', 'confirmed'], true);

            $pdo->prepare('SELECT id FROM events WHERE id = ? FOR UPDATE')->execute([$reservation['event_id']]);

            if ($wasActive && !$isActive) {
                $pdo->prepare('UPDATE events SET available_seats = LEAST(capacity, available_seats + ?) WHERE id = ?')
                    ->execute([$reservation['seats'], $reservation['event_id']]);
            } elseif (!$wasActive && $isActive) {
                $stmt = $pdo->prepare('UPDATE events SET available_seats = available_seats - ? WHERE id = ? AND available_seats >= ?');
                $stmt->execute([$reservation['seats'], $reservation['event_id'], $reservation['seats']]);
                if ($stmt->rowCount() === 0) {
                    throw new RuntimeException(msg('event.full'));
                }
            }

            $pdo->prepare('UPDATE event_reservations SET status = ?, note = ? WHERE id = ?')
                ->execute([$newStatus, $note, $reservationId]);
            $reservation['status'] = $newStatus;
            return $reservation;
        });
    }

    public static function findDetailed(int $id): ?array
    {
        return static::fetchOne(
            'SELECT r.*, e.title AS event_title, e.event_date, e.event_time, e.location, e.status AS event_status
             FROM event_reservations r JOIN events e ON e.id = r.event_id WHERE r.id = ?',
            [$id]
        );
    }

    public static function forUser(int $userId): array
    {
        return static::fetchAll(
            'SELECT r.*, e.title AS event_title, e.event_date, e.event_time, e.location, e.image, e.category, e.status AS event_status
             FROM event_reservations r JOIN events e ON e.id = r.event_id
             WHERE r.user_id = ? ORDER BY e.event_date >= CURDATE() DESC, e.event_date ASC',
            [$userId]
        );
    }

    public static function findForUserEvent(int $userId, int $eventId): ?array
    {
        return static::fetchOne('SELECT * FROM event_reservations WHERE user_id = ? AND event_id = ?', [$userId, $eventId]);
    }

    public static function paginateAdmin(array $filters, int $page): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['event'])) {
            $where[] = 'r.event_id = ?';
            $params[] = (int) $filters['event'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'r.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR e.title LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like, $like);
        }
        return static::paginate(
            'r.*, u.full_name, u.email, u.phone, e.title AS event_title, e.event_date, e.event_time',
            'FROM event_reservations r JOIN users u ON u.id = r.user_id JOIN events e ON e.id = r.event_id WHERE ' . implode(' AND ', $where),
            $params,
            $page,
            "FIELD(r.status, 'pending','confirmed','rejected','cancelled'), r.created_at DESC",
            20
        );
    }

    public static function activeUserIds(int $eventId): array
    {
        return array_map('intval', array_column(static::fetchAll(
            "SELECT user_id FROM event_reservations WHERE event_id = ? AND status IN ('pending','confirmed')",
            [$eventId]
        ), 'user_id'));
    }

    public static function upcomingCountForUser(int $userId): int
    {
        return (int) static::fetchValue(
            "SELECT COUNT(*) FROM event_reservations r JOIN events e ON e.id = r.event_id
             WHERE r.user_id = ? AND r.status IN ('pending','confirmed') AND e.event_date >= CURDATE()",
            [$userId]
        );
    }

    /** L'annulation est permise jusqu'à RESERVATION_CANCEL_HOURS heures avant l'événement. */
    public static function canCancel(array $reservation): bool
    {
        if (!in_array($reservation['status'], ['pending', 'confirmed'], true)) {
            return false;
        }
        $start = strtotime($reservation['event_date'] . ' ' . $reservation['event_time']);
        return $start - time() >= RESERVATION_CANCEL_HOURS * 3600;
    }
}
