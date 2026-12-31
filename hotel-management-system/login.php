<?php require 'config.php';
if(!empty($_SESSION['user'])) redirect('index.php');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf(); $email=trim($_POST['email']??''); $password=$_POST['password']??'';
  $s=$pdo->prepare('SELECT id,full_name,email,password,role,status FROM users WHERE email=? LIMIT 1'); $s->execute([$email]); $u=$s->fetch();
  if($u && $u['status']==='active' && password_verify($password,$u['password'])){
    session_regenerate_id(true); unset($u['password']); $_SESSION['user']=$u; log_activity($pdo,'Login','User logged in'); redirect('index.php');
  } else $error='Invalid login details or inactive account.';
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Staff Login | <?=e(APP_NAME)?></title><link href="assets/css/bootstrap.min.css" rel="stylesheet"><link href="assets/css/font-awesome.min.css" rel="stylesheet"><link href="assets/css/app.css" rel="stylesheet"></head><body class="login-page"><div class="login-card"><div class="brand-mark">K</div><h3>Welcome back</h3><p class="muted">Sign in to your hotel workspace</p><?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><label>Email address</label><input class="form-control mb-3" type="email" name="email" required autofocus placeholder="admin@ketohotel.com"><label>Password</label><input class="form-control mb-4" type="password" name="password" required placeholder="Enter password"><button class="btn btn-primary w-100">Sign in <i class="fa fa-arrow-right"></i></button></form><small class="d-block mt-4 text-center muted">Hotel Management System · Secure staff access</small></div></body></html>
