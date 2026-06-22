<?php
/**
 * users.php
 * Halaman kelola user — admin bisa menyetujui pendaftaran user baru
 * (mengaktifkan akun) atau menghapus/menolak akun.
 * Hanya bisa diakses oleh admin.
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

// Proteksi halaman: hanya admin yang boleh mengakses kelola user
if ($role !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

// Ambil koneksi database
require_once 'config/db.php';

// Hitung jumlah user pending (Nonaktif) untuk badge notifikasi & KPI
$userPending = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'Nonaktif'")->fetchColumn();
$totalUser   = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/jpeg" href="img/logo-pln.jpg">
<title>Kelola User — PLN UID S2JB</title>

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
    --blue:      #005baa;
    --blue-dark: #003d7a;
    --blue-mid:  #0077c0;
    --cyan:      #00aadc;
    --gold:      #fff200;
    --bg:        #f0f4f9;
    --card:      #ffffff;
    --border:    #dde3ed;
    --r:         12px;
    --sh:        0 2px 16px rgba(0,60,120,.08);
    --sh-lg:     0 8px 40px rgba(0,60,120,.13);
    --nav-h:     62px;
}

/* Reset bawaan browser */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

/* Gaya dasar halaman */
body { font-family:'Plus Jakarta Sans',sans-serif; background:var(--bg); color:#0a0f1e; min-height:100vh; display:flex; flex-direction:column; }

/* ============================================================ */
/* NAVBAR */
/* ============================================================ */
.navbar { position:sticky; top:0; z-index:200; height:var(--nav-h); background:var(--blue); display:flex; align-items:center; padding:0 28px; gap:0; box-shadow:0 2px 16px rgba(0,40,100,.25); }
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
.nav-avatar { width:36px; height:36px; border-radius:50%; background:var(--gold); display:flex; align-items:center; justify-content:center; color:var(--blue-dark); font-weight:800; font-size:14px; cursor:pointer; text-decoration:none; }
.hamburger { display:none; background:none; border:none; font-size:20px; cursor:pointer; color:#fff; padding:4px 8px; margin-right:8px; }

/* ============================================================ */
/* PAGE HEADER */
/* ============================================================ */
.page-header { background:linear-gradient(135deg, var(--blue-dark) 0%, var(--blue) 60%, var(--blue-mid) 100%); padding:28px 32px 24px; }
.ph-eyebrow { display:inline-flex; align-items:center; gap:6px; background:rgba(245,166,35,.18); border:1px solid rgba(245,166,35,.4); color:var(--gold); font-size:10.5px; font-weight:700; letter-spacing:1px; text-transform:uppercase; padding:3px 11px; border-radius:20px; margin-bottom:10px; }
.ph-title { font-family:'Sora',sans-serif; font-size:26px; font-weight:800; color:#fff; margin-bottom:6px; }
.ph-sub   { font-size:13px; color:rgba(255,255,255,.65); }

/* ============================================================ */
/* PAGE BODY */
/* ============================================================ */
.page-body { flex:1; padding:24px 32px 40px; }

/* ============================================================ */
/* KPI CARDS */
/* ============================================================ */
.kpi-grid  { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:14px; margin-bottom:28px; }
.kpi-card  { background:var(--card); border:1px solid var(--border); border-radius:var(--r); box-shadow:var(--sh); padding:18px 20px; display:flex; flex-direction:column; gap:4px; }
.kpi-icon  { width:36px; height:36px; border-radius:9px; display:flex; align-items:center; justify-content:center; font-size:15px; margin-bottom:8px; }
.kpi-label { font-size:12px; color:#64748b; font-weight:500; }
.kpi-value { font-family:'Sora',sans-serif; font-size:28px; font-weight:800; line-height:1; }
.kpi-sub   { font-size:11px; color:#94a3b8; margin-top:2px; }

/* ============================================================ */
/* SECTION TITLE */
/* ============================================================ */
.section-title { font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:.8px; margin-bottom:14px; margin-top:28px; display:flex; align-items:center; gap:10px; }
.section-title::after { content:''; flex:1; height:1px; background:var(--border); }

/* ============================================================ */
/* CONTENT CARD */
/* ============================================================ */
.content-card { background:var(--card); border:1px solid var(--border); border-radius:var(--r); box-shadow:var(--sh); padding:24px; animation:fadeUp .35s ease both; }
.card-header-actions { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; gap:16px; flex-wrap:wrap; }

/* Kotak pencarian */
.search-box { position:relative; max-width:320px; width:100%; }
.search-box input { width:100%; padding:9px 14px 9px 38px; border-radius:8px; border:1px solid var(--border); font-size:13px; font-family:inherit; outline:none; transition:0.2s; }
.search-box input:focus { border-color:var(--blue-mid); box-shadow:0 0 0 3px rgba(0,119,192,0.1); }
.search-box i { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:#94a3b8; font-size:13px; }

/* ============================================================ */
/* BADGES — Role akses & status akun */
/* ============================================================ */
.badge { display:inline-flex; align-items:center; gap:5px; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:700; text-transform:uppercase; }
.badge-active  { background:#edfbf3; color:#1db954; } /* Status: Aktif */
.badge-pending { background:#fffbeb; color:#f59e0b; } /* Status: Nonaktif (menunggu persetujuan) */
.badge-admin   { background:#f0eeff; color:#7c3aed; } /* Role: Admin */
.badge-user    { background:#e8f2fc; color:#0077c0; } /* Role: User */

/* ============================================================ */
/* TABEL DATA USER */
/* ============================================================ */
.table-responsive { width:100%; overflow-x:auto; border:1px solid var(--border); border-radius:8px; }
.table-data { width:100%; border-collapse:collapse; font-size:13px; text-align:left; }
.table-data th { background:#f8fafc; color:#475569; font-weight:600; padding:12px 16px; border-bottom:1px solid var(--border); white-space:nowrap; }
.table-data td { padding:14px 16px; border-bottom:1px solid var(--border); color:#334155; }
.table-data tr:last-child td { border-bottom:none; }
.table-data tr:hover td { background:#f8fafc; }

/* ============================================================ */
/* TOMBOL AKSI DALAM TABEL (Terima / Tolak-Hapus) */
/* ============================================================ */
.actions-cell { display:flex; gap:6px; }
.btn-action { padding:6px 10px; border-radius:6px; display:inline-flex; align-items:center; justify-content:center; gap:5px; font-size:11.5px; font-weight:600; text-decoration:none; border:none; cursor:pointer; transition:0.15s; }
.btn-approve { background:#edfbf3; color:#1db954; border:1px solid rgba(29,185,84,0.3); }
.btn-approve:hover { background:#1db954; color:#fff; }
.btn-delete  { background:#fef2f2; color:#dc2626; }
.btn-delete:hover  { background:#dc2626; color:#fff; }

/* ============================================================ */
/* FOOTER */
/* ============================================================ */
.page-footer { background:var(--card); border-top:1px solid var(--border); padding:16px 28px; display:flex; align-items:center; justify-content:space-between; font-size:11.5px; color:#334155; margin-top:auto; }

/* ============================================================ */
/* MOBILE DRAWER */
/* ============================================================ */
.mobile-drawer  { display:none; position:fixed; inset:0; z-index:300; }
.drawer-overlay { position:absolute; inset:0; background:rgba(0,0,0,.5); }
.drawer-panel   { position:absolute; left:0; top:0; bottom:0; width:260px; background:#0a1628; padding:24px 16px; display:flex; flex-direction:column; gap:4px; overflow-y:auto; }
.drawer-link    { display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:9px; color:rgba(255,255,255,.65); text-decoration:none; font-size:13.5px; font-weight:500; transition:.18s; }
.drawer-link:hover, .drawer-link.active { background:rgba(0,170,220,.18); color:#fff; }
.drawer-close   { position:absolute; top:16px; right:16px; background:none; border:none; color:rgba(255,255,255,.5); font-size:20px; cursor:pointer; }

/* Animasi */
@keyframes fadeUp  { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }
@keyframes fadeIn  { from { opacity:0; } to { opacity:1; } }
@keyframes scaleUp { from { transform:scale(0.9); opacity:0; } to { transform:scale(1); opacity:1; } }

/* ============================================================ */
/* RESPONSIVE */
/* ============================================================ */
@media (max-width:900px) {
    .nav-links { display:none; }
    .hamburger { display:block; }
    .page-body { padding:16px; }
    .card-header-actions { flex-direction:column; align-items:flex-start; }
    .search-box { max-width:100%; }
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
        <span class="brand-logo-fallback" style="display:none">
            <i class="fa-solid fa-bolt"></i>
        </span>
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
        <!-- Halaman ini = Kelola User, link ini di-active -->
        <a href="users.php" class="nav-link active">
            <i class="fa-solid fa-users"></i> Kelola User
            <?php if ($userPending > 0): ?>
            <span class="nl-badge"><?= $userPending ?></span>
            <?php endif; ?>
        </a>
        <?php endif; ?>
    </div>
    <div class="navbar-right">
        <div class="nav-date">
            <i class="fa-regular fa-calendar" style="margin-right:5px"></i>
            <?= date('d M Y') ?>
        </div>
        <?php if ($userPending > 0): ?>
        <a href="users.php" class="nav-icon-btn" title="<?= $userPending ?> user menunggu persetujuan">
            <i class="fa-solid fa-bell"></i>
            <span class="notif-dot"></span>
        </a>
        <?php endif; ?>
        <a href="profile.php"    class="nav-avatar" title="Profil"><?= strtoupper(substr($nama, 0, 1)) ?></a>
        <a href="api/logout.php" class="nav-icon-btn" title="Logout">
            <i class="fa-solid fa-right-from-bracket"></i>
        </a>
    </div>
</nav>

<!-- ============================================================ -->
<!-- PAGE HEADER -->
<!-- ============================================================ -->
<div class="page-header">
    <div class="ph-eyebrow"><i class="fa-solid fa-users-gear"></i> Hak Akses</div>
    <h1 class="ph-title">Kelola User</h1>
    <p class="ph-sub">Otorisasi pendaftaran, persetujuan pengguna baru, dan manajemen akun sistem monitoring</p>
</div>

<!-- ============================================================ -->
<!-- KONTEN UTAMA -->
<!-- ============================================================ -->
<div class="page-body">
    <?php $msg = $_GET['msg'] ?? ''; ?>

    <!-- ============================================================ -->
    <!-- NOTIFIKASI HASIL AKSI -->
    <!-- Pesan ini muncul setelah redirect dari user_terima.php / user_hapus.php -->
    <!-- berdasarkan parameter ?msg= di URL -->
    <!-- ============================================================ -->
    <?php if ($msg === 'terima_ok'): ?>
    <div style="background:#edfbf3;border:1px solid #6ee7b7;border-radius:10px;padding:13px 18px;margin-bottom:20px;display:flex;align-items:center;gap:10px;font-size:13px;color:#14803c;font-weight:600">
        <i class="fa-solid fa-circle-check" style="font-size:16px"></i>
        Akun pengguna berhasil diaktifkan. User sekarang dapat login ke sistem.
    </div>

    <?php elseif ($msg === 'hapus_ok'): ?>
    <div style="background:#fdecea;border:1px solid #fca5a5;border-radius:10px;padding:13px 18px;margin-bottom:20px;display:flex;align-items:center;gap:10px;font-size:13px;color:#b91c1c;font-weight:600">
        <i class="fa-solid fa-trash-can" style="font-size:16px"></i>
        Akun pengguna berhasil dihapus dari sistem.
    </div>

    <?php elseif ($msg === 'cannot_self'): ?>
    <!-- Muncul jika admin mencoba menghapus akunnya sendiri -->
    <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:13px 18px;margin-bottom:20px;display:flex;align-items:center;gap:10px;font-size:13px;color:#b45309;font-weight:600">
        <i class="fa-solid fa-triangle-exclamation" style="font-size:16px"></i>
        Anda tidak dapat menghapus akun Anda sendiri.
    </div>

    <?php elseif ($msg === 'not_found'): ?>
    <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:13px 18px;margin-bottom:20px;display:flex;align-items:center;gap:10px;font-size:13px;color:#b45309;font-weight:600">
        <i class="fa-solid fa-triangle-exclamation" style="font-size:16px"></i>
        Akun pengguna tidak ditemukan.
    </div>
    <?php endif; ?>

    <!-- ── KPI Cards ── -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#f0eeff;color:#7c3aed"><i class="fa-solid fa-users"></i></div>
            <div class="kpi-label">Total Pengguna</div>
            <div class="kpi-value" style="color:#7c3aed"><?= $totalUser ?></div>
            <div class="kpi-sub">Seluruh tingkatan role</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#fffbeb;color:#f59e0b"><i class="fa-solid fa-user-clock"></i></div>
            <div class="kpi-label">Menunggu Persetujuan</div>
            <div class="kpi-value" style="color:#f59e0b"><?= $userPending ?></div>
            <div class="kpi-sub">Akun berstatus Nonaktif</div>
        </div>
    </div>

    <div class="section-title">
        <i class="fa-solid fa-user-check" style="color:var(--blue-mid)"></i> Manajemen Otorisasi Pengguna
    </div>

    <!-- ── Tabel Daftar User ── -->
    <div class="content-card">
        <div class="card-header-actions">
            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <!-- onkeyup = filter tabel saat mengetik (client-side, tanpa request server) -->
                <input type="text" id="searchUser" placeholder="Cari nama atau username..." onkeyup="filterUserTable()">
            </div>
        </div>

        <div class="table-responsive">
            <table class="table-data" id="userTable">
                <thead>
                    <tr>
                        <th style="width:50px">No</th>
                        <th>Nama Pengguna</th>
                        <th>Username</th>
                        <th>Role Akses</th>
                        <th>Status Akun</th>
                        <th style="width:180px;text-align:center">Tindakan / Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Ambil semua user, urutkan: yang Nonaktif (menunggu persetujuan)
                    // ditampilkan paling atas, sisanya diurutkan alfabetis
                    $stmt = $pdo->query("
                        SELECT id, username, nama, role, status
                        FROM users
                        ORDER BY CASE WHEN status = 'Nonaktif' THEN 1 ELSE 2 END, nama ASC
                    ");
                    $no = 1;

                    if ($stmt->rowCount() > 0):
                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)):
                            // Cek apakah baris ini adalah akun admin yang sedang login
                            // — dipakai untuk menyembunyikan tombol hapus pada akun sendiri
                            $isCurrentAdmin = ($row['username'] === $_SESSION['username']);
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><strong><?= htmlspecialchars($row['nama']) ?></strong></td>
                        <td><code style="background:#f1f5f9; padding:2px 6px; border-radius:4px; font-family:inherit; color:#0f172a;"><?= htmlspecialchars($row['username']) ?></code></td>

                        <!-- Badge role akses -->
                        <td>
                            <?php if ($row['role'] === 'admin'): ?>
                                <span class="badge badge-admin"><i class="fa-solid fa-user-shield"></i> Admin</span>
                            <?php else: ?>
                                <span class="badge badge-user"><i class="fa-solid fa-user"></i> User</span>
                            <?php endif; ?>
                        </td>

                        <!-- Badge status akun -->
                        <td>
                            <?php if ($row['status'] === 'Aktif'): ?>
                                <span class="badge badge-active"><i class="fa-solid fa-circle-check"></i> Aktif</span>
                            <?php else: ?>
                                <span class="badge badge-pending"><i class="fa-solid fa-circle-dot"></i> Nonaktif (Pending)</span>
                            <?php endif; ?>
                        </td>

                        <!-- Tombol aksi -->
                        <td style="text-align:center">
                            <div class="actions-cell" style="justify-content:center">

                                <!-- Tombol "Terima" hanya muncul untuk akun yang masih Nonaktif -->
                                <?php if ($row['status'] === 'Nonaktif'): ?>
                                    <button type="button" onclick="openApproveModal(<?= $row['id'] ?>, '<?= htmlspecialchars($row['nama']) ?>')" class="btn-action btn-approve" title="Setujui pendaftaran akun">
                                        <i class="fa-solid fa-check"></i> Terima
                                    </button>
                                <?php endif; ?>

                                <!-- Tombol hapus disembunyikan untuk akun admin yang sedang login sendiri -->
                                <?php if (!$isCurrentAdmin): ?>
                                    <button type="button" onclick="openDeleteUserModal(<?= $row['id'] ?>, '<?= htmlspecialchars($row['nama']) ?>')" class="btn-action btn-delete" title="Hapus Akun">
                                        <i class="fa-solid fa-trash-can"></i> Tolak/Hapus
                                    </button>
                                <?php else: ?>
                                    <span style="font-size:11px; color:#94a3b8; font-style:italic">Akun Anda</span>
                                <?php endif; ?>

                            </div>
                        </td>
                    </tr>
                    <?php
                        endwhile;
                    else:
                    ?>
                    <!-- Baris kosong jika tidak ada user sama sekali -->
                    <tr>
                        <td colspan="6" style="text-align:center;color:#94a3b8;padding:30px">
                            <i class="fa-solid fa-users-slash" style="font-size:24px;margin-bottom:8px;display:block"></i>
                            Data registrasi user tidak ditemukan.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- ============================================================ -->
<!-- MODAL KONFIRMASI AKTIFKAN AKUN (Terima)                       -->
<!-- ============================================================ -->
<div id="approveUserModal" style="position:fixed;inset:0;background:rgba(0,0,0,0.5);display:none;align-items:center;justify-content:center;z-index:9999;animation:fadeIn 0.2s ease-both">
    <div style="background:#ffffff;width:100%;max-width:420px;border-radius:12px;box-shadow:0 10px 25px rgba(0,0,0,0.2);overflow:hidden;padding:24px;text-align:center;animation:scaleUp 0.3s cubic-bezier(0.34,1.56,0.64,1) both">

        <!-- Ikon centang hijau -->
        <div style="width:60px;height:60px;background:#edfbf3;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px">
            <i class="fa-solid fa-circle-check" style="font-size:28px;color:#1db954"></i>
        </div>

        <h3 style="font-family:'Sora',sans-serif;font-size:18px;font-weight:700;color:#0a0f1e;margin-bottom:8px">Aktifkan Akun?</h3>
        <p style="font-size:13px;color:#64748b;line-height:1.5;margin-bottom:24px">
            Apakah Anda setuju untuk mengaktifkan akun <strong id="approveTargetName"></strong>?<br>
            Setelah diaktifkan, user tersebut dapat mengakses sistem.
        </p>

        <div style="display:flex;gap:10px">
            <button onclick="closeApproveModal()" style="flex:1;padding:10px 16px;background:#f1f5f9;color:#334155;border:none;border-radius:8px;font-size:13.5px;font-weight:600;cursor:pointer">
                Batal
            </button>
            <!-- href diisi oleh JavaScript dengan ID user yang dipilih -->
            <a id="approveConfirmBtn" href="#" style="flex:1;padding:10px 16px;background:#1db954;color:#ffffff;border:none;border-radius:8px;font-size:13.5px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block">
                Ya, Aktifkan
            </a>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL KONFIRMASI HAPUS/TOLAK AKUN                             -->
<!-- ============================================================ -->
<div id="deleteUserModal" style="position:fixed;inset:0;background:rgba(0,0,0,0.5);display:none;align-items:center;justify-content:center;z-index:9999;animation:fadeIn 0.2s ease-both">
    <div style="background:#ffffff;width:100%;max-width:420px;border-radius:12px;box-shadow:0 10px 25px rgba(0,0,0,0.2);overflow:hidden;padding:24px;text-align:center;animation:scaleUp 0.3s cubic-bezier(0.34,1.56,0.64,1) both">

        <!-- Ikon tanda tanya merah -->
        <div style="width:60px;height:60px;background:#fdecea;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px">
            <i class="fa-solid fa-circle-question" style="font-size:28px;color:#dc2626"></i>
        </div>

        <h3 style="font-family:'Sora',sans-serif;font-size:18px;font-weight:700;color:#0a0f1e;margin-bottom:8px">Hapus Akun Pengguna?</h3>
        <p style="font-size:13px;color:#64748b;line-height:1.5;margin-bottom:24px">
            Apakah Anda yakin ingin menghapus/menolak akun <strong id="deleteTargetName"></strong>?<br>
            Tindakan ini bersifat permanen dan tidak dapat dibatalkan.
        </p>

        <div style="display:flex;gap:10px">
            <button onclick="closeDeleteUserModal()" style="flex:1;padding:10px 16px;background:#f1f5f9;color:#334155;border:none;border-radius:8px;font-size:13.5px;font-weight:600;cursor:pointer">
                Batal
            </button>
            <!-- href diisi oleh JavaScript dengan ID user yang dipilih -->
            <a id="deleteConfirmBtn" href="#" style="flex:1;padding:10px 16px;background:#dc2626;color:#ffffff;border:none;border-radius:8px;font-size:13.5px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block">
                Ya, Hapus
            </a>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL ERROR FK — Muncul jika akun tidak bisa dihapus          -->
<!-- karena masih punya keterkaitan data lain di sistem            -->
<!-- ============================================================ -->
<?php if (isset($_GET['msg']) && $_GET['msg'] === 'fk_error'): ?>
<div id="errorModal" style="position:fixed;inset:0;background:rgba(0,0,0,0.5);display:flex;align-items:center;justify-content:center;z-index:9999;animation:fadeIn 0.2s ease-both">
    <div style="background:#ffffff;width:100%;max-width:420px;border-radius:12px;box-shadow:0 10px 25px rgba(0,0,0,0.2);overflow:hidden;padding:24px;text-align:center;animation:scaleUp 0.3s cubic-bezier(0.34,1.56,0.64,1) both">

        <div style="width:60px;height:60px;background:#fdecea;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px">
            <i class="fa-solid fa-triangle-exclamation" style="font-size:28px;color:#dc2626"></i>
        </div>

        <h3 style="font-family:'Sora',sans-serif;font-size:18px;font-weight:700;color:#0a0f1e;margin-bottom:8px">Gagal Menghapus</h3>
        <p style="font-size:13px;color:#64748b;line-height:1.5;margin-bottom:24px">
            Akun pengguna ini tidak dapat dihapus karena data log/aktivitasnya telah **terekam di dalam sistem kontrak**.
        </p>

        <button onclick="closeErrorModal()" style="width:100%;padding:10px 16px;background:#005baa;color:#ffffff;border:none;border-radius:8px;font-size:13.5px;font-weight:600;cursor:pointer">
            <i class="fa-solid fa-arrow-left" style="margin-right:6px"></i> Kembali
        </button>
    </div>
</div>
<?php endif; ?>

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
                <div style="color:rgba(255,255,255,.45);font-size:11px"><?= htmlspecialchars($role) ?></div>
            </div>
        </div>
        <a href="dashboard.php"  class="drawer-link"><i class="fa-solid fa-gauge-high"    style="width:18px"></i> Dashboard</a>
        <a href="monitoring.php" class="drawer-link"><i class="fa-solid fa-file-contract" style="width:18px"></i> Monitoring Kontrak</a>
        <a href="diagram.php"    class="drawer-link"><i class="fa-solid fa-chart-pie"     style="width:18px"></i> Diagram &amp; Statistik</a>
        <a href="about.php"      class="drawer-link"><i class="fa-solid fa-circle-info"   style="width:18px"></i> About</a>
        <?php if ($role === 'admin'): ?>
        <div style="height:1px;background:rgba(255,255,255,.08);margin:10px 0"></div>
        <a href="perusahaan.php" class="drawer-link"><i class="fa-solid fa-building" style="width:18px"></i> Perusahaan</a>
        <a href="users.php"      class="drawer-link active"><i class="fa-solid fa-users" style="width:18px"></i> Kelola User</a>
        <?php endif; ?>
        <div style="height:1px;background:rgba(255,255,255,.08);margin:10px 0"></div>
        <a href="profile.php"    class="drawer-link"><i class="fa-solid fa-user-circle"         style="width:18px"></i> Profil Saya</a>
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

// ── Filter tabel user berdasarkan nama/username ──
function filterUserTable() {
    const filter = document.getElementById('searchUser').value.toUpperCase();
    const rows   = document.getElementById('userTable').getElementsByTagName('tr');

    for (let i = 1; i < rows.length; i++) { // mulai dari 1, lewati header
        const tds   = rows[i].getElementsByTagName('td');
        let   match = false;

        if (tds[1] && tds[2]) {
            const nama     = tds[1].textContent || tds[1].innerText;
            const username = tds[2].textContent || tds[2].innerText;
            if (nama.toUpperCase().includes(filter) || username.toUpperCase().includes(filter)) {
                match = true;
            }
        }

        rows[i].style.display = match ? '' : 'none';
    }
}

// ── Modal konfirmasi: Aktifkan/Terima akun ──
function openApproveModal(id, name) {
    const modal      = document.getElementById('approveUserModal');
    const targetSpan = document.getElementById('approveTargetName');
    const confirmBtn = document.getElementById('approveConfirmBtn');

    targetSpan.textContent = `"${name}"`;
    confirmBtn.href = `user_terima.php?id=${id}`;

    modal.style.display = 'flex';
}
function closeApproveModal() {
    document.getElementById('approveUserModal').style.display = 'none';
}

// ── Modal konfirmasi: Hapus/Tolak akun ──
function openDeleteUserModal(id, name) {
    const modal      = document.getElementById('deleteUserModal');
    const targetSpan = document.getElementById('deleteTargetName');
    const confirmBtn = document.getElementById('deleteConfirmBtn');

    targetSpan.textContent = `"${name}"`;
    confirmBtn.href = `user_hapus.php?id=${id}`;

    modal.style.display = 'flex';
}
function closeDeleteUserModal() {
    document.getElementById('deleteUserModal').style.display = 'none';
}

// ── Tutup modal error FK ──
function closeErrorModal() {
    const modal = document.getElementById('errorModal');
    if (modal) modal.style.display = 'none';

    // Bersihkan ?msg=fk_error dari URL agar tidak muncul lagi saat refresh
    const cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
    window.history.replaceState({ path: cleanUrl }, '', cleanUrl);
}
</script>
</body>
</html>