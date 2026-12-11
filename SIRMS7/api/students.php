<?php
// api/students.php?q=ma&page=1 — staff student search as JSON.
require_once __DIR__ . '/api_start.php';
require_once __DIR__ . '/api_login.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    send_json(405, ['ok' => false, 'error' => 'Use GET for this endpoint.']);
}

if (!in_array($_SESSION['role'], ['Registration', 'Admin'], true)) {
    send_json(403, ['ok' => false, 'error' => 'Registration or Admin access is required.']);
}

$q = trim($_GET['q'] ?? '');
$pageRaw = $_GET['page'] ?? '1';

if (!preg_match('/^[1-9][0-9]*$/', (string) $pageRaw)) {
    send_json(400, ['ok' => false, 'error' => 'page must be a positive whole number.']);
}

$page = (int) $pageRaw;
$perPage = 10;
$offset = ($page - 1) * $perPage;

$whereSql = '';
$params = [];

if ($q !== '') {
    $whereSql = 'WHERE (student_number = :exact OR full_name LIKE :contains)';
    $params[':exact'] = $q;
    $params[':contains'] = '%' . $q . '%';
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM students $whereSql");
foreach ($params as $key => $value) {
    $countStmt->bindValue($key, $value);
}
$countStmt->execute();
$total = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));

if ($page > $totalPages) {
    send_json(400, ['ok' => false, 'error' => 'Requested page is outside the available range.']);
}

$sql = "SELECT student_number, full_name, email, mobile,
               year_of_completion, no_direct_contact
        FROM students
        $whereSql
        ORDER BY student_number ASC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();

send_json(200, [
    'ok' => true,
    'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
    'meta' => [
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'total_pages' => $totalPages
    ]
]);
