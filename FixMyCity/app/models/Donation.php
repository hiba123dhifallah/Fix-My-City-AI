<?php
declare(strict_types=1);

/**
 * Contributions aux campagnes. Version 1 : promesses de dons uniquement,
 * aucune donnée bancaire n'est collectée ni stockée.
 */
final class Donation extends Model
{
    protected static string $table = 'donations';
    protected static array $fillable = ['campaign_id', 'user_id', 'amount', 'message', 'is_anonymous', 'status'];

    /** Enregistre une promesse de don et met à jour le montant collecté (transaction). */
    public static function pledge(int $campaignId, int $userId, float $amount, ?string $message, bool $anonymous): void
    {
        static::transaction(static function (PDO $pdo) use ($campaignId, $userId, $amount, $message, $anonymous) {
            $pdo->prepare('SELECT id FROM donation_campaigns WHERE id = ? FOR UPDATE')->execute([$campaignId]);
            static::create([
                'campaign_id'  => $campaignId,
                'user_id'      => $userId,
                'amount'       => $amount,
                'message'      => $message,
                'is_anonymous' => $anonymous ? 1 : 0,
                'status'       => 'pledged',
            ]);
            DonationCampaign::refreshCollected($campaignId);
        });
    }

    public static function setStatus(int $id, string $status): void
    {
        $donation = static::find($id);
        if ($donation === null) {
            return;
        }
        static::transaction(static function () use ($id, $status, $donation) {
            static::update($id, ['status' => $status]);
            DonationCampaign::refreshCollected((int) $donation['campaign_id']);
        });
    }

    public static function forCampaign(int $campaignId, int $limit = 50): array
    {
        return static::fetchAll(
            'SELECT d.*, u.full_name, u.email FROM donations d LEFT JOIN users u ON u.id = d.user_id
             WHERE d.campaign_id = ? ORDER BY d.created_at DESC LIMIT ' . (int) $limit,
            [$campaignId]
        );
    }

    /** Contributions pour toutes les campagnes d'une association. */
    public static function forAssociation(int $associationId): array
    {
        return static::fetchAll(
            'SELECT d.*, u.full_name, u.email, dc.title AS campaign_title FROM donations d
             JOIN donation_campaigns dc ON dc.id = d.campaign_id
             LEFT JOIN users u ON u.id = d.user_id
             WHERE dc.association_id = ? ORDER BY d.created_at DESC LIMIT 100',
            [$associationId]
        );
    }

    public static function forUser(int $userId): array
    {
        return static::fetchAll(
            'SELECT d.*, dc.title AS campaign_title, dc.id AS campaign_id FROM donations d
             JOIN donation_campaigns dc ON dc.id = d.campaign_id
             WHERE d.user_id = ? ORDER BY d.created_at DESC',
            [$userId]
        );
    }

    public static function findWithManager(int $id): ?array
    {
        return static::fetchOne(
            'SELECT d.*, a.user_id AS manager_id FROM donations d
             JOIN donation_campaigns dc ON dc.id = d.campaign_id
             JOIN associations a ON a.id = dc.association_id WHERE d.id = ?',
            [$id]
        );
    }
}
