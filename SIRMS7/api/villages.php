
<?php
// api/villages.php?gewog_id=1 - the Villages of ONE Gewog, as JSON (Week 11).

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
if (!isset($_GET['gewog_id'])
    || !ctype_digit($_GET['gewog_id'])) {
    send_json(400, [
        'ok' => false,
        'error' => 'gewog_id must be a whole number.'
    ]);
}

// ---------- C. Get this Gewog's Villages, A to Z
$sql = 'SELECT village_id, village_name
        FROM villages
        WHERE gewog_id = :id
        ORDER BY village_name';

$stmt = $pdo->prepare($sql);
$stmt->bindValue(
    ':id',
    (int) $_GET['gewog_id'],
    PDO::PARAM_INT
);
$stmt->execute();

// ---------- D. A list of small objects: id and name
$villages = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $villages[] = [
        'id' => (int) $row['village_id'],
        'name' => $row['village_name']
    ];
}

if (count($villages) === 0) {
    send_json(404, [
        'ok' => false,
        'error' => 'No Villages found for that Gewog.'
    ]);
}

send_json(200, [
    'ok' => true,
    'data' => $villages,
    'meta' => ['total' => count($villages)]
]);
