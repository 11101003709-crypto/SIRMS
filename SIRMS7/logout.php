<?php
// logout.php — end the user's session
require_once __DIR__ . '/includes/session.php';

// ---------- A. Logout must use POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Please use the Log out button.');
}

// ---------- B. Check the CSRF token
require_once __DIR__ . '/includes/csrf_check.php';

// ---------- C. Clear the session
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_unset();
session_destroy();

header('Location: login.php?logout=1');
exit;