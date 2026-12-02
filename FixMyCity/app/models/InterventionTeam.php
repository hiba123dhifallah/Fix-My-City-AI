<?php
declare(strict_types=1);

/** Équipes d'intervention (jardinage, arrosage, élagage...). */
final class InterventionTeam extends Model
{
    protected static string $table = 'intervention_teams';
    protected static array $fillable = ['name', 'specialty', 'leader_id', 'members_count', 'phone', 'description', 'is_active'];

    public static function allWithStats(): array
    {
        return static::fetchAll(
            "SELECT t.*, u.full_name AS leader_name,
                (SELECT COUNT(*) FROM park_interventions p WHERE p.team_id = t.id) AS interventions_count,
                (SELECT COUNT(*) FROM park_interventions p WHERE p.team_id = t.id AND p.status IN ('scheduled','in_progress')) AS active_count
             FROM intervention_teams t
             LEFT JOIN users u ON u.id = t.leader_id
             ORDER BY t.is_active DESC, t.name"
        );
    }

    public static function active(): array
    {
        return static::fetchAll('SELECT id, name, specialty FROM intervention_teams WHERE is_active = 1 ORDER BY name');
    }

    public static function nameExists(string $name, ?int $exceptId = null): bool
    {
        return (int) static::fetchValue('SELECT COUNT(*) FROM intervention_teams WHERE name = ? AND id <> ?', [$name, $exceptId ?? 0]) > 0;
    }

    /** Interventions récentes d'une équipe. */
    public static function interventions(int $teamId, int $limit = 5): array
    {
        return static::fetchAll(
            'SELECT id, reference, title, park_name, status, scheduled_date FROM park_interventions WHERE team_id = ? ORDER BY created_at DESC LIMIT ' . (int) $limit,
            [$teamId]
        );
    }
}
