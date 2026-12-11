<?php
// includes/require_student.php
require_once __DIR__ . '/require_login.php';

if ($_SESSION['role'] !== 'Student' || empty($_SESSION['student_id'])) {
    http_response_code(403);
    $pageTitle = 'Access Denied';
    require __DIR__ . '/header.php';
    echo '<h2>Access denied</h2><p>This page is only available to Student accounts.</p>';
    require __DIR__ . '/footer.php';
    exit;
}