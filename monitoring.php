<?php
/**
 * monitoring.php
 * Halaman daftar semua kontrak dengan fitur pencarian, filter, pagination, dan export.
 * Admin mendapat tombol tambah, edit, dan hapus. User hanya bisa melihat.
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
$username = $_SESSION['username'] ?? '';

// Ambil koneksi database
require_once 'config/db.php';

// ============================================================
// AMBIL PARAMETER FILTER & PENCARIAN DARI URL
// Contoh URL: monitoring.php?q=trafo&status=Aktif&up3=Palembang&page=2
// ============================================================
$search    = trim($_GET['q']     ?? '');
$filterSt  = $_GET['status']    ?? '';
$filterUp3 = $_GET['up3']       ?? '';
$filterJns = $_GET['jenis']     ?? '';
$page      = max(1, (int)($_GET['page'] ?? 1)); // Minimal halaman 1
$perPage   = 10;  // Jumlah baris per halaman
$offset    = ($page - 1) * $perPage;

// ============================================================
// BUILD QUERY WHERE SECARA DINAMIS
// Kondisi WHERE dibangun berdasarkan filter yang aktif
// ============================================================
$where  = ['1=1']; // 1=1 agar query valid meski tidak ada filter
$params = [];

if ($search !== '') {
    // Cari di beberapa kolom sekaligus
    $where[]  = "(p.nama LIKE :q1 OR k.nomor_kontrak LIKE :q2 OR k.up3 LIKE :q3 OR k.jenis_barang LIKE :q4)";
    $keyword  = "%$search%";
    $params[':q1'] = $keyword;
    $params[':q2'] = $keyword;
    $params[':q3'] = $keyword;
    $params[':q4'] = $keyword;
}
if ($filterSt !== '') {
    $where[]       = "k.status = :st";
    $params[':st'] = $filterSt;
}
if ($filterUp3 !== '') {
    $where[]         = "k.up3 = :up3";
    $params[':up3']  = $filterUp3;
}
if ($filterJns !== '') {
    $where[]         = "k.jenis_barang = :jns";
    $params[':jns']  = $filterJns;
}

// Gabungkan semua kondisi WHERE dengan AND
$whereStr = implode(' AND ', $where);

// ============================================================
// HITUNG TOTAL BARIS UNTUK PAGINATION
// ============================================================
$stmtCount = $pdo->prepare("
    SELECT COUNT(*)
    FROM kontrak k
    LEFT JOIN perusahaan p ON k.perusahaan_id = p.id
    WHERE $whereStr
");
$stmtCount->execute($params);
$totalRows  = (int)$stmtCount->fetchColumn();
$totalPages = max(1, ceil($totalRows / $perPage));

// Pastikan halaman yang diminta tidak melebihi total halaman
$page   = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

// ============================================================
// AMBIL DATA KONTRAK UNTUK HALAMAN INI
// DATEDIFF menghitung sisa hari sebelum kontrak berakhir
// ============================================================
$stmtData = $pdo->prepare("
    SELECT k.*, p.nama AS vendor_nama,
           DATEDIFF(k.tanggal_selesai, CURDATE()) AS sisa_hari
    FROM kontrak k
    LEFT JOIN perusahaan p ON k.perusahaan_id = p.id
    WHERE $whereStr
    ORDER BY k.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmtData->execute($params);
$kontrakList = $stmtData->fetchAll();

// ============================================================
// AMBIL DATA UNTUK DROPDOWN FILTER
// Hanya nilai yang benar-benar ada di database
// ============================================================
$up3List   = $pdo->query("SELECT DISTINCT up3        FROM kontrak WHERE up3         IS NOT NULL AND up3         <> '' ORDER BY up3")->fetchAll(PDO::FETCH_COLUMN);
$jenisList = $pdo->query("SELECT DISTINCT jenis_barang FROM kontrak WHERE jenis_barang IS NOT NULL AND jenis_barang <> '' ORDER BY jenis_barang")->fetchAll(PDO::FETCH_COLUMN);

// ============================================================
// AMBIL DATA STATISTIK UNTUK TAB DI PAGE HEADER
// ============================================================
$totalKontrak    = $pdo->query("SELECT COUNT(*) FROM kontrak")->fetchColumn();
$kontrakAktif    = $pdo->query("SELECT COUNT(*) FROM kontrak WHERE status = 'Aktif'")->fetchColumn();
$kontrakBerakhir = $pdo->query("SELECT COUNT(*) FROM kontrak WHERE status = 'Berakhir'")->fetchColumn();
$kontrakSegera   = $pdo->query("SELECT COUNT(*) FROM kontrak WHERE status='Aktif' AND tanggal_selesai BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 30 DAY)")->fetchColumn();
$userPending     = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'Nonaktif'")->fetchColumn();

// ============================================================
// FUNGSI HELPER: Build query string untuk pagination & filter
// Menjaga filter yang aktif saat berpindah halaman
// Contoh: qstr(['page'=>2]) → ?q=trafo&status=Aktif&page=2
// ============================================================
function qstr(array $override = []): string {
    $base = $_GET;
    unset($base['page']); // Hapus page lama agar tidak bentrok
    $merged = array_merge($base, $override);
    // Hapus nilai kosong agar URL tetap bersih
    $merged = array_filter($merged, fn($v) => $v !== '' && $v !== null);
    return $merged ? '?' . http_build_query($merged) : '?';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/jpeg" href="img/logo-pln.jpg">
<title>Monitoring Kontrak — PLN UID S2JB</title>

<!-- Font Google -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">

<!-- Library ikon Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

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
    --danger:     #e53935;
    --danger-lt:  #fdecea;
    --success:    #1db954;
    --success-lt: #edfbf3;
    --warning:    #f59e0b;
    --warning-lt: #fffbeb;
    --bg:         #f0f4f9;
    --card:       #ffffff;
    --border:     #dde3ed;
    --r:          12px;
    --sh:         0 2px 16px rgba(0,60,120,.08);
    --sh-lg:      0 8px 40px rgba(0,60,120,.13);
    --nav-h:      62px;
}

/* Reset bawaan browser */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

