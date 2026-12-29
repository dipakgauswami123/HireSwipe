<?php
/**
 * Safe Uploaded Media Server (avatars & logos only — CVs go through employer/view-cv.php)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$path = (string)($_GET['path'] ?? '');
$clean = ltrim(str_replace(['..', '\\'], ['', '/'], $path), '/');

if (!preg_match('#^(avatars|logos)/[A-Za-z0-9_\-\.]+\.(jpg|jpeg|png)$#i', $clean)) {
    http_response_code(404);
    exit;
}

$full = rtrim(app_config('uploads.base_dir'), '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);
if (!is_file($full)) {
    http_response_code(404);
    exit;
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($full);
if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
    http_response_code(403);
    exit;
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($full));
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');
readfile($full);
exit;
