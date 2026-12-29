<?php
/**
 * Switch User Role without logging out (PDF K5)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_auth();
$userId = (int)$user['id'];
$current = active_role();
$target = ($current === 'employer') ? 'job_seeker' : 'employer';

if ($target === 'employer') {
    if (current_employer_profile($userId)) {
        set_active_role('employer');
        flash('success', 'Switched to Employer mode.');
        redirect_to(url('employer/home.php'));
    } else {
        flash('info', __('msg_create_employer'));
        redirect_to(url('setup/employer.php'));
    }
} else {
    if (current_seeker_profile($userId)) {
        set_active_role('job_seeker');
        flash('success', 'Switched to Job Seeker mode.');
        redirect_to(url('job-seeker/home.php'));
    } else {
        flash('info', __('msg_create_employee'));
        redirect_to(url('setup/job-seeker.php'));
    }
}
