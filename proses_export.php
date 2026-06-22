<?php
/**
 * proses_export.php
 * Handler untuk export data kontrak ke Excel (.xlsx) atau PDF (.pdf).
 * Dipanggil dari dashboard/laporan dengan parameter URL:
 *   ?type=excel atau ?type=pdf
 *   ?tahun=2024 (opsional, filter berdasarkan tahun kontrak)
 *   ?vendor=5   (opsional, filter berdasarkan ID perusahaan)
 *
 * CATATAN: File ini menggunakan mysqli (bukan PDO seperti file lain
 * di project ini) dan membuat koneksi database sendiri secara manual.
 * Library Excel: PhpSpreadsheet, Library PDF: TCPDF.
 */

session_start();

// Jika belum login, paksa balik ke halaman login
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// ============================================================
// LOAD LIBRARY EKSPOR VIA COMPOSER AUTOLOAD
// vendor/autoload.php otomatis memuat semua library
// yang sudah di-install lewat composer (PhpSpreadsheet, TCPDF, dll)
// ============================================================
$autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoload)) { require_once $autoload; }

// "use" = memberi nama pendek untuk class yang lokasinya panjang
// Supaya nanti cukup tulis "Spreadsheet" bukan "PhpOffice\PhpSpreadsheet\Spreadsheet"
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

// ============================================================
// 1. KONEKSI DATABASE (manual, pakai mysqli)
// define() membuat konstanta — nilai yang tidak bisa diubah lagi
// setelah didefinisikan
// ============================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'pln_kontrak');

// Fungsi untuk membuat koneksi database baru
function getDB() {
    $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $db->set_charset('utf8mb4'); // Agar karakter spesial (misal "é") tidak rusak
    if ($db->connect_error) { die('Koneksi database gagal'); }
    return $db;
}

// ============================================================
// 2. AMBIL PARAMETER DARI URL
// Contoh: proses_export.php?type=excel&tahun=2024&vendor=3
// ============================================================
$export = isset($_GET['type'])   ? strtolower(trim($_GET['type'])) : '';
$tahun  = isset($_GET['tahun'])  ? (int)$_GET['tahun']  : 0;
$vendor = isset($_GET['vendor']) ? (int)$_GET['vendor'] : 0;

// Tipe export wajib ada, kalau tidak hentikan proses
if (empty($export)) {
    die('Format export tidak ditentukan.');
}

// ============================================================
// 3. QUERY AMBIL DATA KONTRAK SESUAI FILTER
// Menggunakan prepared statement mysqli (cara penulisannya
// berbeda dari PDO, tapi tujuannya sama: mencegah SQL Injection)
// ============================================================
$db     = getDB();
$where  = [];   // Kumpulan kondisi WHERE
$params = [];   // Nilai yang akan dimasukkan ke "?"
$types  = '';   // Tipe data setiap parameter, contoh: 'ii' = dua integer

// Filter berdasarkan tahun kontrak (dari tanggal_mulai)
if ($tahun > 0) {
    $where[]  = 'YEAR(k.tanggal_mulai) = ?';
    $params[] = $tahun;
    $types   .= 'i'; // 'i' = integer
}

// Filter berdasarkan vendor/perusahaan tertentu
if ($vendor > 0) {
    $where[]  = 'k.perusahaan_id = ?';
    $params[] = $vendor;
    $types   .= 'i';
}

// Susun query dasar — join ke tabel perusahaan untuk ambil nama vendor
$sql = 'SELECT k.nomor_kontrak, k.tanggal_mulai, k.jenis_barang, p.nama AS pabrikan, k.nilai_kontrak 
        FROM kontrak k
        INNER JOIN perusahaan p ON k.perusahaan_id = p.id';

// Tambahkan WHERE hanya jika ada filter aktif
if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
$sql .= ' ORDER BY k.tanggal_mulai ASC';

// Siapkan & jalankan query
$stmt = $db->prepare($sql);

// bind_param(...$params) = "spread operator", mengirim semua
// nilai dalam array $params sebagai parameter terpisah
// Hanya dijalankan jika ada filter (supaya tidak error saat $params kosong)
if ($params) { $stmt->bind_param($types, ...$params); }

$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); // Ambil semua baris sebagai array asosiatif
$stmt->close();

