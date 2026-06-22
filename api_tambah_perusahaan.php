<?php
/**
 * api_tambah_perusahaan.php
 * Tambah perusahaan baru secara cepat hanya dengan nama.
 * Dipanggil oleh JavaScript dari form tambah kontrak,
 * tanpa perlu pindah halaman.
 */

session_start();

// Memberitahu browser bahwa response ini berformat JSON
header('Content-Type: application/json');

// ============================================================
// VALIDASI AKSES — Hanya admin yang sudah login yang boleh
// ============================================================
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Akses ditolak.']);
    exit;
}

// Mengambil koneksi database dari file config
require_once 'config/db.php';

// ============================================================
// VALIDASI: Hanya menerima request dengan metode POST
// ============================================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Metode tidak diizinkan.']);
    exit;
}

// Mengambil nama perusahaan dari form, hapus spasi di awal/akhir
$nama = trim($_POST['nama'] ?? '');

// Pastikan nama tidak kosong
if (empty($nama)) {
    echo json_encode(['status' => 'error', 'message' => 'Nama perusahaan wajib diisi.']);
    exit;
}

// ============================================================
// PROSES SIMPAN KE DATABASE
// Dibungkus try/catch untuk menangkap error database
// ============================================================
try {
    // Cek apakah nama perusahaan sudah terdaftar agar tidak duplikat
    $check = $pdo->prepare("SELECT id FROM perusahaan WHERE nama = ?");
    $check->execute([$nama]);
    if ($check->fetch()) {
        echo json_encode(['status' => 'error', 'message' => 'Nama perusahaan sudah terdaftar.']);
        exit;
    }

    // Simpan perusahaan baru ke database (hanya kolom nama)
    $stmt = $pdo->prepare("INSERT INTO perusahaan (nama) VALUES (?)");
    $stmt->execute([$nama]);

    // Ambil ID yang baru saja dibuat oleh database
    $newId = $pdo->lastInsertId();

    // Kirim respon sukses beserta ID dan nama ke JavaScript
    // JavaScript akan pakai data ini untuk langsung isi dropdown di form kontrak
    echo json_encode([
        'status' => 'success',
        'id'     => $newId,
        'nama'   => $nama
    ]);
    exit;

} catch (Exception $e) {
    // Jika ada error database, catat ke log server dan beritahu front-end
    error_log("api_tambah_perusahaan error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Gagal memproses database.']);
    exit;
}