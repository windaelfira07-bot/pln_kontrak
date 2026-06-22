<?php
/**
 * user_terima.php
 * Mengaktifkan akun user yang sedang menunggu persetujuan (status Nonaktif → Aktif).
 * Dipanggil dari modal "Aktifkan Akun?" di halaman users.php.
 * Hanya bisa diakses oleh admin yang sudah login.
 */

session_start();

// Jika belum login, paksa balik ke halaman login
if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }

// Jika bukan admin, paksa balik ke dashboard (tidak punya akses)
if ($_SESSION['user_role'] !== 'admin') { header('Location: dashboard.php'); exit; }

// Ambil koneksi database
require_once 'config/db.php';

// Ambil ID user dari URL
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: users.php'); exit; }

// ============================================================
// CEK APAKAH USER DENGAN ID INI ADA DI DATABASE
// ============================================================
$stmt = $pdo->prepare("SELECT id, nama, status FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

// Jika tidak ditemukan, balik ke daftar user dengan pesan error
if (!$user) {
    header('Location: users.php?msg=not_found');
    exit;
}

// ============================================================
// AKTIFKAN AKUN USER
// Ubah status dari 'Nonaktif' menjadi 'Aktif' agar user bisa login
// ============================================================
$pdo->prepare("UPDATE users SET status = 'Aktif' WHERE id = ?")->execute([$id]);

// Berhasil — balik ke daftar user dengan pesan sukses
header('Location: users.php?msg=terima_ok');
exit;