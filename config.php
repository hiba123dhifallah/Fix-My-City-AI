<?php
/**
 * FixMyCity — configuration centrale.
 *
 * Pour surcharger une valeur sans modifier ce fichier (ex. mot de passe MySQL),
 * créez config/config.local.php et définissez-y les constantes voulues :
 *     <?php define('DB_PASS', 'secret');
 */
declare(strict_types=1);

if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

// --- Application ---------------------------------------------------------
defined('APP_NAME')     || define('APP_NAME', 'FixMyCity');
defined('APP_SLOGAN')   || define('APP_SLOGAN', 'Ensemble, améliorons notre ville.');
defined('APP_ENV')      || define('APP_ENV', 'development'); // development | production
defined('APP_DEBUG')    || define('APP_DEBUG', APP_ENV === 'development');
defined('APP_TIMEZONE') || define('APP_TIMEZONE', 'Africa/Casablanca');
defined('CURRENCY')     || define('CURRENCY', 'DH');

// --- Base de données -----------------------------------------------------
defined('DB_HOST')    || define('DB_HOST', '127.0.0.1');
defined('DB_PORT')    || define('DB_PORT', 3306);
defined('DB_NAME')    || define('DB_NAME', 'fixmycity');
defined('DB_USER')    || define('DB_USER', 'root');
defined('DB_PASS')    || define('DB_PASS', '');
defined('DB_CHARSET') || define('DB_CHARSET', 'utf8mb4');

// --- Chemins -------------------------------------------------------------
define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('PUBLIC_PATH', BASE_PATH . '/public');
define('UPLOAD_PATH', PUBLIC_PATH . '/uploads');

// --- URL de base (détectée automatiquement) -------------------------------
// Fonctionne avec http://localhost/FixMyCity/ (via le .htaccess racine),
// http://localhost/FixMyCity/public/ et un VirtualHost pointant sur /public.
if (!defined('BASE_URL')) {
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if (substr($scriptDir, -7) === '/public' && strpos($requestPath, $scriptDir) !== 0) {
        $scriptDir = substr($scriptDir, 0, -7);
    }
    define('BASE_URL', $scriptDir);
}

// --- Sessions & sécurité -------------------------------------------------
defined('SESSION_NAME')     || define('SESSION_NAME', 'FIXMYCITY_SESSID');
defined('SESSION_LIFETIME') || define('SESSION_LIFETIME', 7200); // inactivité max (secondes)
defined('PASSWORD_RESET_TTL') || define('PASSWORD_RESET_TTL', 3600);

// --- Fichiers envoyés ----------------------------------------------------
defined('MAX_UPLOAD_SIZE') || define('MAX_UPLOAD_SIZE', 3 * 1024 * 1024); // 3 Mo
define('ALLOWED_IMAGE_TYPES', [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
]);

// --- Divers --------------------------------------------------------------
defined('ITEMS_PER_PAGE')  || define('ITEMS_PER_PAGE', 10);
defined('MAP_DEFAULT_LAT') || define('MAP_DEFAULT_LAT', 33.5731);
defined('MAP_DEFAULT_LNG') || define('MAP_DEFAULT_LNG', -7.5898);
defined('MAP_DEFAULT_ZOOM') || define('MAP_DEFAULT_ZOOM', 12);
// Délai minimum (heures) avant un événement pour annuler une réservation.
// --- Assistant IA (analyse de photos) -------------------------------------------
// Renseignez la clé dans config/config.local.php : define('AI_API_KEY', 'sk-ant-...');
// (ou variable d'environnement ANTHROPIC_API_KEY). Sans clé, l'assistant affiche « non configuré ».
defined('AI_API_KEY')  || define('AI_API_KEY', (string) (getenv('ANTHROPIC_API_KEY') ?: ''));
defined('AI_API_URL')  || define('AI_API_URL', 'https://api.anthropic.com/v1/messages');
defined('AI_MODEL')    || define('AI_MODEL', 'claude-opus-5-5');
defined('AI_EFFORT')   || define('AI_EFFORT', 'low');   // low = réponses rapides, adaptées à un chat
defined('AI_TIMEOUT')  || define('AI_TIMEOUT', 120);    // secondes
defined('AI_HOURLY_LIMIT') || define('AI_HOURLY_LIMIT', 30); // messages par utilisateur et par heure

defined('RESERVATION_CANCEL_HOURS') || define('RESERVATION_CANCEL_HOURS', 24);
