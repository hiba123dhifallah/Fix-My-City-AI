<?php
/**
 * Fonctions utilitaires globales : URLs, sécurité, session, formatage, fichiers.
 */
declare(strict_types=1);

// ============================================================================
// URLs & requêtes
// ============================================================================

/** Échappement HTML (protection XSS). */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = PUBLIC_PATH . '/assets/' . $path;
    $version = is_file($file) ? (string) filemtime($file) : '1';
    return url('assets/' . $path) . '?v=' . $version;
}

function upload_url(?string $path): ?string
{
    return $path ? url('uploads/' . $path) : null;
}

/** Chemin courant normalisé, sans le préfixe BASE_URL (ex. "/citoyen/reclamations"). */
function current_path(?string $uri = null): string
{
    $path = parse_url($uri ?? ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
    $path = rawurldecode($path);
    if (BASE_URL !== '' && strpos($path, BASE_URL) === 0) {
        $path = substr($path, strlen(BASE_URL));
    }
    if (strpos($path, '/index.php') === 0) {
        $path = substr($path, 10);
    }
    $path = '/' . trim($path, '/');
    return $path;
}

function redirect(string $path): void
{
    $target = preg_match('#^https?://#', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

/** Retour à la page précédente (même hôte uniquement), sinon $fallback. */
function redirect_back(string $fallback = '/'): void
{
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($referer !== '' && parse_url($referer, PHP_URL_HOST) . (parse_url($referer, PHP_URL_PORT) ? ':' . parse_url($referer, PHP_URL_PORT) : '') === $host) {
        header('Location: ' . $referer);
        exit;
    }
    redirect($fallback);
}

function is_ajax(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
        || strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Construit une query string en conservant les paramètres GET actuels. */
function query_with(array $changes): string
{
    $params = array_merge($_GET, $changes);
    $params = array_filter($params, static fn ($v) => $v !== null && $v !== '');
    return $params ? '?' . http_build_query($params) : '';
}

/** Classe "active" pour la navigation. */
function nav_active(string $prefix, array $query = []): string
{
    $path = current_path();
    $matches = $prefix === '/' ? $path === '/' : ($path === $prefix || strpos($path, rtrim($prefix, '/') . '/') === 0);
    foreach ($query as $key => $value) {
        if (($_GET[$key] ?? '') !== $value) {
            $matches = false;
        }
    }
    return $matches ? 'active' : '';
}

/** Affiche une page d'erreur et termine le script. */
function abort(int $code, ?string $message = null, ?string $details = null): void
{
    http_response_code($code);
    if (is_ajax()) {
        json_response(['ok' => false, 'message' => $message ?? msg('error.' . $code)], $code);
    }
    $titles = [403 => 'Accès refusé', 404 => 'Page introuvable', 405 => 'Méthode non autorisée', 500 => 'Erreur serveur', 503 => 'Service indisponible'];
    try {
        View::render('errors/error', [
            'title'   => $titles[$code] ?? 'Erreur',
            'code'    => $code,
            'message' => $message ?? msg('error.' . $code),
            'details' => $details,
            'fullWidth' => true,
        ], 'public');
    } catch (Throwable $e) {
        echo '<h1>' . e($titles[$code] ?? 'Erreur') . '</h1><p>' . e($message ?? '') . '</p>';
    }
    exit;
}

/** Inclut une vue partielle (app/views/partials). */
function partial(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require APP_PATH . '/views/partials/' . $name . '.php';
}

// ============================================================================
// Session, CSRF, messages flash, anciennes valeurs
// ============================================================================

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    // Expiration après inactivité
    if (isset($_SESSION['user'], $_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > SESSION_LIFETIME) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['_flash'][] = ['type' => 'info', 'message' => 'Votre session a expiré. Veuillez vous reconnecter.'];
    }
    $_SESSION['last_activity'] = time();
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($token) && $token !== '' && hash_equals(csrf_token(), $token);
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $flashes;
}

/** Lit une fois une donnée « flash » de session (anciennes valeurs, erreurs). */
function flash_store(string $key): array
{
    static $cache = [];
    if (!array_key_exists($key, $cache)) {
        $cache[$key] = $_SESSION[$key] ?? [];
        unset($_SESSION[$key]);
    }
    return $cache[$key];
}

function with_errors(array $errors, array $old = []): void
{
    foreach (['password', 'password_confirmation', 'current_password', '_csrf'] as $secret) {
        unset($old[$secret]);
    }
    $_SESSION['_errors'] = $errors;
    $_SESSION['_old'] = $old;
}

function old(string $key, $default = ''): string
{
    $old = flash_store('_old');
    if (array_key_exists($key, $old) && !is_array($old[$key])) {
        return (string) $old[$key];
    }
    return (string) ($default ?? '');
}

function field_error(string $key): string
{
    $errors = flash_store('_errors');
    return isset($errors[$key]) ? '<span class="field-error">' . e($errors[$key]) . '</span>' : '';
}

function has_error(string $key): string
{
    return isset(flash_store('_errors')[$key]) ? ' is-invalid' : '';
}

function selected($value, $current): string
{
    return (string) $value === (string) $current ? ' selected' : '';
}

function checked(bool $condition): string
{
    return $condition ? ' checked' : '';
}

// ============================================================================
// Authentification
// ============================================================================

function auth_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function auth_id(): ?int
{
    return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
}

function auth_role(): ?string
{
    return $_SESSION['user']['role'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']['id']);
}

function has_role(string ...$roles): bool
{
    return in_array(auth_role(), $roles, true);
}

function dashboard_path(?string $role = null): string
{
    switch ($role ?? auth_role()) {
        case 'admin':
            return '/administrateur/tableau-de-bord';
        case 'agent':
            return '/agent/tableau-de-bord';
        default:
            return '/citoyen/tableau-de-bord';
    }
}

/** Ouvre la session utilisateur (après connexion réussie). */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'            => (int) $user['id'],
        'full_name'     => $user['full_name'],
        'email'         => $user['email'],
        'role'          => $user['role'],
        'department_id' => $user['department_id'] !== null ? (int) $user['department_id'] : null,
    ];
    $_SESSION['last_activity'] = time();
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    start_secure_session();
    session_regenerate_id(true);
}

// ============================================================================
// Formatage
// ============================================================================

const FR_MONTHS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
const FR_MONTHS_SHORT = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
const FR_DAYS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];

function format_date(?string $date, bool $withTime = false): string
{
    if (!$date || strpos($date, '0000') === 0) {
        return '—';
    }
    $ts = strtotime($date);
    $text = date('j', $ts) . ' ' . FR_MONTHS[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
    if ($withTime) {
        $text .= ' à ' . date('H\hi', $ts);
    }
    return $text;
}

function format_date_long(?string $date): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    return ucfirst(FR_DAYS[(int) date('w', $ts)]) . ' ' . format_date($date);
}

function format_time(?string $time): string
{
    return $time ? date('H\hi', strtotime($time)) : '';
}

function month_short(string $date): string
{
    return FR_MONTHS_SHORT[(int) date('n', strtotime($date)) - 1];
}

function time_ago(?string $date): string
{
    if (!$date) {
        return '';
    }
    $diff = time() - strtotime($date);
    if ($diff < 60) {
        return "à l'instant";
    }
    if ($diff < 3600) {
        return 'il y a ' . floor($diff / 60) . ' min';
    }
    if ($diff < 86400) {
        return 'il y a ' . floor($diff / 3600) . ' h';
    }
    if ($diff < 86400 * 7) {
        $d = (int) floor($diff / 86400);
        return 'il y a ' . $d . ' jour' . ($d > 1 ? 's' : '');
    }
    return 'le ' . format_date($date);
}

function format_money($amount): string
{
    return number_format((float) $amount, 2, ',', ' ') . ' ' . CURRENCY;
}

function format_number($n): string
{
    return number_format((float) $n, 0, ',', ' ');
}

function excerpt(?string $text, int $length = 120): string
{
    $text = trim(preg_replace('/\s+/', ' ', (string) $text));
    return mb_strlen($text) > $length ? rtrim(mb_substr($text, 0, $length)) . '…' : $text;
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $letters .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $letters ?: '?';
}

function percent($value, $total): int
{
    return $total > 0 ? (int) min(100, round(((float) $value / (float) $total) * 100)) : 0;
}

/** Badge de statut coloré (libellés centralisés dans messages.php). */
function status_badge(string $group, ?string $status): string
{
    $map = status_map($group);
    [$label, $color] = $map[$status] ?? [ucfirst((string) $status), 'neutral'];
    return '<span class="badge badge-' . e($color) . '"><span class="badge-dot"></span>' . e($label) . '</span>';
}

function status_label(string $group, ?string $status): string
{
    return status_map($group)[$status][0] ?? (string) $status;
}

/** Options [valeur => libellé] d'un groupe de statuts. */
function status_options(string $group): array
{
    return array_map(static fn ($item) => $item[0], status_map($group));
}

// ============================================================================
// Fichiers envoyés
// ============================================================================

/**
 * Valide et enregistre une image envoyée.
 * Vérifie : erreurs d'envoi, taille, type MIME réel (finfo), contenu image valide.
 * Le fichier est renommé aléatoirement.
 *
 * @return array{0:?string,1:?string} [chemin relatif ou null, message d'erreur ou null]
 */
function upload_image(?array $file, string $folder, bool $required = false): array
{
    if (!$file || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, $required ? msg('upload.required') : null];
    }
    if (is_array($file['error'])) {
        return [null, msg('upload.invalid')];
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return [null, msg('upload.too_large')];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return [null, msg('upload.failed')];
    }
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        return [null, msg('upload.too_large')];
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(ALLOWED_IMAGE_TYPES[$mime]) || @getimagesize($file['tmp_name']) === false) {
        return [null, msg('upload.invalid_type')];
    }

    $folder = preg_replace('/[^a-z]/', '', $folder);
    $dir = UPLOAD_PATH . '/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return [null, msg('upload.failed')];
    }

    $name = bin2hex(random_bytes(16)) . '.' . ALLOWED_IMAGE_TYPES[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return [null, msg('upload.failed')];
    }
    return [$folder . '/' . $name, null];
}

