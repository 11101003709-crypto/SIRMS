<?php
require_once __DIR__.'/includes/require_login.php';
require_once __DIR__.'/includes/db.php';
$pageTitle='Change Password';$error='';$success='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 require_once __DIR__.'/includes/csrf_check.php';$a=(string)($_POST['new_password']??'');$b=(string)($_POST['confirm_password']??'');
 if(strlen($a)<12)$error='Use at least 12 characters.';
 elseif($a!==$b)$error='The passwords do not match.';
 else{$u=$pdo->prepare('UPDATE users SET password_hash=:h,must_change_password=0,updated_at=CURRENT_TIMESTAMP WHERE user_id=:id AND is_active=1');$u->execute([':h'=>password_hash($a,PASSWORD_DEFAULT),':id'=>(int)$_SESSION['user_id']]);$_SESSION['must_change_password']=0;$success='Password changed successfully.';}
}
require_once __DIR__.'/includes/header.php';?>
<div class="row justify-content-center"><div class="col-md-7 col-lg-5"><div class="card shadow-sm border-0"><div class="card-body p-4"><h2>Change Password</h2><p class="text-muted">Set a private password before continuing.</p><?php if($error):?><div class="alert alert-danger"><?=htmlspecialchars($error)?></div><?php endif;?><?php if($success):?><div class="alert alert-success"><?=htmlspecialchars($success)?></div><?php endif;?><form method="post"><?php include __DIR__.'/includes/csrf_field.php';?><label class="form-label">New password</label><input class="form-control mb-3" type="password" name="new_password" minlength="12" required><label class="form-label">Confirm password</label><input class="form-control mb-3" type="password" name="confirm_password" minlength="12" required><button class="btn btn-primary w-100">Update Password</button></form></div></div></div></div>
<?php require_once __DIR__.'/includes/footer.php';?>
