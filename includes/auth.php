<?php
/**
 * HireSwipe — Authentication, Role Resolution & Authorization
 */

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $cached = null;
    if ($cached !== null && (int)$cached['id'] === (int)$_SESSION['user_id']) {
        return $cached;
    }
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? AND is_deleted = 0 LIMIT 1');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }
    $cached = $user;
    return $cached;
}

function current_employer_profile(?int $userId = null): ?array
{
    $userId = $userId ?? (current_user()['id'] ?? null);
    if (!$userId) return null;
    $stmt = db()->prepare(
        'SELECT ep.*, i.name AS industry_name
         FROM employer_profiles ep
         JOIN industries i ON i.id = ep.industry_id
         WHERE ep.user_id = ? AND ep.is_deleted = 0 LIMIT 1'
    );
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}

function current_seeker_profile(?int $userId = null): ?array
{
    $userId = $userId ?? (current_user()['id'] ?? null);
    if (!$userId) return null;
    $stmt = db()->prepare(
        'SELECT * FROM job_seeker_profiles WHERE user_id = ? AND is_deleted = 0 LIMIT 1'
    );
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}

function active_role(): ?string
{
    $user = current_user();
    if (!$user) return null;

    $hasEmp = (bool)current_employer_profile((int)$user['id']);
    $hasJs  = (bool)current_seeker_profile((int)$user['id']);

    $role = $_SESSION['active_role'] ?? $user['active_role'] ?? null;
    if ($role === 'employer' && $hasEmp) return 'employer';
    if ($role === 'job_seeker' && $hasJs) return 'job_seeker';

    if ($hasEmp) {
        set_active_role('employer');
        return 'employer';
    }
    if ($hasJs) {
        set_active_role('job_seeker');
        return 'job_seeker';
    }
    return null;
}

function set_active_role(string $role): void
{
    if (!in_array($role, ['employer', 'job_seeker'], true)) return;
    $_SESSION['active_role'] = $role;
    if (!empty($_SESSION['user_id'])) {
        db()->prepare('UPDATE users SET active_role = ? WHERE id = ?')->execute([$role, (int)$_SESSION['user_id']]);
    }
}

/**
 * PDF Rule A4:
 * - Both exist -> employer Home
 * - Only employer -> employer Home
 * - Only job seeker -> job seeker Home
 * - Neither -> role selection (B1)
 */
function post_login_redirect(int $userId): string
{
    $hasEmp = (bool)current_employer_profile($userId);
    $hasJs  = (bool)current_seeker_profile($userId);

    if ($hasEmp) {
        set_active_role('employer');
        return url('employer/home.php');
    }
    if ($hasJs) {
        set_active_role('job_seeker');
        return url('job-seeker/home.php');
    }
    return url('auth/role-select.php');
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['login_time'] = time();
}

function require_auth(bool $json = false): array
{
    $user = current_user();
    if (!$user) {
        if ($json) {
            json_response(['ok' => false, 'message' => 'Please sign in to continue.'], 401);
        }
        redirect_to(url('auth/login.php'));
    }
    return $user;
}

function require_employer(bool $json = false): array
{
    $user = require_auth($json);
    $profile = current_employer_profile((int)$user['id']);
    if (!$profile) {
        if ($json) {
            json_response(['ok' => false, 'message' => __('msg_create_employer')], 403);
        }
        flash('info', __('msg_create_employer'));
        redirect_to(url('setup/employer.php'));
    }
    set_active_role('employer');
    return $profile;
}

function require_seeker(bool $json = false): array
{
    $user = require_auth($json);
    $profile = current_seeker_profile((int)$user['id']);
    if (!$profile) {
        if ($json) {
            json_response(['ok' => false, 'message' => __('msg_create_employee')], 403);
        }
        flash('info', __('msg_create_employee'));
        redirect_to(url('setup/job-seeker.php'));
    }
    set_active_role('job_seeker');
    return $profile;
}

function require_any_profile(): string
{
    require_auth();
    $role = active_role();
    if (!$role) {
        redirect_to(url('auth/role-select.php'));
    }
    return $role;
}
