
<?php
// api/report.php — numbers for the SIRMS report page (Week 11).
require_once __DIR__ . '/api_start.php';
require_once __DIR__ . '/api_login.php';

// A. GET only, staff only
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    send_json(405, [
        'ok' => false,
        'error' => 'Use GET for this endpoint.'
    ]);
}

if (
    $_SESSION['role'] !== 'Registration' &&
    $_SESSION['role'] !== 'Admin'
) {
    send_json(403, [
        'ok' => false,
        'error' => 'Staff only.'
    ]);
}

// B. Total students
$countStmt = $pdo->query('SELECT COUNT(*) FROM students');
$total = (int) $countStmt->fetchColumn();

// C. Students per programme
$sql = 'SELECT p.programme_code,
               COUNT(DISTINCT e.student_id) AS how_many
        FROM programmes p
        LEFT JOIN cohorts c ON c.programme_id = p.programme_id
        LEFT JOIN enrolments e ON e.cohort_id = c.cohort_id
        GROUP BY p.programme_code
        ORDER BY p.programme_code';

$stmt = $pdo->query($sql);
$byProgramme = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $byProgramme[] = [
        'label' => $row['programme_code'],
        'count' => (int) $row['how_many']
    ];
}

// D. Corrections per status
$sql = 'SELECT status, COUNT(*) AS how_many
        FROM profile_revisions
        GROUP BY status
        ORDER BY status';

$stmt = $pdo->query($sql);
$byStatus = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $byStatus[] = [
        'label' => $row['status'],
        'count' => (int) $row['how_many']
    ];
}

// E. Send everything in one answer
send_json(200, [
    'ok' => true,
    'data' => [
        'total_students' => $total,
        'students_by_programme' => $byProgramme,
        'corrections_by_status' => $byStatus
    ]
]);
