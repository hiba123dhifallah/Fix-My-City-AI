<?php
declare(strict_types=1);

/**
 * Routeur minimaliste : associe une méthode HTTP + un chemin à une action de contrôleur.
 *
 * - Les paramètres {id} sont capturés (entiers uniquement) et passés à l'action.
 * - $roles = null  : route publique ;
 *   $roles = []    : utilisateur connecté (tous rôles) ;
 *   $roles = [...] : utilisateur connecté ayant l'un des rôles listés.
 * - Toutes les requêtes POST sont vérifiées contre les attaques CSRF.
 */
final class Router
{
    /** @var array<int, array{method:string, pattern:string, handler:array, roles:?array}> */
    private array $routes = [];

    public function get(string $path, array $handler, ?array $roles = null): void
    {
        $this->add('GET', $path, $handler, $roles);
    }

    public function post(string $path, array $handler, ?array $roles = null): void
    {
        $this->add('POST', $path, $handler, $roles);
    }

    private function add(string $method, string $path, array $handler, ?array $roles): void
    {
        $path = '/' . trim($path, '/');
        $pattern = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>\d+)', $path) . '$#';
        $this->routes[] = compact('method', 'pattern', 'handler', 'roles');
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = current_path($uri);
        $methodMismatch = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['pattern'], $path, $matches)) {
                continue;
            }
            if ($route['method'] !== $method) {
                $methodMismatch = true;
                continue;
            }

            if ($route['roles'] !== null) {
                AuthMiddleware::handle();
                if ($route['roles'] !== []) {
                    RoleMiddleware::handle($route['roles']);
                }
            }

            if ($method === 'POST') {
                $this->guardPost();
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[] = (int) $value;
                }
            }

            [$class, $action] = $route['handler'];
            (new $class())->$action(...$params);
            return;
        }

        abort($methodMismatch ? 405 : 404);
    }

    /** Vérifie le jeton CSRF et détecte les envois dépassant post_max_size. */
    private function guardPost(): void
    {
        $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($_POST === [] && $_FILES === [] && $contentLength > 0) {
            flash('error', msg('upload.too_large'));
            redirect_back();
        }
        if (!verify_csrf()) {
            if (is_ajax()) {
                json_response(['ok' => false, 'message' => msg('csrf.invalid')], 419);
            }
            flash('error', msg('csrf.invalid'));
            redirect_back();
        }
    }
}
