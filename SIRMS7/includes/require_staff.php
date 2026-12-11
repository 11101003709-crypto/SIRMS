<?php
require_once __DIR__ . '/require_login.php';
$allowed = ['Registration', 'Registration Supervisor', 'Admin', 'System Administrator'];
if (!in_array($_SESSION['role'], $allowed, true)) {
    http_response_code(403);
    exit('Access denied. Registration staff only.');
}