// Siapkan info tanggal unduh & total nilai semua kontrak
$now          = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
$tanggalUnduh = $now->format('d M Y H:i') . ' WIB';
$totalNilai   = array_sum(array_column($rows, 'nilai_kontrak')); // Jumlahkan kolom nilai_kontrak dari semua baris

// ============================================================
// 4. EKSPOR KE EXCEL (.XLSX) — menggunakan PhpSpreadsheet
// ============================================================
if ($export === 'excel') {

    // Pastikan library PhpSpreadsheet benar-benar ada
    if (!class_exists('PhpOffice\PhpSpreadsheet\Spreadsheet')) { die('PhpSpreadsheet tidak ditemukan.'); }

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Laporan Kontrak');

    // Atur lebar kolom A-F sesuai kebutuhan masing-masing
    foreach (['A'=>6, 'B'=>42, 'C'=>14, 'D'=>25, 'E'=>34, 'F'=>22] as $col => $width) {
        $sheet->getColumnDimension($col)->setWidth($width);
    }

    // ── Baris 1: Nama instansi (digabung A1:F1) ──
    $sheet->mergeCells('A1:F1');
    $sheet->setCellValue('A1', 'PT PLN (PERSERO) UID S2JB');
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
    $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    // ── Baris 2: Judul laporan (digabung A2:F2) ──
    $sheet->mergeCells('A2:F2');
    $sheet->setCellValue('A2', 'LAPORAN MONITORING DOKUMEN KONTRAK BIDANG NIAGA');
    $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
    $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    // ── Baris 4: Header tabel (No, No Kontrak, dst) ──
    $headers = ['No', 'No Kontrak', 'Tgl Kontrak', 'Pekerjaan', 'Pabrikan', 'Nilai Kontrak (Rp)'];
    $cols    = ['A','B','C','D','E','F'];

    foreach ($headers as $i => $h) {
        $cell = $cols[$i] . '4';
        $sheet->setCellValue($cell, $h);
        // Styling header: tulisan putih tebal, background biru, border tipis
        $sheet->getStyle($cell)->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0077C0']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DDE3ED']]]
        ]);
    }

    // ── Baris 5 dst: isi data kontrak, satu baris per kontrak ──
    $startRow = 5;
    foreach ($rows as $i => $r) {
        $row  = $startRow + $i;
        // Warna selang-seling (zebra striping): baris ganjil abu-abu muda
        $fill = ($i % 2 === 1) ? 'F0F4F9' : 'FFFFFF';
        $tgl  = date('d/m/Y', strtotime($r['tanggal_mulai']));

        // Susun data sesuai urutan kolom A-F
        $data = [$i + 1, $r['nomor_kontrak'], $tgl, $r['jenis_barang'], $r['pabrikan'], (float)$r['nilai_kontrak']];

        foreach ($cols as $ci => $c) {
            $cell = $c . $row;
            $sheet->setCellValue($cell, $data[$ci]);
            $sheet->getStyle($cell)->applyFromArray([
                'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $fill]],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DDE3ED']]]
            ]);
        }

        // Perataan khusus untuk kolom tertentu
        $sheet->getStyle('A'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // No
        $sheet->getStyle('C'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Tanggal
        $sheet->getStyle('F'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);  // Nilai (rata kanan, lazim untuk angka)
        $sheet->getStyle('F'.$row)->getNumberFormat()->setFormatCode('#,##0'); // Format angka dengan pemisah ribuan
    }

    // ── Baris total: jumlah keseluruhan nilai kontrak ──
    $totalRow = $startRow + count($rows);
    $sheet->mergeCells('A'.$totalRow.':E'.$totalRow); // Gabung kolom A-E untuk label "TOTAL NILAI KONTRAK"
    $sheet->setCellValue('A'.$totalRow, 'TOTAL NILAI KONTRAK');
    $sheet->setCellValue('F'.$totalRow, $totalNilai);
    $sheet->getStyle('A'.$totalRow.':F'.$totalRow)->applyFromArray([
        'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '005BAA']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT]
    ]);
    $sheet->getStyle('F'.$totalRow)->getNumberFormat()->setFormatCode('#,##0');

    // ── Kirim file Excel ke browser sebagai download ──
    // Content-Type ini memberi tahu browser "ini file Excel"
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    // Content-Disposition: attachment = buka dialog "Save As" dengan nama file ini
    header('Content-Disposition: attachment; filename="Laporan_Kontrak_PLN.xlsx"');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output'); // Tulis file langsung ke output (bukan ke disk)
    exit;
}

