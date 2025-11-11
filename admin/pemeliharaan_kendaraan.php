<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'add') {
            // Insert new maintenance record
            $stmt = $pdo->prepare("INSERT INTO pemeliharaan (kendaraan_id, jenis_pemeliharaan, tanggal_pemeliharaan, deskripsi, biaya, bengkel_service, teknisi, kilometer_saat_service, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $biaya = !empty($_POST['biaya']) ? $_POST['biaya'] : 0;
            $bengkel = !empty($_POST['bengkel_service']) ? $_POST['bengkel_service'] : null;
            $teknisi = !empty($_POST['teknisi']) ? $_POST['teknisi'] : null;
            $kilometer = !empty($_POST['kilometer_saat_service']) ? $_POST['kilometer_saat_service'] : null;
            
            $stmt->execute([
                $_POST['kendaraan_id'], 
                $_POST['jenis_pemeliharaan'], 
                $_POST['tanggal_pemeliharaan'], 
                $_POST['deskripsi'], 
                $biaya,
                $bengkel,
                $teknisi,
                $kilometer,
                $_SESSION['user_id'] // Using user_id from session
            ]);
            $success = "Data pemeliharaan berhasil ditambahkan!";
            
        } elseif ($_POST['action'] == 'update_status') {
            // Update maintenance status and details
            $stmt = $pdo->prepare("UPDATE pemeliharaan SET biaya = ?, catatan_teknisi = ?, status = ?, kilometer_saat_service = ?, tanggal_selesai = CASE WHEN ? = 'completed' THEN CURDATE() ELSE tanggal_selesai END WHERE id = ?");
            $new_status = $_POST['new_status'] ?? 'in_progress';
            $kilometer = !empty($_POST['kilometer_saat_service']) ? $_POST['kilometer_saat_service'] : null;
            $stmt->execute([
                $_POST['biaya'], 
                $_POST['catatan_teknisi'], 
                $new_status,
                $kilometer,
                $new_status,
                $_POST['maintenance_id']
            ]);
            $success = "Status pemeliharaan berhasil diupdate!";
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM pemeliharaan WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    $success = "Data pemeliharaan berhasil dihapus!";
}

// Get maintenance data with proper joins
try {
    // Get maintenance data with vehicle information and creator name
    $pemeliharaan_query = "
        SELECT p.*, 
               ak.merk_type, ak.no_polisi, ak.jenis_kendaraan,
               u.nama as created_by_name
        FROM pemeliharaan p 
        LEFT JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id 
        LEFT JOIN users u ON p.created_by = u.id
        ORDER BY p.tanggal_pemeliharaan DESC
    ";
    
    // Get available vehicles for the form
    $kendaraan_query = "
        SELECT id, 
               CONCAT(merk_type, ' (', no_polisi, ')') as display_name,
               jenis_kendaraan as jenis 
        FROM aset_kendaraan 
        WHERE status_pemakaian IN ('tersedia', 'maintenance')
        ORDER BY merk_type
    ";
    
    $pemeliharaan = $pdo->query($pemeliharaan_query)->fetchAll();
    $kendaraan = $pdo->query($kendaraan_query)->fetchAll();
    
} catch (PDOException $e) {
    $error = "Error mengambil data: " . $e->getMessage();
    $pemeliharaan = [];
    $kendaraan = [];
}

// Process data for display
$maintenance_data = [];
foreach ($pemeliharaan as $item) {
    $maintenance_data[] = [
        'id' => $item['id'],
        'kendaraan_id' => $item['kendaraan_id'],
        'jenis_pemeliharaan' => $item['jenis_pemeliharaan'],
        'tanggal_pemeliharaan' => $item['tanggal_pemeliharaan'],
        'tanggal_selesai' => $item['tanggal_selesai'],
        'biaya' => $item['biaya'] ?? 0,
        'deskripsi' => $item['deskripsi'] ?? 'Pemeliharaan kendaraan',
        'merk' => $item['merk_type'] ?? 'Tidak Diketahui',
        'model' => $item['model'] ?? 'Tidak Diketahui',
        'plat_nomor' => $item['plat_nomor'] ?? 'N/A',
        'jenis_kendaraan' => $item['jenis'] ?? 'mobil',
        'warna' => $item['warna'] ?? 'Tidak Diketahui',
        'status' => $item['status'] ?? 'scheduled',
        'bengkel_service' => $item['bengkel_service'],
        'teknisi' => $item['teknisi'],
        'kilometer_saat_service' => $item['kilometer_saat_service'],
        'created_by_name' => $item['created_by_name'] ?? 'Unknown',
        'catatan_teknisi' => $item['catatan_teknisi'],
        'parts_replaced' => $item['parts_replaced']
    ];
}

// Handle Excel export (moved after data processing)
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    try {
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="Laporan_Pemeliharaan_Kendaraan_' . date('Y-m-d') . '.xls"');
        header('Cache-Control: max-age=0');
        
        // Start Excel content with proper styling
        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office"
              xmlns:x="urn:schemas-microsoft-com:office:excel"
              xmlns="http://www.w3.org/TR/REC-html40">
              <head>
                  <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
                  <meta name="ProgId" content="Excel.Sheet">
                  <meta name="Generator" content="Microsoft Excel 11">
                  <style>
                      .header { 
                          background-color: #4472C4; 
                          color: white; 
                          font-weight: bold; 
                          text-align: center; 
                          font-size: 14pt;
                          padding: 8px;
                          border: 2px solid #2E5984;
                      }
                      .subheader {
                          background-color: #8BA2D1;
                          color: white;
                          font-weight: bold;
                          text-align: center;
                          font-size: 11pt;
                          padding: 5px;
                          border: 1px solid #4472C4;
                      }
                      .data {
                          font-size: 10pt;
                          border: 1px solid #000000;
                          padding: 4px;
                          vertical-align: top;
                      }
                      .number {
                          mso-number-format: "#,##0";
                          text-align: center;
                      }
                      .currency {
                          mso-number-format: "Rp #,##0";
                          text-align: right;
                      }
                      .date {
                          mso-number-format: "dd/mm/yyyy";
                          text-align: center;
                      }
                      .text {
                          mso-number-format: "@";
                          text-align: left;
                      }
                      .center {
                          text-align: center;
                      }
                      .status-scheduled {
                          background-color: #D6EAF8;
                          color: #2E86C1;
                          font-weight: bold;
                          text-align: center;
                      }
                      .status-in_progress {
                          background-color: #FFF2CC;
                          color: #B7950B;
                          font-weight: bold;
                          text-align: center;
                      }
                      .status-completed {
                          background-color: #D5FFDB;
                          color: #27AE60;
                          font-weight: bold;
                          text-align: center;
                      }
                      .status-cancelled {
                          background-color: #FADBD8;
                          color: #E74C3C;
                          font-weight: bold;
                          text-align: center;
                      }
                      .summary {
                          background-color: #E8F4FD;
                          font-weight: bold;
                          border: 2px solid #4472C4;
                          text-align: center;
                      }
                      .vehicle-mobil {
                          background-color: #E8F5E8;
                          color: #2E7D32;
                      }
                      .vehicle-motor {
                          background-color: #FFF3E0;
                          color: #F57C00;
                      }
                  </style>
              </head>
              <body>
              <table border="1" cellpadding="0" cellspacing="0">
                  <tr>
                      <td colspan="15" class="header" style="height: 60px;">
                          <div style="font-size: 16pt; margin-bottom: 5px;">LAPORAN PEMELIHARAAN KENDARAAN</div>
                          <div style="font-size: 12pt;">DINAS PERHUBUNGAN KABUPATEN/KOTA</div>
                          <div style="font-size: 9pt; margin-top: 5px;">Periode: ' . date('d F Y') . ' | Generated: ' . date('d/m/Y H:i:s') . ' WIB</div>
                      </td>
                  </tr>
                  <tr style="height: 20px;"><td colspan="15"></td></tr>
                  <tr class="subheader">
                      <th class="data" style="width: 30px;">No</th>
                      <th class="data" style="width: 150px;">Kendaraan</th>
                      <th class="data" style="width: 100px;">Plat Nomor</th>
                      <th class="data" style="width: 80px;">Jenis</th>
                      <th class="data" style="width: 120px;">Jenis Pemeliharaan</th>
                      <th class="data" style="width: 100px;">Tanggal Mulai</th>
                      <th class="data" style="width: 100px;">Tanggal Selesai</th>
                      <th class="data" style="width: 100px;">Status</th>
                      <th class="data" style="width: 150px;">Bengkel Service</th>
                      <th class="data" style="width: 120px;">Teknisi</th>
                      <th class="data" style="width: 100px;">Biaya (Rp)</th>
                      <th class="data" style="width: 100px;">Kilometer</th>
                      <th class="data" style="width: 200px;">Deskripsi</th>
                      <th class="data" style="width: 200px;">Catatan Teknisi</th>
                      <th class="data" style="width: 120px;">Dibuat Oleh</th>
                  </tr>';
        
        $no = 1;
        $total_pemeliharaan = 0;
        $total_biaya = 0;
        $total_scheduled = 0;
        $total_in_progress = 0;
        $total_completed = 0;
        $total_cancelled = 0;
        $total_mobil = 0;
        $total_motor = 0;
        
        foreach ($maintenance_data as $row) {
            $total_pemeliharaan++;
            $total_biaya += $row['biaya'];
            
            // Count vehicle types
            if ($row['jenis_kendaraan'] == 'mobil') $total_mobil++;
            else $total_motor++;
            
            // Count status
            switch ($row['status']) {
                case 'scheduled': $total_scheduled++; break;
                case 'in_progress': $total_in_progress++; break;
                case 'completed': $total_completed++; break;
                case 'cancelled': $total_cancelled++; break;
            }
            
            // Determine status class and text
            $status_class = 'status-' . $row['status'];
            $status_text = ucfirst(str_replace('_', ' ', $row['status']));
            
            // Vehicle type class
            $vehicle_class = $row['jenis_kendaraan'] == 'mobil' ? 'vehicle-mobil' : 'vehicle-motor';
            
            // Format dates
            $tgl_mulai_formatted = date('d/m/Y', strtotime($row['tanggal_pemeliharaan']));
            $tgl_selesai_formatted = $row['tanggal_selesai'] ? 
                date('d/m/Y', strtotime($row['tanggal_selesai'])) : 
                'Belum selesai';
            
            echo '<tr>
                      <td class="data number">' . $no . '</td>
                      <td class="data text">' . htmlspecialchars($row['merk'] . ' ' . $row['model']) . '</td>
                      <td class="data text center" style="font-weight: bold;">' . htmlspecialchars($row['plat_nomor']) . '</td>
                      <td class="data center ' . $vehicle_class . '">' . strtoupper(htmlspecialchars($row['jenis_kendaraan'])) . '</td>
                      <td class="data text">' . ucwords(str_replace('_', ' ', htmlspecialchars($row['jenis_pemeliharaan']))) . '</td>
                      <td class="data date">' . $tgl_mulai_formatted . '</td>
                      <td class="data date">' . $tgl_selesai_formatted . '</td>
                      <td class="data ' . $status_class . '">' . $status_text . '</td>
                      <td class="data text">' . htmlspecialchars($row['bengkel_service'] ?: '-') . '</td>
                      <td class="data text">' . htmlspecialchars($row['teknisi'] ?: '-') . '</td>
                      <td class="data currency">' . number_format($row['biaya'], 0, ',', '.') . '</td>
                      <td class="data number">' . ($row['kilometer_saat_service'] ? number_format($row['kilometer_saat_service'], 0, ',', '.') . ' KM' : '-') . '</td>
                      <td class="data text">' . htmlspecialchars($row['deskripsi']) . '</td>
                      <td class="data text">' . htmlspecialchars($row['catatan_teknisi'] ?: '-') . '</td>
                      <td class="data text">' . htmlspecialchars($row['created_by_name']) . '</td>
                  </tr>';
            $no++;
        }
        
        // Calculate averages and percentages
        $avg_biaya = $total_pemeliharaan > 0 ? round($total_biaya / $total_pemeliharaan) : 0;
        $persen_scheduled = $total_pemeliharaan > 0 ? round(($total_scheduled/$total_pemeliharaan)*100, 1) : 0;
        $persen_in_progress = $total_pemeliharaan > 0 ? round(($total_in_progress/$total_pemeliharaan)*100, 1) : 0;
        $persen_completed = $total_pemeliharaan > 0 ? round(($total_completed/$total_pemeliharaan)*100, 1) : 0;
        $persen_cancelled = $total_pemeliharaan > 0 ? round(($total_cancelled/$total_pemeliharaan)*100, 1) : 0;
        $persen_mobil = $total_pemeliharaan > 0 ? round(($total_mobil/$total_pemeliharaan)*100, 1) : 0;
        $persen_motor = $total_pemeliharaan > 0 ? round(($total_motor/$total_pemeliharaan)*100, 1) : 0;
        
        // Add summary section
        echo '<tr style="height: 20px;"><td colspan="15"></td></tr>
              <tr class="summary">
                  <td colspan="10" class="data" style="text-align: center; font-weight: bold; font-size: 12pt;">
                      RINGKASAN STATISTIK PEMELIHARAAN
                  </td>
                  <td class="data center" style="font-weight: bold;">JUMLAH</td>
                  <td class="data center" style="font-weight: bold;">PERSENTASE</td>
                  <td colspan="3" class="data center" style="font-weight: bold;">KETERANGAN</td>
              </tr>
              
              <tr>
                  <td colspan="10" class="data" style="font-weight: bold; background-color: #F5F5F5;">A. TOTAL PEMELIHARAAN</td>
                  <td class="data number" style="font-weight: bold; background-color: #E8F4FD; font-size: 12pt;">' . $total_pemeliharaan . '</td>
                  <td class="data center" style="font-weight: bold; background-color: #E8F4FD;">100.0%</td>
                  <td colspan="3" class="data center">Semua record pemeliharaan</td>
              </tr>
              
              <tr>
                  <td colspan="10" class="data">1. Terjadwal</td>
                  <td class="data number status-scheduled">' . $total_scheduled . '</td>
                  <td class="data center status-scheduled">' . $persen_scheduled . '%</td>
                  <td colspan="3" class="data">Menunggu eksekusi</td>
              </tr>
              
              <tr>
                  <td colspan="10" class="data">2. Dalam Proses</td>
                  <td class="data number status-in_progress">' . $total_in_progress . '</td>
                  <td class="data center status-in_progress">' . $persen_in_progress . '%</td>
                  <td colspan="3" class="data">Sedang dikerjakan</td>
              </tr>
              
              <tr>
                  <td colspan="10" class="data">3. Selesai</td>
                  <td class="data number status-completed">' . $total_completed . '</td>
                  <td class="data center status-completed">' . $persen_completed . '%</td>
                  <td colspan="3" class="data">Telah diselesaikan</td>
              </tr>
              
              <tr>
                  <td colspan="10" class="data">4. Dibatalkan</td>
                  <td class="data number status-cancelled">' . $total_cancelled . '</td>
                  <td class="data center status-cancelled">' . $persen_cancelled . '%</td>
                  <td colspan="3" class="data">Tidak dilaksanakan</td>
              </tr>
              
              <tr style="height: 10px;"><td colspan="15"></td></tr>
              
              <tr>
                  <td colspan="10" class="data" style="font-weight: bold; background-color: #F5F5F5;">B. JENIS KENDARAAN</td>
                  <td class="data center" style="font-weight: bold;">JUMLAH</td>
                  <td class="data center" style="font-weight: bold;">PERSENTASE</td>
                  <td colspan="3" class="data center" style="font-weight: bold;">KATEGORI</td>
              </tr>
              
              <tr>
                  <td colspan="10" class="data">1. Mobil</td>
                  <td class="data number vehicle-mobil">' . $total_mobil . '</td>
                  <td class="data center vehicle-mobil">' . $persen_mobil . '%</td>
                  <td colspan="3" class="data">Kendaraan roda 4</td>
              </tr>
              
              <tr>
                  <td colspan="10" class="data">2. Motor</td>
                  <td class="data number vehicle-motor">' . $total_motor . '</td>
                  <td class="data center vehicle-motor">' . $persen_motor . '%</td>
                  <td colspan="3" class="data">Kendaraan roda 2</td>
              </tr>
              
              <tr style="height: 10px;"><td colspan="15"></td></tr>
              
              <tr>
                  <td colspan="10" class="data" style="font-weight: bold; background-color: #F5F5F5;">C. STATISTIK BIAYA</td>
                  <td class="data center" style="font-weight: bold;">NILAI</td>
                  <td class="data center" style="font-weight: bold;">SATUAN</td>
                  <td colspan="3" class="data center" style="font-weight: bold;">KETERANGAN</td>
              </tr>
              
              <tr>
                  <td colspan="10" class="data">Total Biaya Pemeliharaan</td>
                  <td class="data currency" style="background-color: #FFF3E0; font-weight: bold;">' . number_format($total_biaya, 0, ',', '.') . '</td>
                  <td class="data center">Rupiah</td>
                  <td colspan="3" class="data">Akumulasi semua biaya</td>
              </tr>
              
              <tr>
                  <td colspan="10" class="data">Rata-rata Biaya per Pemeliharaan</td>
                  <td class="data currency" style="background-color: #E3F2FD; font-weight: bold;">' . number_format($avg_biaya, 0, ',', '.') . '</td>
                  <td class="data center">Rupiah</td>
                  <td colspan="3" class="data">Per record pemeliharaan</td>
              </tr>
              
              <tr style="height: 20px;"><td colspan="15"></td></tr>
              
              <tr>
                  <td colspan="15" class="data center" style="font-size: 9pt; color: #666; background-color: #F8F9FA;">
                      <div style="margin: 10px 0;">
                          <strong>CATATAN PENTING:</strong><br>
                          • Laporan ini digenerate secara otomatis oleh Sistem Manajemen Pemeliharaan Dishub<br>
                          • Data yang ditampilkan adalah data real-time pada saat export<br>
                          • Biaya dalam Rupiah (Rp)<br>
                          • Untuk informasi lebih lanjut, hubungi admin sistem<br><br>
                          <em>Export Date: ' . date('d F Y, H:i:s') . ' WIB</em>
                      </div>
                  </td>
              </tr>';
        
        echo '</table></body></html>';
        exit;
        
    } catch (Exception $e) {
        $error = "Gagal export data: " . $e->getMessage();
        // Fallback to simple export if styling fails
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="Laporan_Pemeliharaan_Kendaraan_' . date('Y-m-d') . '.xls"');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        echo '<table border="1">';
        echo '<tr style="background-color: #4CAF50; color: white; font-weight: bold;">';
        echo '<th>No</th><th>Kendaraan</th><th>Plat</th><th>Jenis</th><th>Pemeliharaan</th><th>Tanggal Mulai</th>';
        echo '<th>Tanggal Selesai</th><th>Status</th><th>Bengkel</th><th>Teknisi</th><th>Biaya</th><th>KM</th>';
        echo '<th>Deskripsi</th><th>Catatan</th><th>Dibuat Oleh</th>';
        echo '</tr>';
        
        $no = 1;
        foreach ($maintenance_data as $row) {
            echo '<tr>';
            echo '<td>' . $no++ . '</td>';
            echo '<td>' . htmlspecialchars($row['merk'] . ' ' . $row['model']) . '</td>';
            echo '<td>' . htmlspecialchars($row['plat_nomor']) . '</td>';
            echo '<td>' . ucfirst($row['jenis_kendaraan']) . '</td>';
            echo '<td>' . ucwords(str_replace('_', ' ', $row['jenis_pemeliharaan'])) . '</td>';
            echo '<td>' . date('d/m/Y', strtotime($row['tanggal_pemeliharaan'])) . '</td>';
            echo '<td>' . ($row['tanggal_selesai'] ? date('d/m/Y', strtotime($row['tanggal_selesai'])) : 'Belum Selesai') . '</td>';
            echo '<td>' . ucfirst(str_replace('_', ' ', $row['status'])) . '</td>';
            echo '<td>' . ($row['bengkel_service'] ? htmlspecialchars($row['bengkel_service']) : '-') . '</td>';
            echo '<td>' . ($row['teknisi'] ? htmlspecialchars($row['teknisi']) : '-') . '</td>';
            echo '<td>' . number_format($row['biaya'], 0, ',', '.') . '</td>';
            echo '<td>' . ($row['kilometer_saat_service'] ? number_format($row['kilometer_saat_service'], 0, ',', '.') . ' KM' : '-') . '</td>';
            echo '<td>' . htmlspecialchars($row['deskripsi']) . '</td>';
            echo '<td>' . ($row['catatan_teknisi'] ? htmlspecialchars($row['catatan_teknisi']) : '-') . '</td>';
            echo '<td>' . htmlspecialchars($row['created_by_name']) . '</td>';
            echo '</tr>';
        }
        echo '</table>';
        exit;
    }
}

