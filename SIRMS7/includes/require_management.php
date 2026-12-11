<?php
require_once __DIR__ . '/require_login.php';
if (!in_array($_SESSION['role'], ['Management', 'Registration', 'Registration Supervisor', 'Admin'], true)) {
    http_response_code(403);
    exit('Access denied. Aggregate reports only.');
}
