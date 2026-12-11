<?php
require_once __DIR__ . '/includes/require_staff.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/audit.php';
$errors=[]; $success='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_once __DIR__ . '/includes/csrf_check.php';
    $kind=$_POST['kind']??'';
    try {
        if ($kind==='programme') {
            $code=strtoupper(trim($_POST['programme_code']??''));
            $name=trim($_POST['programme_name']??'');
            if ($code==='' || $name==='') throw new RuntimeException('Programme code and name are required.');
            if (strlen($code)>30 || mb_strlen($name)>150) throw new RuntimeException('Programme code or name is too long.');
            $st=$pdo->prepare('INSERT INTO programmes (programme_code,programme_name,is_active) VALUES (?,?,1)');
            $st->execute([$code,$name]);
            sirms_audit($pdo,'Programme',(string)$pdo->lastInsertId(),'CreatedProgramme',['programme_code','programme_name']);
            $success='Programme created.';
        } elseif ($kind==='cohort') {
            $programme=(int)($_POST['programme_id']??0); $code=strtoupper(trim($_POST['cohort_code']??''));
            $year=(int)($_POST['intake_year']??0); $date=$_POST['start_date']??'';
            if (!$programme || $code==='' || $year<1900 || $year>(int)date('Y')+10 || !$date) throw new RuntimeException('Enter a valid programme, cohort code, intake year and start date.');
            $st=$pdo->prepare('INSERT INTO cohorts (programme_id,cohort_code,intake_year,start_date,is_active) VALUES (?,?,?,?,1)');
            $st->execute([$programme,$code,$year,$date]);
            sirms_audit($pdo,'Cohort',(string)$pdo->lastInsertId(),'CreatedCohort',['programme_id','cohort_code','intake_year','start_date']);
            $success='Cohort created.';
        } else throw new RuntimeException('Invalid form submission.');
    } catch(Throwable $e) { $errors[]=$e instanceof PDOException && $e->getCode()==='23000' ? 'That programme or cohort code already exists.' : $e->getMessage(); }
}
$programmes=$pdo->query('SELECT programme_id,programme_code,programme_name,is_active FROM programmes ORDER BY programme_code')->fetchAll(PDO::FETCH_ASSOC);
$cohorts=$pdo->query('SELECT c.cohort_code,c.intake_year,c.start_date,c.is_active,p.programme_code FROM cohorts c JOIN programmes p ON p.programme_id=c.programme_id ORDER BY c.intake_year DESC,p.programme_code')->fetchAll(PDO::FETCH_ASSOC);
$pageTitle='Programmes and Cohorts'; include __DIR__.'/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-10">
<div class="card shadow-sm border-0 mb-4"><div class="card-body p-4"><h2>Programmes and Cohorts</h2><p class="text-muted">Maintain programme definitions and intake cohorts used by student enrolments.</p>
<?php if($success): ?><div class="alert alert-success"><?=htmlspecialchars($success)?></div><?php endif; ?><?php if($errors): ?><div class="alert alert-danger"><?php foreach($errors as $e): ?><div><?=htmlspecialchars($e)?></div><?php endforeach; ?></div><?php endif; ?>
<div class="row g-4"><div class="col-md-6"><h4>Add Programme</h4><form method="post"><?php include __DIR__.'/includes/csrf_field.php'; ?><input type="hidden" name="kind" value="programme"><div class="mb-3"><label class="form-label">Programme Code</label><input class="form-control" name="programme_code" maxlength="30" required></div><div class="mb-3"><label class="form-label">Programme Name</label><input class="form-control" name="programme_name" maxlength="150" required></div><button class="btn btn-primary">Save Programme</button></form></div>
<div class="col-md-6"><h4>Add Cohort / Intake</h4><form method="post"><?php include __DIR__.'/includes/csrf_field.php'; ?><input type="hidden" name="kind" value="cohort"><div class="mb-3"><label class="form-label">Programme</label><select class="form-select" name="programme_id" required><option value="">Select programme</option><?php foreach($programmes as $p): if((int)$p['is_active']===1): ?><option value="<?=(int)$p['programme_id']?>"><?=htmlspecialchars($p['programme_code'].' — '.$p['programme_name'])?></option><?php endif; endforeach; ?></select></div><div class="mb-3"><label class="form-label">Cohort Code</label><input class="form-control" name="cohort_code" maxlength="40" required></div><div class="mb-3"><label class="form-label">Intake Year</label><input class="form-control" type="number" name="intake_year" min="1900" max="<?=date('Y')+10?>" required></div><div class="mb-3"><label class="form-label">Start Date</label><input class="form-control" type="date" name="start_date" required></div><button class="btn btn-primary" <?=count(array_filter($programmes,fn($p)=>(int)$p['is_active']===1))===0?'disabled':''?>>Save Cohort</button></form></div></div></div></div>
<div class="card shadow-sm border-0 mb-4"><div class="card-body p-4"><h4>Programme List</h4><div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Code</th><th>Programme</th><th>Status</th></tr></thead><tbody><?php foreach($programmes as $p): ?><tr><td><?=htmlspecialchars($p['programme_code'])?></td><td><?=htmlspecialchars($p['programme_name'])?></td><td><?=((int)$p['is_active']===1?'Active':'Inactive')?></td></tr><?php endforeach; ?></tbody></table></div><h4 class="mt-4">Cohort List</h4><div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Programme</th><th>Cohort</th><th>Intake</th><th>Start Date</th><th>Status</th></tr></thead><tbody><?php foreach($cohorts as $c): ?><tr><td><?=htmlspecialchars($c['programme_code'])?></td><td><?=htmlspecialchars($c['cohort_code'])?></td><td><?=htmlspecialchars($c['intake_year'])?></td><td><?=htmlspecialchars($c['start_date']??'—')?></td><td><?=((int)$c['is_active']===1?'Active':'Inactive')?></td></tr><?php endforeach; ?></tbody></table></div></div></div>

<?php include __DIR__.'/includes/footer.php'; ?>
