<?php
/**
 * laporan.php
 * Halaman laporan monitoring kontrak dengan fitur filter dan export.
 * Bisa menghasilkan file PDF, Excel (.xlsx), Word (.docx), atau tampilan HTML biasa.
 */

// ============================================================
// BAGIAN 0: BOOTSTRAP — Cek login & muat library
// ============================================================
session_start();

// Jika belum login, paksa balik ke halaman login
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Ambil data user dari session untuk navbar
$nama     = $_SESSION['user_nama'] ?? 'Admin';
$role     = $_SESSION['user_role'] ?? 'user';
$username = $_SESSION['username'] ?? '';

// Muat semua library yang diinstall via Composer (PhpSpreadsheet, PhpWord, TCPDF, dll)
// __DIR__ = folder tempat file ini berada, memastikan path selalu benar
$autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
}

// ============================================================
// IMPORT NAMESPACE LIBRARY
// Mendeklarasikan nama pendek agar tidak perlu tulis nama panjang setiap kali
// Contoh: cukup tulis "new Spreadsheet()" bukan "new PhpOffice\PhpSpreadsheet\Spreadsheet()"
// ============================================================
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpWord\PhpWord;

// ============================================================
// BAGIAN 1: KONEKSI DATABASE (menggunakan MySQLi, bukan PDO)
// File ini menggunakan MySQLi karena dibuat terpisah dari config/db.php
// ============================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'pln_kontrak');

// Fungsi koneksi dengan pola Singleton — hanya buat satu koneksi sepanjang request
// "static $db = null" memastikan koneksi tidak dibuat ulang setiap kali fungsi dipanggil
function getDB(): mysqli {
    static $db = null;
    if ($db === null) {
        $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $db->set_charset('utf8mb4');
        if ($db->connect_error) {
            die('Koneksi database gagal: ' . $db->connect_error);
        }
    }
    return $db;
}

// Hitung user yang belum diaktifkan untuk badge notifikasi admin di navbar
$db_instant  = getDB();
$userPending = 0;
$resPending  = $db_instant->query("SELECT COUNT(*) FROM users WHERE status = 'Nonaktif'");
if ($resPending) {
    $userPending = (int)$resPending->fetch_row()[0];
}

// ============================================================
// BAGIAN 2: FUNGSI HELPER — Fungsi kecil yang dipakai berulang
// ============================================================

// Format angka ke format Rupiah dengan pemisah ribuan
// Contoh: 500000000 → "500.000.000"
function rupiahFormat(float $angka): string {
    return number_format($angka, 0, ',', '.');
}

// Bersihkan string dari karakter berbahaya untuk ditampilkan di HTML
// Mencegah serangan XSS (Cross-Site Scripting)
function sanitize(string $val): string {
    return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
}

// Format nomor kontrak — saat ini dikembalikan apa adanya
// Disiapkan jika suatu hari perlu transformasi format nomor kontrak
function formatNoKontrak(string $no): string {
    return $no;
}

// ============================================================
// BAGIAN 3: AMBIL PARAMETER FILTER DARI URL
// Contoh URL: laporan.php?tahun=2025&vendor=3&export=excel
// ============================================================
$filterTahun  = isset($_GET['tahun'])  ? (int)$_GET['tahun']                  : 0;
$filterVendor = isset($_GET['vendor']) ? (int)$_GET['vendor']                  : 0;
$export       = isset($_GET['export']) ? strtolower(trim($_GET['export']))      : '';

// ============================================================
// BAGIAN 4: FUNGSI QUERY DATABASE
// ============================================================

// Ambil data kontrak dari database, dengan filter opsional tahun dan vendor
function getKontrak(int $tahun = 0, int $vendorId = 0): array {
    $db     = getDB();
    $where  = [];
    $params = [];
    $types  = ''; // String tipe data untuk bind_param MySQLi: 'i'=integer, 's'=string

    // Tambahkan kondisi WHERE secara dinamis sesuai filter yang aktif
    if ($tahun > 0) {
        $where[]  = 'YEAR(k.tanggal_mulai) = ?';
        $params[] = $tahun;
        $types   .= 'i';
    }
    if ($vendorId > 0) {
        $where[]  = 'k.perusahaan_id = ?';
        $params[] = $vendorId;
        $types   .= 'i';
    }

    // JOIN kontrak dengan perusahaan untuk mendapatkan nama vendor
    $sql = 'SELECT k.nomor_kontrak, k.tanggal_mulai, k.jenis_barang, p.nama AS pabrikan, k.nilai_kontrak
            FROM kontrak k
            INNER JOIN perusahaan p ON k.perusahaan_id = p.id';

    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY k.tanggal_mulai ASC, k.nomor_kontrak ASC';

    $stmt = $db->prepare($sql);

    // Tampilkan pesan error yang informatif jika query gagal disiapkan
    if ($stmt === false) {
        die('<div style="background:#fee2e2;border:1px solid #ef4444;padding:15px;color:#991b1b;font-family:sans-serif;border-radius:5px;margin:20px;">' .
            '<strong>[Gagal Menyiapkan Query]</strong><br>' .
            'Pesan Error dari MySQL: <code>' . htmlspecialchars($db->error) . '</code>' .
            '</div>');
    }

    // Bind parameter hanya jika ada filter yang aktif
    if ($params) {
        $stmt->bind_param($types, ...$params); // "..." = spread operator, membuka array jadi argumen terpisah
    }

    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); // MYSQLI_ASSOC = hasil sebagai array dengan nama kolom
    $stmt->close();
    return $rows;
}

