<?php require_once dirname(__FILE__) . '/config.php'; require_employee(); log_event('visit','Membuka halaman pegawai');
$emp = current_employee();
$page = isset($_GET['page']) ? preg_replace('/[^a-z_]/','',$_GET['page']) : 'home';
if ($page == '') { $page = 'home'; }
$hist = attendance_latest($page == 'home' ? 4 : 100);
$lat = setting('map_lat','-6.2297465'); $lng = setting('map_lng','106.829518'); $zoom = (int)setting('map_zoom','13');
$mapUrl = 'https://www.openstreetmap.org/export/embed.html?bbox=' . urlencode(((float)$lng-0.045) . ',' . ((float)$lat-0.03) . ',' . ((float)$lng+0.045) . ',' . ((float)$lat+0.03)) . '&layer=mapnik&marker=' . urlencode($lat . ',' . $lng);
function render_history($rows) { foreach ($rows as $r) { $t = strtotime($r['work_date']); ?>
  <div class="history-row">
    <div class="day"><strong><?php echo h(indo_day(date('w',$t))); ?></strong><span><?php echo h(short_date($r['work_date'])); ?></span></div>
    <div class="inout"><span class="sq-icon"><?php echo icon_svg('arrow'); ?></span><span>Check-In <small><?php echo h($r['check_in']); ?> WIB</small></span></div>
    <div class="inout out"><span class="sq-icon"><?php echo icon_svg('arrow'); ?></span><span>Check-Out <small><?php echo h($r['check_out']); ?> WIB</small></span></div>
    <div class="badge-ok"><?php echo h($r['status']); ?></div>
    <div class="chev">›</div>
  </div>
<?php } }
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?php echo h(setting('app_title','Absensi Online')); ?></title><meta name="theme-color" content="#0b8cff"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Nunito:wght@500;700;800;900&display=swap" rel="stylesheet"><link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIINfQtwlrNfJ0BLxTtmI3x1Uo9g3YR4X8=" crossorigin=""><link rel="stylesheet" href="<?php echo asset('assets/css/app.css'); ?>"></head><body>
<div class="site-wrap">
  <header class="top-hero">
    <div class="hero-row">
      <button class="hamb" type="button" data-open-menu aria-label="Buka menu"><?php echo icon_svg('menu'); ?></button>
      <div><h1 class="brand-title"><?php echo h(setting('app_title','Absensi Online')); ?></h1><p class="brand-sub"><?php echo h(setting('app_tagline','Semangat hari ini, raih masa depan!')); ?></p></div>
    </div>
    <img class="hero-mascot" src="assets/img/ref_mascot_top.png" alt="Mascot absensi"><img class="hero-door" src="assets/img/ref_door_top.png" alt="Aksen pintu">
  </header>

  <section class="profile-card">
    <div class="profile-avatar"><img src="<?php echo h($emp['avatar']); ?>" alt="Foto pegawai"><span class="bell-dot"></span></div>
    <div>
      <p class="hello">Halo,</p>
      <h2 class="emp-name"><?php echo h($emp['name']); ?> <span style="color:#ffd331">✦</span></h2>
      <div class="emp-meta"><?php echo icon_svg('brief'); ?><span><?php echo h($emp['role']); ?></span></div>
      <div class="emp-meta"><?php echo icon_svg('building'); ?><span><?php echo h($emp['company']); ?></span></div>
    </div>
    <div class="date-pill"><?php echo icon_svg('calendar'); ?><span><?php echo h(app_date_label()); ?></span></div>
  </section>

