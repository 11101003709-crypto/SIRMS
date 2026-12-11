<?php
// api/student.php?number=T001 — return one student's profile as JSON.
require_once __DIR__ . '/api_start.php';
require_once __DIR__ . '/api_login.php';
require_once __DIR__ . '/../includes/db_functions.php';

// This endpoint only reads data.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    send_json(405, ['ok' => false, 'error' => 'Use GET for this endpoint.']);
}

$number = trim($_GET['number'] ?? '');

if ($number === '') {
    send_json(400, ['ok' => false, 'error' => 'The number parameter is required.']);
}

// Reuse the Week 7 shared database function.
$student = find_student($pdo, $number);

if ($student === false) {
    send_json(404, ['ok' => false, 'error' => 'Student not found.']);
}

// Students may only read their own profile. Staff can read any student profile.
if ($_SESSION['role'] === 'Student'
    && (int) $student['student_id'] !== (int) ($_SESSION['student_id'] ?? 0)) {
    send_json(403, ['ok' => false, 'error' => 'You can only access your own profile.']);
}

// Return an explicit allow-list; never expose the full database row.
$data = [
    'student_number' => $student['student_number'],
    'full_name' => $student['full_name'],
    'email' => $student['email'],
    'mobile' => $student['mobile'],
    'year_of_completion' => $student['year_of_completion'] ?? null,
    'no_direct_contact' => ((int) $student['no_direct_contact'] === 1)
];

send_json(200, ['ok' => true, 'data' => $data]);
