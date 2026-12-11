<?php
// delete_draft.php
// Deletes a Draft correction (never a submitted one).
require_once __DIR__ . '/includes/require_login.php';
require_once __DIR__ . '/includes/db.php';

// ---------- A. Students only
if ($_SESSION['role'] !== 'Student' || $_SESSION['student_id'] === null) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- B. POST only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Please use the button.');
}

require_once __DIR__ . '/includes/csrf_check.php';

// ---------- C. Read the revision ID
$revisionId = filter_input(INPUT_POST, 'revision_id', FILTER_VALIDATE_INT);

if (!$revisionId) {
    exit('Invalid correction request.');
}

// ---------- D. Delete only your own Draft
$sql = "DELETE FROM profile_revisions
        WHERE revision_id = :rid
          AND student_id = :sid
          AND status = 'Draft'";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':rid', $revisionId, PDO::PARAM_INT);
$stmt->bindValue(':sid', $_SESSION['student_id'], PDO::PARAM_INT);
$stmt->execute();

// ---------- E. Check whether a row was deleted
if ($stmt->rowCount() === 1) {
    header('Location: my_corrections.php?deleted=1');
    exit;
}

http_response_code(403);
exit('Only your own Draft can be deleted. Submitted ones are kept.');