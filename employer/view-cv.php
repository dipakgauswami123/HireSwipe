<?php
/**
 * Authorized PDF CV Download for Employers (or Job Seeker viewing own CV)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_auth();
$seekerId = (int)($_GET['seeker_id'] ?? 0);
if ($seekerId <= 0) {
    http_response_code(400);
    exit('Invalid request.');
}

$stmt = db()->prepare('SELECT * FROM job_seeker_profiles WHERE id = ? AND is_deleted = 0 LIMIT 1');
$stmt->execute([$seekerId]);
$seeker = $stmt->fetch();
if (!$seeker || empty($seeker['cv_path'])) {
    http_response_code(404);
    exit('CV not found.');
}

// Authorized if user owns the seeker profile OR has an active employer profile
$isOwner = ((int)$seeker['user_id'] === (int)$user['id']);
$isEmployer = (bool)current_employer_profile((int)$user['id']);
if (!$isOwner && !$isEmployer) {
    http_response_code(403);
    exit('Access denied.');
}

$clean = ltrim(str_replace(['..', '\\'], ['', '/'], $seeker['cv_path']), '/');
$full = rtrim(app_config('uploads.base_dir'), '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);
if (!is_file($full)) {
    http_response_code(404);
    exit('File missing on server.');
}

$dlName = preg_replace('/[^A-Za-z0-9\.\-\_]/', '_', $seeker['cv_original_name'] ?: 'candidate_cv.pdf');
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $dlName . '"');
header('Content-Length: ' . filesize($full));
header('X-Content-Type-Options: nosniff');
readfile($full);
exit;
