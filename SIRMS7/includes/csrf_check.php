<?php
$sentToken = (string)($_POST['csrf_token'] ?? '');
$sessionToken = (string)($_SESSION['csrf_token'] ?? '');
if ($sessionToken === '' || !hash_equals($sessionToken, $sentToken)) {
    http_response_code(403);
    exit('This form has expired. Refresh the page and try again.');
}
