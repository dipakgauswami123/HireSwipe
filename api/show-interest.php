<?php
/**
 * Employer "Show Interest" in Applicant (PDF H6, I1)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}
require_csrf(true);

$employer = require_employer(true);
$employerId = (int)$employer['id'];
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$appId = (int)($body['application_id'] ?? 0);

if ($appId <= 0) {
    json_response(['ok' => false, 'message' => __('err_generic')], 400);
}

$pdo = db();
try {
    $stmt = $pdo->prepare(
        'SELECT a.*, j.title AS job_title
         FROM applications a
         JOIN jobs j ON j.id = a.job_id
         WHERE a.id = ? AND a.employer_id = ? AND a.is_deleted = 0 LIMIT 1'
    );
    $stmt->execute([$appId, $employerId]);
    $app = $stmt->fetch();
    if (!$app) {
        json_response(['ok' => false, 'message' => __('empty_no_data')], 404);
    }

    $pdo->prepare(
        'UPDATE applications SET employer_interested = 1, is_matched = 1, status = \'matched\', matched_at = COALESCE(matched_at, NOW())
         WHERE id = ?'
    )->execute([$appId]);

    $pdo->prepare(
        'INSERT INTO candidate_swipes (employer_id, job_seeker_id, job_id, action) VALUES (?, ?, ?, \'accepted\')
         ON DUPLICATE KEY UPDATE action = \'accepted\', updated_at = NOW()'
    )->execute([$employerId, (int)$app['job_seeker_id'], (int)$app['job_id']]);

    ensure_interview((int)$app['job_id'], $employerId, (int)$app['job_seeker_id'], 'match');

    json_response([
        'ok'            => true,
        'matched'       => true,
        'message'       => __('msg_match_found'),
        'match_message' => __('msg_match_found'),
    ]);
} catch (Throwable $e) {
    error_log('[HireSwipe ShowInterest API] ' . $e->getMessage());
    json_response(['ok' => false, 'message' => __('err_generic')], 500);
}
