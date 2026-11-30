<?php
/**
 * Common bootstrap: included at the top of every page.
 * Loads configuration, error handling, security helpers and the session.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Configuration missing: copy includes/config.example.php to includes/config.php.');
}
$GLOBALS['APP_CONFIG'] = require $configFile;

function config(string $key, $default = null)
{
    $value = $GLOBALS['APP_CONFIG'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

date_default_timezone_set((string) config('app.timezone', 'UTC'));
mb_internal_encoding('UTF-8');

// Errors: never shown to visitors unless debug mode is enabled; always logged.
error_reporting(E_ALL);
ini_set('display_errors', config('app.debug') ? '1' : '0');
ini_set('log_errors', '1');

set_exception_handler(function (Throwable $e): void {
    error_log('[CYBERSEC AI] ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (config('app.debug')) {
        echo '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>';
    } else {
        echo 'An unexpected error occurred. Please try again later.';
    }
});

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/capacity.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/registration.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/participant.php';

if (PHP_SAPI !== 'cli') {
    send_security_headers();
    start_secure_session();
}
