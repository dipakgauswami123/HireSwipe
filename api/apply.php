<?php
/**
 * Job Seeker Apply & Invitation Response API (PDF E2-E6, I1)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}
require_csrf(true);

$seeker = require_seeker(true);
$seekerId = (int)$seeker['id'];
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$action = (string)($body['action'] ?? '');
$pdo = db();

try {
    if ($action === 'apply') {
        $jobId = (int)($body['job_id'] ?? 0);
        if ($jobId <= 0) json_response(['ok' => false, 'message' => __('err_generic')], 400);

        $jStmt = $pdo->prepare(
            'SELECT j.id, j.title, j.employer_id, e.user_id AS emp_user_id, e.company_name
             FROM jobs j JOIN employer_profiles e ON e.id = j.employer_id
             WHERE j.id = ? AND j.is_deleted = 0 LIMIT 1'
        );
        $jStmt->execute([$jobId]);
        $job = $jStmt->fetch();
        if (!$job) json_response(['ok' => false, 'message' => __('empty_no_data')], 404);

        $chk = $pdo->prepare('SELECT applied, employer_interested FROM applications WHERE job_id = ? AND job_seeker_id = ? LIMIT 1');
        $chk->execute([$jobId, $seekerId]);
        $existing = $chk->fetch();
        if ($existing && (int)$existing['applied'] === 1) {
            json_response(['ok' => false, 'message' => __('err_duplicate_apply')], 409);
        }

        $pdo->prepare(
            'INSERT INTO applications (job_id, job_seeker_id, employer_id, applied, seeker_interested, status)
             VALUES (?, ?, ?, 1, 1, \'applied\')
             ON DUPLICATE KEY UPDATE applied = 1, seeker_interested = 1,
               status = IF(is_matched = 1, \'matched\', \'applied\'), updated_at = NOW()'
        )->execute([$jobId, $seekerId, (int)$job['employer_id']]);

        // Record accepted swipe too so job won't reappear on Home deck
        $pdo->prepare(
            'INSERT INTO job_swipes (job_seeker_id, job_id, action) VALUES (?, ?, \'accepted\')
             ON DUPLICATE KEY UPDATE action = \'accepted\', updated_at = NOW()'
        )->execute([$seekerId, $jobId]);

        // Check if employer already accepted this candidate
        $swChk = $pdo->prepare('SELECT action FROM candidate_swipes WHERE employer_id = ? AND job_seeker_id = ? LIMIT 1');
        $swChk->execute([(int)$job['employer_id'], $seekerId]);
        $empLiked = ($swChk->fetchColumn() === 'accepted') || ((int)($existing['employer_interested'] ?? 0) === 1);

        $matched = false;
        if ($empLiked) {
            $pdo->prepare(
                'UPDATE applications SET employer_interested = 1, is_matched = 1, status = \'matched\', matched_at = COALESCE(matched_at, NOW())
                 WHERE job_id = ? AND job_seeker_id = ?'
            )->execute([$jobId, $seekerId]);
            $iv = ensure_interview($jobId, (int)$job['employer_id'], $seekerId, 'match');
            $matched = (bool)$iv['interview'];
        } else {
            create_notification(
                (int)$job['emp_user_id'],
                'employer',
                'New Applicant!',
                "{$seeker['full_name']} applied to {$job['title']}.",
                'new_applicant',
                'employer/search.php?tab=applied',
                'emp_new_applicant',
                $seeker['profile_picture_path']
            );
        }

        json_response([
            'ok'            => true,
            'matched'       => $matched,
            'message'       => $matched ? __('msg_match_found') : "Applied to {$job['title']}!",
            'match_message' => __('msg_match_found'),
        ]);
    } elseif ($action === 'accept_invite' || $action === 'decline_invite') {
        $inviteId = (int)($body['invitation_id'] ?? 0);
        $iStmt = $pdo->prepare(
            'SELECT inv.*, j.title AS job_title, e.user_id AS emp_user_id, e.company_name
             FROM invitations inv
             JOIN jobs j ON j.id = inv.job_id
             JOIN employer_profiles e ON e.id = inv.employer_id
             WHERE inv.id = ? AND inv.job_seeker_id = ? AND inv.is_deleted = 0 LIMIT 1'
        );
        $iStmt->execute([$inviteId, $seekerId]);
        $inv = $iStmt->fetch();
        if (!$inv) json_response(['ok' => false, 'message' => __('empty_no_data')], 404);
        if ($inv['status'] !== 'pending') {
            json_response(['ok' => false, 'message' => 'This invitation has already been answered.'], 409);
        }

        if ($action === 'accept_invite') {
            $pdo->prepare('UPDATE invitations SET status = \'accepted\', responded_at = NOW() WHERE id = ?')->execute([$inviteId]);
            $pdo->prepare(
                'INSERT INTO applications (job_id, job_seeker_id, employer_id, applied, seeker_interested, employer_interested, status, is_matched, matched_at)
                 VALUES (?, ?, ?, 1, 1, 1, \'matched\', 1, NOW())
                 ON DUPLICATE KEY UPDATE applied = 1, seeker_interested = 1, employer_interested = 1, status = \'matched\', is_matched = 1, matched_at = COALESCE(matched_at, NOW())'
            )->execute([(int)$inv['job_id'], $seekerId, (int)$inv['employer_id']]);

            ensure_interview((int)$inv['job_id'], (int)$inv['employer_id'], $seekerId, 'invitation');

            json_response([
                'ok'      => true,
                'status'  => 'accepted',
                'message' => __('msg_invite_accepted'),
            ]);
        } else {
            $pdo->prepare('UPDATE invitations SET status = \'declined\', responded_at = NOW() WHERE id = ?')->execute([$inviteId]);
            create_notification(
                (int)$inv['emp_user_id'],
                'employer',
                'Invitation Declined',
                "{$seeker['full_name']} declined your invitation for {$inv['job_title']}.",
                'invitation',
                'employer/search.php?tab=invited',
                'emp_pending_applicant_reminders',
                $seeker['profile_picture_path']
            );
            json_response([
                'ok'      => true,
                'status'  => 'declined',
                'message' => __('msg_invite_declined'),
            ]);
        }
    } else {
        json_response(['ok' => false, 'message' => 'Invalid action.'], 400);
    }
} catch (Throwable $e) {
    error_log('[HireSwipe Apply API] ' . $e->getMessage());
    json_response(['ok' => false, 'message' => __('err_generic')], 500);
}
