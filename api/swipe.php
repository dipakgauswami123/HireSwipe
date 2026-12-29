<?php
/**
 * AJAX Swipe Endpoint (Accept / Reject) for both Job Seeker and Employer
 * Handles mutual interest matching & automatic Jitsi interview creation (PDF D2-D4, F2, I1, I3)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}
require_csrf(true);

$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$role = (string)($body['role'] ?? '');
$targetId = (int)($body['target_id'] ?? 0);
$action = (string)($body['action'] ?? '');

if (!in_array($action, ['accepted', 'rejected'], true) || $targetId <= 0) {
    json_response(['ok' => false, 'message' => __('err_generic')], 400);
}

$pdo = db();

try {
    if ($role === 'job_seeker') {
        $seeker = require_seeker(true);
        $seekerId = (int)$seeker['id'];

        $jStmt = $pdo->prepare('SELECT id, employer_id, title FROM jobs WHERE id = ? AND is_deleted = 0 LIMIT 1');
        $jStmt->execute([$targetId]);
        $job = $jStmt->fetch();
        if (!$job) {
            json_response(['ok' => false, 'message' => __('empty_no_data')], 404);
        }
        $employerId = (int)$job['employer_id'];

        // Record job swipe (rejected jobs never reappear)
        $pdo->prepare(
            'INSERT INTO job_swipes (job_seeker_id, job_id, action)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE action = VALUES(action), updated_at = NOW()'
        )->execute([$seekerId, $targetId, $action]);

        if ($action === 'rejected') {
            json_response(['ok' => true, 'matched' => false, 'message' => 'Job skipped. It will not appear again.']);
        }

        // Upsert seeker interest in applications table
        $pdo->prepare(
            'INSERT INTO applications (job_id, job_seeker_id, employer_id, seeker_interested, status)
             VALUES (?, ?, ?, 1, \'interested\')
             ON DUPLICATE KEY UPDATE seeker_interested = 1,
               status = IF(is_matched = 1, \'matched\', IF(applied = 1, \'applied\', \'interested\')),
               updated_at = NOW()'
        )->execute([$targetId, $seekerId, $employerId]);

        // Check if employer already showed interest in this candidate (via candidate swipe or application)
        $chkEmpSwipe = $pdo->prepare(
            'SELECT action FROM candidate_swipes WHERE employer_id = ? AND job_seeker_id = ? LIMIT 1'
        );
        $chkEmpSwipe->execute([$employerId, $seekerId]);
        $empSwipe = $chkEmpSwipe->fetchColumn();

        $chkApp = $pdo->prepare(
            'SELECT employer_interested, is_matched FROM applications WHERE job_id = ? AND job_seeker_id = ? LIMIT 1'
        );
        $chkApp->execute([$targetId, $seekerId]);
        $appRow = $chkApp->fetch();

        $matched = false;
        if ($empSwipe === 'accepted' || ((int)($appRow['employer_interested'] ?? 0) === 1)) {
            $pdo->prepare(
                'UPDATE applications SET employer_interested = 1, is_matched = 1, status = \'matched\', matched_at = COALESCE(matched_at, NOW())
                 WHERE job_id = ? AND job_seeker_id = ?'
            )->execute([$targetId, $seekerId]);
            $iv = ensure_interview($targetId, $employerId, $seekerId, 'match');
            $matched = (bool)$iv['interview'];
        } else {
            // Notify employer of interest (respecting settings)
            $eu = $pdo->prepare('SELECT user_id FROM employer_profiles WHERE id = ? LIMIT 1');
            $eu->execute([$employerId]);
            $empUserId = (int)$eu->fetchColumn();
            if ($empUserId > 0) {
                create_notification(
                    $empUserId,
                    'employer',
                    'Candidate Interested!',
                    "{$seeker['full_name']} showed interest in {$job['title']}.",
                    'new_applicant',
                    'employer/home.php',
                    'emp_new_applicant',
                    $seeker['profile_picture_path']
                );
            }
        }

        json_response([
            'ok'            => true,
            'matched'       => $matched,
            'message'       => $matched ? __('msg_match_found') : 'Interest recorded! We\'ll notify you if they match.',
            'match_message' => __('msg_match_found'),
        ]);
    } elseif ($role === 'employer') {
        $employer = require_employer(true);
        $employerId = (int)$employer['id'];

        $sStmt = $pdo->prepare('SELECT id, user_id, full_name, profile_picture_path FROM job_seeker_profiles WHERE id = ? AND is_deleted = 0 LIMIT 1');
        $sStmt->execute([$targetId]);
        $seeker = $sStmt->fetch();
        if (!$seeker) {
            json_response(['ok' => false, 'message' => __('empty_user_not_found')], 404);
        }

        // Prevent employer swiping their own dual-role seeker profile
        if ((int)$seeker['user_id'] === (int)$employer['user_id']) {
            json_response(['ok' => false, 'message' => 'Cannot swipe on your own profile.'], 400);
        }

        $pdo->prepare(
            'INSERT INTO candidate_swipes (employer_id, job_seeker_id, action)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE action = VALUES(action), updated_at = NOW()'
        )->execute([$employerId, $targetId, $action]);

        if ($action === 'rejected') {
            json_response(['ok' => true, 'matched' => false, 'message' => 'Candidate skipped. They will not appear again.']);
        }

        // Check all active jobs of this employer where this seeker already showed interest or applied!
        $mStmt = $pdo->prepare(
            'SELECT a.job_id, j.title
             FROM applications a
             JOIN jobs j ON j.id = a.job_id AND j.is_deleted = 0
             WHERE a.employer_id = ? AND a.job_seeker_id = ? AND a.seeker_interested = 1 AND a.is_deleted = 0'
        );
        $mStmt->execute([$employerId, $targetId]);
        $matches = $mStmt->fetchAll();

        $matchedAny = false;
        foreach ($matches as $m) {
            $jobId = (int)$m['job_id'];
            $pdo->prepare(
                'UPDATE applications SET employer_interested = 1, is_matched = 1, status = \'matched\', matched_at = COALESCE(matched_at, NOW())
                 WHERE job_id = ? AND job_seeker_id = ?'
            )->execute([$jobId, $targetId]);
            $iv = ensure_interview($jobId, $employerId, $targetId, 'match');
            if ($iv['interview']) {
                $matchedAny = true;
            }
        }

        json_response([
            'ok'            => true,
            'matched'       => $matchedAny,
            'message'       => $matchedAny ? __('msg_match_found') : 'Interest saved! When they like your job, an interview is created.',
            'match_message' => __('msg_match_found'),
        ]);
    } else {
        json_response(['ok' => false, 'message' => 'Invalid role.'], 400);
    }
} catch (Throwable $e) {
    error_log('[HireSwipe Swipe API] ' . $e->getMessage());
    json_response(['ok' => false, 'message' => __('err_generic')], 500);
}
