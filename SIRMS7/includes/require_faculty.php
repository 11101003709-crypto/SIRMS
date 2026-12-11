<?php
require_once __DIR__ . '/require_login.php';
if ($_SESSION['role'] !== 'Faculty') {
    http_response_code(403);
    exit('Access denied. Faculty only.');
}
