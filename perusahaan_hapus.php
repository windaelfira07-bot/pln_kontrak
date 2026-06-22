<?php
/**
 * perusahaan_hapus.php
 * Menghapus satu perusahaan berdasarkan ID dari URL (?id=X).
 * Menolak penghapusan jika perusahaan masih punya kontrak terkait (foreign key).
 * Hanya bisa diakses oleh admin yang sudah login.
 */

session_start();

// Jika belum login, paksa balik ke halaman login
if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }

// Jika bukan admin, paksa balik ke monitoring (tidak punya akses)
if ($_SESSION['user_role'] !== 'admin') { header('Location: monitoring.php'); exit; }

// Ambil koneksi database
require_once 'config/db.php';

// Ambil ID perusahaan dari URL
$id = $_GET['id'] ?? null;

if ($id) {
    // ============================================================
    // CEK APAKAH PERUSAHAAN DENGAN ID INI ADA DI DATABASE
    // ============================================================
    $stmt = $pdo->prepare("SELECT id FROM perusahaan WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->fetch()) {
        try {
            // ============================================================
            // COBA HAPUS PERUSAHAAN
            // Jika perusahaan masih punya kontrak terkait di tabel kontrak
            // (foreign key), database akan menolak dan melempar PDOException
            // ============================================================
            $del = $pdo->prepare("DELETE FROM perusahaan WHERE id = ?");
            $del->execute([$id]);

            // Berhasil dihapus
            header('Location: perusahaan.php?msg=hapus_ok');
            exit;

        } catch (PDOException $e) {
            // Kode error 23000 = pelanggaran foreign key constraint
            // Artinya perusahaan ini masih dipakai oleh data kontrak
            if ($e->getCode() == '23000') {
                header('Location: perusahaan.php?msg=fk_error');
                exit;
            }

            // Error database lain yang tidak terduga
            header('Location: perusahaan.php?msg=error');
            exit;
        }
    }
}

// ID tidak ada di URL, atau perusahaan tidak ditemukan di database
header('Location: perusahaan.php?msg=error');
exit;