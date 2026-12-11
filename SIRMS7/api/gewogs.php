
<?php
// api/gewogs.php?dzongkhag_id=1 - the Gewogs of ONE Dzongkhag, as JSON (Week 11).

require_once __DIR__ . '/api_start.php';
require_once __DIR__ . '/api_login.php';

// ---------- A. GET only, staff only
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    send_json(405, [
        'ok' => false,
        'error' => 'Use GET for this endpoint.'
    ]);
}

if ($_SESSION['role'] !== 'Registration'
    && $_SESSION['role'] !== 'Admin') {
    send_json(403, [
        'ok' => false,
        'error' => 'Staff only.'
    ]);
}

// ---------- B. The id must be a whole number
if (!isset($_GET['dzongkhag_id'])
    || !ctype_digit($_GET['dzongkhag_id'])) {
    send_json(400, [
        'ok' => false,
        'error' => 'dzongkhag_id must be a whole number.'
    ]);
}

// ---------- C. Get this Dzongkhag's Gewogs, A to Z
$sql = 'SELECT gewog_id, gewog_name
        FROM gewogs
        WHERE dzongkhag_id = :id
        ORDER BY gewog_name';

$stmt = $pdo->prepare($sql);
$stmt->bindValue(
    ':id',
    (int) $_GET['dzongkhag_id'],
    PDO::PARAM_INT
);
$stmt->execute();

// ---------- D. A list of small objects: id and name
$gewogs = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $gewogs[] = [
        'id' => (int) $row['gewog_id'],
        'name' => $row['gewog_name']
    ];
}

if (count($gewogs) === 0) {
    send_json(404, [
        'ok' => false,
        'error' => 'No Gewogs found for that Dzongkhag.'
    ]);
}

send_json(200, [
    'ok' => true,
    'data' => $gewogs,
    'meta' => ['total' => count($gewogs)]
]);
