<?php require 'config.php'; require_login(); verify_csrf();
$action=$_POST['action']??'';
try {
 if($action==='room_save'){
  require_role(['admin','manager']); $id=(int)($_POST['id']??0); $data=[trim($_POST['room_number']), (int)$_POST['category_id'], trim($_POST['floor']??''), trim($_POST['status']??'available'), trim($_POST['notes']??'')];
  if($id){$s=$pdo->prepare('UPDATE rooms SET room_number=?,category_id=?,floor=?,status=?,notes=? WHERE id=?');$s->execute([...$data,$id]);}else{$s=$pdo->prepare('INSERT INTO rooms(room_number,category_id,floor,status,notes) VALUES(?,?,?,?,?)');$s->execute($data);} flash('success','Room details saved.'); log_activity($pdo,'Room saved',$data[0]);
 } elseif($action==='guest_save'){
  $id=(int)($_POST['id']??0);$d=[trim($_POST['full_name']),trim($_POST['email']??''),trim($_POST['phone']),trim($_POST['nationality']??''),trim($_POST['address']??'')];
  if($id){$pdo->prepare('UPDATE guests SET full_name=?,email=?,phone=?,nationality=?,address=? WHERE id=?')->execute([...$d,$id]);}else{$pdo->prepare('INSERT INTO guests(full_name,email,phone,nationality,address) VALUES(?,?,?,?,?)')->execute($d);} flash('success','Guest record saved.');
 } elseif($action==='reservation_save'){
  $guest=(int)$_POST['guest_id'];$room=(int)$_POST['room_id'];$in=$_POST['check_in'];$out=$_POST['check_out'];$status=$_POST['status']??'confirmed';
  if($out<=$in) throw new Exception('Check-out must be after check-in.');
  $q=$pdo->prepare("SELECT COUNT(*) FROM reservations WHERE room_id=? AND status IN ('confirmed','checked_in') AND check_in < ? AND check_out > ?");$q->execute([$room,$out,$in]);if($q->fetchColumn()>0)throw new Exception('This room is already reserved for the selected dates.');
  $rate=(float)$pdo->query('SELECT price_per_night FROM room_categories c JOIN rooms r ON r.category_id=c.id WHERE r.id='.(int)$room)->fetchColumn();$n=(new DateTime($in))->diff(new DateTime($out))->days;$total=$rate*$n;
  $ref='KTH'.date('ymd').strtoupper(bin2hex(random_bytes(2)));$s=$pdo->prepare('INSERT INTO reservations(booking_ref,guest_id,room_id,check_in,check_out,adults,children,total_amount,status,created_by) VALUES(?,?,?,?,?,?,?,?,?,?)');$s->execute([$ref,$guest,$room,$in,$out,(int)($_POST['adults']??1),(int)($_POST['children']??0),$total,$status,$_SESSION['user']['id']]);flash('success','Reservation created: '.$ref);log_activity($pdo,'Reservation created',$ref);
 } elseif($action==='reservation_status'){
  $id=(int)$_POST['id'];$status=$_POST['status'];if(!in_array($status,['confirmed','checked_in','checked_out','cancelled','no_show'],true))throw new Exception('Invalid status.');$pdo->prepare('UPDATE reservations SET status=? WHERE id=?')->execute([$status,$id]);if($status==='checked_in'){$pdo->prepare("UPDATE rooms SET status='occupied' WHERE id=(SELECT room_id FROM reservations WHERE id=?)")->execute([$id]);}if($status==='checked_out'){$q=$pdo->prepare('SELECT room_id FROM reservations WHERE id=?');$q->execute([$id]);$roomId=(int)$q->fetchColumn();$pdo->prepare("UPDATE rooms SET status='dirty' WHERE id=?")->execute([$roomId]);$pdo->prepare("INSERT INTO housekeeping_tasks(room_id,task_type,status) VALUES(?,'Checkout cleaning','pending')")->execute([$roomId]);}flash('success','Reservation status updated.');
 } elseif($action==='payment_save'){
  require_role(['admin','manager','accountant','receptionist']);$rid=(int)$_POST['reservation_id'];$amount=(float)$_POST['amount'];if($amount<=0)throw new Exception('Enter a valid payment amount.');$pdo->prepare('INSERT INTO payments(reservation_id,amount,method,reference,received_by) VALUES(?,?,?,?,?)')->execute([$rid,$amount,$_POST['method'],trim($_POST['reference']??''),$_SESSION['user']['id']]);flash('success','Payment recorded.');log_activity($pdo,'Payment recorded','Reservation #'.$rid.' / '.money($amount));
 } elseif($action==='housekeeping_save'){
  require_role(['admin','manager','housekeeping']);$id=(int)$_POST['id'];$status=$_POST['status'];$pdo->prepare('UPDATE housekeeping_tasks SET status=?,notes=? WHERE id=?')->execute([$status,trim($_POST['notes']??''),$id]);if($status==='ready'){$pdo->prepare("UPDATE rooms SET status='available' WHERE id=(SELECT room_id FROM housekeeping_tasks WHERE id=?)")->execute([$id]);}flash('success','Housekeeping task updated.');
 } elseif($action==='expense_save'){
  require_role(['admin','manager','accountant']);$pdo->prepare('INSERT INTO expenses(category,description,amount,expense_date,recorded_by) VALUES(?,?,?,?,?)')->execute([trim($_POST['category']),trim($_POST['description']), (float)$_POST['amount'],$_POST['expense_date'],$_SESSION['user']['id']]);flash('success','Expense recorded.');
 } elseif($action==='staff_save'){
  require_role(['admin']);$name=trim($_POST['full_name']);$email=trim($_POST['email']);$role=$_POST['role'];$pass=$_POST['password'];if(strlen($pass)<8)throw new Exception('Password must be at least 8 characters.');$pdo->prepare('INSERT INTO users(full_name,email,password,role,status) VALUES(?,?,?,?,?)')->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT),$role,'active']);flash('success','Staff account created.');
 } else throw new Exception('Unknown action.');
} catch(Throwable $e){flash('danger',$e->getMessage());}
redirect('index.php?page='.urlencode($_POST['return_page']??'dashboard'));
