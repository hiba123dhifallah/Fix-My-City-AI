<?php
declare(strict_types=1);

/**
 * Contrôleur de base : rendu des vues, lecture des entrées, contrôle d'accès.
 */
abstract class Controller
{
    /**
     * Affiche une vue. Sans layout explicite : tableau de bord si l'utilisateur
     * est connecté, sinon layout public.
     */
    protected function render(string $view, array $data = [], ?string $layout = null): void
    {
        View::render($view, $data, $layout ?? (is_logged_in() ? 'dashboard' : 'public'));
    }

    /** Valeur POST nettoyée (chaîne trimée). */
    protected function input(string $key, string $default = ''): string
    {
        $value = $_POST[$key] ?? $default;
        return is_string($value) ? trim($value) : $default;
    }

    /** Valeur GET nettoyée. */
    protected function query(string $key, string $default = ''): string
    {
        $value = $_GET[$key] ?? $default;
        return is_string($value) ? trim($value) : $default;
    }

    /** Récupère plusieurs champs POST. */
    protected function only(array $keys): array
    {
        $data = [];
        foreach ($keys as $key) {
            $data[$key] = $this->input($key);
        }
        return $data;
    }

    protected function page(): int
    {
        return max(1, (int) ($_GET['page'] ?? 1));
    }

    /** Renvoie vers le formulaire précédent avec erreurs et anciennes valeurs. */
    protected function backWithErrors(array $errors, array $old = [], ?string $message = null): void
    {
        with_errors($errors, $old);
        flash('error', $message ?? msg('form.invalid'));
        redirect_back();
    }

    /** Variante pour les formulaires en fenêtre modale : les erreurs sont listées dans la notification. */
    protected function backWithErrorList(array $errors): void
    {
        flash('error', implode(' ', array_values($errors)));
        redirect_back();
    }

    protected function findOr404(?array $record): array
    {
        if ($record === null) {
            abort(404);
        }
        return $record;
    }

    protected function denyUnless(bool $condition): void
    {
        if (!$condition) {
            abort(403);
        }
    }

    /** Convertit une chaîne vide en NULL (pour les colonnes optionnelles). */
    protected function nullable(string $value): ?string
    {
        return $value === '' ? null : $value;
    }
}
