<?php
/**
 * Notifications AJAX API (Mark read / Mark all read / Persist setting toggle)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_auth(true);
$userId = (int)$user['id'];
$role = active_role() ?: 'job_seeker';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $count = unread_notification_count($userId, $role);
    json_response(['ok' => true, 'unread' => $count]);
}

require_csrf(true);
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$action = (string)($body['action'] ?? '');
$pdo = db();

try {
    if ($action === 'mark_all_read') {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND role = ?')->execute([$userId, $role]);
        json_response(['ok' => true, 'unread' => 0]);
    } elseif ($action === 'mark_read') {
        $nid = (int)($body['id'] ?? 0);
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([$nid, $userId]);
        json_response(['ok' => true, 'unread' => unread_notification_count($userId, $role)]);
    } elseif ($action === 'toggle_setting') {
        $allowedKeys = [
            'master_enabled', 'js_relevant_jobs', 'js_match_found', 'js_invitations',
            'js_meetings', 'js_meeting_reminders', 'js_pending_invitation_reminders',
            'emp_new_applicant', 'emp_match_found', 'emp_meetings', 'emp_meeting_reminders',
            'emp_pending_applicant_reminders', 'promotional', 'plan_renewal',
        ];
        $key = (string)($body['key'] ?? '');
        $val = !empty($body['value']) ? 1 : 0;
        if (!in_array($key, $allowedKeys, true)) {
            json_response(['ok' => false, 'message' => 'Invalid setting.'], 400);
        }
        $pdo->prepare('INSERT IGNORE INTO notification_settings (user_id) VALUES (?)')->execute([$userId]);
        $pdo->prepare("UPDATE notification_settings SET `{$key}` = ? WHERE user_id = ?")->execute([$val, $userId]);
        json_response(['ok' => true, 'key' => $key, 'value' => $val, 'message' => 'Notification setting saved.']);
    }
    json_response(['ok' => false, 'message' => 'Invalid action.'], 400);
} catch (Throwable $e) {
    error_log('[HireSwipe Notif API] ' . $e->getMessage());
    json_response(['ok' => false, 'message' => __('err_generic')], 500);
}
