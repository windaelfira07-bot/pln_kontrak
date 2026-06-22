<?php
/**
 * kontrak_hapus.php
 * Menghapus satu kontrak berdasarkan ID dari URL (?id=X).
 * Menghapus file dokumen PDF dari server sebelum menghapus data dari database.
 * Hanya bisa diakses oleh admin yang sudah login.
 */

session_start();

// Jika belum login, paksa balik ke halaman login
if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }

// Jika bukan admin, paksa balik ke monitoring (tidak punya akses)
if ($_SESSION['user_role'] !== 'admin') { header('Location: monitoring.php'); exit; }

// Ambil koneksi database
require_once 'config/db.php';

// Ambil ID kontrak dari URL, pastikan berupa angka positif
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: monitoring.php'); exit; }

// ============================================================
// AMBIL DATA KONTRAK DARI DATABASE
// Perlu diambil dulu untuk mendapatkan nama file dokumennya
// sebelum datanya dihapus
// ============================================================
$stmt = $pdo->prepare("SELECT * FROM kontrak WHERE id = ?");
$stmt->execute([$id]);
$k = $stmt->fetch();

// Jika ID tidak ditemukan di database, redirect dengan pesan error
if (!$k) {
    header('Location: monitoring.php?msg=not_found');
    exit;
}

// ============================================================
// HAPUS FILE DOKUMEN DARI SERVER
// Dilakukan sebelum hapus database agar nama file masih bisa diakses
// ============================================================
$fileFields = ['file_kr', 'file_ba_efektif', 'file_amandemen', 'file_ba'];

foreach ($fileFields as $field) {
    if (!empty($k[$field])) {
        $path = 'uploads/' . $k[$field];

        // Cek dulu apakah file benar-benar ada sebelum dihapus
        // agar tidak error jika file sudah terhapus sebelumnya
        if (file_exists($path)) {
            unlink($path); // unlink() = fungsi PHP untuk menghapus file
        }
    }
}

// ============================================================
// HAPUS DATA KONTRAK DARI DATABASE
// ============================================================
$pdo->prepare("DELETE FROM kontrak WHERE id = ?")->execute([$id]);

// Redirect ke halaman monitoring dengan pesan sukses
// ?msg=hapus_ok dipakai untuk tampilkan notifikasi di halaman monitoring
header('Location: monitoring.php?msg=hapus_ok');
exit;