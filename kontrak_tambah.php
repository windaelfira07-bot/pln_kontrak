<?php
/**
 * kontrak_tambah.php
 * Form lengkap untuk menambah kontrak baru.
 * Termasuk upload dokumen PDF dan tambah perusahaan baru via modal.
 * Hanya bisa diakses oleh admin yang sudah login.
 */

session_start();

// Jika belum login, paksa balik ke halaman login
if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }

// Jika bukan admin, paksa balik ke monitoring (tidak punya akses)
if ($_SESSION['user_role'] !== 'admin') { header('Location: monitoring.php'); exit; }

// Ambil nama user dari session untuk navbar
$nama = $_SESSION['user_nama'] ?? 'Admin';

// Ambil koneksi database
require_once 'config/db.php';

$errors  = [];
$success = '';

// ============================================================
// PROSES FORM — Hanya berjalan jika form dikirim (POST)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Ambil semua field dari form, bersihkan spasi dan konversi tipe data
    $perusahaan_id   = (int)($_POST['perusahaan_id']  ?? 0);
    $nomor_kontrak   = trim($_POST['nomor_kontrak']    ?? '');
    $up3             = trim($_POST['up3']              ?? '');
    $jenis_barang    = trim($_POST['jenis_barang']     ?? '');
    $tanggal_mulai   = $_POST['tanggal_mulai']         ?? '';
    $tanggal_selesai = $_POST['tanggal_selesai']       ?? '';
    $keterangan      = trim($_POST['keterangan']       ?? '');
    $status          = $_POST['status']                ?? 'Aktif';

    // Bersihkan nilai kontrak: hapus titik pemisah ribuan, ganti koma dengan titik desimal
    $nilai_kontrak = str_replace(['.', ','], ['', '.'], $_POST['nilai_kontrak'] ?? '0');

    // ============================================================
    // VALIDASI INPUT
    // ============================================================
    if (!$perusahaan_id)   $errors[] = 'Perusahaan/vendor wajib dipilih.';
    if (!$nomor_kontrak)   $errors[] = 'Nomor kontrak wajib diisi.';
    if (!$up3)             $errors[] = 'UP3 wajib diisi.';
    if (!$tanggal_mulai)   $errors[] = 'Tanggal mulai wajib diisi.';
    if (!$tanggal_selesai) $errors[] = 'Tanggal selesai wajib diisi.';

    // Cek apakah nomor kontrak sudah terdaftar di database
    if ($nomor_kontrak) {
        $chk = $pdo->prepare("SELECT id FROM kontrak WHERE nomor_kontrak = ?");
        $chk->execute([$nomor_kontrak]);
        if ($chk->fetch()) $errors[] = 'Nomor kontrak sudah terdaftar.';
    }

    // ============================================================
    // FUNGSI UPLOAD PDF
    // Menangani upload file dari form, validasi ekstensi & ukuran
    // Mengembalikan nama file yang disimpan, atau null jika tidak ada
    // ============================================================
    function uploadPdf(string $field, string $prefix): ?string {
        // Jika tidak ada file yang dipilih, lewati
        if (empty($_FILES[$field]['name'])) return null;

        $f   = $_FILES[$field];
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));

        // Hanya terima file PDF
        if ($ext !== 'pdf') return null;

        // Tolak file yang lebih besar dari 10MB
        if ($f['size'] > 10 * 1024 * 1024) return null;

        // Buat folder uploads jika belum ada
        $dir = 'uploads/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        // Buat nama file unik agar tidak tertimpa file lain
        $name = $prefix . '_' . time() . '_' . uniqid() . '.pdf';
        move_uploaded_file($f['tmp_name'], $dir . $name);

        return $name;
    }

    // ============================================================
    // SIMPAN KE DATABASE — Hanya jika tidak ada error
    // ============================================================
    if (empty($errors)) {
        // Upload semua dokumen PDF yang dikirim
        $file_kr         = uploadPdf('file_kr',         'kr');
        $file_ba_efektif = uploadPdf('file_ba_efektif', 'ba_efektif');
        $file_amandemen  = uploadPdf('file_amandemen',  'amandemen');
        $file_bg         = uploadPdf('file_bg',         'ba');

        $sql = "INSERT INTO kontrak
                    (perusahaan_id, nomor_kontrak, up3, jenis_barang,
                     tanggal_mulai, tanggal_selesai, nilai_kontrak, status, keterangan,
                     file_kr, file_ba_efektif, file_amandemen, file_bg, created_at)
                VALUES
                    (:pid, :nk, :up3, :jb,
                     :tm, :ts, :nk2, :st, :ket,
                     :fkr, :fba, :fam, :fb, NOW())";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':pid' => $perusahaan_id, ':nk'  => $nomor_kontrak,
            ':up3' => $up3,           ':jb'  => $jenis_barang,
            ':tm'  => $tanggal_mulai, ':ts'  => $tanggal_selesai,
            ':nk2' => $nilai_kontrak, ':st'  => $status,
            ':ket' => $keterangan,
            ':fkr' => $file_kr,       ':fba' => $file_ba_efektif,
            ':fam' => $file_amandemen,':fb'  => $file_bg,
        ]);

        // Setelah berhasil, redirect ke monitoring dengan pesan sukses
        header('Location: monitoring.php?msg=tambah_ok');
        exit;
    }
}

