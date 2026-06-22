<?php
/**
 * profile.php
 * Halaman profil pribadi user yang sedang login.
 * Bisa mengubah nama tampilan dan mengganti password sendiri.
 * Bisa diakses oleh semua role (admin & user).
 */

session_start();

// Jika belum login, paksa balik ke halaman login
if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }

// Ambil data user dari session
$nama_user = $_SESSION['user_nama'] ?? 'Admin';
$role      = $_SESSION['user_role'] ?? 'user';
$username  = $_SESSION['username'] ?? '';

// Ambil koneksi database
require_once 'config/db.php';

$id = (int)$_SESSION['user_id'];

// ============================================================
// AMBIL DATA USER YANG SEDANG LOGIN DARI DATABASE
// Data ini dipakai untuk menampilkan informasi akun & form
// ============================================================
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

// Jika user tidak ditemukan (misal sudah dihapus admin), paksa logout
if (!$user) { session_destroy(); header('Location: index.php'); exit; }

$errors  = [];
$success = '';

// ============================================================
// PROSES FORM — Ada 2 aksi berbeda di halaman ini:
// 'update_profil'   = ganti nama tampilan
// 'ganti_password'  = ganti password
// Dibedakan lewat field hidden <input name="action">
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    // ── AKSI 1: UPDATE NAMA TAMPILAN ──
    if ($_POST['action'] === 'update_profil') {
        $nama_baru = trim($_POST['nama'] ?? '');

        if (!$nama_baru) {
            $errors[] = 'Nama tidak boleh kosong.';
        } else {
            // Update nama di database
            $pdo->prepare("UPDATE users SET nama = ? WHERE id = ?")->execute([$nama_baru, $id]);

            // Update juga di session, agar navbar langsung berubah tanpa perlu login ulang
            $_SESSION['user_nama'] = $nama_baru;
            $nama_user = $nama_baru;
            $success   = 'profil_ok';

            // Ambil ulang data user terbaru dari database untuk ditampilkan
            $stmt->execute([$id]);
            $user = $stmt->fetch();
        }
    }

    // ── AKSI 2: GANTI PASSWORD ──
    if ($_POST['action'] === 'ganti_password') {
        $pass_lama  = $_POST['password_lama']  ?? '';
        $pass_baru  = $_POST['password_baru']  ?? '';
        $pass_ulang = $_POST['password_ulang'] ?? '';

        // password_verify: cek apakah password lama yang diketik cocok
        // dengan hash yang tersimpan di database
        if (!password_verify($pass_lama, $user['password'])) {
            $errors[] = 'Password lama tidak sesuai.';
        } elseif (strlen($pass_baru) < 6) {
            $errors[] = 'Password baru minimal 6 karakter.';
        } elseif ($pass_baru !== $pass_ulang) {
            $errors[] = 'Konfirmasi password tidak cocok.';
        } else {
            // Hash password baru sebelum disimpan — tidak pernah simpan password polos
            $hash = password_hash($pass_baru, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $id]);
            $success = 'password_ok';
        }
    }
}

// Hitung user pending untuk badge notifikasi admin di navbar
$userPending = $pdo->query("SELECT COUNT(*) FROM users WHERE status='Nonaktif'")->fetchColumn();

// ============================================================
// STATISTIK UNTUK TAB DI HEADER PROFIL
// ============================================================
$totalKontrak    = $pdo->query("SELECT COUNT(*) FROM kontrak")->fetchColumn();
$totalPerusahaan = $pdo->query("SELECT COUNT(*) FROM perusahaan")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/jpeg" href="img/logo-pln.jpg">
<title>Profil Saya — PLN UID S2JB</title>

<!-- Font Google -->
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">

<!-- Library ikon Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
/* ============================================================ */
/* VARIABEL GLOBAL */
/* ============================================================ */
:root {
    --blue:      #005baa;
    --blue-dark: #003d7a;
    --blue-mid:  #0077c0;
    --gold:      #fff200;
    --bg:        #f0f4f9;
    --card:      #fff;
    --border:    #dde3ed;
    --r:         12px;
    --sh:        0 2px 16px rgba(0,60,120,.08);
    --nav-h:     62px;
}

/* Reset bawaan browser */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