/** Supprime un fichier envoyé (uniquement les noms générés par upload_image). */
function delete_upload(?string $path): void
{
    if ($path && preg_match('#^[a-z]+/[a-f0-9]{32}\.(jpg|png|webp)$#', $path)) {
        $file = UPLOAD_PATH . '/' . $path;
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

// ============================================================================
// Notifications & journal d'activité
// ============================================================================

function notify(int $userId, string $title, string $message, ?string $link = null, string $type = 'info'): void
{
    try {
        Notification::create([
            'user_id' => $userId,
            'title'   => $title,
            'message' => $message,
            'link'    => $link,
            'type'    => $type,
        ]);
    } catch (Throwable $e) {
        error_log('[FixMyCity] Notification non créée : ' . $e->getMessage());
    }
}

function log_activity(string $action, string $details = ''): void
{
    try {
        ActivityLog::create([
            'user_id'    => auth_id(),
            'action'     => $action,
            'details'    => mb_substr($details, 0, 500),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable $e) {
        error_log('[FixMyCity] Journal non écrit : ' . $e->getMessage());
    }
}

/** Nombre décimal saisi au format français ou anglais (12,50 / 12.50). */
function parse_decimal(string $value): ?float
{
    $value = str_replace([' ', "\u{00A0}", ','], ['', '', '.'], trim($value));
    return is_numeric($value) ? (float) $value : null;
}

function parse_coordinate(string $value, float $min, float $max): ?float
{
    if ($value === '' || !is_numeric($value)) {
        return null;
    }
    $f = (float) $value;
    return ($f >= $min && $f <= $max) ? $f : null;
}
