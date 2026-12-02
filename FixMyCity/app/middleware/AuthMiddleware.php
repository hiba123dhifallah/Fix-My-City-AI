<?php
declare(strict_types=1);

/**
 * Protège les pages privées : exige une session valide et un compte actif.
 * Les informations de session sont resynchronisées avec la base à chaque requête
 * (un compte désactivé ou un rôle modifié est pris en compte immédiatement).
 */
final class AuthMiddleware
{
    public static function handle(): void
    {
        if (!is_logged_in()) {
            if (is_ajax()) {
                json_response(['ok' => false, 'message' => msg('auth.required')], 401);
            }
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
                $_SESSION['intended'] = current_path() . (empty($_GET) ? '' : '?' . http_build_query($_GET));
            }
            flash('info', msg('auth.required'));
            redirect('/connexion');
        }

        $user = User::find((int) auth_id());
        if ($user === null || !(int) $user['is_active']) {
            logout_user();
            flash('error', msg('auth.inactive'));
            redirect('/connexion');
        }

        $_SESSION['user']['full_name'] = $user['full_name'];
        $_SESSION['user']['email'] = $user['email'];
        $_SESSION['user']['role'] = $user['role'];
        $_SESSION['user']['department_id'] = $user['department_id'] !== null ? (int) $user['department_id'] : null;
    }
}
