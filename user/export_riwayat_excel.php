<?php
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

requireUser();

// Get current user's pegawai_id
$stmt_user = $pdo->prepare("SELECT pegawai_id FROM users WHERE id = ?");
$stmt_user->execute([$_SESSION['user_id']]);
$user_data = $stmt_user->fetch();

if (!$user_data || !$user_data['pegawai_id']) {
    die('Error: Data pegawai tidak ditemukan');
}

$pegawai_id = $user_data['pegawai_id'];

// Get user profile
$stmt_profile = $pdo->prepare("SELECT nama, nip, jabatan, unit_kerja FROM pegawai WHERE id = ?");
$stmt_profile->execute([$pegawai_id]);
$user_profile = $stmt_profile->fetch();

if (!$user_profile) {
    die('Error: Profil pegawai tidak ditemukan');
}

// Get riwayat peminjaman
$query = "
    SELECT p.id, p.kendaraan_id, p.pegawai_id, p.tanggal_pinjam, p.tanggal_kembali, 
           p.status, p.tujuan, p.keperluan, p.km_akhir, p.kondisi_kembali, p.keterangan_kembali,
           p.created_at as tanggal_pengajuan,
           ak.merk_type, ak.no_polisi, ak.jenis_kendaraan, ak.tahun,
           CASE 
               WHEN p.status = 'selesai' THEN DATEDIFF(p.tanggal_kembali, p.tanggal_pinjam)
               WHEN p.status = 'dipinjam' THEN DATEDIFF(CURDATE(), p.tanggal_pinjam)
               ELSE NULL
           END as lama_peminjaman_hari
    FROM peminjaman p 
    JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id 
    WHERE p.pegawai_id = ? 
    ORDER BY p.tanggal_pinjam DESC
";

$stmt = $pdo->prepare($query);
$stmt->execute([$pegawai_id]);
$riwayat = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Create new Spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Set document properties
$spreadsheet->getProperties()
    ->setCreator('Sistem Manajemen Aset Dishub')
    ->setTitle('Riwayat Peminjaman Kendaraan - ' . $user_profile['nama'])
    ->setSubject('Laporan Riwayat Peminjaman')
    ->setDescription('Riwayat peminjaman kendaraan untuk pegawai: ' . $user_profile['nama']);

// Header Information
$sheet->setCellValue('A1', 'RIWAYAT PEMINJAMAN KENDARAAN');
$sheet->setCellValue('A2', 'DINAS PERHUBUNGAN');
$sheet->setCellValue('A4', 'Nama Pegawai: ' . $user_profile['nama']);
$sheet->setCellValue('A5', 'NIP: ' . $user_profile['nip']);
$sheet->setCellValue('A6', 'Jabatan: ' . $user_profile['jabatan']);
$sheet->setCellValue('A7', 'Unit Kerja: ' . $user_profile['unit_kerja']);
$sheet->setCellValue('A8', 'Total Peminjaman: ' . count($riwayat) . ' kali');
$sheet->setCellValue('A9', 'Tanggal Export: ' . date('d/m/Y H:i:s'));

// Style header
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
$sheet->getStyle('A2')->getFont()->setBold(true)->setSize(14);
$sheet->getStyle('A4:A9')->getFont()->setBold(true);

// Merge header cells
$sheet->mergeCells('A1:L1');
$sheet->mergeCells('A2:L2');

// Table headers (starting from row 11)
$headers = [
    'A11' => 'No',
    'B11' => 'Tanggal Pengajuan',
    'C11' => 'Kendaraan',
    'D11' => 'Plat Nomor',
    'E11' => 'Jenis',
    'F11' => 'Tujuan',
    'G11' => 'Keperluan',
    'H11' => 'Tanggal Pinjam',
    'I11' => 'Tanggal Kembali',
    'J11' => 'Lama (Hari)',
    'K11' => 'Status',
    'L11' => 'KM Akhir'
];

foreach ($headers as $cell => $header) {
    $sheet->setCellValue($cell, $header);
}

// Style table headers
$sheet->getStyle('A11:L11')->getFont()->setBold(true);
$sheet->getStyle('A11:L11')->getFill()
    ->setFillType(Fill::FILL_SOLID)
    ->getStartColor()->setARGB('FFE2E2E2');

// Add data
$row = 12;
$no = 1;

foreach ($riwayat as $item) {
    $sheet->setCellValue('A' . $row, $no);
    $sheet->setCellValue('B' . $row, date('d/m/Y H:i', strtotime($item['tanggal_pengajuan'])));
    $sheet->setCellValue('C' . $row, $item['merk_type'] . ' (' . $item['tahun'] . ')');
    $sheet->setCellValue('D' . $row, strtoupper($item['no_polisi']));
    $sheet->setCellValue('E' . $row, ucfirst($item['jenis_kendaraan']));
    $sheet->setCellValue('F' . $row, $item['tujuan']);
    $sheet->setCellValue('G' . $row, $item['keperluan']);
    $sheet->setCellValue('H' . $row, $item['tanggal_pinjam'] ? date('d/m/Y', strtotime($item['tanggal_pinjam'])) : '-');
    $sheet->setCellValue('I' . $row, $item['tanggal_kembali'] ? date('d/m/Y', strtotime($item['tanggal_kembali'])) : '-');
    $sheet->setCellValue('J' . $row, $item['lama_peminjaman_hari'] ?: '-');
    
    // Format status
    $status_text = ucfirst(str_replace('_', ' ', $item['status']));
    $sheet->setCellValue('K' . $row, $status_text);
    
    // Color code status
    $statusStyle = $sheet->getStyle('K' . $row);
    switch ($item['status']) {
        case 'selesai':
            $statusStyle->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFD4EDDA'); // Light green
            break;
        case 'dipinjam':
            $statusStyle->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF3CD'); // Light yellow
            break;
        case 'menunggu_persetujuan':
            $statusStyle->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFD1ECF1'); // Light blue
            break;
        case 'ditolak':
            $statusStyle->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFF8D7DA'); // Light red
            break;
    }
    
    $sheet->setCellValue('L' . $row, $item['km_akhir'] ?: '-');
    
    $row++;
    $no++;
}

// Add statistics at the bottom
$stats_row = $row + 2;
$sheet->setCellValue('A' . $stats_row, 'STATISTIK PEMINJAMAN');
$sheet->getStyle('A' . $stats_row)->getFont()->setBold(true)->setSize(14);

$stats_row++;
$status_counts = [];
foreach ($riwayat as $item) {
    $status = ucfirst(str_replace('_', ' ', $item['status']));
    $status_counts[$status] = ($status_counts[$status] ?? 0) + 1;
}

foreach ($status_counts as $status => $count) {
    $sheet->setCellValue('A' . $stats_row, $status . ': ' . $count . ' kali');
    $stats_row++;
}

// Auto-size columns
foreach (range('A', 'L') as $columnID) {
    $sheet->getColumnDimension($columnID)->setAutoSize(true);
}

// Add borders to data table
$last_row = 11 + count($riwayat);
$sheet->getStyle('A11:L' . $last_row)->getBorders()->getAllBorders()
    ->setBorderStyle(Border::BORDER_THIN);

// Set alignment
$sheet->getStyle('A11:L' . $last_row)->getAlignment()
    ->setVertical(Alignment::VERTICAL_CENTER);
$sheet->getStyle('A12:A' . $last_row)->getAlignment()
    ->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Create filename
$filename = 'Riwayat_Peminjaman_' . str_replace(' ', '_', $user_profile['nama']) . '_' . date('Y-m-d_H-i-s') . '.xlsx';

// Set headers for download
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

// Create writer and output
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
?>