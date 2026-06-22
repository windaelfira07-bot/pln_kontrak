<?php
/**
 * diagram.php
 * Halaman visualisasi data kontrak dalam bentuk grafik.
 * Data grafik diambil secara async dari api/statistik.php menggunakan JavaScript.
 */

session_start();

// Jika belum login, paksa balik ke halaman login
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Ambil data user dari session untuk navbar
$nama     = $_SESSION['user_nama'] ?? 'Admin';
$role     = $_SESSION['user_role'] ?? 'user';
$username = $_SESSION['username']  ?? '';

// Ambil koneksi database
require_once 'config/db.php';

// Hitung user yang belum diaktifkan untuk badge notifikasi admin
$userPending = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'Nonaktif'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/jpeg" href="img/logo-pln.jpg">
<title>Diagram & Statistik — PLN UID S2JB</title>

<!-- Font Google -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">

<!-- Library ikon Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- Library grafik Chart.js -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js"></script>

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
    --nav-h:     62px;
}

/* Reset bawaan browser */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

/* Gaya dasar halaman */
body {
    font-family: 'Plus Jakarta Sans', sans-serif;
    background: var(--bg);
    color: #0a0f1e;
    min-height: 100vh;
    display: flex;
    flex-direction: column; /* Header, konten, footer tersusun atas-bawah */
}

/* ============================================================ */
/* NAVBAR */
/* ============================================================ */
.navbar {
    position: sticky; top: 0; z-index: 200;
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
.brand-name strong { font-family:'Sora',sans-serif; font-size:14px; font-weight:800; color:#fff; }
.brand-name small  { font-size:10px; color:rgba(255,255,255,.65); font-weight:500; }
.nav-links { display:flex; align-items:center; gap:2px; flex:1; }
.nav-link { display:flex; align-items:center; gap:7px; padding:8px 14px; border-radius:9px; font-size:13px; font-weight:600; color:rgba(255,255,255,.75); text-decoration:none; transition:.18s; white-space:nowrap; }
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
/* PAGE HEADER — Banner biru judul halaman */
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
/* KPI CARDS — Kartu angka statistik di atas */
/* ============================================================ */
.kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); /* Otomatis 2-5 kolom */
    gap: 14px;
    margin-bottom: 28px;
}
.kpi-card { background:var(--card); border:1px solid var(--border); border-radius:var(--r); box-shadow:var(--sh); padding:18px 20px; display:flex; flex-direction:column; gap:4px; }

