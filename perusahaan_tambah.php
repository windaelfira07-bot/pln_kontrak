<?php
/**
 * perusahaan_tambah.php
 * Form lengkap untuk menambah perusahaan/vendor baru.
 * Hanya bisa diakses oleh admin yang sudah login.
 */

session_start();

// Jika belum login, paksa balik ke halaman login
if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }

// Jika bukan admin, paksa balik ke monitoring (tidak punya akses)
if ($_SESSION['user_role'] !== 'admin') { header('Location: monitoring.php'); exit; }

// Ambil nama user dari session untuk ditampilkan di navbar
$nama_user = $_SESSION['user_nama'] ?? 'Admin';

// Ambil koneksi database
require_once 'config/db.php';

// Tempat menampung pesan error validasi
$errors = [];

// ============================================================
// PROSES FORM — Hanya berjalan jika form dikirim (POST)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Ambil semua field dari form, hapus spasi di awal/akhir
    $nama        = trim($_POST['nama']        ?? '');
    $npwp        = trim($_POST['npwp']        ?? '');
    $alamat      = trim($_POST['alamat']      ?? '');
    $kota        = trim($_POST['kota']        ?? '');
    $provinsi    = trim($_POST['provinsi']    ?? '');
    $telepon     = trim($_POST['telepon']     ?? '');
    $email       = trim($_POST['email']       ?? '');
    $pic_nama    = trim($_POST['pic_nama']    ?? '');
    $pic_jabatan = trim($_POST['pic_jabatan'] ?? '');
    $pic_telepon = trim($_POST['pic_telepon'] ?? '');
    $keterangan  = trim($_POST['keterangan']  ?? '');

    // ============================================================
    // VALIDASI INPUT
    // ============================================================

    // Nama perusahaan wajib diisi
    if (!$nama) $errors[] = 'Nama perusahaan wajib diisi.';

    // Jika email diisi, cek formatnya benar
    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL))
        $errors[] = 'Format email tidak valid.';

    // Cek apakah nama perusahaan sudah terdaftar di database
    if ($nama) {
        $chk = $pdo->prepare("SELECT id FROM perusahaan WHERE nama = ?");
        $chk->execute([$nama]);
        if ($chk->fetch()) $errors[] = 'Nama perusahaan sudah terdaftar.';
    }

    // ============================================================
    // SIMPAN KE DATABASE — Hanya jika tidak ada error
    // ============================================================
    if (empty($errors)) {
        $pdo->prepare("
            INSERT INTO perusahaan
                (nama, npwp, alamat, kota, provinsi,
                 telepon, email, pic_nama, pic_jabatan, pic_telepon,
                 keterangan, created_at)
            VALUES
                (:nama, :npwp, :alamat, :kota, :prov,
                 :telp, :email, :picn, :picj, :pict,
                 :ket, NOW())
        ")->execute([
            ':nama'   => $nama,    ':npwp'  => $npwp,
            ':alamat' => $alamat,  ':kota'  => $kota,   ':prov'  => $provinsi,
            ':telp'   => $telepon, ':email' => $email,
            ':picn'   => $pic_nama, ':picj' => $pic_jabatan,
            ':pict'   => $pic_telepon, ':ket' => $keterangan,
        ]);

        // Setelah berhasil simpan, redirect ke halaman perusahaan
        // ?msg=tambah_ok dipakai untuk tampilkan notifikasi sukses di sana
        header('Location: perusahaan.php?msg=tambah_ok');
        exit;
    }
}

