<?php
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../config/database.php'; // ini berisi $pdo

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Judul Kolom Excel
$sheet->setCellValue('A1', 'ID');
$sheet->setCellValue('B1', 'Kode Aset');
$sheet->setCellValue('C1', 'Jenis');
$sheet->setCellValue('D1', 'Merk');
$sheet->setCellValue('E1', 'Model');
$sheet->setCellValue('F1', 'Tahun');
$sheet->setCellValue('G1', 'Plat Nomor');
$sheet->setCellValue('H1', 'Warna');
$sheet->setCellValue('I1', 'Kondisi');
$sheet->setCellValue('J1', 'Status');
$sheet->setCellValue('K1', 'Keterangan');
$sheet->setCellValue('L1', 'Created At');
$sheet->setCellValue('M1', 'Updated At');

// Ambil data pakai PDO
$query = "SELECT id, kode_aset, jenis, merk, model, tahun, plat_nomor, warna, kondisi, status, keterangan, created_at, updated_at FROM aset_kendaraan";
$stmt = $pdo->query($query);

$row = 2;
while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $sheet->setCellValue('A' . $row, $data['id']);
    $sheet->setCellValue('B' . $row, $data['kode_aset']);
    $sheet->setCellValue('C' . $row, $data['jenis']);
    $sheet->setCellValue('D' . $row, $data['merk']);
    $sheet->setCellValue('E' . $row, $data['model']);
    $sheet->setCellValue('F' . $row, $data['tahun']);
    $sheet->setCellValue('G' . $row, $data['plat_nomor']);
    $sheet->setCellValue('H' . $row, $data['warna']);
    $sheet->setCellValue('I' . $row, $data['kondisi']);
    $sheet->setCellValue('J' . $row, $data['status']);
    $sheet->setCellValue('K' . $row, $data['keterangan']);
    $sheet->setCellValue('L' . $row, $data['created_at']);
    $sheet->setCellValue('M' . $row, $data['updated_at']);
    $row++;
}

// Auto-size kolom
foreach (range('A', 'M') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Output ke browser
$filename = "aset_kendaraan_" . date('Y-m-d_H-i-s') . ".xlsx";

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