// Ambil semua vendor/perusahaan untuk dropdown filter
function getVendorList(): array {
    $db   = getDB();
    $res  = $db->query('SELECT id, nama FROM perusahaan ORDER BY nama ASC');
    $list = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $list[] = ['id' => $row['id'], 'nama_perusahaan' => $row['nama']];
        }
    }
    return $list;
}

// Ambil daftar tahun yang ada di data kontrak untuk dropdown filter
function getTahunList(): array {
    $db   = getDB();
    $res  = $db->query('SELECT DISTINCT YEAR(tanggal_mulai) AS thn FROM kontrak WHERE tanggal_mulai IS NOT NULL ORDER BY thn DESC');
    $list = [];
    if ($res) {
        while ($row = $res->fetch_row()) {
            $list[] = (int)$row[0];
        }
    }
    return $list;
}

// ============================================================
// BAGIAN 5: SIAPKAN DATA LAPORAN
// ============================================================

// Waktu saat laporan dibuat, dalam zona waktu Jakarta
$now          = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
$tanggalUnduh = $now->format('d M Y H:i') . ' WIB';

// Ambil data kontrak sesuai filter
$rows       = getKontrak($filterTahun, $filterVendor);
$totalNilai = array_sum(array_column($rows, 'nilai_kontrak')); // Jumlahkan kolom nilai_kontrak

// Ambil nama vendor yang dipilih untuk ditampilkan di keterangan filter
$namaVendorTerpilih = 'Semua Vendor';
if ($filterVendor > 0) {
    $db   = getDB();
    $stmt = $db->prepare('SELECT nama FROM perusahaan WHERE id = ?');
    $stmt->bind_param('i', $filterVendor);
    $stmt->execute();
    $res  = $stmt->get_result()->fetch_assoc();
    if ($res) $namaVendorTerpilih = $res['nama'];
    $stmt->close();
}

// Buat string keterangan filter untuk ditampilkan di header laporan
$kriteria  = [];
if ($filterTahun > 0)  $kriteria[] = 'Tahun: '  . $filterTahun;
if ($filterVendor > 0) $kriteria[] = 'Vendor: ' . $namaVendorTerpilih;
$kriteriaStr = $kriteria ? implode(' | ', $kriteria) : 'Semua Data';

// ============================================================
// BAGIAN 6: EXPORT PDF — Menggunakan library TCPDF
// Berjalan jika ada ?export=pdf di URL, lalu langsung exit
// ============================================================
if ($export === 'pdf') {
    if (!class_exists('TCPDF')) {
        die('TCPDF tidak ditemukan. Silakan install via composer.');
    }

    // Buat dokumen PDF orientasi Landscape, ukuran A4
    $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->SetCreator('PT PLN (PERSERO) UID S2JB');
    $pdf->SetAuthor('Sistem Monitoring Kontrak');
    $pdf->SetTitle('Laporan Monitoring Dokumen Kontrak');
    $pdf->setPrintHeader(false); // Matikan header bawaan TCPDF
    $pdf->setPrintFooter(true);
    $pdf->SetMargins(10, 10, 10);
    $pdf->SetFooterMargin(8);
    $pdf->SetAutoPageBreak(true, 15); // Otomatis ganti halaman jika konten penuh
    $pdf->AddPage();

    // ── Header teks laporan ──
    $pdf->SetFont('helvetica', 'B', 13);
    $pdf->Cell(0, 6, 'PT PLN (PERSERO) UID S2JB', 0, 1, 'C');
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->Cell(0, 6, 'LAPORAN MONITORING DOKUMEN KONTRAK BIDANG NIAGA', 0, 1, 'C');
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(0, 5, 'Divisi Niaga dan Manajemen Pelanggan — Sumatera Selatan, Jambi, dan Bengkulu', 0, 1, 'C');
    $pdf->Ln(2);
    $pdf->SetFont('helvetica', 'B', 8);
    $pdf->Cell(0, 4, 'Tanggal Unduh: ' . $tanggalUnduh . '     Kriteria: ' . $kriteriaStr, 0, 1, 'L');
    $pdf->Ln(2);

    // ── Header tabel ──
    $colW    = [12, 68, 25, 48, 65, 42]; // Lebar setiap kolom dalam mm
    $headers = ['No', 'No Kontrak', 'Tgl Kontrak', 'Pekerjaan', 'Pabrikan', 'Nilai Kontrak (Rp)'];
    $pdf->SetFont('helvetica', 'B', 8);
    $pdf->SetFillColor(0, 119, 192);     // Biru (#0077c0) untuk background header
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetDrawColor(221, 227, 237);

    foreach ($headers as $i => $h) {
        $pdf->Cell($colW[$i], 7, $h, 1, 0, 'C', true); // true = isi background
    }
    $pdf->Ln();

    // ── Baris data ──
    $pdf->SetFont('helvetica', '', 8);
    $pdf->SetTextColor(10, 15, 30);

    foreach ($rows as $i => $r) {
        $fill = ($i % 2 === 1); // Baris ganjil diberi warna abu terang (zebra striping)
        $pdf->SetFillColor(240, 244, 249);
        $tgl  = date('d/m/Y', strtotime($r['tanggal_mulai']));

        $pdf->Cell($colW[0], 6, $i + 1,                                        1, 0, 'C', $fill);
        $pdf->Cell($colW[1], 6, formatNoKontrak($r['nomor_kontrak']),           1, 0, 'L', $fill);
        $pdf->Cell($colW[2], 6, $tgl,                                           1, 0, 'C', $fill);
        $pdf->Cell($colW[3], 6, $r['jenis_barang'],                             1, 0, 'L', $fill);
        $pdf->Cell($colW[4], 6, $r['pabrikan'],                                 1, 0, 'L', $fill);
        $pdf->Cell($colW[5], 6, rupiahFormat((float)$r['nilai_kontrak']),       1, 0, 'R', $fill);
        $pdf->Ln();
    }

    // ── Baris total ──
    $pdf->SetFont('helvetica', 'B', 8);
    $pdf->SetFillColor(0, 91, 170); // Biru gelap (#005baa)
    $pdf->SetTextColor(255, 255, 255);
    $span = $colW[0] + $colW[1] + $colW[2] + $colW[3] + $colW[4]; // Gabung 5 kolom pertama
    $pdf->Cell($span,     6, 'TOTAL NILAI KONTRAK',        1, 0, 'R', true);
    $pdf->Cell($colW[5],  6, rupiahFormat($totalNilai),    1, 1, 'R', true);

    // Kirim file PDF ke browser untuk diunduh ('D' = download)
    $pdf->Output('Laporan_Kontrak_PLN.pdf', 'D');
    exit;
}

