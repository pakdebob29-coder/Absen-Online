<?php
/*
  Absensi Online by sinu
  Native PHP + SQLite auto-create. Dibuat tetap ringan agar aman di hosting PHP lama.
*/
if (session_id() == '') { session_start(); }
date_default_timezone_set('Asia/Jakarta');

function abs_path($p) { return dirname(__FILE__) . '/' . ltrim($p, '/'); }
function abs_base_url() {
  $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
  $scheme = $https ? 'https://' : 'http://';
  $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
  $dir = str_replace('\\', '/', dirname(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : ''));
  if ($dir == '/' || $dir == '\\') { $dir = ''; }
  return $scheme . $host . $dir . '/';
}
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function abs_redirect($url) { header('Location: ' . $url); exit; }
function db() {
  static $pdo = null;
  if ($pdo !== null) { return $pdo; }
  if (!class_exists('PDO') || !in_array('sqlite', PDO::getAvailableDrivers())) {
    die('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>SQLite belum aktif</title><div style="font-family:Arial,sans-serif;max-width:640px;margin:60px auto;padding:24px;border:1px solid #dbeafe;border-radius:18px;background:#fff;box-shadow:0 20px 60px rgba(0,80,160,.12)"><h2 style="color:#0b75e8;margin-top:0">PDO SQLite belum aktif</h2><p>Aktifkan extension <b>pdo_sqlite</b> di server/XAMPP, lalu refresh halaman. Sistem ini memakai database SQLite auto-create sesuai paket.</p></div>');
  }
  $dir = abs_path('data');
  if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
  $pdo = new PDO('sqlite:' . abs_path('data/absensi_online.sqlite'));
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $pdo->exec('PRAGMA journal_mode=WAL');
  $pdo->exec('PRAGMA busy_timeout=5000');
  return $pdo;
}
function pass_make($password) {
  if (function_exists('password_hash')) { return password_hash($password, PASSWORD_DEFAULT); }
  return 'sha1$' . sha1($password);
}
function pass_ok($password, $hash) {
  if (substr($hash, 0, 5) == 'sha1$') { return sha1($password) == substr($hash, 5); }
  if (function_exists('password_verify')) { return password_verify($password, $hash); }
  return false;
}
function csrf_token() {
  if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = md5(uniqid(mt_rand(), true)); }
  return $_SESSION['csrf_token'];
}
function csrf_input() { return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'; }
function csrf_check() {
  $ok = isset($_POST['csrf']) && isset($_SESSION['csrf_token']) && $_POST['csrf'] === $_SESSION['csrf_token'];
  if (!$ok) { die('Sesi keamanan tidak valid. Silakan refresh halaman.'); }
}
function indo_day($w) {
  $a = array('Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu');
  return isset($a[(int)$w]) ? $a[(int)$w] : '';
}
function indo_month($m) {
  $a = array(1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember');
  return isset($a[(int)$m]) ? $a[(int)$m] : '';
}
function indo_date($date) {
  $t = is_numeric($date) ? (int)$date : strtotime($date);
  return indo_day(date('w', $t)) . ', ' . date('j', $t) . ' ' . indo_month(date('n', $t)) . ' ' . date('Y', $t);
}
function short_date($date) {
  $t = is_numeric($date) ? (int)$date : strtotime($date);
  return date('j', $t) . ' ' . indo_month(date('n', $t)) . ' ' . date('Y', $t);
}
function prev_work_dates($n) {
  $out = array(); $t = strtotime('-1 day');
  while (count($out) < $n) {
    $w = date('w', $t);
    if ($w != 0 && $w != 6) { $out[] = date('Y-m-d', $t); }
    $t = strtotime('-1 day', $t);
  }
  return $out;
}
function init_db() {
  $pdo = db();
  $pdo->exec("CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT)");
  $pdo->exec("CREATE TABLE IF NOT EXISTS employees (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, role TEXT, company TEXT, avatar TEXT, phone TEXT, email TEXT, updated_at TEXT)");
  $pdo->exec("CREATE TABLE IF NOT EXISTS attendances (id INTEGER PRIMARY KEY AUTOINCREMENT, employee_id INTEGER, work_date TEXT, check_in TEXT, check_out TEXT, status TEXT, note TEXT, created_at TEXT)");
  $pdo->exec("CREATE TABLE IF NOT EXISTS admin_users (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT UNIQUE, password_hash TEXT, name TEXT, created_at TEXT)");
  $pdo->exec("CREATE TABLE IF NOT EXISTS employee_users (id INTEGER PRIMARY KEY AUTOINCREMENT, employee_id INTEGER, username TEXT UNIQUE, password_hash TEXT, name TEXT, created_at TEXT)");
  $pdo->exec("CREATE TABLE IF NOT EXISTS logs (id INTEGER PRIMARY KEY AUTOINCREMENT, kind TEXT, ip TEXT, agent TEXT, message TEXT, created_at TEXT)");

  $cnt = (int)$pdo->query("SELECT COUNT(*) FROM settings")->fetchColumn();
  if ($cnt == 0) {
    $defaults = array(
      'app_title'=>'Absensi Online',
      'app_tagline'=>'Semangat hari ini, raih masa depan! 🔔',
      'theme_note'=>'by sinu',
      'date_mode'=>'auto',
      'manual_date'=>indo_date(time()),
      'office_address'=>'Jl. Jenderal Sudirman Kav. 52-53, Senayan, Kebayoran Baru, Jakarta Selatan 12190',
      'office_accuracy'=>'± 8 meter',
      'office_updated'=>'09:12 WIB',
      'map_lat'=>'-6.2297465',
      'map_lng'=>'106.829518',
      'map_zoom'=>'12',
      'feature_add_employee'=>'locked',
      'feature_face'=>'locked',
      'feature_map'=>'locked',
      'admin_note'=>'Ingin bisa tambah pegawai, absensi wajah, dan pengaturan maps? Hubungi pengelola untuk membuka akses fitur.',
      'primary_color'=>'#0d8cff',
      'secondary_color'=>'#0667d8'
    );
    $st = $pdo->prepare("INSERT INTO settings(key,value) VALUES(?,?)");
    foreach ($defaults as $k=>$v) { $st->execute(array($k, $v)); }
  }
  $cnt = (int)$pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn();
  if ($cnt == 0) {
    $st = $pdo->prepare("INSERT INTO employees(name,role,company,avatar,phone,email,updated_at) VALUES(?,?,?,?,?,?,?)");
    $st->execute(array('Budi Santoso','Staff Operasional','PT. Lapangan Ceria','assets/img/ref_avatar.png','081234567890','budi@sinu.local',date('Y-m-d H:i:s')));
  }
  $cnt = (int)$pdo->query("SELECT COUNT(*) FROM attendances")->fetchColumn();
  if ($cnt == 0) {
    $dates = prev_work_dates(4);
    $times = array(array('08:58','17:31'),array('08:45','17:28'),array('08:50','17:35'),array('09:02','17:22'));
    $st = $pdo->prepare("INSERT INTO attendances(employee_id, work_date, check_in, check_out, status, note, created_at) VALUES(?,?,?,?,?,?,?)");
    for ($i=0; $i<count($dates); $i++) {
      $st->execute(array(1, $dates[$i], $times[$i][0], $times[$i][1], 'Hadir', 'Data awal dapat diedit dari admin.', date('Y-m-d H:i:s')));
    }
  }
  $cnt = (int)$pdo->query("SELECT COUNT(*) FROM admin_users")->fetchColumn();
  if ($cnt == 0) {
    $st = $pdo->prepare("INSERT INTO admin_users(username,password_hash,name,created_at) VALUES(?,?,?,?)");
    $st->execute(array('admin', pass_make('admin123'), 'Administrator', date('Y-m-d H:i:s')));
  }
  $cnt = (int)$pdo->query("SELECT COUNT(*) FROM employee_users")->fetchColumn();
  if ($cnt == 0) {
    $st = $pdo->prepare("INSERT INTO employee_users(employee_id,username,password_hash,name,created_at) VALUES(?,?,?,?,?)");
    $st->execute(array(1, 'pegawai', pass_make('pegawai123'), 'Pegawai', date('Y-m-d H:i:s')));
  }
}
function setting($key, $default='') {
  init_db();
  $st = db()->prepare("SELECT value FROM settings WHERE key=? LIMIT 1");
  $st->execute(array($key));
  $v = $st->fetchColumn();
  return $v === false ? $default : $v;
}
function set_setting($key, $value) {
  $st = db()->prepare("INSERT OR REPLACE INTO settings(key,value) VALUES(?,?)");
  $st->execute(array($key, (string)$value));
}
function current_employee() {
  $st = db()->query("SELECT * FROM employees ORDER BY id ASC LIMIT 1");
  $row = $st->fetch(PDO::FETCH_ASSOC);
  if (!$row) { init_db(); return current_employee(); }
  return $row;
}
function attendance_latest($limit) {
  $st = db()->prepare("SELECT * FROM attendances ORDER BY work_date DESC, id DESC LIMIT ?");
  $st->bindValue(1, (int)$limit, PDO::PARAM_INT);
  $st->execute();
  return $st->fetchAll(PDO::FETCH_ASSOC);
}
function attendance_by_id($id) {
  $st = db()->prepare("SELECT * FROM attendances WHERE id=? LIMIT 1");
  $st->execute(array((int)$id));
  return $st->fetch(PDO::FETCH_ASSOC);
}
function log_event($kind, $message) {
  try {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '-';
    $agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '-';
    $st = db()->prepare("INSERT INTO logs(kind,ip,agent,message,created_at) VALUES(?,?,?,?,?)");
    $st->execute(array($kind, $ip, substr($agent,0,250), $message, date('Y-m-d H:i:s')));
  } catch (Exception $e) {}
}
function admin_logged() { return !empty($_SESSION['admin_id']); }
function require_admin() { if (!admin_logged()) { abs_redirect('admin.php?login=1'); } }
function employee_logged() { return !empty($_SESSION['employee_user_id']) || admin_logged(); }
function require_employee() { if (!employee_logged()) { abs_redirect('login_pegawai.php'); } }
function employee_username() { return isset($_SESSION['employee_username']) ? $_SESSION['employee_username'] : 'pegawai'; }
function asset($path) { return h($path . '?v=20260511-camera6'); }
function app_date_label() {
  if (setting('date_mode','auto') == 'manual') { return setting('manual_date', indo_date(time())); }
  return indo_date(time());
}
function feature_locked($key) { return setting($key, 'locked') == 'locked'; }
function upload_avatar($field) {
  if (empty($_FILES[$field]) || empty($_FILES[$field]['tmp_name'])) { return ''; }
  if (!is_uploaded_file($_FILES[$field]['tmp_name'])) { return ''; }
  $name = $_FILES[$field]['name'];
  $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
  $allowed = array('jpg','jpeg','png','webp','gif','svg');
  if (!in_array($ext, $allowed)) { return ''; }
  if ((int)$_FILES[$field]['size'] > 2000000) { return ''; }
  $dir = abs_path('uploads/avatars');
  if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
  $new = 'avatar_' . date('Ymd_His') . '_' . mt_rand(100,999) . '.' . $ext;
  $target = $dir . '/' . $new;
  if (@move_uploaded_file($_FILES[$field]['tmp_name'], $target)) { return 'uploads/avatars/' . $new; }
  return '';
}
function icon_svg($name) {
  $common = 'width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"';
  $stroke = 'stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"';
  $map = array(
    'menu'=>'<svg '.$common.'><path '.$stroke.' d="M4 6h16M4 12h16M4 18h16"/></svg>',
    'bell'=>'<svg '.$common.'><path '.$stroke.' d="M15 17H9m9-2c-.9-1-2-2-2-5a4 4 0 0 0-8 0c0 3-1.1 4-2 5h12Z"/><path '.$stroke.' d="M10 19a2 2 0 0 0 4 0"/></svg>',
    'brief'=>'<svg '.$common.'><path '.$stroke.' d="M10 6V5a2 2 0 0 1 2-2h0a2 2 0 0 1 2 2v1"/><path '.$stroke.' d="M4 7h16v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7Z"/><path '.$stroke.' d="M4 12h16"/></svg>',
    'building'=>'<svg '.$common.'><path '.$stroke.' d="M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16"/><path '.$stroke.' d="M16 9h2a2 2 0 0 1 2 2v10"/><path '.$stroke.' d="M8 7h4M8 11h4M8 15h4M8 21v-2h4v2"/></svg>',
    'calendar'=>'<svg '.$common.'><rect '.$stroke.' x="4" y="5" width="16" height="15" rx="3"/><path '.$stroke.' d="M8 3v4M16 3v4M4 10h16"/></svg>',
    'check'=>'<svg '.$common.'><path '.$stroke.' d="m5 13 4 4L19 7"/></svg>',
    'face'=>'<svg '.$common.'><path '.$stroke.' d="M8 3H5a2 2 0 0 0-2 2v3M16 3h3a2 2 0 0 1 2 2v3M8 21H5a2 2 0 0 1-2-2v-3M16 21h3a2 2 0 0 0 2-2v-3"/><path '.$stroke.' d="M8 11h.01M16 11h.01M9 16c2 1.4 4 1.4 6 0"/></svg>',
    'door'=>'<svg '.$common.'><path '.$stroke.' d="M7 21h10V4a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v17Z"/><path '.$stroke.' d="M11 12h.01M3 21h18"/></svg>',
    'pin'=>'<svg '.$common.'><path '.$stroke.' d="M12 21s7-5.2 7-12a7 7 0 0 0-14 0c0 6.8 7 12 7 12Z"/><circle '.$stroke.' cx="12" cy="9" r="2.5"/></svg>',
    'clock'=>'<svg '.$common.'><circle '.$stroke.' cx="12" cy="12" r="9"/><path '.$stroke.' d="M12 7v5l3 2"/></svg>',
    'home'=>'<svg '.$common.'><path '.$stroke.' d="m3 11 9-8 9 8"/><path '.$stroke.' d="M5 10v10h14V10"/><path '.$stroke.' d="M9 20v-6h6v6"/></svg>',
    'bar'=>'<svg '.$common.'><path '.$stroke.' d="M5 20V9M12 20V4M19 20v-7"/><path '.$stroke.' d="M3 20h18"/></svg>',
    'user'=>'<svg '.$common.'><circle '.$stroke.' cx="12" cy="8" r="4"/><path '.$stroke.' d="M4 21a8 8 0 0 1 16 0"/></svg>',
    'arrow'=>'<svg '.$common.'><path '.$stroke.' d="M5 12h14M13 5l7 7-7 7"/></svg>',
    'lock'=>'<svg '.$common.'><rect '.$stroke.' x="5" y="11" width="14" height="10" rx="2"/><path '.$stroke.' d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>',
    'x'=>'<svg '.$common.'><path '.$stroke.' d="M6 6l12 12M18 6 6 18"/></svg>',
    'save'=>'<svg '.$common.'><path '.$stroke.' d="M5 3h12l2 2v16H5V3Z"/><path '.$stroke.' d="M8 3v6h8V3M8 21v-7h8v7"/></svg>',
    'edit'=>'<svg '.$common.'><path '.$stroke.' d="M4 20h4L18.5 9.5a2.1 2.1 0 0 0-3-3L5 17v3Z"/><path '.$stroke.' d="m14 8 3 3"/></svg>',
    'trash'=>'<svg '.$common.'><path '.$stroke.' d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>',
    'download'=>'<svg '.$common.'><path '.$stroke.' d="M12 3v12M7 10l5 5 5-5"/><path '.$stroke.' d="M5 21h14"/></svg>'
  );
  return isset($map[$name]) ? $map[$name] : $map['bell'];
}

init_db();
?>
