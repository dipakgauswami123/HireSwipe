<?php
/**
 * HireSwipe — PDO Database Connection Singleton
 */

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = app_config('db');
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $config['host'],
        $config['port'] ?? 3306,
        $config['name'],
        $config['charset'] ?? 'utf8mb4'
    );

    try {
        $pdo = new PDO($dsn, $config['user'], $config['password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        error_log('[HireSwipe DB Error] ' . $e->getMessage());
        http_response_code(503);
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
               || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'message' => __('err_generic')]);
        } else {
            echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>HireSwipe — Unavailable</title><style>body{font-family:system-ui,sans-serif;background:#f4f6fa;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:1rem}.card{background:#fff;border-radius:16px;padding:2rem;max-width:460px;box-shadow:0 8px 30px rgba(22,42,74,.1);text-align:center}h1{color:#162A4A;font-size:1.4rem;margin:0 0 .5rem}p{color:#5c687a;margin:0}</style></head><body><div class="card"><h1>Something went wrong please try again later.</h1><p>Please ensure MySQL is running and <code>database.sql</code> has been imported into <code>hireswipe_db</code>.</p></div></body></html>';
        }
        exit;
    }
}
