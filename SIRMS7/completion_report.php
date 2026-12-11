<?php
require_once __DIR__ . '/includes/require_management.php';
require_once __DIR__ . '/includes/db.php';
$pageTitle = 'Programme Completion Report';
$from = $_GET['from'] ?? date('Y-01-01');
$to = $_GET['to'] ?? date('Y-m-d');
$programme = trim($_GET['programme'] ?? '');
$validDate = static function($v) { $d=DateTime::createFromFormat('!Y-m-d',(string)$v); return $d && $d->format('Y-m-d')===$v; };
if (!$validDate($from) || !$validDate($to) || $from > $to) { http_response_code(400); exit('Choose a valid inclusive date range.'); }
$params=[':from'=>$from,':to'=>$to];
$where="e.status='Completed' AND e.completion_date BETWEEN :from AND :to";
if ($programme !== '') { $where .= ' AND p.programme_code=:programme'; $params[':programme']=$programme; }
$sql="SELECT p.programme_code,p.programme_name,YEAR(e.completion_date) AS completion_year,
 COUNT(*) AS completion_events, COUNT(DISTINCT e.student_id) AS distinct_students
 FROM enrolments e JOIN cohorts c ON c.cohort_id=e.cohort_id
 JOIN programmes p ON p.programme_id=c.programme_id
 WHERE $where GROUP BY p.programme_id,p.programme_code,p.programme_name,YEAR(e.completion_date)
 ORDER BY p.programme_code, completion_year";
$stmt=$pdo->prepare($sql);$stmt->execute($params);$rows=$stmt->fetchAll(PDO::FETCH_ASSOC);
$totalEvents=0;$allStudentIds=[];
$distinctSql="SELECT COUNT(DISTINCT e.student_id) FROM enrolments e JOIN cohorts c ON c.cohort_id=e.cohort_id JOIN programmes p ON p.programme_id=c.programme_id WHERE $where";
$d=$pdo->prepare($distinctSql);$d->execute($params);$totalDistinct=(int)$d->fetchColumn();
foreach($rows as $r)$totalEvents+=(int)$r['completion_events'];
$undated=(int)$pdo->query("SELECT COUNT(*) FROM enrolments WHERE status='Completed' AND completion_date IS NULL")->fetchColumn();
$programmes=$pdo->query('SELECT programme_code,programme_name FROM programmes ORDER BY programme_code')->fetchAll(PDO::FETCH_ASSOC);
if (isset($_GET['export']) && $_GET['export']==='csv') {
    $a=$pdo->prepare("INSERT INTO audit_events(actor_user_id,target_type,target_id,action,changed_fields,reason) VALUES(?,?,?,?,?,?)");
    $a->execute([$_SESSION['user_id'],'Report','programme-completions','AggregateCSVExport',json_encode(['from','to','programme','completion_events','distinct_students']),"$from to $to; programme=".($programme ?: 'All')]);
    header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="sirms_completion_report.csv"');
    $fp=fopen('php://output','w');fputcsv($fp,['Programme Code','Programme','Completion Year','Completion Events','Distinct Students']);
    foreach($rows as $r)fputcsv($fp,[$r['programme_code'],$r['programme_name'],$r['completion_year'],$r['completion_events'],$r['distinct_students']]);fclose($fp);exit;
}
require_once __DIR__.'/includes/header.php';
?>
<div class="main-content"><div class="content-card">
<h2>Programme Completion Report</h2><p class="text-muted">Counts approved Completed enrolment events, not unique graduates. Date boundaries are inclusive.</p>
<form method="get" class="row g-3 mb-4"><div class="col-md-3"><label class="form-label" for="from">Completion date from</label><input class="form-control" type="date" id="from" name="from" value="<?= htmlspecialchars($from) ?>" required></div><div class="col-md-3"><label class="form-label" for="to">Completion date to</label><input class="form-control" type="date" id="to" name="to" value="<?= htmlspecialchars($to) ?>" required></div><div class="col-md-3"><label class="form-label" for="programme">Programme</label><select class="form-select" name="programme" id="programme"><option value="">All programmes</option><?php foreach($programmes as $p): ?><option value="<?= htmlspecialchars($p['programme_code']) ?>" <?= $programme===$p['programme_code']?'selected':'' ?>><?= htmlspecialchars($p['programme_code'].' - '.$p['programme_name']) ?></option><?php endforeach; ?></select></div><div class="col-md-3 d-flex align-items-end"><button class="btn btn-primary w-100">Generate Report</button></div></form>
<div class="row g-3 mb-4"><div class="col-md-6"><div class="card"><div class="card-body"><div class="text-muted">Programme completion events</div><h3><?= $totalEvents ?></h3></div></div></div><div class="col-md-6"><div class="card"><div class="card-body"><div class="text-muted">Distinct students across selected range</div><h3><?= $totalDistinct ?></h3></div></div></div></div>
<p><strong>Selected period:</strong> <?= htmlspecialchars($from) ?> to <?= htmlspecialchars($to) ?> · <strong>Generated:</strong> <?= htmlspecialchars((new DateTime('now',new DateTimeZone('Asia/Thimphu')))->format('Y-m-d H:i:s')) ?> (Asia/Thimphu)</p>
<div class="table-responsive"><table class="table table-bordered table-hover"><thead><tr><th>Programme</th><th>Completion Year</th><th>Completion Events</th><th>Distinct Students in Group</th></tr></thead><tbody><?php if(!$rows): ?><tr><td colspan="4" class="text-center">0 results for the selected period.</td></tr><?php else: foreach($rows as $r): ?><tr><td><?= htmlspecialchars($r['programme_code'].' - '.$r['programme_name']) ?></td><td><?= (int)$r['completion_year'] ?></td><td><?= (int)$r['completion_events'] ?></td><td><?= (int)$r['distinct_students'] ?></td></tr><?php endforeach; endif; ?></tbody></table></div>
<p class="text-muted small">Undated Completed rows unresolved (excluded from date-grouped results): <?= $undated ?>. Programme-group distinct counts must not be summed to obtain the overall distinct-student count.</p>
<a class="btn btn-outline-primary" href="<?= htmlspecialchars('completion_report.php?'.http_build_query(['from'=>$from,'to'=>$to,'programme'=>$programme,'export'=>'csv'])) ?>">Export aggregate CSV</a>
</div></div>
<?php require_once __DIR__.'/includes/footer.php'; ?>
