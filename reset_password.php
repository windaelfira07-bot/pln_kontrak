<?php
/**
 * reset_password.php
 * Halaman yang dibuka user dari link reset password yang dikirim ke email
 * (link ini dibuat oleh api/forgot_password.php).
 * URL akan terlihat seperti: reset_password.php?token=xxxxxxxx
 */

session_start();
require_once 'config/db.php';

// Ambil token dari URL
$token = trim($_GET['token'] ?? '');
$error = '';
$valid = false;
$user  = null;

// ============================================================
// VALIDASI TOKEN
// Cek apakah token ada di tabel password_resets, belum dipakai (used=0),
// dan belum kadaluarsa (expires_at > NOW())
// JOIN ke users untuk mengambil nama pengguna (untuk sapaan)
// ============================================================
if ($token) {
    $stmt = $pdo->prepare(
        "SELECT pr.*, u.nama FROM password_resets pr
         JOIN users u ON u.id = pr.user_id
         WHERE pr.token = ? AND pr.used = 0 AND pr.expires_at > NOW()
         LIMIT 1"
    );
    $stmt->execute([$token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $valid = true;
        $user  = $row; // Berisi data dari password_resets + nama user
    } else {
        $error = 'Link reset tidak valid atau sudah kadaluarsa. Silakan minta ulang.';
    }
} else {
    $error = 'Token tidak ditemukan.';
}

// ============================================================
// PROSES FORM — Hanya berjalan jika method POST DAN token valid
// (mencegah orang menyimpan password baru dengan token yang sudah expired)
// ============================================================
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid) {
    $newPass     = $_POST['password']         ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    // Validasi password baru
    if (strlen($newPass) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($newPass !== $confirmPass) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        // Hash password baru — tidak pernah simpan password polos di database
        $hash = password_hash($newPass, PASSWORD_BCRYPT);
        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $user['user_id']]);

        // Tandai token sebagai sudah dipakai, agar tidak bisa dipakai ulang
        // (mencegah orang lain memakai link yang sama untuk reset lagi)
        $pdo->prepare("UPDATE password_resets SET used = 1 WHERE token = ?")->execute([$token]);

        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/jpeg" href="img/logo-pln.jpg">
    <title>Reset Password — PLN UID S2JB</title>

    <!-- Library ikon Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* ============================================================ */
        /* VARIABEL GLOBAL */
        /* ============================================================ */
        :root {
            --pln-green:      #28a8e0;
            --pln-green-dark: #0077c0;
            --pln-gold:       #fff200;
            --border:         #e0ebe5;
            --text-muted:     #6b7c74;
        }

        /* Reset bawaan browser */
        * { box-sizing: border-box; margin: 0; padding: 0; }

        /* Gaya dasar halaman — konten diposisikan di tengah layar */
        body {
            font-family: 'Segoe UI', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            position: relative;
            overflow: hidden;
        }

        /* ============================================================ */
        /* BACKGROUND — Foto gardu listrik dengan overlay gelap */
        /* ============================================================ */
        .bg-photo {
            position: fixed; inset: 0;
            background-image: url('img/gardu-listrik.jpg');
            background-size: cover; background-position: center;
            transform: scale(1.05); z-index: 0; /* scale agar tidak ada celah putih di tepi saat blur/zoom */
        }
        .bg-overlay {
            position: fixed; inset: 0;
            background: linear-gradient(135deg, rgba(0,75,47,0.82) 0%, rgba(0,30,60,0.75) 100%);
            z-index: 1;
        }

        /* ============================================================ */
        /* CARD UTAMA — Kotak putih berisi form */
        /* ============================================================ */
        .card {
            position: relative; z-index: 10;
            background: rgba(255,255,255,0.97);
            border-radius: 24px; width: 100%; max-width: 420px;
            padding: 2.5rem 2.25rem 2rem;
            box-shadow: 0 25px 60px rgba(0,0,0,0.3);
        }

        /* Logo & nama instansi di bagian atas card */
        .card-logo { text-align: center; margin-bottom: 1.5rem; }
        .logo-icon { width: 80px; height: 80px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: .75rem; }
        .logo-icon img { width: 80px; height: 80px; object-fit: contain; }
        /* Fallback jika logo gagal dimuat — ikon petir dengan latar hijau */
        .logo-icon-fallback {
            width: 72px; height: 72px; background: var(--pln-green); border-radius: 20px;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 32px; color: var(--pln-gold); box-shadow: 0 8px 20px rgba(0,64,103,0.3);
        }
        .card-logo h2 { font-size: 18px; font-weight: 700; color: var(--pln-green-dark); margin-bottom: 2px; }
        .card-logo p  { font-size: 11.5px; color: var(--text-muted); line-height: 1.5; }

        h3   { font-size: 17px; font-weight: 700; color: var(--pln-green-dark); margin-bottom: .4rem; }
        .sub { font-size: 12.5px; color: var(--text-muted); margin-bottom: 1.25rem; line-height: 1.5; }

        /* ============================================================ */
        /* FORM INPUT */
        /* ============================================================ */
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: .5px; margin-bottom: 5px; }

        .input-wrap { position: relative; }
        .input-wrap i.icon-left { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 13px; }
        .input-wrap input {
            width: 100%; padding: 10px 13px 10px 38px;
            border: 1.5px solid var(--border); border-radius: 9px;
            font-size: 13.5px; outline: none; transition: .2s; background: #fafcfb;
        }
        .input-wrap input:focus { border-color: var(--pln-green); background: #fff; box-shadow: 0 0 0 3px rgba(0,103,65,.08); }

        /* Tombol mata untuk show/hide password */
        .toggle-pass { position: absolute; right: 13px; top: 50%; transform: translateY(-50%); cursor: pointer; color: var(--text-muted); font-size: 13px; }

        /* ============================================================ */
        /* TOMBOL & ALERT */
        /* ============================================================ */
        .btn-submit {
            width: 100%; padding: 11px; background: var(--pln-green); color: #fff;
            border: none; border-radius: 10px; font-size: 14px; font-weight: 700; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: .2s; margin-top: .25rem;
        }
        .btn-submit:hover { background: var(--pln-green-dark); }

        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }

        /* ============================================================ */
        /* TAMPILAN SUKSES — Setelah password berhasil diubah */
        /* ============================================================ */
        .success-box { text-align: center; padding: 1rem 0; }
        .success-icon {
            width: 64px; height: 64px; background: #dcfce7; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 28px; color: #16a34a; margin-bottom: 1rem;
        }

        .back-to-login { display: block; text-align: center; margin-top: 1rem; font-size: 13px; color: var(--pln-green); font-weight: 600; text-decoration: none; }
        .back-to-login:hover { text-decoration: underline; }

        .card-footer { text-align: center; font-size: 11px; color: var(--text-muted); margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--border); line-height: 1.6; }
    </style>
