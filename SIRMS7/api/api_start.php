
<?php
// api/api_start.php - the FIRST line of every API endpoint.
// Every answer is JSON, so we say so before anything else is sent.

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';

// Send a status code and a JSON body, then stop.
function send_json($status, $body) {
    http_response_code($status);
    echo json_encode($body, JSON_PRETTY_PRINT);
    exit;
}
