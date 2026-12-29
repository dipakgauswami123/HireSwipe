<?php
/**
 * HireSwipe — CSRF Protection Helper
 */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(?string $token = null): bool
{
    if ($token === null) {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    }
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function require_csrf(bool $json = false): void
{
    if (!csrf_verify()) {
        if ($json) {
            json_response(['ok' => false, 'message' => __('err_csrf')], 403);
        }
        flash('danger', __('err_csrf'));
        $back = $_SERVER['HTTP_REFERER'] ?? url('index.php');
        redirect_to($back);
    }
}
