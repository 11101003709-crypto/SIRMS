<?php
// api/api_login.php — shared API authentication guard.
// Include after api_start.php. Unlike require_login.php, this returns JSON
// instead of redirecting an API client to an HTML login page.

if (!isset($_SESSION['user_id'])) {
    send_json(401, [
        'ok' => false,
        'error' => 'Authentication required. Please log in first.'
    ]);
}

// Apply the same 30-minute idle timeout used by the website pages.
$apiMaxIdle = 30 * 60;

if (isset($_SESSION['last_activity'])
    && time() - (int) $_SESSION['last_activity'] > $apiMaxIdle) {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }

    session_destroy();

    send_json(401, [
        'ok' => false,
        'error' => 'Session expired. Please log in again.'
    ]);
}

$_SESSION['last_activity'] = time();
