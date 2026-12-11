<?php
// Revalidate account status and role on EVERY protected request (AT01).
require_once __DIR__ . '/session.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$maxIdle = 30 * 60;
if (isset($_SESSION['last_activity']) && time() - (int)$_SESSION['last_activity'] > $maxIdle) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    header('Location: login.php?timeout=1');
    exit;
}

require_once __DIR__ . '/db.php';
$stmt = $pdo->prepare('SELECT user_id, username, role, student_id, is_active, must_change_password FROM users WHERE user_id = :id LIMIT 1');
$stmt->execute([':id' => (int)$_SESSION['user_id']]);
$current = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$current || (int)$current['is_active'] !== 1) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php?disabled=1');
    exit;
}

// Role, student link and account changes take effect on the next request.
$_SESSION['username'] = $current['username'];
$_SESSION['role'] = $current['role'];
$_SESSION['student_id'] = $current['student_id'];
$_SESSION['must_change_password'] = (int)$current['must_change_password'];
$_SESSION['last_activity'] = time();

if ($_SESSION['must_change_password'] && basename($_SERVER['PHP_SELF']) !== 'change_password.php') {
    header('Location: change_password.php');
    exit;
}
