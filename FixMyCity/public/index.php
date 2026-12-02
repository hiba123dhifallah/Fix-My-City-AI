<?php
/**
 * FixMyCity — contrôleur frontal unique.
 * Toutes les requêtes (hors fichiers statiques) passent par ce fichier.
 */
declare(strict_types=1);

// Serveur PHP intégré (php -S) : laisser servir les fichiers statiques existants.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if ($file !== __DIR__ . '/' && is_file($file) && pathinfo($file, PATHINFO_EXTENSION) !== 'php') {
        return false;
    }
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

$router = new Router();
require APP_PATH . '/routes.php';

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (Throwable $e) {
    error_log('[FixMyCity] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (Database::lastError() !== null && !Database::isConnected()) {
        abort(503, msg('db.unavailable'), APP_DEBUG ? Database::lastError() : null);
    }
    abort(500, msg('error.500'), APP_DEBUG ? $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')' : null);
}