// Statistics calculations
$total_pemeliharaan = count($maintenance_data);
$bulan_ini = date('Y-m');
$pemeliharaan_bulan_ini = count(array_filter($maintenance_data, function($p) use ($bulan_ini) {
    return strpos($p['tanggal_pemeliharaan'], $bulan_ini) === 0;
}));
$total_biaya = array_sum(array_column($maintenance_data, 'biaya'));
$biaya_bulan_ini = array_sum(array_column(array_filter($maintenance_data, function($p) use ($bulan_ini) {
    return strpos($p['tanggal_pemeliharaan'], $bulan_ini) === 0;
}), 'biaya'));

// For backward compatibility
$vehicles = $kendaraan;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemeliharaan Kendaraan - Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/css/pemeliharaan_kendaraan.css">
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>
<body>
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="brand-text">
                <h5 class="text-white mb-0">
                    <i class="fas fa-building"></i>
                    <span class="d-none d-sm-inline">Dishub Admin</span>
                    <span class="d-sm-none">Admin</span>
                </h5>
            </div>
        </div>
        
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
            <li><a href="data_pegawai.php"><i class="fas fa-users"></i><span>Data Pegawai</span></a></li>
            <li class="has-submenu">
                <a href="#" onclick="toggleSubmenu(this)">
                    <i class="fas fa-boxes"></i><span>Data Aset</span>
                </a>
                <ul class="submenu">
                    <li><a href="aset_kendaraan.php"><i class="fas fa-car"></i><span>Kendaraan</span></a></li>
                    <li><a href="aset_kib_a.php"><i class="fas fa-map"></i><span>KIB A</span></a></li>
                    <li><a href="aset_kib_c.php"><i class="fas fa-building"></i><span>KIB C</span></a></li>
                    <li><a href="aset_kib_d.php"><i class="fas fa-road"></i><span>KIB D</span></a></li>
                </ul>
            </li>
            <li><a href="riwayat_peminjaman.php"><i class="fas fa-history"></i><span>Riwayat</span></a></li>
            <li><a href="pemeliharaan_kendaraan.php" class="active"><i class="fas fa-tools"></i><span>Pemeliharaan</span></a></li>
            <li><a href="peminjaman_realtime.php"><i class="fas fa-clipboard-list"></i><span>Peminjaman</span></a></li>
            <li><a href="pengaturan.php"><i class="fas fa-cogs"></i><span>Pengaturan</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="top-navbar">
            <div class="d-flex align-items-center">
                <button class="sidebar-toggle me-3" id="sidebarToggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <span class="h5 mb-0">Pemeliharaan Kendaraan</span>
                    <small class="text-muted d-block">Kelola data pemeliharaan kendaraan Dishub</small>
                </div>
            </div>
            <div class="user-info">
                <div class="dropdown">
                    <button class="btn btn-link dropdown-toggle text-decoration-none p-0" type="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-2"></i>
                        <span class="d-none d-md-inline"><?= $_SESSION['nama'] ?? 'Admin' ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="pengaturan.php"><i class="fas fa-cogs me-2"></i>Pengaturan</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="content-wrapper">
            <!-- Alert Messages -->
            <?php if (isset($success)): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle me-2"></i><?= $success ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-6 col-md-3">
                    <div class="card maintenance-card bg-primary text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-tools fa-2x mb-2"></i>
                            <h3><?= $total_pemeliharaan ?></h3>
                            <p class="mb-0">Total Pemeliharaan</p>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card maintenance-card bg-info text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-calendar fa-2x mb-2"></i>
                            <h3><?= $pemeliharaan_bulan_ini ?></h3>
                            <p class="mb-0">Bulan Ini</p>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card maintenance-card bg-success text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-money-bill-wave fa-2x mb-2"></i>
                            <h3>Rp <?= number_format($total_biaya / 1000000, 1) ?>M</h3>
                            <p class="mb-0">Total Biaya</p>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card maintenance-card bg-warning text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-chart-line fa-2x mb-2"></i>
                            <h3>Rp <?= number_format($biaya_bulan_ini / 1000000, 1) ?>M</h3>
                            <p class="mb-0">Biaya Bulan Ini</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h5 class="mb-1">Data Pemeliharaan Kendaraan</h5>
                    <small class="text-muted">Kelola record pemeliharaan kendaraan Dishub</small>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#maintenanceModal">
                        <i class="fas fa-plus me-2"></i>Tambah Pemeliharaan
                    </button>
                    <a href="?export=excel" class="btn btn-success">
                        <i class="fas fa-file-excel me-2"></i>Ekspor Excel
                    </a>
                </div>
            </div>


            <!-- Data Table -->
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="maintenanceTable" class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th class="d-none d-md-table-cell">No</th>
                                    <th>Kendaraan & Pemeliharaan</th>
                                    <th class="d-none d-lg-table-cell">Bengkel/Teknisi</th>
                                    <th>Status & Biaya</th>
                                    <th class="d-none d-xl-table-cell">Tanggal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; foreach ($maintenance_data as $row): ?>
                                <tr>
                                    <td class="d-none d-md-table-cell"><?= $no++ ?></td>
                                    <td>
                                        <div class="maintenance-info">
                                            <div class="maintenance-main">
                                                <i class="fas fa-<?= $row['jenis_kendaraan'] == 'mobil' ? 'car' : 'motorcycle' ?> me-2 text-primary"></i>
                                                <strong><?= htmlspecialchars($row['merk']) ?> <?= htmlspecialchars($row['model']) ?></strong>
                                            </div>
                                            <div class="maintenance-meta">
                                                <span class="badge bg-secondary"><?= htmlspecialchars($row['plat_nomor']) ?></span>
                                                <span class="maintenance-type-badge bg-info text-white">
                                                    <?= ucwords(str_replace('_', ' ', $row['jenis_pemeliharaan'])) ?>
                                                </span>
                                                <div class="d-xl-none">
                                                    <small class="text-info">
                                                        <i class="fas fa-calendar"></i> 
                                                        <?= date('d/m/Y', strtotime($row['tanggal_pemeliharaan'])) ?>
                                                    </small>
                                                </div>
                                            </div>
                                            <div class="vehicle-info-compact">
                                                <small><?= htmlspecialchars(substr($row['deskripsi'], 0, 80)) ?><?= strlen($row['deskripsi']) > 80 ? '...' : '' ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="d-none d-lg-table-cell">
                                        <?php if ($row['bengkel_service']): ?>
                                            <div class="mb-1">
                                                <i class="fas fa-tools text-primary me-1"></i>
                                                <strong><?= htmlspecialchars($row['bengkel_service']) ?></strong>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($row['teknisi']): ?>
                                            <div>
                                                <i class="fas fa-user-cog text-success me-1"></i>
                                                <?= htmlspecialchars($row['teknisi']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!$row['bengkel_service'] && !$row['teknisi']): ?>
                                            <span class="text-muted">Belum ditentukan</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="mb-1">
                                            <span class="badge maintenance-type-badge bg-<?= 
                                                $row['status'] == 'scheduled' ? 'primary' : 
                                                ($row['status'] == 'in_progress' ? 'warning' : 
                                                ($row['status'] == 'completed' ? 'success' : 'danger')) 
                                            ?>">
                                                <?= ucfirst(str_replace('_', ' ', $row['status'])) ?>
                                            </span>
                                        </div>
                                        <?php if ($row['biaya'] > 0): ?>
                                            <div class="cost-display">
                                                Rp <?= number_format($row['biaya'], 0, ',', '.') ?>
                                            </div>
                                        <?php else: ?>
                                            <small class="text-muted">Belum ada biaya</small>
                                        <?php endif; ?>
                                        <?php if ($row['kilometer_saat_service']): ?>
                                            <div>
                                                <small class="text-info">
                                                    <i class="fas fa-tachometer-alt"></i> 
                                                    <?= number_format($row['kilometer_saat_service'], 0, ',', '.') ?> KM
                                                </small>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="d-none d-xl-table-cell">
                                        <div class="mb-1">
                                            <strong><?= date('d/m/Y', strtotime($row['tanggal_pemeliharaan'])) ?></strong>
                                        </div>
                                        <?php if ($row['tanggal_selesai']): ?>
                                            <div>
                                                <small class="text-success">
                                                    <i class="fas fa-check"></i> Selesai: <?= date('d/m/Y', strtotime($row['tanggal_selesai'])) ?>
                                                </small>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <small class="text-muted">
                                                oleh <?= htmlspecialchars($row['created_by_name']) ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="maintenance-actions">
                                            <button class="btn btn-sm btn-info" 
                                                    onclick="viewMaintenanceDetail(<?= htmlspecialchars(json_encode($row)) ?>)"
                                                    title="Lihat Detail">
                                                <i class="fas fa-eye"></i>
                                                <span class="d-none d-lg-inline ms-1">Detail</span>
                                            </button>
                                            <?php if ($row['status'] != 'completed' && $row['status'] != 'cancelled'): ?>
                                                <button class="btn btn-sm btn-warning" 
                                                        onclick="editMaintenanceStatus(<?= htmlspecialchars(json_encode($row)) ?>)"
                                                        title="Edit Status">
                                                    <i class="fas fa-edit"></i>
                                                    <span class="d-none d-lg-inline ms-1">Edit</span>
                                                </button>
                                            <?php endif; ?>
                                            <a href="?delete=<?= $row['id'] ?>" 
                                               class="btn btn-sm btn-danger"
                                               onclick="return confirm('Yakin ingin menghapus data pemeliharaan ini?')"
                                               title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Maintenance Modal -->
    <div class="modal fade" id="maintenanceModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Data Pemeliharaan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="kendaraan_id" class="form-label">Pilih Kendaraan *</label>
                                    <select class="form-select" id="kendaraan_id" name="kendaraan_id" required>
                                        <option value="">-- Pilih Kendaraan --</option>
                                        <?php foreach ($vehicles as $vehicle): ?>
                                            <option value="<?= $vehicle['id'] ?>">
                                                <?= htmlspecialchars($vehicle['display_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="jenis_pemeliharaan" class="form-label">Jenis Pemeliharaan *</label>
                                    <select class="form-select" id="jenis_pemeliharaan" name="jenis_pemeliharaan" required>
                                        <option value="">-- Pilih Jenis --</option>
                                        <option value="rutin">Rutin</option>
                                        <option value="perbaikan">Perbaikan</option>
                                        <option value="service_berkala">Service Berkala</option>
                                        <option value="emergency">Emergency</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tanggal_pemeliharaan" class="form-label">Tanggal Pemeliharaan *</label>
                                    <input type="date" class="form-control" id="tanggal_pemeliharaan" name="tanggal_pemeliharaan" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="biaya" class="form-label">Estimasi Biaya (Rp)</label>
                                    <input type="number" class="form-control" id="biaya" name="biaya" 
                                           placeholder="0" min="0" step="1000">
                                    <small class="text-muted">Kosongkan jika belum tahu</small>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="bengkel_service" class="form-label">Bengkel Service</label>
                                    <input type="text" class="form-control" id="bengkel_service" name="bengkel_service" 
                                           placeholder="Nama bengkel (opsional)">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="teknisi" class="form-label">Teknisi</label>
                                    <input type="text" class="form-control" id="teknisi" name="teknisi" 
                                           placeholder="Nama teknisi (opsional)">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="kilometer_saat_service" class="form-label">Kilometer Saat Service</label>
                                    <input type="number" class="form-control" id="kilometer_saat_service" name="kilometer_saat_service" 
                                           placeholder="0" min="0" step="1">
                                    <small class="text-muted">Kosongkan jika tidak diketahui</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <!-- Empty column for layout balance -->
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="deskripsi" class="form-label">Deskripsi Pemeliharaan *</label>
                            <textarea class="form-control" id="deskripsi" name="deskripsi" rows="4" required
                                      placeholder="Jelaskan detail pekerjaan yang akan/sudah dilakukan..."></textarea>
                            <small class="text-muted">Jelaskan detail pekerjaan, parts yang diganti, dll.</small>
                        </div>

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Catatan:</strong>
                            <ul class="mb-0 mt-2">
                                <li>Pastikan data kendaraan sudah benar</li>
                                <li>Biaya bisa diupdate nanti saat pekerjaan selesai</li>
                                <li>Deskripsi harus menjelaskan detail pekerjaan</li>
                            </ul>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Detail Modal -->
    <div class="modal fade" id="detailModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Pemeliharaan Kendaraan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detailContent">
                    <!-- Detail content will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-primary" onclick="printDetail()">
                        <i class="fas fa-print me-2"></i>Print
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Status Modal -->
    <div class="modal fade" id="editStatusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Status Pemeliharaan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" id="editId" name="maintenance_id">
                        
                        <div class="mb-3">
                            <div class="alert alert-info">
                                <strong id="editVehicleInfo">Informasi Kendaraan</strong><br>
                                <small id="editMaintenanceInfo">Detail pemeliharaan</small>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="new_status" class="form-label">Status Pemeliharaan</label>
                            <select class="form-select" id="new_status" name="new_status">
                                <option value="scheduled">Terjadwal</option>
                                <option value="in_progress">Dalam Proses</option>
                                <option value="completed">Selesai</option>
                                <option value="cancelled">Dibatalkan</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="editBiaya" class="form-label">Update Biaya (Rp)</label>
                            <input type="number" class="form-control" id="editBiaya" name="biaya" min="0" step="1000">
                            <small class="text-muted">Update biaya final pemeliharaan</small>
                        </div>

                        <div class="mb-3">
                            <label for="editKilometer" class="form-label">Kilometer Saat Service</label>
                            <input type="number" class="form-control" id="editKilometer" name="kilometer_saat_service" min="0" step="1">
                            <small class="text-muted">Update kilometer kendaraan saat service</small>
                        </div>

                        <div class="mb-3">
                            <label for="catatan_teknisi" class="form-label">Catatan Teknisi</label>
                            <textarea class="form-control" id="catatan_teknisi" name="catatan_teknisi" rows="3"
                                      placeholder="Catatan dari teknisi tentang hasil pekerjaan..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-save me-2"></i>Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Initialize DataTable
            $('#maintenanceTable').DataTable({
                language: {
                    url: "//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json"
                },
                order: [[4, 'desc']], // Sort by date descending
                pageLength: 25,
                responsive: true,
                columnDefs: [
                    {
                        targets: [0], // No column
                        visible: window.innerWidth > 768
                    },
                    {
                        targets: [2], // Bengkel/Teknisi column  
                        visible: window.innerWidth > 992
                    },
                    {
                        targets: [4], // Tanggal column
                        visible: window.innerWidth > 1200
                    },
                    {
                        targets: [5], // Action column
                        orderable: false
                    }
                ]
            });

            // Set today's date as default
            const today = new Date().toISOString().split('T')[0];
            $('#tanggal_pemeliharaan').val(today);
        });

        // Mobile sidebar toggle
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }

        function toggleSubmenu(element) {
            const parentLi = element.parentElement;
            parentLi.classList.toggle('open');
        }

        // View maintenance detail function
        function viewMaintenanceDetail(data) {
            const formatDate = (dateString) => {
                if (!dateString) return 'Belum ditentukan';
                return new Date(dateString).toLocaleDateString('id-ID', {
                    year: 'numeric',
                    month: 'long', 
                    day: 'numeric'
                });
            };

            const formatCurrency = (amount) => {
                return new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    minimumFractionDigits: 0
                }).format(amount || 0);
            };

            const getStatusBadge = (status) => {
                const statusMap = {
                    'scheduled': { class: 'primary', text: 'Terjadwal' },
                    'in_progress': { class: 'warning', text: 'Dalam Proses' },
                    'completed': { class: 'success', text: 'Selesai' },
                    'cancelled': { class: 'danger', text: 'Dibatalkan' }
                };
                const statusInfo = statusMap[status] || { class: 'success', text: 'Selesai' };
                return `<span class="badge bg-${statusInfo.class}">${statusInfo.text}</span>`;
            };

            const content = `
                <div class="row">
                    <div class="col-md-6">
                        <div class="card bg-light mb-3">
                            <div class="card-body">
                                <h6 class="card-title text-primary">
                                    <i class="fas fa-car me-2"></i>Informasi Kendaraan
                                </h6>
                                <table class="table table-sm table-borderless">
                                    <tr><td><strong>Kendaraan:</strong></td><td>${data.merk} ${data.model}</td></tr>
                                    <tr><td><strong>Plat Nomor:</strong></td><td><span class="badge bg-secondary">${data.plat_nomor}</span></td></tr>
                                    <tr><td><strong>Jenis:</strong></td><td>${data.jenis_kendaraan === 'mobil' ? 'Mobil' : 'Motor'}</td></tr>
                                    <tr><td><strong>Warna:</strong></td><td>${data.warna}</td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card bg-light mb-3">
                            <div class="card-body">
                                <h6 class="card-title text-success">
                                    <i class="fas fa-tools me-2"></i>Detail Pemeliharaan
                                </h6>
                                <table class="table table-sm table-borderless">
                                    <tr><td><strong>Jenis:</strong></td><td>${data.jenis_pemeliharaan.charAt(0).toUpperCase() + data.jenis_pemeliharaan.slice(1).replace('_', ' ')}</td></tr>
                                    <tr><td><strong>Tanggal:</strong></td><td>${formatDate(data.tanggal_pemeliharaan)}</td></tr>
                                    <tr><td><strong>Status:</strong></td><td>${getStatusBadge(data.status)}</td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="card bg-light mb-3">
                            <div class="card-body">
                                <h6 class="card-title text-info">
                                    <i class="fas fa-wrench me-2"></i>Bengkel & Teknisi
                                </h6>
                                <table class="table table-sm table-borderless">
                                    <tr><td><strong>Bengkel:</strong></td><td>${data.bengkel_service || 'Belum ditentukan'}</td></tr>
                                    <tr><td><strong>Teknisi:</strong></td><td>${data.teknisi || 'Belum ditentukan'}</td></tr>
                                    <tr><td><strong>KM Service:</strong></td><td>${data.kilometer_saat_service ? new Intl.NumberFormat('id-ID').format(data.kilometer_saat_service) + ' KM' : 'Belum dicatat'}</td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card bg-light mb-3">
                            <div class="card-body">
                                <h6 class="card-title text-warning">
                                    <i class="fas fa-money-bill-wave me-2"></i>Informasi Biaya
                                </h6>
                                <table class="table table-sm table-borderless">
                                    <tr><td><strong>Total Biaya:</strong></td><td><span class="text-success fw-bold">${formatCurrency(data.biaya)}</span></td></tr>
                                    <tr><td><strong>Tanggal Selesai:</strong></td><td>${data.tanggal_selesai ? formatDate(data.tanggal_selesai) : 'Belum selesai'}</td></tr>
                                    <tr><td><strong>Dibuat Oleh:</strong></td><td>${data.created_by_name}</td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card bg-light">
                    <div class="card-body">
                        <h6 class="card-title text-dark">
                            <i class="fas fa-clipboard-list me-2"></i>Deskripsi Pemeliharaan
                        </h6>
                        <p class="mb-2">${data.deskripsi}</p>
                        ${data.catatan_teknisi ? `
                            <hr>
                            <h6 class="text-success">
                                <i class="fas fa-user-cog me-2"></i>Catatan Teknisi
                            </h6>
                            <p class="mb-0">${data.catatan_teknisi}</p>
                        ` : ''}
                        ${data.parts_replaced ? `
                            <hr>
                            <h6 class="text-info">
                                <i class="fas fa-cog me-2"></i>Parts yang Diganti
                            </h6>
                            <p class="mb-0">${data.parts_replaced}</p>
                        ` : ''}
                    </div>
                </div>
                
                <div class="alert alert-info mt-3">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Informasi:</strong> Data ini diambil dari sistem manajemen pemeliharaan Dishub dan diperbarui secara real-time.
                </div>
            `;
            
            document.getElementById('detailContent').innerHTML = content;
            var modal = new bootstrap.Modal(document.getElementById('detailModal'));
            modal.show();
        }

        // Edit maintenance status function
        function editMaintenanceStatus(data) {
            document.getElementById('editId').value = data.id;
            document.getElementById('editVehicleInfo').textContent = `${data.merk} ${data.model} (${data.plat_nomor})`;
            document.getElementById('editMaintenanceInfo').textContent = `${data.jenis_pemeliharaan} - ${new Date(data.tanggal_pemeliharaan).toLocaleDateString('id-ID')}`;
            document.getElementById('editBiaya').value = data.biaya || '';
            document.getElementById('editKilometer').value = data.kilometer_saat_service || '';
            document.getElementById('new_status').value = data.status || 'scheduled';
            document.getElementById('catatan_teknisi').value = data.catatan_teknisi || '';
            
            var modal = new bootstrap.Modal(document.getElementById('editStatusModal'));
            modal.show();
        }

        // Print detail function
        function printDetail() {
            const printContent = document.getElementById('detailContent').innerHTML;
            const originalContent = document.body.innerHTML;
            
            document.body.innerHTML = `
                <div style="padding: 20px;">
                    <h2 style="text-align: center; margin-bottom: 30px;">
                        Detail Pemeliharaan Kendaraan<br>
                        <small>Dinas Perhubungan</small>
                    </h2>
                    ${printContent}
                </div>
            `;
            
            window.print();
            document.body.innerHTML = originalContent;
            location.reload();
        }

        // Format number inputs
        document.getElementById('biaya').addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        document.getElementById('editBiaya').addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        document.getElementById('kilometer_saat_service').addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        document.getElementById('editKilometer').addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        // Reset modal when closed
        document.getElementById('maintenanceModal').addEventListener('hidden.bs.modal', function() {
            document.querySelector('#maintenanceModal form').reset();
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('tanggal_pemeliharaan').value = today;
        });

        // Auto-suggest maintenance types based on vehicle
        document.getElementById('kendaraan_id').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const vehicleText = selectedOption.textContent.toLowerCase();
            
            if (vehicleText.includes('motor')) {
                // Motorcycle maintenance suggestions
                const suggestions = [
                    {value: 'rutin', text: 'Rutin'},
                    {value: 'service_berkala', text: 'Service Berkala'},
                    {value: 'perbaikan', text: 'Perbaikan'},
                    {value: 'emergency', text: 'Emergency'}
                ];
                updateMaintenanceOptions(suggestions);
            } else {
                // Car maintenance suggestions  
                const suggestions = [
                    {value: 'rutin', text: 'Rutin'},
                    {value: 'service_berkala', text: 'Service Berkala'},
                    {value: 'perbaikan', text: 'Perbaikan'},
                    {value: 'emergency', text: 'Emergency'}
                ];
                updateMaintenanceOptions(suggestions);
            }
        });

        function updateMaintenanceOptions(suggestions) {
            const select = document.getElementById('jenis_pemeliharaan');
            select.innerHTML = '<option value="">-- Pilih Jenis --</option>';
            
            suggestions.forEach(item => {
                const option = document.createElement('option');
                option.value = item.value;
                option.textContent = item.text;
                select.appendChild(option);
            });
        }

        // Auto-hide success alerts
        <?php if (isset($success)): ?>
        setTimeout(function() {
            const alert = document.querySelector('.alert-success');
            if (alert) {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            }
        }, 3000);
        <?php endif; ?>

        // Enhanced search functionality
        $('#maintenanceTable_filter input').attr('placeholder', 'Cari kendaraan, jenis, atau bengkel...');
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'n') {
                e.preventDefault();
                document.querySelector('[data-bs-target="#maintenanceModal"]').click();
            }
        });

        console.log('✅ Pemeliharaan Kendaraan system loaded successfully');
        console.log('📊 Database: manajemen_aset_dishub_1');
        console.log('🗃️ Tables: pemeliharaan, aset_kendaraan, users');
    </script>
</body>
</html>