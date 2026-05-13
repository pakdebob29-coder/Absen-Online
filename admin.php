<?php require_once dirname(__FILE__) . '/config.php';
$msg = ''; $err = '';
if (isset($_GET['logout'])) { session_destroy(); abs_redirect('admin.php?login=1'); }
if (isset($_GET['backup'])) {
  require_admin();
  log_event('backup','Admin mengunduh backup data');
  $dbfile = abs_path('data/absensi_online.sqlite');
  if (class_exists('ZipArchive')) {
    $zipname = abs_path('data/backup_absensi_' . date('Ymd_His') . '.zip');
    $zip = new ZipArchive();
    if ($zip->open($zipname, ZipArchive::CREATE) === true) {
      if (file_exists($dbfile)) { $zip->addFile($dbfile, 'data/absensi_online.sqlite'); }
      $adir = abs_path('uploads/avatars');
      if (is_dir($adir)) {
        $files = scandir($adir);
        foreach ($files as $f) {
          if ($f != '.' && $f != '..' && is_file($adir . '/' . $f)) { $zip->addFile($adir . '/' . $f, 'uploads/avatars/' . $f); }
        }
      }
      $zip->close();
      header('Content-Type: application/zip');
      header('Content-Disposition: attachment; filename="backup_absensi_' . date('Ymd_His') . '.zip"');
      header('Content-Length: ' . filesize($zipname));
      readfile($zipname); @unlink($zipname); exit;
    }
  }
  header('Content-Type: application/octet-stream');
  header('Content-Disposition: attachment; filename="absensi_online_' . date('Ymd_His') . '.sqlite"');
  readfile($dbfile); exit;
}
if (!admin_logged() && isset($_POST['login_action'])) {
  csrf_check();
  $u = isset($_POST['username']) ? trim($_POST['username']) : '';
  $p = isset($_POST['password']) ? $_POST['password'] : '';
  $st = db()->prepare("SELECT * FROM admin_users WHERE username=? LIMIT 1");
  $st->execute(array($u));
  $admin = $st->fetch(PDO::FETCH_ASSOC);
  if ($admin && pass_ok($p, $admin['password_hash'])) {
    $_SESSION['admin_id'] = $admin['id']; $_SESSION['admin_name'] = $admin['name']; log_event('login','Admin login berhasil'); abs_redirect('admin.php');
  } else { $err = 'Username atau password belum sesuai.'; log_event('login_failed','Percobaan login admin gagal'); }
}
if (!admin_logged()) { ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Login Admin - Absensi Online</title><link rel="stylesheet" href="<?php echo asset('assets/css/app.css'); ?>"></head><body class="login-page"><div class="login-box"><h1>Admin Absensi</h1><p style="margin-top:0;color:#64748b">Masuk untuk mengubah tampilan, pegawai, riwayat, dan fitur terkunci.</p><?php if($err!=''){ ?><div class="alert err"><?php echo h($err); ?></div><?php } ?><form method="post" class="admin-form"><?php echo csrf_input(); ?><input type="hidden" name="login_action" value="1"><div class="field"><label>Username</label><input name="username" autocomplete="username" required></div><div class="field"><label>Password</label><input type="password" name="password" autocomplete="current-password" required></div><button class="admin-btn" type="submit"><?php echo icon_svg('lock'); ?> Masuk Admin</button></form><p style="font-size:13px;color:#64748b;line-height:1.5">Akun awal ada di README. Segera ganti password setelah upload.</p><a href="index.php" style="display:inline-block;margin-top:10px;color:#0873df;font-weight:800">← Kembali ke halaman absensi</a></div></body></html>
<?php exit; }

