<?php
/**
 * index.php
 * Halaman login & registrasi.
 * Jika user sudah login, langsung diarahkan ke dashboard.
 */

session_start();

// Jika sudah login, tidak perlu ke halaman ini — langsung ke dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/jpeg" href="img/logo-pln.jpg">
    <title>Login — Monitoring Kontrak PLN UID S2JB</title>

    <!-- Library ikon Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
    /* ============================================================ */
    /* VARIABEL GLOBAL */
    /* ============================================================ */
    :root {
        --pln-green:      #28a8e0; /* Biru PLN utama */
        --pln-green-dark: #0077c0; /* Biru gelap untuk hover */
        --pln-gold:       #fff200; /* Kuning PLN */
        --border:         #e0ebe5;
        --text-muted:     #6b7c74;
    }

    /* Reset bawaan browser */
    * { box-sizing: border-box; margin: 0; padding: 0; }

    /* Halaman ditengahkan, overflow hidden agar background tidak geser */
    body {
        font-family: 'Segoe UI', sans-serif;
        min-height: 100vh;
        display: flex; align-items: center; justify-content: center;
        position: relative;
        overflow: hidden; /* Card yang scroll, bukan body */
    }

    /* ============================================================ */
    /* BACKGROUND — Foto gardu listrik + overlay gelap */
    /* ============================================================ */
    .bg-photo {
        position: fixed; inset: 0;
        background-image: url('img/gardu-listrik.jpg');
        background-size: cover; background-position: center;
        transform: scale(1.05); /* Sedikit diperbesar agar tidak ada tepi putih */
        z-index: 0;
    }
    /* Lapisan warna di atas foto agar teks terbaca */
    .bg-overlay {
        position: fixed; inset: 0;
        background: linear-gradient(135deg, rgba(0,75,47,0.82) 0%, rgba(0,30,60,0.75) 100%);
        z-index: 1;
    }

    /* ============================================================ */
    /* CARD WRAPPER — Agar card bisa scroll di layar kecil */
    /* ============================================================ */
    .card-wrapper {
        position: relative; z-index: 10;
        width: 100%; max-height: 100vh;
        overflow-y: auto;
        display: flex; align-items: center; justify-content: center;
        padding: 24px 16px;
    }

    /* ============================================================ */
    /* CARD UTAMA — Kotak putih tempat form login & register */
    /* Tinggi tetap (600px) agar login & register sama besar       */
    /* ============================================================ */
    .card {
        background: rgba(255,255,255,0.97);
        border-radius: 24px;
        width: 100%; max-width: 420px;
        height: 600px; /* Tinggi tetap agar tidak berubah saat ganti tab */
        display: flex; flex-direction: column;
        box-shadow: 0 25px 60px rgba(0,0,0,0.3);
        overflow: hidden;
    }

    /* Bagian atas card (logo + tab) — tidak ikut scroll */
    .card-top { padding: 2.5rem 2.25rem 0; flex-shrink: 0; }

    /* Area form — bisa scroll jika konten melebihi tinggi card */
    .card-body {
        flex: 1; overflow-y: auto;
        padding: 0 2.25rem;
        scrollbar-width: thin; /* Firefox: scrollbar tipis */
        scrollbar-color: #d1d5db transparent;
    }
    /* Chrome: styling scrollbar */
    .card-body::-webkit-scrollbar { width: 4px; }
    .card-body::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 4px; }

    /* Footer card — selalu menempel di bawah */
    .card-footer-wrap { flex-shrink: 0; padding: 0 2.25rem 1.5rem; }

    /* ============================================================ */
    /* LOGO & HEADER */
    /* ============================================================ */
    .card-logo { text-align: center; margin-bottom: 1.5rem; }
    .logo-icon { width: 80px; height: 80px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: .75rem; }
    .logo-icon img { width: 80px; height: 80px; object-fit: contain; }

    /* Ditampilkan jika gambar logo gagal dimuat */
    .logo-icon-fallback {
        width: 72px; height: 72px;
        background: var(--pln-green); border-radius: 20px;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 32px; color: var(--pln-gold);
        box-shadow: 0 8px 20px rgba(0,64,103,0.3);
    }
    .card-logo h2 { font-size: 18px; font-weight: 700; color: var(--pln-green-dark); margin-bottom: 2px; }
    .card-logo p  { font-size: 11.5px; color: var(--text-muted); line-height: 1.5; }

    /* ============================================================ */
    /* TAB SWITCH — Tombol pilih antara Login dan Daftar */
    /* ============================================================ */
    .tab-switch { display: flex; background: #f0f4f2; border-radius: 10px; padding: 4px; margin-bottom: 1.5rem; }
    .tab-btn { flex: 1; padding: 8px; border: none; background: none; border-radius: 8px; font-size: 13px; font-weight: 600; color: var(--text-muted); cursor: pointer; transition: .2s; }
    .tab-btn.active { background: #fff; color: var(--pln-green); box-shadow: 0 1px 4px rgba(0,0,0,.1); }

    /* ============================================================ */
    /* FORM PANEL — Hanya satu yang aktif (login atau register) */
    /* ============================================================ */
    .form-panel        { display: none; }
    .form-panel.active { display: block; }

    .form-group { margin-bottom: 1rem; }
    .form-group label { display: block; font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: .5px; margin-bottom: 5px; }

    /* Input dengan ikon di sebelah kiri */
    .input-wrap { position: relative; }
    .input-wrap i.icon-left { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 13px; }
    .input-wrap input { width: 100%; padding: 10px 13px 10px 38px; border: 1.5px solid var(--border); border-radius: 9px; font-size: 13.5px; outline: none; transition: .2s; background: #fafcfb; }
    .input-wrap input:focus { border-color: var(--pln-green); background: #fff; box-shadow: 0 0 0 3px rgba(0,103,65,.08); }

    /* Ikon mata show/hide password */
    .toggle-pass { position: absolute; right: 13px; top: 50%; transform: translateY(-50%); cursor: pointer; color: var(--text-muted); font-size: 13px; }

    /* Link lupa password di bawah input password */
    .forgot-link { text-align: right; margin-top: -4px; margin-bottom: .75rem; }
    .forgot-link a { font-size: 12px; color: var(--pln-green); text-decoration: none; font-weight: 600; }
    .forgot-link a:hover { text-decoration: underline; }

    /* ============================================================ */
    /* TOMBOL SUBMIT */
    /* ============================================================ */
    .btn-submit {
        width: 100%; padding: 11px;
        background: var(--pln-green); color: #fff;
        border: none; border-radius: 10px;
        font-size: 14px; font-weight: 700; cursor: pointer;
        display: flex; align-items: center; justify-content: center; gap: 8px;
        transition: .2s; margin-top: .25rem;
    }
    .btn-submit:hover    { background: var(--pln-green-dark); }
    .btn-submit:disabled { opacity: .7; cursor: not-allowed; }

    /* ============================================================ */
    /* ALERT — Kotak notifikasi sukses/error */
    /* ============================================================ */
    .alert { display: none; align-items: center; gap: 8px; padding: 9px 13px; border-radius: 8px; font-size: 12.5px; margin-bottom: .9rem; }
    .alert.show    { display: flex; }
    .alert-error   { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
    .alert-success { background: #dcfce7; color: #28a8e0; border: 1px solid #bbf7d0; }
    .alert-info    { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }

    /* Teks kecil di bawah card */
    .card-footer { text-align: center; font-size: 11px; color: var(--text-muted); padding-top: 1.25rem; border-top: 1px solid var(--border); line-height: 1.6; }

    /* ============================================================ */
    /* MODAL LUPA PASSWORD */
    /* ============================================================ */
    .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 100; align-items: center; justify-content: center; padding: 16px; }
    .modal-overlay.show { display: flex; }
    .modal-box { position: relative; background: #fff; border-radius: 16px; padding: 2rem; width: 100%; max-width: 400px; box-shadow: 0 20px 50px rgba(0,0,0,.2); }
    .modal-box h3 { font-size: 17px; font-weight: 700; color: var(--pln-green-dark); margin-bottom: .4rem; }
    .modal-box p  { font-size: 12.5px; color: var(--text-muted); margin-bottom: 1.25rem; line-height: 1.5; }
    .modal-close  { position: absolute; top: 1rem; right: 1rem; background: none; border: none; font-size: 18px; cursor: pointer; color: var(--text-muted); }

    /* Titik indikator langkah (step 1 → step 2) */
    .step-indicator { display: flex; align-items: center; gap: 6px; margin-bottom: 1.25rem; }
    .step-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--border); transition: .3s; }
    .step-dot.active { background: var(--pln-green); width: 20px; border-radius: 4px; } /* Titik aktif lebih lebar */
    .step-dot.done   { background: #22c55e; } /* Titik selesai berwarna hijau */

    /* Panel per step dalam modal */
    .modal-step        { display: none; }
    .modal-step.active { display: block; }

    /* Tombol kembali ke step sebelumnya */
    .back-link { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; color: var(--text-muted); cursor: pointer; margin-bottom: 1rem; background: none; border: none; padding: 0; }
    .back-link:hover { color: var(--pln-green-dark); }

    /* Kotak sukses di step 2 modal */
    .success-box { text-align: center; padding: 1rem 0; }
    .success-box .success-icon { width: 60px; height: 60px; background: #dcfce7; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 26px; color: #16a34a; margin-bottom: 1rem; }
    .success-box h4 { font-size: 15px; font-weight: 700; color: var(--pln-green-dark); margin-bottom: .4rem; }
    .success-box p  { font-size: 12.5px; color: var(--text-muted); margin-bottom: 0; }

    /* Email yang dituju ditampilkan tebal */
    .email-highlight { font-weight: 700; color: var(--pln-green-dark); }
    </style>
</head>
<body>

<!-- ============================================================ -->
<!-- BACKGROUND -->
<!-- ============================================================ -->
<div class="bg-photo"></div>
<div class="bg-overlay"></div>

<!-- ============================================================ -->
<!-- CARD LOGIN -->
<!-- ============================================================ -->
<div class="card-wrapper">
<div class="card">

    <!-- Bagian atas: logo + tab (tidak ikut scroll) -->
    <div class="card-top">

        <!-- Logo PLN, jika gagal muat tampilkan ikon fallback -->
        <div class="card-logo">
            <div class="logo-icon">
                <img src="img/logo-pln.jpg" alt="Logo PLN"
                     onerror="this.style.display='none'; document.getElementById('logoFallback').style.display='inline-flex';">
                <span id="logoFallback" class="logo-icon-fallback" style="display:none;">
                    <i class="fa-solid fa-bolt"></i>
                </span>
            </div>
            <h2>PLN UID S2JB</h2>
            <p>Sistem Monitoring Kontrak Pengadaan Barang<br>Bidang Niaga</p>
        </div>

        <!-- Tombol tab: Masuk / Daftar -->
        <div class="tab-switch">
            <button class="tab-btn active" onclick="switchTab('login')">
                <i class="fa-solid fa-right-to-bracket"></i> Masuk
            </button>
            <button class="tab-btn" onclick="switchTab('register')">
                <i class="fa-solid fa-user-plus"></i> Daftar
            </button>
        </div>
    </div>

    <!-- Area form (bisa scroll jika konten panjang) -->
    <div class="card-body">

        <!-- Kotak alert, diisi oleh JavaScript -->
        <div id="alertBox" class="alert" style="margin-top:.75rem"></div>

        <!-- ── FORM LOGIN ── -->
        <div class="form-panel active" id="panel-login">
            <form id="loginForm">
                <div class="form-group">
                    <label>Username</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-user icon-left"></i>
                        <input type="text" id="loginUsername" placeholder="Masukkan username" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-lock icon-left"></i>
                        <input type="password" id="loginPassword" placeholder="Masukkan password" required>
                        <span class="toggle-pass" onclick="togglePass('loginPassword', this)">
                            <i class="fa-solid fa-eye"></i>
                        </span>
                    </div>
                </div>
                <div class="forgot-link">
                    <a href="#" onclick="openForgot(); return false;">Lupa password?</a>
                </div>
                <button type="submit" class="btn-submit" id="btnLogin">
                    <i class="fa-solid fa-right-to-bracket"></i> Masuk
                </button>
            </form>
        </div>

        <!-- ── FORM REGISTER ── -->
        <div class="form-panel" id="panel-register">
            <form id="registerForm">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-id-card icon-left"></i>
                        <input type="text" id="regNama" placeholder="Nama lengkap" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-user icon-left"></i>
                        <input type="text" id="regUsername" placeholder="Buat username" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-envelope icon-left"></i>
                        <input type="email" id="regEmail" placeholder="Email aktif" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-lock icon-left"></i>
                        <input type="password" id="regPassword" placeholder="Minimal 6 karakter" required>
                        <span class="toggle-pass" onclick="togglePass('regPassword', this)">
                            <i class="fa-solid fa-eye"></i>
                        </span>
                    </div>
                </div>
                <button type="submit" class="btn-submit" id="btnRegister">
                    <i class="fa-solid fa-user-plus"></i> Daftar Sekarang
                </button>
                <p style="text-align:center;font-size:12px;color:var(--text-muted);margin-top:.75rem;margin-bottom:.5rem">
                    Akun baru perlu disetujui admin sebelum bisa masuk
                </p>
            </form>
        </div>

    </div><!-- /card-body -->

    <!-- Footer tetap di bawah card -->
    <div class="card-footer-wrap">
        <div class="card-footer">
            PT PLN (Persero) UID Sumatera Selatan, Jambi &amp; Bengkulu<br>
            Bidang Niaga — Sistem Monitoring Kontrak Pengadaan
        </div>
    </div>

</div><!-- /card -->
</div><!-- /card-wrapper -->


<!-- ============================================================ -->
<!-- MODAL LUPA PASSWORD (2 Step)                                 -->
<!-- Step 1: Input email                                          -->
<!-- Step 2: Konfirmasi link terkirim                             -->
<!-- ============================================================ -->
<div class="modal-overlay" id="forgotModal">
    <div class="modal-box">

        <!-- Tombol X tutup modal -->
        <button class="modal-close" onclick="closeForgot()"><i class="fa-solid fa-xmark"></i></button>

        <!-- Indikator titik langkah -->
        <div class="step-indicator">
            <div class="step-dot active" id="dot1"></div>
            <div class="step-dot"        id="dot2"></div>
        </div>

        <!-- Step 1: User masukkan email -->
        <div class="modal-step active" id="modal-step-1">
            <h3><i class="fa-solid fa-key" style="color:var(--pln-gold);margin-right:6px"></i>Lupa Password</h3>
            <p>Masukkan alamat email yang terdaftar. Kami akan mengirimkan link untuk mereset password Anda.</p>

            <!-- Alert khusus di dalam modal (terpisah dari alert di card) -->
            <div id="forgotAlert" class="alert" style="margin-bottom:.9rem"></div>

            <div class="form-group">
                <label>Alamat Email</label>
                <div class="input-wrap">
                    <i class="fa-solid fa-envelope icon-left"></i>
                    <input type="email" id="forgotEmail" placeholder="email@pln.co.id">
                </div>
            </div>
            <button class="btn-submit" id="btnForgotSend" onclick="submitForgot()">
                <i class="fa-solid fa-paper-plane"></i> Kirim Link Reset
            </button>
        </div>

        <!-- Step 2: Konfirmasi sukses -->
        <div class="modal-step" id="modal-step-2">
            <div class="success-box">
                <div class="success-icon"><i class="fa-solid fa-envelope-circle-check"></i></div>
                <h4>Link Reset Terkirim!</h4>
                <p>
                    Link reset password telah dikirim ke<br>
                    <!-- Email yang diisi user ditampilkan di sini oleh JavaScript -->
                    <span class="email-highlight" id="sentEmailDisplay"></span>
                </p>
                <p style="margin-top:.6rem">
                    Periksa kotak masuk (atau folder <em>spam</em>) Anda.<br>
                    Link berlaku selama <strong>30 menit</strong>.
                </p>
            </div>
            <button class="btn-submit" style="margin-top:1.25rem" onclick="closeForgot()">
                <i class="fa-solid fa-check"></i> Selesai
            </button>
            <p style="text-align:center;font-size:12px;color:var(--text-muted);margin-top:.75rem">
                Tidak menerima email?
                <a href="#" onclick="goBackForgot(); return false;" style="color:var(--pln-green);font-weight:600">Kirim ulang</a>
            </p>
        </div>

    </div>
</div>


<!-- ============================================================ -->
<!-- JAVASCRIPT -->
<!-- ============================================================ -->
<script>

// ── Ganti tab antara Login dan Daftar ──
function switchTab(tab) {
    // Tandai tombol tab yang aktif
    document.querySelectorAll('.tab-btn').forEach((b, i) => {
        b.classList.toggle('active',
            (tab === 'login' && i === 0) || (tab === 'register' && i === 1)
        );
    });
    // Tampilkan panel yang sesuai, sembunyikan yang lain
    document.getElementById('panel-login').classList.toggle('active', tab === 'login');
    document.getElementById('panel-register').classList.toggle('active', tab === 'register');
    showAlert('', ''); // Hapus alert saat ganti tab
}

// ── Toggle show/hide password ──
function togglePass(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon  = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}

// ── Tampilkan atau sembunyikan alert di card ──
// type: 'error' | 'success' | 'info'
// msg : string HTML, kosong = sembunyikan
function showAlert(type, msg) {
    const box = document.getElementById('alertBox');
    if (!msg) { box.className = 'alert'; box.textContent = ''; return; }
    box.className = 'alert alert-' + type + ' show';
    box.innerHTML = msg;
}

// ── Proses Login ──
document.getElementById('loginForm').addEventListener('submit', function(e) {
    e.preventDefault(); // Cegah reload halaman

    const btn = document.getElementById('btnLogin');
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';
    btn.disabled  = true;
    showAlert('', '');

    // Kumpulkan data form
    const fd = new FormData();
    fd.append('username', document.getElementById('loginUsername').value);
    fd.append('password', document.getElementById('loginPassword').value);

    // Kirim ke api/login.php, tunggu response JSON
    fetch('api/login.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success') {
                showAlert('success', '<i class="fa-solid fa-check-circle"></i> Login berhasil! Mengalihkan...');
                // Redirect ke dashboard setelah 1 detik
                setTimeout(() => window.location.href = 'dashboard.php', 1000);
            } else {
                showAlert('error', '<i class="fa-solid fa-circle-exclamation"></i> ' + data.message);
                btn.innerHTML = '<i class="fa-solid fa-right-to-bracket"></i> Masuk';
                btn.disabled  = false;
            }
        })
        .catch(() => {
            // Jika tidak bisa terhubung ke server sama sekali
            showAlert('error', '<i class="fa-solid fa-circle-exclamation"></i> Gagal terhubung ke server.');
            btn.innerHTML = '<i class="fa-solid fa-right-to-bracket"></i> Masuk';
            btn.disabled  = false;
        });
});

// ── Proses Register ──
document.getElementById('registerForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const btn = document.getElementById('btnRegister');
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mendaftarkan...';
    btn.disabled  = true;

    const fd = new FormData();
    fd.append('nama',     document.getElementById('regNama').value);
    fd.append('username', document.getElementById('regUsername').value);
    fd.append('email',    document.getElementById('regEmail').value);
    fd.append('password', document.getElementById('regPassword').value);

    fetch('api/register.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success') {
                showAlert('success', '<i class="fa-solid fa-check-circle"></i> Pendaftaran berhasil! Tunggu persetujuan admin.');
                document.getElementById('registerForm').reset(); // Kosongkan form
            } else {
                showAlert('error', '<i class="fa-solid fa-circle-exclamation"></i> ' + data.message);
            }
            btn.innerHTML = '<i class="fa-solid fa-user-plus"></i> Daftar Sekarang';
            btn.disabled  = false;
        })
        .catch(() => {
            showAlert('error', '<i class="fa-solid fa-circle-exclamation"></i> Gagal terhubung ke server.');
            btn.innerHTML = '<i class="fa-solid fa-user-plus"></i> Daftar Sekarang';
            btn.disabled  = false;
        });
});

// ── Buka modal lupa password ──
function openForgot() {
    goBackForgot(); // Selalu mulai dari step 1
    document.getElementById('forgotModal').classList.add('show');
}

// ── Tutup modal lupa password ──
function closeForgot() {
    document.getElementById('forgotModal').classList.remove('show');
}

// ── Reset modal kembali ke step 1 ──
// Dipakai saat buka modal atau klik "Kirim ulang"
function goBackForgot() {
    // Tampilkan step 1, sembunyikan step 2
    document.getElementById('modal-step-1').classList.add('active');
    document.getElementById('modal-step-2').classList.remove('active');

    // Reset indikator titik langkah
    document.getElementById('dot1').classList.add('active');
    document.getElementById('dot1').classList.remove('done');
    document.getElementById('dot2').classList.remove('active', 'done');

    // Bersihkan alert dan input email di dalam modal
    document.getElementById('forgotAlert').className = 'alert';
    document.getElementById('forgotAlert').innerHTML = '';
    document.getElementById('forgotEmail').value     = '';

    // Reset tombol kirim
    const btn     = document.getElementById('btnForgotSend');
    btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Kirim Link Reset';
    btn.disabled  = false;
}

// ── Kirim permintaan reset password ──
function submitForgot() {
    const emailInput = document.getElementById('forgotEmail');
    const alertEl    = document.getElementById('forgotAlert');
    const btn        = document.getElementById('btnForgotSend');
    const email      = emailInput.value.trim();

    // Validasi format email sebelum kirim ke server
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!email) {
        alertEl.className = 'alert alert-error show';
        alertEl.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> Email wajib diisi.';
        return;
    }
    if (!emailRegex.test(email)) {
        alertEl.className = 'alert alert-error show';
        alertEl.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> Format email tidak valid.';
        return;
    }

    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mengirim...';
    btn.disabled  = true;
    alertEl.className = 'alert'; // Sembunyikan alert lama

    const fd = new FormData();
    fd.append('email', email);

    fetch('./api/forgot_password.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success') {
                // Tampilkan email yang dituju di step 2
                document.getElementById('sentEmailDisplay').textContent = email;

                // Pindah ke step 2 (tampilan sukses)
                document.getElementById('modal-step-1').classList.remove('active');
                document.getElementById('modal-step-2').classList.add('active');

                // Update indikator titik: dot1 selesai, dot2 aktif
                document.getElementById('dot1').classList.remove('active');
                document.getElementById('dot1').classList.add('done');
                document.getElementById('dot2').classList.add('active');
            } else {
                // Tampilkan pesan error dari server
                alertEl.className = 'alert alert-error show';
                alertEl.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> ' + data.message;
                btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Kirim Link Reset';
                btn.disabled  = false;
            }
        })
        .catch(() => {
            alertEl.className = 'alert alert-error show';
            alertEl.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> Terjadi kesalahan sistem koneksi.';
            btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Kirim Link Reset';
            btn.disabled  = false;
        });
}

// Tutup modal jika user klik di luar kotak modal (area gelap)
document.getElementById('forgotModal').addEventListener('click', function(e) {
    if (e.target === this) closeForgot();
});
</script>
</body>
</html>