/* Kotak ikon berwarna di atas tiap kartu */
.kpi-icon  { width:36px; height:36px; border-radius:9px; display:flex; align-items:center; justify-content:center; font-size:15px; margin-bottom:8px; }
.kpi-label { font-size:12px; color:#64748b; font-weight:500; }
.kpi-value { font-family:'Sora',sans-serif; font-size:28px; font-weight:800; line-height:1; }
.kpi-sub   { font-size:11px; color:#94a3b8; margin-top:2px; }

/* ============================================================ */
/* SECTION TITLE — Judul bagian dengan garis di kanannya */
/* ============================================================ */
.section-title {
    font-size:11px; font-weight:700; color:#64748b;
    text-transform:uppercase; letter-spacing:.8px;
    margin-bottom:14px; margin-top:28px;
    display:flex; align-items:center; gap:10px;
}
.section-title::after { content:''; flex:1; height:1px; background:var(--border); }

/* ============================================================ */
/* CHART GRID — Dua kartu grafik berdampingan */
/* ============================================================ */
.chart-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-top:4px; }
.chart-card { background:var(--card); border:1px solid var(--border); border-radius:var(--r); box-shadow:var(--sh); padding:20px; animation:fadeUp .35s ease both; }
.chart-title { font-size:13.5px; font-weight:700; color:#0a0f1e; margin-bottom:16px; display:flex; align-items:center; gap:8px; }
.chart-title i { color:var(--blue-mid); font-size:14px; }

/* Legenda manual di bawah setiap grafik */
.legend      { display:flex; flex-wrap:wrap; gap:10px; margin-top:14px; font-size:11.5px; color:#475569; }
.legend-item { display:flex; align-items:center; gap:5px; }
.legend-dot  { width:10px; height:10px; border-radius:2px; flex-shrink:0; }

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

/* Animasi muncul dari bawah */
@keyframes fadeUp {
    from { opacity:0; transform:translateY(12px); }
    to   { opacity:1; transform:translateY(0); }
}

/* ============================================================ */
/* RESPONSIVE */
/* ============================================================ */
@media (max-width:900px) {
    .nav-links  { display:none; }
    .hamburger  { display:block; }
    .chart-grid { grid-template-columns:1fr; } /* 1 kolom di HP */
    .page-body  { padding:16px; }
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
        <a href="diagram.php"    class="nav-link active"><i class="fa-solid fa-chart-pie"></i> Diagram &amp; Statistik</a>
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
    <div class="ph-eyebrow"><i class="fa-solid fa-chart-pie"></i> Analitik</div>
    <h1 class="ph-title">Diagram &amp; Statistik</h1>
    <p class="ph-sub">Visualisasi data kontrak pengadaan barang PLN UID S2JB</p>
</div>

<!-- ============================================================ -->
<!-- KONTEN UTAMA -->
<!-- ============================================================ -->
<div class="page-body">

    <!-- KPI Cards — nilai diisi oleh JavaScript setelah data dari API diterima -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#e8f2fc;color:#0077c0"><i class="fa-solid fa-file-contract"></i></div>
            <div class="kpi-label">Total Kontrak</div>
            <div class="kpi-value" style="color:#005baa" id="kpi-total">—</div> <!-- '—' diganti JS -->
            <div class="kpi-sub">Seluruh data</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#edfbf3;color:#1db954"><i class="fa-solid fa-circle-check"></i></div>
            <div class="kpi-label">Kontrak Aktif</div>
            <div class="kpi-value" style="color:#1db954" id="kpi-aktif">—</div>
            <div class="kpi-sub">Sedang berjalan</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#fdecea;color:#e53935"><i class="fa-solid fa-circle-xmark"></i></div>
            <div class="kpi-label">Kontrak Berakhir</div>
            <div class="kpi-value" style="color:#e53935" id="kpi-berakhir">—</div>
            <div class="kpi-sub">Telah selesai</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#fffbeb;color:#f59e0b"><i class="fa-solid fa-triangle-exclamation"></i></div>
            <div class="kpi-label">Segera Berakhir</div>
            <div class="kpi-value" style="color:#f59e0b" id="kpi-segera">—</div>
            <div class="kpi-sub">Dalam 30 hari</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#f0eeff;color:#7c3aed"><i class="fa-solid fa-sack-dollar"></i></div>
            <div class="kpi-label">Total Nilai Kontrak</div>
            <div class="kpi-value" style="color:#7c3aed;font-size:20px" id="kpi-nilai">—</div>
            <div class="kpi-sub">Semua kontrak</div>
        </div>
    </div>

    <!-- Judul section dengan garis di kanan -->
    <div class="section-title">
        <i class="fa-solid fa-chart-pie" style="color:var(--blue-mid)"></i> Distribusi &amp; Komposisi
    </div>

    <!-- Dua grafik berdampingan -->
    <div class="chart-grid">

        <!-- Grafik Donut: Status Kontrak -->
        <div class="chart-card">
            <div class="chart-title"><i class="fa-solid fa-circle-half-stroke"></i> Status Kontrak</div>
            <div style="position:relative;height:220px">
                <!-- Canvas tempat Chart.js menggambar grafik -->
                <canvas id="chartStatus" role="img" aria-label="Donut chart status kontrak">Memuat...</canvas>
            </div>
            <!-- Legenda diisi otomatis oleh fungsi makeLegend() di JavaScript -->
            <div class="legend" id="leg-status"></div>
        </div>

        <!-- Grafik Pie: Distribusi Jenis Barang -->
        <div class="chart-card">
            <div class="chart-title"><i class="fa-solid fa-tags"></i> Distribusi Jenis Barang/Jasa</div>
            <div style="position:relative;height:220px">
                <canvas id="chartJenis" role="img" aria-label="Pie chart jenis barang">Memuat...</canvas>
            </div>
            <div class="legend" id="leg-jenis"></div>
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
                <div style="color:rgba(255,255,255,.45);font-size:11px"><?= htmlspecialchars($role) ?></div>
            </div>
        </div>
        <a href="dashboard.php"  class="drawer-link"><i class="fa-solid fa-gauge-high" style="width:18px"></i> Dashboard</a>
        <a href="monitoring.php" class="drawer-link"><i class="fa-solid fa-file-contract" style="width:18px"></i> Monitoring Kontrak</a>
        <a href="diagram.php"    class="drawer-link active"><i class="fa-solid fa-chart-pie" style="width:18px"></i> Diagram &amp; Statistik</a>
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

// Palet warna untuk grafik jenis barang
const PALETTE = ['#185FA5','#0F6E56','#BA7517','#993556','#3C3489','#993C1D','#3B6D11','#A32D2D'];

// ── Format angka ke format Rupiah singkat ──
// Contoh: 1500000000 → "Rp 1.50 M", 500000 → "Rp 500 jt"
function formatRp(v) {
    v = parseFloat(v);
    if (v >= 1e12) return 'Rp ' + (v / 1e12).toFixed(2) + ' T';  // Triliun
    if (v >= 1e9)  return 'Rp ' + (v / 1e9).toFixed(2)  + ' M';  // Miliar
    if (v >= 1e6)  return 'Rp ' + (v / 1e6).toFixed(1)  + ' jt'; // Juta
    return 'Rp ' + v.toLocaleString('id-ID');
}

// ── Buat legenda warna di bawah grafik ──
// id     = id elemen HTML tempat legenda dimasukkan
// labels = array nama label
// colors = array warna yang sesuai
function makeLegend(id, labels, colors) {
    const el = document.getElementById(id);
    if (!el) return;
    el.innerHTML = labels.map((l, i) =>
        `<span class="legend-item">
            <span class="legend-dot" style="background:${colors[i % colors.length]}"></span>${l}
        </span>`
    ).join('');
}

// ── Ambil data dari API dan tampilkan grafik ──
// Menggunakan async/await agar tidak memblokir halaman saat menunggu data
async function loadCharts() {
    let d;
    try {
        // Fetch = permintaan data ke server tanpa reload halaman
        const res = await fetch('api/statistik.php');
        if (!res.ok) throw new Error('HTTP ' + res.status);
        d = await res.json(); // Ubah response JSON menjadi objek JavaScript
    } catch (e) {
        console.error('Gagal memuat data:', e);
        return; // Hentikan jika gagal, grafik tidak akan dirender
    }

    // ── Isi nilai KPI Cards dari data API ──
    document.getElementById('kpi-total').textContent    = d.total;
    document.getElementById('kpi-aktif').textContent    = d.aktif;
    document.getElementById('kpi-berakhir').textContent = d.berakhir;
    document.getElementById('kpi-segera').textContent   = d.segera;
    document.getElementById('kpi-nilai').textContent    = formatRp(d.total_nilai);

    // ── Grafik Donut: Status Kontrak ──
    const statusColors = ['#1db954', '#e53935', '#f59e0b']; // Hijau, Merah, Kuning
    const statusLabels = ['Aktif', 'Berakhir', 'Segera Berakhir'];
    const statusData   = [d.aktif, d.berakhir, d.segera];

    new Chart(document.getElementById('chartStatus'), {
        type: 'doughnut',
        data: {
            labels: statusLabels,
            datasets: [{
                data: statusData,
                backgroundColor: statusColors,
                borderWidth: 0,
                hoverOffset: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '65%', // Persentase lubang di tengah donut
            plugins: {
                legend: { display: false }, // Legenda dibuat manual
                tooltip: { callbacks: { label: ctx => ` ${ctx.label}: ${ctx.parsed} kontrak` } }
            }
        }
    });

    // Buat legenda dengan label + jumlah, contoh: "Aktif (12)"
    const statusWithCount = statusLabels.map((l, i) => `${l} (${statusData[i]})`);
    makeLegend('leg-status', statusWithCount, statusColors);

    // ── Grafik Pie: Distribusi Jenis Barang ──
    // Data diambil dari array per_jenis yang dikirim oleh api/statistik.php
    const jenisLabels = d.per_jenis.map(r => r.jenis_barang);
    const jenisData   = d.per_jenis.map(r => parseInt(r.total));

    new Chart(document.getElementById('chartJenis'), {
        type: 'doughnut',
        data: {
            labels: jenisLabels,
            datasets: [{
                data: jenisData,
                backgroundColor: PALETTE,
                borderWidth: 0,
                hoverOffset: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '50%', // Lubang lebih kecil dari chart status
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ctx => ` ${ctx.label}: ${ctx.parsed} kontrak` } }
            }
        }
    });

    makeLegend('leg-jenis', jenisLabels, PALETTE);
}

// Jalankan fungsi loadCharts saat halaman selesai dimuat
loadCharts();
</script>
</body>
</html>