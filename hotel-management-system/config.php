<?php
// Update these credentials for your hosting environment.
define('DB_HOST', 'localhost');
define('DB_NAME', 'hotel_management');
define('DB_USER', 'root');
define('DB_PASS', '');
define('APP_NAME', 'Keto Hotel');
define('APP_CURRENCY', '₦');
if (session_status() === PHP_SESSION_NONE) { session_start(); }
try {
    $pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    die('Database connection failed. Import database.sql and update config.php.');
}
function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function money($v){ return APP_CURRENCY.number_format((float)$v,2); }
function redirect($url){ header('Location: '.$url); exit; }
function flash($type,$message){ $_SESSION['flash']=['type'=>$type,'message'=>$message]; }
function require_login(){ if(empty($_SESSION['user'])) redirect('login.php'); }
function has_role($roles){ return in_array($_SESSION['user']['role'] ?? '', (array)$roles, true); }
function require_role($roles){ require_login(); if(!has_role($roles)){ http_response_code(403); exit('You do not have permission to access this page.'); } }
function log_activity($pdo,$action,$details=''){ if(!empty($_SESSION['user']['id'])){ $s=$pdo->prepare('INSERT INTO audit_logs(user_id,action,details,ip_address) VALUES(?,?,?,?)'); $s->execute([$_SESSION['user']['id'],$action,$details,$_SERVER['REMOTE_ADDR']??'']); } }
function csrf_token(){ if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function verify_csrf(){ if($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')){ http_response_code(419); exit('Invalid request token. Refresh and try again.'); } }
