<?php
/**
 * Amorçage de l'application : configuration, autoload, helpers, session.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
date_default_timezone_set(APP_TIMEZONE);
mb_internal_encoding('UTF-8');

spl_autoload_register(static function (string $class): void {
    foreach (['core', 'controllers', 'models', 'middleware'] as $dir) {
        $file = APP_PATH . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

require_once APP_PATH . '/helpers/functions.php';
require_once APP_PATH . '/helpers/messages.php';
require_once APP_PATH . '/helpers/navigation.php';
require_once APP_PATH . '/helpers/icons.php';
require_once APP_PATH . '/helpers/validators.php';

start_secure_session();
