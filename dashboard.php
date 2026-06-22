<?php
/**
 * dashboard.php
 * Halaman utama setelah login.
 * Menampilkan statistik kontrak, grafik, dan tabel kontrak terbaru.
 * Admin mendapat tampilan lebih lengkap dibanding user biasa.
 */

session_start();

// Jika belum login, paksa balik ke halaman login
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Ambil data user dari session
$nama     = $_SESSION['user_nama'] ?? 'Admin';
$role     = $_SESSION['user_role'] ?? 'user';
$username = $_SESSION['username']  ?? '';

// Ambil koneksi database
require_once 'config/db.php';

// ============================================================
// AMBIL DATA STATISTIK UNTUK KARTU ANGKA DI ATAS
// ============================================================

// Total semua kontrak
$totalKontrak = $pdo->query("SELECT COUNT(*) FROM kontrak")->fetchColumn();

// Kontrak yang statusnya masih Aktif
$kontrakAktif = $pdo->query("SELECT COUNT(*) FROM kontrak WHERE status = 'Aktif'")->fetchColumn();

// Kontrak yang sudah selesai/berakhir
$kontrakBerakhir = $pdo->query("SELECT COUNT(*) FROM kontrak WHERE status = 'Berakhir'")->fetchColumn();

// Kontrak aktif yang akan berakhir dalam 30 hari ke depan
$kontrakSegera = $pdo->query("
    SELECT COUNT(*) FROM kontrak
    WHERE status = 'Aktif'
    AND tanggal_selesai BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
")->fetchColumn();

// Total perusahaan/vendor yang terdaftar
$totalPerusahaan = $pdo->query("SELECT COUNT(*) FROM perusahaan")->fetchColumn();

// Total user yang statusnya aktif (bisa login)
$totalUser = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'Aktif'")->fetchColumn();

// Jumlah user yang mendaftar tapi belum diaktifkan admin
$userPending = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'Nonaktif'")->fetchColumn();

// ============================================================
// AMBIL DATA UNTUK GRAFIK BAR (Kontrak per Vendor)
// Diambil 10 vendor teratas berdasarkan jumlah kontrak
// ============================================================
$vendorData = $pdo->query("
    SELECT p.nama, COUNT(k.id) as total
    FROM perusahaan p
    LEFT JOIN kontrak k ON k.perusahaan_id = p.id
    GROUP BY p.id, p.nama
    ORDER BY total DESC
    LIMIT 10
")->fetchAll();

// ============================================================
// AMBIL DATA TABEL KONTRAK TERBARU
// Termasuk nama vendor dan sisa hari sebelum berakhir
// ============================================================
$kontrakTerbaru = $pdo->query("
    SELECT k.*, p.nama as vendor_nama,
           DATEDIFF(k.tanggal_selesai, CURDATE()) as sisa_hari
    FROM kontrak k
    LEFT JOIN perusahaan p ON k.perusahaan_id = p.id
    ORDER BY k.created_at DESC
    LIMIT 10
")->fetchAll();

// Siapkan data vendor untuk grafik dalam format JSON
// agar bisa langsung dipakai oleh JavaScript Chart.js
$vendorLabels = json_encode(array_column($vendorData, 'nama'));
$vendorValues = json_encode(array_column($vendorData, 'total'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/jpeg" href="img/logo-pln.jpg">
<title>Dashboard — Monitoring Kontrak PLN UID S2JB</title>

<!-- Font Google: Plus Jakarta Sans (teks umum) & Sora (judul) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">

<!-- Library ikon Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- Library grafik Chart.js — untuk bar chart dan donut chart -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>

<style>
/* ============================================================ */
/* VARIABEL GLOBAL */
/* ============================================================ */
:root {
    --blue:       #005baa;
    --blue-dark:  #003d7a;
    --blue-mid:   #0077c0;
    --cyan:       #00aadc;
    --gold:       #fff200;
    --gold-light: #fffde6;
    --danger:     #e53935;
    --danger-lt:  #fdecea;
    --success:    #1db954;
    --success-lt: #edfbf3;
    --warning:    #f59e0b;
    --warning-lt: #fffbeb;
    --bg:         #f0f4f9;
    --card:       #ffffff;
    --text:       #0f172a;
    --muted:      #64748b;
    --border:     #dde3ed;
    --r:          12px;
    --sh:         0 2px 16px rgba(0,60,120,.08);
    --sh-lg:      0 8px 40px rgba(0,60,120,.13);
    --nav-h:      62px;
}

/* Reset bawaan browser */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

/* Gaya dasar halaman */
body {
    font-family: 'Plus Jakarta Sans', sans-serif;
    background: var(--bg);
    color: #0a0f1e;
    min-height: 100vh;
}

/* ============================================================ */
/* NAVBAR — Menempel di atas saat di-scroll */
/* ============================================================ */
.navbar {
    position: sticky; top: 0;
    z-index: 100000; /* Sangat tinggi agar selalu di atas semua elemen */
    height: var(--nav-h);
    background: var(--blue);
    display: flex; align-items: center;
    padding: 0 28px; gap: 0;
    box-shadow: 0 2px 16px rgba(0,40,100,.25);
}
.navbar-brand { display:flex; align-items:center; gap:10px; text-decoration:none; flex-shrink:0; margin-right:32px; }
.brand-logo { height:36px; object-fit:contain; }
.brand-logo-fallback { width:36px; height:36px; background:rgba(255,255,255,.2); border-radius:8px; display:flex; align-items:center; justify-content:center; color:var(--gold); font-size:16px; }
.brand-name { display:flex; flex-direction:column; line-height:1.2; }
.brand-name strong { font-family:'Sora',sans-serif; font-size:14px; font-weight:800; color:#fff; letter-spacing:-.2px; }
.brand-name small  { font-size:10px; color:rgba(255,255,255,.65); font-weight:500; }

/* Link navigasi di tengah navbar */
.nav-links { display:flex; align-items:center; gap:2px; flex:1; }
.nav-link { display:flex; align-items:center; gap:7px; padding:8px 14px; border-radius:9px; font-size:13px; font-weight:600; color:rgba(255,255,255,.75); text-decoration:none; transition:.18s; white-space:nowrap; }
.nav-link i { font-size:13px; }
.nav-link:hover  { background:rgba(255,255,255,.15); color:#fff; }
.nav-link.active { background:rgba(255,255,255,.22); color:#fff; }

/* Badge angka notifikasi di dalam link */
.nav-link .nl-badge { background:var(--gold); color:#0a1628; font-size:9.5px; font-weight:700; padding:1px 6px; border-radius:20px; margin-left:2px; }

/* Garis pemisah vertikal di navbar */
.nav-divider { width:1px; height:24px; background:rgba(255,255,255,.2); margin:0 8px; flex-shrink:0; }

/* Bagian kanan navbar */
.navbar-right { display:flex; align-items:center; gap:10px; margin-left:auto; flex-shrink:0; }
.nav-date { font-size:12px; color:rgba(255,255,255,.8); background:rgba(255,255,255,.12); padding:6px 14px; border-radius:8px; font-weight:500; }
.nav-icon-btn { width:36px; height:36px; border-radius:9px; border:1px solid rgba(255,255,255,.25); background:rgba(255,255,255,.12); display:flex; align-items:center; justify-content:center; cursor:pointer; color:rgba(255,255,255,.85); font-size:14px; transition:.18s; text-decoration:none; position:relative; }
.nav-icon-btn:hover { background:rgba(255,255,255,.25); color:#fff; }

/* Titik kuning penanda ada notifikasi */
.notif-dot { position:absolute; top:6px; right:6px; width:7px; height:7px; background:var(--gold); border-radius:50%; border:1.5px solid var(--blue); }

/* Avatar inisial nama user */
.nav-avatar { width:36px; height:36px; border-radius:50%; background:var(--gold); display:flex; align-items:center; justify-content:center; color:var(--blue-dark); font-weight:800; font-size:14px; cursor:pointer; text-decoration:none; flex-shrink:0; }

/* Tombol hamburger — hanya muncul di HP */
.hamburger { display:none; background:none; border:none; font-size:20px; cursor:pointer; color:#fff; padding:4px 8px; margin-right:8px; }

/* ============================================================ */
/* HERO BANNER — Banner besar dengan foto gardu listrik
   Hanya ditampilkan untuk role 'user', bukan admin          */
/* ============================================================ */
.hero { position:relative; min-height:340px; display:flex; align-items:center; justify-content:center; overflow:hidden; }
.hero-bg-img { position:absolute; inset:0; background-image:url('img/gardu-listrik.jpg'); background-size:cover; background-position:center; z-index:0; }

/* Lapisan gelap di atas foto agar teks terbaca */
.hero-overlay { position:absolute; inset:0; background:linear-gradient(160deg, rgba(0,30,80,.75) 0%, rgba(0,70,140,.65) 50%, rgba(0,140,200,.45) 100%); z-index:1; }

/* Teks di tengah hero */
.hero-center { position:relative; z-index:2; text-align:center; padding:52px 32px; animation:fadeUp .6s ease both; }
.hero-eyebrow { display:inline-flex; align-items:center; gap:7px; background:rgba(0,0,0,0.3); border:1px solid var(--gold); color:var(--gold); font-size:11px; font-weight:700; letter-spacing:1.2px; text-transform:uppercase; padding:4px 14px; border-radius:20px; margin-bottom:18px; }
.hero-title { font-family:'Sora',sans-serif; font-size:38px; font-weight:800; color:#fff; line-height:1.15; letter-spacing:-.5px; margin-bottom:14px; }
.hero-title span { color:var(--gold); }
.hero-desc { font-size:14.5px; color:rgba(255,255,255,.78); line-height:1.7; max-width:540px; margin:0 auto; }

/* ============================================================ */
/* PAGE BODY — Konten utama */
/* ============================================================ */
.page-body { padding:24px 20px 40px; max-width:1600px; margin:0 auto; }

/* ============================================================ */
/* STATS GRID — 4 kartu angka statistik di atas */
/* ============================================================ */
.stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:24px; }
.stat-card { background:var(--card); border-radius:var(--r); padding:24px 20px; box-shadow:var(--sh); border:1px solid var(--border); display:flex; flex-direction:column; align-items:center; text-align:center; transition:.22s; animation:fadeUp .4s ease both; }
.stat-card:hover { transform:translateY(-3px); box-shadow:var(--sh-lg); }

/* Delay animasi berbeda tiap kartu agar muncul bergiliran */
.stat-card:nth-child(1) { animation-delay:.05s }
.stat-card:nth-child(2) { animation-delay:.10s }
.stat-card:nth-child(3) { animation-delay:.15s }
.stat-card:nth-child(4) { animation-delay:.20s }

.stat-val { font-size:38px; font-weight:800; line-height:1; font-family:'Sora',sans-serif; margin-bottom:8px; }
.stat-val.blue  { color:var(--blue-mid); }
.stat-val.green { color:var(--success);  }
.stat-val.red   { color:var(--danger);   }
.stat-val.gold  { color:var(--gold);     }
.stat-lbl { font-size:13px; color:#1e293b; font-weight:600; }
.stat-sub { font-size:11px; margin-top:5px; color:#475569; }

/* ============================================================ */
/* CARD — Komponen kartu umum */
/* ============================================================ */
.card { background:var(--card); border-radius:var(--r); box-shadow:var(--sh); border:1px solid var(--border); overflow:hidden; animation:fadeUp .5s ease both; }
.card-header { padding:16px 20px 13px; display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid var(--border); }
.card-title  { font-size:13.5px; font-weight:700; color:#0a0f1e; display:flex; align-items:center; gap:8px; }
.card-title i { color:var(--blue-mid); }
.card-body   { padding:20px; }

/* ============================================================ */
/* CHARTS ROW — Dua grafik berdampingan */
/* ============================================================ */
.charts-row { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:24px; align-items:stretch; }
.charts-row .card { display:flex; flex-direction:column; }
.charts-row .card .card-body { flex:1; display:flex; flex-direction:column; }

/* Pembungkus canvas grafik, tinggi minimum 240px */
.chart-wrap { position:relative; flex:1; min-height:240px; }

/* Legenda manual untuk donut chart */
.pie-legend { margin-top:16px; display:flex; flex-direction:column; gap:8px; }
.pie-leg-item { display:flex; align-items:center; justify-content:space-between; font-size:12.5px; }
.pie-leg-dot  { width:10px; height:10px; border-radius:50%; margin-right:8px; flex-shrink:0; }
.pie-leg-lbl  { display:flex; align-items:center; flex:1; color:#334155; }
.pie-leg-val  { font-weight:700; color:#0a0f1e; }

/* ============================================================ */
/* ADMIN ROW — Ringkasan sistem & aksi cepat (hanya admin) */
/* ============================================================ */
.admin-row { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:24px; }

/* Progress bar untuk ringkasan sistem */
.progress-wrap  { margin-bottom:12px; }
.progress-label { display:flex; justify-content:space-between; font-size:12.5px; margin-bottom:5px; color:#0a0f1e; }
.progress-bar   { height:7px; background:var(--bg); border-radius:20px; overflow:hidden; }
.progress-fill  { height:100%; border-radius:20px; transition:width 1s ease; }

/* Grid tombol aksi cepat 2x2 */
.quick-grid { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
.quick-btn { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:8px; padding:18px 12px; border-radius:12px; border:2px dashed var(--border); background:var(--card); cursor:pointer; transition:.2s; text-decoration:none; color:#334155; font-size:12px; font-weight:600; text-align:center; height:100%; }
.quick-btn i { font-size:22px; }
.quick-btn:hover { border-color:var(--blue); color:var(--blue); background:#e8f2fc; }

/* ============================================================ */
/* DROPDOWN EXPORT LAPORAN — Di dalam aksi cepat admin */
/* ============================================================ */
.quick-dropdown-wrapper { position:relative; width:100%; }
.quick-dropdown-menu {
    display:none;
    position:absolute; top:102%; left:0;
    width:100%;
    background:var(--card); border:1px solid var(--border);
    border-radius:12px; box-shadow:var(--sh-lg);
    z-index:99999; /* Di atas semua elemen kecuali navbar */
    overflow:hidden; animation:fadeUp 0.15s ease both;
}
.quick-dropdown-menu a { display:flex; align-items:center; gap:12px; padding:12px 16px; color:#334155; text-decoration:none; font-size:12.5px; font-weight:600; transition:background 0.15s; border-bottom:1px solid #f1f5f9; }
.quick-dropdown-menu a:last-child { border-bottom:none; }
.quick-dropdown-menu a:hover { background:#f0f6fd; color:var(--blue-mid); }
.quick-dropdown-wrapper.show .quick-dropdown-menu { display:block; }

/* ============================================================ */
/* TOMBOL */
/* ============================================================ */
.btn-primary { padding:7px 16px; background:var(--blue); color:#fff; border:none; border-radius:9px; font-size:12px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:6px; transition:.18s; text-decoration:none; white-space:nowrap; }
.btn-primary:hover { background:var(--blue-dark); }

/* ============================================================ */
/* TABEL KONTRAK TERBARU */
/* ============================================================ */
.table-card { margin-bottom:24px; }
.data-table { width:100%; border-collapse:collapse; font-size:12.5px; }
.data-table th { padding:11px 14px; text-align:left; font-size:11px; font-weight:700; color:#fff; text-transform:uppercase; letter-spacing:.5px; background:var(--blue-mid); white-space:nowrap; }
.data-table td { padding:11px 14px; border-bottom:1px solid var(--border); color:#0a0f1e; vertical-align:middle; }
.data-table tr:last-child td { border-bottom:none; }
.data-table tr:hover td { background:#f0f6fd; }

/* Badge status kontrak */
.badge    { display:inline-flex; align-items:center; gap:4px; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:700; }
.bg-green  { background:var(--success-lt); color:#14803c; }
.bg-red    { background:var(--danger-lt);  color:#b91c1c; }
.bg-yellow { background:var(--warning-lt); color:#b45309; }

/* Link dokumen (KR, BA, Amandemen) di dalam tabel */
.doc-link { color:var(--blue-mid); font-size:11.5px; display:block; line-height:1.8; text-decoration:none; font-weight:500; }
.doc-link:hover { text-decoration:underline; color:var(--blue-dark); }

/* Tombol aksi (lihat/edit/hapus) di kolom terakhir */
.tbl-action { display:flex; align-items:center; gap:6px; }
.act-btn { width:28px; height:28px; border-radius:7px; display:inline-flex; align-items:center; justify-content:center; font-size:12px; border:none; cursor:pointer; transition:.18s; text-decoration:none; }
.act-view { background:#e8f2fc;       color:var(--blue-mid); }
.act-edit { background:#fffbeb;       color:#d97706; }
.act-del  { background:var(--danger-lt); color:var(--danger);  }
.act-btn:hover { opacity:.75; }

.nilai-kontrak { font-weight:700; font-size:12px; color:var(--blue-dark); white-space:nowrap; }

/* Baris kosong jika belum ada data */
.tbl-empty { text-align:center; color:var(--muted); padding:40px 28px !important; }
.tbl-empty i { font-size:28px; display:block; margin-bottom:8px; opacity:.5; }

/* ============================================================ */
/* DROPDOWN UNDUH DATA — Di header tabel, untuk role user */
/* ============================================================ */
.btn-group { position:relative; display:inline-block; }
.dropdown-menu { display:none; position:absolute; right:0; top:100%; background-color:var(--card); min-width:190px; box-shadow:var(--sh-lg); border:1px solid var(--border); border-radius:8px; z-index:100; overflow:hidden; animation:fadeUp 0.2s ease both; }
.dropdown-menu a { color:#334155; padding:10px 14px; text-decoration:none; display:flex; align-items:center; gap:10px; font-size:12px; font-weight:600; transition:background 0.15s; }
.dropdown-menu a:hover { background-color:#f0f6fd; color:var(--blue-mid); }

/* Dropdown muncul saat tombol di-hover */
.btn-group:hover .dropdown-menu { display:block; }
.card-header-actions { display:flex; align-items:center; gap:8px; }

/* ============================================================ */
/* FOOTER */
/* ============================================================ */
.page-footer { background:var(--card); border-top:1px solid var(--border); padding:16px 28px; display:flex; align-items:center; justify-content:space-between; font-size:11.5px; color:#334155; }

/* ============================================================ */
/* MOBILE DRAWER — Menu geser untuk HP */
/* ============================================================ */
.mobile-drawer  { display:none; position:fixed; inset:0; z-index:300; }
.drawer-overlay { position:absolute; inset:0; background:rgba(0,0,0,.5); }
.drawer-panel   { position:absolute; left:0; top:0; bottom:0; width:260px; background:#0a1628; padding:24px 16px; display:flex; flex-direction:column; gap:4px; overflow-y:auto; }
.drawer-link    { display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:9px; color:rgba(255,255,255,.65); text-decoration:none; font-size:13.5px; font-weight:500; transition:.18s; }
.drawer-link:hover, .drawer-link.active { background:rgba(0,170,220,.18); color:#fff; }
.drawer-close   { position:absolute; top:16px; right:16px; background:none; border:none; color:rgba(255,255,255,.5); font-size:20px; cursor:pointer; }

/* Animasi muncul dari bawah */
@keyframes fadeUp {
    from { opacity:0; transform:translateY(16px); }
    to   { opacity:1; transform:translateY(0); }
}

/* ============================================================ */
/* RESPONSIVE — Penyesuaian untuk layar kecil */
/* ============================================================ */
@media (max-width:1100px) {
    .stats-grid { grid-template-columns:repeat(2,1fr); } /* 2 kolom di tablet */
    .charts-row, .admin-row { grid-template-columns:1fr; } /* 1 kolom di tablet */
}
@media (max-width:900px) {
    .nav-links  { display:none; }   /* Sembunyikan navbar, pakai drawer */
    .hamburger  { display:block; }
    .hero-title { font-size:26px; }
}
@media (max-width:600px) {
    .stats-grid { grid-template-columns:1fr 1fr; }
    .page-body  { padding:16px; }
    .data-table { font-size:11px; }
    .data-table th, .data-table td { padding:8px 10px; }
}
</style>
</head>
<body>

<!-- ============================================================ -->
<!-- NAVBAR -->
<!-- ============================================================ -->
<nav class="navbar">

    <!-- Tombol hamburger, hanya tampil di HP -->
    <button class="hamburger" onclick="openDrawer()">
        <i class="fa-solid fa-bars"></i>
    </button>

    <!-- Logo & nama sistem -->
    <a href="dashboard.php" class="navbar-brand">
        <img src="img/logo-pln.jpg" alt="PLN" class="brand-logo"
             onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
        <span class="brand-logo-fallback" style="display:none">
            <i class="fa-solid fa-bolt"></i>
        </span>
        <div class="brand-name">
            <strong>PLN UID S2JB</strong>
            <small>Monitoring Kontrak Bidang Niaga</small>
        </div>
    </a>

    <!-- Link navigasi utama -->
    <div class="nav-links">
        <a href="dashboard.php"  class="nav-link active"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
        <a href="monitoring.php" class="nav-link"><i class="fa-solid fa-file-contract"></i> Monitoring Kontrak</a>
        <a href="diagram.php"    class="nav-link"><i class="fa-solid fa-chart-pie"></i> Diagram &amp; Statistik</a>
        <a href="about.php"      class="nav-link"><i class="fa-solid fa-circle-info"></i> About</a>

        <!-- Menu tambahan khusus admin -->
        <?php if ($role === 'admin'): ?>
        <div class="nav-divider"></div>
        <a href="perusahaan.php" class="nav-link"><i class="fa-solid fa-building"></i> Perusahaan</a>
        <a href="users.php" class="nav-link">
            <i class="fa-solid fa-users"></i> Kelola User
            <!-- Badge merah jika ada user yang menunggu persetujuan -->
            <?php if ($userPending > 0): ?>
            <span class="nl-badge"><?= $userPending ?></span>
            <?php endif; ?>
        </a>
        <?php endif; ?>
    </div>

    <!-- Bagian kanan navbar -->
    <div class="navbar-right">
        <div class="nav-date">
            <i class="fa-regular fa-calendar" style="margin-right:5px"></i>
            <?= date('d M Y') ?>
        </div>

        <!-- Ikon lonceng notifikasi, hanya untuk admin yang ada user pending -->
        <?php if ($role === 'admin' && $userPending > 0): ?>
        <a href="users.php" class="nav-icon-btn" title="<?= $userPending ?> user menunggu">
            <i class="fa-solid fa-bell"></i>
            <span class="notif-dot"></span>
        </a>
        <?php endif; ?>

        <a href="profile.php"    class="nav-avatar" title="Profil"><?= strtoupper(substr($nama, 0, 1)) ?></a>
        <a href="api/logout.php" class="nav-icon-btn" title="Logout"><i class="fa-solid fa-right-from-bracket"></i></a>
    </div>
</nav>


<!-- ============================================================ -->
<!-- HERO BANNER — Hanya tampil untuk role 'user', bukan admin -->
<!-- ============================================================ -->
<?php if ($role === 'user'): ?>
<section class="hero">
    <div class="hero-bg-img"></div>      <!-- Foto latar belakang -->
    <div class="hero-overlay"></div>     <!-- Lapisan gelap agar teks terbaca -->
    <div class="hero-center">
        <div class="hero-eyebrow">
            <i class="fa-solid fa-bolt"></i>
            PT PLN (Persero) UID Sumatera Selatan, Jambi &amp; Bengkulu
        </div>
        <h1 class="hero-title">
            Sistem Monitoring<br>
            <span>Kontrak Pengadaan Barang</span><br>
            Bidang Niaga
        </h1>
        <p class="hero-desc">
            Platform terpadu untuk pemantauan, pengelolaan, dan pelaporan kontrak
            pengadaan barang PLN UID S2JB secara real-time.
        </p>
    </div>
</section>
<?php endif; ?>


<!-- ============================================================ -->
<!-- KONTEN UTAMA -->
<!-- ============================================================ -->
<div class="page-body">

    <!-- ── 4 Kartu Statistik ── -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-val blue"><?= $totalKontrak ?></div>
            <div class="stat-lbl">Total Kontrak</div>
            <div class="stat-sub">Seluruh data kontrak</div>
        </div>
        <div class="stat-card">
            <div class="stat-val green"><?= $kontrakAktif ?></div>
            <div class="stat-lbl">Kontrak Aktif</div>
            <div class="stat-sub">Sedang berjalan</div>
        </div>
        <div class="stat-card">
            <div class="stat-val red"><?= $kontrakBerakhir ?></div>
            <div class="stat-lbl">Kontrak Berakhir</div>
            <div class="stat-sub">Telah selesai</div>
        </div>
        <div class="stat-card">
            <div class="stat-val gold"><?= $kontrakSegera ?></div>
            <div class="stat-lbl">Segera Berakhir</div>
            <div class="stat-sub">Dalam 30 hari</div>
        </div>
    </div>

    <!-- ── Dua Grafik Berdampingan ── -->
    <div class="charts-row">

        <!-- Grafik Bar: Kontrak per Vendor -->
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-chart-bar"></i> Kontrak per Vendor / Perusahaan</div>
            </div>
            <div class="card-body">
                <div class="chart-wrap">
                    <canvas id="barChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Grafik Donut: Distribusi Status Kontrak -->
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-chart-pie"></i> Status Kontrak</div>
            </div>
            <div class="card-body">
                <div class="chart-wrap">
                    <canvas id="pieChart"></canvas>
                </div>
                <!-- Legenda manual di bawah donut chart -->
                <div class="pie-legend">
                    <div class="pie-leg-item">
                        <div class="pie-leg-lbl"><div class="pie-leg-dot" style="background:#1db954"></div>Aktif</div>
                        <div class="pie-leg-val"><?= $kontrakAktif ?></div>
                    </div>
                    <div class="pie-leg-item">
                        <div class="pie-leg-lbl"><div class="pie-leg-dot" style="background:#e53935"></div>Berakhir</div>
                        <div class="pie-leg-val"><?= $kontrakBerakhir ?></div>
                    </div>
                    <div class="pie-leg-item">
                        <div class="pie-leg-lbl"><div class="pie-leg-dot" style="background:#f59e0b"></div>Segera Berakhir</div>
                        <div class="pie-leg-val"><?= $kontrakSegera ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Ringkasan Sistem & Aksi Cepat — Khusus Admin ── -->
    <?php if ($role === 'admin'): ?>
    <div class="admin-row">

        <!-- Kartu Ringkasan Sistem dengan progress bar -->
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-building"></i> Ringkasan Sistem</div>
            </div>
            <div class="card-body">
                <!-- Progress bar: lebar dihitung dari jumlah data, max 100% -->
                <div class="progress-wrap">
                    <div class="progress-label"><span>Total Perusahaan</span><strong><?= $totalPerusahaan ?></strong></div>
                    <div class="progress-bar"><div class="progress-fill" style="width:<?= min(100, $totalPerusahaan*10) ?>%;background:var(--blue-mid)"></div></div>
                </div>
                <div class="progress-wrap">
                    <div class="progress-label"><span>User Aktif</span><strong><?= $totalUser ?></strong></div>
                    <div class="progress-bar"><div class="progress-fill" style="width:<?= min(100, $totalUser*20) ?>%;background:var(--success)"></div></div>
                </div>
                <div class="progress-wrap">
                    <div class="progress-label"><span>Kontrak Aktif</span><strong><?= $kontrakAktif ?> / <?= $totalKontrak ?></strong></div>
                    <div class="progress-bar"><div class="progress-fill" style="width:<?= $totalKontrak > 0 ? round($kontrakAktif/$totalKontrak*100) : 0 ?>%;background:var(--cyan)"></div></div>
                </div>

                <!-- Notifikasi kuning jika ada user yang menunggu persetujuan -->
                <?php if ($userPending > 0): ?>
                <div style="margin-top:14px;padding:12px 14px;background:var(--warning-lt);border-radius:10px;display:flex;align-items:center;gap:10px">
                    <i class="fa-solid fa-user-clock" style="color:var(--warning);font-size:18px"></i>
                    <div>
                        <div style="font-size:13px;font-weight:700;color:#92400e"><?= $userPending ?> user menunggu persetujuan</div>
                        <div style="font-size:11.5px;color:#b45309">Segera tinjau di Manajemen User</div>
                    </div>
                    <a href="users.php" class="btn-primary" style="margin-left:auto">Tinjau</a>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Kartu Aksi Cepat: 4 tombol dalam grid 2x2 -->
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-bolt"></i> Aksi Cepat</div>
            </div>
            <div class="card-body">
                <div class="quick-grid">
                    <a href="kontrak_tambah.php" class="quick-btn">
                        <i class="fa-solid fa-file-circle-plus" style="color:var(--blue-mid)"></i>Tambah Kontrak
                    </a>
                    <a href="perusahaan_tambah.php" class="quick-btn">
                        <i class="fa-solid fa-building-circle-arrow-right" style="color:var(--cyan)"></i>Tambah Perusahaan
                    </a>
                    <a href="users.php" class="quick-btn">
                        <i class="fa-solid fa-user-check" style="color:var(--success)"></i>Kelola User
                    </a>

                    <!-- Tombol Export dengan dropdown pilihan format -->
                    <div class="quick-dropdown-wrapper" id="adminExportWrapper">
                        <!-- Klik tombol ini untuk buka/tutup dropdown -->
                        <div class="quick-btn" onclick="toggleAdminDropdown(event)">
                            <i class="fa-solid fa-file-export" style="color:var(--gold)"></i>Export Laporan
                        </div>
                        <!-- Isi dropdown: pilihan format file -->
                        <div class="quick-dropdown-menu">
                            <a href="laporan.php?export=excel"><i class="fa-solid fa-file-excel" style="color:#16a34a"></i> Semua Kontrak (.xlsx)</a>
                            <a href="laporan.php?export=pdf"><i class="fa-solid fa-file-pdf"   style="color:#dc2626"></i> Semua Kontrak (.pdf)</a>
                            <a href="laporan.php?export=word"><i class="fa-solid fa-file-word"  style="color:var(--cyan)"></i> Semua Kontrak (.docx)</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ── Tabel Kontrak Terbaru ── -->
    <div class="card table-card">
        <div class="card-header">
            <div class="card-title">
                <i class="fa-solid fa-clock-rotate-left"></i> Kontrak Terbaru
            </div>
            <div class="card-header-actions">
                <!-- Tombol unduh data — hanya untuk role user -->
                <?php if ($role === 'user'): ?>
                <div class="btn-group">
                    <button class="btn-primary" style="background:#16a34a;">
                        <i class="fa-solid fa-download"></i> Unduh Data
                        <i class="fa-solid fa-chevron-down" style="font-size:10px;margin-left:2px;"></i>
                    </button>
                    <!-- Dropdown format unduhan, muncul saat tombol di-hover -->
                    <div class="dropdown-menu">
                        <a href="laporan.php?export=excel"><i class="fa-solid fa-file-excel" style="color:#16a34a"></i> Semua Kontrak (.xlsx)</a>
                        <a href="laporan.php?export=pdf"><i class="fa-solid fa-file-pdf"   style="color:#dc2626"></i> Semua Kontrak (.pdf)</a>
                        <a href="laporan.php?export=word"><i class="fa-solid fa-file-word"  style="color:var(--cyan)"></i> Semua Kontrak (.docx)</a>
                    </div>
                </div>
                <?php endif; ?>
                <a href="monitoring.php" class="btn-primary">
                    <i class="fa-solid fa-arrow-right"></i> Lihat Semua
                </a>
            </div>
        </div>

        <div style="overflow-x:auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama Vendor</th>
                        <th>UP 3</th>
                        <th>No Kontrak</th>
                        <th>Tanggal Kontrak</th>
                        <th>Tanggal Berakhir</th>
                        <th>Nilai Kontrak</th>
                        <th>Status</th>
                        <th>Jenis Barang</th>
                        <th>Dokumen Kontrak</th>
                        <!-- Kolom Aksi hanya untuk admin -->
                        <?php if ($role === 'admin'): ?>
                        <th>Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($kontrakTerbaru)): ?>
                    <!-- Baris kosong jika belum ada data sama sekali -->
                    <tr>
                        <td colspan="<?= $role === 'admin' ? 10 : 9 ?>" class="tbl-empty">
                            <i class="fa-solid fa-folder-open"></i>
                            Belum ada data kontrak
                        </td>
                    </tr>
                <?php else: foreach ($kontrakTerbaru as $k):
                    // Tentukan warna badge berdasarkan status kontrak
                    $st  = $k['status'] ?? '';
                    $cls = $st === 'Aktif' ? 'bg-green' : ($st === 'Berakhir' ? 'bg-red' : 'bg-yellow');
                    $sisa = (int)($k['sisa_hari'] ?? 0);

                    // Kumpulkan dokumen yang tersedia untuk ditampilkan sebagai link
                    $docs = [];
                    if (!empty($k['file_kr']))         $docs[] = ['KR.Pdf',        $k['file_kr']];
                    if (!empty($k['file_ba_efektif'])) $docs[] = ['BAEfektif.Pdf', $k['file_ba_efektif']];
                    if (!empty($k['file_amandemen']))  $docs[] = ['Amandemen.Pdf', $k['file_amandemen']];
                    if (!empty($k['file_ba']))         $docs[] = ['BA.Pdf',        $k['file_ba']];
                ?>
                    <tr>
                        <td style="font-weight:600"><?= htmlspecialchars($k['vendor_nama'] ?? $k['nama'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($k['up3'] ?? '-') ?></td>
                        <td style="font-weight:600;font-size:12px"><?= htmlspecialchars($k['nomor_kontrak'] ?? '-') ?></td>

                        <!-- Format tanggal dari Y-m-d menjadi d/m/Y -->
                        <td><?= !empty($k['tanggal_mulai'])   ? date('d/m/Y', strtotime($k['tanggal_mulai']))   : '-' ?></td>
                        <td>
                            <?= !empty($k['tanggal_selesai']) ? date('d/m/Y', strtotime($k['tanggal_selesai'])) : '-' ?>
                            <!-- Peringatan sisa hari jika kontrak aktif dan hampir berakhir -->
                            <?php if ($st === 'Aktif' && $sisa <= 60 && $sisa >= 0): ?>
                            <div style="font-size:10.5px;color:#d97706;margin-top:2px">
                                <i class="fa-regular fa-clock"></i> Berakhir dalam <?= $sisa ?> hari
                            </div>
                            <?php endif; ?>
                        </td>

                        <!-- Format nilai kontrak dengan pemisah ribuan -->
                        <td class="nilai-kontrak">
                            Rp <?= !empty($k['nilai_kontrak']) ? number_format($k['nilai_kontrak'], 0, ',', '.') : '0' ?>
                        </td>

                        <td><span class="badge <?= $cls ?>"><?= htmlspecialchars($st) ?></span></td>
                        <td><?= htmlspecialchars($k['jenis_barang'] ?? '-') ?></td>

                        <!-- Tampilkan link dokumen jika ada, atau tanda — jika tidak ada -->
                        <td>
                            <?php if (!empty($docs)): ?>
                                <?php foreach ($docs as $d): ?>
                                <a href="uploads/<?= htmlspecialchars($d[1]) ?>" target="_blank" class="doc-link">
                                    <?= htmlspecialchars($d[0]) ?>
                                </a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span style="color:var(--muted);font-size:11.5px">—</span>
                            <?php endif; ?>
                        </td>

                        <!-- Tombol aksi lihat/edit/hapus — hanya untuk admin -->
                        <?php if ($role === 'admin'): ?>
                        <td>
                            <div class="tbl-action">
                                <a href="kontrak_detail.php?id=<?= $k['id'] ?>" class="act-btn act-view" title="Lihat Detail">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                                <a href="kontrak_edit.php?id=<?= $k['id'] ?>" class="act-btn act-edit" title="Edit">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                                <!-- Konfirmasi sebelum hapus agar tidak tidak sengaja -->
                                <a href="kontrak_hapus.php?id=<?= $k['id'] ?>"
                                   class="act-btn act-del" title="Hapus"
                                   onclick="return confirm('Yakin hapus kontrak ini?')">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            </div>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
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

        <!-- Info user di atas drawer -->
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid rgba(255,255,255,.1)">
            <div style="width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,#005baa,#00aadc);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800">
                <?= strtoupper(substr($nama, 0, 1)) ?>
            </div>
            <div>
                <div style="color:#fff;font-weight:700;font-size:13px"><?= htmlspecialchars($nama) ?></div>
                <div style="color:rgba(255,255,255,.45);font-size:11px;text-transform:capitalize"><?= htmlspecialchars($role) ?></div>
            </div>
        </div>

        <!-- Link navigasi di dalam drawer -->
        <a href="dashboard.php"  class="drawer-link active"><i class="fa-solid fa-gauge-high" style="width:18px"></i> Dashboard</a>
        <a href="monitoring.php" class="drawer-link"><i class="fa-solid fa-file-contract" style="width:18px"></i> Monitoring Kontrak</a>
        <a href="diagram.php"    class="drawer-link"><i class="fa-solid fa-chart-pie" style="width:18px"></i> Diagram &amp; Statistik</a>
        <a href="about.php"      class="drawer-link"><i class="fa-solid fa-circle-info" style="width:18px"></i> About</a>

        <?php if ($role === 'admin'): ?>
        <div style="height:1px;background:rgba(255,255,255,.08);margin:10px 0"></div>
        <a href="perusahaan.php" class="drawer-link"><i class="fa-solid fa-building" style="width:18px"></i> Perusahaan</a>
        <a href="users.php"      class="drawer-link"><i class="fa-solid fa-users" style="width:18px"></i> Kelola User</a>
        <?php endif; ?>

        <div style="height:1px;background:rgba(255,255,255,.08);margin:10px 0"></div>
        <a href="profile.php"    class="drawer-link"><i class="fa-solid fa-user-circle" style="width:18px"></i> Profil Saya</a>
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

// ── Dropdown Export Laporan (Aksi Cepat Admin) ──
function toggleAdminDropdown(event) {
    event.stopPropagation(); // Cegah klik ini menyebar ke window dan langsung menutup dropdown

    const wrapper    = document.getElementById('adminExportWrapper');
    const parentCard = wrapper.closest('.card');

    wrapper.classList.toggle('show'); // Tambah/hapus class 'show' untuk tampilkan dropdown

    if (wrapper.classList.contains('show')) {
        // Saat dropdown dibuka, ubah overflow kartu agar dropdown tidak terpotong
        parentCard.style.overflow = 'visible';
        parentCard.style.zIndex   = '999'; // Naikan layer agar di atas tabel
    } else {
        // Kembalikan ke normal saat dropdown ditutup
        parentCard.style.overflow = '';
        parentCard.style.zIndex   = '';
    }
}

// Tutup dropdown jika user klik di luar area dropdown
window.addEventListener('click', function(e) {
    const wrapper = document.getElementById('adminExportWrapper');
    if (wrapper && !wrapper.contains(e.target)) {
        wrapper.classList.remove('show');
        const parentCard = wrapper.closest('.card');
        if (parentCard) {
            parentCard.style.overflow = '';
            parentCard.style.zIndex   = '';
        }
    }
});

// ── Bar Chart: Kontrak per Vendor ──
// Data diambil dari PHP yang sudah di-encode ke JSON
const vendorLabels = <?= $vendorLabels ?: '[]' ?>;
const vendorValues = <?= $vendorValues ?: '[]' ?>;

// Warna berbeda untuk tiap batang grafik
const barColors = vendorValues.map((_, i) => {
    const palette = [
        'rgba(0,91,170,0.80)',
        'rgba(0,170,220,0.80)',
        'rgba(29,185,84,0.80)',
        'rgba(245,166,35,0.80)',
        'rgba(229,57,53,0.80)',
        'rgba(103,58,183,0.80)',
        'rgba(0,121,107,0.80)',
        'rgba(255,112,67,0.80)',
        'rgba(30,136,229,0.80)',
        'rgba(216,27,96,0.80)',
    ];
    return palette[i % palette.length]; // Modulo agar tidak melebihi panjang array
});

new Chart(document.getElementById('barChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: vendorLabels.length ? vendorLabels : ['Belum ada data'],
        datasets: [{
            label: 'Jumlah Kontrak',
            data:  vendorValues.length ? vendorValues : [0],
            backgroundColor: barColors,
            borderColor:     barColors.map(c => c.replace('0.80', '1')),
            borderWidth:  1.5,
            borderRadius: 8,
            borderSkipped: false,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: ctx => ` ${ctx.raw} kontrak` } }
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: {
                    font: { size: 10, family: 'Plus Jakarta Sans' },
                    maxRotation: 30,
                    // Potong label panjang agar tidak overflow
                    callback: function(val) {
                        const lbl = this.getLabelForValue(val);
                        return lbl.length > 14 ? lbl.substring(0, 13) + '…' : lbl;
                    }
                }
            },
            y: {
                beginAtZero: true,
                ticks: { precision: 0, font: { size: 11 } },
                grid:  { color: '#f1f5f9' }
            }
        }
    }
});

// ── Donut Chart: Distribusi Status Kontrak ──
// Data langsung diambil dari variabel PHP
new Chart(document.getElementById('pieChart').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: ['Aktif', 'Berakhir', 'Segera Berakhir'],
        datasets: [{
            data: [<?= $kontrakAktif ?>, <?= $kontrakBerakhir ?>, <?= $kontrakSegera ?>],
            backgroundColor: ['#1db954', '#e53935', '#f59e0b'],
            borderWidth:  0,
            hoverOffset:  8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '68%', // Persentase lubang di tengah donut
        plugins: {
            legend: { display: false }, // Legenda dibuat manual di bawah chart
            tooltip: { callbacks: { label: ctx => ` ${ctx.label}: ${ctx.raw} kontrak` } }
        }
    }
});

// ── Animasi Progress Bar ──
// Mulai dari 0% lalu bergerak ke lebar sebenarnya setelah 300ms
document.querySelectorAll('.progress-fill').forEach(el => {
    const targetWidth = el.style.width;
    el.style.width = '0';
    setTimeout(() => el.style.width = targetWidth, 300);
});
</script>
</body>
</html>