<?php if ($page == 'home') { ?>
  <main class="content-grid">
    <section class="panel">
      <img class="panel-prop door-prop" src="assets/img/ref_door_small.png" alt="Pintu">
      <div class="panel-head"><?php echo icon_svg('bell'); ?> <span>Status Hari Ini</span></div>
      <div class="status-body"><div class="dash-box"><div class="status-check"><?php echo icon_svg('check'); ?></div><div class="status-copy"><strong>Belum Check-In</strong><span>Silakan lakukan absensi untuk memulai hari!</span></div></div></div>
    </section>

    <section class="panel">
      <img class="panel-prop fly-prop" src="assets/img/ref_propeller.png" alt="Aksen">
      <div class="panel-head"><?php echo icon_svg('face'); ?> <span>Absensi Wajah</span></div>
      <div class="face-body">
        <div class="face-frame camera-frame" data-camera-box>
          <video id="faceCamera" class="face-camera" autoplay muted playsinline></video>
          <div class="face-photo camera-fallback"><img src="<?php echo h($emp['avatar']); ?>" alt="Preview wajah"></div>
          <div class="camera-cover" data-camera-cover>Aktifkan Kamera</div>
        </div>
        <div class="face-side">
          Posisikan wajah<br>di dalam bingkai
          <span class="camera-note" data-camera-note>Modul kamera masih dikunci</span>
          <span class="camera-time" data-camera-time>Durasi kamera: 05:00</span>
          <button type="button" class="camera-start" data-start-camera>Buka Kamera</button>
          <img class="mini-mascot" src="assets/img/ref_mini_mascot.png" alt="Mascot kamera">
        </div>
        <div class="action-row">
          <button class="action-btn btn-in" data-lock data-title="Absensi Wajah Terkunci" data-msg="Kamera hanya aktif sebagai preview selama 5 menit. Modul kamera absensi masih dikunci sesuai pengaturan admin."><?php echo icon_svg('door'); ?> Check-In</button>
          <button class="action-btn btn-out" data-lock data-title="Absensi Wajah Terkunci" data-msg="Kamera hanya aktif sebagai preview selama 5 menit. Modul kamera absensi masih dikunci sesuai pengaturan admin."><?php echo icon_svg('door'); ?> Check-Out</button>
        </div>
      </div>
    </section>
  </main>

  <section class="panel map-panel">
    <img class="panel-prop fly-prop" src="assets/img/ref_propeller.png" alt="Aksen">
    <div class="panel-head"><?php echo icon_svg('pin'); ?> <span>Lokasi Anda</span></div>
    <div class="map-body">
      <div class="map-shot"><div id="liveMap" class="live-map" data-lat="<?php echo h($lat); ?>" data-lng="<?php echo h($lng); ?>" data-zoom="<?php echo h($zoom); ?>"></div></div>
      <div class="map-info">
        <div style="display:flex;gap:12px;align-items:center"><?php echo icon_svg('check'); ?><div><h3>Lokasi Terverifikasi</h3><span class="map-dot">Akurasi tinggi</span></div></div>
        <div class="map-row"><?php echo icon_svg('pin'); ?><div><?php echo nl2br(h(setting('office_address',''))); ?></div></div>
        <div class="map-row"><?php echo icon_svg('clock'); ?><div>Akurasi: <?php echo h(setting('office_accuracy','± 8 meter')); ?><br>Diperbarui: <?php echo h(setting('office_updated','09:12 WIB')); ?></div></div>
        <?php if (feature_locked('feature_map')) { ?><div style="margin-top:12px"><span class="locked-ribbon"><?php echo icon_svg('lock'); ?> Maps terkunci</span></div><?php } ?>
      </div>
    </div>
  </section>

  <section class="panel history-panel">
    <div class="panel-head history-head"><span style="display:flex;align-items:center;gap:14px"><?php echo icon_svg('clock'); ?> Riwayat Absensi</span><a class="see-all" href="?page=history">Lihat Semua ›</a></div>
    <div class="history-list"><?php render_history($hist); ?></div>
  </section>
<?php } elseif ($page == 'history') { ?>
  <section class="page-card"><h2 class="page-title">Riwayat Absensi</h2><div class="history-list"><?php render_history($hist); ?></div></section>
<?php } elseif ($page == 'reports') { $total = count(attendance_latest(999)); ?>
  <section class="page-card"><h2 class="page-title">Laporan</h2><div class="report-grid"><div class="stat-card"><b><?php echo (int)$total; ?></b><span>Total Hadir</span></div><div class="stat-card"><b>0</b><span>Terlambat</span></div><div class="stat-card"><b>100%</b><span>Kedisiplinan</span></div></div><p style="line-height:1.6;color:#475569">Laporan ringkas pegawai. Detail rekap dan edit data tersedia di halaman admin.</p></section>
<?php } elseif ($page == 'profile') { ?>
  <section class="page-card"><h2 class="page-title">Profil</h2><div class="profile-detail"><div class="detail-line"><?php echo icon_svg('user'); ?><div><b><?php echo h($emp['name']); ?></b><br><?php echo h($emp['role']); ?></div></div><div class="detail-line"><?php echo icon_svg('lock'); ?><div>Akun aktif: <b><?php echo h(employee_username()); ?></b></div></div><div class="detail-line"><?php echo icon_svg('building'); ?><div><?php echo h($emp['company']); ?></div></div><div class="detail-line"><?php echo icon_svg('pin'); ?><div><?php echo h(setting('office_address','')); ?></div></div><a class="admin-btn red" href="login_pegawai.php?logout=1"><?php echo icon_svg('door'); ?> Keluar Pegawai</a></div></section>
<?php } else { ?>
  <section class="page-card"><h2 class="page-title">Halaman tidak ditemukan</h2><p>Silakan kembali ke beranda.</p></section>
<?php } ?>

  <nav class="bottom-nav" aria-label="Navigasi bawah">
    <a class="nav-item <?php echo $page=='home'?'active':''; ?>" href="?page=home"><?php echo icon_svg('home'); ?><span>Beranda</span></a>
    <a class="nav-item <?php echo $page=='history'?'active':''; ?>" href="?page=history"><?php echo icon_svg('clock'); ?><span>Riwayat</span></a>
    <a class="nav-bell" href="?page=home" aria-label="Absensi"><span><img src="assets/img/ref_bell_big.png" alt="Absensi"></span></a>
    <a class="nav-item <?php echo $page=='reports'?'active':''; ?>" href="?page=reports"><?php echo icon_svg('bar'); ?><span>Laporan</span></a>
    <a class="nav-item <?php echo $page=='profile'?'active':''; ?>" href="?page=profile"><img src="assets/img/ref_profile_icon.png" alt="" style="width:34px;height:34px;object-fit:contain"><span>Profil</span></a>
  </nav>
