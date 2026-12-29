<?php
/**
 * HireSwipe — Shared Application Helpers
 */

function app_config(?string $key = null, $default = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
    }
    if ($key === null) {
        return $cfg;
    }
    $parts = explode('.', $key);
    $val = $cfg;
    foreach ($parts as $p) {
        if (!is_array($val) || !array_key_exists($p, $val)) {
            return $default;
        }
        $val = $val[$p];
    }
    return $val;
}

function __(string $key, ?string $fallback = null): string
{
    static $lang = null;
    if ($lang === null) {
        $lang = require __DIR__ . DIRECTORY_SEPARATOR . 'lang.php';
    }
    return $lang[$key] ?? $fallback ?? $key;
}

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $base = rtrim((string)app_config('base_url', '/HireSwipe'), '/');
    $path = ltrim($path, '/');
    return $path === '' ? $base . '/' : $base . '/' . $path;
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function media_url(?string $relativePath, string $type = 'avatar'): string
{
    if (!$relativePath) {
        return $type === 'logo'
            ? asset('img/default-company.svg')
            : asset('img/default-avatar.svg');
    }
    return url('shared/file.php?path=' . rawurlencode($relativePath));
}

function redirect_to(string $location): never
{
    header('Location: ' . $location);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

function consume_flashes(): array
{
    $items = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $items;
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit;
}

function format_salary($amount): string
{
    $sym = (string)app_config('currency_sym', '$');
    return $sym . number_format((float)$amount, 0, '.', ',');
}

function time_ago(string $datetime): string
{
    $ts = strtotime($datetime);
    if (!$ts) {
        return '';
    }
    $diff = time() - $ts;
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    return date('d M Y', $ts);
}

function get_industries(): array
{
    $stmt = db()->query('SELECT id, name, description FROM industries ORDER BY name ASC');
    return $stmt->fetchAll();
}

function get_company_preferences(): array
{
    $stmt = db()->query('SELECT id, name FROM company_preferences ORDER BY name ASC');
    return $stmt->fetchAll();
}

function generate_jitsi_meeting(int $jobId, string $candidateName): array
{
    $slug = preg_replace('/[^A-Za-z0-9]/', '', $candidateName);
    $slug = substr($slug ?: 'Candidate', 0, 18);
    $rand = bin2hex(random_bytes(4));
    $room = "HireSwipe-Job{$jobId}-{$slug}-{$rand}";
    $base = rtrim((string)app_config('features.jitsi_base_url', 'https://meet.jit.si/'), '/') . '/';
    return ['room' => $room, 'url' => $base . $room];
}

/**
 * Create an in-app notification respecting user's Notification Center settings.
 */
function create_notification(
    int $userId,
    string $role,
    string $title,
    string $message,
    string $type,
    ?string $relatedUrl = null,
    ?string $settingKey = null,
    ?string $iconOrImage = null
): void {
    try {
        $stmt = db()->prepare('SELECT * FROM notification_settings WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $settings = $stmt->fetch();

        if ($settings) {
            if ((int)$settings['master_enabled'] === 0) {
                return;
            }
            if ($settingKey !== null && array_key_exists($settingKey, $settings) && (int)$settings[$settingKey] === 0) {
                return;
            }
        }

        $ins = db()->prepare(
            'INSERT INTO notifications (user_id, role, title, message, type, related_url, icon_or_image)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([$userId, $role, mb_substr($title, 0, 160), mb_substr($message, 0, 500), $type, $relatedUrl, $iconOrImage]);
    } catch (Throwable $e) {
        error_log('[HireSwipe Notification] ' . $e->getMessage());
    }
}

/**
 * Create an interview if it doesn't already exist for (job_id, employer_id, job_seeker_id).
 * Sends notifications to both employer and job seeker.
 */
function ensure_interview(int $jobId, int $employerId, int $jobSeekerId, string $source = 'match'): array
{
    $pdo = db();
    $chk = $pdo->prepare(
        'SELECT * FROM interviews WHERE job_id = ? AND employer_id = ? AND job_seeker_id = ? LIMIT 1'
    );
    $chk->execute([$jobId, $employerId, $jobSeekerId]);
    $existing = $chk->fetch();
    if ($existing) {
        return ['created' => false, 'interview' => $existing];
    }

    $meta = $pdo->prepare(
        'SELECT j.title AS job_title, e.user_id AS emp_user_id, e.company_name, e.logo_path,
                s.user_id AS seeker_user_id, s.full_name, s.profile_picture_path
         FROM jobs j
         JOIN employer_profiles e ON e.id = j.employer_id
         JOIN job_seeker_profiles s ON s.id = ?
         WHERE j.id = ? AND e.id = ? LIMIT 1'
    );
    $meta->execute([$jobSeekerId, $jobId, $employerId]);
    $row = $meta->fetch();
    if (!$row) {
        return ['created' => false, 'interview' => null];
    }

    $meeting = generate_jitsi_meeting($jobId, $row['full_name']);
    $scheduledAt = date('Y-m-d H:i:s', strtotime('+2 days 10:00'));

    $ins = $pdo->prepare(
        'INSERT INTO interviews (job_id, employer_id, job_seeker_id, source, meeting_room, meeting_url, scheduled_at, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, \'scheduled\')'
    );
    $ins->execute([$jobId, $employerId, $jobSeekerId, $source, $meeting['room'], $meeting['url'], $scheduledAt]);
    $id = (int)$pdo->lastInsertId();

    // Notify both parties
    $titleEmp = $source === 'match' ? 'New Match Found!' : 'Invitation Accepted!';
    $msgEmp = $source === 'match'
        ? "You and {$row['full_name']} matched for {$row['job_title']}. Join link is ready."
        : "{$row['full_name']} accepted your invitation for {$row['job_title']}.";
    create_notification(
        (int)$row['emp_user_id'],
        'employer',
        $titleEmp,
        $msgEmp,
        $source === 'match' ? 'match_found' : 'interview_scheduled',
        'shared/interviews.php',
        $source === 'match' ? 'emp_match_found' : 'emp_meetings',
        $row['profile_picture_path']
    );

    $titleJs = $source === 'match' ? 'New Match Found!' : 'Interview Scheduled!';
    $msgJs = $source === 'match'
        ? "You matched with {$row['company_name']} for {$row['job_title']}! Join link is ready."
        : "Your interview with {$row['company_name']} for {$row['job_title']} is ready.";
    create_notification(
        (int)$row['seeker_user_id'],
        'job_seeker',
        $titleJs,
        $msgJs,
        $source === 'match' ? 'match_found' : 'interview_scheduled',
        'shared/interviews.php',
        $source === 'match' ? 'js_match_found' : 'js_meetings',
        $row['logo_path']
    );

    $chk->execute([$jobId, $employerId, $jobSeekerId]);
    return ['created' => true, 'interview' => $chk->fetch()];
}

function get_user_subscription(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT * FROM subscriptions WHERE user_id = ? AND is_deleted = 0 ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([$userId]);
    $sub = $stmt->fetch();

    if (!$sub) {
        // Fallback to user trial date
        $uStmt = db()->prepare('SELECT trial_ends_at, created_at FROM users WHERE id = ? LIMIT 1');
        $uStmt->execute([$userId]);
        $u = $uStmt->fetch();
        $endsAt = $u['trial_ends_at'] ?? date('Y-m-d H:i:s', strtotime('+14 days'));
        $sub = [
            'plan'      => 'trial',
            'price'     => 0,
            'currency'  => app_config('currency', 'AUD'),
            'status'    => strtotime($endsAt) < time() ? 'expired' : 'active',
            'starts_at' => $u['created_at'] ?? date('Y-m-d H:i:s'),
            'ends_at'   => $endsAt,
        ];
    }

    $isExpired = strtotime($sub['ends_at']) < time();
    $sub['is_expired'] = $isExpired;
    $sub['days_left'] = max(0, (int)ceil((strtotime($sub['ends_at']) - time()) / 86400));
    return $sub;
}

function unread_notification_count(int $userId, string $role): int
{
    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND role = ? AND is_read = 0 AND is_deleted = 0'
    );
    $stmt->execute([$userId, $role]);
    return (int)$stmt->fetchColumn();
}
