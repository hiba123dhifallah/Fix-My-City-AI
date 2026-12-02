<?php
declare(strict_types=1);

/**
 * Restreint une route à certains rôles (citizen, agent, admin).
 */
final class RoleMiddleware
{
    public static function handle(array $roles): void
    {
        if (!has_role(...$roles)) {
            abort(403);
        }
    }
}