</div>

<div id="quickMenu" class="quick-menu" aria-hidden="true">
  <div class="quick-backdrop" data-close-menu></div>
  <aside class="quick-sheet">
    <button class="quick-close" type="button" data-close-menu aria-label="Tutup menu"><?php echo icon_svg('x'); ?></button>
    <h3>Menu Absensi</h3>
    <a href="?page=home"><?php echo icon_svg('home'); ?> Beranda</a>
    <a href="?page=history"><?php echo icon_svg('clock'); ?> Riwayat</a>
    <a href="?page=reports"><?php echo icon_svg('bar'); ?> Laporan</a>
    <a href="?page=profile"><?php echo icon_svg('user'); ?> Profil</a>
    <a href="login_pegawai.php?logout=1"><?php echo icon_svg('door'); ?> Keluar Pegawai</a><a href="admin.php"><?php echo icon_svg('lock'); ?> Admin</a>
  </aside>
</div>

<div id="lockedModal" class="toast-modal"><div class="toast-card"><div class="big"><?php echo icon_svg('lock'); ?></div><h3 data-modal-title>Fitur Terkunci</h3><p data-modal-msg>Fitur ini dikunci oleh pengelola.</p><button type="button" data-close-modal>Mengerti</button></div></div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script><script src="<?php echo asset('assets/js/app.js'); ?>"></script>
</body></html>