</head>
<body>

<!-- Background foto + overlay gelap -->
<div class="bg-photo"></div>
<div class="bg-overlay"></div>

<div class="card">

    <!-- Logo & nama instansi -->
    <div class="card-logo">
        <div class="logo-icon">
            <img src="img/logo-pln.png" alt="Logo PLN"
                 onerror="this.style.display='none'; document.getElementById('logoFallback').style.display='inline-flex';">
            <span id="logoFallback" class="logo-icon-fallback" style="display:none;"><i class="fa-solid fa-bolt"></i></span>
        </div>
        <h2>PLN UID S2JB</h2>
        <p>Sistem Monitoring Kontrak Pengadaan Barang<br>Bidang Niaga</p>
    </div>

    <!-- ============================================================ -->
    <!-- HALAMAN INI MEMILIKI 3 KONDISI TAMPILAN:                      -->
    <!-- 1. $success = true   → Password berhasil diubah              -->
    <!-- 2. !$valid           → Token tidak valid/kadaluarsa           -->
    <!-- 3. else (default)    → Tampilkan form password baru           -->
    <!-- ============================================================ -->

    <?php if ($success): ?>
        <!-- ── KONDISI 1: BERHASIL ── -->
        <div class="success-box">
            <div class="success-icon"><i class="fa-solid fa-shield-check"></i></div>
            <h3>Password Berhasil Diubah!</h3>
            <p class="sub" style="margin-top:.4rem">Password Anda telah diperbarui. Silakan masuk dengan password baru.</p>
        </div>
        <a href="index.php" class="btn-submit" style="text-decoration:none;margin-top:.5rem">
            <i class="fa-solid fa-right-to-bracket"></i> Ke Halaman Login
        </a>

    <?php elseif (!$valid): ?>
        <!-- ── KONDISI 2: TOKEN TIDAK VALID / KADALUARSA ── -->
        <div class="alert alert-error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <a href="index.php" class="back-to-login">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Login
        </a>

    <?php else: ?>
        <!-- ── KONDISI 3: FORM BUAT PASSWORD BARU ── -->
        <h3><i class="fa-solid fa-lock-open" style="color:var(--pln-gold);margin-right:6px"></i>Buat Password Baru</h3>
        <p class="sub">Halo <strong><?= htmlspecialchars($user['nama']) ?></strong>, masukkan password baru Anda di bawah ini.</p>

        <!-- Tampilkan error validasi (misal: password terlalu pendek) -->
        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <!-- Token dikirim ulang via hidden input agar PHP tahu
                 token mana yang sedang diproses saat form di-submit -->
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

            <div class="form-group">
                <label>Password Baru</label>
                <div class="input-wrap">
                    <i class="fa-solid fa-lock icon-left"></i>
                    <input type="password" name="password" id="pass1" placeholder="Minimal 6 karakter" required>
                    <span class="toggle-pass" onclick="togglePass('pass1', this)"><i class="fa-solid fa-eye"></i></span>
                </div>
            </div>

            <div class="form-group">
                <label>Konfirmasi Password</label>
                <div class="input-wrap">
                    <i class="fa-solid fa-lock icon-left"></i>
                    <input type="password" name="confirm_password" id="pass2" placeholder="Ulangi password baru" required>
                    <span class="toggle-pass" onclick="togglePass('pass2', this)"><i class="fa-solid fa-eye"></i></span>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                <i class="fa-solid fa-floppy-disk"></i> Simpan Password Baru
            </button>
        </form>

        <a href="index.php" class="back-to-login" style="margin-top:.75rem">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Login
        </a>
    <?php endif; ?>

    <div class="card-footer">
        PT PLN (Persero) UID Sumatera Selatan, Jambi &amp; Bengkulu<br>
        Bidang Niaga — Sistem Monitoring Kontrak Pengadaan
    </div>
</div>

<script>
// ── Toggle tampilkan/sembunyikan password ──
// Mengubah type input dari "password" ke "text" dan sebaliknya,
// sekaligus mengganti ikon mata (eye <-> eye-slash)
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
</script>
</body>
</html>