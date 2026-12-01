<?php
// ============================================================
// Database & App Configuration
// ============================================================

$envFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
if (is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        [$key, $value] = array_pad(explode('=', $line, 2), 2, '');
        $key = trim($key);
        $value = trim($value);
        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
        }
    }
}

function envValue(string $key, $default = null) {
    $value = getenv($key);
    return $value === false ? $default : $value;
}

define('DB_HOST', envValue('DB_HOST', '127.0.0.1'));
define('DB_PORT', envValue('DB_PORT', '3306'));
define('DB_USER', envValue('DB_USER', 'root'));
define('DB_PASS', envValue('DB_PASS', ''));
define('DB_NAME', envValue('DB_NAME', 'rbac_incident_db'));
define('DB_CHARSET', envValue('DB_CHARSET', 'utf8mb4'));

require_once __DIR__ . '/helpers.php';

define('APP_NAME', envValue('APP_NAME', 'CIRMS'));
define('APP_VERSION', '1.0.0');
define('APP_ENV', envValue('APP_ENV', 'development'));
define('BASE_URL', envValue('BASE_URL', 'http://localhost:8000/'));
define('SESSION_LIFETIME', (int) envValue('SESSION_LIFETIME', 3600));

// Session config
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 1 : 0);
session_start();

// Timezone
date_default_timezone_set('UTC');

// Error reporting
$isProduction = APP_ENV === 'production';
error_reporting($isProduction ? 0 : E_ALL);
ini_set('display_errors', $isProduction ? 0 : 1);