// ============================================================
// BAGIAN 7: EXPORT EXCEL — Menggunakan library PhpSpreadsheet
// ============================================================
if ($export === 'excel') {
    if (!class_exists('PhpOffice\PhpSpreadsheet\Spreadsheet')) {
        die('PhpSpreadsheet tidak ditemukan.');
    }

    $spreadsheet = new Spreadsheet();
    $sheet       = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Laporan Kontrak');

    // Atur lebar kolom dalam satuan karakter
    $sheet->getColumnDimension('A')->setWidth(6);
    $sheet->getColumnDimension('B')->setWidth(42);
    $sheet->getColumnDimension('C')->setWidth(14);
    $sheet->getColumnDimension('D')->setWidth(25);
    $sheet->getColumnDimension('E')->setWidth(34);
    $sheet->getColumnDimension('F')->setWidth(22);

    // ── Header teks laporan (baris 1-4) ──
    // mergeCells: gabungkan sel A1 sampai F1 menjadi satu sel besar
    $sheet->mergeCells('A1:F1');
    $sheet->setCellValue('A1', 'PT PLN (PERSERO) UID S2JB');
    $sheet->getStyle('A1')->applyFromArray([
        'font'      => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '005BAA']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    ]);

    $sheet->mergeCells('A2:F2');
    $sheet->setCellValue('A2', 'LAPORAN MONITORING DOKUMEN KONTRAK BIDANG NIAGA');
    $sheet->getStyle('A2')->applyFromArray([
        'font'      => ['bold' => true, 'size' => 11],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    ]);

    $sheet->mergeCells('A3:F3');
    $sheet->setCellValue('A3', 'Divisi Niaga dan Manajemen Pelanggan — Sumatera Selatan, Jambi, dan Bengkulu');
    $sheet->getStyle('A3')->applyFromArray(['alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);

    $sheet->mergeCells('A4:F4');
    $sheet->setCellValue('A4', 'Tanggal Unduh: ' . $tanggalUnduh . '   |   Kriteria: ' . $kriteriaStr);
    $sheet->getStyle('A4')->applyFromArray(['font' => ['bold' => true, 'size' => 9]]);

    // ── Header tabel (baris 6) ──
    $headerRow = 6;
    $headers   = ['No', 'No Kontrak', 'Tgl Kontrak', 'Pekerjaan', 'Pabrikan', 'Nilai Kontrak (Rp)'];
    $cols      = ['A', 'B', 'C', 'D', 'E', 'F'];

    foreach ($headers as $i => $h) {
        $cell = $cols[$i] . $headerRow;
        $sheet->setCellValue($cell, $h);
        $sheet->getStyle($cell)->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0077C0']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DDE3ED']]],
        ]);
    }

    // ── Baris data (mulai baris 7) ──
    $startRow = $headerRow + 1;
    foreach ($rows as $i => $r) {
        $row  = $startRow + $i;
        $fill = ($i % 2 === 1) ? 'F0F4F9' : 'FFFFFF'; // Zebra striping
        $tgl  = date('d/m/Y', strtotime($r['tanggal_mulai']));

        $data = [$i + 1, formatNoKontrak($r['nomor_kontrak']), $tgl, $r['jenis_barang'], $r['pabrikan'], (float)$r['nilai_kontrak']];

        foreach ($cols as $ci => $c) {
            $cell = $c . $row;
            $sheet->setCellValue($cell, $data[$ci]);
            $sheet->getStyle($cell)->applyFromArray([
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $fill]],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DDE3ED']]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ]);
        }

        // Atur alignment khusus per kolom
        $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('C' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('F' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('F' . $row)->getNumberFormat()->setFormatCode('#,##0'); // Format angka ribuan
    }

    // ── Baris total ──
    $totalRow = $startRow + count($rows);
    $sheet->mergeCells('A' . $totalRow . ':E' . $totalRow);
    $sheet->setCellValue('A' . $totalRow, 'TOTAL NILAI KONTRAK');
    $sheet->setCellValue('F' . $totalRow, $totalNilai);
    $totalStyle = [
        'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '005BAA']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DDE3ED']]],
    ];
    $sheet->getStyle('A' . $totalRow . ':F' . $totalRow)->applyFromArray($totalStyle);
    $sheet->getStyle('F' . $totalRow)->getNumberFormat()->setFormatCode('#,##0');

    // Kirim file Excel ke browser untuk diunduh
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="Laporan_Kontrak_PLN.xlsx"');
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output'); // php://output = tulis langsung ke browser
    exit;
}

