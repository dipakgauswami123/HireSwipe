<?php
/**
 * Employer Invite Candidate API (PDF H3, H7 — prevents duplicate invite to same job)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}
require_csrf(true);

$employer = require_employer(true);
$employerId = (int)$employer['id'];
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;

$seekerId = (int)($body['job_seeker_id'] ?? 0);
$jobId = (int)($body['job_id'] ?? 0);
$message = trim((string)($body['message'] ?? ''));

if ($seekerId <= 0 || $jobId <= 0) {
    json_response(['ok' => false, 'message' => 'Please select a job and candidate.'], 400);
}
if (mb_strlen($message) > 500) {
    json_response(['ok' => false, 'message' => __('err_char_limit')], 400);
}

$pdo = db();
try {
    // Verify job belongs to this employer and is active
    $jStmt = $pdo->prepare('SELECT id, title FROM jobs WHERE id = ? AND employer_id = ? AND is_deleted = 0 LIMIT 1');
    $jStmt->execute([$jobId, $employerId]);
    $job = $jStmt->fetch();
    if (!$job) {
        json_response(['ok' => false, 'message' => 'Selected job not found.'], 404);
    }

    $sStmt = $pdo->prepare('SELECT id, user_id, full_name FROM job_seeker_profiles WHERE id = ? AND is_deleted = 0 LIMIT 1');
    $sStmt->execute([$seekerId]);
    $seeker = $sStmt->fetch();
    if (!$seeker) {
        json_response(['ok' => false, 'message' => __('empty_user_not_found')], 404);
    }

    if ((int)$seeker['user_id'] === (int)$employer['user_id']) {
        json_response(['ok' => false, 'message' => 'You cannot invite your own job seeker profile.'], 400);
    }

    // Duplicate prevention
    $chk = $pdo->prepare('SELECT id FROM invitations WHERE employer_id = ? AND job_seeker_id = ? AND job_id = ? AND is_deleted = 0 LIMIT 1');
    $chk->execute([$employerId, $seekerId, $jobId]);
    if ($chk->fetch()) {
        json_response(['ok' => false, 'message' => __('err_duplicate_invite')], 409);
    }

    $pdo->prepare(
        'INSERT INTO invitations (employer_id, job_seeker_id, job_id, message, status)
         VALUES (?, ?, ?, ?, \'pending\')'
    )->execute([$employerId, $seekerId, $jobId, $message !== '' ? $message : null]);

    create_notification(
        (int)$seeker['user_id'],
        'job_seeker',
        'New Job Invitation!',
        "{$employer['company_name']} invited you to {$job['title']}.",
        'invitation',
        'job-seeker/apply.php?tab=invited',
        'js_invitations',
        $employer['logo_path']
    );

    json_response(['ok' => true, 'message' => "Invitation sent to {$seeker['full_name']} for {$job['title']}!"]);
} catch (Throwable $e) {
    error_log('[HireSwipe Invite API] ' . $e->getMessage());
    json_response(['ok' => false, 'message' => __('err_generic')], 500);
}
