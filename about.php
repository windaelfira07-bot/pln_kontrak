<?php
/**
 * about.php
 * Halaman informasi sistem — menampilkan deskripsi, fitur utama, dan disclaimer.
 */

// Mulai session untuk mengecek apakah user sudah login
session_start();

// Jika belum login, paksa balik ke halaman login
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Ambil data user dari session untuk ditampilkan di navbar
$nama = $_SESSION['user_nama'] ?? 'Admin';
$role = $_SESSION['user_role'] ?? 'user';

// Ambil koneksi database
require_once 'config/db.php';

// Hitung jumlah user yang belum diaktifkan (status Nonaktif)
// Angka ini ditampilkan sebagai badge notifikasi di navbar untuk admin
$userPending = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'Nonaktif'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/jpeg" href="img/logo-pln.jpg">
<title>About — PLN UID S2JB</title>

<!-- Font Google: Plus Jakarta Sans (teks umum) & Sora (judul) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">

<!-- Library ikon Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
/* ============================================================ */
/* VARIABEL GLOBAL — Warna, ukuran, dan shadow yang dipakai ulang */
/* ============================================================ */
:root {
    --blue:      #005baa; /* Biru utama PLN */
    --blue-dark: #003d7a; /* Biru gelap, untuk gradient & hover */
    --blue-mid:  #0077c0; /* Biru tengah */
    --gold:      #fff200; /* Kuning PLN */
    --bg:        #f0f4f9; /* Latar halaman */
    --card:      #ffffff; /* Latar kartu */
    --border:    #dde3ed; /* Warna garis tepi */
    --r:         12px;    /* Border radius standar */
    --sh:        0 2px 16px rgba(0,60,120,.08); /* Bayangan kartu */
    --nav-h:     62px;    /* Tinggi navbar */
}

/* Reset bawaan browser */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

/* Gaya dasar halaman — konten disusun vertikal */
body {
    font-family: 'Plus Jakarta Sans', sans-serif;
    background: var(--bg);
    color: #0a0f1e;
    min-height: 100vh;
    display: flex;
    flex-direction: column; /* Header, konten, footer tersusun atas-bawah */
}

/* ============================================================ */
/* NAVBAR — Selalu menempel di atas saat di-scroll */
/* ============================================================ */
.navbar {
    position: sticky; top: 0; z-index: 100000; /* Di atas semua elemen */
    height: var(--nav-h);
    background: var(--blue);
    display: flex; align-items: center;
    padding: 0 28px;
    box-shadow: 0 2px 16px rgba(0,40,100,.25);
}

/* Logo + nama sistem di kiri navbar */
.navbar-brand {
    display: flex; align-items: center; gap: 10px;
    text-decoration: none; flex-shrink: 0; margin-right: 32px;
}
.brand-logo { height: 36px; object-fit: contain; }

/* Fallback jika gambar logo gagal dimuat */
.brand-logo-fallback {
    width: 36px; height: 36px; background: rgba(255,255,255,.2);
    border-radius: 8px; display: flex; align-items: center;
    justify-content: center; color: var(--gold); font-size: 16px;
}

