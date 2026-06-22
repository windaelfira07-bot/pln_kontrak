<?php
/**
 * kontrak_detail.php
 * Halaman detail satu kontrak berdasarkan ID dari URL (?id=X).
 * Menampilkan semua informasi kontrak, dokumen, dan progres masa kontrak.
 */

session_start();

// Jika belum login, paksa balik ke halaman login
if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }

// Ambil data user dari session untuk navbar
$nama = $_SESSION['user_nama'] ?? 'Admin';
$role = $_SESSION['user_role'] ?? 'user';

// Ambil koneksi database
require_once 'config/db.php';

// Ambil ID kontrak dari URL, pastikan berupa angka positif
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: monitoring.php'); exit; } // Tidak ada ID = balik ke daftar

// ============================================================
// AMBIL DATA KONTRAK DARI DATABASE
// DATEDIFF menghitung selisih hari antara tanggal selesai dan hari ini
// ============================================================
$stmt = $pdo->prepare("
    SELECT k.*,
           DATEDIFF(k.tanggal_selesai, CURDATE()) AS sisa_hari
    FROM kontrak k
    WHERE k.id = ?
");
$stmt->execute([$id]);
$k = $stmt->fetch();

// Jika ID tidak ditemukan di database, balik ke daftar
if (!$k) { header('Location: monitoring.php'); exit; }

// Siapkan variabel yang sering dipakai
$st   = $k['status']    ?? '';
$sisa = (int)($k['sisa_hari'] ?? 9999); // 9999 = default besar agar tidak trigger peringatan

// Hitung user pending untuk badge notifikasi admin di navbar
$userPending = $pdo->query("SELECT COUNT(*) FROM users WHERE status='Nonaktif'")->fetchColumn();

// Daftar dokumen kontrak — nama tampilan dan nama file di server
// null = belum diupload
$docs = [
    ['KR (Kerangka Referensi)', $k['file_kr']        ?? null],
    ['BA Efektif',              $k['file_ba_efektif'] ?? null],
    ['Amandemen',               $k['file_amandemen']  ?? null],
    ['BA (Berita Acara)',        $k['file_ba']         ?? null],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Detail Kontrak — PLN UID S2JB</title>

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
.nav-divider { width:1px; height:24px; background:rgba(255,255,255,.2); margin:0 8px; }
.navbar-right { display:flex; align-items:center; gap:10px; margin-left:auto; }
.nav-date { font-size:12px; color:rgba(255,255,255,.8); background:rgba(255,255,255,.12); padding:6px 14px; border-radius:8px; font-weight:500; }
.nav-icon-btn { width:36px; height:36px; border-radius:9px; border:1px solid rgba(255,255,255,.25); background:rgba(255,255,255,.12); display:flex; align-items:center; justify-content:center; cursor:pointer; color:rgba(255,255,255,.85); font-size:14px; transition:.18s; text-decoration:none; }
.nav-icon-btn:hover { background:rgba(255,255,255,.25); color:#fff; }
.nav-avatar { width:36px; height:36px; border-radius:50%; background:var(--gold); display:flex; align-items:center; justify-content:center; color:var(--blue-dark); font-weight:800; font-size:14px; text-decoration:none; }

/* ============================================================ */
/* PAGE HEADER — Banner biru dengan nomor kontrak & tombol aksi */
/* ============================================================ */
.page-header { background:linear-gradient(135deg,var(--blue-dark),var(--blue) 60%,var(--blue-mid)); padding:24px 32px 28px; position:relative; overflow:hidden; }

/* Lingkaran dekorasi di sudut kanan atas header */
.page-header::after { content:''; position:absolute; right:-60px; top:-60px; width:260px; height:260px; border-radius:50%; background:rgba(255,255,255,.04); }

/* Konten header dibagi kiri (info) dan kanan (tombol aksi) */
.ph-inner { position:relative; z-index:2; display:flex; align-items:flex-start; justify-content:space-between; gap:20px; flex-wrap:wrap; }
.ph-left .ph-eyebrow { display:inline-flex; align-items:center; gap:6px; background:rgba(245,166,35,.18); border:1px solid rgba(245,166,35,.4); color:var(--gold); font-size:10.5px; font-weight:700; letter-spacing:1px; text-transform:uppercase; padding:3px 11px; border-radius:20px; margin-bottom:10px; }
.ph-left h1    { font-family:'Sora',sans-serif; font-size:22px; font-weight:800; color:#fff; margin-bottom:6px; }
.ph-left .ph-no { font-size:13px; color:rgba(255,255,255,.75); }
.ph-actions { display:flex; gap:8px; flex-wrap:wrap; }

/* Tombol di header */
.btn-hd { padding:9px 18px; border-radius:9px; font-size:13px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:7px; transition:.18s; text-decoration:none; border:none; }
.btn-hd-outline { background:rgba(255,255,255,.15); color:#fff; border:1.5px solid rgba(255,255,255,.35); }
.btn-hd-outline:hover { background:rgba(255,255,255,.25); }
.btn-hd-danger { background:rgba(229,57,53,.25); color:#ffcdd2; border:1.5px solid rgba(229,57,53,.45); }
.btn-hd-danger:hover  { background:rgba(229,57,53,.4); }

/* ============================================================ */
/* PAGE BODY */
/* ============================================================ */
.page-body { flex:1; padding:24px 32px 48px; }

/* Layout dua kolom: konten utama (kiri) + sidebar (kanan) */
.detail-grid { display:grid; grid-template-columns:1fr 360px; gap:18px; align-items:start; }

/* ============================================================ */
/* INFO CARD — Kartu informasi utama kontrak */
/* ============================================================ */
.info-card { background:var(--card); border:1px solid var(--border); border-radius:var(--r); box-shadow:var(--sh); overflow:hidden; margin-bottom:18px; animation:fadeUp .35s ease both; }
.info-card-head { padding:14px 20px; border-bottom:1px solid var(--border); background:#f8fafc; display:flex; align-items:center; gap:9px; }
.info-card-head i    { color:var(--blue-mid); font-size:14px; }
.info-card-head span { font-size:13px; font-weight:700; color:#0a0f1e; }
.info-card-body { padding:20px; }

/* Baris label-value dalam kartu detail */
.detail-row   { display:flex; gap:12px; margin-bottom:14px; align-items:flex-start; }
.detail-row:last-child { margin-bottom:0; }
.detail-label { min-width:160px; font-size:12px; color:#64748b; font-weight:600; padding-top:1px; flex-shrink:0; }
.detail-value { font-size:13px; color:#0a0f1e; font-weight:500; flex:1; }

/* Badge status kontrak */
.badge { display:inline-flex; align-items:center; gap:5px; padding:4px 11px; border-radius:20px; font-size:11.5px; font-weight:700; }
.badge-dot { width:6px; height:6px; border-radius:50%; }
.bg-green  { background:#edfbf3; color:#14803c; } .bg-green  .badge-dot { background:#1db954; }
.bg-red    { background:#fdecea; color:#b91c1c; } .bg-red    .badge-dot { background:#e53935; }
.bg-yellow { background:#fffbeb; color:#b45309; } .bg-yellow .badge-dot { background:#f59e0b; }

/* Nilai kontrak ditampilkan besar */
.nilai-besar { font-family:'Sora',sans-serif; font-size:26px; font-weight:800; color:var(--blue-dark); }

/* Progress bar masa kontrak */
.progress-bar  { height:6px; background:#e2e8f0; border-radius:20px; overflow:hidden; }
.progress-fill { height:100%; border-radius:20px; transition:width .5s; }

/* ============================================================ */
/* DOKUMEN KONTRAK — Daftar link file PDF */
/* ============================================================ */
.doc-item { display:flex; align-items:center; justify-content:space-between; padding:11px 14px; border:1.5px solid var(--border); border-radius:9px; margin-bottom:8px; transition:.18s; }
.doc-item:last-child { margin-bottom:0; }
.doc-item:hover { border-color:var(--blue-mid); background:#f0f6fd; }
.doc-item a { display:flex; align-items:center; gap:8px; color:#0a0f1e; text-decoration:none; font-size:13px; font-weight:600; flex:1; }
.doc-item a i { color:#e53935; font-size:16px; }
.doc-item .doc-open { font-size:11px; color:var(--blue-mid); font-weight:500; display:flex; align-items:center; gap:3px; }

/* Tampilan dokumen yang belum diupload */
.doc-item.empty { background:#f8fafc; opacity:.6; cursor:default; }
.doc-item.empty a { color:#94a3b8; pointer-events:none; }

/* ============================================================ */
/* SIDEBAR CARD — Kartu di kolom kanan */
/* ============================================================ */
.sidebar-card { background:var(--card); border:1px solid var(--border); border-radius:var(--r); box-shadow:var(--sh); overflow:hidden; margin-bottom:18px; }
.sidebar-card-head { padding:12px 18px; border-bottom:1px solid var(--border); background:#f8fafc; display:flex; align-items:center; gap:8px; }
.sidebar-card-head i    { color:var(--blue-mid); font-size:13px; }
.sidebar-card-head span { font-size:12.5px; font-weight:700; }
.sidebar-card-body { padding:16px 18px; }

/* Baris info di sidebar */
.meta-row { display:flex; justify-content:space-between; align-items:center; padding:7px 0; border-bottom:1px solid var(--border); font-size:12.5px; }
.meta-row:last-child { border-bottom:none; }
.meta-label { color:#64748b; font-weight:500; }
.meta-value { font-weight:700; color:#0a0f1e; }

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
    .detail-grid { grid-template-columns:1fr; } /* Sidebar pindah ke bawah di HP */
    .ph-inner    { flex-direction:column; }
    .page-body   { padding:16px; }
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
        <?php if ($role === 'admin'): ?>
        <div class="nav-divider"></div>
        <!-- Halaman ini bagian dari Data Kontrak, link ini di-active -->
        <a href="monitoring.php" class="nav-link active"><i class="fa-solid fa-folder-open"></i> Data Kontrak</a>
        <a href="perusahaan.php" class="nav-link"><i class="fa-solid fa-building"></i> Perusahaan</a>
        <a href="users.php" class="nav-link">
            <i class="fa-solid fa-users"></i> Kelola User
            <!-- Badge angka jika ada user yang menunggu persetujuan -->
            <?php if ($userPending > 0): ?>
            <span style="background:var(--gold);color:#0a1628;font-size:9.5px;font-weight:700;padding:1px 6px;border-radius:20px;">
                <?= $userPending ?>
            </span>
            <?php endif; ?>
        </a>
        <?php endif; ?>
    </div>
    <div class="navbar-right">
        <div class="nav-date"><i class="fa-regular fa-calendar" style="margin-right:5px"></i><?= date('d M Y') ?></div>
        <a href="profile.php"    class="nav-avatar"><?= strtoupper(substr($nama, 0, 1)) ?></a>
        <a href="api/logout.php" class="nav-icon-btn" title="Logout"><i class="fa-solid fa-right-from-bracket"></i></a>
    </div>
</nav>

<!-- ============================================================ -->
<!-- PAGE HEADER — Nomor kontrak + tombol edit/hapus (admin)      -->
<!-- ============================================================ -->
<div class="page-header">
    <div class="ph-inner">
        <div class="ph-left">
            <div class="ph-eyebrow"><i class="fa-solid fa-eye"></i> Detail Kontrak</div>
            <h1><?= htmlspecialchars($k['nomor_kontrak']) ?></h1>
            <div class="ph-no">
                <?php
                // Tentukan warna badge berdasarkan status kontrak
                $cls = $st === 'Aktif' ? 'bg-green' : ($st === 'Berakhir' ? 'bg-red' : 'bg-yellow');
                ?>
                <span class="badge <?= $cls ?>" style="vertical-align:middle">
                    <span class="badge-dot"></span><?= htmlspecialchars($st) ?>
                </span>
            </div>
        </div>

        <!-- Tombol Edit & Hapus hanya untuk admin -->
        <?php if ($role === 'admin'): ?>
        <div class="ph-actions">
            <a href="kontrak_edit.php?id=<?= $id ?>" class="btn-hd btn-hd-outline">
                <i class="fa-solid fa-pen"></i> Edit
            </a>
            <a href="kontrak_hapus.php?id=<?= $id ?>" class="btn-hd btn-hd-danger"
               onclick="return confirm('Yakin ingin menghapus kontrak ini?')">
                <i class="fa-solid fa-trash"></i> Hapus
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================ -->
<!-- KONTEN UTAMA -->
<!-- ============================================================ -->
<div class="page-body">

    <!-- Link kembali ke daftar monitoring -->
    <div style="margin-bottom:16px">
        <a href="monitoring.php"
           style="display:inline-flex;align-items:center;gap:6px;font-size:13px;color:var(--blue-mid);text-decoration:none;font-weight:600">
            <i class="fa-solid fa-arrow-left"></i>
            Kembali ke <?= $role === 'admin' ? 'Data Kontrak' : 'Monitoring Kontrak' ?>
        </a>
    </div>

    <!-- Layout dua kolom -->
    <div class="detail-grid">

        <!-- ── KOLOM KIRI: Informasi Kontrak + Dokumen ── -->
        <div>

            <!-- Kartu Informasi Kontrak -->
            <div class="info-card">
                <div class="info-card-head">
                    <i class="fa-solid fa-file-contract"></i>
                    <span>Informasi Kontrak</span>
                </div>
                <div class="info-card-body">

                    <div class="detail-row">
                        <div class="detail-label">Nomor Kontrak</div>
                        <div class="detail-value" style="font-family:'Sora',sans-serif;font-weight:800;color:var(--blue-dark)">
                            <?= htmlspecialchars($k['nomor_kontrak']) ?>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">UP3</div>
                        <div class="detail-value"><?= htmlspecialchars($k['up3'] ?? '-') ?></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Jenis Barang/Jasa</div>
                        <div class="detail-value"><?= htmlspecialchars($k['jenis_barang'] ?? '-') ?></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Status</div>
                        <div class="detail-value">
                            <span class="badge <?= $cls ?>">
                                <span class="badge-dot"></span><?= htmlspecialchars($st) ?>
                            </span>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Tanggal Mulai</div>
                        <div class="detail-value">
                            <!-- Format tanggal dari Y-m-d ke "01 Januari 2026" -->
                            <?= !empty($k['tanggal_mulai']) ? date('d F Y', strtotime($k['tanggal_mulai'])) : '-' ?>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Tanggal Selesai</div>
                        <div class="detail-value">
                            <?= !empty($k['tanggal_selesai']) ? date('d F Y', strtotime($k['tanggal_selesai'])) : '-' ?>
                            <!-- Peringatan sisa hari jika kontrak aktif dan hampir berakhir -->
                            <?php if ($st === 'Aktif' && $sisa >= 0 && $sisa <= 60): ?>
                            <span style="display:inline-flex;align-items:center;gap:4px;font-size:11.5px;color:#d97706;margin-left:8px;background:#fffbeb;padding:2px 8px;border-radius:20px;font-weight:700">
                                <i class="fa-regular fa-clock"></i>
                                <?= $sisa === 0 ? 'Berakhir hari ini' : 'Sisa ' . $sisa . ' hari' ?>
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Nilai Kontrak</div>
                        <div class="detail-value">
                            <!-- number_format: format angka dengan pemisah ribuan -->
                            <span class="nilai-besar">Rp <?= number_format((float)($k['nilai_kontrak'] ?? 0), 0, ',', '.') ?></span>
                        </div>
                    </div>

                    <!-- Keterangan hanya ditampilkan jika ada isinya -->
                    <?php if (!empty($k['keterangan'])): ?>
                    <div class="detail-row">
                        <div class="detail-label">Keterangan</div>
                        <!-- nl2br: ubah newline jadi <br> agar tampil rapi -->
                        <div class="detail-value" style="color:#475569;line-height:1.6">
                            <?= nl2br(htmlspecialchars($k['keterangan'])) ?>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>
            </div>

            <!-- Kartu Dokumen Kontrak -->
            <div class="info-card">
                <div class="info-card-head">
                    <i class="fa-solid fa-paperclip"></i>
                    <span>Dokumen Kontrak</span>
                </div>
                <div class="info-card-body">
                    <?php foreach ($docs as [$label, $file]): ?>
                    <!-- Tambahkan class 'empty' jika file belum diupload -->
                    <div class="doc-item <?= empty($file) ? 'empty' : '' ?>">
                        <a href="<?= !empty($file) ? 'uploads/' . htmlspecialchars($file) : '#' ?>"
                           <?= !empty($file) ? 'target="_blank"' : '' ?>>
                            <!-- Ikon merah jika ada file, abu-abu jika belum -->
                            <i class="fa-solid <?= !empty($file) ? 'fa-file-pdf' : 'fa-file' ?>"></i>
                            <?= htmlspecialchars($label) ?>
                        </a>
                        <?php if (!empty($file)): ?>
                        <span class="doc-open"><i class="fa-solid fa-arrow-up-right-from-square"></i> Buka</span>
                        <?php else: ?>
                        <span style="font-size:11px;color:#cbd5e1">Belum diupload</span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- ── KOLOM KANAN: Sidebar ── -->
        <div>

            <!-- Kartu Progres Masa Kontrak — hanya untuk kontrak Aktif -->
            <?php if ($st === 'Aktif' && !empty($k['tanggal_mulai']) && !empty($k['tanggal_selesai'])): ?>
            <?php
            // Hitung persentase waktu yang sudah berjalan
            $durasi   = max(1, (int)(strtotime($k['tanggal_selesai']) - strtotime($k['tanggal_mulai'])) / 86400);
            $lewat    = max(0, $durasi - $sisa);          // Hari yang sudah lewat
            $persen   = min(100, round($lewat / $durasi * 100));
            // Warna progress bar berdasarkan sisa hari
            $barColor = $sisa <= 7 ? '#e53935' : ($sisa <= 30 ? '#f59e0b' : '#1db954');
            ?>
            <div class="sidebar-card">
                <div class="sidebar-card-head">
                    <i class="fa-regular fa-clock"></i>
                    <span>Progres Masa Kontrak</span>
                </div>
                <div class="sidebar-card-body">
                    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:8px">
                        <span style="color:#64748b">Berjalan</span>
                        <span style="font-weight:700;color:var(--blue)"><?= $persen ?>%</span>
                    </div>
                    <!-- Progress bar, lebar dan warna dihitung dari PHP -->
                    <div class="progress-bar">
                        <div class="progress-fill" style="width:<?= $persen ?>%;background:<?= $barColor ?>"></div>
                    </div>
                    <!-- Tanggal mulai dan selesai di bawah progress bar -->
                    <div style="display:flex;justify-content:space-between;font-size:11px;color:#94a3b8;margin-top:6px">
                        <span><?= date('d/m/Y', strtotime($k['tanggal_mulai'])) ?></span>
                        <span><?= date('d/m/Y', strtotime($k['tanggal_selesai'])) ?></span>
                    </div>
                    <!-- Kotak besar menampilkan sisa hari -->
                    <?php if ($sisa >= 0): ?>
                    <div style="margin-top:12px;text-align:center;padding:10px;border-radius:9px;background:<?= $sisa <= 7 ? '#fdecea' : ($sisa <= 30 ? '#fffbeb' : '#edfbf3') ?>">
                        <div style="font-family:'Sora',sans-serif;font-size:24px;font-weight:800;color:<?= $barColor ?>"><?= $sisa ?></div>
                        <div style="font-size:12px;color:#64748b;margin-top:2px">hari tersisa</div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Kartu Informasi Sistem -->
            <div class="sidebar-card">
                <div class="sidebar-card-head">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>Informasi Sistem</span>
                </div>
                <div class="sidebar-card-body">
                    <!-- str_pad: format ID jadi 4 digit, contoh: 7 → #0007 -->
                    <div class="meta-row">
                        <span class="meta-label">ID Kontrak</span>
                        <span class="meta-value">#<?= str_pad($k['id'], 4, '0', STR_PAD_LEFT) ?></span>
                    </div>
                    <div class="meta-row">
                        <span class="meta-label">Tanggal Input</span>
                        <span class="meta-value"><?= !empty($k['created_at']) ? date('d/m/Y', strtotime($k['created_at'])) : '-' ?></span>
                    </div>
                    <div class="meta-row">
                        <span class="meta-label">Durasi Kontrak</span>
                        <span class="meta-value">
                            <?php
                            // Hitung durasi dalam hari antara tanggal mulai dan selesai
                            if (!empty($k['tanggal_mulai']) && !empty($k['tanggal_selesai'])) {
                                $dur = (int)(strtotime($k['tanggal_selesai']) - strtotime($k['tanggal_mulai'])) / 86400;
                                echo $dur . ' hari';
                            } else echo '-';
                            ?>
                        </span>
                    </div>
                    <div class="meta-row">
                        <span class="meta-label">Dokumen Terupload</span>
                        <!-- Hitung dokumen yang tidak null dari array $docs -->
                        <span class="meta-value"><?= count(array_filter(array_column($docs, 1))) ?> / 4</span>
                    </div>
                </div>
            </div>

            <!-- Kartu Aksi Cepat — hanya untuk admin -->
            <?php if ($role === 'admin'): ?>
            <div class="sidebar-card">
                <div class="sidebar-card-head">
                    <i class="fa-solid fa-bolt"></i>
                    <span>Aksi Cepat</span>
                </div>
                <div class="sidebar-card-body" style="display:flex;flex-direction:column;gap:8px;">
                    <a href="kontrak_edit.php?id=<?= $id ?>"
                       style="padding:10px 16px;background:#e8f2fc;color:var(--blue-mid);border-radius:9px;font-size:13px;font-weight:700;text-decoration:none;display:flex;align-items:center;gap:8px;transition:.18s"
                       onmouseover="this.style.background='#bfdbfe'" onmouseout="this.style.background='#e8f2fc'">
                        <i class="fa-solid fa-pen"></i> Edit Data Kontrak
                    </a>
                    <!-- Konfirmasi sebelum hapus agar tidak tidak sengaja -->
                    <a href="kontrak_hapus.php?id=<?= $id ?>"
                       style="padding:10px 16px;background:#fdecea;color:#e53935;border-radius:9px;font-size:13px;font-weight:700;text-decoration:none;display:flex;align-items:center;gap:8px;transition:.18s"
                       onclick="return confirm('Yakin ingin menghapus kontrak ini?')"
                       onmouseover="this.style.background='#fca5a5'" onmouseout="this.style.background='#fdecea'">
                        <i class="fa-solid fa-trash"></i> Hapus Kontrak
                    </a>
                    <a href="monitoring.php"
                       style="padding:10px 16px;background:#f0f4f9;color:#334155;border-radius:9px;font-size:13px;font-weight:700;text-decoration:none;display:flex;align-items:center;gap:8px;transition:.18s"
                       onmouseover="this.style.background='#dde3ed'" onmouseout="this.style.background='#f0f4f9'">
                        <i class="fa-solid fa-list"></i> Kembali ke Daftar
                    </a>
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