/* Gaya dasar halaman */
body { font-family:'Plus Jakarta Sans',sans-serif; background:var(--bg); color:#0a0f1e; min-height:100vh; display:flex; flex-direction:column; }

/* ============================================================ */
/* NAVBAR */
/* ============================================================ */
.navbar { position:sticky; top:0; z-index:200; height:var(--nav-h); background:var(--blue); display:flex; align-items:center; padding:0 28px; box-shadow:0 2px 16px rgba(0,40,100,.25); }
.navbar-brand { display:flex; align-items:center; gap:10px; text-decoration:none; flex-shrink:0; margin-right:32px; }
.brand-logo { height:36px; object-fit:contain; }
.brand-logo-fallback { width:36px; height:36px; background:rgba(255,255,255,.2); border-radius:8px; display:flex; align-items:center; justify-content:center; color:var(--gold); font-size:16px; }
.brand-name { display:flex; flex-direction:column; line-height:1.2; }
.brand-name strong { font-family:'Sora',sans-serif; font-size:14px; font-weight:800; color:#fff; }
.brand-name small  { font-size:10px; color:rgba(255,255,255,.65); font-weight:500; }
.nav-links  { display:flex; align-items:center; gap:2px; flex:1; }
.nav-link   { display:flex; align-items:center; gap:7px; padding:8px 14px; border-radius:9px; font-size:13px; font-weight:600; color:rgba(255,255,255,.75); text-decoration:none; transition:.18s; white-space:nowrap; }
.nav-link:hover  { background:rgba(255,255,255,.15); color:#fff; }
.nav-link.active { background:rgba(255,255,255,.22); color:#fff; }
.nav-link .nl-badge { background:var(--gold); color:#0a1628; font-size:9.5px; font-weight:700; padding:1px 6px; border-radius:20px; }
.nav-divider { width:1px; height:24px; background:rgba(255,255,255,.2); margin:0 8px; }
.navbar-right { display:flex; align-items:center; gap:10px; margin-left:auto; }
.nav-date { font-size:12px; color:rgba(255,255,255,.8); background:rgba(255,255,255,.12); padding:6px 14px; border-radius:8px; font-weight:500; }
.nav-icon-btn { width:36px; height:36px; border-radius:9px; border:1px solid rgba(255,255,255,.25); background:rgba(255,255,255,.12); display:flex; align-items:center; justify-content:center; cursor:pointer; color:rgba(255,255,255,.85); font-size:14px; transition:.18s; text-decoration:none; position:relative; }
.nav-icon-btn:hover { background:rgba(255,255,255,.25); color:#fff; }
.notif-dot { position:absolute; top:6px; right:6px; width:7px; height:7px; background:var(--gold); border-radius:50%; border:1.5px solid var(--blue); }
.nav-avatar { width:36px; height:36px; border-radius:50%; background:var(--gold); display:flex; align-items:center; justify-content:center; color:var(--blue-dark); font-weight:800; font-size:14px; text-decoration:none; }
.hamburger { display:none; background:none; border:none; font-size:20px; cursor:pointer; color:#fff; padding:4px 8px; margin-right:8px; }

/* ============================================================ */
/* PAGE HEADER — Hero profil dengan avatar besar & tab statistik */
/* ============================================================ */
.page-header { background:linear-gradient(135deg,var(--blue-dark),var(--blue) 60%,var(--blue-mid)); padding:0; position:relative; overflow:hidden; }
/* Hiasan lingkaran transparan di pojok kanan atas */
.page-header::before { content:''; position:absolute; right:-80px; top:-80px; width:340px; height:340px; border-radius:50%; background:rgba(255,255,255,.04); }
/* Hiasan lingkaran transparan di pojok kiri bawah */
.page-header::after { content:''; position:absolute; left:-40px; bottom:-60px; width:220px; height:220px; border-radius:50%; background:rgba(0,170,220,.1); }

/* Bagian hero: avatar + info nama (kiri) & tab statistik (kanan) */
.profile-hero { position:relative; z-index:2; padding:32px 32px 0; display:flex; align-items:flex-end; justify-content:space-between; gap:20px; flex-wrap:wrap; }
.profile-hero-left { display:flex; align-items:flex-end; gap:20px; }

/* Avatar besar bulat berisi huruf pertama nama */
.profile-big-avatar { width:80px; height:80px; border-radius:50%; background:var(--gold); display:flex; align-items:center; justify-content:center; font-family:'Sora',sans-serif; font-size:30px; font-weight:800; color:var(--blue-dark); border:3px solid rgba(255,255,255,.3); flex-shrink:0; }
.profile-info { padding-bottom:4px; }
.profile-info h1 { font-family:'Sora',sans-serif; font-size:22px; font-weight:800; color:#fff; margin-bottom:5px; }
.profile-info .profile-meta { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }

/* Badge role (admin/user) dengan warna berbeda */
.role-badge { display:inline-flex; align-items:center; gap:5px; padding:3px 12px; border-radius:20px; font-size:11.5px; font-weight:700; }
.role-admin { background:rgba(124,58,237,.3); color:#e9d5ff; border:1px solid rgba(124,58,237,.4); }
.role-user  { background:rgba(0,119,192,.3); color:#bae6fd; border:1px solid rgba(0,119,192,.4); }
.username-badge { font-size:12px; color:rgba(255,255,255,.6); display:flex; align-items:center; gap:5px; }

/* Tab statistik kanan atas (Total Kontrak & Perusahaan) */
.profile-stats { display:flex; gap:0; align-self:flex-end; }
.pstat { padding:10px 20px; text-align:center; border-radius:10px 10px 0 0; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.12); border-bottom:none; min-width:100px; }
.pstat+.pstat { margin-left:4px; }
.pstat-num { font-family:'Sora',sans-serif; font-size:20px; font-weight:800; color:#fff; line-height:1; margin-bottom:3px; }
.pstat-lbl { font-size:10px; font-weight:600; color:rgba(255,255,255,.65); }

/* ============================================================ */
/* PAGE BODY */
/* ============================================================ */
.page-body { flex:1; padding:28px 32px 48px; max-width:900px; width:100%; margin:0 auto; }

/* ============================================================ */
/* ALERT — Pesan sukses/error setelah submit form */
/* ============================================================ */
.alert { padding:13px 18px; border-radius:10px; margin-bottom:20px; font-size:13px; font-weight:600; display:flex; align-items:center; gap:10px; }
.alert-success { background:#edfbf3; border:1px solid #6ee7b7; color:#14803c; }
.alert-error   { background:#fdecea; border:1px solid #fca5a5; color:#b91c1c; }
.alert-error ul { margin:6px 0 0 18px; font-weight:400; }

/* ============================================================ */
/* LAYOUT GRID — 2 kolom untuk kartu-kartu profil */
/* ============================================================ */
.profile-grid { display:grid; grid-template-columns:1fr 1fr; gap:18px; }

/* ============================================================ */
/* PCARD — Kartu generik untuk setiap bagian profil */
/* ============================================================ */
.pcard { background:var(--card); border:1px solid var(--border); border-radius:var(--r); box-shadow:var(--sh); overflow:hidden; margin-bottom:18px; }
.pcard.full { grid-column:1/-1; } /* Kartu yang memakan lebar penuh (2 kolom) */
.pcard-head { padding:15px 22px; border-bottom:1px solid var(--border); background:#f8fafc; display:flex; align-items:center; gap:10px; }
.pcard-head i    { color:var(--blue-mid); font-size:15px; }
.pcard-head span { font-size:13.5px; font-weight:700; color:#0a0f1e; }
.pcard-body { padding:22px 24px; }

/* ============================================================ */
/* INFO ROW — Baris info dengan ikon (tidak dipakai langsung di sini, */
/* tapi style tersedia untuk konsistensi dengan halaman lain) */
/* ============================================================ */
.info-row    { display:flex; align-items:center; gap:14px; padding:12px 0; border-bottom:1px solid var(--border); }
.info-row:last-child { border-bottom:none; }
.info-icon   { width:36px; height:36px; border-radius:9px; background:#f0f4f9; display:flex; align-items:center; justify-content:center; font-size:14px; color:var(--blue-mid); flex-shrink:0; }
.info-label  { font-size:11px; color:#94a3b8; font-weight:600; text-transform:uppercase; letter-spacing:.4px; margin-bottom:2px; }
.info-value  { font-size:13.5px; font-weight:600; color:#0a0f1e; }

/* ============================================================ */
/* FORM — Untuk form ganti nama & ganti password */
/* ============================================================ */
.form-group { display:flex; flex-direction:column; gap:6px; margin-bottom:16px; }
.form-group:last-child { margin-bottom:0; }
label { font-size:12.5px; font-weight:700; color:#334155; }
.form-control { padding:10px 14px; border:1.5px solid var(--border); border-radius:9px; font-size:13px; font-family:inherit; color:#0a0f1e; background:#f8fafc; transition:.18s; outline:none; width:100%; }
.form-control:focus { border-color:var(--blue-mid); background:#fff; box-shadow:0 0 0 3px rgba(0,119,192,.12); }
.form-control::placeholder { color:#94a3b8; }

/* ============================================================ */
/* PASSWORD STRENGTH METER — Indikator kekuatan password baru */
/* ============================================================ */
.pass-wrap { position:relative; }
/* Tombol mata untuk show/hide password */
.pass-toggle { position:absolute; right:13px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color:#94a3b8; font-size:14px; padding:2px; }
/* Bar abu-abu kosong sebagai latar belakang indikator */
.strength-bar { height:4px; border-radius:20px; background:#e2e8f0; margin-top:6px; overflow:hidden; }
/* Bar warna yang lebarnya berubah sesuai kekuatan password */
.strength-fill { height:100%; border-radius:20px; transition:width .3s, background .3s; }
.strength-text { font-size:11px; margin-top:3px; font-weight:600; }

/* ============================================================ */
/* TOMBOL */
/* ============================================================ */
.btn-primary { padding:11px 24px; background:var(--blue); color:#fff; border:none; border-radius:9px; font-size:13.5px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:8px; transition:.18s; }
.btn-primary:hover { background:var(--blue-dark); }
.btn-danger { padding:11px 24px; background:#fdecea; color:#e53935; border:1.5px solid #fca5a5; border-radius:9px; font-size:13.5px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:8px; transition:.18s; text-decoration:none; }
.btn-danger:hover { background:#e53935; color:#fff; border-color:#e53935; }
.hint { font-size:11px; color:#64748b; margin-top:3px; }

/* ============================================================ */
/* AKUN ITEM — Baris info di kartu "Informasi Akun" */
/* ============================================================ */
.akun-item { display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-bottom:1px solid var(--border); font-size:13px; }
.akun-item:last-child { border-bottom:none; }
.akun-label { color:#64748b; font-weight:500; }
.akun-value { font-weight:700; color:#0a0f1e; }
.akun-value.green  { color:#1db954; }
.akun-value.purple { color:#7c3aed; }

/* ============================================================ */
/* SESSION BOX — Kotak info sesi aktif */
/* ============================================================ */
.session-box { background:#f0f4f9; border-radius:10px; padding:14px 16px; display:flex; align-items:center; gap:12px; font-size:12.5px; color:#475569; }
.session-box i { font-size:18px; color:var(--blue-mid); flex-shrink:0; }

/* ============================================================ */
/* LOGOUT CARD — Kartu tombol logout di bagian bawah */
/* ============================================================ */
.logout-card { background:var(--card); border:1px solid var(--border); border-radius:var(--r); box-shadow:var(--sh); padding:22px 24px; display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; }
.logout-info h3 { font-size:14px; font-weight:700; color:#0a0f1e; margin-bottom:4px; }
.logout-info p  { font-size:12.5px; color:#64748b; }

/* ============================================================ */
/* FOOTER */
/* ============================================================ */
.page-footer { background:var(--card); border-top:1px solid var(--border); padding:16px 28px; display:flex; align-items:center; justify-content:space-between; font-size:11.5px; color:#334155; }

/* ============================================================ */
/* MOBILE DRAWER */
/* ============================================================ */
.mobile-drawer  { display:none; position:fixed; inset:0; z-index:300; }
.drawer-overlay { position:absolute; inset:0; background:rgba(0,0,0,.5); }
.drawer-panel   { position:absolute; left:0; top:0; bottom:0; width:260px; background:#0a1628; padding:24px 16px; display:flex; flex-direction:column; gap:4px; overflow-y:auto; }
.drawer-link    { display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:9px; color:rgba(255,255,255,.65); text-decoration:none; font-size:13.5px; font-weight:500; transition:.18s; }
.drawer-link:hover, .drawer-link.active { background:rgba(0,170,220,.18); color:#fff; }
.drawer-close   { position:absolute; top:16px; right:16px; background:none; border:none; color:rgba(255,255,255,.5); font-size:20px; cursor:pointer; }

/* Animasi muncul dari bawah, dipakai di semua pcard */
@keyframes fadeUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }
.anim { animation: fadeUp .35s ease both; }

/* ============================================================ */
/* RESPONSIVE */
/* ============================================================ */
@media (max-width:900px) {
    .nav-links     { display:none; }
    .hamburger     { display:block; }
    .profile-stats { display:none; }              /* Tab statistik disembunyikan di HP */
    .profile-grid  { grid-template-columns:1fr; } /* Kartu jadi 1 kolom */
    .page-body     { padding:16px; }
    .profile-hero  { padding:20px 16px 0; flex-direction:column; align-items:flex-start; }
}
</style>
</head>
<body>

<!-- ============================================================ -->
<!-- NAVBAR -->
<!-- ============================================================ -->
<nav class="navbar">
    <button class="hamburger" onclick="openDrawer()"><i class="fa-solid fa-bars"></i></button>
    <a href="dashboard.php" class="navbar-brand">
        <img src="img/logo-pln.jpg" alt="PLN" class="brand-logo"
             onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
        <span class="brand-logo-fallback" style="display:none"><i class="fa-solid fa-bolt"></i></span>
        <div class="brand-name">
            <strong>PLN UID S2JB</strong>
            <small>Monitoring Kontrak Bidang Niaga</small>
        </div>
    </a>
    <div class="nav-links">
        <a href="dashboard.php"  class="nav-link"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
        <a href="monitoring.php" class="nav-link"><i class="fa-solid fa-file-contract"></i> Monitoring Kontrak</a>
        <a href="diagram.php"    class="nav-link"><i class="fa-solid fa-chart-pie"></i> Diagram &amp; Statistik</a>
        <a href="about.php"      class="nav-link"><i class="fa-solid fa-circle-info"></i> About</a>
        <?php if ($role === 'admin'): ?>
        <div class="nav-divider"></div>
        <a href="perusahaan.php" class="nav-link"><i class="fa-solid fa-building"></i> Perusahaan</a>
        <a href="users.php" class="nav-link">
            <i class="fa-solid fa-users"></i> Kelola User
            <?php if ($userPending > 0): ?><span class="nl-badge"><?= $userPending ?></span><?php endif; ?>
        </a>
        <?php endif; ?>
    </div>
    <div class="navbar-right">
        <div class="nav-date"><i class="fa-regular fa-calendar" style="margin-right:5px"></i><?= date('d M Y') ?></div>
        <?php if ($role === 'admin' && $userPending > 0): ?>
        <a href="users.php" class="nav-icon-btn"><i class="fa-solid fa-bell"></i><span class="notif-dot"></span></a>
        <?php endif; ?>
        <!-- Avatar di navbar diberi border emas untuk menandai halaman aktif (profil) -->
        <a href="profile.php" class="nav-avatar" style="border:2px solid var(--gold)"><?= strtoupper(substr($nama_user, 0, 1)) ?></a>
        <a href="api/logout.php" class="nav-icon-btn" title="Logout"><i class="fa-solid fa-right-from-bracket"></i></a>
    </div>
</nav>

<!-- ============================================================ -->
<!-- PAGE HEADER — Hero profil -->
<!-- ============================================================ -->
<div class="page-header">
    <div class="profile-hero">
        <div class="profile-hero-left">
            <!-- Avatar besar berisi huruf pertama nama -->
            <div class="profile-big-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
            <div class="profile-info">
                <h1><?= htmlspecialchars($user['nama']) ?></h1>
                <div class="profile-meta">
                    <!-- Badge role: warna ungu untuk admin, biru untuk user -->
                    <span class="role-badge <?= $role === 'admin' ? 'role-admin' : 'role-user' ?>">
                        <i class="fa-solid <?= $role === 'admin' ? 'fa-user-shield' : 'fa-user' ?>"></i>
                        <?= ucfirst($role) ?>
                    </span>
                    <span class="username-badge">
                        <i class="fa-solid fa-at"></i><?= htmlspecialchars($user['username']) ?>
                    </span>
                    <span class="username-badge">
                        <i class="fa-solid fa-circle" style="font-size:8px;color:#1db954"></i>
                        <?= $user['status'] === 'Aktif' ? 'Akun Aktif' : 'Nonaktif' ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Tab statistik di kanan atas -->
        <div class="profile-stats">
            <div class="pstat">
                <div class="pstat-num"><?= $totalKontrak ?></div>
                <div class="pstat-lbl">Total Kontrak</div>
            </div>
            <div class="pstat">
                <div class="pstat-num"><?= $totalPerusahaan ?></div>
                <div class="pstat-lbl">Perusahaan</div>
            </div>
        </div>
    </div>
    <!-- Spacer agar konten berikutnya tidak terlalu mepet dengan tab -->
    <div style="height:24px"></div>
</div>

<!-- ============================================================ -->
<!-- KONTEN UTAMA -->
<!-- ============================================================ -->
<div class="page-body">

    <!-- Notifikasi sukses — muncul setelah update profil/password berhasil -->
    <?php if ($success === 'profil_ok'): ?>
    <div class="alert alert-success anim">
        <i class="fa-solid fa-circle-check"></i> Profil berhasil diperbarui.
    </div>
    <?php elseif ($success === 'password_ok'): ?>
    <div class="alert alert-success anim">
        <i class="fa-solid fa-lock"></i> Password berhasil diubah. Silakan login ulang jika diperlukan.
    </div>
    <?php endif; ?>

    <!-- Notifikasi error — muncul jika validasi gagal -->
    <?php if (!empty($errors)): ?>
    <div class="alert alert-error anim">
        <i class="fa-solid fa-circle-exclamation"></i>
        <div>Terdapat kesalahan:
            <ul>
                <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <?php endif; ?>

    <div class="profile-grid">

        <!-- ══ KARTU 1: INFORMASI AKUN (read-only) ══ -->
        <div class="pcard anim">
            <div class="pcard-head">
                <i class="fa-solid fa-circle-user"></i>
                <span>Informasi Akun</span>
            </div>
            <div class="pcard-body">
                <div class="akun-item">
                    <span class="akun-label"><i class="fa-solid fa-user" style="margin-right:6px;color:var(--blue-mid)"></i>Nama Lengkap</span>
                    <span class="akun-value"><?= htmlspecialchars($user['nama']) ?></span>
                </div>
                <div class="akun-item">
                    <span class="akun-label"><i class="fa-solid fa-at" style="margin-right:6px;color:var(--blue-mid)"></i>Username</span>
                    <span class="akun-value" style="font-family:monospace;font-size:13px"><?= htmlspecialchars($user['username']) ?></span>
                </div>
                <div class="akun-item">
                    <span class="akun-label"><i class="fa-solid fa-shield-halved" style="margin-right:6px;color:var(--blue-mid)"></i>Role Akses</span>
                    <span class="akun-value <?= $role === 'admin' ? 'purple' : '' ?>">
                        <?= $role === 'admin' ? '👑 Administrator' : '👤 User Biasa' ?>
                    </span>
                </div>
                <div class="akun-item">
                    <span class="akun-label"><i class="fa-solid fa-circle-check" style="margin-right:6px;color:var(--blue-mid)"></i>Status Akun</span>
                    <span class="akun-value green"><?= htmlspecialchars($user['status']) ?></span>
                </div>
                <!-- Tanggal bergabung — hanya tampil jika ada data created_at -->
                <?php if (!empty($user['created_at'])): ?>
                <div class="akun-item">
                    <span class="akun-label"><i class="fa-solid fa-calendar" style="margin-right:6px;color:var(--blue-mid)"></i>Bergabung Sejak</span>
                    <span class="akun-value"><?= date('d F Y', strtotime($user['created_at'])) ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ══ KARTU 2: SESI & KEAMANAN (read-only, info teknis) ══ -->
        <div class="pcard anim">
            <div class="pcard-head">
                <i class="fa-solid fa-desktop"></i>
                <span>Sesi &amp; Keamanan</span>
            </div>
            <div class="pcard-body">
                <div class="session-box" style="margin-bottom:14px">
                    <i class="fa-solid fa-circle-check" style="color:#1db954"></i>
                    <div>
                        <div style="font-weight:700;color:#0a0f1e;margin-bottom:2px">Sesi aktif saat ini</div>
                        <div>Login sebagai <strong><?= htmlspecialchars($user['username']) ?></strong> · <?= date('d M Y, H:i') ?></div>
                    </div>
                </div>
                <!-- IP Address pengakses, diambil dari variabel server -->
                <div class="akun-item">
                    <span class="akun-label"><i class="fa-solid fa-globe" style="margin-right:6px;color:var(--blue-mid)"></i>IP Address</span>
                    <span class="akun-value" style="font-size:12px;font-family:monospace">
                        <?= htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? '-') ?>
                    </span>
                </div>
                <div class="akun-item">
                    <span class="akun-label"><i class="fa-solid fa-clock" style="margin-right:6px;color:var(--blue-mid)"></i>Waktu Server</span>
                    <span class="akun-value" style="font-size:12px"><?= date('d M Y, H:i:s') ?></span>
                </div>
                <!-- Session ID — hanya tampilkan sebagian (16 karakter) demi keamanan -->
                <div class="akun-item">
                    <span class="akun-label"><i class="fa-solid fa-key" style="margin-right:6px;color:var(--blue-mid)"></i>Session ID</span>
                    <span class="akun-value" style="font-size:11px;font-family:monospace;color:#94a3b8">
                        <?= substr(session_id(), 0, 16) ?>…
                    </span>
                </div>
            </div>
        </div>

        <!-- ══ KARTU 3: FORM UBAH NAMA TAMPILAN ══ -->
        <div class="pcard anim">
            <div class="pcard-head">
                <i class="fa-solid fa-pen"></i>
                <span>Ubah Nama Tampilan</span>
            </div>
            <div class="pcard-body">
                <form method="POST">
                    <!-- Hidden field ini menentukan blok PHP mana yang akan dijalankan -->
                    <input type="hidden" name="action" value="update_profil">

                    <div class="form-group">
                        <label for="nama">Nama Lengkap</label>
                        <input type="text" id="nama" name="nama" class="form-control"
                               value="<?= htmlspecialchars($user['nama']) ?>"
                               placeholder="Nama lengkap kamu" required>
                        <span class="hint">Nama ini akan tampil di navbar dan halaman sistem.</span>
                    </div>

                    <!-- Username ditampilkan tapi disabled — tidak bisa diubah user -->
                    <div class="form-group" style="margin-bottom:0">
                        <label>Username</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($user['username']) ?>"
                               disabled style="background:#f0f4f9;color:#94a3b8;cursor:not-allowed">
                        <span class="hint">Username tidak dapat diubah.</span>
                    </div>

                    <div style="margin-top:18px">
                        <button type="submit" class="btn-primary">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ══ KARTU 4: FORM GANTI PASSWORD ══ -->
        <div class="pcard anim">
            <div class="pcard-head">
                <i class="fa-solid fa-lock"></i>
                <span>Ganti Password</span>
            </div>
            <div class="pcard-body">
                <form method="POST" id="formPassword">
                    <input type="hidden" name="action" value="ganti_password">

                    <!-- Password lama — wajib untuk verifikasi identitas -->
                    <div class="form-group">
                        <label for="password_lama">Password Lama</label>
                        <div class="pass-wrap">
                            <input type="password" id="password_lama" name="password_lama"
                                   class="form-control" placeholder="Masukkan password saat ini" required
                                   style="padding-right:42px">
                            <button type="button" class="pass-toggle" onclick="togglePass('password_lama',this)">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Password baru — dilengkapi indikator kekuatan password -->
                    <div class="form-group">
                        <label for="password_baru">Password Baru</label>
                        <div class="pass-wrap">
                            <input type="password" id="password_baru" name="password_baru"
                                   class="form-control" placeholder="Minimal 6 karakter" required
                                   style="padding-right:42px" oninput="checkStrength(this.value)">
                            <button type="button" class="pass-toggle" onclick="togglePass('password_baru',this)">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                        <!-- Bar visual kekuatan password, diisi oleh JavaScript -->
                        <div class="strength-bar"><div class="strength-fill" id="strengthFill" style="width:0%"></div></div>
                        <div class="strength-text" id="strengthText" style="color:#94a3b8">Ketik password baru</div>
                    </div>

                    <!-- Konfirmasi password baru — dicek kecocokannya realtime -->
                    <div class="form-group" style="margin-bottom:0">
                        <label for="password_ulang">Konfirmasi Password Baru</label>
                        <div class="pass-wrap">
                            <input type="password" id="password_ulang" name="password_ulang"
                                   class="form-control" placeholder="Ulangi password baru" required
                                   style="padding-right:42px" oninput="checkMatch()">
                            <button type="button" class="pass-toggle" onclick="togglePass('password_ulang',this)">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                        <div class="hint" id="matchHint" style="color:#94a3b8">—</div>
                    </div>

                    <div style="margin-top:18px">
                        <button type="submit" class="btn-primary">
                            <i class="fa-solid fa-lock"></i> Ganti Password
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <!-- ══ KARTU LOGOUT ══ -->
    <div class="logout-card anim">
        <div class="logout-info">
            <h3><i class="fa-solid fa-right-from-bracket" style="color:#e53935;margin-right:8px"></i>Keluar dari Sistem</h3>
            <p>Mengakhiri sesi aktif kamu. Kamu perlu login ulang untuk mengakses sistem.</p>
        </div>
        <a href="api/logout.php" class="btn-danger"
           onclick="return confirm('Yakin ingin keluar dari sistem?')">
            <i class="fa-solid fa-right-from-bracket"></i> Logout Sekarang
        </a>
    </div>

</div>

<!-- ============================================================ -->
<!-- FOOTER -->
<!-- ============================================================ -->
<footer class="page-footer">
    <span>PT PLN (Persero) UID Sumatera Selatan, Jambi &amp; Bengkulu — Bidang Niaga</span>
    <span>Sistem Monitoring Kontrak &copy; <?= date('Y') ?></span>
</footer>

<!-- ============================================================ -->
<!-- MOBILE DRAWER -->
<!-- ============================================================ -->
<div class="mobile-drawer" id="mobileDrawer">
    <div class="drawer-overlay" onclick="closeDrawer()"></div>
    <div class="drawer-panel">
        <button class="drawer-close" onclick="closeDrawer()"><i class="fa-solid fa-xmark"></i></button>
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid rgba(255,255,255,.1)">
            <div style="width:38px;height:38px;border-radius:50%;background:var(--gold);display:flex;align-items:center;justify-content:center;color:var(--blue-dark);font-weight:800"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
            <div>
                <div style="color:#fff;font-weight:700;font-size:13px"><?= htmlspecialchars($user['nama']) ?></div>
                <div style="color:rgba(255,255,255,.45);font-size:11px"><?= ucfirst($role) ?></div>
            </div>
        </div>
        <a href="dashboard.php"  class="drawer-link"><i class="fa-solid fa-gauge-high"    style="width:18px"></i> Dashboard</a>
        <a href="monitoring.php" class="drawer-link"><i class="fa-solid fa-file-contract" style="width:18px"></i> Monitoring Kontrak</a>
        <a href="diagram.php"    class="drawer-link"><i class="fa-solid fa-chart-pie"     style="width:18px"></i> Diagram &amp; Statistik</a>
        <a href="about.php"      class="drawer-link"><i class="fa-solid fa-circle-info"   style="width:18px"></i> About</a>
        <?php if ($role === 'admin'): ?>
        <div style="height:1px;background:rgba(255,255,255,.08);margin:10px 0"></div>
        <a href="perusahaan.php" class="drawer-link"><i class="fa-solid fa-building" style="width:18px"></i> Perusahaan</a>
        <a href="users.php"      class="drawer-link"><i class="fa-solid fa-users"    style="width:18px"></i> Kelola User</a>
        <?php endif; ?>
        <div style="height:1px;background:rgba(255,255,255,.08);margin:10px 0"></div>
        <!-- Halaman ini adalah Profil, jadi link ini active -->
        <a href="profile.php"    class="drawer-link active"><i class="fa-solid fa-user-circle" style="width:18px"></i> Profil Saya</a>
        <a href="api/logout.php" class="drawer-link" style="color:#ef4444"><i class="fa-solid fa-right-from-bracket" style="width:18px"></i> Logout</a>
    </div>
</div>

<!-- ============================================================ -->
<!-- JAVASCRIPT -->
<!-- ============================================================ -->
<script>
// ── Buka & tutup mobile drawer ──
function openDrawer()  { document.getElementById('mobileDrawer').style.display = 'block'; }
function closeDrawer() { document.getElementById('mobileDrawer').style.display = 'none';  }

// ── Toggle tampilkan/sembunyikan password ──
// Mengubah type input dari "password" ke "text" dan sebaliknya,
// sekaligus mengganti ikon mata
function togglePass(fieldId, btn) {
    const input = document.getElementById(fieldId);
    const icon  = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fa-regular fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'fa-regular fa-eye';
    }
}

// ── Indikator kekuatan password ──
// Memberi skor berdasarkan: panjang, huruf besar, angka, dan karakter spesial
// Skor 0-5 menentukan warna & label bar kekuatan
function checkStrength(val) {
    const fill = document.getElementById('strengthFill');
    const text = document.getElementById('strengthText');
    let score = 0;

    if (val.length >= 6)          score++;
    if (val.length >= 10)         score++;
    if (/[A-Z]/.test(val))        score++;
    if (/[0-9]/.test(val))        score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    // Daftar level kekuatan dari paling lemah ke paling kuat
    const levels = [
        { pct:'0%',   color:'#e2e8f0', label:'Ketik password baru', labelColor:'#94a3b8' },
        { pct:'20%',  color:'#e53935', label:'Sangat lemah',         labelColor:'#e53935' },
        { pct:'40%',  color:'#f59e0b', label:'Lemah',                labelColor:'#f59e0b' },
        { pct:'60%',  color:'#f59e0b', label:'Cukup',                labelColor:'#f59e0b' },
        { pct:'80%',  color:'#1db954', label:'Kuat',                 labelColor:'#1db954' },
        { pct:'100%', color:'#059669', label:'Sangat kuat 💪',       labelColor:'#059669' },
    ];

    // Jika input kosong, pakai level 0; selain itu pakai skor (maksimal index 5)
    const lv = val.length === 0 ? levels[0] : levels[Math.min(score, 5)];

    fill.style.width      = lv.pct;
    fill.style.background = lv.color;
    text.textContent      = lv.label;
    text.style.color      = lv.labelColor;

    // Setiap kali password baru berubah, cek ulang kecocokan dengan konfirmasi
    checkMatch();
}

// ── Cek kecocokan password baru & konfirmasi ──
function checkMatch() {
    const baru  = document.getElementById('password_baru').value;
    const ulang = document.getElementById('password_ulang').value;
    const hint  = document.getElementById('matchHint');

    if (!ulang) {
        hint.textContent = '—';
        hint.style.color = '#94a3b8';
        return;
    }

    if (baru === ulang) {
        hint.textContent = '✓ Password cocok';
        hint.style.color = '#1db954';
    } else {
        hint.textContent = '✗ Password tidak cocok';
        hint.style.color = '#e53935';
    }
}

// ── Auto-hide notifikasi alert setelah 4 detik ──
setTimeout(() => {
    document.querySelectorAll('.alert').forEach(el => {
        el.style.transition = 'opacity .5s';
        el.style.opacity = '0';
        setTimeout(() => el.remove(), 500);
    });
}, 4000);
</script>
</body>
</html>