<?php
declare(strict_types=1);

final class DonationCampaign extends Model
{
    protected static string $table = 'donation_campaigns';
    protected static array $fillable = [
        'association_id', 'title', 'description', 'image', 'goal_amount', 'collected_amount',
        'start_date', 'end_date', 'status',
    ];

    private const SELECT = 'dc.*, a.name AS association_name, a.logo AS association_logo, a.status AS association_status,
        (SELECT COUNT(*) FROM donations d WHERE d.campaign_id = dc.id AND d.status <> \'cancelled\') AS donors_count';

    /** Campagnes visibles publiquement (association validée). */
    public static function paginatePublic(array $filters, int $page): array
    {
        $where = ["a.status = 'approved'", "dc.status IN ('active','completed')"];
        $params = [];
        if (($filters['state'] ?? 'active') === 'active') {
            $where[] = "dc.status = 'active' AND dc.end_date >= CURDATE()";
        } elseif ($filters['state'] === 'completed') {
            $where[] = "(dc.status = 'completed' OR dc.end_date < CURDATE())";
        }
        if (!empty($filters['q'])) {
            $where[] = '(dc.title LIKE ? OR a.name LIKE ?)';
            array_push($params, '%' . $filters['q'] . '%', '%' . $filters['q'] . '%');
        }
        return static::paginate(
            self::SELECT,
            'FROM donation_campaigns dc JOIN associations a ON a.id = dc.association_id WHERE ' . implode(' AND ', $where),
            $params,
            $page,
            'dc.end_date ASC',
            9
        );
    }

    public static function findDetailed(int $id): ?array
    {
        return static::fetchOne(
            'SELECT ' . self::SELECT . ', a.user_id AS manager_id FROM donation_campaigns dc JOIN associations a ON a.id = dc.association_id WHERE dc.id = ?',
            [$id]
        );
    }

    public static function forAssociation(int $associationId, bool $publicOnly = false): array
    {
        $extra = $publicOnly ? " AND dc.status IN ('active','completed')" : '';
        return static::fetchAll(
            'SELECT ' . self::SELECT . " FROM donation_campaigns dc JOIN associations a ON a.id = dc.association_id
             WHERE dc.association_id = ?$extra ORDER BY dc.created_at DESC",
            [$associationId]
        );
    }

    public static function paginateAdmin(array $filters, int $page): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['status'])) {
            $where[] = 'dc.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(dc.title LIKE ? OR a.name LIKE ?)';
            array_push($params, '%' . $filters['q'] . '%', '%' . $filters['q'] . '%');
        }
        return static::paginate(
            self::SELECT,
            'FROM donation_campaigns dc JOIN associations a ON a.id = dc.association_id WHERE ' . implode(' AND ', $where),
            $params,
            $page,
            'dc.created_at DESC'
        );
    }

    public static function isOpen(array $campaign): bool
    {
        return $campaign['status'] === 'active'
            && ($campaign['association_status'] ?? 'approved') === 'approved'
            && $campaign['start_date'] <= date('Y-m-d')
            && $campaign['end_date'] >= date('Y-m-d');
    }

    /** Recalcule le montant collecté (promesses + dons reçus). */
    public static function refreshCollected(int $campaignId): void
    {
        static::execute(
            "UPDATE donation_campaigns SET collected_amount =
                (SELECT COALESCE(SUM(amount), 0) FROM donations WHERE campaign_id = ? AND status IN ('pledged','confirmed'))
             WHERE id = ?",
            [$campaignId, $campaignId]
        );
    }

    // --- Actualités de campagne -----------------------------------------------

    public static function updates(int $campaignId): array
    {
        return static::fetchAll('SELECT * FROM campaign_updates WHERE campaign_id = ? ORDER BY created_at DESC', [$campaignId]);
    }

    public static function addUpdate(int $campaignId, string $title, string $message): void
    {
        static::execute('INSERT INTO campaign_updates (campaign_id, title, message) VALUES (?, ?, ?)', [$campaignId, $title, $message]);
    }

    public static function totals(): array
    {
        $row = static::fetchOne(
            "SELECT COUNT(*) AS campaigns, SUM(status = 'active') AS active, COALESCE(SUM(collected_amount), 0) AS collected, COALESCE(SUM(goal_amount), 0) AS goal
             FROM donation_campaigns"
        );
        return $row ?? ['campaigns' => 0, 'active' => 0, 'collected' => 0, 'goal' => 0];
    }
}
