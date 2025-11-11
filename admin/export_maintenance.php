<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'add') {
            // Insert new maintenance record
            $stmt = $pdo->prepare("INSERT INTO pemeliharaan (kendaraan_id, jenis_pemeliharaan, tanggal_pemeliharaan, deskripsi, biaya, bengkel_service, teknisi, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $biaya = !empty($_POST['biaya']) ? $_POST['biaya'] : 0;
            $bengkel = !empty($_POST['bengkel_service']) ? $_POST['bengkel_service'] : null;
            $teknisi = !empty($_POST['teknisi']) ? $_POST['teknisi'] : null;
            
            $stmt->execute([
                $_POST['kendaraan_id'], 
                $_POST['jenis_pemeliharaan'], 
                $_POST['tanggal_pemeliharaan'], 
                $_POST['deskripsi'], 
                $biaya,
                $bengkel,
                $teknisi,
                $_SESSION['user_id'] // Using user_id from session
            ]);
            $success = "Data pemeliharaan berhasil ditambahkan!";
            
        } elseif ($_POST['action'] == 'update_status') {
            // Update maintenance status and details
            $stmt = $pdo->prepare("UPDATE pemeliharaan SET biaya = ?, catatan_teknisi = ?, status = ?, tanggal_selesai = CASE WHEN ? = 'completed' THEN CURDATE() ELSE tanggal_selesai END WHERE id = ?");
            $new_status = $_POST['new_status'] ?? 'in_progress';
            $stmt->execute([
                $_POST['biaya'], 
                $_POST['catatan_teknisi'], 
                $new_status,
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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    
    <style>
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 250px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px 0;
            transition: all 0.3s;
            z-index: 1000;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            overflow-y: auto;
        }
        
        .main-content {
            margin-left: 250px;
            transition: all 0.3s;
            min-height: 100vh;
            background: #f8f9fa;
        }
        
        .top-navbar {
            background: white;
            padding: 15px 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .content-wrapper {
            padding: 30px;
        }

        .sidebar-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.2rem;
            color: #333;
            padding: 5px 10px;
            border-radius: 5px;
            transition: all 0.3s;
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            transition: all 0.3s;
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .sidebar-menu li {
            margin: 5px 0;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
            border-radius: 0 25px 25px 0;
            margin-right: 15px;
        }
        
        .sidebar-menu a:hover {
            background: rgba(255,255,255,0.1);
            transform: translateX(5px);
            color: white;
        }
        
        .sidebar-menu a.active {
            background: rgba(255,255,255,0.2);
            border-left: 4px solid #fff;
        }
        
        .sidebar-menu i {
            width: 20px;
            margin-right: 15px;
            text-align: center;
        }

        .has-submenu > a::after {
            content: '\f078';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            right: 20px;
            transition: transform 0.3s;
        }

        .has-submenu.open > a::after {
            transform: rotate(180deg);
        }

        .submenu {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background: rgba(0,0,0,0.1);
            margin-right: 15px;
            border-radius: 0 15px 15px 0;
        }

        .has-submenu.open .submenu {
            max-height: 300px;
        }

        .submenu a {
            padding: 10px 15px 10px 45px;
            font-size: 0.9rem;
            margin-right: 0;
            border-radius: 0;
        }

        .maintenance-card {
            transition: all 0.3s ease;
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 15px;
        }

        .maintenance-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .maintenance-type-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }

        .cost-display {
            font-family: 'Courier New', monospace;
            font-weight: bold;
        }

        .maintenance-info {
            display: flex;
            flex-direction: column;
        }

        .maintenance-main {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 5px;
        }

        .maintenance-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            font-size: 0.85rem;
        }

        .maintenance-actions {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .vehicle-info-compact {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 6px;
            margin: 3px 0;
            font-size: 0.85rem;
        }

        .demo-alert {
            background: linear-gradient(135deg, #ff9a56, #ffad56);
            border: none;
            color: white;
            font-weight: 500;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                z-index: 1001;
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .sidebar-toggle {
                display: block;
            }
            
            .sidebar-overlay.show {
                display: block;
            }
            
            .content-wrapper {
                padding: 20px 15px;
            }

            .maintenance-actions .btn {
                padding: 5px 8px;
                font-size: 0.75rem;
                min-width: 60px;
            }
        }

        @media (max-width: 576px) {
            .content-wrapper {
                padding: 15px 10px;
            }

            .maintenance-card .card-body {
                padding: 0.75rem;
            }

            .table {
                font-size: 0.75rem;
            }
        }
    </style>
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
                <div class="btn-group">
                    <button type="button" class="btn btn-success" onclick="exportToExcel()">
                        <i class="fas fa-file-excel me-2"></i>Export Excel
                    </button>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#maintenanceModal">
                        <i class="fas fa-plus me-2"></i>Tambah Pemeliharaan
                    </button>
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
                                                <strong><?= htmlspecialchars($row['merk_type']) ?></strong>
                                            </div>
                                            <div class="maintenance-meta">
                                                <span class="badge bg-secondary"><?= htmlspecialchars($row['no_polisi']) ?></span>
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
                                    <tr><td><strong>Kendaraan:</strong></td><td>${data.merk_type}</td></tr>
                                    <tr><td><strong>Plat Nomor:</strong></td><td><span class="badge bg-secondary">${data.no_polisi}</span></td></tr>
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
            document.getElementById('editVehicleInfo').textContent = `${data.merk_type} (${data.no_polisi})`;
            document.getElementById('editMaintenanceInfo').textContent = `${data.jenis_pemeliharaan} - ${new Date(data.tanggal_pemeliharaan).toLocaleDateString('id-ID')}`;
            document.getElementById('editBiaya').value = data.biaya || '';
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

        // Format currency input
        document.getElementById('biaya').addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        document.getElementById('editBiaya').addEventListener('input', function() {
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
        
        // Export to Excel function
        function exportToExcel() {
            // Show loading state
            const exportBtn = document.querySelector('.btn-success');
            const originalText = exportBtn.innerHTML;
            exportBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mengekspor...';
            exportBtn.disabled = true;
            
            // Create a temporary form to submit export request
            const form = document.createElement('form');
            form.method = 'GET';
            form.action = 'export_maintenance.php';
            form.style.display = 'none';
            document.body.appendChild(form);
            
            // Add current filter parameters if any
            const searchValue = $('#maintenanceTable_filter input').val();
            if (searchValue) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'search';
                input.value = searchValue;
                form.appendChild(input);
            }
            
            // Submit the form
            form.submit();
            
            // Remove the form
            document.body.removeChild(form);
            
            // Reset button after 2 seconds
            setTimeout(() => {
                exportBtn.innerHTML = originalText;
                exportBtn.disabled = false;
                
                // Show success notification
                showNotification('File Excel berhasil diunduh!', 'success');
            }, 2000);
        }
        
        // Notification function
        function showNotification(message, type = 'success') {
            const notification = document.createElement('div');
            notification.className = `alert alert-${type} position-fixed top-0 start-50 translate-middle-x mt-3`;
            notification.style.zIndex = '9999';
            notification.style.minWidth = '300px';
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'} me-2"></i>
                ${message}
                <button type="button" class="btn-close ms-auto" onclick="this.parentElement.remove()"></button>
            `;
            
            document.body.appendChild(notification);
            
            // Auto remove after 3 seconds
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.style.transition = 'opacity 0.5s, transform 0.5s';
                    notification.style.opacity = '0';
                    notification.style.transform = 'translateX(-50%) translateY(-20px)';
                    setTimeout(() => notification.remove(), 500);
                }
            }, 3000);
        }
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'n') {
                e.preventDefault();
                document.querySelector('[data-bs-target="#maintenanceModal"]').click();
            }
            
            // Ctrl + E for export
            if (e.ctrlKey && e.key === 'e') {
                e.preventDefault();
                exportToExcel();
            }
        });

        console.log('✅ Pemeliharaan Kendaraan system loaded successfully');
        console.log('📊 Database: manajemen_aset_dishub_1');
        console.log('🗃️ Tables: pemeliharaan, aset_kendaraan, users');
        console.log('📤 Export: Ctrl+E untuk ekspor Excel');
    </script>
</body>
</html>