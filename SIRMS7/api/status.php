<?php
// api/status.php — public health check: is SIRMS running?
require_once __DIR__ . '/api_start.php';

send_json(200, [
    'ok' => true,
    'service' => 'SIRMS',
    'version' => 'Week 10',
    'time' => date('c')
]);
