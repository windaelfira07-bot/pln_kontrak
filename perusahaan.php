<?php
/**
 * perusahaan.php
 * Halaman daftar semua perusahaan/vendor yang terdaftar.
 * Admin bisa tambah, edit, hapus. User hanya bisa melihat.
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

// Hitung user pending untuk badge notifikasi admin di navbar
$userPending = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'Nonaktif'")->fetchColumn();

// Hitung total perusahaan untuk kartu KPI
$totalPerusahaan = $pdo->query("SELECT COUNT(*) FROM perusahaan")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/jpeg" href="img/logo-pln.jpg">
<title>Data Perusahaan — PLN UID S2JB</title>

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
.notif-dot  { position:absolute; top:6px; right:6px; width:7px; height:7px; background:var(--gold); border-radius:50%; border:1.5px solid var(--blue); }
.nav-avatar { width:36px; height:36px; border-radius:50%; background:var(--gold); display:flex; align-items:center; justify-content:center; color:var(--blue-dark); font-weight:800; font-size:14px; cursor:pointer; text-decoration:none; }
.hamburger  { display:none; background:none; border:none; font-size:20px; cursor:pointer; color:#fff; padding:4px 8px; margin-right:8px; }

/* ============================================================ */
/* PAGE HEADER */
/* ============================================================ */
.page-header { background:linear-gradient(135deg, var(--blue-dark) 0%, var(--blue) 60%, var(--blue-mid) 100%); padding:28px 32px 24px; }
.ph-eyebrow  { display:inline-flex; align-items:center; gap:6px; background:rgba(245,166,35,.18); border:1px solid rgba(245,166,35,.4); color:var(--gold); font-size:10.5px; font-weight:700; letter-spacing:1px; text-transform:uppercase; padding:3px 11px; border-radius:20px; margin-bottom:10px; }
.ph-title    { font-family:'Sora',sans-serif; font-size:26px; font-weight:800; color:#fff; margin-bottom:6px; }
.ph-sub      { font-size:13px; color:rgba(255,255,255,.65); }

/* ============================================================ */
/* PAGE BODY */
/* ============================================================ */
.page-body { flex:1; padding:24px 32px 40px; }

/* ============================================================ */
/* KPI CARDS — Kartu angka statistik */
/* ============================================================ */
.kpi-grid  { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:14px; margin-bottom:28px; }
.kpi-card  { background:var(--card); border:1px solid var(--border); border-radius:var(--r); box-shadow:var(--sh); padding:18px 20px; display:flex; flex-direction:column; gap:4px; }
.kpi-icon  { width:36px; height:36px; border-radius:9px; display:flex; align-items:center; justify-content:center; font-size:15px; margin-bottom:8px; }
.kpi-label { font-size:12px; color:#64748b; font-weight:500; }
.kpi-value { font-family:'Sora',sans-serif; font-size:28px; font-weight:800; line-height:1; }
.kpi-sub   { font-size:11px; color:#94a3b8; margin-top:2px; }

/* ============================================================ */
/* SECTION TITLE — Judul bagian dengan garis di kanan */
/* ============================================================ */
.section-title { font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:.8px; margin-bottom:14px; margin-top:28px; display:flex; align-items:center; gap:10px; }
.section-title::after { content:''; flex:1; height:1px; background:var(--border); }

/* ============================================================ */
/* CONTENT CARD — Kartu utama berisi tabel */
/* ============================================================ */
.content-card { background:var(--card); border:1px solid var(--border); border-radius:var(--r); box-shadow:var(--sh); padding:24px; animation:fadeUp .35s ease both; }

/* Bar di atas tabel: search + tombol tambah */
.card-header-actions { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; gap:16px; flex-wrap:wrap; }

/* Kotak pencarian dengan ikon */
.search-box { position:relative; max-width:320px; width:100%; }
.search-box input { width:100%; padding:9px 14px 9px 38px; border-radius:8px; border:1px solid var(--border); font-size:13px; font-family:inherit; outline:none; transition:0.2s; }
.search-box input:focus { border-color:var(--blue-mid); box-shadow:0 0 0 3px rgba(0,119,192,0.1); }
.search-box i { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:#94a3b8; font-size:13px; }

/* Tombol tambah perusahaan */
.btn-add { background:var(--blue); color:#fff; padding:9px 16px; border-radius:8px; font-size:13px; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:8px; border:none; cursor:pointer; transition:0.18s; }
.btn-add:hover { background:var(--blue-dark); }

/* ============================================================ */
/* TABEL DATA PERUSAHAAN */
/* ============================================================ */
.table-responsive { width:100%; overflow-x:auto; border:1px solid var(--border); border-radius:8px; }
.table-data { width:100%; border-collapse:collapse; font-size:13px; text-align:left; }
.table-data th { background:#f8fafc; color:#475569; font-weight:600; padding:12px 16px; border-bottom:1px solid var(--border); white-space:nowrap; }
.table-data td { padding:14px 16px; border-bottom:1px solid var(--border); color:#334155; }
.table-data tr:last-child td { border-bottom:none; }
.table-data tr:hover td { background:#f8fafc; }

/* Tombol aksi per baris (detail/edit/hapus) */
.actions-cell { display:flex; gap:6px; }
.btn-action   { width:28px; height:28px; border-radius:6px; display:flex; align-items:center; justify-content:center; font-size:12px; text-decoration:none; border:none; cursor:pointer; transition:0.15s; }
.btn-edit   { background:#eff6ff; color:#2563eb; } .btn-edit:hover   { background:#dbeafe; }
.btn-delete { background:#fef2f2; color:#dc2626; } .btn-delete:hover { background:#fee2e2; }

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
        <!-- Halaman ini = Perusahaan, link ini di-active -->
        <a href="perusahaan.php" class="nav-link active"><i class="fa-solid fa-building"></i> Perusahaan</a>
        <a href="users.php" class="nav-link">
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
        <?php if ($role === 'admin' && $userPending > 0): ?>
        <a href="users.php" class="nav-icon-btn" title="<?= $userPending ?> user menunggu">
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
    <div class="ph-eyebrow"><i class="fa-solid fa-building"></i> Vendor Mitra</div>
    <h1 class="ph-title">Data Perusahaan</h1>
    <p class="ph-sub">Manajemen data perusahaan / vendor penyedia barang partner PLN UID S2JB</p>
</div>

<!-- ============================================================ -->
<!-- KONTEN UTAMA -->
<!-- ============================================================ -->
<div class="page-body">

    <!-- KPI Cards — angka kedua diisi oleh JavaScript via API -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#e8f2fc;color:#0077c0"><i class="fa-solid fa-building"></i></div>
            <div class="kpi-label">Total Perusahaan Mitra</div>
            <div class="kpi-value" style="color:#005baa"><?= $totalPerusahaan ?></div>
            <div class="kpi-sub">Terdaftar sistem</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#edfbf3;color:#1db954"><i class="fa-solid fa-handshake"></i></div>
            <div class="kpi-label">Mitra Aktif Berkontrak</div>
            <!-- Nilai diisi oleh JavaScript, awalnya menampilkan tanda loading "—" -->
            <div class="kpi-value" style="color:#1db954" id="kpi-mitra-aktif">—</div>
            <div class="kpi-sub">Memiliki kontrak aktif</div>
        </div>
    </div>

    <!-- Judul bagian tabel -->
    <div class="section-title">
        <i class="fa-solid fa-list" style="color:var(--blue-mid)"></i> Daftar Perusahaan / Vendor
    </div>

    <!-- Kartu tabel perusahaan -->
    <div class="content-card">

        <!-- Bar atas: pencarian (kiri) + tombol tambah (kanan) -->
        <div class="card-header-actions">
            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <!-- onkeyup = filter tabel setiap kali ada ketikan, tanpa request ke server -->
                <input type="text" id="searchCompany"
                       placeholder="Cari nama perusahaan atau NPWP..."
                       onkeyup="filterTable()">
            </div>
            <!-- Tombol tambah hanya untuk admin -->
            <?php if ($role === 'admin'): ?>
            <a href="perusahaan_tambah.php" class="btn-add">
                <i class="fa-solid fa-plus"></i> Tambah Perusahaan
            </a>
            <?php endif; ?>
        </div>

        <!-- Tabel data perusahaan -->
        <div class="table-responsive">
            <table class="table-data" id="companyTable">
                <thead>
                    <tr>
                        <th style="width:50px">No</th>
                        <th>Nama Perusahaan</th>
                        <th>NPWP</th>
                        <th>Alamat</th>
                        <th>No. Telepon / Kontak</th>
                        <th>Email</th>
                        <?php if ($role === 'admin'): ?>
                        <th style="width:100px;text-align:center">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Ambil semua perusahaan dari database, diurutkan alfabetis
                    $stmt = $pdo->query("SELECT * FROM perusahaan ORDER BY nama ASC");
                    $no   = 1;

                    if ($stmt->rowCount() > 0):
                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)):
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><strong><?= htmlspecialchars($row['nama']) ?></strong></td>
                        <td><?= htmlspecialchars($row['npwp']    ?? '-') ?></td>
                        <td><?= htmlspecialchars($row['alamat']  ?? '-') ?></td>
                        <td><?= htmlspecialchars($row['telepon'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($row['email']   ?? '-') ?></td>
                        <!-- Tombol aksi hanya untuk admin -->
                        <?php if ($role === 'admin'): ?>
                        <td>
                            <div class="actions-cell">
                                <a href="perusahaan_detail.php?id=<?= $row['id'] ?>"
                                   class="btn-action" style="background:#e8f2fc;color:#0077c0" title="Lihat Detail">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                                <a href="perusahaan_edit.php?id=<?= $row['id'] ?>"
                                   class="btn-action btn-edit" title="Edit Data">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>
                                <!-- Tombol hapus membuka modal konfirmasi, bukan langsung hapus -->
                                <button type="button"
                                        onclick="confirmDeleteCompany(<?= $row['id'] ?>, '<?= htmlspecialchars($row['nama']) ?>')"
                                        class="btn-action btn-delete" title="Hapus">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </div>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php
                        endwhile;
                    else:
                    ?>
                    <!-- Baris kosong jika belum ada data -->
                    <tr>
                        <td colspan="<?= $role === 'admin' ? 7 : 6 ?>"
                            style="text-align:center;color:#94a3b8;padding:30px">
                            <i class="fa-solid fa-folder-open" style="font-size:24px;margin-bottom:8px;display:block"></i>
                            Belum ada data perusahaan terdaftar.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL KONFIRMASI HAPUS PERUSAHAAN                            -->
<!-- Tampil saat tombol trash diklik — lebih aman dari confirm()  -->
<!-- ============================================================ -->
<div id="deleteCompanyModal"
     style="position:fixed;inset:0;background:rgba(0,0,0,0.5);display:none;align-items:center;justify-content:center;z-index:9999;animation:fadeIn 0.2s ease-both">
    <div style="background:#ffffff;width:100%;max-width:420px;border-radius:12px;box-shadow:0 10px 25px rgba(0,0,0,0.2);padding:24px;text-align:center;animation:scaleUp 0.3s cubic-bezier(0.34,1.56,0.64,1) both">

        <!-- Ikon peringatan kuning -->
        <div style="width:60px;height:60px;background:#fffbeb;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px">
            <i class="fa-solid fa-circle-question" style="font-size:28px;color:var(--warning)"></i>
        </div>

        <h3 style="font-family:'Sora',sans-serif;font-size:18px;font-weight:700;color:#0a0f1e;margin-bottom:8px">Hapus Perusahaan?</h3>
        <p style="font-size:13px;color:#64748b;line-height:1.5;margin-bottom:24px">
            Apakah Anda yakin ingin menghapus data perusahaan
            <!-- Nama perusahaan diisi oleh JavaScript -->
            <strong id="modalTargetCompanyName"></strong>?<br>
            Tindakan ini mungkin memengaruhi data kontrak terkait.
        </p>

        <div style="display:flex;gap:10px">
            <button onclick="closeDeleteCompanyModal()"
                    style="flex:1;padding:10px 16px;background:#f1f5f9;color:#334155;border:none;border-radius:8px;font-size:13.5px;font-weight:600;cursor:pointer">
                Batal
            </button>
            <!-- href diisi oleh JavaScript saat tombol hapus diklik -->
            <a id="modalConfirmCompanyBtn" href="#"
               style="flex:1;padding:10px 16px;background:#dc2626;color:#ffffff;border:none;border-radius:8px;font-size:13.5px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block">
                Ya, Hapus
            </a>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL ERROR FK — Muncul jika perusahaan tidak bisa dihapus   -->
<!-- karena masih punya kontrak aktif (Foreign Key error)         -->
<!-- Ditampilkan via ?msg=fk_error di URL dari perusahaan_hapus.php -->
<!-- ============================================================ -->
<?php if (isset($_GET['msg']) && $_GET['msg'] === 'fk_error'): ?>
<div id="errorModal"
     style="position:fixed;inset:0;background:rgba(0,0,0,0.5);display:flex;align-items:center;justify-content:center;z-index:9999;animation:fadeIn 0.2s ease-both">
    <div style="background:#ffffff;width:100%;max-width:420px;border-radius:12px;box-shadow:0 10px 25px rgba(0,0,0,0.2);padding:24px;text-align:center;animation:scaleUp 0.3s cubic-bezier(0.34,1.56,0.64,1) both">

        <!-- Ikon error merah -->
        <div style="width:60px;height:60px;background:#fdecea;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px">
            <i class="fa-solid fa-triangle-exclamation" style="font-size:28px;color:#dc2626"></i>
        </div>

        <h3 style="font-family:'Sora',sans-serif;font-size:18px;font-weight:700;color:#0a0f1e;margin-bottom:8px">Gagal Menghapus</h3>
        <p style="font-size:13px;color:#64748b;line-height:1.5;margin-bottom:24px">
            Perusahaan ini tidak dapat dihapus karena masih memiliki dokumen kontrak AKTIF yang terikat di dalam sistem.
        </p>

        <!-- Tombol tutup — juga membersihkan ?msg=fk_error dari URL -->
        <button onclick="closeErrorModal()"
                style="width:100%;padding:10px 16px;background:#005baa;color:#ffffff;border:none;border-radius:8px;font-size:13.5px;font-weight:600;cursor:pointer">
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
        <a href="perusahaan.php" class="drawer-link active"><i class="fa-solid fa-building" style="width:18px"></i> Perusahaan</a>
        <a href="users.php"      class="drawer-link"><i class="fa-solid fa-users"           style="width:18px"></i> Kelola User</a>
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

// ── Filter tabel berdasarkan pencarian ──
// Berjalan di sisi browser tanpa request ke server
// Menyembunyikan baris yang tidak cocok dengan kata kunci
function filterTable() {
    const filter = document.getElementById('searchCompany').value.toUpperCase();
    const rows   = document.getElementById('companyTable').getElementsByTagName('tr');

    for (let i = 1; i < rows.length; i++) { // Mulai dari 1 agar header tidak ikut dicek
        const tds    = rows[i].getElementsByTagName('td');
        let   match  = false;

        if (tds[1] && tds[2]) {
            // Cari di kolom nama (index 1) dan NPWP (index 2)
            const nama = tds[1].textContent || tds[1].innerText;
            const npwp = tds[2].textContent || tds[2].innerText;
            if (nama.toUpperCase().includes(filter) || npwp.toUpperCase().includes(filter)) {
                match = true;
            }
        }

        rows[i].style.display = match ? '' : 'none';
    }
}

// ── Ambil jumlah vendor aktif dari API statistik ──
// Dijalankan saat halaman selesai dimuat
async function loadCompanyStats() {
    try {
        const res = await fetch('api/statistik.php');
        if (res.ok) {
            const d = await res.json();
            // per_vendor berisi array vendor yang punya kontrak
            if (d.per_vendor) {
                document.getElementById('kpi-mitra-aktif').textContent = d.per_vendor.length + ' Vendor';
            }
        }
    } catch (e) {
        // Jika gagal, tetap tampilkan tanda "—" tanpa error di layar
        document.getElementById('kpi-mitra-aktif').textContent = '—';
    }
}

// ── Modal konfirmasi hapus perusahaan ──
function confirmDeleteCompany(id, name) {
    const modal      = document.getElementById('deleteCompanyModal');
    const targetSpan = document.getElementById('modalTargetCompanyName');
    const confirmBtn = document.getElementById('modalConfirmCompanyBtn');

    // Tampilkan nama perusahaan yang akan dihapus di dalam teks modal
    targetSpan.textContent = `"${name}"`;

    // Set URL tombol Ya Hapus ke perusahaan_hapus.php dengan ID yang benar
    confirmBtn.href = `perusahaan_hapus.php?id=${id}`;

    modal.style.display = 'flex'; // Tampilkan modal
}

function closeDeleteCompanyModal() {
    document.getElementById('deleteCompanyModal').style.display = 'none';
}

// ── Tutup modal error FK ──
function closeErrorModal() {
    const modal = document.getElementById('errorModal');
    if (modal) modal.style.display = 'none';

    // Bersihkan ?msg=fk_error dari URL agar tidak muncul lagi saat refresh
    const cleanUrl = window.location.protocol + '//' + window.location.host + window.location.pathname;
    window.history.replaceState({ path: cleanUrl }, '', cleanUrl);
}

// Jalankan saat halaman dimuat
loadCompanyStats();
</script>
</body>
</html>