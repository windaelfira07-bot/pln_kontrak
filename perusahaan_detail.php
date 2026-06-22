<?php
/**
 * perusahaan_detail.php
 * Halaman detail satu perusahaan/vendor.
 * Menampilkan info lengkap, statistik kontrak, daftar kontrak, dan PIC.
 */

session_start();

// Jika belum login, paksa balik ke halaman login
if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }

// Ambil data user dari session
$nama_user = $_SESSION['user_nama'] ?? 'Admin';
$role      = $_SESSION['user_role'] ?? 'user';

// Ambil koneksi database
require_once 'config/db.php';

// Ambil ID perusahaan dari URL
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: perusahaan.php'); exit; }

// ============================================================
// AMBIL DATA PERUSAHAAN + STATISTIK KONTRAK SEKALIGUS
// LEFT JOIN agar perusahaan tanpa kontrak tetap muncul (jumlah=0)
// SUM(k.status = 'Aktif') = trik MySQL untuk menghitung baris
// yang memenuhi kondisi (true=1, false=0, lalu dijumlahkan)
// ============================================================
$stmt = $pdo->prepare("
    SELECT p.*,
           COUNT(k.id)                  AS jumlah_kontrak,
           SUM(k.nilai_kontrak)         AS total_nilai,
           SUM(k.status = 'Aktif')      AS kontrak_aktif,
           SUM(k.status = 'Berakhir')   AS kontrak_berakhir,
           MAX(k.created_at)            AS kontrak_terakhir
    FROM perusahaan p
    LEFT JOIN kontrak k ON k.perusahaan_id = p.id
    WHERE p.id = ?
    GROUP BY p.id
");
$stmt->execute([$id]);
$p = $stmt->fetch();

// Jika ID tidak ditemukan, balik ke daftar
if (!$p) { header('Location: perusahaan.php'); exit; }

// ============================================================
// AMBIL DAFTAR SEMUA KONTRAK MILIK PERUSAHAAN INI
// DATEDIFF untuk menghitung sisa hari sebelum kontrak berakhir
// ============================================================
$kontrakList = $pdo->prepare("
    SELECT k.*, DATEDIFF(k.tanggal_selesai, CURDATE()) AS sisa_hari
    FROM kontrak k
    WHERE k.perusahaan_id = ?
    ORDER BY k.created_at DESC
");
$kontrakList->execute([$id]);
$kontrakList = $kontrakList->fetchAll();

// Hitung user pending untuk badge notifikasi admin
$userPending = $pdo->query("SELECT COUNT(*) FROM users WHERE status='Nonaktif'")->fetchColumn();

// ============================================================
// FUNGSI HELPER: Format angka rupiah singkat
// Contoh: 1500000000 → "Rp 1.50 M", 2500000 → "Rp 2.5 jt"
// ============================================================
function fRp($v) {
    $v = (float)$v;
    if ($v >= 1e9) return 'Rp ' . number_format($v / 1e9, 2) . ' M';  // Miliar
    if ($v >= 1e6) return 'Rp ' . number_format($v / 1e6, 1) . ' jt'; // Juta
    return 'Rp ' . number_format($v, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Detail Perusahaan — PLN UID S2JB</title>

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
    --gold:      #f5a623;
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

/* ============================================================ */
/* PAGE HEADER — Banner dengan avatar perusahaan + tombol aksi */
/* ============================================================ */
.page-header { background:linear-gradient(135deg,var(--blue-dark),var(--blue) 60%,var(--blue-mid)); padding:24px 32px 28px; position:relative; overflow:hidden; }
.page-header::after { content:''; position:absolute; right:-60px; top:-60px; width:260px; height:260px; border-radius:50%; background:rgba(255,255,255,.04); }
.ph-inner { position:relative; z-index:2; display:flex; align-items:center; justify-content:space-between; gap:20px; flex-wrap:wrap; }
.ph-left  { display:flex; align-items:center; gap:18px; }

/* Avatar bulat berisi inisial nama perusahaan, warna dinamis */
.ph-avatar { width:60px; height:60px; border-radius:16px; display:flex; align-items:center; justify-content:center; font-family:'Sora',sans-serif; font-size:22px; font-weight:800; color:#fff; flex-shrink:0; }
.ph-info h1 { font-family:'Sora',sans-serif; font-size:22px; font-weight:800; color:#fff; margin-bottom:4px; }
.ph-info p  { font-size:13px; color:rgba(255,255,255,.7); }

.ph-actions { display:flex; gap:8px; flex-wrap:wrap; }
.btn-hd { padding:9px 18px; border-radius:9px; font-size:13px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:7px; transition:.18s; text-decoration:none; border:none; }
.btn-hd-outline { background:rgba(255,255,255,.15); color:#fff; border:1.5px solid rgba(255,255,255,.35); }
.btn-hd-outline:hover { background:rgba(255,255,255,.25); }
.btn-hd-danger { background:rgba(229,57,53,.25); color:#ffcdd2; border:1.5px solid rgba(229,57,53,.45); }
.btn-hd-danger:hover { background:rgba(229,57,53,.4); }

/* ============================================================ */
/* PAGE BODY */
/* ============================================================ */
.page-body { flex:1; padding:24px 32px 48px; }
.back-link { display:inline-flex; align-items:center; gap:6px; font-size:13px; color:var(--blue-mid); text-decoration:none; font-weight:600; margin-bottom:18px; }
.back-link:hover { text-decoration:underline; }

/* Layout dua kolom: konten utama (kiri) + sidebar (kanan) */
.layout-grid { display:grid; grid-template-columns:1fr 320px; gap:18px; align-items:start; }

/* ============================================================ */
/* INFO CARD — Kartu detail informasi perusahaan/PIC/kontrak */
/* ============================================================ */
.info-card { background:var(--card); border:1px solid var(--border); border-radius:var(--r); box-shadow:var(--sh); overflow:hidden; margin-bottom:16px; animation:fadeUp .35s ease both; }
.ic-head { padding:14px 20px; border-bottom:1px solid var(--border); background:#f8fafc; display:flex; align-items:center; gap:9px; }
.ic-head i    { color:var(--blue-mid); font-size:14px; }
.ic-head span { font-size:13px; font-weight:700; color:#0a0f1e; }
.ic-body { padding:20px; }

/* Baris detail dengan ikon di kiri */
.detail-row   { display:flex; gap:12px; margin-bottom:13px; align-items:flex-start; }
.detail-row:last-child { margin-bottom:0; }
.detail-icon  { width:32px; height:32px; border-radius:8px; background:#f0f4f9; display:flex; align-items:center; justify-content:center; font-size:13px; color:var(--blue-mid); flex-shrink:0; }
.detail-label { font-size:11px; color:#94a3b8; font-weight:600; text-transform:uppercase; letter-spacing:.4px; margin-bottom:2px; }
.detail-value { font-size:13.5px; color:#0a0f1e; font-weight:500; }
.detail-value a { color:var(--blue-mid); text-decoration:none; }
.detail-value a:hover { text-decoration:underline; }

/* Teks miring abu-abu untuk data yang belum diisi */
.empty-val { color:#cbd5e1; font-style:italic; font-size:13px; }

/* ============================================================ */
/* STAT CARDS — 4 kartu angka statistik kontrak */
/* ============================================================ */
.stat-grid { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:16px; }
.stat-card { background:var(--card); border:1px solid var(--border); border-radius:var(--r); box-shadow:var(--sh); padding:16px; text-align:center; }
.stat-num  { font-family:'Sora',sans-serif; font-size:26px; font-weight:800; line-height:1; margin-bottom:4px; }
.stat-lbl  { font-size:11.5px; color:#64748b; font-weight:500; }

/* ============================================================ */
/* TABEL DAFTAR KONTRAK */
/* ============================================================ */
.tbl { width:100%; border-collapse:collapse; font-size:12.5px; }
.tbl thead tr { background:var(--blue-mid); }
.tbl th { padding:10px 12px; text-align:left; font-size:10.5px; font-weight:700; color:#fff; text-transform:uppercase; letter-spacing:.4px; white-space:nowrap; }
.tbl td { padding:11px 12px; border-bottom:1px solid var(--border); vertical-align:middle; color:#0a0f1e; }
.tbl tbody tr:last-child td { border-bottom:none; }
.tbl tbody tr:hover td { background:#f0f6fd; }

/* Badge status kontrak */
.badge     { display:inline-flex; align-items:center; gap:4px; padding:3px 9px; border-radius:20px; font-size:11px; font-weight:700; }
.badge-dot { width:5px; height:5px; border-radius:50%; }
.bg-green  { background:#edfbf3; color:#14803c; } .bg-green  .badge-dot { background:#1db954; }
.bg-red    { background:#fdecea; color:#b91c1c; } .bg-red    .badge-dot { background:#e53935; }
.bg-yellow { background:#fffbeb; color:#b45309; } .bg-yellow .badge-dot { background:#f59e0b; }

/* Tampilan jika belum ada kontrak */
.tbl-empty { text-align:center; padding:40px !important; color:#94a3b8; font-size:13px; }

/* ============================================================ */
/* SIDEBAR — Informasi sistem & aksi cepat */
/* ============================================================ */
.sidebar-card { background:var(--card); border:1px solid var(--border); border-radius:var(--r); box-shadow:var(--sh); overflow:hidden; margin-bottom:16px; }
.sc-head { padding:12px 18px; border-bottom:1px solid var(--border); background:#f8fafc; display:flex; align-items:center; gap:8px; }
.sc-head i    { color:var(--blue-mid); font-size:13px; }
.sc-head span { font-size:12.5px; font-weight:700; }
.sc-body { padding:16px 18px; }

.meta-row   { display:flex; justify-content:space-between; align-items:center; padding:7px 0; border-bottom:1px solid var(--border); font-size:12.5px; }
.meta-row:last-child { border-bottom:none; }
.meta-label { color:#64748b; font-weight:500; }
.meta-value { font-weight:700; color:#0a0f1e; text-align:right; }

/* Tombol aksi cepat (edit/hapus/kembali) */
.quick-btn { display:flex; flex-direction:column; gap:8px; }
.qb       { padding:10px 14px; border-radius:9px; font-size:13px; font-weight:700; text-decoration:none; display:flex; align-items:center; gap:8px; transition:.18s; }
.qb-edit  { background:#e8f2fc; color:var(--blue-mid); } .qb-edit:hover { background:#bfdbfe; }
.qb-del   { background:#fdecea; color:#e53935; }         .qb-del:hover  { background:#fca5a5; }
.qb-back  { background:#f0f4f9; color:#334155; }         .qb-back:hover { background:#dde3ed; }

/* ============================================================ */
/* FOOTER */
/* ============================================================ */
.page-footer { background:var(--card); border-top:1px solid var(--border); padding:16px 28px; display:flex; align-items:center; justify-content:space-between; font-size:11.5px; color:#334155; }

/* Animasi muncul dari bawah */
@keyframes fadeUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }

/* ============================================================ */
/* RESPONSIVE */
/* ============================================================ */
@media (max-width:900px) {
    .nav-links    { display:none; }
    .layout-grid  { grid-template-columns:1fr; } /* Sidebar pindah ke bawah */
    .ph-inner     { flex-direction:column; align-items:flex-start; }
    .page-body    { padding:16px; }
}
</style>
</head>
<body>

<!-- ============================================================ -->
<!-- NAVBAR -->
<!-- ============================================================ -->
<nav class="navbar">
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
        <a href="perusahaan.php" class="nav-link active"><i class="fa-solid fa-building"></i> Perusahaan</a>
        <a href="users.php" class="nav-link">
            <i class="fa-solid fa-users"></i> Kelola User
            <?php if ($userPending > 0): ?><span class="nl-badge"><?= $userPending ?></span><?php endif; ?>
        </a>
        <?php endif; ?>
    </div>
    <div class="navbar-right">
        <div class="nav-date"><i class="fa-regular fa-calendar" style="margin-right:5px"></i><?= date('d M Y') ?></div>
        <?php if ($userPending > 0): ?>
        <a href="users.php" class="nav-icon-btn"><i class="fa-solid fa-bell"></i><span class="notif-dot"></span></a>
        <?php endif; ?>
        <a href="profile.php"    class="nav-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></a>
        <a href="api/logout.php" class="nav-icon-btn" title="Logout"><i class="fa-solid fa-right-from-bracket"></i></a>
    </div>
</nav>

<?php
// ============================================================
// SIAPKAN WARNA & INISIAL AVATAR PERUSAHAAN
// Warna dipilih berdasarkan sisa bagi ID (selalu sama untuk ID yang sama)
// Inisial: hapus awalan PT/CV/UD/PD, ambil 2 huruf pertama
// ============================================================
$colors  = ['#005baa','#0077c0','#1db954','#f59e0b','#7c3aed','#e53935','#0891b2','#be185d'];
$color   = $colors[$p['id'] % count($colors)];
$inisial = strtoupper(substr(preg_replace('/^(PT|CV|UD|PD)\.?\s*/i', '', $p['nama']), 0, 2));
?>

<!-- ============================================================ -->
<!-- PAGE HEADER — Avatar + nama perusahaan + tombol edit/hapus -->
<!-- ============================================================ -->
<div class="page-header">
    <div class="ph-inner">
        <div class="ph-left">
            <div class="ph-avatar" style="background:<?= $color ?>"><?= $inisial ?></div>
            <div class="ph-info">
                <h1><?= htmlspecialchars($p['nama']) ?></h1>
                <p>
                    <!-- Tampilkan bidang usaha jika ada -->
                    <?php if (!empty($p['bidang_usaha'])): ?>
                    <i class="fa-solid fa-briefcase" style="margin-right:4px"></i><?= htmlspecialchars($p['bidang_usaha']) ?>
                    <?php endif; ?>
                    <!-- Tampilkan kota jika ada, dipisah titik tengah -->
                    <?php if (!empty($p['kota'])): ?>
                    &nbsp;·&nbsp;<i class="fa-solid fa-location-dot" style="margin-right:4px"></i><?= htmlspecialchars($p['kota']) ?>
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <!-- Tombol Edit & Hapus hanya untuk admin -->
        <?php if ($role === 'admin'): ?>
        <div class="ph-actions">
            <a href="perusahaan_edit.php?id=<?= $id ?>" class="btn-hd btn-hd-outline">
                <i class="fa-solid fa-pen"></i> Edit
            </a>
            <!-- Tombol Hapus hanya muncul jika perusahaan belum punya kontrak sama sekali -->
            <?php if ((int)$p['jumlah_kontrak'] === 0): ?>
            <a href="perusahaan_hapus.php?id=<?= $id ?>" class="btn-hd btn-hd-danger"
               onclick="return confirm('Yakin ingin menghapus perusahaan ini?')">
                <i class="fa-solid fa-trash"></i> Hapus
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================ -->
<!-- KONTEN UTAMA -->
<!-- ============================================================ -->
<div class="page-body">

    <!-- Link kembali ke daftar perusahaan -->
    <a href="perusahaan.php" class="back-link">
        <i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar Perusahaan
    </a>

    <!-- ── 4 Kartu Statistik Kontrak ── -->
    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-num" style="color:var(--blue)"><?= (int)$p['jumlah_kontrak'] ?></div>
            <div class="stat-lbl">Total Kontrak</div>
        </div>
        <div class="stat-card">
            <div class="stat-num" style="color:#1db954"><?= (int)$p['kontrak_aktif'] ?></div>
            <div class="stat-lbl">Kontrak Aktif</div>
        </div>
        <div class="stat-card">
            <div class="stat-num" style="color:#e53935"><?= (int)$p['kontrak_berakhir'] ?></div>
            <div class="stat-lbl">Kontrak Berakhir</div>
        </div>
        <div class="stat-card">
            <!-- fRp(): format singkat seperti "Rp 1.50 M" -->
            <div class="stat-num" style="color:#7c3aed;font-size:18px"><?= $p['total_nilai'] ? fRp($p['total_nilai']) : 'Rp 0' ?></div>
            <div class="stat-lbl">Total Nilai Kontrak</div>
        </div>
    </div>

    <!-- Layout dua kolom -->
    <div class="layout-grid">

        <!-- ── KOLOM KIRI ── -->
        <div>

            <!-- Kartu Informasi Perusahaan -->
            <div class="info-card">
                <div class="ic-head">
                    <i class="fa-solid fa-building"></i>
                    <span>Informasi Perusahaan</span>
                </div>
                <div class="ic-body">

                    <!-- NPWP -->
                    <div class="detail-row">
                        <div class="detail-icon"><i class="fa-solid fa-id-card"></i></div>
                        <div class="detail-content">
                            <div class="detail-label">NPWP</div>
                            <div class="detail-value">
                                <?= !empty($p['npwp'])
                                    ? htmlspecialchars($p['npwp'])
                                    : '<span class="empty-val">Belum diisi</span>' ?>
                            </div>
                        </div>
                    </div>

                    <!-- Bidang Usaha -->
                    <div class="detail-row">
                        <div class="detail-icon"><i class="fa-solid fa-briefcase"></i></div>
                        <div class="detail-content">
                            <div class="detail-label">Bidang Usaha</div>
                            <div class="detail-value">
                                <?= !empty($p['bidang_usaha'])
                                    ? htmlspecialchars($p['bidang_usaha'])
                                    : '<span class="empty-val">Belum diisi</span>' ?>
                            </div>
                        </div>
                    </div>

                    <!-- Alamat lengkap + kota/provinsi -->
                    <div class="detail-row">
                        <div class="detail-icon"><i class="fa-solid fa-location-dot"></i></div>
                        <div class="detail-content">
                            <div class="detail-label">Alamat</div>
                            <div class="detail-value">
                                <?php if (!empty($p['alamat'])): ?>
                                    <?= nl2br(htmlspecialchars($p['alamat'])) ?>
                                    <!-- Tampilkan kota & provinsi di bawah alamat jika ada -->
                                    <?php if (!empty($p['kota']) || !empty($p['provinsi'])): ?>
                                    <br><span style="color:#64748b">
                                        <?= htmlspecialchars(implode(', ', array_filter([$p['kota'], $p['provinsi']]))) ?>
                                    </span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="empty-val">Belum diisi</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Telepon — jadi link tel: agar bisa langsung ditelepon dari HP -->
                    <div class="detail-row">
                        <div class="detail-icon"><i class="fa-solid fa-phone"></i></div>
                        <div class="detail-content">
                            <div class="detail-label">Telepon</div>
                            <div class="detail-value">
                                <?= !empty($p['telepon'])
                                    ? '<a href="tel:' . htmlspecialchars($p['telepon']) . '">' . htmlspecialchars($p['telepon']) . '</a>'
                                    : '<span class="empty-val">Belum diisi</span>' ?>
                            </div>
                        </div>
                    </div>

                    <!-- Email — jadi link mailto: agar bisa langsung buka email -->
                    <div class="detail-row">
                        <div class="detail-icon"><i class="fa-regular fa-envelope"></i></div>
                        <div class="detail-content">
                            <div class="detail-label">Email</div>
                            <div class="detail-value">
                                <?= !empty($p['email'])
                                    ? '<a href="mailto:' . htmlspecialchars($p['email']) . '">' . htmlspecialchars($p['email']) . '</a>'
                                    : '<span class="empty-val">Belum diisi</span>' ?>
                            </div>
                        </div>
                    </div>

                    <!-- Keterangan — hanya tampil jika ada isinya -->
                    <?php if (!empty($p['keterangan'])): ?>
                    <div class="detail-row">
                        <div class="detail-icon"><i class="fa-solid fa-note-sticky"></i></div>
                        <div class="detail-content">
                            <div class="detail-label">Keterangan</div>
                            <div class="detail-value" style="color:#475569;line-height:1.6">
                                <?= nl2br(htmlspecialchars($p['keterangan'])) ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>
            </div>

            <!-- Kartu PIC — hanya tampil jika ada minimal salah satu data PIC terisi -->
            <?php if (!empty($p['pic_nama']) || !empty($p['pic_jabatan']) || !empty($p['pic_telepon'])): ?>
            <div class="info-card">
                <div class="ic-head">
                    <i class="fa-solid fa-user-tie"></i>
                    <span>PIC / Contact Person</span>
                </div>
                <div class="ic-body">

                    <?php if (!empty($p['pic_nama'])): ?>
                    <div class="detail-row">
                        <div class="detail-icon"><i class="fa-solid fa-user"></i></div>
                        <div class="detail-content">
                            <div class="detail-label">Nama</div>
                            <div class="detail-value" style="font-weight:700"><?= htmlspecialchars($p['pic_nama']) ?></div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($p['pic_jabatan'])): ?>
                    <div class="detail-row">
                        <div class="detail-icon"><i class="fa-solid fa-briefcase"></i></div>
                        <div class="detail-content">
                            <div class="detail-label">Jabatan</div>
                            <div class="detail-value"><?= htmlspecialchars($p['pic_jabatan']) ?></div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Nomor WA dibuatkan link wa.me — preg_replace hapus karakter non-digit -->
                    <?php if (!empty($p['pic_telepon'])): ?>
                    <div class="detail-row">
                        <div class="detail-icon"><i class="fa-brands fa-whatsapp"></i></div>
                        <div class="detail-content">
                            <div class="detail-label">WhatsApp / Telepon</div>
                            <div class="detail-value">
                                <a href="https://wa.me/<?= preg_replace('/\D/', '', $p['pic_telepon']) ?>" target="_blank" style="color:#1db954">
                                    <i class="fa-brands fa-whatsapp" style="margin-right:4px"></i><?= htmlspecialchars($p['pic_telepon']) ?>
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
            <?php endif; ?>

            <!-- Kartu Daftar Kontrak -->
            <div class="info-card">
                <div class="ic-head">
                    <i class="fa-solid fa-file-contract"></i>
                    <span>Daftar Kontrak (<?= count($kontrakList) ?>)</span>
                </div>
                <div style="overflow-x:auto">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>No Kontrak</th>
                            <th>UP3</th>
                            <th>Tgl Mulai</th>
                            <th>Tgl Selesai</th>
                            <th>Nilai</th>
                            <th>Status</th>
                            <?php if ($role === 'admin'): ?>
                            <th>Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($kontrakList)): ?>
                        <!-- Tampilkan pesan jika perusahaan belum punya kontrak -->
                        <tr>
                            <td colspan="<?= $role === 'admin' ? 7 : 6 ?>" class="tbl-empty">
                                <i class="fa-solid fa-folder-open" style="font-size:20px;display:block;margin-bottom:8px"></i>
                                Belum ada kontrak untuk perusahaan ini
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($kontrakList as $k):
                            // Tentukan warna badge status
                            $st   = $k['status'] ?? '';
                            $cls  = $st === 'Aktif' ? 'bg-green' : ($st === 'Berakhir' ? 'bg-red' : 'bg-yellow');
                            $sisa = (int)($k['sisa_hari'] ?? 9999);
                        ?>
                        <tr>
                            <td style="font-family:'Sora',sans-serif;font-weight:700;font-size:12px;color:var(--blue-dark)">
                                <?= htmlspecialchars($k['nomor_kontrak']) ?>
                            </td>
                            <td style="font-size:12px"><?= htmlspecialchars($k['up3'] ?? '-') ?></td>
                            <td style="font-size:12px;white-space:nowrap">
                                <?= !empty($k['tanggal_mulai']) ? date('d/m/Y', strtotime($k['tanggal_mulai'])) : '-' ?>
                            </td>
                            <td>
                                <div style="font-size:12px;white-space:nowrap">
                                    <?= !empty($k['tanggal_selesai']) ? date('d/m/Y', strtotime($k['tanggal_selesai'])) : '-' ?>
                                </div>
                                <!-- Label peringatan jika kontrak aktif dan akan berakhir dalam 30 hari -->
                                <?php if ($st === 'Aktif' && $sisa >= 0 && $sisa <= 30): ?>
                                <div style="font-size:10.5px;color:#d97706;display:flex;align-items:center;gap:3px;margin-top:2px">
                                    <i class="fa-regular fa-clock"></i>
                                    <?= $sisa === 0 ? 'Hari ini' : 'Sisa ' . $sisa . ' hari' ?>
                                </div>
                                <?php endif; ?>
                            </td>
                            <td style="font-weight:700;font-size:12px;white-space:nowrap">
                                Rp <?= number_format((float)($k['nilai_kontrak'] ?? 0), 0, ',', '.') ?>
                            </td>
                            <td>
                                <span class="badge <?= $cls ?>">
                                    <span class="badge-dot"></span><?= htmlspecialchars($st) ?>
                                </span>
                            </td>
                            <!-- Tombol lihat detail kontrak — hanya admin -->
                            <?php if ($role === 'admin'): ?>
                            <td>
                                <a href="kontrak_detail.php?id=<?= $k['id'] ?>"
                                   style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;background:#e8f2fc;color:var(--blue-mid);border-radius:7px;font-size:12px;text-decoration:none">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>

        <!-- ── KOLOM KANAN: Sidebar ── -->
        <div>

            <!-- Kartu Informasi Sistem -->
            <div class="sidebar-card">
                <div class="sc-head">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>Informasi Sistem</span>
                </div>
                <div class="sc-body">
                    <!-- str_pad: ID jadi 4 digit, contoh 7 → #0007 -->
                    <div class="meta-row">
                        <span class="meta-label">ID Perusahaan</span>
                        <span class="meta-value">#<?= str_pad($p['id'], 4, '0', STR_PAD_LEFT) ?></span>
                    </div>
                    <div class="meta-row">
                        <span class="meta-label">Tanggal Daftar</span>
                        <span class="meta-value"><?= !empty($p['created_at']) ? date('d/m/Y', strtotime($p['created_at'])) : '-' ?></span>
                    </div>
                    <div class="meta-row">
                        <span class="meta-label">Total Kontrak</span>
                        <span class="meta-value"><?= (int)$p['jumlah_kontrak'] ?> kontrak</span>
                    </div>
                    <div class="meta-row">
                        <span class="meta-label">Kontrak Aktif</span>
                        <span class="meta-value" style="color:#1db954"><?= (int)$p['kontrak_aktif'] ?></span>
                    </div>
                    <div class="meta-row">
                        <span class="meta-label">Kontrak Berakhir</span>
                        <span class="meta-value" style="color:#e53935"><?= (int)$p['kontrak_berakhir'] ?></span>
                    </div>
                    <div class="meta-row">
                        <span class="meta-label">Total Nilai</span>
                        <span class="meta-value" style="color:#7c3aed;font-size:12px"><?= fRp((float)($p['total_nilai'] ?? 0)) ?></span>
                    </div>
                </div>
            </div>

            <!-- Kartu Aksi Cepat — hanya admin -->
            <?php if ($role === 'admin'): ?>
            <div class="sidebar-card">
                <div class="sc-head">
                    <i class="fa-solid fa-bolt"></i>
                    <span>Aksi Cepat</span>
                </div>
                <div class="sc-body">
                    <div class="quick-btn">
                        <a href="perusahaan_edit.php?id=<?= $id ?>" class="qb qb-edit">
                            <i class="fa-solid fa-pen"></i> Edit Data Perusahaan
                        </a>

                        <!-- Tombol hapus hanya aktif jika belum ada kontrak terkait -->
                        <?php if ((int)$p['jumlah_kontrak'] === 0): ?>
                        <a href="perusahaan_hapus.php?id=<?= $id ?>" class="qb qb-del"
                           onclick="return confirm('Yakin ingin menghapus perusahaan ini?')">
                            <i class="fa-solid fa-trash"></i> Hapus Perusahaan
                        </a>
                        <?php else: ?>
                        <!-- Jika masih ada kontrak, tampilkan kotak info "terkunci" -->
                        <div style="padding:10px 14px;border-radius:9px;background:#f0f4f9;font-size:12px;color:#64748b;display:flex;align-items:center;gap:7px">
                            <i class="fa-solid fa-lock" style="color:#94a3b8"></i>
                            Tidak bisa dihapus — masih ada kontrak terkait
                        </div>
                        <?php endif; ?>

                        <a href="perusahaan.php" class="qb qb-back">
                            <i class="fa-solid fa-list"></i> Kembali ke Daftar
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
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
</body>
</html>