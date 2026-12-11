<?php
// api/submit_correction.php — submit the logged-in student's own correction.
require_once __DIR__ . '/api_start.php';
require_once __DIR__ . '/api_login.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    send_json(405, ['ok' => false, 'error' => 'Use POST for this endpoint.']);
}

if ($_SESSION['role'] !== 'Student' || empty($_SESSION['student_id'])) {
    send_json(403, ['ok' => false, 'error' => 'Only a linked student account can submit corrections.']);
}

// Week 10 sends the CSRF token in the X-CSRF-Token request header.
$sentToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!is_string($sentToken) || !hash_equals($_SESSION['csrf_token'], $sentToken)) {
    send_json(403, ['ok' => false, 'error' => 'Missing or invalid CSRF token.']);
}

$revisionRaw = $_POST['revision_id'] ?? '';
if (!is_string($revisionRaw) || !ctype_digit($revisionRaw) || (int) $revisionRaw < 1) {
    send_json(400, ['ok' => false, 'error' => 'revision_id must be a positive integer.']);
}
$revisionId = (int) $revisionRaw;

// Check ownership and current state before attempting the transition.
$check = $pdo->prepare(
    'SELECT revision_id, student_id, status
     FROM profile_revisions
     WHERE revision_id = :revision_id'
);
$check->execute(['revision_id' => $revisionId]);
$revision = $check->fetch(PDO::FETCH_ASSOC);

if (!$revision) {
    send_json(404, ['ok' => false, 'error' => 'Correction request not found.']);
}

if ((int) $revision['student_id'] !== (int) $_SESSION['student_id']) {
    send_json(403, ['ok' => false, 'error' => 'You can only submit your own correction request.']);
}

if (!in_array($revision['status'], ['Draft', 'Returned'], true)) {
    send_json(409, ['ok' => false, 'error' => 'This correction request has already been submitted or closed.']);
}

$update = $pdo->prepare(
    "UPDATE profile_revisions
     SET status = 'Submitted'
     WHERE revision_id = :revision_id
       AND student_id = :student_id
       AND status IN ('Draft', 'Returned')"
);
$update->execute([
    'revision_id' => $revisionId,
    'student_id' => (int) $_SESSION['student_id']
]);

if ($update->rowCount() !== 1) {
    send_json(409, ['ok' => false, 'error' => 'The correction request changed before it could be submitted.']);
}

send_json(200, [
    'ok' => true,
    'message' => 'Correction request submitted successfully.',
    'revision_id' => $revisionId,
    'status' => 'Submitted'
]);
