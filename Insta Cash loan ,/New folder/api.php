<?php
header('Access-Control-Allow-Origin: *');
$action = $_REQUEST['action'] ?? '';
$dir = __DIR__ . DIRECTORY_SEPARATOR . 'data';
if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
// simple config storage
$cfgPath = $dir . DIRECTORY_SEPARATOR . 'config.json';
function getCfg($path){if (!file_exists($path)) return []; $s = @file_get_contents($path); $j = @json_decode($s,true); return is_array($j)?$j:[];}
function setCfg($path,$cfg){@file_put_contents($path,json_encode($cfg,JSON_PRETTY_PRINT));}
// database connection (MySQL preferred; falls back to SQLite if not configured)
$cfg = getCfg($cfgPath);
$driver = $cfg['db_driver'] ?? 'mysql';
$pdo = null;
try {
  if ($driver === 'mysql') {
    $host = $cfg['db_host'] ?? '127.0.0.1';
    $port = (int)($cfg['db_port'] ?? 3306);
    $dbname = $cfg['db_name'] ?? 'insta';
    $user = $cfg['db_user'] ?? 'root';
    $pass = $cfg['db_pass'] ?? '';
    $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("CREATE TABLE IF NOT EXISTS clients (
      id VARCHAR(16) PRIMARY KEY,
      name VARCHAR(255),
      email VARCHAR(255) UNIQUE,
      phone VARCHAR(50),
      password VARCHAR(255),
      rating INT,
      docs_id TEXT,
      docs_bank TEXT,
      docs_face TEXT,
      session VARCHAR(64)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS loans (
      id VARCHAR(20) PRIMARY KEY,
      client_id VARCHAR(16),
      amount DECIMAL(12,2),
      status VARCHAR(32),
      repayment_date DATE,
      approved_at BIGINT NULL,
      paid TINYINT(1) DEFAULT 0,
      purpose TEXT,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      INDEX idx_loans_client (client_id),
      INDEX idx_loans_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin (
      id INT AUTO_INCREMENT PRIMARY KEY,
      email VARCHAR(255) UNIQUE,
      password VARCHAR(255),
      session VARCHAR(64)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS finance_income (
      id INT AUTO_INCREMENT PRIMARY KEY,
      amount DECIMAL(12,2),
      date DATETIME
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS finance_expense (
      id INT AUTO_INCREMENT PRIMARY KEY,
      amount DECIMAL(12,2),
      date DATETIME
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS staff (
      id INT AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(255),
      role VARCHAR(255),
      date DATETIME
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  } else {
    $dbPath = $dir . DIRECTORY_SEPARATOR . 'app.db';
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("CREATE TABLE IF NOT EXISTS clients (id TEXT PRIMARY KEY, name TEXT, email TEXT UNIQUE, phone TEXT, password TEXT, rating INTEGER, docs_id TEXT, docs_bank TEXT, docs_face TEXT, session TEXT)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS loans (id TEXT PRIMARY KEY, client_id TEXT, amount REAL, status TEXT, repayment_date TEXT, approved_at INTEGER, paid INTEGER, purpose TEXT, created_at TEXT DEFAULT (datetime('now')))");
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin (id INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT UNIQUE, password TEXT, session TEXT)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS finance_income (id INTEGER PRIMARY KEY AUTOINCREMENT, amount REAL, date TEXT)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS finance_expense (id INTEGER PRIMARY KEY AUTOINCREMENT, amount REAL, date TEXT)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS staff (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, role TEXT, date TEXT)");
  }
} catch (Throwable $e) {
  $dbPath = $dir . DIRECTORY_SEPARATOR . 'app.db';
  $pdo = new PDO('sqlite:' . $dbPath);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $pdo->exec("CREATE TABLE IF NOT EXISTS clients (id TEXT PRIMARY KEY, name TEXT, email TEXT UNIQUE, phone TEXT, password TEXT, rating INTEGER, docs_id TEXT, docs_bank TEXT, docs_face TEXT, session TEXT)");
  $pdo->exec("CREATE TABLE IF NOT EXISTS loans (id TEXT PRIMARY KEY, client_id TEXT, amount REAL, status TEXT, repayment_date TEXT, approved_at INTEGER, paid INTEGER, purpose TEXT, created_at TEXT DEFAULT (datetime('now')))");
  $pdo->exec("CREATE TABLE IF NOT EXISTS admin (id INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT UNIQUE, password TEXT, session TEXT)");
  $pdo->exec("CREATE TABLE IF NOT EXISTS finance_income (id INTEGER PRIMARY KEY AUTOINCREMENT, amount REAL, date TEXT)");
  $pdo->exec("CREATE TABLE IF NOT EXISTS finance_expense (id INTEGER PRIMARY KEY AUTOINCREMENT, amount REAL, date TEXT)");
  $pdo->exec("CREATE TABLE IF NOT EXISTS staff (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, role TEXT, date TEXT)");
}
$admExists = $pdo->query("SELECT COUNT(*) FROM admin")->fetchColumn();
if (!$admExists) {
  $stmt = $pdo->prepare("INSERT INTO admin(email,password,session) VALUES(?,?,NULL)");
  $stmt->execute(['admin@insta', password_hash('insta123', PASSWORD_DEFAULT)]);
}
function json($d, $code=200, $type='application/json') {
  http_response_code($code);
  header('Content-Type: '.$type);
  echo $type==='application/json' ? json_encode($d) : $d;
  exit;
}
function tok() {
  return bin2hex(random_bytes(24));
}
function body($k, $def='') {
  return isset($_POST[$k]) ? $_POST[$k] : (isset($_GET[$k]) ? $_GET[$k] : $def);
}
if ($action==='register') {
  $name = trim(body('name')); $email = strtolower(trim(body('email'))); $phone = trim(body('phone')); $pass = body('password');
  if (!$name || !$email || !$phone || !$pass) json(['error'=>'missing_fields'],400);
  $exists = $pdo->prepare("SELECT 1 FROM clients WHERE email=?"); $exists->execute([$email]); if ($exists->fetch()) json(['error'=>'email_exists'],409);
  $id = 'IF'.random_int(100000,999999); $hash = password_hash($pass, PASSWORD_DEFAULT); $session = tok();
  $stmt = $pdo->prepare("INSERT INTO clients(id,name,email,phone,password,session) VALUES(?,?,?,?,?,?)");
  $stmt->execute([$id,$name,$email,$phone,$hash,$session]);
  json(['id'=>$id,'name'=>$name,'email'=>$email,'phone'=>$phone,'token'=>$session]);
}
if ($action==='login') {
  $email = strtolower(trim(body('email'))); $pass = body('password');
  $stmt = $pdo->prepare("SELECT id,name,email,phone,password FROM clients WHERE email=?"); $stmt->execute([$email]); $c = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$c || !password_verify($pass, $c['password'])) json(['error'=>'invalid_credentials'],401);
  $session = tok(); $upd = $pdo->prepare("UPDATE clients SET session=? WHERE id=?"); $upd->execute([$session,$c['id']]);
  json(['id'=>$c['id'],'name'=>$c['name'],'email'=>$c['email'],'phone'=>$c['phone'],'token'=>$session]);
}
if ($action==='me') {
  $token = body('token'); if (!$token) json(['error'=>'no_token'],401);
  $stmt = $pdo->prepare("SELECT id,name,email,phone,rating FROM clients WHERE session=?"); $stmt->execute([$token]); $c = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$c) json(['error'=>'invalid_token'],401); json($c);
}
if ($action==='save_docs') {
  $token = body('token'); if (!$token) json(['error'=>'no_token'],401);
  $stmt = $pdo->prepare("SELECT id FROM clients WHERE session=?"); $stmt->execute([$token]); $c = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$c) json(['error'=>'invalid_token'],401);
  $idb64 = body('docs_id'); $bankb64 = body('docs_bank'); $faceb64 = body('docs_face');
  $upd = $pdo->prepare("UPDATE clients SET docs_id=COALESCE(?,docs_id), docs_bank=COALESCE(?,docs_bank), docs_face=COALESCE(?,docs_face) WHERE id=?");
  $upd->execute([$idb64?:null,$bankb64?:null,$faceb64?:null,$c['id']]);
  json(['ok'=>true]);
}
if ($action==='upload_docs') {
  $token = body('token'); if (!$token) json(['error'=>'no_token'],401);
  $stmt = $pdo->prepare("SELECT id FROM clients WHERE session=?"); $stmt->execute([$token]); $c = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$c) json(['error'=>'invalid_token'],401);
  $uplDir = $dir . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $c['id'];
  if (!is_dir($uplDir)) { @mkdir($uplDir, 0777, true); }
  $allowed = ['jpg','jpeg','png','pdf'];
  $paths = ['docs_id'=>null,'docs_bank'=>null,'docs_face'=>null];
  foreach (['docs_id','docs_bank','docs_face'] as $key) {
    if (!isset($_FILES[$key]) || $_FILES[$key]['error']!==UPLOAD_ERR_OK) continue;
    $name = $_FILES[$key]['name']; $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!in_array($ext,$allowed)) continue;
    $fname = ($key==='docs_id'?'id':($key==='docs_bank'?'bank':'face')).'.'.$ext;
    $dest = $uplDir . DIRECTORY_SEPARATOR . $fname;
    if (!move_uploaded_file($_FILES[$key]['tmp_name'], $dest)) continue;
    $rel = 'data/uploads/'.$c['id'].'/'.$fname;
    $paths[$key] = $rel;
  }
  $upd = $pdo->prepare("UPDATE clients SET docs_id=COALESCE(?,docs_id), docs_bank=COALESCE(?,docs_bank), docs_face=COALESCE(?,docs_face) WHERE id=?");
  $upd->execute([$paths['docs_id'],$paths['docs_bank'],$paths['docs_face'],$c['id']]);
  json(['ok'=>true,'paths'=>$paths]);
}
if ($action==='apply_loan') {
  $token = body('token'); if (!$token) json(['error'=>'no_token'],401);
  $stmt = $pdo->prepare("SELECT id FROM clients WHERE session=?"); $stmt->execute([$token]); $c = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$c) json(['error'=>'invalid_token'],401);
  $amt = floatval(body('amount')); $rep = body('repayment_date'); $purpose = body('purpose');
  if (!($amt>0) || !$rep) json(['error'=>'missing_fields'],400);
  $lid = 'L'.time(); $ins = $pdo->prepare("INSERT INTO loans(id,client_id,amount,status,repayment_date,approved_at,paid,purpose) VALUES(?,?,?,?,?,?,?,?)");
  $ins->execute([$lid,$c['id'],$amt,'pending',$rep,null,0,$purpose]);
  json(['ok'=>true,'loan_id'=>$lid]);
}
if ($action==='loan_status') {
  $token = body('token'); if (!$token) json(['error'=>'no_token'],401);
  $stmt = $pdo->prepare("SELECT id,name FROM clients WHERE session=?"); $stmt->execute([$token]); $c = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$c) json(['error'=>'invalid_token'],401);
  $q = $pdo->prepare("SELECT id,amount,status,repayment_date,paid FROM loans WHERE client_id=? ORDER BY created_at DESC LIMIT 1");
  $q->execute([$c['id']]); $l = $q->fetch(PDO::FETCH_ASSOC);
  if (!$l) json(['status'=>'none']);
  json($l);
}
if ($action==='admin_login') {
  $email = strtolower(trim(body('email'))); $pass = body('password');
  $stmt = $pdo->prepare("SELECT id,email,password FROM admin WHERE email=?"); $stmt->execute([$email]); $a = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$a || !password_verify($pass, $a['password'])) json(['error'=>'invalid_credentials'],401);
  $session = tok(); $upd = $pdo->prepare("UPDATE admin SET session=? WHERE id=?"); $upd->execute([$session,$a['id']]);
  json(['token'=>$session]);
}
function admin($pdo,$token){$s=$pdo->prepare("SELECT id FROM admin WHERE session=?");$s->execute([$token]);return $s->fetch(PDO::FETCH_ASSOC);}
if ($action==='metrics') {
  $token = body('token'); if (!admin($pdo,$token)) json(['error'=>'invalid_token'],401);
  $clients = (int)$pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn();
  $pending = (int)$pdo->query("SELECT COUNT(*) FROM loans WHERE status='pending'")->fetchColumn();
  $approved = (int)$pdo->query("SELECT COUNT(*) FROM loans WHERE status='approved'")->fetchColumn();
  $rejected = (int)$pdo->query("SELECT COUNT(*) FROM loans WHERE status='rejected'")->fetchColumn();
  $paid = (int)$pdo->query("SELECT COUNT(*) FROM loans WHERE paid=1")->fetchColumn();
  $unpaid = (int)$pdo->query("SELECT COUNT(*) FROM loans WHERE paid=0")->fetchColumn();
  $income = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM finance_income")->fetchColumn();
  $expense = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM finance_expense")->fetchColumn();
  json(['clients'=>$clients,'pending'=>$pending,'approved'=>$approved,'rejected'=>$rejected,'paid'=>$paid,'unpaid'=>$unpaid,'income'=>$income,'expense'=>$expense]);
}
if ($action==='get_config') {
  $token = body('token'); if (!admin($pdo,$token)) json(['error'=>'invalid_token'],401);
  json(getCfg($cfgPath));
}
if ($action==='set_config') {
  $token = body('token'); if (!admin($pdo,$token)) json(['error'=>'invalid_token'],401);
  $cfg = getCfg($cfgPath);
  $fields = ['wa_token','wa_phone_id','smtp_host','smtp_port','smtp_user','smtp_pass','smtp_from','smtp_tls'];
  foreach ($fields as $f) { if (isset($_POST[$f])) $cfg[$f] = $_POST[$f]; }
  setCfg($cfgPath,$cfg);
  json(['ok'=>true]);
}
if ($action==='setup_mysql') {
  $token = body('token'); if (!admin($pdo,$token)) json(['error'=>'invalid_token'],401);
  $cfg = getCfg($cfgPath);
  $driver = $cfg['db_driver'] ?? 'mysql';
  if ($driver !== 'mysql') json(['error'=>'driver_not_mysql'],400);
  $host = $cfg['db_host'] ?? '127.0.0.1';
  $port = (int)($cfg['db_port'] ?? 3306);
  $dbname = $cfg['db_name'] ?? 'insta';
  $user = $cfg['db_user'] ?? 'root';
  $pass = $cfg['db_pass'] ?? '';
  try {
    $pdo0 = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass);
    $pdo0->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo0->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo1 = new PDO("mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4", $user, $pass);
    $pdo1->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo1->exec("CREATE TABLE IF NOT EXISTS clients (id VARCHAR(16) PRIMARY KEY, name VARCHAR(255), email VARCHAR(255) UNIQUE, phone VARCHAR(50), password VARCHAR(255), rating INT, docs_id TEXT, docs_bank TEXT, docs_face TEXT, session VARCHAR(64)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo1->exec("CREATE TABLE IF NOT EXISTS admin (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(255) UNIQUE, password VARCHAR(255), session VARCHAR(64)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo1->exec("CREATE TABLE IF NOT EXISTS loans (id VARCHAR(20) PRIMARY KEY, client_id VARCHAR(16), amount DECIMAL(12,2), status VARCHAR(32), repayment_date DATE, approved_at BIGINT NULL, paid TINYINT(1) DEFAULT 0, purpose TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_loans_client (client_id), INDEX idx_loans_status (status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo1->exec("CREATE TABLE IF NOT EXISTS finance_income (id INT AUTO_INCREMENT PRIMARY KEY, amount DECIMAL(12,2), date DATETIME) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo1->exec("CREATE TABLE IF NOT EXISTS finance_expense (id INT AUTO_INCREMENT PRIMARY KEY, amount DECIMAL(12,2), date DATETIME) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo1->exec("CREATE TABLE IF NOT EXISTS staff (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255), role VARCHAR(255), date DATETIME) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    json(['ok'=>true]);
  } catch (Throwable $e) {
    json(['error'=>'setup_failed','message'=>$e->getMessage()],500);
  }
}
if ($action==='approvals_list') {
  $token = body('token'); if (!admin($pdo,$token)) json(['error'=>'invalid_token'],401);
  $rows = $pdo->query("SELECT l.id as loan_id,l.client_id,l.amount,l.status,l.repayment_date,l.paid,c.name,c.id as cid,c.docs_id,c.docs_bank,c.docs_face,c.rating FROM loans l JOIN clients c ON c.id=l.client_id WHERE l.status!='rejected' ORDER BY l.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
  json($rows);
}
if ($action==='approve' || $action==='reject' || $action==='paid') {
  $token = body('token'); if (!admin($pdo,$token)) json(['error'=>'invalid_token'],401);
  $id = body('loan_id'); if (!$id) json(['error'=>'missing_id'],400);
  if ($action==='approve') { $stmt = $pdo->prepare("UPDATE loans SET status='approved',approved_at=? WHERE id=?"); $stmt->execute([time(),$id]); }
  if ($action==='reject') { $stmt = $pdo->prepare("UPDATE loans SET status='rejected' WHERE id=?"); $stmt->execute([$id]); }
  if ($action==='paid') { $stmt = $pdo->prepare("UPDATE loans SET paid=1 WHERE id=?"); $stmt->execute([$id]); }
  json(['ok'=>true]);
}
if ($action==='rate_client') {
  $token = body('token'); if (!admin($pdo,$token)) json(['error'=>'invalid_token'],401);
  $cid = body('client_id'); $rating = (int)body('rating');
  if (!$cid || $rating<1 || $rating>5) json(['error'=>'invalid'],400);
  $stmt = $pdo->prepare("UPDATE clients SET rating=? WHERE id=?"); $stmt->execute([$rating,$cid]);
  json(['ok'=>true]);
}
if ($action==='add_income') {
  $token = body('token'); if (!admin($pdo,$token)) json(['error'=>'invalid_token'],401);
  $amt = floatval(body('amount')); if (!($amt>0)) json(['error'=>'invalid_amount'],400);
  $stmt = $pdo->prepare("INSERT INTO finance_income(amount,date) VALUES(?,?)"); $stmt->execute([$amt, date('c')]);
  json(['ok'=>true]);
}
if ($action==='add_expense') {
  $token = body('token'); if (!admin($pdo,$token)) json(['error'=>'invalid_token'],401);
  $amt = floatval(body('amount')); if (!($amt>0)) json(['error'=>'invalid_amount'],400);
  $stmt = $pdo->prepare("INSERT INTO finance_expense(amount,date) VALUES(?,?)"); $stmt->execute([$amt, date('c')]);
  json(['ok'=>true]);
}
if ($action==='report_list') {
  $token = body('token'); if (!admin($pdo,$token)) json(['error'=>'invalid_token'],401);
  $rows = $pdo->query("SELECT l.id as loan_id,c.id as client_id,c.name as client_name,l.amount,l.status,l.repayment_date,l.paid FROM loans l JOIN clients c ON c.id=l.client_id ORDER BY l.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
  json($rows);
}
if ($action==='add_staff') {
  $token = body('token'); if (!admin($pdo,$token)) json(['error'=>'invalid_token'],401);
  $name = trim(body('name')); $role = trim(body('role')); if (!$name || !$role) json(['error'=>'missing_fields'],400);
  $stmt = $pdo->prepare("INSERT INTO staff(name,role,date) VALUES(?,?,?)"); $stmt->execute([$name,$role,date('c')]);
  json(['ok'=>true]);
}
if ($action==='staff_list') {
  $token = body('token'); if (!admin($pdo,$token)) json(['error'=>'invalid_token'],401);
  $rows = $pdo->query("SELECT name,role,date FROM staff ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
  json($rows);
}
if ($action==='reminders') {
  $token = body('token'); if (!admin($pdo,$token)) json(['error'=>'invalid_token'],401);
  $rows = $pdo->query("SELECT c.id as client_id,c.name,c.email,c.phone,l.amount,l.status,l.repayment_date FROM loans l JOIN clients c ON c.id=l.client_id WHERE l.status='approved' AND l.repayment_date IS NOT NULL")->fetchAll(PDO::FETCH_ASSOC);
  foreach ($rows as &$r) {
    $days = null; if ($r['repayment_date']) { $ms = strtotime($r['repayment_date']) - time(); $days = (int)ceil($ms/86400); }
    $r['days'] = $days;
  }
  json($rows);
}
if ($action==='email_reminder') {
  $token = body('token'); if (!admin($pdo,$token)) json(['error'=>'invalid_token'],401);
  $cid = body('client_id'); if (!$cid) json(['error'=>'missing_client'],400);
  $stmt = $pdo->prepare("SELECT c.name,c.email,l.amount,l.status,l.repayment_date FROM clients c LEFT JOIN loans l ON l.client_id=c.id WHERE c.id=? ORDER BY l.created_at DESC LIMIT 1");
  $stmt->execute([$cid]); $r = $stmt->fetch(PDO::FETCH_ASSOC); if (!$r || !$r['email']) json(['error'=>'not_found'],404);
  $sub = "Loan Reminder";
  $body = "Client: ".$r['name']."\r\nLoan: N$ ".($r['amount']??'')."\r\nStatus: ".($r['status']??'')."\r\nRepay: ".($r['repayment_date']??'');
  $cfg = getCfg($cfgPath);
  $sent = send_mail($cfg, $r['email'], $sub, $body);
  json(['ok'=>$sent?true:false]);
}
if ($action==='send_whatsapp') {
  $token = body('token'); if (!admin($pdo,$token)) json(['error'=>'invalid_token'],401);
  $cid = body('client_id'); if (!$cid) json(['error'=>'missing_client'],400);
  $stmt = $pdo->prepare("SELECT c.name,c.phone,l.amount,l.status,l.repayment_date FROM clients c LEFT JOIN loans l ON l.client_id=c.id WHERE c.id=? ORDER BY l.created_at DESC LIMIT 1");
  $stmt->execute([$cid]); $r = $stmt->fetch(PDO::FETCH_ASSOC); if (!$r || !$r['phone']) json(['error'=>'not_found'],404);
  $cfg = getCfg($cfgPath); $tokenWA = $cfg['wa_token'] ?? null; $phoneId = $cfg['wa_phone_id'] ?? null;
  if (!$tokenWA || !$phoneId) json(['error'=>'wa_not_configured'],400);
  $to = preg_replace('/[^0-9]/','',$r['phone']);
  $msg = "Client: ".$r['name']."\nLoan: N$ ".($r['amount']??'')."\nStatus: ".($r['status']??'')."\nRepay: ".($r['repayment_date']??'');
  $url = "https://graph.facebook.com/v20.0/".$phoneId."/messages";
  $payload = json_encode(['messaging_product'=>'whatsapp','to'=>$to,'type'=>'text','text'=>['body'=>$msg]]);
  $ch = curl_init($url);
  curl_setopt($ch, CURLOPT_POST, true);
  curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json','Authorization: Bearer '.$tokenWA]);
  curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  $resp = curl_exec($ch); $http = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  if ($http>=200 && $http<300) json(['ok'=>true]); else json(['ok'=>false,'status'=>$http,'response'=>$resp],500);
}
if ($action==='cron_send_email_reminders') {
  $token = body('token'); if (!admin($pdo,$token)) json(['error'=>'invalid_token'],401);
  $rows = $pdo->query("SELECT c.name,c.email,l.amount,l.status,l.repayment_date FROM loans l JOIN clients c ON c.id=l.client_id WHERE l.status='approved' AND l.repayment_date IS NOT NULL")->fetchAll(PDO::FETCH_ASSOC);
  $cfg = getCfg($cfgPath);
  $sent = 0; foreach ($rows as $r) {
    $days = null; if ($r['repayment_date']) { $ms = strtotime($r['repayment_date']) - time(); $days = (int)ceil($ms/86400); }
    if ($days !== null && $days <= 1) {
      $sub = "Loan Reminder";
      $body = "Client: ".$r['name']."\r\nLoan: N$ ".($r['amount']??'')."\r\nStatus: ".($r['status']??'')."\r\nRepay: ".($r['repayment_date']??'');
      if (send_mail($cfg, $r['email'], $sub, $body)) $sent++;
    }
  }
  json(['sent'=>$sent,'total'=>count($rows)]);
}
if ($action==='email_test') {
  $token = body('token'); if (!admin($pdo,$token)) json(['error'=>'invalid_token'],401);
  $to = body('to'); if (!$to) json(['error'=>'missing_to'],400);
  $cfg = getCfg($cfgPath);
  $ok = send_mail($cfg, $to, 'Test Email', 'This is a test email from Insta Funding system.');
  json(['ok'=>$ok?true:false]);
}
function send_mail($cfg, $to, $subject, $body) {
  $host = $cfg['smtp_host'] ?? null;
  $port = (int)($cfg['smtp_port'] ?? 0);
  $user = $cfg['smtp_user'] ?? null;
  $pass = $cfg['smtp_pass'] ?? null;
  $from = $cfg['smtp_from'] ?? ($user ?: 'no-reply@localhost');
  $tls = $cfg['smtp_tls'] ?? null;
  if (!$host || !$port || !$user || !$pass) {
    return @mail($to,$subject,$body,"From: ".$from);
  }
  $fp = @stream_socket_client($host.":".$port, $errno, $errstr, 10);
  if (!$fp) return false;
  $read = function() use ($fp) { $out=''; while (($line=fgets($fp,1024))!==false) { $out.=$line; if (preg_match('/^\d{3} /',$line)) break; } return $out; };
  $write = function($cmd) use ($fp) { fwrite($fp, $cmd."\r\n"); };
  $read();
  $write("EHLO instafunding.local"); $read();
  if ($tls && strtolower($tls)==='1') { $write("STARTTLS"); $read(); @stream_socket_enable_crypto($fp,true,STREAM_CRYPTO_METHOD_TLS_CLIENT); $write("EHLO instafunding.local"); $read(); }
  $write("AUTH LOGIN"); $read();
  $write(base64_encode($user)); $read();
  $write(base64_encode($pass)); $read();
  $write("MAIL FROM:<".$from.">"); $read();
  $write("RCPT TO:<".$to.">"); $read();
  $write("DATA"); $read();
  $headers = "From: ".$from."\r\nTo: ".$to."\r\nSubject: ".$subject."\r\n";
  $msg = $headers."\r\n".$body."\r\n.";
  fwrite($fp, $msg."\r\n");
  $read();
  $write("QUIT"); @fclose($fp);
  return true;
}
json(['error'=>'unknown_action'],404);