$page = isset($_GET['page']) ? preg_replace('/[^a-z_]/','',$_GET['page']) : 'dashboard';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
  csrf_check();
  $action = $_POST['action'];
  try {
    if ($action == 'save_settings') {
      $keys = array('app_title','app_tagline','date_mode','manual_date','office_address','office_accuracy','office_updated','map_lat','map_lng','map_zoom','admin_note','primary_color','secondary_color');
      foreach ($keys as $k) { if (isset($_POST[$k])) { set_setting($k, $_POST[$k]); } }
      log_event('settings','Admin menyimpan pengaturan tampilan'); $msg = 'Pengaturan berhasil disimpan.';
    } elseif ($action == 'save_employee') {
      $emp = current_employee(); $avatar = upload_avatar('avatar'); if ($avatar == '') { $avatar = $emp['avatar']; }
      $st = db()->prepare("UPDATE employees SET name=?, role=?, company=?, avatar=?, phone=?, email=?, updated_at=? WHERE id=?");
      $st->execute(array(trim($_POST['name']), trim($_POST['role']), trim($_POST['company']), $avatar, trim($_POST['phone']), trim($_POST['email']), date('Y-m-d H:i:s'), (int)$emp['id']));
      log_event('employee','Admin memperbarui pegawai utama'); $msg = 'Data pegawai berhasil diperbarui.';
    } elseif ($action == 'save_employee_login') {
      $login_user = isset($_POST['employee_username']) ? trim($_POST['employee_username']) : 'pegawai';
      $login_pass = isset($_POST['employee_password']) ? (string)$_POST['employee_password'] : '';
      if ($login_user == '') { $err = 'Username pegawai tidak boleh kosong.'; }
      elseif ($login_pass != '' && strlen($login_pass) < 6) { $err = 'Password pegawai minimal 6 karakter.'; }
      else {
        $st = db()->prepare("SELECT * FROM employee_users ORDER BY id ASC LIMIT 1");
        $st->execute();
        $eu = $st->fetch(PDO::FETCH_ASSOC);
        if ($eu) {
          if ($login_pass == '') {
            $st = db()->prepare("UPDATE employee_users SET username=?, name=? WHERE id=?");
            $st->execute(array($login_user, 'Pegawai', (int)$eu['id']));
          } else {
            $st = db()->prepare("UPDATE employee_users SET username=?, password_hash=?, name=? WHERE id=?");
            $st->execute(array($login_user, pass_make($login_pass), 'Pegawai', (int)$eu['id']));
          }
        } else {
          if ($login_pass == '') { $login_pass = 'pegawai123'; }
          $st = db()->prepare("INSERT INTO employee_users(employee_id,username,password_hash,name,created_at) VALUES(?,?,?,?,?)");
          $st->execute(array(1, $login_user, pass_make($login_pass), 'Pegawai', date('Y-m-d H:i:s')));
        }
        log_event('employee_login', 'Admin memperbarui akun login pegawai');
        $msg = 'Akun login pegawai berhasil disimpan.';
      }
    } elseif ($action == 'save_attendance') {
      $id = isset($_POST['attendance_id']) ? (int)$_POST['attendance_id'] : 0;
      $work_date = isset($_POST['work_date']) ? $_POST['work_date'] : date('Y-m-d');
      $check_in = isset($_POST['check_in']) ? $_POST['check_in'] : '';
      $check_out = isset($_POST['check_out']) ? $_POST['check_out'] : '';
      $status = isset($_POST['status']) ? $_POST['status'] : 'Hadir';
      $note = isset($_POST['note']) ? $_POST['note'] : '';
      if ($id > 0) {
        $st = db()->prepare("UPDATE attendances SET work_date=?, check_in=?, check_out=?, status=?, note=? WHERE id=?");
        $st->execute(array($work_date,$check_in,$check_out,$status,$note,$id));
        $msg = 'Riwayat absensi berhasil diperbarui.';
      } else {
        $st = db()->prepare("INSERT INTO attendances(employee_id,work_date,check_in,check_out,status,note,created_at) VALUES(?,?,?,?,?,?,?)");
        $st->execute(array(1,$work_date,$check_in,$check_out,$status,$note,date('Y-m-d H:i:s')));
        $msg = 'Riwayat absensi baru berhasil ditambahkan.';
      }
      log_event('attendance','Admin menyimpan riwayat absensi');
    } elseif ($action == 'delete_attendance') {
      $id = (int)$_POST['attendance_id'];
      $st = db()->prepare("DELETE FROM attendances WHERE id=?"); $st->execute(array($id));
      log_event('attendance','Admin menghapus riwayat absensi'); $msg = 'Riwayat absensi berhasil dihapus.';
    } elseif ($action == 'save_locks') {
      set_setting('feature_add_employee', isset($_POST['feature_add_employee']) ? 'locked' : 'open');
      set_setting('feature_face', isset($_POST['feature_face']) ? 'locked' : 'open');
      set_setting('feature_map', isset($_POST['feature_map']) ? 'locked' : 'open');
      log_event('locks','Admin menyimpan status kunci fitur'); $msg = 'Status kunci fitur berhasil disimpan.';
    } elseif ($action == 'change_password') {
      $old = isset($_POST['old_password']) ? $_POST['old_password'] : '';
      $new = isset($_POST['new_password']) ? $_POST['new_password'] : '';
      $new2 = isset($_POST['new_password2']) ? $_POST['new_password2'] : '';
      $st = db()->prepare("SELECT * FROM admin_users WHERE id=? LIMIT 1"); $st->execute(array((int)$_SESSION['admin_id'])); $admin = $st->fetch(PDO::FETCH_ASSOC);
      if (!$admin || !pass_ok($old, $admin['password_hash'])) { $err = 'Password lama belum sesuai.'; }
      elseif (strlen($new) < 6) { $err = 'Password baru minimal 6 karakter.'; }
      elseif ($new != $new2) { $err = 'Konfirmasi password belum sama.'; }
      else { $st = db()->prepare("UPDATE admin_users SET password_hash=? WHERE id=?"); $st->execute(array(pass_make($new),(int)$_SESSION['admin_id'])); $msg = 'Password admin berhasil diganti.'; log_event('password','Admin mengganti password'); }
    } elseif ($action == 'restore_db') {
      if (!empty($_FILES['dbfile']['tmp_name']) && is_uploaded_file($_FILES['dbfile']['tmp_name'])) {
        $name = $_FILES['dbfile']['name'];
        if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) == 'sqlite' || strtolower(pathinfo($name, PATHINFO_EXTENSION)) == 'db') {
          @copy(abs_path('data/absensi_online.sqlite'), abs_path('data/absensi_before_restore_' . date('Ymd_His') . '.sqlite'));
          if (@move_uploaded_file($_FILES['dbfile']['tmp_name'], abs_path('data/absensi_online.sqlite'))) { $msg = 'Restore database berhasil. Jika tampilan belum berubah, refresh halaman.'; log_event('restore','Admin restore database'); }
          else { $err = 'Restore gagal diproses.'; }
        } else { $err = 'File restore harus .sqlite atau .db'; }
      } else { $err = 'File restore belum dipilih.'; }
    }
  } catch (Exception $e) { $err = 'Terjadi error: ' . $e->getMessage(); log_event('error', $e->getMessage()); }
}
$emp = current_employee();
$pegawaiUser = db()->query("SELECT * FROM employee_users ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$attEdit = false;
if ($page == 'history' && isset($_GET['edit'])) { $attEdit = attendance_by_id((int)$_GET['edit']); }
$stats_total = (int)db()->query("SELECT COUNT(*) FROM attendances")->fetchColumn();
$logs = db()->query("SELECT * FROM logs ORDER BY id DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
function admin_nav($slug,$label,$icon,$page){ echo '<a class="'.($page==$slug?'active':'').'" href="admin.php?page='.h($slug).'">'.icon_svg($icon).'<span>'.h($label).'</span></a>'; }
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Dashboard Admin - Absensi Online</title><meta name="theme-color" content="#071f42"><link rel="stylesheet" href="<?php echo asset('assets/css/app.css'); ?>"></head><body class="admin-layout">
<aside id="adminSidebar" class="admin-sidebar"><button class="admin-close" data-close-sidebar><?php echo icon_svg('x'); ?></button><div class="admin-brand"><h1>Absensi Admin</h1><p>Panel pengelolaan by sinu</p></div><nav class="admin-menu"><?php admin_nav('dashboard','Dashboard','bar',$page); admin_nav('settings','Tampilan','edit',$page); admin_nav('employee','Pegawai','user',$page); admin_nav('history','Riwayat','clock',$page); admin_nav('locks','Kunci Fitur','lock',$page); admin_nav('backup','Backup','download',$page); admin_nav('logs','Log','brief',$page); admin_nav('password','Password','lock',$page); ?><a href="index.php" target="_blank"><?php echo icon_svg('home'); ?><span>Lihat Web</span></a><a href="admin.php?logout=1"><?php echo icon_svg('door'); ?><span>Keluar</span></a></nav></aside>
<main class="admin-main"><div class="admin-top"><div><button class="admin-toggle" data-open-sidebar><?php echo icon_svg('menu'); ?></button></div><h2><?php echo h(ucfirst(str_replace('_',' ',$page))); ?></h2><a class="admin-btn gray" href="index.php" target="_blank">Preview</a></div><?php if($msg!=''){ ?><div class="alert"><?php echo h($msg); ?></div><?php } ?><?php if($err!=''){ ?><div class="alert err"><?php echo h($err); ?></div><?php } ?>
<?php if($page == 'dashboard'){ ?>
  <section class="admin-grid"><div class="admin-card"><h3>Riwayat</h3><div class="metric"><?php echo (int)$stats_total; ?></div><p>Data absensi tersimpan.</p></div><div class="admin-card"><h3>Pegawai</h3><div class="metric">1</div><p>Tambah pegawai dikunci.</p></div><div class="admin-card"><h3>Absensi Wajah</h3><div class="metric"><?php echo feature_locked('feature_face')?'🔒':'✓'; ?></div><p>Status modul wajah.</p></div><div class="admin-card"><h3>Maps</h3><div class="metric"><?php echo feature_locked('feature_map')?'🔒':'✓'; ?></div><p>Status modul maps.</p></div><div class="admin-card big"><h3>Catatan Admin</h3><div class="admin-note"><?php echo nl2br(h(setting('admin_note',''))); ?></div></div><div class="admin-card big"><h3>Akses Cepat</h3><div class="btn-row"><a class="admin-btn" href="admin.php?page=settings"><?php echo icon_svg('edit'); ?> Edit Tampilan</a><a class="admin-btn green" href="admin.php?page=history"><?php echo icon_svg('clock'); ?> Riwayat</a><a class="admin-btn yellow" href="admin.php?page=locks"><?php echo icon_svg('lock'); ?> Kunci Fitur</a></div></div></section>
<?php } elseif($page == 'settings'){ ?>
  <section class="admin-card full"><h3>Pengaturan Tampilan & Lokasi</h3><form class="admin-form" method="post"><?php echo csrf_input(); ?><input type="hidden" name="action" value="save_settings"><div class="form-grid"><div class="field"><label>Judul Web</label><input name="app_title" value="<?php echo h(setting('app_title')); ?>"></div><div class="field"><label>Tagline</label><input name="app_tagline" value="<?php echo h(setting('app_tagline')); ?>"></div><div class="field"><label>Mode Tanggal</label><select name="date_mode"><option value="auto" <?php echo setting('date_mode')=='auto'?'selected':''; ?>>Otomatis hari ini</option><option value="manual" <?php echo setting('date_mode')=='manual'?'selected':''; ?>>Manual</option></select></div><div class="field"><label>Tanggal Manual</label><input name="manual_date" value="<?php echo h(setting('manual_date')); ?>"></div><div class="field"><label>Akurasi</label><input name="office_accuracy" value="<?php echo h(setting('office_accuracy')); ?>"></div><div class="field"><label>Waktu Update Lokasi</label><input name="office_updated" value="<?php echo h(setting('office_updated')); ?>"></div><div class="field"><label>Latitude</label><input name="map_lat" value="<?php echo h(setting('map_lat')); ?>"></div><div class="field"><label>Longitude</label><input name="map_lng" value="<?php echo h(setting('map_lng')); ?>"></div><div class="field"><label>Zoom Maps</label><input name="map_zoom" value="<?php echo h(setting('map_zoom')); ?>"></div><div class="field"><label>Warna Utama</label><input name="primary_color" value="<?php echo h(setting('primary_color')); ?>"></div></div><div class="field"><label>Alamat Kantor</label><textarea name="office_address"><?php echo h(setting('office_address')); ?></textarea></div><div class="field"><label>Catatan Admin</label><textarea name="admin_note"><?php echo h(setting('admin_note')); ?></textarea></div><button class="admin-btn" type="submit"><?php echo icon_svg('save'); ?> Simpan Pengaturan</button></form></section>
<?php } elseif($page == 'employee'){ ?>
  <section class="admin-grid"><div class="admin-card big"><h3>Edit Pegawai Utama</h3><form class="admin-form" method="post" enctype="multipart/form-data"><?php echo csrf_input(); ?><input type="hidden" name="action" value="save_employee"><div class="form-grid"><div class="field"><label>Nama</label><input name="name" value="<?php echo h($emp['name']); ?>" required></div><div class="field"><label>Jabatan</label><input name="role" value="<?php echo h($emp['role']); ?>" required></div><div class="field"><label>Instansi</label><input name="company" value="<?php echo h($emp['company']); ?>" required></div><div class="field"><label>Telepon</label><input name="phone" value="<?php echo h($emp['phone']); ?>"></div><div class="field"><label>Email</label><input name="email" value="<?php echo h($emp['email']); ?>"></div><div class="field"><label>Ganti Foto</label><input type="file" name="avatar" accept="image/*"></div></div><button class="admin-btn" type="submit"><?php echo icon_svg('save'); ?> Simpan Pegawai</button></form></div><div class="admin-card"><h3>Akun Login Pegawai</h3><p>Gunakan halaman <b>login_pegawai.php</b> untuk pegawai.</p><form class="admin-form" method="post"><?php echo csrf_input(); ?><input type="hidden" name="action" value="save_employee_login"><div class="field"><label>Username Pegawai</label><input name="employee_username" value="<?php echo h($pegawaiUser ? $pegawaiUser['username'] : 'pegawai'); ?>" required></div><div class="field"><label>Password Baru Pegawai</label><input type="password" name="employee_password" placeholder="Kosongkan jika tidak diganti"></div><button class="admin-btn" type="submit"><?php echo icon_svg('save'); ?> Simpan Akun Pegawai</button></form><p style="font-size:13px;color:#64748b;line-height:1.45">Password awal paket ini: <b>pegawai123</b>. Setelah online, sebaiknya diganti dari sini.</p></div><div class="admin-card"><h3>Tambah Pegawai</h3><p>Bagian ini dikunci. Sistem hanya memakai 1 pegawai utama.</p><button class="admin-btn yellow" data-lock data-title="Tambah Pegawai Terkunci" data-msg="Sesuai permintaan, fitur tambah pegawai dikunci. Anda tetap bisa mengedit pegawai utama."><?php echo icon_svg('lock'); ?> Fitur Terkunci</button></div></section>
<?php } elseif($page == 'history'){ $rows = attendance_latest(999); ?>
  <section class="admin-card full"><h3><?php echo $attEdit?'Edit':'Tambah'; ?> Riwayat Absensi</h3><form class="admin-form" method="post"><?php echo csrf_input(); ?><input type="hidden" name="action" value="save_attendance"><input type="hidden" name="attendance_id" value="<?php echo $attEdit?(int)$attEdit['id']:0; ?>"><div class="form-grid"><div class="field"><label>Tanggal</label><input type="date" name="work_date" value="<?php echo h($attEdit?$attEdit['work_date']:date('Y-m-d')); ?>" required></div><div class="field"><label>Status</label><select name="status"><option <?php echo ($attEdit&&$attEdit['status']=='Hadir')?'selected':''; ?>>Hadir</option><option <?php echo ($attEdit&&$attEdit['status']=='Izin')?'selected':''; ?>>Izin</option><option <?php echo ($attEdit&&$attEdit['status']=='Sakit')?'selected':''; ?>>Sakit</option><option <?php echo ($attEdit&&$attEdit['status']=='Alpha')?'selected':''; ?>>Alpha</option></select></div><div class="field"><label>Check-In</label><input type="time" name="check_in" value="<?php echo h($attEdit?$attEdit['check_in']:'08:00'); ?>"></div><div class="field"><label>Check-Out</label><input type="time" name="check_out" value="<?php echo h($attEdit?$attEdit['check_out']:'17:00'); ?>"></div></div><div class="field"><label>Catatan</label><input name="note" value="<?php echo h($attEdit?$attEdit['note']:''); ?>"></div><div class="btn-row"><button class="admin-btn" type="submit"><?php echo icon_svg('save'); ?> Simpan Riwayat</button><?php if($attEdit){ ?><a class="admin-btn gray" href="admin.php?page=history">Batal Edit</a><?php } ?></div></form></section><section class="admin-card full"><h3>Data Riwayat</h3><div class="table-wrap"><table class="admin-table"><thead><tr><th>Tanggal</th><th>Check-In</th><th>Check-Out</th><th>Status</th><th>Catatan</th><th>Aksi</th></tr></thead><tbody><?php foreach($rows as $r){ ?><tr><td><?php echo h(short_date($r['work_date'])); ?></td><td><?php echo h($r['check_in']); ?></td><td><?php echo h($r['check_out']); ?></td><td><?php echo h($r['status']); ?></td><td><?php echo h($r['note']); ?></td><td><div class="btn-row"><a class="admin-btn" href="admin.php?page=history&edit=<?php echo (int)$r['id']; ?>"><?php echo icon_svg('edit'); ?></a><form method="post" style="display:inline"><?php echo csrf_input(); ?><input type="hidden" name="action" value="delete_attendance"><input type="hidden" name="attendance_id" value="<?php echo (int)$r['id']; ?>"><button class="admin-btn red" data-confirm="Hapus riwayat ini?" type="submit"><?php echo icon_svg('trash'); ?></button></form></div></td></tr><?php } ?></tbody></table></div></section>
<?php } elseif($page == 'locks'){ ?>
  <section class="admin-card full"><h3>Kunci Fitur</h3><form class="admin-form" method="post"><?php echo csrf_input(); ?><input type="hidden" name="action" value="save_locks"><label class="detail-line"><input type="checkbox" name="feature_add_employee" <?php echo feature_locked('feature_add_employee')?'checked':''; ?>> <b>Tambah pegawai dikunci</b></label><label class="detail-line"><input type="checkbox" name="feature_face" <?php echo feature_locked('feature_face')?'checked':''; ?>> <b>Absensi muka dikunci</b></label><label class="detail-line"><input type="checkbox" name="feature_map" <?php echo feature_locked('feature_map')?'checked':''; ?>> <b>Pengaturan maps dikunci</b></label><button class="admin-btn" type="submit"><?php echo icon_svg('save'); ?> Simpan Kunci</button></form></section>
<?php } elseif($page == 'backup'){ ?>
  <section class="admin-grid"><div class="admin-card big"><h3>Backup Data</h3><p>Unduh database dan gambar avatar. Jika server mendukung ZIP, backup akan otomatis berisi database dan folder uploads.</p><a class="admin-btn green" href="admin.php?backup=1"><?php echo icon_svg('download'); ?> Download Backup</a></div><div class="admin-card big"><h3>Restore Database</h3><form class="admin-form" method="post" enctype="multipart/form-data"><?php echo csrf_input(); ?><input type="hidden" name="action" value="restore_db"><div class="field"><label>File .sqlite / .db</label><input type="file" name="dbfile" accept=".sqlite,.db"></div><button class="admin-btn red" type="submit" data-confirm="Restore akan mengganti database aktif. Lanjutkan?">Restore Database</button></form></div></section>
<?php } elseif($page == 'logs'){ ?>
  <section class="admin-card full"><h3>Log Aktivitas & IP</h3><div class="table-wrap"><table class="admin-table"><thead><tr><th>Waktu</th><th>Jenis</th><th>IP</th><th>Pesan</th><th>Perangkat</th></tr></thead><tbody><?php foreach($logs as $l){ ?><tr><td><?php echo h($l['created_at']); ?></td><td><?php echo h($l['kind']); ?></td><td><?php echo h($l['ip']); ?></td><td><?php echo h($l['message']); ?></td><td><?php echo h($l['agent']); ?></td></tr><?php } ?></tbody></table></div></section>
<?php } elseif($page == 'password'){ ?>
  <section class="admin-card big"><h3>Ganti Password Admin</h3><form class="admin-form" method="post"><?php echo csrf_input(); ?><input type="hidden" name="action" value="change_password"><div class="field"><label>Password Lama</label><input type="password" name="old_password" required></div><div class="field"><label>Password Baru</label><input type="password" name="new_password" required></div><div class="field"><label>Ulangi Password Baru</label><input type="password" name="new_password2" required></div><button class="admin-btn" type="submit"><?php echo icon_svg('save'); ?> Ganti Password</button></form></section>
<?php } else { ?><section class="admin-card"><h3>Halaman tidak ditemukan</h3></section><?php } ?>
<div class="admin-footer">developer by sinu</div></main><div id="lockedModal" class="toast-modal"><div class="toast-card"><div class="big"><?php echo icon_svg('lock'); ?></div><h3 data-modal-title>Fitur Terkunci</h3><p data-modal-msg>Fitur ini dikunci oleh pengelola.</p><button type="button" data-close-modal>Mengerti</button></div></div><script src="<?php echo asset('assets/js/app.js'); ?>"></script></body></html>