/* Gaya dasar halaman — flex column agar footer selalu di bawah */
body { font-family:'Plus Jakarta Sans',sans-serif; background:var(--bg); color:#0a0f1e; min-height:100vh; display:flex; flex-direction:column; }

/* ============================================================ */
/* NAVBAR */
/* ============================================================ */
.navbar { position:sticky; top:0; z-index:200; height:var(--nav-h); background:var(--blue); display:flex; align-items:center; padding:0 28px; gap:0; box-shadow:0 2px 16px rgba(0,40,100,.25); }
.navbar-brand { display:flex; align-items:center; gap:10px; text-decoration:none; flex-shrink:0; margin-right:32px; }
.brand-logo { height:36px; object-fit:contain; }
.brand-logo-fallback { width:36px; height:36px; background:rgba(255,255,255,.2); border-radius:8px; display:flex; align-items:center; justify-content:center; color:var(--gold); font-size:16px; }
.brand-name { display:flex; flex-direction:column; line-height:1.2; }
.brand-name strong { font-family:'Sora',sans-serif; font-size:14px; font-weight:800; color:#fff; letter-spacing:-.2px; }
.brand-name small  { font-size:10px; color:rgba(255,255,255,.65); font-weight:500; }
.nav-links  { display:flex; align-items:center; gap:2px; flex:1; }
.nav-link   { display:flex; align-items:center; gap:7px; padding:8px 14px; border-radius:9px; font-size:13px; font-weight:600; color:rgba(255,255,255,.75); text-decoration:none; transition:.18s; white-space:nowrap; }
.nav-link:hover  { background:rgba(255,255,255,.15); color:#fff; }
.nav-link.active { background:rgba(255,255,255,.22); color:#fff; }
.nav-divider { width:1px; height:24px; background:rgba(255,255,255,.2); margin:0 8px; flex-shrink:0; }
.navbar-right { display:flex; align-items:center; gap:10px; margin-left:auto; flex-shrink:0; }
.nav-date { font-size:12px; color:rgba(255,255,255,.8); background:rgba(255,255,255,.12); padding:6px 14px; border-radius:8px; font-weight:500; }
.nav-icon-btn { width:36px; height:36px; border-radius:9px; border:1px solid rgba(255,255,255,.25); background:rgba(255,255,255,.12); display:flex; align-items:center; justify-content:center; cursor:pointer; color:rgba(255,255,255,.85); font-size:14px; transition:.18s; text-decoration:none; position:relative; }
.nav-icon-btn:hover { background:rgba(255,255,255,.25); color:#fff; }
.notif-dot  { position:absolute; top:6px; right:6px; width:7px; height:7px; background:var(--gold); border-radius:50%; border:1.5px solid var(--blue); }
.nav-avatar { width:36px; height:36px; border-radius:50%; background:var(--gold); display:flex; align-items:center; justify-content:center; color:var(--blue-dark); font-weight:800; font-size:14px; cursor:pointer; text-decoration:none; flex-shrink:0; }
.hamburger  { display:none; background:none; border:none; font-size:20px; cursor:pointer; color:#fff; padding:4px 8px; margin-right:8px; }

/* ============================================================ */
/* PAGE HEADER — Banner biru dengan tab statistik di sudut kanan */
/* ============================================================ */
.page-header { background:linear-gradient(135deg, var(--blue-dark) 0%, var(--blue) 60%, var(--blue-mid) 100%); padding:28px 32px 24px; position:relative; overflow:hidden; }
.ph-inner    { position:relative; z-index:2; }
.ph-eyebrow  { display:inline-flex; align-items:center; gap:6px; background:rgba(245,166,35,.18); border:1px solid rgba(245,166,35,.4); color:var(--gold); font-size:10.5px; font-weight:700; letter-spacing:1px; text-transform:uppercase; padding:3px 11px; border-radius:20px; margin-bottom:10px; width:fit-content; }
.ph-title    { font-family:'Sora',sans-serif; font-size:26px; font-weight:800; color:#fff; margin-bottom:6px; }
.ph-sub      { font-size:13px; color:rgba(255,255,255,.65); }

/* Tab statistik di kanan bawah header — klik untuk filter status */
.ph-stats { display:flex; gap:4px; position:absolute; right:32px; bottom:0; }
.ph-stats a { text-decoration:none; }
.ph-stat {
    padding:10px 20px; text-align:center;
    border-radius:10px 10px 0 0;
    background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.12); border-bottom:none;
    cursor:pointer; transition:.18s; display:block; min-width:85px;
}
.ph-stat:hover  { background:rgba(255,255,255,.15); }
.ph-stat.active { background:var(--bg); border-color:transparent; } /* Tab aktif menyatu dengan halaman */

.ph-stat-num { font-family:'Sora',sans-serif; font-size:20px; font-weight:800; line-height:1; margin-bottom:3px; }
.ph-stat.active    .ph-stat-num { color:var(--blue); }
.ph-stat:not(.active) .ph-stat-num { color:#fff; }
.ph-stat-lbl { font-size:10.5px; font-weight:600; white-space:nowrap; }
.ph-stat.active    .ph-stat-lbl { color:#475569; }
.ph-stat:not(.active) .ph-stat-lbl { color:rgba(255,255,255,.65); }

/* ============================================================ */
/* TOOLBAR — Bar pencarian & filter di bawah header */
/* ============================================================ */
.toolbar { background:var(--card); border-bottom:1px solid var(--border); padding:14px 32px; display:flex; align-items:center; gap:12px; flex-wrap:wrap; }

/* Kotak pencarian dengan ikon di kiri */
.search-wrap { position:relative; flex:1; min-width:220px; max-width:380px; }
.search-wrap i { position:absolute; left:13px; top:50%; transform:translateY(-50%); color:#94a3b8; font-size:13px; pointer-events:none; }
.search-wrap input { width:100%; padding:9px 14px 9px 36px; border:1.5px solid var(--border); border-radius:9px; font-size:13px; font-family:inherit; color:#0a0f1e; background:#f8fafc; transition:.18s; outline:none; }
.search-wrap input:focus { border-color:var(--blue-mid); background:#fff; box-shadow:0 0 0 3px rgba(0,119,192,.12); }

.filter-group  { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }

/* Dropdown filter dengan ikon panah bawaan */
.filter-select { padding:8px 32px 8px 12px; border:1.5px solid var(--border); border-radius:9px; font-size:12.5px; font-family:inherit; color:#0a0f1e; background:#f8fafc url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%2364748b' d='M6 8L1 3h10z'/%3E%3C/svg%3E") no-repeat right 10px center; appearance:none; cursor:pointer; transition:.18s; outline:none; min-width:130px; }
.filter-select:focus { border-color:var(--blue-mid); box-shadow:0 0 0 3px rgba(0,119,192,.12); }

.toolbar-right { margin-left:auto; display:flex; gap:8px; align-items:center; }

/* ============================================================ */
/* DROPDOWN EXPORT — Muncul saat tombol Export diklik */
/* ============================================================ */
.export-dropdown-wrapper  { position:relative; display:inline-block; }
.export-dropdown-menu {
    display:none; position:absolute; top:105%; right:0;
    min-width:200px; background:var(--card); border:1px solid var(--border);
    border-radius:10px; box-shadow:var(--sh-lg);
    z-index:99999; overflow:hidden; animation:fadeUp 0.15s ease both;
}
.export-dropdown-menu a { display:flex; align-items:center; gap:12px; padding:11px 16px; color:#334155; text-decoration:none; font-size:12.5px; font-weight:600; transition:background 0.15s; border-bottom:1px solid #f1f5f9; }
.export-dropdown-menu a:last-child { border-bottom:none; }
.export-dropdown-menu a:hover { background:#f0f6fd; color:var(--blue-mid); }
.export-dropdown-wrapper.show .export-dropdown-menu { display:block; }

/* ============================================================ */
/* TOMBOL */
/* ============================================================ */
.btn-primary { padding:8px 18px; background:var(--blue); color:#fff; border:none; border-radius:9px; font-size:12.5px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:7px; transition:.18s; text-decoration:none; white-space:nowrap; }
.btn-primary:hover { background:var(--blue-dark); }
.btn-outline  { padding:8px 16px; background:var(--card); color:#334155; border:1.5px solid var(--border); border-radius:9px; font-size:12.5px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:7px; transition:.18s; text-decoration:none; white-space:nowrap; }
.btn-outline:hover { border-color:var(--blue-mid); color:var(--blue); background:#e8f2fc; }

/* Info jumlah kontrak ditemukan */
.result-info { font-size:12px; color:#475569; white-space:nowrap; background:#f0f4f9; padding:6px 12px; border-radius:7px; }

/* ============================================================ */
/* PAGE BODY & TABEL DATA */
/* ============================================================ */
.page-body { padding:24px 32px 40px; flex:1; }
.card { background:var(--card); border-radius:var(--r); box-shadow:var(--sh); border:1px solid var(--border); }

.data-table { width:100%; border-collapse:collapse; font-size:13px; }
.data-table thead tr { background:var(--blue-mid); }
.data-table th { padding:12px 16px; text-align:left; font-size:11px; font-weight:700; color:#fff; text-transform:uppercase; letter-spacing:.5px; white-space:nowrap; }

/* Kolom yang bisa diklik untuk sort */
.data-table th.sortable { cursor:pointer; user-select:none; }
.data-table th.sortable:hover { background:var(--blue-dark); }
.data-table th .sort-icon { margin-left:5px; opacity:.6; font-size:10px; }

.data-table td { padding:13px 16px; border-bottom:1px solid var(--border); color:#0a0f1e; vertical-align:middle; }
.data-table tbody tr:hover td { background:#f0f6fd; }
.data-table tbody tr:nth-child(even) td { background:#fafcff; } /* Zebra striping */
.data-table tbody tr:nth-child(even):hover td { background:#f0f6fd; }

.vendor-name { font-weight:700; font-size:13px; color:#0a0f1e; }
.no-kontrak  { font-weight:700; font-size:12px; color:var(--blue-dark); font-family:'Sora',sans-serif; }
.tgl-cell    { font-size:12.5px; color:#1e293b; white-space:nowrap; }

/* Label peringatan sisa hari di bawah tanggal berakhir */
.tgl-warn { font-size:10.5px; color:#d97706; margin-top:3px; display:flex; align-items:center; gap:4px; }
.nilai    { font-weight:700; color:#0a0f1e; white-space:nowrap; font-size:13px; }

/* Badge status kontrak */
.badge     { display:inline-flex; align-items:center; gap:5px; padding:4px 11px; border-radius:20px; font-size:11.5px; font-weight:700; white-space:nowrap; }
.badge-dot { width:6px; height:6px; border-radius:50%; flex-shrink:0; }
.bg-green  { background:var(--success-lt); color:#14803c; } .bg-green  .badge-dot { background:#1db954; }
.bg-red    { background:var(--danger-lt);  color:#b91c1c; } .bg-red    .badge-dot { background:#e53935; }
.bg-yellow { background:var(--warning-lt); color:#b45309; } .bg-yellow .badge-dot { background:#f59e0b; }

/* Link dokumen PDF */
.doc-link { color:var(--blue-mid); font-size:11.5px; display:inline-flex; align-items:center; gap:4px; line-height:1.9; text-decoration:none; font-weight:500; }

/* Tombol aksi per baris (lihat/edit/hapus) */
.tbl-action { display:flex; align-items:center; gap:6px; }
.act-btn    { width:30px; height:30px; border-radius:8px; display:inline-flex; align-items:center; justify-content:center; font-size:12.5px; border:none; cursor:pointer; transition:.18s; text-decoration:none; }
.act-view   { background:#e8f2fc;       color:var(--blue-mid); }
.act-edit   { background:#fffbeb;       color:#d97706; }
.act-del    { background:var(--danger-lt); color:var(--danger);  }
.act-btn:hover { transform:scale(1.12); opacity:.85; }

/* Tampilan saat tidak ada data */
.tbl-empty      { text-align:center; padding:64px 28px !important; }
.tbl-empty-icon { width:64px; height:64px; border-radius:16px; background:#f0f4f9; margin:0 auto 16px; display:flex; align-items:center; justify-content:center; font-size:26px; color:#94a3b8; }

/* ============================================================ */
/* PAGINATION — Navigasi halaman di bawah tabel */
/* ============================================================ */
.pagination-bar { display:flex; align-items:center; justify-content:space-between; padding:14px 20px 18px; border-top:1px solid var(--border); flex-wrap:wrap; gap:10px; }
.pg-info { font-size:12.5px; color:#475569; }
.pg-btns { display:flex; gap:5px; align-items:center; }
.pg-btn  { min-width:34px; height:34px; padding:0 10px; border-radius:8px; border:1.5px solid var(--border); background:var(--card); color:#334155; font-size:12.5px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; text-decoration:none; transition:.15s; }
.pg-btn.current  { background:var(--blue); color:#fff; border-color:var(--blue); }
.pg-btn.disabled { opacity:.35; cursor:not-allowed; pointer-events:none; }

/* ============================================================ */
/* FOOTER & MOBILE DRAWER */
/* ============================================================ */
.page-footer { background:var(--card); border-top:1px solid var(--border); padding:16px 28px; display:flex; align-items:center; justify-content:space-between; font-size:11.5px; color:#334155; margin-top:auto; }
.mobile-drawer  { display:none; position:fixed; inset:0; z-index:300; }
.drawer-overlay { position:absolute; inset:0; background:rgba(0,0,0,.5); }
.drawer-panel   { position:absolute; left:0; top:0; bottom:0; width:260px; background:#0a1628; padding:24px 16px; display:flex; flex-direction:column; gap:4px; overflow-y:auto; }
.drawer-link    { display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:9px; color:rgba(255,255,255,.65); text-decoration:none; font-size:13.5px; font-weight:500; }
.drawer-link.active { background:rgba(0,170,220,.18); color:#fff; }
.drawer-close   { position:absolute; top:16px; right:16px; background:none; border:none; color:rgba(255,255,255,.5); font-size:20px; }

/* Animasi */
@keyframes fadeUp { from { opacity:0; transform:translateY(14px); } to { opacity:1; transform:translateY(0); } }
@keyframes fadeIn  { from { opacity:0; } to { opacity:1; } }
@keyframes scaleUp { from { transform:scale(0.9); opacity:0; } to { transform:scale(1); opacity:1; } }
.card { animation: fadeUp .35s ease both; }

/* ============================================================ */
/* RESPONSIVE */
/* ============================================================ */
@media (max-width:900px) {
    .nav-links { display:none; }
    .hamburger { display:block; }
    .ph-stats  { display:none; }  /* Tab statistik disembunyikan di HP */
    .toolbar   { padding:12px 16px; }
    .page-body { padding:16px; }
}
</style>
</head>
<body>

<!-- ============================================================ -->
<!-- NAVBAR -->
<!-- ============================================================ -->
<nav class="navbar">
    <button class="hamburger" onclick="openDrawer()">
        <i class="fa-solid fa-bars"></i>
    </button>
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
        <a href="monitoring.php" class="nav-link active"><i class="fa-solid fa-file-contract"></i> Monitoring Kontrak</a>
        <a href="diagram.php"    class="nav-link"><i class="fa-solid fa-chart-pie"></i> Diagram &amp; Statistik</a>
        <a href="about.php"      class="nav-link"><i class="fa-solid fa-circle-info"></i> About</a>
        <?php if ($role === 'admin'): ?>
        <div class="nav-divider"></div>
        <a href="perusahaan.php" class="nav-link"><i class="fa-solid fa-building"></i> Perusahaan</a>
        <a href="users.php" class="nav-link">
            <i class="fa-solid fa-users"></i> Kelola User
            <?php if ($userPending > 0): ?>
            <span class="nl-badge"><?= $userPending ?></span>
            <?php endif; ?>
        </a>
        <?php endif; ?>
    </div>
    <div class="navbar-right">
        <div class="nav-date"><i class="fa-regular fa-calendar" style="margin-right:5px"></i> <?= date('d M Y') ?></div>
        <?php if ($role === 'admin' && $userPending > 0): ?>
        <a href="users.php" class="nav-icon-btn" title="<?= $userPending ?> user menunggu">
            <i class="fa-solid fa-bell"></i>
            <span class="notif-dot"></span>
        </a>
        <?php endif; ?>
        <a href="profile.php"    class="nav-avatar"><?= strtoupper(substr($nama, 0, 1)) ?></a>
        <a href="api/logout.php" class="nav-icon-btn"><i class="fa-solid fa-right-from-bracket"></i></a>
    </div>
</nav>

<!-- ============================================================ -->
<!-- PAGE HEADER — Judul + Tab statistik klik-untuk-filter        -->
<!-- ============================================================ -->
<div class="page-header">
    <div class="ph-inner">
        <div class="ph-text">
            <div class="ph-eyebrow"><i class="fa-solid fa-file-contract"></i> Data Kontrak</div>
            <h1 class="ph-title">Monitoring Kontrak</h1>
            <p class="ph-sub">Pantau seluruh kontrak pengadaan barang PLN UID S2JB</p>
        </div>

        <!-- Tab angka di kanan bawah header — klik untuk filter status -->
        <div class="ph-stats">
            <!-- Tab Semua — aktif jika tidak ada filter status -->
            <a href="<?= qstr(['status' => '']) ?>" class="ph-stat <?= $filterSt === '' ? 'active' : '' ?>">
                <div class="ph-stat-num"><?= $totalKontrak ?></div>
                <div class="ph-stat-lbl">Semua</div>
            </a>
            <!-- Tab Aktif -->
            <a href="<?= qstr(['status' => 'Aktif']) ?>" class="ph-stat <?= $filterSt === 'Aktif' ? 'active' : '' ?>">
                <div class="ph-stat-num" style="color:<?= $filterSt === 'Aktif' ? 'var(--success)' : '#fff' ?>">
                    <?= $kontrakAktif ?>
                </div>
                <div class="ph-stat-lbl">Aktif</div>
            </a>
            <!-- Tab Berakhir -->
            <a href="<?= qstr(['status' => 'Berakhir']) ?>" class="ph-stat <?= $filterSt === 'Berakhir' ? 'active' : '' ?>">
                <div class="ph-stat-num" style="color:<?= $filterSt === 'Berakhir' ? 'var(--danger)' : '#fff' ?>">
                    <?= $kontrakBerakhir ?>
                </div>
                <div class="ph-stat-lbl">Berakhir</div>
            </a>
            <!-- Tab Segera Berakhir (≤ 30 hari) -->
            <a href="<?= qstr(['status' => 'Aktif', 'segera' => '1']) ?>" class="ph-stat">
                <div class="ph-stat-num"><?= $kontrakSegera ?></div>
                <div class="ph-stat-lbl">≤ 30 Hari</div>
            </a>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- TOOLBAR — Pencarian, filter dropdown, tombol export & tambah -->
<!-- onchange="this.form.submit()" = auto-submit saat dropdown berubah -->
<!-- ============================================================ -->
<div class="toolbar">
    <form method="GET" style="display:contents">

        <!-- Input pencarian dengan debounce (JavaScript) -->
        <div class="search-wrap">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" id="searchInput" name="q"
                   placeholder="Cari vendor, no. kontrak, UP3…"
                   value="<?= htmlspecialchars($search) ?>" autocomplete="off">
        </div>

        <div class="filter-group">
            <!-- Filter Status -->
            <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="Aktif"    <?= $filterSt === 'Aktif'    ? 'selected' : '' ?>>Aktif</option>
                <option value="Berakhir" <?= $filterSt === 'Berakhir' ? 'selected' : '' ?>>Berakhir</option>
            </select>

            <!-- Filter UP3 — diisi dari data yang ada di database -->
            <select name="up3" class="filter-select" onchange="this.form.submit()">
                <option value="">Semua UP3</option>
                <?php foreach ($up3List as $u): ?>
                <option value="<?= htmlspecialchars($u) ?>" <?= $filterUp3 === $u ? 'selected' : '' ?>>
                    <?= htmlspecialchars($u) ?>
                </option>
                <?php endforeach; ?>
            </select>

            <!-- Filter Jenis Barang -->
            <select name="jenis" class="filter-select" onchange="this.form.submit()">
                <option value="">Semua Jenis</option>
                <?php foreach ($jenisList as $j): ?>
                <option value="<?= htmlspecialchars($j) ?>" <?= $filterJns === $j ? 'selected' : '' ?>>
                    <?= htmlspecialchars($j) ?>
                </option>
                <?php endforeach; ?>
            </select>

            <!-- Tombol Reset — hanya tampil jika ada filter aktif -->
            <?php if ($search || $filterSt || $filterUp3 || $filterJns): ?>
            <a href="monitoring.php" class="btn-outline" style="color:#e53935;border-color:#fca5a5">
                <i class="fa-solid fa-xmark"></i> Reset
            </a>
            <?php endif; ?>
        </div>
    </form>

    <div class="toolbar-right">
        <!-- Info jumlah hasil -->
        <div class="result-info">
            <i class="fa-solid fa-list" style="margin-right:4px"></i> <?= $totalRows ?> kontrak
        </div>

        <!-- Dropdown Export — filter aktif ikut disertakan di URL -->
        <div class="export-dropdown-wrapper" id="monitoringExportWrapper">
            <button class="btn-outline" onclick="toggleExportDropdown(event)">
                <i class="fa-solid fa-file-excel" style="color:#16a34a"></i> Export
                <i class="fa-solid fa-chevron-down" style="font-size:10px;margin-left:2px;"></i>
            </button>
            <div class="export-dropdown-menu">
                <a href="laporan.php?export=excel<?= $search ? '&q=' . urlencode($search) : '' ?>">
                    <i class="fa-solid fa-file-excel" style="color:#16a34a"></i> Format Excel (.xlsx)
                </a>
                <a href="laporan.php?export=pdf<?= $search ? '&q=' . urlencode($search) : '' ?>">
                    <i class="fa-solid fa-file-pdf" style="color:#dc2626"></i> Format PDF (.pdf)
                </a>
                <a href="laporan.php?export=word<?= $search ? '&q=' . urlencode($search) : '' ?>">
                    <i class="fa-solid fa-file-word" style="color:var(--cyan)"></i> Format Word (.docx)
                </a>
            </div>
        </div>

        <!-- Tombol Tambah hanya untuk admin -->
        <?php if ($role === 'admin'): ?>
        <a href="kontrak_tambah.php" class="btn-primary">
            <i class="fa-solid fa-plus"></i> Tambah Kontrak
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================ -->
<!-- TABEL DATA KONTRAK -->
<!-- ============================================================ -->
<div class="page-body">
    <div class="card">
        <div style="overflow-x:auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:40px">#</th>
                        <th>Nama Vendor</th>
                        <th>UP 3</th>
                        <th class="sortable">No Kontrak <i class="fa-solid fa-sort sort-icon"></i></th>
                        <th class="sortable">Tgl Kontrak <i class="fa-solid fa-sort sort-icon"></i></th>
                        <th class="sortable">Tgl Berakhir <i class="fa-solid fa-sort sort-icon"></i></th>
                        <th class="sortable">Nilai Kontrak <i class="fa-solid fa-sort sort-icon"></i></th>
                        <th>Status</th>
                        <th>Jenis Barang</th>
                        <th>Dokumen Kontrak</th>
                        <!-- Kolom Aksi hanya untuk admin -->
                        <?php if ($role === 'admin'): ?>
                        <th style="text-align:center">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($kontrakList)): ?>
                    <!-- Tampilkan pesan kosong jika tidak ada data -->
                    <tr>
                        <td colspan="<?= $role === 'admin' ? 11 : 10 ?>" class="tbl-empty">
                            <div class="tbl-empty-icon"><i class="fa-solid fa-folder-open"></i></div>
                            <h3>Tidak ada data kontrak</h3>
                            <p><?= ($search || $filterSt || $filterUp3 || $filterJns)
                                    ? 'Tidak ada kontrak yang cocok dengan filter.'
                                    : 'Belum ada kontrak.' ?>
                            </p>
                        </td>
                    </tr>
                <?php else: foreach ($kontrakList as $i => $k):
                    // Tentukan warna badge status
                    $st  = $k['status'] ?? '';
                    $cls = $st === 'Aktif' ? 'bg-green' : ($st === 'Berakhir' ? 'bg-red' : 'bg-yellow');
                    $sisa   = (int)($k['sisa_hari'] ?? 9999);
                    $rowNum = $offset + $i + 1; // Nomor urut berdasarkan halaman

                    // Siapkan nama dokumen yang deskriptif
                    $noKontrak  = $k['nomor_kontrak'] ?? '-';
                    $vendorName = strtoupper($k['vendor_nama'] ?? '-');
                    $jenisKerja = strtoupper($k['jenis_barang'] ?? '-');

                    // Kumpulkan dokumen yang tersedia
                    $docs = [];
                    if (!empty($k['file_kr']))         $docs[] = ["KR "         . $noKontrak . " " . $vendorName . " " . $jenisKerja, $k['file_kr'],         'fa-file-pdf'];
                    if (!empty($k['file_ba_efektif'])) $docs[] = ["BA EFEKTIF " . $noKontrak . " " . $vendorName . " " . $jenisKerja, $k['file_ba_efektif'], 'fa-file-pdf'];
                    if (!empty($k['file_amandemen']))  $docs[] = ["AMANDEMEN "  . $noKontrak . " " . $vendorName . " " . $jenisKerja, $k['file_amandemen'],  'fa-file-pdf'];
                    if (!empty($k['file_bg']))         $docs[] = ["BG "         . $noKontrak . " " . $vendorName . " " . $jenisKerja, $k['file_bg'],         'fa-file-pdf'];
                ?>
                    <tr>
                        <td style="color:#94a3b8;font-size:12px;font-weight:600"><?= $rowNum ?></td>
                        <td><div class="vendor-name"><?= htmlspecialchars($k['vendor_nama'] ?? '-') ?></div></td>
                        <td><span style="font-size:12.5px;color:#334155;font-weight:500"><?= htmlspecialchars($k['up3'] ?? '-') ?></span></td>
                        <td><span class="no-kontrak"><?= htmlspecialchars($k['nomor_kontrak'] ?? '-') ?></span></td>
                        <td class="tgl-cell"><?= !empty($k['tanggal_mulai']) ? date('d/m/Y', strtotime($k['tanggal_mulai'])) : '-' ?></td>
                        <td>
                            <div class="tgl-cell" style="font-weight:600">
                                <?= !empty($k['tanggal_selesai']) ? date('d/m/Y', strtotime($k['tanggal_selesai'])) : '-' ?>
                            </div>
                            <!-- Label peringatan sisa hari dengan warna berbeda sesuai kondisi -->
                            <?php if ($st === 'Aktif' && !empty($k['tanggal_selesai'])): ?>
                                <?php if ($sisa < 0): ?>
                                <div class="tgl-warn" style="color:var(--danger);background:var(--danger-lt);padding:2px 6px;border-radius:4px;display:inline-flex;margin-top:4px">
                                    <i class="fa-solid fa-circle-xmark"></i> Lewat <?= abs($sisa) ?> hari
                                </div>
                                <?php elseif ($sisa === 0): ?>
                                <div class="tgl-warn" style="color:var(--danger);background:var(--danger-lt);padding:2px 6px;border-radius:4px;display:inline-flex;margin-top:4px">
                                    <i class="fa-solid fa-triangle-exclamation"></i> Berakhir hari ini!
                                </div>
                                <?php elseif ($sisa <= 60): ?>
                                <div class="tgl-warn" style="color:#d97706;background:#fef3c7;padding:2px 6px;border-radius:4px;display:inline-flex;margin-top:4px">
                                    <i class="fa-regular fa-clock"></i> <?= $sisa ?> hari lagi
                                </div>
                                <?php else: ?>
                                <div class="tgl-warn" style="color:var(--success);background:var(--success-lt);padding:2px 6px;border-radius:4px;display:inline-flex;margin-top:4px">
                                    <i class="fa-regular fa-calendar-check"></i> <?= $sisa ?> hari lagi
                                </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <!-- number_format: format angka dengan pemisah ribuan -->
                            <span class="nilai">Rp <?= number_format((float)($k['nilai_kontrak'] ?? 0), 0, ',', '.') ?></span>
                        </td>
                        <td><span class="badge <?= $cls ?>"><span class="badge-dot"></span><?= htmlspecialchars($st) ?></span></td>
                        <td style="font-size:12.5px;color:#1e293b"><?= htmlspecialchars($k['jenis_barang'] ?? '-') ?></td>
                        <td>
                            <!-- Tampilkan tombol link per dokumen yang ada -->
                            <?php if (!empty($docs)): ?>
                            <div style="display:flex;flex-direction:column;gap:6px;align-items:flex-start;">
                                <?php foreach ($docs as $d): ?>
                                <a href="uploads/<?= htmlspecialchars($d[1]) ?>" target="_blank" class="doc-link"
                                   style="display:inline-flex;align-items:center;gap:6px;background:#f1f5f9;border:1px solid #cbd5e1;padding:5px 10px;border-radius:6px;text-decoration:none;color:#334155;font-size:11.5px;font-weight:600;width:100%;min-width:120px;box-sizing:border-box;transition:0.2s">
                                    <i class="fa-solid <?= $d[2] ?>" style="color:#ef4444;font-size:13px"></i>
                                    <span><?= htmlspecialchars($d[0]) ?></span>
                                </a>
                                <?php endforeach; ?>
                            </div>
                            <?php else: ?>
                            <span style="color:#94a3b8;font-size:12px">—</span>
                            <?php endif; ?>
                        </td>

                        <!-- Tombol aksi per baris — hanya untuk admin -->
                        <?php if ($role === 'admin'): ?>
                        <td>
                            <div class="tbl-action" style="justify-content:center">
                                <a href="kontrak_detail.php?id=<?= $k['id'] ?>" class="act-btn act-view" title="Lihat Detail">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                                <a href="kontrak_edit.php?id=<?= $k['id'] ?>" class="act-btn act-edit" title="Edit">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                                <!-- Tombol hapus membuka modal konfirmasi, bukan langsung hapus -->
                                <button type="button" class="act-btn act-del" title="Hapus"
                                        onclick="confirmDeleteMonitoring(<?= $k['id'] ?>, '<?= htmlspecialchars($k['nomor_kontrak'] ?? '') ?>')">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <!-- ── PAGINATION ── -->
        <?php if ($totalPages > 1 || $totalRows > 0): ?>
        <div class="pagination-bar">
            <div class="pg-info">
                Menampilkan <strong><?= $offset + 1 ?>–<?= min($offset + $perPage, $totalRows) ?></strong>
                dari <strong><?= $totalRows ?></strong> kontrak
            </div>
            <div class="pg-btns">
                <!-- Tombol Prev — dinonaktifkan jika sudah di halaman pertama -->
                <a href="<?= qstr(['page' => $page - 1]) ?>" class="pg-btn <?= $page <= 1 ? 'disabled' : '' ?>">
                    <i class="fa-solid fa-chevron-left" style="font-size:11px"></i>
                </a>

                <?php
                // Tampilkan nomor halaman di sekitar halaman saat ini
                $start = max(1, $page - 2);
                $end   = min($totalPages, $page + 2);
                ?>

                <!-- Tombol halaman 1 jika jauh dari awal -->
                <?php if ($start > 1): ?>
                <a href="<?= qstr(['page' => 1]) ?>" class="pg-btn">1</a>
                <?php if ($start > 2): ?><span class="pg-btn disabled" style="border:none">…</span><?php endif; ?>
                <?php endif; ?>

                <!-- Tombol halaman di sekitar halaman aktif -->
                <?php for ($p = $start; $p <= $end; $p++): ?>
                <a href="<?= qstr(['page' => $p]) ?>" class="pg-btn <?= $p === $page ? 'current' : '' ?>"><?= $p ?></a>
                <?php endfor; ?>

                <!-- Tombol halaman terakhir jika jauh dari akhir -->
                <?php if ($end < $totalPages): ?>
                <?php if ($end < $totalPages - 1): ?><span class="pg-btn disabled" style="border:none">…</span><?php endif; ?>
                <a href="<?= qstr(['page' => $totalPages]) ?>" class="pg-btn"><?= $totalPages ?></a>
                <?php endif; ?>

                <!-- Tombol Next -->
                <a href="<?= qstr(['page' => $page + 1]) ?>" class="pg-btn <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <i class="fa-solid fa-chevron-right" style="font-size:11px"></i>
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL KONFIRMASI HAPUS                                        -->
<!-- Lebih aman dari confirm() bawaan browser, tampil lebih rapi  -->
<!-- display:none = tersembunyi sampai JavaScript menampilkannya  -->
<!-- ============================================================ -->
<div id="deleteMonitoringModal"
     style="position:fixed;inset:0;background:rgba(0,0,0,0.5);display:none;align-items:center;justify-content:center;z-index:99999;animation:fadeIn 0.2s ease-both">
    <div style="background:#ffffff;width:100%;max-width:420px;border-radius:12px;box-shadow:0 10px 25px rgba(0,0,0,0.2);overflow:hidden;padding:24px;text-align:center;animation:scaleUp 0.3s cubic-bezier(0.34,1.56,0.64,1) both">

        <!-- Ikon peringatan -->
        <div style="width:60px;height:60px;background:#fdecea;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px">
            <i class="fa-solid fa-triangle-exclamation" style="font-size:26px;color:var(--danger)"></i>
        </div>

        <h3 style="font-family:'Sora',sans-serif;font-size:18px;font-weight:700;color:#0a0f1e;margin-bottom:8px">Hapus Data Kontrak?</h3>
        <p style="font-size:13px;color:#64748b;line-height:1.5;margin-bottom:24px">
            Apakah Anda yakin ingin menghapus kontrak
            <!-- Nomor kontrak yang akan dihapus diisi oleh JavaScript -->
            <strong id="monitoringModalTargetNo"></strong>?<br>
            Data yang sudah dihapus tidak dapat dikembalikan ke sistem.
        </p>

        <div style="display:flex;gap:10px">
            <button onclick="closeMonitoringDeleteModal()"
                    style="flex:1;padding:10px 16px;background:#f1f5f9;color:#334155;border:none;border-radius:8px;font-size:13.5px;font-weight:600;cursor:pointer;transition:0.2s">
                Batal
            </button>
            <!-- href diisi oleh JavaScript saat tombol hapus diklik -->
            <a id="monitoringModalConfirmBtn" href="#"
               style="flex:1;padding:10px 16px;background:#dc2626;color:#ffffff;border:none;border-radius:8px;font-size:13.5px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block;transition:0.2s">
                Ya, Hapus
            </a>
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
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid rgba(255,255,255,.1)">
            <div style="width:38px;height:38px;border-radius:50%;background:var(--gold);display:flex;align-items:center;justify-content:center;color:var(--blue-dark);font-weight:800">
                <?= strtoupper(substr($nama, 0, 1)) ?>
            </div>
            <div>
                <div style="color:#fff;font-weight:700;font-size:13px"><?= htmlspecialchars($nama) ?></div>
                <div style="color:rgba(255,255,255,.45);font-size:11px;text-transform:capitalize"><?= htmlspecialchars($role) ?></div>
            </div>
        </div>
        <a href="dashboard.php"  class="drawer-link"><i class="fa-solid fa-gauge-high"    style="width:18px"></i> Dashboard</a>
        <a href="monitoring.php" class="drawer-link active"><i class="fa-solid fa-file-contract" style="width:18px"></i> Monitoring Kontrak</a>
        <a href="diagram.php"    class="drawer-link"><i class="fa-solid fa-chart-pie"     style="width:18px"></i> Diagram &amp; Statistik</a>
        <a href="about.php"      class="drawer-link"><i class="fa-solid fa-circle-info"   style="width:18px"></i> About</a>
        <?php if ($role === 'admin'): ?>
        <div style="height:1px;background:rgba(255,255,255,.08);margin:10px 0"></div>
        <a href="perusahaan.php" class="drawer-link"><i class="fa-solid fa-building" style="width:18px"></i> Perusahaan</a>
        <a href="users.php"      class="drawer-link"><i class="fa-solid fa-users"    style="width:18px"></i> Kelola User</a>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================ -->
<!-- JAVASCRIPT -->
<!-- ============================================================ -->
<script>
// ── Buka & tutup mobile drawer ──
function openDrawer()  { document.getElementById('mobileDrawer').style.display = 'block'; }
function closeDrawer() { document.getElementById('mobileDrawer').style.display = 'none';  }

// ── Toggle dropdown Export ──
function toggleExportDropdown(event) {
    event.stopPropagation(); // Cegah klik menyebar ke window
    document.getElementById('monitoringExportWrapper').classList.toggle('show');
}

// Tutup dropdown jika user klik di luar
window.addEventListener('click', function(e) {
    const wrapper = document.getElementById('monitoringExportWrapper');
    if (wrapper && !wrapper.contains(e.target)) {
        wrapper.classList.remove('show');
    }
});

// ── Modal konfirmasi hapus ──
// Dipanggil saat tombol trash diklik, menerima ID dan nomor kontrak
function confirmDeleteMonitoring(id, nomorKontrak) {
    const modal      = document.getElementById('deleteMonitoringModal');
    const targetSpan = document.getElementById('monitoringModalTargetNo');
    const confirmBtn = document.getElementById('monitoringModalConfirmBtn');

    // Isi nomor kontrak ke dalam teks modal
    targetSpan.textContent = nomorKontrak ? `No. ${nomorKontrak}` : '';

    // Set URL tombol konfirmasi ke halaman hapus dengan ID yang benar
    confirmBtn.href = `kontrak_hapus.php?id=${id}`;

    modal.style.display = 'flex'; // Tampilkan modal
}

function closeMonitoringDeleteModal() {
    document.getElementById('deleteMonitoringModal').style.display = 'none';
}

// ── Pencarian dengan Debounce ──
// Debounce = tunda eksekusi sampai user berhenti mengetik 300ms
// Ini mencegah terlalu banyak request ke server saat mengetik cepat
let debounceTimer;
const searchInput = document.getElementById('searchInput');

if (searchInput) {
    searchInput.addEventListener('input', function() {
        clearTimeout(debounceTimer); // Reset timer setiap kali ada ketikan baru

        debounceTimer = setTimeout(() => {
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set('q',    searchInput.value);
            currentUrl.searchParams.set('page', '1'); // Reset ke halaman 1 saat cari baru

            // Fetch HTML halaman baru tanpa reload penuh
            fetch(currentUrl.href)
                .then(response => response.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc    = parser.parseFromString(html, 'text/html');

                    // Update hanya bagian yang berubah (tbody, info hasil, pagination)
                    const newTbody = doc.querySelector('.data-table tbody');
                    const curTbody = document.querySelector('.data-table tbody');
                    if (newTbody && curTbody) curTbody.innerHTML = newTbody.innerHTML;

                    const newInfo = doc.querySelector('.result-info');
                    const curInfo = document.querySelector('.result-info');
                    if (newInfo && curInfo) curInfo.innerHTML = newInfo.innerHTML;

                    const newPagination = doc.querySelector('.pagination-bar');
                    const curPagination = document.querySelector('.pagination-bar');
                    if (curPagination) {
                        curPagination.innerHTML = newPagination ? newPagination.innerHTML : '';
                    }

                    // Update URL di browser tanpa reload (agar bisa di-copy/bookmark)
                    window.history.pushState({ path: currentUrl.href }, '', currentUrl.href);
                })
                .catch(err => console.error('Gagal memuat data pencarian:', err));
        }, 300); // Tunggu 300ms setelah berhenti mengetik
    });
}
</script>
</body>
</html>