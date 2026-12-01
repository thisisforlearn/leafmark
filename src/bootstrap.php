<?php
declare(strict_types=1);

$LEAFMARK_CONFIG = require __DIR__ . '/../config.php';

date_default_timezone_set('UTC');

$sessionDir = $LEAFMARK_CONFIG['session_dir'];
if (!is_dir($sessionDir)) mkdir($sessionDir, 0775, true);
if (is_writable($sessionDir)) {
    session_save_path($sessionDir);
}

$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('leafmark_session');
session_set_cookie_params([
    'lifetime' => 60 * 60 * 24 * 30,
    'path' => '/',
    'secure' => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Router.php';
require_once __DIR__ . '/Services/Gamification.php';
require_once __DIR__ . '/Services/UploadService.php';
require_once __DIR__ . '/Controllers/AuthController.php';
require_once __DIR__ . '/Controllers/BookController.php';
require_once __DIR__ . '/Controllers/ProfileController.php';
require_once __DIR__ . '/Controllers/AdminController.php';
require_once __DIR__ . '/Controllers/ApiController.php';

error_reporting(E_ALL);
if (($LEAFMARK_CONFIG['app_env'] ?? 'production') === 'production') {
    ini_set('display_errors', '0');
} else {
    ini_set('display_errors', '1');
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

db(); // init