// ============================================================
// DAFTAR PROVINSI — Untuk dropdown pilihan provinsi
// ============================================================
$provinsiList = [
    'Sumatera Selatan','Jambi','Bengkulu','Lampung','Sumatera Barat',
    'Sumatera Utara','Riau','Kepulauan Riau','Bangka Belitung','Aceh',
    'DKI Jakarta','Jawa Barat','Jawa Tengah','Jawa Timur','DI Yogyakarta',
    'Banten','Bali','Kalimantan Selatan','Kalimantan Timur','Sulawesi Selatan',
    'Lainnya'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Tambah Perusahaan — PLN UID S2JB</title>

<!-- Font Google: Plus Jakarta Sans (teks umum) & Sora (judul) -->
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
body {
    font-family: 'Plus Jakarta Sans', sans-serif;
    background: var(--bg);
    color: #0a0f1e;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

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
.nav-icon-btn { width:36px; height:36px; border-radius:9px; border:1px solid rgba(255,255,255,.25); background:rgba(255,255,255,.12); display:flex; align-items:center; justify-content:center; color:rgba(255,255,255,.85); font-size:14px; transition:.18s; text-decoration:none; }
.nav-icon-btn:hover { background:rgba(255,255,255,.25); color:#fff; }
.nav-avatar { width:36px; height:36px; border-radius:50%; background:var(--gold); display:flex; align-items:center; justify-content:center; color:var(--blue-dark); font-weight:800; font-size:14px; text-decoration:none; }

/* ============================================================ */
/* PAGE HEADER — Banner biru judul halaman */
/* ============================================================ */
.page-header { background:linear-gradient(135deg,var(--blue-dark),var(--blue) 60%,var(--blue-mid)); padding:26px 32px; }
.ph-eyebrow { display:inline-flex; align-items:center; gap:6px; background:rgba(245,166,35,.18); border:1px solid rgba(245,166,35,.4); color:var(--gold); font-size:10.5px; font-weight:700; letter-spacing:1px; text-transform:uppercase; padding:3px 11px; border-radius:20px; margin-bottom:10px; }
.ph-title { font-family:'Sora',sans-serif; font-size:22px; font-weight:800; color:#fff; margin-bottom:4px; }
.ph-sub   { font-size:13px; color:rgba(255,255,255,.65); }

/* ============================================================ */
/* PAGE BODY — Area konten utama */
/* ============================================================ */
.page-body { flex:1; padding:28px 32px 48px; max-width:920px; width:100%; margin:0 auto; }

/* ============================================================ */
/* FORM CARD — Setiap kartu berisi satu kelompok field */
/* ============================================================ */
.form-card { background:var(--card); border:1px solid var(--border); border-radius:var(--r); box-shadow:var(--sh); overflow:hidden; margin-bottom:18px; }

/* Header setiap kartu (ikon + judul kelompok) */
.form-section-head { padding:15px 22px; border-bottom:1px solid var(--border); background:#f8fafc; display:flex; align-items:center; gap:10px; }
.form-section-head i     { color:var(--blue-mid); font-size:15px; }
.form-section-head span  { font-size:13.5px; font-weight:700; color:#0a0f1e; }
.form-section-head small { font-size:11.5px; color:#64748b; margin-left:auto; }

.form-body { padding:22px 24px; }

/* Grid 2 kolom untuk field-field dalam satu kartu */
.form-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
.form-group { display:flex; flex-direction:column; gap:6px; }
.form-group.span2 { grid-column:1/-1; } /* Field yang memakan 2 kolom penuh */

/* Label di atas setiap input */
label { font-size:12.5px; font-weight:700; color:#334155; }
label .req { color:#e53935; margin-left:2px; }            /* Tanda * merah = wajib diisi */
label .opt { font-size:11px; color:#94a3b8; font-weight:400; margin-left:4px; } /* Tanda opsional */

/* ============================================================ */
/* INPUT, SELECT, TEXTAREA */
/* ============================================================ */
.form-control {
    padding:10px 14px;
    border:1.5px solid var(--border);
    border-radius:9px;
    font-size:13px; font-family:inherit;
    color:#0a0f1e; background:#f8fafc;
    transition:.18s; outline:none; width:100%;
}
.form-control:focus { border-color:var(--blue-mid); background:#fff; box-shadow:0 0 0 3px rgba(0,119,192,.12); }
.form-control::placeholder { color:#94a3b8; }

/* Dropdown select dengan ikon panah di kanan */
select.form-control {
    appearance:none;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%2364748b' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
    background-repeat:no-repeat; background-position:right 12px center;
    padding-right:34px; cursor:pointer;
}

textarea.form-control { resize:vertical; min-height:80px; }

/* Input dengan ikon di sebelah kiri */
.input-wrap { position:relative; }
.input-wrap .input-icon { position:absolute; left:13px; top:50%; transform:translateY(-50%); color:#94a3b8; font-size:13px; pointer-events:none; }
.input-wrap .form-control { padding-left:36px; } /* Geser teks ke kanan agar tidak tertimpa ikon */
.input-wrap textarea.form-control { padding-left:36px; padding-top:11px; }

/* Teks petunjuk kecil di bawah input */
.hint { font-size:11px; color:#64748b; margin-top:2px; }

/* ============================================================ */
/* ALERT ERROR — Kotak merah daftar kesalahan validasi */
/* ============================================================ */
.alert-error { background:#fdecea; border:1px solid #fca5a5; border-radius:9px; padding:14px 18px; margin-bottom:20px; font-size:13px; color:#b91c1c; }
.alert-error ul { margin:6px 0 0 18px; }

/* ============================================================ */
/* PREVIEW AVATAR — Kotak pratinjau nama & inisial perusahaan */
/* ============================================================ */
.co-preview { display:flex; align-items:center; gap:14px; padding:16px; background:#f0f6fd; border-radius:10px; border:1.5px solid #bfdbfe; margin-bottom:16px; }
.co-avatar-lg {
    width:52px; height:52px; border-radius:13px;
    background:var(--blue);
    display:flex; align-items:center; justify-content:center;
    font-family:'Sora',sans-serif; font-size:20px; font-weight:800; color:#fff;
    flex-shrink:0; transition:.2s;
}
.co-preview-info { font-size:12.5px; color:#475569; }
.co-preview-info strong { display:block; font-size:14px; color:#0a0f1e; margin-bottom:2px; }

/* ============================================================ */
/* TOMBOL */
/* ============================================================ */
.btn-row { display:flex; gap:10px; align-items:center; justify-content:flex-end; padding-top:4px; }

/* Tombol utama (simpan) */
.btn-primary { padding:11px 26px; background:var(--blue); color:#fff; border:none; border-radius:9px; font-size:13.5px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:8px; transition:.18s; text-decoration:none; }
.btn-primary:hover { background:var(--blue-dark); }

/* Tombol outline (batal) */
.btn-outline { padding:11px 20px; background:var(--card); color:#334155; border:1.5px solid var(--border); border-radius:9px; font-size:13px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:7px; transition:.18s; text-decoration:none; }
.btn-outline:hover { border-color:var(--blue-mid); color:var(--blue); background:#e8f2fc; }

/* ============================================================ */
/* FOOTER */
/* ============================================================ */
.page-footer { background:var(--card); border-top:1px solid var(--border); padding:16px 28px; display:flex; align-items:center; justify-content:space-between; font-size:11.5px; color:#334155; }

/* ============================================================ */
/* BREADCRUMB — Navigasi "Perusahaan > Tambah Perusahaan" */
/* ============================================================ */
.breadcrumb { display:flex; align-items:center; gap:8px; font-size:13px; margin-bottom:20px; flex-wrap:wrap; }
.breadcrumb a { color:var(--blue-mid); text-decoration:none; font-weight:600; }
.breadcrumb a:hover { text-decoration:underline; }
.breadcrumb span { color:#94a3b8; }

.npwp-note { font-size:11px; color:#64748b; margin-top:3px; }

/* ============================================================ */
/* RESPONSIVE — Penyesuaian untuk HP */
/* ============================================================ */
@media (max-width:700px) {
    .form-grid  { grid-template-columns:1fr; } /* 1 kolom di HP */
    .page-body  { padding:16px 14px 40px; }
    .nav-links  { display:none; }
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
        <div class="nav-divider"></div>
        <!-- Halaman ini adalah bagian dari Perusahaan, jadi link ini active -->
        <a href="perusahaan.php" class="nav-link active"><i class="fa-solid fa-building"></i> Perusahaan</a>
        <a href="users.php"      class="nav-link"><i class="fa-solid fa-users"></i> Kelola User</a>
    </div>
    <div class="navbar-right">
        <div class="nav-date"><i class="fa-regular fa-calendar" style="margin-right:5px"></i><?= date('d M Y') ?></div>
        <a href="profile.php"    class="nav-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></a>
        <a href="api/logout.php" class="nav-icon-btn" title="Logout"><i class="fa-solid fa-right-from-bracket"></i></a>
    </div>
</nav>

<!-- ============================================================ -->
<!-- PAGE HEADER -->
<!-- ============================================================ -->
<div class="page-header">
    <div class="ph-eyebrow"><i class="fa-solid fa-plus"></i> Form Input</div>
    <h1 class="ph-title">Tambah Perusahaan / Vendor Baru</h1>
    <p class="ph-sub">Isi data perusahaan rekanan pengadaan barang &amp; PLN UID S2JB</p>
</div>

<!-- ============================================================ -->
<!-- KONTEN UTAMA -->
<!-- ============================================================ -->
<div class="page-body">

    <!-- Navigasi breadcrumb: Perusahaan > Tambah Perusahaan -->
    <div class="breadcrumb">
        <a href="perusahaan.php"><i class="fa-solid fa-building" style="margin-right:4px"></i>Perusahaan</a>
        <span><i class="fa-solid fa-chevron-right" style="font-size:10px"></i></span>
        <span style="color:#334155;font-weight:600">Tambah Perusahaan</span>
    </div>

    <!-- Tampilkan daftar error jika ada, diisi PHP setelah form dikirim -->
    <?php if (!empty($errors)): ?>
    <div class="alert-error">
        <strong><i class="fa-solid fa-circle-exclamation"></i> Ada kesalahan, silakan perbaiki:</strong>
        <ul>
            <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <form method="POST" id="formPerusahaan">

        <!-- Preview nama & inisial perusahaan, diupdate realtime oleh JavaScript -->
        <div class="co-preview" id="preview-wrap">
            <div class="co-avatar-lg" id="preview-avatar">?</div>
            <div class="co-preview-info">
                <strong id="preview-nama">Nama perusahaan akan muncul di sini</strong>
                <span>Rekan Kerja PLN UID S2JB</span>
            </div>
        </div>

        <!-- ── KARTU 1: Data Utama ── -->
        <div class="form-card">
            <div class="form-section-head">
                <i class="fa-solid fa-building"></i>
                <span>Data Utama Perusahaan</span>
            </div>
            <div class="form-body">
                <div class="form-grid">

                    <!-- Nama perusahaan — wajib diisi -->
                    <div class="form-group span2">
                        <label>Nama Perusahaan <span class="req">*</span></label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-building input-icon"></i>
                            <input type="text" name="nama" id="inp-nama" class="form-control"
                                   placeholder="Contoh: PT Maju Jaya Elektrik"
                                   value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>"
                                   oninput="updatePreview()" required>
                        </div>
                        <span class="hint">Isi nama lengkap termasuk badan usaha (PT, CV, UD, dll)</span>
                    </div>

                    <!-- NPWP — opsional, diformat otomatis oleh JavaScript -->
                    <div class="form-group span2">
                        <label>NPWP <span class="opt">(opsional)</span></label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-id-card input-icon"></i>
                            <input type="text" name="npwp" id="inp-npwp" class="form-control"
                                   placeholder="00.000.000.0-000.000"
                                   maxlength="20"
                                   value="<?= htmlspecialchars($_POST['npwp'] ?? '') ?>"
                                   oninput="formatNPWP(this)">
                        </div>
                        <span class="npwp-note">Format: XX.XXX.XXX.X-XXX.XXX (15 digit)</span>
                    </div>

                </div>
            </div>
        </div>

        <!-- ── KARTU 2: Alamat ── -->
        <div class="form-card">
            <div class="form-section-head">
                <i class="fa-solid fa-location-dot"></i>
                <span>Alamat Perusahaan</span>
                <small>Opsional</small>
            </div>
            <div class="form-body">
                <div class="form-grid">

                    <div class="form-group span2">
                        <label>Alamat Lengkap</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-map-marker-alt input-icon" style="top:18px;transform:none"></i>
                            <textarea name="alamat" class="form-control"
                                      placeholder="Jl. Nama Jalan No. XX, Kelurahan, Kecamatan"
                                      rows="2"><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Kota / Kabupaten</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-city input-icon"></i>
                            <input type="text" name="kota" class="form-control"
                                   placeholder="Contoh: Palembang"
                                   value="<?= htmlspecialchars($_POST['kota'] ?? '') ?>">
                        </div>
                    </div>

                    <!-- Dropdown provinsi — diisi dari $provinsiList di PHP -->
                    <div class="form-group">
                        <label>Provinsi</label>
                        <select name="provinsi" class="form-control">
                            <option value="">— Pilih Provinsi —</option>
                            <?php foreach ($provinsiList as $pv): ?>
                            <!-- Jika provinsi ini sama dengan yang dipilih sebelumnya, tandai selected -->
                            <option value="<?= $pv ?>" <?= (($_POST['provinsi'] ?? '') === $pv) ? 'selected' : '' ?>>
                                <?= $pv ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                </div>
            </div>
        </div>

        <!-- ── KARTU 3: Kontak ── -->
        <div class="form-card">
            <div class="form-section-head">
                <i class="fa-solid fa-phone"></i>
                <span>Kontak Perusahaan</span>
                <small>Opsional</small>
            </div>
            <div class="form-body">
                <div class="form-grid">

                    <div class="form-group">
                        <label>Nomor Telepon</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-phone input-icon"></i>
                            <input type="text" name="telepon" class="form-control"
                                   placeholder="Contoh: 0711-123456 atau 08123456789"
                                   value="<?= htmlspecialchars($_POST['telepon'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Email Perusahaan</label>
                        <div class="input-wrap">
                            <i class="fa-regular fa-envelope input-icon"></i>
                            <input type="email" name="email" class="form-control"
                                   placeholder="Contoh: info@perusahaan.com"
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- ── KARTU 4: PIC / Contact Person ── -->
        <div class="form-card">
            <div class="form-section-head">
                <i class="fa-solid fa-user-tie"></i>
                <span>PIC / Contact Person</span>
                <small>Opsional — orang yang bisa dihubungi</small>
            </div>
            <div class="form-body">
                <div class="form-grid">

                    <div class="form-group">
                        <label>Nama PIC</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-user input-icon"></i>
                            <input type="text" name="pic_nama" class="form-control"
                                   placeholder="Nama lengkap contact person"
                                   value="<?= htmlspecialchars($_POST['pic_nama'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Jabatan PIC</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-briefcase input-icon"></i>
                            <input type="text" name="pic_jabatan" class="form-control"
                                   placeholder="Contoh: Direktur, Manager, Staff"
                                   value="<?= htmlspecialchars($_POST['pic_jabatan'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Telepon / WhatsApp PIC</label>
                        <div class="input-wrap">
                            <i class="fa-brands fa-whatsapp input-icon"></i>
                            <input type="text" name="pic_telepon" class="form-control"
                                   placeholder="Contoh: 0812-3456-7890"
                                   value="<?= htmlspecialchars($_POST['pic_telepon'] ?? '') ?>">
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- ── KARTU 5: Keterangan Tambahan ── -->
        <div class="form-card">
            <div class="form-section-head">
                <i class="fa-solid fa-note-sticky"></i>
                <span>Keterangan Tambahan</span>
                <small>Opsional</small>
            </div>
            <div class="form-body">
                <div class="form-group">
                    <label>Catatan / Keterangan</label>
                    <textarea name="keterangan" class="form-control" rows="3"
                              placeholder="Catatan tambahan mengenai perusahaan ini, misalnya: rekanan lama sejak 2018, spesialis panel listrik, dll."><?= htmlspecialchars($_POST['keterangan'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <!-- Tombol Batal & Simpan -->
        <div class="btn-row">
            <a href="perusahaan.php" class="btn-outline">
                <i class="fa-solid fa-arrow-left"></i> Batal
            </a>
            <button type="submit" class="btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> Simpan Perusahaan
            </button>
        </div>

    </form>
</div>

<!-- ============================================================ -->
<!-- FOOTER -->
<!-- ============================================================ -->
<footer class="page-footer">
    <span>PT PLN (Persero) UID Sumatera Selatan, Jambi &amp; Bengkulu — Bidang Niaga</span>
    <span>Sistem Monitoring Kontrak &copy; <?= date('Y') ?></span>
</footer>

<!-- ============================================================ -->
<!-- JAVASCRIPT -->
<!-- ============================================================ -->
<script>
// Daftar warna untuk avatar — dipilih berdasarkan panjang nama
const COLORS = ['#005baa','#0077c0','#1db954','#f59e0b','#7c3aed','#e53935','#0891b2','#be185d'];

/* ── Update preview nama & inisial saat user mengetik ── */
function updatePreview() {
    const nama   = document.getElementById('inp-nama').value.trim();
    const avatar = document.getElementById('preview-avatar');
    const prevNm = document.getElementById('preview-nama');

    if (nama) {
        // Hapus awalan PT/CV/UD agar inisial lebih relevan
        // Contoh: "PT Maju Jaya" → inisial "MA" bukan "PT"
        const clean   = nama.replace(/^(PT|CV|UD|PD)\.?\s*/i, '').trim();
        const inisial = clean.substring(0, 2).toUpperCase() || nama.substring(0, 2).toUpperCase();

        avatar.textContent      = inisial;
        avatar.style.background = COLORS[nama.length % COLORS.length]; // Pilih warna dari array
        prevNm.textContent      = nama;
    } else {
        // Kembalikan ke kondisi awal jika input dikosongkan
        avatar.textContent      = '?';
        avatar.style.background = '#94a3b8';
        prevNm.textContent      = 'Nama perusahaan akan muncul di sini';
    }
}

/* ── Format NPWP otomatis saat user mengetik ── */
// Contoh: ketik "123456789012345" → otomatis jadi "12.345.678.9-012.345"
function formatNPWP(input) {
    let v      = input.value.replace(/\D/g, '').substring(0, 15); // Ambil angka saja, max 15 digit
    let result = '';

    for (let i = 0; i < v.length; i++) {
        // Tambahkan titik dan strip di posisi yang sesuai format NPWP
        if (i === 2 || i === 5 || i === 8) result += '.';
        else if (i === 9)                  result += '-';
        else if (i === 12)                 result += '.';
        result += v[i];
    }

    input.value = result;
}

// Jalankan preview sekali saat halaman dimuat
// Berguna jika ada nilai dari POST (ketika form dikembalikan karena error validasi)
updatePreview();
</script>

</body>
</html>