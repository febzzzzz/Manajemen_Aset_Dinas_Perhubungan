<?php
require_once '../config/auth.php';
require_once '../config/database.php';
require_once '../config/permissions.php';
require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

requireLogin();

// Cek permission untuk monitoring
if (!hasUserPermission($_SESSION['user_id'], 'monitoring_aktivitas')) {
    header('Location: dashboard.php?error=access_denied');
    exit();
}

// Parameter export
$month_filter = $_GET['month'] ?? date('Y-m');
$status_filter = $_GET['status'] ?? 'all';

// Query data
$where_conditions = ["DATE_FORMAT(p.created_at, '%Y-%m') = ?"];
$params = [$month_filter];

if ($status_filter !== 'all') {
    if ($status_filter === 'active') {
        $where_conditions[] = "p.approval_status = 'approved' AND p.status != 'dikembalikan'";
    } else {
        $where_conditions[] = "p.approval_status = ?";
        $params[] = $status_filter;
    }
}

$query = "
    SELECT p.*, 
           ak.kode_aset, ak.merk, ak.model, ak.plat_nomor,
           u.nama as peminjam_nama,
           pg.nama as pegawai_nama, pg.nip, pg.unit_kerja,
           approver.nama as approver_nama
    FROM peminjaman p 
    LEFT JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id 
    LEFT JOIN users u ON p.user_id = u.id
    LEFT JOIN pegawai pg ON u.pegawai_id = pg.id
    LEFT JOIN users approver ON p.approved_by = approver.id
    WHERE " . implode(' AND ', $where_conditions) . "
    ORDER BY p.created_at DESC
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$data = $stmt->fetchAll();

// Create spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Set document properties
$spreadsheet->getProperties()
    ->setCreator('Manajemen Aset Dishub')
    ->setTitle('Laporan Monitoring Peminjaman Kendaraan')
    ->setSubject('Export Data Peminjaman')
    ->setDescription('Data peminjaman kendaraan dinas ' . date('F Y', strtotime($month_filter)));

// Header
$sheet->setCellValue('A1', 'LAPORAN MONITORING PEMINJAMAN KENDARAAN DINAS');
$sheet->setCellValue('A2', 'DINAS PERHUBUNGAN');
$sheet->setCellValue('A3', 'Periode: ' . date('F Y', strtotime($month_filter)));
$sheet->setCellValue('A4', 'Status Filter: ' . ucfirst($status_filter));
$sheet->setCellValue('A5', 'Dicetak pada: ' . date('d/m/Y H:i:s'));

// Style header
$sheet->getStyle('A1:A5')->getFont()->setBold(true);
$sheet->getStyle('A1')->getFont()->setSize(16);
$sheet->getStyle('A2')->getFont()->setSize(14);

// Column headers
$headers = [
    'A7' => 'No',
    'B7' => 'Tanggal Pengajuan',
    'C7' => 'Nama Peminjam',
    'D7' => 'NIP',
    'E7' => 'Unit Kerja',
    'F7' => 'Kode Aset',
    'G7' => 'Merk/Model Kendaraan',
    'H7' => 'Plat Nomor',
    'I7' => 'Tanggal Pinjam',
    'J7' => 'Tanggal Kembali Rencana',
    'K7' => 'Tanggal Kembali Aktual',
    'L7' => 'Keperluan',
    'M7' => 'Status Approval',
    'N7' => 'Approver',
    'O7' => 'Tanggal Approval',
    'P7' => 'Alasan Penolakan',
    'Q7' => 'Status Pengembalian'
];

foreach ($headers as $cell => $header) {
    $sheet->setCellValue($cell, $header);
}

// Style column headers
$headerRange = 'A7:Q7';
$sheet->getStyle($headerRange)->getFill()
    ->setFillType(Fill::FILL_SOLID)
    ->getStartColor()->setRGB('4472C4');
$sheet->getStyle($headerRange)->getFont()
    ->setBold(true)
    ->getColor()->setRGB('FFFFFF');
$sheet->getStyle($headerRange)->getBorders()->getAllBorders()
    ->setBorderStyle(Border::BORDER_THIN);

// Data rows
$row = 8;
$no = 1;