// ============================================================
// BAGIAN 8: EXPORT WORD — Menggunakan library PhpWord
// ============================================================
if ($export === 'word') {
    if (!class_exists('PhpOffice\PhpWord\PhpWord')) {
        die('PhpWord tidak ditemukan.');
    }

    $phpWord = new PhpWord();
    $phpWord->setDefaultFontName('Arial');
    $phpWord->setDefaultFontSize(10);

    // Buat section dengan orientasi Landscape dan ukuran A4
    $section = $phpWord->addSection([
        'orientation'  => 'landscape',
        'marginLeft'   => 720, 'marginRight'  => 720,
        'marginTop'    => 720, 'marginBottom' => 720,
        'paperSize'    => 'A4',
    ]);

    // ── Header teks laporan ──
    $titleStyle = ['bold' => true, 'size' => 14, 'name' => 'Arial', 'color' => '005BAA'];
    $subStyle   = ['bold' => true, 'size' => 11, 'name' => 'Arial'];
    $smallStyle = ['size' => 9,    'name' => 'Arial'];

    $section->addText('PT PLN (PERSERO) UID S2JB',                                    $titleStyle, ['alignment' => 'center']);
    $section->addText('LAPORAN MONITORING DOKUMEN KONTRAK BIDANG NIAGA',               $subStyle,   ['alignment' => 'center']);
    $section->addText('Divisi Niaga dan Manajemen Pelanggan — Sumatera Selatan, Jambi, dan Bengkulu', $smallStyle, ['alignment' => 'center']);
    $section->addTextBreak(1);
    $section->addText('Tanggal Unduh: ' . $tanggalUnduh, ['bold' => true, 'size' => 9], []);
    $section->addText('Kriteria: '      . $kriteriaStr,  ['bold' => true, 'size' => 9], []);
    $section->addTextBreak(1);

    // ── Definisi style tabel ──
    $tblStyle = [
        'borderSize'       => 6,
        'borderColor'      => 'DDE3ED',
        'cellMarginTop'    => 60, 'cellMarginBottom' => 60,
        'cellMarginLeft'   => 80, 'cellMarginRight'  => 80,
    ];
    $phpWord->addTableStyle('KontrakTable', $tblStyle);
    $table = $section->addTable('KontrakTable');

    // ── Header tabel ──
    $headerBg  = '0077C0';
    $hFontStyle = ['bold' => true, 'color' => 'FFFFFF', 'size' => 9];
    $colWidths  = [500, 3000, 1200, 2200, 3000, 1800]; // Lebar kolom dalam twips (1 inci = 1440 twips)
    $hCells     = ['No', 'No Kontrak', 'Tgl Kontrak', 'Pekerjaan', 'Pabrikan', 'Nilai Kontrak (Rp)'];

    $table->addRow(400);
    foreach ($hCells as $ci => $hc) {
        $cell = $table->addCell($colWidths[$ci], ['bgColor' => $headerBg, 'valign' => 'center']);
        $cell->addText($hc, $hFontStyle, ['alignment' => 'center']);
    }

    // ── Baris data ──
    foreach ($rows as $i => $r) {
        $bg        = ($i % 2 === 1) ? 'F0F4F9' : 'FFFFFF';
        $tgl       = date('d/m/Y', strtotime($r['tanggal_mulai']));
        $cellStyle = ['bgColor' => $bg, 'valign' => 'center'];
        $font      = ['size' => 9];

        $table->addRow();
        $table->addCell($colWidths[0], $cellStyle)->addText($i + 1,                                                      $font, ['alignment' => 'center']);
        $table->addCell($colWidths[1], $cellStyle)->addText(htmlspecialchars(formatNoKontrak($r['nomor_kontrak'])),       $font, ['alignment' => 'left']);
        $table->addCell($colWidths[2], $cellStyle)->addText($tgl,                                                         $font, ['alignment' => 'center']);
        $table->addCell($colWidths[3], $cellStyle)->addText(htmlspecialchars($r['jenis_barang']),                         $font, ['alignment' => 'left']);
        $table->addCell($colWidths[4], $cellStyle)->addText(htmlspecialchars($r['pabrikan']),                             $font, ['alignment' => 'left']);
        $table->addCell($colWidths[5], $cellStyle)->addText('Rp ' . rupiahFormat((float)$r['nilai_kontrak']),            $font, ['alignment' => 'right']);
    }

    // ── Baris total ──
    // gridSpan: gabungkan 5 sel pertama menjadi satu (seperti colspan di HTML)
    $table->addRow();
    $totalSpan = $colWidths[0] + $colWidths[1] + $colWidths[2] + $colWidths[3] + $colWidths[4];
    $table->addCell($totalSpan,     ['bgColor' => '005BAA', 'gridSpan' => 5, 'valign' => 'center'])
          ->addText('TOTAL NILAI KONTRAK', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9], ['alignment' => 'right']);
    $table->addCell($colWidths[5],  ['bgColor' => '005BAA', 'valign' => 'center'])
          ->addText('Rp ' . rupiahFormat($totalNilai), ['bold' => true, 'color' => 'FFFFFF', 'size' => 9], ['alignment' => 'right']);

    // Kirim file Word ke browser untuk diunduh
    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="Laporan_Kontrak_PLN.docx"');
    $objWriter = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
    $objWriter->save('php://output');
    exit;
}

