<?php
declare(strict_types=1);

/**
 * Moteur de rendu : insère une vue dans un layout (public, dashboard, auth).
 * Les données communes aux layouts (utilisateur, notifications, paramètres)
 * sont préparées ici pour que les vues ne contiennent aucune requête SQL.
 */
final class View
{
    public static function render(string $view, array $data = [], string $layout = 'public'): void
    {
        $viewFile = APP_PATH . '/views/' . $view . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException('Vue introuvable : ' . $view);
        }

        $layoutData = self::layoutData($layout);

        // Données partagées (utilisateur, paramètres...) disponibles dans la vue et le layout.
        extract($layoutData, EXTR_SKIP);
        extract($data, EXTR_SKIP);
        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        require APP_PATH . '/views/layouts/' . $layout . '.php';
    }

    /** Données partagées par tous les layouts. */
    private static function layoutData(string $layout): array
    {
        $data = [
            'currentUser' => auth_user(),
            'flashes'     => get_flashes(),
            'siteSettings' => Setting::safeAll(),
            'navNotifications' => [],
            'unreadCount' => 0,
        ];

        if (is_logged_in()) {
            try {
                $data['navNotifications'] = Notification::latestForUser((int) auth_id(), 6);
                $data['unreadCount'] = Notification::unreadCount((int) auth_id());
            } catch (Throwable $e) {
                // La base peut être indisponible lors de l'affichage d'une page d'erreur.
            }
        }

        return $data;
    }
}
