<?php
require_once __DIR__ . '/require_login.php';
if (!in_array($_SESSION['role'], ['Registration Supervisor', 'Admin'], true)) {
    http_response_code(403);
    exit('Access denied. Registration Supervisor only.');
}
