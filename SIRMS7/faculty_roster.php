<?php
require_once __DIR__ . '/includes/require_faculty.php';
require_once __DIR__ . '/includes/db.php';
$pageTitle='Assigned Cohort Roster';
$q=$pdo->prepare("SELECT c.cohort_id,c.cohort_code,p.programme_code,p.programme_name
 FROM faculty_assignments fa JOIN cohorts c ON c.cohort_id=fa.cohort_id
 JOIN programmes p ON p.programme_id=c.programme_id
 WHERE fa.user_id=:uid AND fa.is_active=1 AND c.is_active=1 ORDER BY c.cohort_code");
$q->execute([':uid'=>(int)$_SESSION['user_id']]);$cohorts=$q->fetchAll(PDO::FETCH_ASSOC);
$selected=filter_input(INPUT_GET,'cohort_id',FILTER_VALIDATE_INT);$students=[];
if($selected){$allowed=false;foreach($cohorts as $c)if((int)$c['cohort_id']===$selected)$allowed=true;
 if(!$allowed){http_response_code(403);exit('You are not assigned to this cohort.');}
 $s=$pdo->prepare("SELECT s.student_number,s.full_name,e.status,s.email,s.mobile,p.programme_code,c.cohort_code
 FROM enrolments e JOIN students s ON s.student_id=e.student_id JOIN cohorts c ON c.cohort_id=e.cohort_id JOIN programmes p ON p.programme_id=c.programme_id
 WHERE e.cohort_id=:cid ORDER BY s.student_number ASC LIMIT 500");$s->execute([':cid'=>$selected]);$students=$s->fetchAll(PDO::FETCH_ASSOC);}
require_once __DIR__.'/includes/header.php';
?>
<div class="main-content"><div class="content-card"><h2>Assigned Cohort Roster</h2><p class="text-muted">Only your assigned cohorts and verified roster fields are displayed.</p>
<form method="get" class="mb-3"><label class="form-label" for="cohort_id">Assigned cohort</label><select class="form-select" id="cohort_id" name="cohort_id" required><option value="">Choose cohort</option><?php foreach($cohorts as $c): ?><option value="<?= (int)$c['cohort_id'] ?>" <?= $selected===(int)$c['cohort_id']?'selected':'' ?>><?= htmlspecialchars($c['cohort_code'].' · '.$c['programme_code']) ?></option><?php endforeach; ?></select><button class="btn btn-primary mt-2">View Roster</button></form>
<?php if($selected): ?><div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Student Number</th><th>Name</th><th>Programme</th><th>Cohort</th><th>Status</th><th>Verified Email</th><th>Verified Mobile</th></tr></thead><tbody><?php if(!$students): ?><tr><td colspan="7">No students in this cohort.</td></tr><?php else: foreach($students as $r): ?><tr><td><?= htmlspecialchars($r['student_number']) ?></td><td><?= htmlspecialchars($r['full_name']) ?></td><td><?= htmlspecialchars($r['programme_code']) ?></td><td><?= htmlspecialchars($r['cohort_code']) ?></td><td><?= htmlspecialchars($r['status']) ?></td><td><?= htmlspecialchars($r['email']??'') ?></td><td><?= htmlspecialchars($r['mobile']??'') ?></td></tr><?php endforeach; endif; ?></tbody></table></div><?php endif; ?>
</div></div><?php require_once __DIR__.'/includes/footer.php'; ?>
