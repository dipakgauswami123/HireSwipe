<?php
/**
 * HireSwipe — Application Bootstrap
 */

// Safe error handling: never expose raw PHP/DB errors to users
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/auth.php';

date_default_timezone_set((string)app_config('timezone', 'Australia/Sydney'));

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'secure'   => $isHttps,
        'samesite' => 'Lax',
    ]);
    session_name('HIRESWIPESESSID');
    session_start();
}

// Keep trial expiry flag easy to check in UI
if (!empty($_SESSION['user_id'])) {
    csrf_token();
}
