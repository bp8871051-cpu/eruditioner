<?php
/**
 * Core Application Configuration
 * Edit values below or run /install.php on Hostinger to generate config.local.php automatically.
 */

if (file_exists(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'ERUDITIONER_db');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');
if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');

if (!defined('APP_BASE_URL')) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    // Normalize if called inside /admin
    if (substr($scriptDir, -6) === '/admin') {
        $scriptDir = substr($scriptDir, 0, -6);
    }
    define('APP_BASE_URL', $scheme . '://' . $host . $scriptDir);
}

define('ROOT_PATH', __DIR__);
define('UPLOAD_PATH', __DIR__ . '/storage/uploads');
define('PROTECTED_PATH', __DIR__ . '/storage/protected');
define('CURRENCY_SYMBOL', '₹');
define('CURRENCY_CODE', 'INR');