// ============================================================
// DATA UNTUK DROPDOWN
// ============================================================

// Daftar semua perusahaan/vendor yang terdaftar
$vendors = $pdo->query("SELECT id, nama FROM perusahaan ORDER BY nama")->fetchAll();

// Daftar UP3 yang tersedia
$up3List = ['Palembang','Jambi','Bengkulu','Lahat','Lubuklinggau','Muaro Bungo','Ogan Ilir'];

// Daftar jenis barang/jasa yang tersedia
$jenisList = [
    'Tiang Beton','Trafo Distribusi','Cable Power','Conductor',
    'kWH','MCB','FCO','Lightning Arrester','Cubicle','CT','PT',
    'Tiang Baja','PHB TR','LBS',
    'Lengkapan Kabel TM: Sambungan dan Terminasi','Lainnya'
];

// Jumlah user pending untuk badge notifikasi admin di navbar
$userPending = $pdo->query("SELECT COUNT(*) FROM users WHERE status='Nonaktif'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Tambah Kontrak — PLN UID S2JB</title>

<!-- Font Google -->
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">

<!-- Library ikon Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- CSS Flatpickr — date picker kalender -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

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
.nav-links { display:flex; align-items:center; gap:2px; flex:1; }
.nav-link { display:flex; align-items:center; gap:7px; padding:8px 14px; border-radius:9px; font-size:13px; font-weight:600; color:rgba(255,255,255,.75); text-decoration:none; transition:.18s; white-space:nowrap; }
.nav-link:hover  { background:rgba(255,255,255,.15); color:#fff; }
.nav-link.active { background:rgba(255,255,255,.22); color:#fff; }
.nav-divider { width:1px; height:24px; background:rgba(255,255,255,.2); margin:0 8px; }
.navbar-right { display:flex; align-items:center; gap:10px; margin-left:auto; }
.nav-date { font-size:12px; color:rgba(255,255,255,.8); background:rgba(255,255,255,.12); padding:6px 14px; border-radius:8px; font-weight:500; }
.nav-icon-btn { width:36px; height:36px; border-radius:9px; border:1px solid rgba(255,255,255,.25); background:rgba(255,255,255,.12); display:flex; align-items:center; justify-content:center; cursor:pointer; color:rgba(255,255,255,.85); font-size:14px; transition:.18s; text-decoration:none; }
.nav-icon-btn:hover { background:rgba(255,255,255,.25); color:#fff; }
.nav-avatar { width:36px; height:36px; border-radius:50%; background:var(--gold); display:flex; align-items:center; justify-content:center; color:var(--blue-dark); font-weight:800; font-size:14px; text-decoration:none; }

/* ============================================================ */
/* PAGE HEADER */
/* ============================================================ */
.page-header { background:linear-gradient(135deg,var(--blue-dark),var(--blue) 60%,var(--blue-mid)); padding:24px 32px; }
.ph-eyebrow { display:inline-flex; align-items:center; gap:6px; background:rgba(245,166,35,.18); border:1px solid rgba(245,166,35,.4); color:var(--gold); font-size:10.5px; font-weight:700; letter-spacing:1px; text-transform:uppercase; padding:3px 11px; border-radius:20px; margin-bottom:10px; }
.ph-title { font-family:'Sora',sans-serif; font-size:22px; font-weight:800; color:#fff; margin-bottom:4px; }
.ph-sub   { font-size:13px; color:rgba(255,255,255,.65); }

/* ============================================================ */
/* PAGE BODY & FORM CARD */
/* ============================================================ */
.page-body { flex:1; padding:28px 32px 48px; max-width:900px; width:100%; margin:0 auto; }

/* Setiap kartu berisi satu kelompok field */
.form-card { background:var(--card); border:1px solid var(--border); border-radius:var(--r); box-shadow:var(--sh); overflow:hidden; margin-bottom:20px; }

/* Header setiap kartu */
.form-section-head { padding:16px 24px; border-bottom:1px solid var(--border); background:#f8fafc; display:flex; align-items:center; gap:10px; }
.form-section-head i    { color:var(--blue-mid); font-size:15px; }
.form-section-head span { font-size:13.5px; font-weight:700; color:#0a0f1e; }

.form-body { padding:24px; }

/* Grid 2 kolom untuk field dalam kartu */
.form-grid { display:grid; grid-template-columns:1fr 1fr; gap:18px; }
.form-group { display:flex; flex-direction:column; gap:6px; }
.form-group.span2 { grid-column:1/-1; } /* Field penuh 2 kolom */

label { font-size:12.5px; font-weight:700; color:#334155; }
label span.req { color:#e53935; margin-left:2px; } /* Tanda * merah */

/* ============================================================ */
/* INPUT & SELECT */
/* ============================================================ */
.form-control { padding:10px 14px; border:1.5px solid var(--border); border-radius:9px; font-size:13px; font-family:inherit; color:#0a0f1e; background:#f8fafc; transition:.18s; outline:none; width:100%; }
.form-control:focus { border-color:var(--blue-mid); background:#fff; box-shadow:0 0 0 3px rgba(0,119,192,.12); }

/* Input tanggal dengan ikon kalender di kanan */
.form-control.flatpickr-input {
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3' y='4' width='18' height='18' rx='2' ry='2'%3E%3C/rect%3E%3Cline x1='16' y1='2' x2='16' y2='6'%3E%3C/line%3E%3Cline x1='8' y1='2' x2='8' y2='6'%3E%3C/line%3E%3Cline x1='3' y1='10' x2='21' y2='10'%3E%3C/line%3E%3C/svg%3E");
    background-repeat: no-repeat; background-position: right 14px center;
    padding-right: 36px; cursor: pointer;
}

/* Dropdown select dengan ikon panah di kanan */
select.form-control {
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%2364748b' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
    background-repeat: no-repeat; background-position: right 12px center;
    padding-right: 32px;
}

/* ============================================================ */
/* UPLOAD BOX — Kotak drag & drop untuk file PDF */
/* ============================================================ */
.upload-box {
    border: 2px dashed var(--border); border-radius: 9px;
    padding: 18px; text-align: center; cursor: pointer;
    transition: .18s; background: #f8fafc; position: relative;
}
.upload-box:hover { border-color:var(--blue-mid); background:#e8f2fc; }

/* Input file tersembunyi di balik kotak visual */
.upload-box input[type=file] { position:absolute; inset:0; opacity:0; cursor:pointer; width:100%; height:100%; }
.upload-box i       { font-size:22px; color:#94a3b8; display:block; margin-bottom:6px; }
.upload-box .ub-label { font-size:12.5px; font-weight:600; color:#475569; }
.upload-box .ub-hint  { font-size:11px; color:#94a3b8; margin-top:3px; }

/* Tampilan saat file sudah dipilih — berubah hijau */
.upload-box.has-file { border-color:#1db954; background:#edfbf3; }
.upload-box.has-file i { color:#1db954; }
.upload-box.has-file .ub-label { color:#14803c; }

/* ============================================================ */
/* ALERT ERROR */
/* ============================================================ */
.alert-error { background:#fdecea; border:1px solid #fca5a5; border-radius:9px; padding:14px 18px; margin-bottom:20px; font-size:13px; color:#b91c1c; }
.alert-error ul { margin:6px 0 0 16px; }

/* ============================================================ */
/* TOMBOL */
/* ============================================================ */
.btn-row     { display:flex; gap:10px; align-items:center; justify-content:flex-end; padding-top:6px; }
.btn-primary { padding:11px 24px; background:var(--blue); color:#fff; border:none; border-radius:9px; font-size:13.5px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:8px; transition:.18s; text-decoration:none; }
.btn-primary:hover { background:var(--blue-dark); }
.btn-outline  { padding:11px 20px; background:var(--card); color:#334155; border:1.5px solid var(--border); border-radius:9px; font-size:13px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:7px; transition:.18s; text-decoration:none; }
.btn-outline:hover { border-color:var(--blue-mid); color:var(--blue); background:#e8f2fc; }

.hint { font-size:11px; color:#64748b; margin-top:2px; }

/* ============================================================ */
/* FOOTER */
/* ============================================================ */
.page-footer { background:var(--card); border-top:1px solid var(--border); padding:16px 28px; display:flex; align-items:center; justify-content:space-between; font-size:11.5px; color:#334155; }

/* ============================================================ */
/* MODAL TAMBAH PERUSAHAAN — Pop-up tanpa pindah halaman */
/* opacity:0 + pointer-events:none = tersembunyi tapi ada di DOM */
/* ============================================================ */
.modal-overlay {
    position:fixed; inset:0;
    background:rgba(10,15,30,0.6); backdrop-filter:blur(4px);
    z-index:999;
    display:flex; align-items:center; justify-content:center;
    opacity:0; pointer-events:none; /* Tersembunyi secara default */
    transition:0.25s ease;
}
.modal-overlay.open { opacity:1; pointer-events:auto; } /* Tampil saat class 'open' ditambahkan */

.modal-box { background:var(--card); width:100%; max-width:460px; border-radius:var(--r); box-shadow:0 10px 30px rgba(0,0,0,0.15); overflow:hidden; transform:scale(0.92); transition:0.25s ease; }
.modal-overlay.open .modal-box { transform:scale(1); } /* Animasi zoom in saat modal dibuka */

.modal-head  { padding:16px 24px; background:#f8fafc; border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; }
.modal-title { font-size:14px; font-weight:700; color:#0a0f1e; }
.modal-close { background:none; border:none; font-size:18px; color:#94a3b8; cursor:pointer; transition:0.15s; }
.modal-close:hover { color:#64748b; }
.modal-body  { padding:24px; }

/* ============================================================ */
/* RESPONSIVE */
/* ============================================================ */
@media (max-width:700px) {
    .form-grid { grid-template-columns:1fr; } /* 1 kolom di HP */
    .page-body { padding:16px; }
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
        <div class="nav-divider"></div>
        <!-- Halaman ini bagian dari Monitoring, link Monitoring di-active -->
        <a href="perusahaan.php" class="nav-link"><i class="fa-solid fa-building"></i> Perusahaan</a>
        <a href="users.php"      class="nav-link"><i class="fa-solid fa-users"></i> Kelola User</a>
    </div>
    <div class="navbar-right">
        <div class="nav-date"><i class="fa-regular fa-calendar" style="margin-right:5px"></i><?= date('d M Y') ?></div>
        <a href="profile.php"    class="nav-avatar"><?= strtoupper(substr($nama, 0, 1)) ?></a>
        <a href="api/logout.php" class="nav-icon-btn" title="Logout"><i class="fa-solid fa-right-from-bracket"></i></a>
    </div>
</nav>

<!-- ============================================================ -->
<!-- PAGE HEADER -->
<!-- ============================================================ -->
<div class="page-header">
    <div class="ph-eyebrow"><i class="fa-solid fa-plus"></i> Form Input</div>
    <h1 class="ph-title">Tambah Kontrak Baru</h1>
    <p class="ph-sub">Isi semua data kontrak pengadaan barang/jasa dengan lengkap dan benar</p>
</div>

<!-- ============================================================ -->
<!-- KONTEN UTAMA -->
<!-- ============================================================ -->
<div class="page-body">

    <!-- Tampilkan daftar error jika ada -->
    <?php if (!empty($errors)): ?>
    <div class="alert-error">
        <strong><i class="fa-solid fa-circle-exclamation"></i> Terdapat kesalahan:</strong>
        <ul>
            <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <!-- enctype="multipart/form-data" wajib ada untuk upload file -->
    <form method="POST" enctype="multipart/form-data">

        <!-- ── KARTU 1: Data Utama ── -->
        <div class="form-card">
            <div class="form-section-head">
                <i class="fa-solid fa-file-contract"></i>
                <span>Data Utama Kontrak</span>
            </div>
            <div class="form-body">
                <div class="form-grid">

                    <!-- Dropdown vendor — diisi dari $vendors -->
                    <div class="form-group span2">
                        <label>Nama Vendor / Perusahaan <span class="req">*</span></label>
                        <select name="perusahaan_id" id="perusahaan_id" class="form-control" required>
                            <option value="">— Pilih Perusahaan —</option>
                            <?php foreach ($vendors as $v): ?>
                            <!-- Tandai 'selected' jika sebelumnya sudah dipilih (saat form dikembalikan karena error) -->
                            <option value="<?= $v['id'] ?>" <?= (($_POST['perusahaan_id'] ?? 0) == $v['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($v['nama']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <!-- Link ini membuka modal pop-up, bukan pindah halaman -->
                        <span class="hint">Belum ada?
                            <a href="javascript:void(0)" onclick="openVendorModal()" style="color:var(--blue-mid);font-weight:600">
                                <i class="fa-solid fa-plus-circle"></i> Tambah perusahaan baru
                            </a> secara langsung.
                        </span>
                    </div>

                    <div class="form-group">
                        <label>Nomor Kontrak <span class="req">*</span></label>
                        <input type="text" name="nomor_kontrak" class="form-control"
                               placeholder="Contoh: 0001.Pj/DAN.01.01/F11010000/2026"
                               value="<?= htmlspecialchars($_POST['nomor_kontrak'] ?? '') ?>" required>
                    </div>

                    <!-- Dropdown UP3 -->
                    <div class="form-group">
                        <label>UP3 <span class="req">*</span></label>
                        <select name="up3" class="form-control" required>
                            <option value="">— Pilih UP3 —</option>
                            <?php foreach ($up3List as $u): ?>
                            <option value="<?= $u ?>" <?= (($_POST['up3'] ?? '') === $u) ? 'selected' : '' ?>><?= $u ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Dropdown jenis barang -->
                    <div class="form-group">
                        <label>Jenis Barang / Jasa</label>
                        <select name="jenis_barang" class="form-control">
                            <option value="">— Pilih Jenis —</option>
                            <?php foreach ($jenisList as $j): ?>
                            <option value="<?= $j ?>" <?= (($_POST['jenis_barang'] ?? '') === $j) ? 'selected' : '' ?>><?= $j ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Status Kontrak <span class="req">*</span></label>
                        <select name="status" class="form-control" required>
                            <option value="Aktif"    <?= (($_POST['status'] ?? 'Aktif') === 'Aktif')    ? 'selected' : '' ?>>Aktif</option>
                            <option value="Berakhir" <?= (($_POST['status'] ?? '')      === 'Berakhir') ? 'selected' : '' ?>>Berakhir</option>
                        </select>
                    </div>

                </div>
            </div>
        </div>

        <!-- ── KARTU 2: Tanggal & Nilai ── -->
        <div class="form-card">
            <div class="form-section-head">
                <i class="fa-solid fa-calendar-days"></i>
                <span>Tanggal &amp; Nilai Kontrak</span>
            </div>
            <div class="form-body">
                <div class="form-grid">

                    <!-- Input tanggal menggunakan Flatpickr (kalender pop-up) -->
                    <div class="form-group">
                        <label>Tanggal Mulai <span class="req">*</span></label>
                        <input type="text" name="tanggal_mulai" id="tanggal_mulai" class="form-control"
                               placeholder="dd/mm/yyyy"
                               value="<?= htmlspecialchars($_POST['tanggal_mulai'] ?? '') ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Tanggal Selesai <span class="req">*</span></label>
                        <input type="text" name="tanggal_selesai" id="tanggal_selesai" class="form-control"
                               placeholder="dd/mm/yyyy"
                               value="<?= htmlspecialchars($_POST['tanggal_selesai'] ?? '') ?>" required>
                    </div>

                    <!-- Input nilai diformat otomatis oleh JavaScript saat diketik -->
                    <div class="form-group span2">
                        <label>Nilai Kontrak (Rp) <span class="req">*</span></label>
                        <input type="text" name="nilai_kontrak" id="nilai_kontrak" class="form-control"
                               placeholder="Contoh: 500.000.000"
                               value="<?= htmlspecialchars($_POST['nilai_kontrak'] ?? '') ?>">
                        <span class="hint">Masukkan angka saja, titik sebagai pemisah ribuan.</span>
                    </div>

                    <div class="form-group span2">
                        <label>Keterangan (opsional)</label>
                        <textarea name="keterangan" class="form-control" rows="3"
                                  placeholder="Catatan tambahan mengenai kontrak ini..."><?= htmlspecialchars($_POST['keterangan'] ?? '') ?></textarea>
                    </div>

                </div>
            </div>
        </div>

        <!-- ── KARTU 3: Upload Dokumen PDF ── -->
        <div class="form-card">
            <div class="form-section-head">
                <i class="fa-solid fa-paperclip"></i>
                <span>Upload Dokumen Kontrak (PDF, maks. 10 MB)</span>
            </div>
            <div class="form-body">
                <div class="form-grid">

                    <!-- Setiap upload-box: input file tersembunyi di balik tampilan visual -->
                    <div class="form-group">
                        <label>File Kontrak Rinci</label>
                        <div class="upload-box" id="box-kr">
                            <input type="file" name="file_kr" accept=".pdf" onchange="markUpload(this,'box-kr')">
                            <i class="fa-solid fa-file-pdf"></i>
                            <div class="ub-label" id="lbl-kr">Klik atau seret file PDF</div>
                            <div class="ub-hint">Format: PDF · Maks 10MB</div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>File Bank Garansi</label>
                        <div class="upload-box" id="box-ba-efektif">
                            <input type="file" name="file_ba_efektif" accept=".pdf" onchange="markUpload(this,'box-ba-efektif')">
                            <i class="fa-solid fa-file-pdf"></i>
                            <div class="ub-label" id="lbl-ba-efektif">Klik atau seret file PDF</div>
                            <div class="ub-hint">Format: PDF · Maks 10MB</div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>File Amandemen</label>
                        <div class="upload-box" id="box-amandemen">
                            <input type="file" name="file_amandemen" accept=".pdf" onchange="markUpload(this,'box-amandemen')">
                            <i class="fa-solid fa-file-pdf"></i>
                            <div class="ub-label" id="lbl-amandemen">Klik atau seret file PDF</div>
                            <div class="ub-hint">Format: PDF · Maks 10MB</div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>File BA (Berita Acara)</label>
                        <div class="upload-box" id="box-ba">
                            <input type="file" name="file_bg" accept=".pdf" onchange="markUpload(this,'box-ba')">
                            <i class="fa-solid fa-file-pdf"></i>
                            <div class="ub-label" id="lbl-ba">Klik atau seret file PDF</div>
                            <div class="ub-hint">Format: PDF · Maks 10MB</div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- Tombol Batal & Simpan -->
        <div class="btn-row">
            <a href="monitoring.php" class="btn-outline">
                <i class="fa-solid fa-arrow-left"></i> Batal
            </a>
            <button type="submit" class="btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> Simpan Kontrak
            </button>
        </div>

    </form>
</div>

<!-- ============================================================ -->
<!-- MODAL POP-UP TAMBAH PERUSAHAAN                               -->
<!-- Muncul tanpa pindah halaman, data dikirim via AJAX           -->
<!-- ============================================================ -->
<div class="modal-overlay" id="vendorModal">
    <div class="modal-box">
        <div class="modal-head">
            <span class="modal-title"><i class="fa-solid fa-building"></i> Tambah Perusahaan Baru</span>
            <button class="modal-close" onclick="closeVendorModal()">&times;</button>
        </div>
        <div class="modal-body">
            <!-- Alert error di dalam modal, terpisah dari alert di halaman utama -->
            <div id="modal-alert" style="display:none;" class="alert-error"></div>

            <div class="form-group">
                <label>Nama Perusahaan / Vendor <span class="req">*</span></label>
                <input type="text" id="modal_nama_perusahaan" class="form-control" placeholder="Masukkan nama vendor...">
            </div>
            <div class="btn-row" style="margin-top:20px;">
                <button type="button" class="btn-outline" onclick="closeVendorModal()">Batal</button>
                <button type="button" class="btn-primary" id="btn-save-vendor" onclick="saveVendorAjax()">
                    <i class="fa-solid fa-check"></i> Simpan
                </button>
            </div>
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

<!-- Flatpickr: library kalender untuk input tanggal -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<!-- ============================================================ -->
<!-- JAVASCRIPT -->
<!-- ============================================================ -->
<script>
// ── Tandai upload box saat file dipilih ──
// Mengubah tampilan kotak dari abu-abu ke hijau + nama file
function markUpload(input, boxId) {
    const box   = document.getElementById(boxId);
    const lblId = boxId.replace('box-', 'lbl-'); // Contoh: 'box-kr' → 'lbl-kr'
    const lbl   = document.getElementById(lblId);

    if (input.files && input.files[0]) {
        box.classList.add('has-file');        // Ubah warna kotak jadi hijau
        lbl.textContent = input.files[0].name; // Tampilkan nama file
    } else {
        box.classList.remove('has-file');
        lbl.textContent = 'Klik atau seret file PDF';
    }
}

// ── Format input nilai kontrak dengan titik ribuan ──
// Contoh: ketik "500000000" → otomatis jadi "500.000.000"
document.getElementById('nilai_kontrak').addEventListener('input', function() {
    let v     = this.value.replace(/\D/g, ''); // Hapus semua bukan angka
    this.value = v.replace(/\B(?=(\d{3})+(?!\d))/g, '.'); // Tambah titik setiap 3 digit
});

// ── Inisialisasi Flatpickr untuk input tanggal ──
// dateFormat: format yang dikirim ke server (Y-m-d = 2026-01-31)
// altFormat : format yang ditampilkan ke user (d/m/Y = 31/01/2026)
const configTanggal = {
    dateFormat: "Y-m-d",
    altInput:   true,
    altFormat:  "d/m/Y",
    allowInput: true
};
flatpickr("#tanggal_mulai",   configTanggal);
flatpickr("#tanggal_selesai", configTanggal);

// ── Buka modal tambah perusahaan ──
function openVendorModal() {
    // Reset isi modal sebelum dibuka
    document.getElementById('modal-alert').style.display          = 'none';
    document.getElementById('modal_nama_perusahaan').value        = '';
    document.getElementById('vendorModal').classList.add('open'); // Tampilkan modal
}

// ── Tutup modal ──
function closeVendorModal() {
    document.getElementById('vendorModal').classList.remove('open');
}

// ── Simpan perusahaan baru via AJAX (tanpa reload halaman) ──
function saveVendorAjax() {
    const namaPerusahaan = document.getElementById('modal_nama_perusahaan').value.trim();
    const alertBox       = document.getElementById('modal-alert');
    const saveBtn        = document.getElementById('btn-save-vendor');

    // Validasi sederhana di sisi client sebelum kirim ke server
    if (!namaPerusahaan) {
        alertBox.innerHTML     = 'Nama perusahaan tidak boleh kosong.';
        alertBox.style.display = 'block';
        return;
    }

    // Kunci tombol agar tidak bisa diklik dua kali (double submit)
    saveBtn.disabled  = true;
    saveBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';

    // Kirim data ke api_tambah_perusahaan.php menggunakan Fetch AJAX
    fetch('api_tambah_perusahaan.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body:    'nama=' + encodeURIComponent(namaPerusahaan)
    })
    .then(response => response.json())
    .then(data => {
        saveBtn.disabled  = false;
        saveBtn.innerHTML = '<i class="fa-solid fa-check"></i> Simpan';

        if (data.status === 'success') {
            // Buat option baru dan langsung masukkan ke dropdown di form utama
            const selectDropdown = document.getElementById('perusahaan_id');
            const newOption      = document.createElement('option');
            newOption.value      = data.id;   // ID dari database
            newOption.text       = data.nama; // Nama perusahaan
            newOption.selected   = true;      // Langsung terpilih otomatis

            selectDropdown.add(newOption);
            closeVendorModal(); // Tutup modal setelah berhasil
        } else {
            // Tampilkan pesan error dari server
            alertBox.innerHTML     = data.message || 'Gagal menambahkan data perusahaan.';
            alertBox.style.display = 'block';
        }
    })
    .catch(() => {
        // Jika tidak bisa terhubung ke server
        saveBtn.disabled       = false;
        saveBtn.innerHTML      = '<i class="fa-solid fa-check"></i> Simpan';
        alertBox.innerHTML     = 'Terjadi kesalahan sistem koneksi.';
        alertBox.style.display = 'block';
    });
}
</script>
</body>
</html>