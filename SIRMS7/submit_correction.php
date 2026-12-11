<?php
// submit_correction.php
// Changes a Draft or Returned correction to Submitted.
require_once __DIR__ . '/includes/require_login.php';
require_once __DIR__ . '/includes/db.php';

// ---------- A. Students only
if ($_SESSION['role'] !== 'Student' || $_SESSION['student_id'] === null) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- B. POST only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Please use the Submit button.');
}

require_once __DIR__ . '/includes/csrf_check.php';

// ---------- C. Read the revision ID
$revisionId = filter_input(INPUT_POST, 'revision_id', FILTER_VALIDATE_INT);

if (!$revisionId) {
    exit('Invalid correction request.');
}

// ---------- D. Submit only your own Draft or Returned correction
$sql = "UPDATE profile_revisions
        SET status = 'Submitted'
        WHERE revision_id = :rid
          AND student_id = :sid
          AND status IN ('Draft', 'Returned')";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':rid', $revisionId, PDO::PARAM_INT);
$stmt->bindValue(':sid', $_SESSION['student_id'], PDO::PARAM_INT);
$stmt->execute();

// ---------- E. Check whether a row was changed
if ($stmt->rowCount() === 1) {
    header('Location: my_corrections.php?submitted=1');
    exit;
}

http_response_code(403);
exit('This correction cannot be submitted.');