foreach ($data as $item) {
    $sheet->setCellValue('A' . $row, $no);
    $sheet->setCellValue('B' . $row, date('d/m/Y H:i', strtotime($item['created_at'])));
    $sheet->setCellValue('C' . $row, $item['peminjam_nama']);
    $sheet->setCellValue('D' . $row, $item['nip'] ?? '-');
    $sheet->setCellValue('E' . $row, $item['unit_kerja'] ?? '-');
    $sheet->setCellValue('F' . $row, $item['kode_aset']);
    $sheet->setCellValue('G' . $row, $item['merk'] . ' ' . $item['model']);
    $sheet->setCellValue('H' . $row, $item['plat_nomor']);
    $sheet->setCellValue('I' . $row, date('d/m/Y', strtotime($item['tanggal_pinjam'])));
    $sheet->setCellValue('J' . $row, date('d/m/Y', strtotime($item['tanggal_kembali'])));
    $sheet->setCellValue('K' . $row, $item['tanggal_kembali_aktual'] ? date('d/m/Y', strtotime($item['tanggal_kembali_aktual'])) : '-');
    $sheet->setCellValue('L' . $row, $item['keperluan']);
    
    // Status approval dengan warna
    $approval_status = ucfirst($item['approval_status']);
    if ($item['approval_status'] == 'pending') {
        $approval_status = 'Menunggu Approval';
        $sheet->getStyle('M' . $row)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('FFF2CC');
    } elseif ($item['approval_status'] == 'approved') {
        $approval_status = 'Disetujui';
        $sheet->getStyle('M' . $row)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('D5E8D4');
    } elseif ($item['approval_status'] == 'rejected') {
        $approval_status = 'Ditolak';
        $sheet->getStyle('M' . $row)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('F8CECC');
    }
    $sheet->setCellValue('M' . $row, $approval_status);
    
    $sheet->setCellValue('N' . $row, $item['approver_nama'] ?? '-');
    $sheet->setCellValue('O' . $row, $item['approved_at'] ? date('d/m/Y H:i', strtotime($item['approved_at'])) : '-');
    $sheet->setCellValue('P' . $row, $item['rejection_reason'] ?? '-');
    
    // Status pengembalian
    $return_status = '-';
    if ($item['status'] == 'dikembalikan') {
        $return_status = 'Dikembalikan';
        $sheet->getStyle('Q' . $row)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('E1F5FE');
    } elseif ($item['approval_status'] == 'approved') {
        $return_status = 'Sedang Dipinjam';
        $sheet->getStyle('Q' . $row)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('FFF3E0');
    }
    $sheet->setCellValue('Q' . $row, $return_status);
    
    $row++;
    $no++;
}

// Add borders to data
$dataRange = 'A7:Q' . ($row - 1);
$sheet->getStyle($dataRange)->getBorders()->getAllBorders()
    ->setBorderStyle(Border::BORDER_THIN);

// Auto-size columns
foreach (range('A', 'Q') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Add summary
$summaryRow = $row + 2;
$sheet->setCellValue('A' . $summaryRow, 'RINGKASAN:');
$sheet->getStyle('A' . $summaryRow)->getFont()->setBold(true);

$summaryRow++;
$sheet->setCellValue('A' . $summaryRow, 'Total Peminjaman: ' . count($data));

// Count by status
$pending_count = count(array_filter($data, function($item) { return $item['approval_status'] == 'pending'; }));
$approved_count = count(array_filter($data, function($item) { return $item['approval_status'] == 'approved'; }));
$rejected_count = count(array_filter($data, function($item) { return $item['approval_status'] == 'rejected'; }));
$returned_count = count(array_filter($data, function($item) { return $item['status'] == 'dikembalikan'; }));

$summaryRow++;
$sheet->setCellValue('A' . $summaryRow, 'Menunggu Approval: ' . $pending_count);
$summaryRow++;
$sheet->setCellValue('A' . $summaryRow, 'Disetujui: ' . $approved_count);
$summaryRow++;
$sheet->setCellValue('A' . $summaryRow, 'Ditolak: ' . $rejected_count);
$summaryRow++;
$sheet->setCellValue('A' . $summaryRow, 'Dikembalikan: ' . $returned_count);

// Set filename
$filename = 'Monitoring_Peminjaman_' . date('Y-m', strtotime($month_filter)) . '_' . date('YmdHis') . '.xlsx';

// Output
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
?>