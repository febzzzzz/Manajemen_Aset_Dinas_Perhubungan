<?php
// filepath: c:\xampp\htdocs\Manajemen_aset\admin\riwayat_peminjaman.php
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

// Handle Excel export
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    try {
        // Get filtered data for export
        $where_conditions = [];
        $params = [];

        if (isset($_GET['status']) && !empty($_GET['status'])) {
            $where_conditions[] = "p.status = ?";
            $params[] = $_GET['status'];
        }

        if (isset($_GET['pegawai']) && !empty($_GET['pegawai'])) {
            $where_conditions[] = "p.pegawai_id = ?";
            $params[] = $_GET['pegawai'];
        }

        if (isset($_GET['tanggal_dari']) && !empty($_GET['tanggal_dari'])) {
            $where_conditions[] = "DATE(p.tanggal_pinjam) >= ?";
            $params[] = $_GET['tanggal_dari'];
        }

        if (isset($_GET['tanggal_sampai']) && !empty($_GET['tanggal_sampai'])) {
            $where_conditions[] = "DATE(p.tanggal_pinjam) <= ?";
            $params[] = $_GET['tanggal_sampai'];
        }

        $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

        $export_data = $pdo->prepare("
            SELECT p.*, 
                   peg.nama as nama_pegawai, peg.nip, peg.jabatan,
                   k.merk_type, k.no_polisi, k.jenis_kendaraan, k.tahun, k.bahan
            FROM peminjaman p
            JOIN pegawai peg ON p.pegawai_id = peg.id
            JOIN aset_kendaraan k ON p.kendaraan_id = k.id
            $where_clause
            ORDER BY p.tanggal_pinjam DESC
        ");
        $export_data->execute($params);
        $data_export = $export_data->fetchAll();
        
        // Set headers for Excel download
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="Laporan_Riwayat_Peminjaman_' . date('Y-m-d') . '.xls"');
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
                      .date {
                          mso-number-format: "dd/mm/yyyy hh:mm";
                          text-align: center;
                      }
                      .text {
                          mso-number-format: "@";
                          text-align: left;
                      }
                      .center {
                          text-align: center;
                      }
                      .status-dipinjam {
                          background-color: #FFF2CC;
                          color: #B7950B;
                          font-weight: bold;
                          text-align: center;
                      }
                      .status-dikembalikan {
                          background-color: #D5FFDB;
                          color: #27AE60;
                          font-weight: bold;
                          text-align: center;
                      }
                      .status-terlambat {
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
                      <td colspan="13" class="header" style="height: 60px;">
                          <div style="font-size: 16pt; margin-bottom: 5px;">LAPORAN RIWAYAT PEMINJAMAN KENDARAAN</div>
                          <div style="font-size: 12pt;">DINAS PERHUBUNGAN KABUPATEN/KOTA</div>
                          <div style="font-size: 9pt; margin-top: 5px;">Periode: ' . date('d F Y') . ' | Generated: ' . date('d/m/Y H:i:s') . ' WIB</div>
                      </td>
                  </tr>
                  <tr style="height: 20px;"><td colspan="13"></td></tr>
                  <tr class="subheader">
                      <th class="data" style="width: 30px;">No</th>
                      <th class="data" style="width: 140px;">Tanggal Pinjam</th>
                      <th class="data" style="width: 150px;">Nama Peminjam</th>
                      <th class="data" style="width: 100px;">NIP</th>
                      <th class="data" style="width: 120px;">Jabatan</th>
                      <th class="data" style="width: 80px;">Jenis</th>
                      <th class="data" style="width: 150px;">Kendaraan</th>
                      <th class="data" style="width: 90px;">Plat Nomor</th>
                      <th class="data" style="width: 200px;">Tujuan</th>
                      <th class="data" style="width: 140px;">Tanggal Kembali</th>
                      <th class="data" style="width: 80px;">Durasi</th>
                      <th class="data" style="width: 100px;">Status</th>
                  </tr>';
        
        $no = 1;
        $total_peminjaman = 0;
        $total_dipinjam = 0;
        $total_dikembalikan = 0;
        $total_terlambat = 0;
        $total_durasi = 0;
        $total_mobil = 0;
        $total_motor = 0;
        
foreach ($data_export as $data) {
    $total_peminjaman++;
    
    // Format NIP untuk mencegah Excel mengubahnya
    $nip_display = "'" . $data['nip']; // Tambahkan apostrophe di depan
    
    // Calculate duration and status
    $tanggal_pinjam = new DateTime($data['tanggal_pinjam']);
    $tanggal_kembali = $data['tanggal_kembali'] ? new DateTime($data['tanggal_kembali']) : new DateTime();
    $durasi = $tanggal_pinjam->diff($tanggal_kembali)->days;
    $total_durasi += $durasi;
    
    // Count vehicle types
    if (strpos(strtolower($data['jenis_kendaraan']), 'mobil') !== false) $total_mobil++;
    else $total_motor++;
    
    $is_terlambat = ($data['status'] == 'dipinjam' && $durasi > 7);
    
    // Count statistics
    if ($data['status'] == 'dipinjam') {
        $total_dipinjam++;
        if ($is_terlambat) $total_terlambat++;
    } else {
        $total_dikembalikan++;
    }
    
    // Determine status class and text
    $status_class = 'status-dikembalikan';
    $status_text = 'Dikembalikan';
    
    if ($data['status'] == 'dipinjam') {
        $status_class = $is_terlambat ? 'status-terlambat' : 'status-dipinjam';
        $status_text = $is_terlambat ? 'Terlambat (' . $durasi . ' hari)' : 'Dipinjam';
    }
    
    // Vehicle type class
    $vehicle_class = strpos(strtolower($data['jenis_kendaraan']), 'mobil') !== false ? 'vehicle-mobil' : 'vehicle-motor';
    
    // Format dates
    $tgl_pinjam_formatted = date('d/m/Y H:i', strtotime($data['tanggal_pinjam']));
    $tgl_kembali_formatted = $data['tanggal_kembali'] ? 
        date('d/m/Y H:i', strtotime($data['tanggal_kembali'])) : 
        'Belum dikembalikan';
    
    echo '<tr>
              <td class="data number">' . $no . '</td>
              <td class="data date">' . $tgl_pinjam_formatted . '</td>
              <td class="data text">' . htmlspecialchars($data['nama_pegawai']) . '</td>
              <td class="data text center" style="mso-number-format:\'@\'">' . htmlspecialchars($data['nip']) . '</td>
              <td class="data text">' . htmlspecialchars($data['jabatan'] ?: 'Tidak disebutkan') . '</td>
              <td class="data center ' . $vehicle_class . '">' . strtoupper(htmlspecialchars($data['jenis_kendaraan'])) . '</td>
              <td class="data text">' . htmlspecialchars($data['merk_type']) . '</td>
              <td class="data text center" style="font-weight: bold;">' . htmlspecialchars($data['no_polisi']) . '</td>
              <td class="data text">' . htmlspecialchars($data['tujuan'] ?: 'Tidak disebutkan') . '</td>
              <td class="data date">' . $tgl_kembali_formatted . '</td>
              <td class="data number">' . $durasi . ' hari</td>
              <td class="data ' . $status_class . '">' . $status_text . '</td>
          </tr>';
    $no++;
}
        
        // Calculate averages
        $avg_durasi = $total_peminjaman > 0 ? round($total_durasi / $total_peminjaman, 1) : 0;
        
        // Add summary section
        echo '<tr style="height: 20px;"><td colspan="13"></td></tr>
              <tr class="summary">
                  <td colspan="9" class="data" style="text-align: center; font-weight: bold; font-size: 12pt;">
                      RINGKASAN STATISTIK PEMINJAMAN
                  </td>
                  <td class="data center" style="font-weight: bold;">JUMLAH</td>
                  <td class="data center" style="font-weight: bold;">PERSENTASE</td>
                  <td colspan="2" class="data center" style="font-weight: bold;">KETERANGAN</td>
              </tr>
              
              <tr>
                  <td colspan="9" class="data" style="font-weight: bold; background-color: #F5F5F5;">A. TOTAL PEMINJAMAN</td>
                  <td class="data number" style="font-weight: bold; background-color: #E8F4FD; font-size: 12pt;">' . $total_peminjaman . '</td>
                  <td class="data center" style="font-weight: bold; background-color: #E8F4FD;">100.0%</td>
                  <td colspan="2" class="data center">Semua peminjaman</td>
              </tr>
              
              <tr>
                  <td colspan="9" class="data">1. Sedang Dipinjam</td>
                  <td class="data number status-dipinjam">' . $total_dipinjam . '</td>
                  <td class="data center status-dipinjam">' . ($total_peminjaman > 0 ? round(($total_dipinjam/$total_peminjaman)*100, 1) : 0) . '%</td>
                  <td colspan="2" class="data">Belum dikembalikan</td>
              </tr>
              
              <tr>
                  <td colspan="9" class="data">2. Sudah Dikembalikan</td>
                  <td class="data number status-dikembalikan">' . $total_dikembalikan . '</td>
                  <td class="data center status-dikembalikan">' . ($total_peminjaman > 0 ? round(($total_dikembalikan/$total_peminjaman)*100, 1) : 0) . '%</td>
                  <td colspan="2" class="data">Telah dikembalikan</td>
              </tr>
              
              <tr>
                  <td colspan="9" class="data">3. Terlambat (>7 hari)</td>
                  <td class="data number status-terlambat">' . $total_terlambat . '</td>
                  <td class="data center status-terlambat">' . ($total_peminjaman > 0 ? round(($total_terlambat/$total_peminjaman)*100, 1) : 0) . '%</td>
                  <td colspan="2" class="data">Perlu tindak lanjut</td>
              </tr>
              
              <tr style="height: 10px;"><td colspan="13"></td></tr>
              
              <tr>
                  <td colspan="9" class="data" style="font-weight: bold; background-color: #F5F5F5;">B. JENIS KENDARAAN</td>
                  <td class="data center" style="font-weight: bold;">JUMLAH</td>
                  <td class="data center" style="font-weight: bold;">PERSENTASE</td>
                  <td colspan="2" class="data center" style="font-weight: bold;">KATEGORI</td>
              </tr>
              
              <tr>
                  <td colspan="9" class="data">1. Mobil</td>
                  <td class="data number vehicle-mobil">' . $total_mobil . '</td>
                  <td class="data center vehicle-mobil">' . ($total_peminjaman > 0 ? round(($total_mobil/$total_peminjaman)*100, 1) : 0) . '%</td>
                  <td colspan="2" class="data">Kendaraan roda 4</td>
              </tr>
              
              <tr>
                  <td colspan="9" class="data">2. Motor</td>
                  <td class="data number vehicle-motor">' . $total_motor . '</td>
                  <td class="data center vehicle-motor">' . ($total_peminjaman > 0 ? round(($total_motor/$total_peminjaman)*100, 1) : 0) . '%</td>
                  <td colspan="2" class="data">Kendaraan roda 2</td>
              </tr>
              
              <tr style="height: 10px;"><td colspan="13"></td></tr>
              
              <tr>
                  <td colspan="9" class="data" style="font-weight: bold; background-color: #F5F5F5;">C. STATISTIK DURASI</td>
                  <td class="data center" style="font-weight: bold;">NILAI</td>
                  <td class="data center" style="font-weight: bold;">SATUAN</td>
                  <td colspan="2" class="data center" style="font-weight: bold;">KETERANGAN</td>
              </tr>
              
              <tr>
                  <td colspan="9" class="data">Total Hari Peminjaman</td>
                  <td class="data number" style="background-color: #FFF3E0;">' . $total_durasi . '</td>
                  <td class="data center">Hari</td>
                  <td colspan="2" class="data">Akumulasi semua durasi</td>
              </tr>
              
              <tr>
                  <td colspan="9" class="data">Rata-rata Durasi Peminjaman</td>
                  <td class="data number" style="background-color: #E3F2FD;">' . $avg_durasi . '</td>
                  <td class="data center">Hari</td>
                  <td colspan="2" class="data">Per peminjaman</td>
              </tr>
              
              <tr style="height: 20px;"><td colspan="13"></td></tr>
              
              <tr>
                  <td colspan="13" class="data center" style="font-size: 9pt; color: #666; background-color: #F8F9FA;">
                      <div style="margin: 10px 0;">
                          <strong>CATATAN PENTING:</strong><br>
                          • Laporan ini digenerate secara otomatis oleh Sistem Manajemen Aset Dishub<br>
                          • Data yang ditampilkan adalah data real-time pada saat export<br>
                          • Peminjaman dengan durasi lebih dari 7 hari dikategorikan sebagai terlambat<br>
                          • Untuk informasi lebih lanjut, hubungi admin sistem<br><br>
                          <em>Export Date: ' . date('d F Y, H:i:s') . ' WIB</em>
                      </div>
                  </td>
              </tr>';
        
        echo '</table></body></html>';
        exit;
        
    } catch (PDOException $e) {
        $error = "Gagal export data: " . $e->getMessage();
    }
}

// Handle return vehicle
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'return') {
    try {
        $stmt = $pdo->prepare("UPDATE peminjaman SET status = 'dikembalikan', tanggal_kembali = NOW() WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        
        // Update vehicle status back to available
        $stmt = $pdo->prepare("UPDATE aset_kendaraan SET status_pemakaian = 'tersedia' WHERE id = (SELECT kendaraan_id FROM peminjaman WHERE id = ?)");
        $stmt->execute([$_POST['id']]);
        
        $success = "Kendaraan berhasil dikembalikan!";
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Get borrowing history with filters
$where_conditions = [];
$params = [];

if (isset($_GET['status']) && !empty($_GET['status'])) {
    $where_conditions[] = "p.status = ?";
    $params[] = $_GET['status'];
}

if (isset($_GET['pegawai']) && !empty($_GET['pegawai'])) {
    $where_conditions[] = "p.pegawai_id = ?";
    $params[] = $_GET['pegawai'];
}

if (isset($_GET['tanggal_dari']) && !empty($_GET['tanggal_dari'])) {
    $where_conditions[] = "DATE(p.tanggal_pinjam) >= ?";
    $params[] = $_GET['tanggal_dari'];
}

if (isset($_GET['tanggal_sampai']) && !empty($_GET['tanggal_sampai'])) {
    $where_conditions[] = "DATE(p.tanggal_pinjam) <= ?";
    $params[] = $_GET['tanggal_sampai'];
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

$stmt = $pdo->prepare("
    SELECT p.*, 
           peg.nama as nama_pegawai, peg.nip, peg.jabatan,
           k.merk_type, k.no_polisi, k.jenis_kendaraan, k.tahun, k.bahan
    FROM peminjaman p
    JOIN pegawai peg ON p.pegawai_id = peg.id
    JOIN aset_kendaraan k ON p.kendaraan_id = k.id
    $where_clause
    ORDER BY p.tanggal_pinjam DESC
");
$stmt->execute($params);
$riwayat = $stmt->fetchAll();

// Get all employees for filter
$stmt_pegawai = $pdo->query("SELECT id, nama, nip FROM pegawai ORDER BY nama");
$pegawai_list = $stmt_pegawai->fetchAll();

// Statistics
$total_peminjaman = count($riwayat);
$dipinjam = count(array_filter($riwayat, function($r) { return $r['status'] == 'dipinjam'; }));
$dikembalikan = count(array_filter($riwayat, function($r) { return $r['status'] == 'dikembalikan'; }));
$terlambat = count(array_filter($riwayat, function($r) { 
    return $r['status'] == 'dipinjam' && 
           (time() - strtotime($r['tanggal_pinjam'])) > (7 * 24 * 60 * 60); // > 7 days
}));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Peminjaman - Manajemen Aset Dishub</title>
    <link rel="stylesheet" href="../assets/css/riwayat_peminjaman.css">
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">.
    <style>
        
    </style>
</head>
<body>
    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <!-- Sidebar -->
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
            <li>
                <a href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="data_pegawai.php">
                    <i class="fas fa-users"></i>
                    <span>Data Pegawai</span>
                </a>
            </li>
            <li class="has-submenu">
                <a href="#" onclick="toggleSubmenu(this)">
                    <i class="fas fa-boxes"></i>
                    <span>Data Aset</span>
                </a>
                <ul class="submenu">
                    <li>
                        <a href="aset_kendaraan.php">
                            <i class="fas fa-car"></i>
                            <span>Kendaraan</span>
                        </a>
                    </li>
                    <li>
                        <a href="aset_kib_a.php">
                            <i class="fas fa-map"></i>
                            <span>Tanah (KIB A)</span>
                        </a>
                    </li>    
                    <li>
                        <a href="aset_kib_c.php">
                            <i class="fas fa-map"></i>
                            <span>Gedung (KIB C)</span>
                        </a>
                    </li>
                    <li>
                        <a href="aset_kib_d.php">
                            <i class="fas fa-building"></i>
                            <span>Infrastruktur (KIB D)</span>
                        </a>
                    </li>
                </ul>
            </li>
            <li>
                <a href="riwayat_peminjaman.php" class="active">
                    <i class="fas fa-history"></i>
                    <span>Riwayat</span>
                </a>
            </li>
            <li>
                <a href="pemeliharaan_kendaraan.php">
                    <i class="fas fa-tools"></i>
                    <span>Pemeliharaan</span>
                </a>
            </li>
            <li>
                <a href="peminjaman_realtime.php">
                    <i class="fas fa-clipboard-list"></i>
                    <span class="d-none d-xl-inline">Peminjaman</span>
                    <span class="d-xl-none">Pinjam</span>
                </a>
            </li>
            <li>
                <a href="pengaturan.php">
                    <i class="fas fa-cogs"></i>
                    <span>Pengaturan</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navbar -->
        <div class="top-navbar">
            <div class="d-flex align-items-center">
                <!-- Mobile Toggle Button -->
                <button class="sidebar-toggle me-3" id="sidebarToggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <span class="h5 mb-0 d-none d-sm-inline">Riwayat Peminjaman</span>
                    <span class="h6 mb-0 d-sm-none">Riwayat</span>
                    <small class="text-muted d-block d-none d-sm-block">Kelola riwayat peminjaman kendaraan</small>
                </div>
            </div>
            <div class="user-info">
                <div class="dropdown">
                    <button class="btn btn-link dropdown-toggle text-decoration-none p-0" type="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-2"></i>
                        <span class="d-none d-md-inline"><?= $_SESSION['nama'] ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="pengaturan.php">
                            <i class="fas fa-cogs me-2"></i>Pengaturan
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="../logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Content -->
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
                    <div class="card stats-card bg-info text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-list fa-2x mb-2"></i>
                            <h3><?= $total_peminjaman ?></h3>
                            <p class="mb-0">
                                <span class="d-none d-sm-inline">Total Peminjaman</span>
                                <span class="d-sm-none">Total</span>
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card stats-card bg-warning text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-clock fa-2x mb-2"></i>
                            <h3><?= $dipinjam ?></h3>
                            <p class="mb-0">
                                <span class="d-none d-sm-inline">Sedang Dipinjam</span>
                                <span class="d-sm-none">Dipinjam</span>
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card stats-card bg-success text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-check fa-2x mb-2"></i>
                            <h3><?= $dikembalikan ?></h3>
                            <p class="mb-0">
                                <span class="d-none d-sm-inline">Sudah Dikembalikan</span>
                                <span class="d-sm-none">Kembali</span>
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card stats-card bg-danger text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                            <h3><?= $terlambat ?></h3>
                            <p class="mb-0">
                                <span class="d-none d-sm-inline">Terlambat</span>
                                <span class="d-sm-none">Telat</span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter Form -->
            <div class="card filter-card">
                <div class="card-header bg-white">
                    <h6 class="mb-0">
                        <i class="fas fa-filter me-2"></i>Filter Data
                    </h6>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="">Semua Status</option>
                                <option value="dipinjam" <?= isset($_GET['status']) && $_GET['status'] == 'dipinjam' ? 'selected' : '' ?>>Dipinjam</option>
                                <option value="dikembalikan" <?= isset($_GET['status']) && $_GET['status'] == 'dikembalikan' ? 'selected' : '' ?>>Dikembalikan</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label">Pegawai</label>
                            <select class="form-select" name="pegawai">
                                <option value="">Semua Pegawai</option>
                                <?php foreach ($pegawai_list as $peg): ?>
                                    <option value="<?= $peg['id'] ?>" <?= isset($_GET['pegawai']) && $_GET['pegawai'] == $peg['id'] ? 'selected' : '' ?>>
                                        <span class="d-none d-sm-inline"><?= $peg['nama'] ?> (<?= $peg['nip'] ?>)</span>
                                        <span class="d-sm-none"><?= $peg['nama'] ?></span>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label">
                                <span class="d-none d-sm-inline">Tanggal Dari</span>
                                <span class="d-sm-none">Dari</span>
                            </label>
                            <input type="date" class="form-control" name="tanggal_dari" value="<?= $_GET['tanggal_dari'] ?? '' ?>">
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label">
                                <span class="d-none d-sm-inline">Tanggal Sampai</span>
                                <span class="d-sm-none">Sampai</span>
                            </label>
                            <input type="date" class="form-control" name="tanggal_sampai" value="<?= $_GET['tanggal_sampai'] ?? '' ?>">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-2"></i>
                                <span class="d-none d-sm-inline">Filter</span>
                                <span class="d-sm-none">Cari</span>
                            </button>
                            <a href="riwayat_peminjaman.php" class="btn btn-outline-secondary">
                                <i class="fas fa-refresh me-2"></i>
                                <span class="d-none d-sm-inline">Reset</span>
                                <span class="d-sm-none">Reset</span>
                            </a>
                            <a href="?export=excel<?= !empty($_SERVER['QUERY_STRING']) ? '&' . $_SERVER['QUERY_STRING'] : '' ?>" 
                               class="btn btn-excel">
                                <i class="fas fa-file-excel me-2"></i>
                                <span class="d-none d-sm-inline">Export Excel</span>
                                <span class="d-sm-none">Excel</span>
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Data Table -->
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="riwayatTable" class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th class="d-none d-md-table-cell">No</th>
                                    <th>Tanggal</th>
                                    <th>Peminjam & Kendaraan</th>
                                    <th class="d-none d-lg-table-cell">Tujuan</th>
                                    <th>Durasi & Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; foreach ($riwayat as $row): ?>
                                <?php 
                                $days_borrowed = floor((time() - strtotime($row['tanggal_pinjam'])) / 86400);
                                $is_overdue = $row['status'] == 'dipinjam' && $days_borrowed > 7;
                                ?>
                                <tr class="<?= $is_overdue ? 'table-warning' : '' ?>">
                                    <td class="d-none d-md-table-cell"><?= $no++ ?></td>
                                    <td>
                                        <div class="history-info">
                                            <div class="history-main">
                                                <i class="fas fa-calendar text-primary me-2"></i>
                                                <strong><?= date('d/m/Y', strtotime($row['tanggal_pinjam'])) ?></strong>
                                            </div>
                                            <div class="history-meta">
                                                <small class="text-muted">
                                                    <i class="fas fa-clock"></i> <?= date('H:i', strtotime($row['tanggal_pinjam'])) ?>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="vehicle-info">
                                            <strong class="d-flex align-items-center">
                                                <i class="fas fa-user me-2 text-success"></i>
                                                <?= htmlspecialchars($row['nama_pegawai']) ?>
                                            </strong>
                                            <small class="text-muted d-block">
                                                NIP: <?= htmlspecialchars($row['nip']) ?>
                                            </small>
                                            <div class="mt-2">
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-<?= strpos(strtolower($row['jenis_kendaraan']), 'motor') !== false ? 'motorcycle' : 'car' ?> me-2 text-primary"></i>
                                                    <strong><?= htmlspecialchars($row['merk_type']) ?></strong>
                                                </div>
                                                <div class="d-flex align-items-center gap-2 mt-1">
                                                    <span class="badge bg-secondary"><?= htmlspecialchars($row['no_polisi']) ?></span>
                                                    <small class="text-muted"><?= htmlspecialchars($row['tahun']) ?></small>
                                                </div>
                                                <div class="d-lg-none mt-1">
                                                    <small class="text-info">
                                                        <i class="fas fa-map-marker-alt"></i>
                                                        <?= htmlspecialchars($row['tujuan'] ?? 'Tidak disebutkan') ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="d-none d-lg-table-cell">
                                        <span class="text-muted">
                                            <i class="fas fa-map-marker-alt me-1"></i>
                                            <?= htmlspecialchars($row['tujuan'] ?? 'Tidak disebutkan') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($row['status'] == 'dipinjam'): ?>
                                            <div class="mb-1">
                                                <span class="badge bg-<?= $is_overdue ? 'danger' : 'warning' ?>">
                                                    <?= $days_borrowed ?> hari
                                                </span>
                                            </div>
                                            <div>
                                                <span class="badge status-badge bg-<?= $is_overdue ? 'danger' : 'warning' ?>">
                                                    <?= $is_overdue ? 'Terlambat' : 'Dipinjam' ?>
                                                </span>
                                            </div>
                                        <?php else: ?>
                                            <?php 
                                            $duration = floor((strtotime($row['tanggal_kembali']) - strtotime($row['tanggal_pinjam'])) / 86400);
                                            ?>
                                            <div class="mb-1">
                                                <span class="badge bg-info"><?= $duration ?> hari</span>
                                            </div>
                                            <div class="mb-1">
                                                <span class="badge status-badge bg-success">Dikembalikan</span>
                                            </div>
                                            <small class="text-muted d-block">
                                                <span class="d-none d-sm-inline">Kembali: </span><?= date('d/m H:i', strtotime($row['tanggal_kembali'])) ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="history-actions">
                                            <?php if ($row['status'] == 'dipinjam'): ?>
                                                <button class="btn btn-sm btn-success" 
                                                        onclick="returnVehicle(<?= $row['id'] ?>, '<?= htmlspecialchars($row['merk_type']) ?>')"
                                                        title="Kembalikan">
                                                    <i class="fas fa-undo"></i>
                                                    <span class="d-none d-lg-inline ms-1">Kembali</span>
                                                </button>
                                            <?php else: ?>
                                                <span class="text-success">
                                                    <i class="fas fa-check"></i>
                                                    <span class="d-none d-lg-inline ms-1">Selesai</span>
                                                </span>
                                            <?php endif; ?>
                                            <button class="btn btn-sm btn-info btn-view-detail" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#detailModal"
                                                    data-id="<?= $row['id'] ?>"
                                                    data-nama="<?= htmlspecialchars($row['nama_pegawai']) ?>"
                                                    data-nip="<?= htmlspecialchars($row['nip']) ?>"
                                                    data-jabatan="<?= htmlspecialchars($row['jabatan'] ?? 'Tidak disebutkan') ?>"
                                                    data-jenis="<?= htmlspecialchars($row['jenis_kendaraan']) ?>"
                                                    data-merk="<?= htmlspecialchars($row['merk_type']) ?>"
                                                    data-plat="<?= htmlspecialchars($row['no_polisi']) ?>"
                                                    data-tahun="<?= htmlspecialchars($row['tahun']) ?>"
                                                    data-bahan="<?= htmlspecialchars($row['bahan']) ?>"
                                                    data-tujuan="<?= htmlspecialchars($row['tujuan'] ?? 'Tidak disebutkan') ?>"
                                                    data-tanggal-pinjam="<?= $row['tanggal_pinjam'] ?>"
                                                    data-tanggal-kembali="<?= $row['tanggal_kembali'] ?? '' ?>"
                                                    data-status="<?= $row['status'] ?>"
                                                    data-keterangan="<?= htmlspecialchars($row['keterangan'] ?? '') ?>"
                                                    title="Lihat Detail">
                                                <i class="fas fa-eye"></i>
                                                <span class="d-none d-lg-inline ms-1">Detail</span>
                                            </button>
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

    <!-- Return Modal -->
    <div class="modal fade" id="returnModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Kembalikan Kendaraan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="return">
                        <input type="hidden" name="id" id="returnId">
                        <p>Yakin ingin mengembalikan kendaraan <strong id="returnVehicle"></strong>?</p>
                        <p class="text-muted">Kendaraan akan kembali berstatus tersedia setelah dikembalikan.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-undo me-2"></i>Kembalikan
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
                    <h5 class="modal-title">Detail Peminjaman</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detailContent">
                    <!-- Content akan dimuat di sini -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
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
        $('#riwayatTable').DataTable({
            language: {
                url: "//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json"
            },
            order: [[1, 'desc']], // Sort by date descending
            pageLength: window.innerWidth <= 768 ? 10 : 25, // Fewer items on mobile
            responsive: true,
            columnDefs: [
                {
                    targets: [0], // No column
                    visible: window.innerWidth > 768
                },
                {
                    targets: [3], // Tujuan column
                    visible: window.innerWidth > 992
                },
                {
                    targets: [5], // Action column
                    orderable: false
                }
            ]
        });

        // Event handler untuk tombol detail
        $(document).on('click', '.btn-view-detail', function() {
            // Ambil data dari atribut data-*
            const data = {
                id: $(this).data('id'),
                nama: $(this).data('nama'),
                nip: $(this).data('nip'),
                jabatan: $(this).data('jabatan'),
                jenis: $(this).data('jenis'),
                merk: $(this).data('merk'),
                plat: $(this).data('plat'),
                tahun: $(this).data('tahun'),
                bahan: $(this).data('bahan'),
                tujuan: $(this).data('tujuan'),
                tanggal_pinjam: $(this).data('tanggal-pinjam'),
                tanggal_kembali: $(this).data('tanggal-kembali'),
                status: $(this).data('status'),
                keterangan: $(this).data('keterangan')
            };
            
            // Tampilkan data di modal
            displayDetailContent(data);
        });
    });

    // Mobile sidebar toggle function
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        
        sidebar.classList.toggle('show');
        overlay.classList.toggle('show');
    }

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(e) {
        const sidebar = document.getElementById('sidebar');
        const toggle = document.getElementById('sidebarToggle');
        
        if (window.innerWidth <= 768) {
            if (!sidebar.contains(e.target) && !toggle.contains(e.target) && sidebar.classList.contains('show')) {
                toggleSidebar();
            }
        }
    });

    // Handle window resize
    window.addEventListener('resize', function() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        
        if (window.innerWidth > 768) {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        }
    });

    // Fungsi untuk menampilkan detail content
    function displayDetailContent(data) {
        // Format tanggal
        function formatDate(dateString) {
            if (!dateString || dateString === '' || dateString === 'null') {
                return 'Belum dikembalikan';
            }
            
            try {
                const date = new Date(dateString);
                if (isNaN(date.getTime())) {
                    return 'Format tanggal tidak valid';
                }
                
                return date.toLocaleDateString('id-ID', {
                    year: 'numeric',
                    month: 'long', 
                    day: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false
                });
            } catch (e) {
                return 'Error format tanggal';
            }
        }

        // Hitung durasi
        function calculateDuration(startDate, endDate, status) {
            try {
                const start = new Date(startDate);
                let end;
                
                if (endDate && endDate !== '' && endDate !== 'null') {
                    end = new Date(endDate);
                } else {
                    end = new Date();
                }
                         
                if (isNaN(start.getTime())) {
                    return 'Error menghitung durasi';
                }
                
                const diffTime = Math.abs(end - start);
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                
                if (status === 'dipinjam') {
                    return diffDays > 7 ? 
                        diffDays + ' hari <span class="badge bg-danger ms-1">Terlambat</span>' : 
                        diffDays + ' hari <span class="badge bg-warning ms-1">Dipinjam</span>';
                }
                return diffDays + ' hari <span class="badge bg-success ms-1">Selesai</span>';
            } catch (e) {
                return 'Error menghitung durasi';
            }
        }

        const statusBadge = data.status == 'dipinjam' ? 
            '<span class="badge bg-warning fs-6">Sedang Dipinjam</span>' : 
            '<span class="badge bg-success fs-6">Dikembalikan</span>';
        
        // Check if overdue
        let isOverdue = false;
        try {
            const start = new Date(data.tanggal_pinjam);
            const end = (data.tanggal_kembali && data.tanggal_kembali !== '' && data.tanggal_kembali !== 'null') ? 
                     new Date(data.tanggal_kembali) : new Date();
            const diffTime = Math.abs(end - start);
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
            isOverdue = data.status === 'dipinjam' && diffDays > 7;
        } catch (e) {
            console.error('Error calculating overdue:', e);
        }

        const content = `
            <div class="row">
                <div class="col-md-6">
                    <div class="card bg-light mb-3">
                        <div class="card-body">
                            <h6 class="card-title text-primary mb-3">
                                <i class="fas fa-user me-2"></i>Data Peminjam
                            </h6>
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td width="35%" class="fw-bold">Nama</td>
                                    <td>: ${data.nama || 'Tidak tersedia'}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">NIP</td>
                                    <td>: ${data.nip || 'Tidak tersedia'}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Jabatan</td>
                                    <td>: ${data.jabatan || 'Tidak disebutkan'}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card bg-light mb-3">
                        <div class="card-body">
                            <h6 class="card-title text-primary mb-3">
                                <i class="fas fa-car me-2"></i>Data Kendaraan
                            </h6>
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td width="35%" class="fw-bold">Jenis</td>
                                    <td>: <span class="badge bg-info">${data.jenis || 'Tidak tersedia'}</span></td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Kendaraan</td>
                                    <td>: ${data.merk || 'N/A'}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Plat Nomor</td>
                                    <td>: <span class="badge bg-secondary">${data.plat || 'N/A'}</span></td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Tahun</td>
                                    <td>: ${data.tahun || 'Tidak disebutkan'}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Bahan Bakar</td>
                                    <td>: ${data.bahan || 'Tidak disebutkan'}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="card bg-light mb-3">
                        <div class="card-body">
                            <h6 class="card-title text-primary mb-3">
                                <i class="fas fa-calendar me-2"></i>Detail Peminjaman
                            </h6>
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td width="40%" class="fw-bold">Tanggal Pinjam</td>
                                    <td>: ${formatDate(data.tanggal_pinjam)}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Tanggal Kembali</td>
                                    <td>: ${formatDate(data.tanggal_kembali)}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Tujuan</td>
                                    <td>: ${data.tujuan || 'Tidak disebutkan'}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card bg-light mb-3">
                        <div class="card-body">
                            <h6 class="card-title text-primary mb-3">
                                <i class="fas fa-info-circle me-2"></i>Status & Durasi
                            </h6>
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td width="35%" class="fw-bold">Status</td>
                                    <td>: ${statusBadge}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Durasi</td>
                                    <td>: ${calculateDuration(data.tanggal_pinjam, data.tanggal_kembali, data.status)}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Keterangan</td>
                                    <td>: ${data.keterangan || (data.status === 'dipinjam' ? 'Kendaraan masih dipinjam' : 'Kendaraan telah dikembalikan')}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Informasi:</strong> Data ini diambil dari sistem manajemen aset Dishub dan diperbarui secara real-time.
                ${isOverdue ? 
                    '<br><span class="text-danger"><i class="fas fa-exclamation-triangle me-2"></i><strong>Perhatian:</strong> Peminjaman ini sudah melebihi batas waktu normal (7 hari).</span>' : ''
                }
            </div>
        `;
        
        // Set konten modal
        document.getElementById('detailContent').innerHTML = content;
    }

    function toggleSubmenu(element) {
        const parentLi = element.parentElement;
        parentLi.classList.toggle('open');
    }

    function returnVehicle(id, vehicle) {
        document.getElementById('returnId').value = id;
        document.getElementById('returnVehicle').textContent = vehicle;
        
        var modal = new bootstrap.Modal(document.getElementById('returnModal'));
        modal.show();
    }
    </script>
</body>
</html>