// ============================================================
// 5. EKSPOR KE PDF (.PDF) — menggunakan TCPDF
// ============================================================
if ($export === 'pdf') {

    // Pastikan library TCPDF benar-benar ada
    if (!class_exists('TCPDF')) { die('TCPDF tidak ditemukan.'); }

    // Buat PDF baru: 'L' = Landscape (lebar), 'mm' = satuan milimeter, 'A4' = ukuran kertas
    $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->SetTitle('Laporan Monitoring Dokumen Kontrak');
    $pdf->setPrintHeader(false); // Matikan header/footer otomatis TCPDF
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(10, 10, 10);
    $pdf->AddPage();

    // ── Judul laporan di bagian atas ──
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 6, 'PT PLN (PERSERO) UID S2JB', 0, 1, 'C'); // 0,1,'C' = lebar penuh, ganti baris, rata tengah
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(0, 6, 'LAPORAN MONITORING DOKUMEN KONTRAK BIDANG NIAGA', 0, 1, 'C');
    $pdf->Ln(4); // Beri jarak 4mm sebelum tabel

    // Lebar kolom tabel dalam mm — totalnya harus pas dengan lebar halaman
    $colW = [12, 68, 25, 48, 65, 42];

    // ── Header tabel: tulisan putih di atas background biru ──
    $pdf->SetFont('helvetica', 'B', 8);
    $pdf->SetFillColor(0, 119, 192);     // Warna latar biru (RGB)
    $pdf->SetTextColor(255, 255, 255);   // Warna teks putih

    $headers = ['No', 'No Kontrak', 'Tgl Kontrak', 'Pekerjaan', 'Pabrikan', 'Nilai Kontrak (Rp)'];
    foreach ($headers as $i => $h) {
        // Cell(lebar, tinggi, teks, border, ganti_baris, perataan, isi_warna_latar)
        $pdf->Cell($colW[$i], 7, $h, 1, 0, 'C', true);
    }
    $pdf->Ln(); // Pindah ke baris berikutnya setelah header selesai

    // ── Isi tabel: satu baris per kontrak ──
    $pdf->SetFont('helvetica', '', 8);
    $pdf->SetTextColor(0, 0, 0); // Teks kembali warna hitam

    foreach ($rows as $i => $r) {
        // Baris ganjil (index ganjil) diberi warna latar abu-abu muda (zebra striping)
        $fill = ($i % 2 === 1);
        $pdf->SetFillColor(240, 244, 249);

        $tgl = date('d/m/Y', strtotime($r['tanggal_mulai']));

        $pdf->Cell($colW[0], 6, $i + 1,                                       1, 0, 'C', $fill);
        $pdf->Cell($colW[1], 6, $r['nomor_kontrak'],                          1, 0, 'L', $fill);
        $pdf->Cell($colW[2], 6, $tgl,                                          1, 0, 'C', $fill);
        $pdf->Cell($colW[3], 6, $r['jenis_barang'],                           1, 0, 'L', $fill);
        $pdf->Cell($colW[4], 6, $r['pabrikan'],                               1, 0, 'L', $fill);
        $pdf->Cell($colW[5], 6, number_format($r['nilai_kontrak'], 0, ',', '.'), 1, 0, 'R', $fill);
        $pdf->Ln(); // Pindah ke baris berikutnya
    }

    // ── Baris total nilai kontrak di paling bawah ──
    $pdf->SetFont('helvetica', 'B', 8);
    $pdf->SetFillColor(0, 91, 170);
    $pdf->SetTextColor(255, 255, 255);

    // Gabungkan lebar kolom 0-4 menjadi satu sel besar untuk label "TOTAL NILAI KONTRAK"
    $pdf->Cell($colW[0] + $colW[1] + $colW[2] + $colW[3] + $colW[4], 6, 'TOTAL NILAI KONTRAK', 1, 0, 'R', true);
    $pdf->Cell($colW[5], 6, number_format($totalNilai, 0, ',', '.'), 1, 1, 'R', true);

    // ── Kirim file PDF ke browser sebagai download ──
    // 'D' = Download — buka dialog "Save As" di browser
    $pdf->Output('Laporan_Kontrak_PLN.pdf', 'D');
    exit;
}