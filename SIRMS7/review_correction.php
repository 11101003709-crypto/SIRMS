<?php
require_once __DIR__ . '/includes/require_staff.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/audit.php';

$pageTitle = 'Review Correction Requests';
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/includes/csrf_check.php';
    $revisionId = filter_input(INPUT_POST, 'revision_id', FILTER_VALIDATE_INT);
    $action = (string)($_POST['action'] ?? '');
    $reason = trim((string)($_POST['return_reason'] ?? ''));
    $ack = isset($_POST['acknowledge_exceptions']) ? 1 : 0;

    try {
        if (!$revisionId) throw new RuntimeException('Invalid correction request.');
        if (!in_array($action, ['verify', 'return'], true)) throw new RuntimeException('Invalid review action.');
        if ($action === 'return' && ($reason === '' || mb_strlen($reason) > 300)) {
            throw new RuntimeException('Enter a return reason between 1 and 300 characters.');
        }

        $pdo->beginTransaction();
        $q = $pdo->prepare("SELECT pr.*, s.profile_version AS current_profile_version
            FROM profile_revisions pr JOIN students s ON s.student_id = pr.student_id
            WHERE pr.revision_id = :rid AND pr.status = 'Submitted' FOR UPDATE");
        $q->execute([':rid' => $revisionId]);
        $rev = $q->fetch(PDO::FETCH_ASSOC);
        if (!$rev) throw new RuntimeException('This request was already reviewed or is no longer available.');

        if ($action === 'verify') {
            $hasException = false;
            foreach (['dzongkhag_missing_reason','gewog_missing_reason','village_missing_reason','thram_missing_reason','house_missing_reason'] as $f) {
                if (!empty($rev[$f])) $hasException = true;
            }
            if ($hasException && !$ack) throw new RuntimeException('Acknowledge the missing-information declarations before verification.');

            $fields = ['full_name','email','mobile','year_of_completion','no_direct_contact',
                'present_address','emergency_contact_name','emergency_contact_relationship',
                'emergency_contact_phone','emergency_phone_unavailable','previous_institution',
                'previous_qualification','previous_completion_year','dzongkhag_id','gewog_id',
                'dzongkhag_missing_reason','gewog_missing_reason','village_name','village_missing_reason',
                'thram_number','thram_missing_reason','house_number','house_missing_reason'];
            $sets = [];
            $params = [':sid' => (int)$rev['student_id'], ':version' => (int)$rev['current_profile_version']];
            foreach ($fields as $f) {
                if (array_key_exists($f, $rev)) {
                    $sets[] = "$f = :$f";
                    $params[":$f"] = $rev[$f];
                }
            }
            $sets[] = 'profile_version = profile_version + 1';
            $sets[] = 'updated_at = CURRENT_TIMESTAMP';
            $upd = $pdo->prepare('UPDATE students SET '.implode(', ', $sets).' WHERE student_id = :sid AND profile_version = :version');
            $upd->execute($params);
            if ($upd->rowCount() !== 1) throw new RuntimeException('The student profile changed after this request was prepared. Reload and review the current revision.');

            $mark = $pdo->prepare("UPDATE profile_revisions SET status='Verified', return_reason=NULL,
                reviewed_by=:actor, reviewed_at=CURRENT_TIMESTAMP, missing_exceptions_acknowledged=:ack
                WHERE revision_id=:rid AND status='Submitted'");
            $mark->execute([':actor'=>(int)$_SESSION['user_id'], ':ack'=>$ack, ':rid'=>$revisionId]);
            if ($mark->rowCount() !== 1) throw new RuntimeException('The revision was already decided.');

            // Initial/returning enrolment confirmation is part of the same transaction.
            $en = $pdo->prepare("SELECT enrolment_id FROM enrolments WHERE student_id=:sid AND status='Provisional' FOR UPDATE");
            $en->execute([':sid'=>(int)$rev['student_id']]);
            $provisional = $en->fetchColumn();
            if ($provisional) {
                $reg = $pdo->prepare("UPDATE enrolments SET status='Registered', version=version+1, updated_at=CURRENT_TIMESTAMP
                    WHERE enrolment_id=:eid AND status='Provisional'");
                $reg->execute([':eid'=>(int)$provisional]);
                if ($reg->rowCount() !== 1) throw new RuntimeException('The provisional enrolment changed. Please review again.');
                sirms_audit($pdo, 'Enrolment', $provisional, 'ProfileVerificationRegisteredEnrolment', ['status']);
            }
            sirms_audit($pdo, 'ProfileRevision', $revisionId, 'Verified', $fields);
            sirms_audit($pdo, 'Student', $rev['student_id'], 'TrustedProfileUpdated', $fields);
            $message = 'Correction request verified. The trusted profile has been updated.';
        } else {
            $mark = $pdo->prepare("UPDATE profile_revisions SET status='Returned', return_reason=:reason,
                reviewed_by=:actor, reviewed_at=CURRENT_TIMESTAMP
                WHERE revision_id=:rid AND status='Submitted'");
            $mark->execute([':reason'=>$reason, ':actor'=>(int)$_SESSION['user_id'], ':rid'=>$revisionId]);
            if ($mark->rowCount() !== 1) throw new RuntimeException('The revision was already decided.');
            sirms_audit($pdo, 'ProfileRevision', $revisionId, 'Returned', [], $reason);
            $message = 'Correction request returned to the student. The verified profile was not changed.';
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('SIRMS review error: '.$e->getMessage());
        $error = $e->getMessage();
    }
}

$stmt = $pdo->query("SELECT pr.*, s.student_number FROM profile_revisions pr
    JOIN students s ON s.student_id=pr.student_id
    WHERE pr.status='Submitted' ORDER BY pr.created_at ASC");
$corrections = $stmt->fetchAll(PDO::FETCH_ASSOC);
require_once __DIR__ . '/includes/header.php';
?>
<div class="main-content">
 <div class="content-card">
  <h2 class="mb-3">Review Correction Requests</h2>
  <p class="text-muted">Review the submitted revision. The verified profile remains unchanged until verification succeeds.</p>
  <?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if (!$corrections): ?><div class="alert alert-info">There are no submitted correction requests.</div><?php endif; ?>
  <?php foreach ($corrections as $r): ?>
   <div class="card mb-4"><div class="card-header"><strong><?= htmlspecialchars($r['student_number']) ?></strong> · Submitted <?= htmlspecialchars($r['created_at'] ?? '') ?></div>
    <div class="card-body">
     <table class="table table-bordered">
      <?php foreach (['full_name'=>'Full Name','present_address'=>'Present Address','email'=>'Email','mobile'=>'Mobile','emergency_contact_name'=>'Emergency Contact','emergency_contact_relationship'=>'Relationship','emergency_contact_phone'=>'Emergency Phone','previous_institution'=>'Previous Institution','previous_qualification'=>'Previous Qualification','previous_completion_year'=>'Previous Completion Year','year_of_completion'=>'Year of Completion','village_name'=>'Village','thram_number'=>'Thram Number','house_number'=>'House Number'] as $key=>$label): ?>
       <?php if (array_key_exists($key,$r)): ?><tr><th><?= htmlspecialchars($label) ?></th><td><?= htmlspecialchars((string)($r[$key] ?? '')) ?></td></tr><?php endif; ?>
      <?php endforeach; ?>
      <?php foreach (['dzongkhag_missing_reason'=>'Dzongkhag exception','gewog_missing_reason'=>'Gewog exception','village_missing_reason'=>'Village exception','thram_missing_reason'=>'Thram exception','house_missing_reason'=>'House exception'] as $key=>$label): ?>
       <?php if (!empty($r[$key])): ?><tr><th><?= htmlspecialchars($label) ?></th><td><?= htmlspecialchars($r[$key]) ?></td></tr><?php endif; ?><?php endforeach; ?>
     </table>
     <form method="post" class="mb-3"><?php include __DIR__.'/includes/csrf_field.php'; ?><input type="hidden" name="revision_id" value="<?= (int)$r['revision_id'] ?>">
      <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="acknowledge_exceptions" id="ack<?= (int)$r['revision_id'] ?>"><label class="form-check-label" for="ack<?= (int)$r['revision_id'] ?>">I reviewed and acknowledge any missing-information declarations.</label></div>
      <button type="submit" name="action" value="verify" class="btn btn-success" onclick="return confirm('Verify this exact revision?')">Verify Correction</button>
     </form>
     <form method="post"><?php include __DIR__.'/includes/csrf_field.php'; ?><input type="hidden" name="revision_id" value="<?= (int)$r['revision_id'] ?>">
      <label class="form-label">Reason for returning</label><textarea name="return_reason" class="form-control mb-2" maxlength="300" required></textarea>
      <button type="submit" name="action" value="return" class="btn btn-warning">Return to Student</button>
     </form>
    </div></div>
  <?php endforeach; ?>
 </div>
</div>
<?php require_once __DIR__.'/includes/footer.php'; ?>
