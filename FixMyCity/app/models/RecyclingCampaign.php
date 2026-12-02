<?php
declare(strict_types=1);

final class RecyclingCampaign extends Model
{
    protected static string $table = 'recycling_campaigns';
    protected static array $fillable = [
        'title', 'description', 'campaign_date', 'start_time', 'end_time', 'location',
        'max_participants', 'created_by', 'status',
    ];

    private const SELECT = 'rc.*, u.full_name AS creator_name,
        (SELECT COUNT(*) FROM recycling_participants p WHERE p.campaign_id = rc.id) AS participants_count';

    public static function listing(bool $upcomingOnly = false): array
    {
        $where = $upcomingOnly
            ? "WHERE rc.status IN ('upcoming','ongoing') AND rc.campaign_date >= CURDATE()"
            : '';
        $order = $upcomingOnly ? 'rc.campaign_date ASC' : 'rc.campaign_date >= CURDATE() DESC, rc.campaign_date ASC';
        return static::fetchAll('SELECT ' . self::SELECT . " FROM recycling_campaigns rc LEFT JOIN users u ON u.id = rc.created_by $where ORDER BY $order");
    }

    public static function upcoming(int $limit = 3): array
    {
        return array_slice(static::listing(true), 0, $limit);
    }

    public static function findDetailed(int $id): ?array
    {
        return static::fetchOne('SELECT ' . self::SELECT . ' FROM recycling_campaigns rc LEFT JOIN users u ON u.id = rc.created_by WHERE rc.id = ?', [$id]);
    }

    public static function participants(int $campaignId): array
    {
        return static::fetchAll(
            'SELECT p.created_at, u.full_name, u.email, u.phone FROM recycling_participants p
             JOIN users u ON u.id = p.user_id WHERE p.campaign_id = ? ORDER BY p.created_at',
            [$campaignId]
        );
    }

    public static function participantIds(int $campaignId): array
    {
        return static::fetchAll('SELECT user_id FROM recycling_participants WHERE campaign_id = ?', [$campaignId]);
    }

    /** Identifiants des campagnes auxquelles l'utilisateur participe. */
    public static function joinedIds(int $userId): array
    {
        return array_map('intval', array_column(
            static::fetchAll('SELECT campaign_id FROM recycling_participants WHERE user_id = ?', [$userId]),
            'campaign_id'
        ));
    }

    /**
     * Inscription avec contrôle de capacité (verrou de ligne).
     * @return string|null message d'erreur, null si succès
     */
    public static function join(int $campaignId, int $userId): ?string
    {
        return static::transaction(static function (PDO $pdo) use ($campaignId, $userId) {
            $stmt = $pdo->prepare('SELECT * FROM recycling_campaigns WHERE id = ? FOR UPDATE');
            $stmt->execute([$campaignId]);
            $campaign = $stmt->fetch();
            if (!$campaign || !in_array($campaign['status'], ['upcoming', 'ongoing'], true) || $campaign['campaign_date'] < date('Y-m-d')) {
                return msg('event.closed');
            }
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM recycling_participants WHERE campaign_id = ? AND user_id = ?');
            $stmt->execute([$campaignId, $userId]);
            if ((int) $stmt->fetchColumn() > 0) {
                return msg('recycling.already');
            }
            if ($campaign['max_participants'] !== null) {
                $stmt = $pdo->prepare('SELECT COUNT(*) FROM recycling_participants WHERE campaign_id = ?');
                $stmt->execute([$campaignId]);
                if ((int) $stmt->fetchColumn() >= (int) $campaign['max_participants']) {
                    return msg('recycling.full');
                }
            }
            $pdo->prepare('INSERT INTO recycling_participants (campaign_id, user_id) VALUES (?, ?)')->execute([$campaignId, $userId]);
            return null;
        });
    }

    public static function leave(int $campaignId, int $userId): bool
    {
        return static::execute('DELETE FROM recycling_participants WHERE campaign_id = ? AND user_id = ?', [$campaignId, $userId]) > 0;
    }
}
