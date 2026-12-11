<?php
// api/me.php — return the current account details and CSRF token.
require_once __DIR__ . '/api_start.php';
require_once __DIR__ . '/api_login.php';

send_json(200, [
    'ok' => true,
    'data' => [
        'user_id' => (int) $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'role' => $_SESSION['role'],
        'student_id' => $_SESSION['student_id'] === null
            ? null
            : (int) $_SESSION['student_id']
    ],
    'csrf_token' => $_SESSION['csrf_token']
]);