.brand-name { display: flex; flex-direction: column; line-height: 1.2; }
.brand-name strong { font-family:'Sora',sans-serif; font-size:14px; font-weight:800; color:#fff; }
.brand-name small  { font-size:10px; color:rgba(255,255,255,.65); font-weight:500; }

/* Daftar link navigasi di tengah navbar */
.nav-links { display: flex; align-items: center; gap: 2px; flex: 1; }
.nav-link {
    display: flex; align-items: center; gap: 7px;
    padding: 8px 14px; border-radius: 9px;
    font-size: 13px; font-weight: 600;
    color: rgba(255,255,255,.75); text-decoration: none;
    transition: .18s; white-space: nowrap;
}
.nav-link:hover  { background: rgba(255,255,255,.15); color: #fff; }
.nav-link.active { background: rgba(255,255,255,.22); color: #fff; } /* Halaman yang sedang aktif */

/* Badge angka notifikasi di dalam link navbar */
.nav-link .nl-badge {
    background: var(--gold); color: #0a1628;
    font-size: 9.5px; font-weight: 700;
    padding: 1px 6px; border-radius: 20px;
}

/* Garis pemisah vertikal di antara link navbar */
.nav-divider { width:1px; height:24px; background:rgba(255,255,255,.2); margin:0 8px; }

/* Bagian kanan navbar: tanggal, notifikasi, avatar, logout */
.navbar-right { display:flex; align-items:center; gap:10px; margin-left:auto; }

/* Kotak tanggal di navbar */
.nav-date {
    font-size:12px; color:rgba(255,255,255,.8);
    background:rgba(255,255,255,.12); padding:6px 14px;
    border-radius:8px; font-weight:500;
}

/* Tombol ikon bulat (notifikasi & logout) */
.nav-icon-btn {
    width:36px; height:36px; border-radius:9px;
    border:1px solid rgba(255,255,255,.25); background:rgba(255,255,255,.12);
    display:flex; align-items:center; justify-content:center;
    cursor:pointer; color:rgba(255,255,255,.85); font-size:14px;
    transition:.18s; text-decoration:none; position:relative;
}
.nav-icon-btn:hover { background:rgba(255,255,255,.25); color:#fff; }

/* Titik kuning kecil penanda ada notifikasi baru */
.notif-dot {
    position:absolute; top:6px; right:6px; width:7px; height:7px;
    background:var(--gold); border-radius:50%; border:1.5px solid var(--blue);
}

/* Avatar bulat berisi inisial nama user */
.nav-avatar {
    width:36px; height:36px; border-radius:50%; background:var(--gold);
    display:flex; align-items:center; justify-content:center;
    color:var(--blue-dark); font-weight:800; font-size:14px;
    cursor:pointer; text-decoration:none;
}

/* Tombol hamburger — hanya muncul di layar kecil (HP) */
.hamburger {
    display:none; background:none; border:none;
    font-size:20px; cursor:pointer; color:#fff; padding:4px 8px; margin-right:8px;
}

/* ============================================================ */
/* PAGE HEADER — Banner biru di bawah navbar */
/* ============================================================ */
.page-header {
    background: linear-gradient(135deg, var(--blue-dark) 0%, var(--blue) 60%, var(--blue-mid) 100%);
    padding: 28px 32px 24px;
}

/* Label kecil di atas judul */
.ph-eyebrow {
    display: inline-flex; align-items: center; gap: 6px;
    background: rgba(245,166,35,.18);
    border: 1px solid rgba(245,166,35,.4);
    color: var(--gold); font-size: 10.5px; font-weight: 700;
    letter-spacing: 1px; text-transform: uppercase;
    padding: 3px 11px; border-radius: 20px; margin-bottom: 10px;
}
.ph-title { font-family: 'Sora', sans-serif; font-size: 26px; font-weight: 800; color: #fff; margin-bottom: 6px; }
.ph-sub   { font-size: 13px; color: rgba(255,255,255,.65); }

/* ============================================================ */
/* PAGE BODY — Area konten utama */
/* ============================================================ */
.page-body { flex: 1; padding: 32px; max-width: 1100px; width: 100%; margin: 0 auto; }

/* Judul bagian (section) dengan garis di kanannya */
.section-title {
    font-size: 11px; font-weight: 700; color: #64748b;
    text-transform: uppercase; letter-spacing: .8px;
    margin-bottom: 16px; margin-top: 36px;
    display: flex; align-items: center; gap: 10px;
}
.section-title:first-child { margin-top: 0; }
.section-title::after { content:''; flex:1; height:1px; background: var(--border); } /* Garis di kanan teks */
.section-title i { color: var(--blue-mid); }

/* ============================================================ */
/* KARTU INFO SISTEM — Logo + deskripsi + badge versi */
/* ============================================================ */
.system-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--r);
    box-shadow: var(--sh);
    padding: 28px 32px;
    display: flex; gap: 28px; align-items: flex-start;
}
.system-logo-wrap {
    flex-shrink: 0; /* Logo tidak menyusut */
    width: 80px; height: 80px;
    border-radius: 18px; background: transparent;
    overflow: hidden;
    display: flex; align-items: center; justify-content: center;
}
.system-logo-wrap img { width: 60px; height: 60px; object-fit: contain; border-radius: 10px; }
.system-info h2 { font-family: 'Sora', sans-serif; font-size: 20px; font-weight: 800; color: #0a0f1e; margin-bottom: 6px; }
.system-info p  { font-size: 13.5px; color: #475569; line-height: 1.7; margin-bottom: 14px; }

/* Badge versi (biru, hijau, gold) */
.version-badges { display: flex; gap: 8px; flex-wrap: wrap; }
.v-badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 12px; border-radius: 20px; font-size: 11.5px; font-weight: 700; }
.v-badge.blue  { background: #e8f2fc; color: #185FA5; }
.v-badge.green { background: #edfbf3; color: #14803c; }
.v-badge.gold  { background: #fffbeb; color: #b45309; }

/* ============================================================ */
/* GRID FITUR — Kartu-kartu fitur sistem */
/* ============================================================ */
.fitur-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); /* Otomatis 1-3 kolom sesuai lebar layar */
    gap: 14px;
}
.fitur-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--r);
    box-shadow: var(--sh);
    padding: 20px 22px;
    transition: .2s;
}
/* Efek naik sedikit saat di-hover */
.fitur-card:hover { box-shadow: 0 6px 28px rgba(0,60,120,.12); transform: translateY(-2px); }

/* Kotak ikon di atas setiap kartu fitur */
.fitur-icon { width: 42px; height: 42px; border-radius: 11px; display: flex; align-items: center; justify-content: center; font-size: 17px; margin-bottom: 12px; }
.fitur-title { font-size: 14px; font-weight: 700; color: #0a0f1e; margin-bottom: 6px; }
.fitur-desc  { font-size: 12.5px; color: #64748b; line-height: 1.6; }

/* ============================================================ */
/* FOOTER HALAMAN */
/* ============================================================ */
.page-footer {
    background: var(--card); border-top: 1px solid var(--border);
    padding: 16px 28px;
    display: flex; align-items: center; justify-content: space-between;
    font-size: 11.5px; color: #334155;
}

/* ============================================================ */
/* MOBILE DRAWER — Menu navigasi slide-in untuk layar kecil */
/* ============================================================ */
.mobile-drawer { display:none; position:fixed; inset:0; z-index:300; }
.drawer-overlay { position:absolute; inset:0; background:rgba(0,0,0,.5); } /* Overlay gelap di belakang panel */
.drawer-panel {
    position:absolute; left:0; top:0; bottom:0; width:260px;
    background:#0a1628; padding:24px 16px;
    display:flex; flex-direction:column; gap:4px; overflow-y:auto;
}
.drawer-link {
    display:flex; align-items:center; gap:10px; padding:10px 12px;
    border-radius:9px; color:rgba(255,255,255,.65);
    text-decoration:none; font-size:13.5px; font-weight:500; transition:.18s;
}
.drawer-link:hover, .drawer-link.active { background:rgba(0,170,220,.18); color:#fff; }
.drawer-close { position:absolute; top:16px; right:16px; background:none; border:none; color:rgba(255,255,255,.5); font-size:20px; cursor:pointer; }

/* Animasi muncul dari bawah untuk kartu */
@keyframes fadeUp {
    from { opacity:0; transform:translateY(12px); }
    to   { opacity:1; transform:translateY(0); }
}
.anim { animation: fadeUp .4s ease both; }

/* ============================================================ */
/* RESPONSIVE — Penyesuaian tampilan untuk HP */
/* ============================================================ */
@media (max-width:900px) {
    .nav-links { display:none; }   /* Sembunyikan navbar link, pakai drawer */
    .hamburger { display:block; }  /* Tampilkan tombol hamburger */
    .page-body { padding: 16px; }
    .system-card { flex-direction: column; } /* Logo & info tersusun atas-bawah */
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

    <!-- Logo & nama sistem, klik untuk ke dashboard -->
    <a href="dashboard.php" class="navbar-brand">
        <!-- Jika gambar gagal dimuat, tampilkan ikon bolt sebagai fallback -->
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
        <a href="dashboard.php"  class="nav-link"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
        <a href="monitoring.php" class="nav-link"><i class="fa-solid fa-file-contract"></i> Monitoring Kontrak</a>
        <a href="diagram.php"    class="nav-link"><i class="fa-solid fa-chart-pie"></i> Diagram &amp; Statistik</a>
        <a href="about.php"      class="nav-link active"><i class="fa-solid fa-circle-info"></i> About</a>

        <!-- Menu khusus admin saja -->
        <?php if ($role === 'admin'): ?>
        <div class="nav-divider"></div>
        <a href="perusahaan.php" class="nav-link"><i class="fa-solid fa-building"></i> Perusahaan</a>
        <a href="users.php" class="nav-link">
            <i class="fa-solid fa-users"></i> Kelola User
            <!-- Tampilkan badge jika ada user yang menunggu persetujuan -->
            <?php if ($userPending > 0): ?>
            <span class="nl-badge"><?= $userPending ?></span>
            <?php endif; ?>
        </a>
        <?php endif; ?>
    </div>

    <!-- Bagian kanan navbar -->
    <div class="navbar-right">

        <!-- Tampilkan tanggal hari ini -->
        <div class="nav-date">
            <i class="fa-regular fa-calendar" style="margin-right:5px"></i>
            <?= date('d M Y') ?>
        </div>

        <!-- Ikon lonceng notifikasi, hanya untuk admin yang punya user pending -->
        <?php if ($role === 'admin' && $userPending > 0): ?>
        <a href="users.php" class="nav-icon-btn" title="<?= $userPending ?> user menunggu">
            <i class="fa-solid fa-bell"></i>
            <span class="notif-dot"></span>
        </a>
        <?php endif; ?>

        <!-- Avatar inisial nama user, klik ke halaman profil -->
        <a href="profile.php" class="nav-avatar"><?= strtoupper(substr($nama, 0, 1)) ?></a>

        <!-- Tombol logout -->
        <a href="api/logout.php" class="nav-icon-btn" title="Logout">
            <i class="fa-solid fa-right-from-bracket"></i>
        </a>
    </div>
</nav>

<!-- ============================================================ -->
<!-- PAGE HEADER — Banner judul halaman -->
<!-- ============================================================ -->
<div class="page-header">
    <div class="ph-eyebrow"><i class="fa-solid fa-circle-info"></i> Tentang Sistem</div>
    <h1 class="ph-title">Tentang Sistem Monitoring Kontrak</h1>
    <p class="ph-sub">Informasi lengkap tentang sistem dan dokumentasi fitur untuk pengelolaan kontrak pengadaan PLN UID S2JB.</p>
</div>

<!-- ============================================================ -->
<!-- KONTEN UTAMA -->
<!-- ============================================================ -->
<div class="page-body">

    <!-- Kartu info sistem -->
    <div class="section-title"><i class="fa-solid fa-bolt"></i> Tentang Sistem</div>
    <div class="system-card anim">
        <div class="system-logo-wrap">
            <img src="img/logo-pln.jpg" alt="PLN Logo">
        </div>
        <div class="system-info">
            <h2>Sistem Monitoring Kontrak — PLN UID S2JB</h2>
            <p>
                Sistem ini dirancang untuk membantu Bidang Niaga PT PLN (Persero) UID Sumatera Selatan, Jambi &amp; Bengkulu
                dalam memantau, mengelola, dan menganalisis seluruh kontrak pengadaan barang secara terpusat,
                real-time, dan terstruktur. Dengan sistem ini, tim dapat mengetahui status kontrak, vendor terkait,
                nilai kontrak, dokumen pendukung, serta notifikasi kontrak yang mendekati masa berakhir — semua dalam satu platform.
            </p>
            <!-- Badge versi, status, dan tahun -->
            <div class="version-badges">
                <span class="v-badge blue"><i class="fa-solid fa-code-branch"></i> Versi 1.0.0</span>
                <span class="v-badge green"><i class="fa-solid fa-circle-check"></i> Stabil</span>
                <span class="v-badge gold"><i class="fa-solid fa-calendar"></i> <?= date('Y') ?></span>
            </div>
        </div>
    </div>

    <!-- Grid kartu fitur-fitur sistem -->
    <div class="section-title"><i class="fa-solid fa-star"></i> Fitur Utama</div>
    <div class="fitur-grid">

        <div class="fitur-card anim">
            <div class="fitur-icon" style="background:#e8f2fc;color:#0077c0">
                <i class="fa-solid fa-gauge-high"></i>
            </div>
            <div class="fitur-title">Dashboard Overview</div>
            <div class="fitur-desc">
                Menampilkan ringkasan data kontrak secara keseluruhan meliputi total kontrak, kontrak aktif,
                kontrak berakhir, dan kontrak yang segera berakhir dalam 30 hari. Dilengkapi grafik interaktif
                untuk mempermudah analisis cepat.
            </div>
        </div>

        <div class="fitur-card anim">
            <div class="fitur-icon" style="background:#f0eeff;color:#7c3aed">
                <i class="fa-solid fa-file-contract"></i>
            </div>
            <div class="fitur-title">Monitoring Kontrak</div>
            <div class="fitur-desc">
                Daftar lengkap seluruh kontrak dengan fitur pencarian, filter berdasarkan status, UP3, dan
                jenis barang/jasa. Setiap kontrak menampilkan nama vendor, nomor kontrak, tanggal, nilai,
                status, dan akses langsung ke dokumen kontrak.
            </div>
        </div>

        <div class="fitur-card anim">
            <div class="fitur-icon" style="background:#edfbf3;color:#1db954">
                <i class="fa-solid fa-chart-pie"></i>
            </div>
            <div class="fitur-title">Diagram &amp; Statistik</div>
            <div class="fitur-desc">
                Visualisasi data kontrak dalam bentuk grafik donut, bar chart, dan line chart. Menampilkan
                distribusi status, nilai per UP3, top vendor, distribusi jenis barang, dan tren
                kontrak yang akan berakhir 12 bulan ke depan.
            </div>
        </div>

        <div class="fitur-card anim">
            <div class="fitur-icon" style="background:#fffbeb;color:#f59e0b">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div class="fitur-title">Notifikasi Kontrak</div>
            <div class="fitur-desc">
                Sistem secara otomatis menandai kontrak yang akan berakhir dalam 7, 30, atau 60 hari
                dengan indikator warna kuning/oranye. Badge notifikasi juga muncul di navbar untuk
                user yang menunggu persetujuan (khusus admin).
            </div>
        </div>

        <div class="fitur-card anim">
            <div class="fitur-icon" style="background:#fdecea;color:#e53935">
                <i class="fa-solid fa-file-excel"></i>
            </div>
            <div class="fitur-title">Export Data</div>
            <div class="fitur-desc">
                Data kontrak dapat diekspor ke format Excel (.xlsx) langsung dari halaman Monitoring
                Kontrak. Filter yang sedang aktif (pencarian, status, UP3, jenis) juga akan ikut
                diterapkan pada hasil ekspor.
            </div>
        </div>

        <div class="fitur-card anim">
            <div class="fitur-icon" style="background:#f0f4f9;color:#005baa">
                <i class="fa-solid fa-users-gear"></i>
            </div>
            <div class="fitur-title">Manajemen User (Admin)</div>
            <div class="fitur-desc">
                Admin dapat mengelola akun pengguna termasuk memberi akses, menonaktifkan akun,
                dan menyetujui pendaftaran user baru. Terdapat dua level akses: <strong>Admin</strong>
                (akses penuh) dan <strong>User</strong> (hanya lihat).
            </div>
        </div>

    </div>

    <!-- Kotak disclaimer dengan garis biru di kiri -->
    <div style="margin-top:32px;padding:18px 22px;background:var(--card);border:1px solid var(--border);border-left:4px solid var(--blue-mid);border-radius:var(--r);box-shadow:var(--sh)">
        <div style="font-size:13px;font-weight:700;color:#0a0f1e;margin-bottom:6px">
            <i class="fa-solid fa-shield-halved" style="color:var(--blue-mid);margin-right:6px"></i>
            Disclaimer
        </div>
        <div style="font-size:12.5px;color:#475569;line-height:1.7">
            Sistem ini merupakan aplikasi internal yang hanya boleh diakses oleh pegawai yang berwenang di lingkungan
            PT PLN (Persero) UID Sumatera Selatan, Jambi &amp; Bengkulu. Seluruh data kontrak yang tersimpan
            bersifat rahasia dan tidak boleh disebarluaskan kepada pihak yang tidak berkepentingan.
            Penggunaan sistem di luar ketentuan yang berlaku menjadi tanggung jawab pengguna sepenuhnya.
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
<!-- MOBILE DRAWER — Panel navigasi geser untuk HP -->
<!-- ============================================================ -->
<div class="mobile-drawer" id="mobileDrawer">

    <!-- Klik overlay = tutup drawer -->
    <div class="drawer-overlay" onclick="closeDrawer()"></div>

    <div class="drawer-panel">
        <!-- Tombol X untuk tutup drawer -->
        <button class="drawer-close" onclick="closeDrawer()"><i class="fa-solid fa-xmark"></i></button>

        <!-- Info user di atas drawer -->
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid rgba(255,255,255,.1)">
            <!-- Avatar inisial -->
            <div style="width:38px;height:38px;border-radius:50%;background:var(--gold);display:flex;align-items:center;justify-content:center;color:var(--blue-dark);font-weight:800">
                <?= strtoupper(substr($nama, 0, 1)) ?>
            </div>
            <div>
                <!-- htmlspecialchars() untuk mencegah karakter berbahaya tampil sebagai HTML -->
                <div style="color:#fff;font-weight:700;font-size:13px"><?= htmlspecialchars($nama) ?></div>
                <div style="color:rgba(255,255,255,.45);font-size:11px"><?= htmlspecialchars($role) ?></div>
            </div>
        </div>

        <!-- Link navigasi dalam drawer -->
        <a href="dashboard.php"  class="drawer-link"><i class="fa-solid fa-gauge-high" style="width:18px"></i> Dashboard</a>
        <a href="monitoring.php" class="drawer-link"><i class="fa-solid fa-file-contract" style="width:18px"></i> Monitoring Kontrak</a>
        <a href="diagram.php"    class="drawer-link"><i class="fa-solid fa-chart-pie" style="width:18px"></i> Diagram &amp; Statistik</a>
        <a href="about.php"      class="drawer-link active"><i class="fa-solid fa-circle-info" style="width:18px"></i> About</a>

        <!-- Menu admin di drawer -->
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
<!-- JAVASCRIPT — Buka & tutup mobile drawer -->
<!-- ============================================================ -->
<script>
function openDrawer()  { document.getElementById('mobileDrawer').style.display = 'block'; }
function closeDrawer() { document.getElementById('mobileDrawer').style.display = 'none';  }
</script>

</body>
</html>