<?php
require_once dirname(__FILE__) . '/config.php';

if (isset($_GET['logout'])) {
  unset($_SESSION['employee_user_id']);
  unset($_SESSION['employee_id']);
  unset($_SESSION['employee_username']);
  log_event('pegawai_logout', 'Pegawai keluar dari sistem');
  abs_redirect('login_pegawai.php');
}

if (employee_logged() && !admin_logged()) { abs_redirect('index.php'); }

$err = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login_pegawai'])) {
  csrf_check();
  $username = isset($_POST['username']) ? trim($_POST['username']) : '';
  $password = isset($_POST['password']) ? (string)$_POST['password'] : '';
  $st = db()->prepare("SELECT * FROM employee_users WHERE username=? LIMIT 1");
  $st->execute(array($username));
  $user = $st->fetch(PDO::FETCH_ASSOC);
  if ($user && pass_ok($password, $user['password_hash'])) {
    $_SESSION['employee_user_id'] = (int)$user['id'];
    $_SESSION['employee_id'] = (int)$user['employee_id'];
    $_SESSION['employee_username'] = $user['username'];
    log_event('pegawai_login', 'Pegawai login: ' . $user['username']);
    abs_redirect('index.php');
  } else {
    $err = 'Username atau password pegawai salah.';
    log_event('pegawai_login_failed', 'Percobaan login pegawai gagal: ' . $username);
  }
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Login Pegawai - Absensi Online</title><meta name="theme-color" content="#0b8cff"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Nunito:wght@500;700;800;900&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?php echo asset('assets/css/app.css'); ?>"></head><body class="login-page employee-login">
  <div class="login-box pegawai-login-box">
    <div class="pegawai-login-head">
      <div><h1>Login Pegawai</h1><p>Masuk untuk membuka halaman absensi.</p></div>
      <img src="assets/img/ref_profile_icon.png" alt="Pegawai">
    </div>
    <?php if($err!=''){ ?><div class="alert err"><?php echo h($err); ?></div><?php } ?>
    <form method="post" class="admin-form">
      <?php echo csrf_input(); ?>
      <input type="hidden" name="login_pegawai" value="1">
      <div class="field"><label>Username Pegawai</label><input name="username" autocomplete="username" required autofocus></div>
      <div class="field"><label>Password Pegawai</label><input type="password" name="password" autocomplete="current-password" required></div>
      <button class="admin-btn" type="submit"><?php echo icon_svg('lock'); ?> Masuk Pegawai</button>
    </form>
    <div class="login-mini-links"><a href="admin.php">Masuk Admin</a></div>
  </div>
</body></html>
