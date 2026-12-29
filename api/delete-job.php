<?php
/**
 * Employer Soft-Delete Job Endpoint (PDF G7)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to(url('employer/search.php?tab=job'));
}
require_csrf(false);

$employer = require_employer(false);
$jobId = (int)($_POST['job_id'] ?? 0);

if ($jobId > 0) {
    $stmt = db()->prepare(
        'UPDATE jobs SET is_deleted = 1, deleted_at = NOW() WHERE id = ? AND employer_id = ? AND is_deleted = 0'
    );
    $stmt->execute([$jobId, (int)$employer['id']]);
    if ($stmt->rowCount() > 0) {
        flash('success', __('msg_job_deleted'));
    } else {
        flash('warning', __('empty_no_data'));
    }
}

redirect_to(url('employer/search.php?tab=job'));