// ============================================================
// Jika tidak ada export, ambil data dropdown untuk form filter
// dan lanjutkan render HTML di bawah
// ============================================================
$tahunList  = getTahunList();
$vendorList = getVendorList();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/jpeg" href="img/logo-pln.jpg">
<title>Laporan Monitoring Kontrak — PLN UID S2JB</title>

<!-- Font Google -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">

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
    --cyan:      #00aadc;
    --gold:      #fff200;
    --bg:        #f0f4f9;
    --card:      #ffffff;
    --text:      #0a0f1e;
    --muted:     #64748b;
    --border:    #dde3ed;
    --r:         12px;
    --sh:        0 2px 16px rgba(0,60,120,.08);
    --nav-h:     62px;
}

/* Reset bawaan browser */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

/* Gaya dasar halaman */
body { font-family:'Plus Jakarta Sans',sans-serif; background:var(--bg); color:var(--text); min-height:100vh; }

/* ============================================================ */
/* NAVBAR */
/* ============================================================ */
.navbar { position:sticky; top:0; z-index:200; height:var(--nav-h); background:var(--blue); display:flex; align-items:center; padding:0 28px; box-shadow:0 2px 16px rgba(0,40,100,.25); }
.navbar-brand { display:flex; align-items:center; gap:10px; text-decoration:none; margin-right:32px; }
.brand-logo { height:36px; object-fit:contain; }
.brand-name { display:flex; flex-direction:column; line-height:1.2; }
.brand-name strong { font-family:'Sora',sans-serif; font-size:14px; font-weight:800; color:#fff; letter-spacing:-.2px; }
.brand-name small  { font-size:10px; color:rgba(255,255,255,.65); font-weight:500; }
.nav-links { display:flex; align-items:center; gap:2px; flex:1; }
.nav-link  { display:flex; align-items:center; gap:7px; padding:8px 14px; border-radius:9px; font-size:13px; font-weight:600; color:rgba(255,255,255,.75); text-decoration:none; transition:.18s; white-space:nowrap; }
.nav-link:hover  { background:rgba(255,255,255,.15); color:#fff; }
.nav-link.active { background:rgba(255,255,255,.22); color:#fff; }
.nav-divider { width:1px; height:24px; background:rgba(255,255,255,.2); margin:0 8px; }

/* Badge angka notifikasi */
.nl-badge { background:var(--gold); color:#0a1628; font-size:9.5px; font-weight:700; padding:1px 6px; border-radius:20px; margin-left:2px; }

.navbar-right { display:flex; align-items:center; gap:10px; margin-left:auto; }
.nav-date     { font-size:12px; color:rgba(255,255,255,.8); background:rgba(255,255,255,.12); padding:6px 14px; border-radius:8px; font-weight:500; }
.nav-avatar   { width:36px; height:36px; border-radius:50%; background:var(--gold); display:flex; align-items:center; justify-content:center; color:var(--blue-dark); font-weight:800; font-size:14px; text-decoration:none; }
.nav-icon-btn { width:36px; height:36px; border-radius:9px; border:1px solid rgba(255,255,255,.25); background:rgba(255,255,255,.12); display:flex; align-items:center; justify-content:center; color:rgba(255,255,255,.85); font-size:14px; text-decoration:none; }
.hamburger    { display:none; background:none; border:none; font-size:20px; color:#fff; cursor:pointer; }

/* ============================================================ */
/* PAGE BODY & KARTU */
/* ============================================================ */
.page-body { padding:24px 20px 40px; max-width:1600px; margin:0 auto; }
.card { background:var(--card); border-radius:var(--r); box-shadow:var(--sh); border:1px solid var(--border); overflow:hidden; margin-bottom:24px; }
.card-header { padding:16px 20px 13px; display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid var(--border); }
.card-title  { font-size:14px; font-weight:700; color:var(--text); display:flex; align-items:center; gap:8px; }
.card-title i { color:var(--blue-mid); }
.card-body { padding:20px; }

/* ============================================================ */
/* KOP LAPORAN — Banner biru di atas halaman */
/* ============================================================ */
.kop-laporan { background:linear-gradient(135deg,#00467f 0%,var(--blue) 100%); color:#fff; padding:24px; border-radius:var(--r); margin-bottom:24px; position:relative; box-shadow:var(--sh); }
.kop-laporan h1 { font-family:'Sora',sans-serif; font-size:20px; font-weight:800; margin-bottom:4px; }
.kop-laporan h2 { font-size:13px; font-weight:600; color:var(--gold); margin-bottom:6px; text-transform:uppercase; letter-spacing:0.5px; }
.kop-laporan p  { font-size:12px; color:rgba(255,255,255,0.75); }

/* Meta info tanggal & kriteria di bawah kop */
.kop-meta { margin-top:14px; padding-top:12px; border-top:1px solid rgba(255,255,255,0.15); display:flex; flex-wrap:wrap; gap:20px; font-size:12px; }
.kop-meta span strong { color:var(--gold); }

/* ============================================================ */
/* FORM FILTER */
/* ============================================================ */
.filter-row { display:flex; flex-wrap:wrap; gap:16px; align-items:flex-end; }
.filter-group { display:flex; flex-direction:column; gap:6px; flex:1; min-width:200px; }
.filter-group label  { font-size:12px; font-weight:700; color:#334155; }
.filter-group select { padding:9px 12px; border:1px solid var(--border); border-radius:8px; font-size:13px; font-weight:500; background:#f8fafc; color:var(--text); outline:none; transition:0.2s; }
.filter-group select:focus { border-color:var(--blue-mid); background:#fff; }
.btn-actions-wrap { display:flex; gap:8px; }

/* ============================================================ */
/* TOMBOL */
/* ============================================================ */
.btn { display:inline-flex; align-items:center; gap:7px; padding:9px 16px; border:none; border-radius:8px; font-size:12.5px; font-weight:700; cursor:pointer; text-decoration:none; transition:.18s; white-space:nowrap; }
.btn-primary { background:var(--blue);    color:#fff; } .btn-primary:hover { background:var(--blue-dark); }
.btn-reset   { background:#cbd5e1;        color:#334155; } .btn-reset:hover { background:#94a3b8; }
.btn-pdf     { background:#dc2626;        color:#fff; } .btn-pdf:hover    { background:#991b1b; }
.btn-excel   { background:#16a34a;        color:#fff; } .btn-excel:hover  { background:#115e59; }
.btn-word    { background:var(--cyan);    color:#fff; } .btn-word:hover   { background:var(--blue-mid); }
.btn-print   { background:#64748b;        color:#fff; }

/* ============================================================ */
/* TABEL DATA KONTRAK */
/* ============================================================ */
.table-card { overflow:hidden; }
.table-wrap { overflow-x:auto; }
.data-table { width:100%; border-collapse:collapse; font-size:12.5px; }
.data-table th { padding:12px 14px; text-align:left; font-size:11px; font-weight:700; color:#fff; text-transform:uppercase; letter-spacing:.5px; background:var(--blue-mid); white-space:nowrap; border:none; }
.data-table td { padding:12px 14px; border-bottom:1px solid var(--border); color:var(--text); vertical-align:middle; }
.data-table tr:last-child td { border-bottom:none; }
.data-table tr:hover td { background:#f0f6fd; }
.nilai-kontrak { font-weight:700; font-size:12.5px; color:var(--blue-dark); white-space:nowrap; }
.center { text-align:center !important; }
.right  { text-align:right  !important; }

/* Baris kosong jika tidak ada data */
.tbl-empty   { text-align:center; color:var(--muted); padding:40px 28px !important; }
.tbl-empty i { font-size:28px; display:block; margin-bottom:8px; opacity:.5; }

/* Baris total di bawah tabel */
.data-table tfoot td { background:#e8f2fc; color:var(--blue-dark); font-weight:800; font-size:13px; padding:14px; border-top:2px solid var(--blue-mid); }

.summary-bar { margin-top:14px; font-size:12.5px; color:var(--muted); }
.summary-bar strong { color:var(--blue-dark); }

/* ============================================================ */
/* FOOTER */
/* ============================================================ */
.page-footer { background:var(--card); border-top:1px solid var(--border); padding:16px 28px; display:flex; align-items:center; justify-content:space-between; font-size:11.5px; color:#334155; margin-top:40px; }

/* ============================================================ */
/* MOBILE DRAWER */
/* ============================================================ */
.mobile-drawer  { display:none; position:fixed; inset:0; z-index:300; }
.drawer-overlay { position:absolute; inset:0; background:rgba(0,0,0,.5); }
.drawer-panel   { position:absolute; left:0; top:0; bottom:0; width:260px; background:#0a1628; padding:24px 16px; display:flex; flex-direction:column; gap:4px; }
.drawer-link    { display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:9px; color:rgba(255,255,255,.65); text-decoration:none; font-size:13.5px; }
.drawer-link.active, .drawer-link:hover { background:rgba(0,170,220,.18); color:#fff; }
.drawer-close   { position:absolute; top:16px; right:16px; background:none; border:none; color:#fff; font-size:20px; }

/* ============================================================ */
/* RESPONSIVE */
/* ============================================================ */
@media (max-width:900px) {
    .nav-links        { display:none; }
    .hamburger        { display:block; margin-right:12px; }
    .filter-row       { flex-direction:column; align-items:stretch; }
    .btn-actions-wrap { width:100%; justify-content:flex-end; }
}

/* ============================================================ */
/* PRINT — Sembunyikan elemen yang tidak perlu saat cetak */
/* ============================================================ */
@media print {
    .navbar, .filter-card, .export-card, .page-footer { display:none !important; }
    body { background:#fff; }
    .page-body { padding:0; }
    .card { border:none; box-shadow:none; }
    .kop-laporan { background:#fff !important; color:#000 !important; border:1px solid #000; }
    .kop-laporan h1, .kop-laporan h2, .kop-laporan p { color:#000 !important; }
}
</style>
</head>
<body>

<!-- ============================================================ -->
<!-- NAVBAR -->
<!-- ============================================================ -->
<nav class="navbar">
    <button class="hamburger" onclick="openDrawer()"><i class="fa-solid fa-bars"></i></button>
    <a href="dashboard.php" class="navbar-brand">
        <img src="img/logo-pln.jpg" alt="PLN" class="brand-logo"
             onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
        <span class="brand-logo-fallback" style="display:none;width:36px;height:36px;background:rgba(255,255,255,.2);border-radius:8px;align-items:center;justify-content:center;color:var(--gold);font-size:16px;">
            <i class="fa-solid fa-bolt"></i>
        </span>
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
        <?php if ($role === 'admin'): ?>
        <div class="nav-divider"></div>
        <a href="perusahaan.php" class="nav-link"><i class="fa-solid fa-building"></i> Perusahaan</a>
        <a href="users.php" class="nav-link">
            <i class="fa-solid fa-users"></i> Kelola User
            <?php if ($userPending > 0): ?>
            <span class="nl-badge"><?= $userPending ?></span>
            <?php endif; ?>
        </a>
        <?php endif; ?>
    </div>
    <div class="navbar-right">
        <div class="nav-date"><i class="fa-regular fa-calendar" style="margin-right:5px"></i> <?= date('d M Y') ?></div>
        <a href="profile.php"    class="nav-avatar" title="Profil"><?= strtoupper(substr($nama, 0, 1)) ?></a>
        <a href="api/logout.php" class="nav-icon-btn" title="Logout"><i class="fa-solid fa-right-from-bracket"></i></a>
    </div>
</nav>

<!-- ============================================================ -->
<!-- KONTEN UTAMA -->
<!-- ============================================================ -->
<div class="page-body">

    <!-- Kop laporan — menampilkan nama instansi, judul, dan info filter aktif -->
    <div class="kop-laporan">
        <h1>PT PLN (PERSERO) UID S2JB</h1>
        <h2>Laporan Monitoring Dokumen Kontrak Bidang Niaga</h2>
        <p>Divisi Niaga dan Manajemen Pelanggan — Sumatera Selatan, Jambi, dan Bengkulu</p>
        <div class="kop-meta">
            <span><i class="fa-regular fa-clock"></i> <strong>Tanggal Unduh:</strong> <?= sanitize($tanggalUnduh) ?></span>
            <span><i class="fa-solid fa-filter"></i>  <strong>Kriteria Filter:</strong> <?= sanitize($kriteriaStr) ?></span>
        </div>
    </div>

    <!-- Kartu Filter — form untuk memfilter data berdasarkan tahun dan vendor -->
    <div class="card filter-card">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-magnifying-glass"></i> Filter &amp; Pembatasan Data</div>
        </div>
        <div class="card-body">
            <!-- Method GET agar filter tersimpan di URL dan bisa dibagikan/dibookmark -->
            <form method="GET" action="">
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="tahun">Tahun Kontrak</label>
                        <select name="tahun" id="tahun">
                            <option value="0">-- Semua Tahun --</option>
                            <?php foreach ($tahunList as $t): ?>
                            <!-- Tandai 'selected' pada tahun yang sedang aktif -->
                            <option value="<?= $t ?>" <?= $filterTahun == $t ? 'selected' : '' ?>><?= $t ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="vendor">Vendor / Mitra Perusahaan</label>
                        <select name="vendor" id="vendor">
                            <option value="0">-- Semua Vendor --</option>
                            <?php foreach ($vendorList as $v): ?>
                            <option value="<?= $v['id'] ?>" <?= $filterVendor == $v['id'] ? 'selected' : '' ?>>
                                <?= sanitize($v['nama_perusahaan']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="btn-actions-wrap">
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-filter"></i> Tampilkan</button>
                        <!-- Reset = kembali ke laporan.php tanpa parameter -->
                        <a href="laporan.php" class="btn btn-reset"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Kartu Export — tombol unduh dalam berbagai format -->
    <div class="card export-card">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-file-export"></i> Unduh Dokumen Eksternal</div>
        </div>
        <div class="card-body" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
            <span style="font-size:13px;font-weight:600;color:var(--muted);margin-right:8px;">Format Dokumen:</span>
            <!-- Filter tahun & vendor ikut disertakan di URL export agar data yang diunduh sesuai filter -->
            <a class="btn btn-pdf"   href="?export=pdf&tahun=<?= $filterTahun ?>&vendor=<?= $filterVendor ?>"><i class="fa-solid fa-file-pdf"></i> Format PDF</a>
            <a class="btn btn-excel" href="?export=excel&tahun=<?= $filterTahun ?>&vendor=<?= $filterVendor ?>"><i class="fa-solid fa-file-excel"></i> Format Excel (.xlsx)</a>
            <a class="btn btn-word"  href="?export=word&tahun=<?= $filterTahun ?>&vendor=<?= $filterVendor ?>"><i class="fa-solid fa-file-word"></i> Format Word (.docx)</a>
            <!-- window.print() memicu dialog cetak browser -->
            <button class="btn btn-print" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak Langsung</button>
        </div>
    </div>

    <!-- Kartu Tabel Data Kontrak -->
    <div class="card table-card">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-table-list"></i> Lembar Ringkasan Data Kontrak Terfilter</div>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="center" style="width:50px">No</th>
                        <th>No Kontrak</th>
                        <th class="center">Tgl Kontrak</th>
                        <th>Pekerjaan / Jenis Barang</th>
                        <th>Pabrikan (Vendor)</th>
                        <th class="right">Nilai Kontrak</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                    <!-- Tampilkan pesan jika tidak ada data yang cocok dengan filter -->
                    <tr>
                        <td colspan="6" class="tbl-empty">
                            <i class="fa-solid fa-folder-open"></i>
                            Tidak ada data kontrak yang cocok dengan parameter filter.
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($rows as $i => $r): ?>
                    <tr>
                        <td class="center" style="font-weight:600;color:var(--muted);"><?= $i + 1 ?></td>
                        <td style="font-weight:600;font-size:12px;"><?= sanitize(formatNoKontrak($r['nomor_kontrak'])) ?></td>
                        <!-- Konversi format tanggal dari database (Y-m-d) ke tampilan (d/m/Y) -->
                        <td class="center"><?= date('d/m/Y', strtotime($r['tanggal_mulai'])) ?></td>
                        <td><?= sanitize($r['jenis_barang']) ?></td>
                        <td style="font-weight:500;"><?= sanitize($r['pabrikan']) ?></td>
                        <td class="right nilai-kontrak">Rp <?= rupiahFormat((float)$r['nilai_kontrak']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>

                <!-- Baris total hanya ditampilkan jika ada data -->
                <?php if (!empty($rows)): ?>
                <tfoot>
                    <tr>
                        <td colspan="5" class="right">TOTAL NILAI KONTRAK TERHITUNG</td>
                        <td class="right" style="font-size:14px;">Rp <?= rupiahFormat($totalNilai) ?></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <!-- Ringkasan jumlah baris di bawah tabel -->
    <div class="summary-bar">
        Menampilkan total <strong><?= count($rows) ?></strong> kontrak sesuai filter aktif.
    </div>
</div>

<!-- ============================================================ -->
<!-- FOOTER -->
<!-- ============================================================ -->
<footer class="page-footer">
    <span>PT PLN (Persero) UID Sumatera Selatan, Jambi &amp; Bengkulu — Bidang Niaga</span>
    <span>Sistem Monitoring Kontrak &copy; <?= date('Y') ?></span>
</footer>

<!-- ============================================================ -->
<!-- MOBILE DRAWER -->
<!-- ============================================================ -->
<div class="mobile-drawer" id="mobileDrawer">
    <div class="drawer-overlay" onclick="closeDrawer()"></div>
    <div class="drawer-panel">
        <button class="drawer-close" onclick="closeDrawer()"><i class="fa-solid fa-xmark"></i></button>
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid rgba(255,255,255,.1)">
            <div style="width:38px;height:38px;border-radius:50%;background:var(--gold);display:flex;align-items:center;justify-content:center;color:var(--blue-dark);font-weight:800">
                <?= strtoupper(substr($nama, 0, 1)) ?>
            </div>
            <div>
                <div style="color:#fff;font-weight:700;font-size:13px"><?= htmlspecialchars($nama) ?></div>
                <div style="color:rgba(255,255,255,.45);font-size:11px;text-transform:capitalize"><?= htmlspecialchars($role) ?></div>
            </div>
        </div>
        <a href="dashboard.php"  class="drawer-link"><i class="fa-solid fa-gauge-high"    style="width:18px"></i> Dashboard</a>
        <a href="monitoring.php" class="drawer-link"><i class="fa-solid fa-file-contract" style="width:18px"></i> Monitoring Kontrak</a>
        <a href="diagram.php"    class="drawer-link"><i class="fa-solid fa-chart-pie"     style="width:18px"></i> Diagram &amp; Statistik</a>
        <a href="about.php"      class="drawer-link"><i class="fa-solid fa-circle-info"   style="width:18px"></i> About</a>
    </div>
</div>

<!-- ============================================================ -->
<!-- JAVASCRIPT — Buka & tutup mobile drawer -->
<!-- ============================================================ -->
<script>
function openDrawer()  { document.getElementById('mobileDrawer').style.display = 'block'; }
function closeDrawer() { document.getElementById('mobileDrawer').style.display = 'none';  }
</script>
</body>
</html>