<?php
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../config/permissions.php';
requireLogin();

// Cek permission untuk kelola aset
// Hanya kepala_dinas, staff_dinas, admin, sekretaris_dinas, dan pengurus_barang yang boleh kelola
if (!hasUserPermission($_SESSION['user_id'], 'kelola_aset')) {
    header('Location: ../user/lihat_aset_kib.php?error=access_denied');
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add':
                    $stmt = $pdo->prepare("INSERT INTO aset_kib_a (
                        provinsi, kabupaten_kota, bidang, unit_organisasi, sub_unit_organisasi, 
                        no_kode_lokasi, nama_barang, kode_barang, register, luas, tahun_pengadaan, 
                        lokasi, hak, tanggal, penggunaan, asal_usul, harga, 
                        sertifikat, total, keterangan
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $_POST['provinsi'] ?? 'PROVINSI KALIMANTAN TENGAH',
                        $_POST['kabupaten_kota'] ?? 'PEMERINTAH PROVINSI KALIMANTAN TENGAH',
                        $_POST['bidang'] ?? 'Bidang Perhubungan',
                        $_POST['unit_organisasi'] ?? 'Dinas Perhubungan',
                        $_POST['sub_unit_organisasi'] ?? 'Dinas Perhubungan',
                        $_POST['no_kode_lokasi'] ?? '',
                        $_POST['nama_barang'] ?? '',
                        $_POST['kode_barang'] ?? '',
                        $_POST['register'] ?? '',
                        $_POST['luas'] ?? 0,
                        $_POST['tahun_pengadaan'] ?? null,
                        $_POST['lokasi'] ?? '',
                        $_POST['hak'] ?? '',
                        $_POST['tanggal'] ?? null,
                        $_POST['penggunaan'] ?? '',
                        $_POST['asal_usul'] ?? '',
                        $_POST['harga'] ?? 0,
                        $_POST['sertifikat'] ?? '',
                        $_POST['total'] ?? 0,
                        $_POST['keterangan'] ?? ''
                    ]);
                    $success = "Aset tanah (KIB A) berhasil ditambahkan!";
                    break;
                    
                case 'edit':
                    $stmt = $pdo->prepare("UPDATE aset_kib_a SET 
                        provinsi=?, kabupaten_kota=?, bidang=?, unit_organisasi=?, sub_unit_organisasi=?, 
                        no_kode_lokasi=?, nama_barang=?, kode_barang=?, register=?, luas=?, tahun_pengadaan=?, 
                        lokasi=?, hak=?, tanggal=?, penggunaan=?, asal_usul=?, harga=?, 
                        sertifikat=?, total=?, keterangan=? 
                    WHERE id=?");
                    $stmt->execute([
                        $_POST['provinsi'] ?? 'PROVINSI KALIMANTAN TENGAH',
                        $_POST['kabupaten_kota'] ?? 'PEMERINTAH PROVINSI KALIMANTAN TENGAH',
                        $_POST['bidang'] ?? 'Bidang Perhubungan',
                        $_POST['unit_organisasi'] ?? 'Dinas Perhubungan',
                        $_POST['sub_unit_organisasi'] ?? 'Dinas Perhubungan',
                        $_POST['no_kode_lokasi'] ?? '',
                        $_POST['nama_barang'] ?? '',
                        $_POST['kode_barang'] ?? '',
                        $_POST['register'] ?? '',
                        $_POST['luas'] ?? 0,
                        $_POST['tahun_pengadaan'] ?? null,
                        $_POST['lokasi'] ?? '',
                        $_POST['hak'] ?? '',
                        $_POST['tanggal'] ?? null,
                        $_POST['penggunaan'] ?? '',
                        $_POST['asal_usul'] ?? '',
                        $_POST['harga'] ?? 0,
                        $_POST['sertifikat'] ?? '',
                        $_POST['total'] ?? 0,
                        $_POST['keterangan'] ?? '',
                        $_POST['id']
                    ]);
                    $success = "Data aset tanah (KIB A) berhasil diperbarui!";
                    break;
            }
        }
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM aset_kib_a WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $success = "Aset tanah berhasil dihapus!";
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Get KIB A data with safe array access
try {
    $stmt = $pdo->query("SELECT * FROM aset_kib_a ORDER BY id");
    $kib_a = $stmt->fetchAll();
} catch (PDOException $e) {
    // If kode_aset column doesn't exist, try with id
    $stmt = $pdo->query("SELECT * FROM aset_kib_a ORDER BY id");
    $kib_a = $stmt->fetchAll();
}

// Calculate safe statistics
$total_kib_a = count($kib_a);
$total_bersertifikat = count(array_filter($kib_a, function($k) { return !empty($k['sertifikat']); }));
$total_luas = array_sum(array_map(function($k) { return $k['luas'] ?? 0; }, $kib_a));
$total_nilai = array_sum(array_map(function($k) { return $k['total'] ?? 0; }, $kib_a));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KIB A (Tanah) - Manajemen Aset Dishub</title>
    <link rel="stylesheet" href="../assets/css/aset_kib_a.css">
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
            <li class="has-submenu open">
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
                <a href="riwayat_peminjaman.php">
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
                    <span class="h5 mb-0 d-none d-sm-inline">KIB A (Tanah)</span>
                    <span class="h6 mb-0 d-sm-none">KIB A</span>
                    <small class="text-muted d-block d-none d-sm-block">Kelola data aset tanah Dinas Perhubungan</small>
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
                    <div class="card asset-card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1"><?= $total_kib_a ?></h3>
                                    <p class="mb-0">
                                        <span class="d-none d-sm-inline">Total Aset</span>
                                        <span class="d-sm-none">Total</span>
                                    </p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-map fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card asset-card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1"><?= $total_bersertifikat ?></h3>
                                    <p class="mb-0">
                                        <span class="d-none d-sm-inline">Bersertifikat</span>
                                        <span class="d-sm-none">Sertifikat</span>
                                    </p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-certificate fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card asset-card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1"><?= number_format($total_luas, 0) ?></h3>
                                    <p class="mb-0">
                                        <span class="d-none d-sm-inline">Total Luas</span>
                                        <span class="d-sm-none">Luas</span>
                                    </p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-ruler-combined fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card asset-card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1">
                                        <span class="d-none d-lg-inline">Rp <?= number_format($total_nilai, 0, ',', '.') ?></span>
                                        <span class="d-lg-none">Rp <?= number_format($total_nilai / 1000000, 1, ',', '.') ?>M</span>
                                    </h3>
                                    <p class="mb-0">
                                        <span class="d-none d-sm-inline">Total Nilai</span>
                                        <span class="d-sm-none">Nilai</span>
                                    </p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-money-bill-wave fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4 page-header">
                <div>
                    <h2 class="mb-1">
                        <span class="d-none d-sm-inline">Data Aset Tanah (KIB A)</span>
                        <span class="d-sm-none">Aset Tanah</span>
                    </h2>
                    <p class="text-muted mb-0">
                        <span class="d-none d-sm-inline">Kelola data aset tanah milik Dinas Perhubungan</span>
                        <span class="d-sm-none">Kelola tanah Dishub</span>
                    </p>
                </div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Tambah Aset Tanah</span>
                    <span class="d-sm-none">Tambah</span>
                </button>
            </div>

            <!-- Data Table -->
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="kibATable" class="table table-striped">
                            <thead>
                                <tr>
                                    <th class="d-none d-md-table-cell">No</th>
                                    <th style="min-width: 150px;">Kode</th>
                                    <th>Informasi Tanah</th>
                                    <th class="d-none d-lg-table-cell">Luas</th>
                                    <th class="d-none d-xl-table-cell">Hak Tanah</th>
                                    <th class="d-none d-xl-table-cell">Sertifikat</th>
                                    <th class="d-none d-lg-table-cell">Nilai</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; foreach ($kib_a as $row): ?>
                                <tr>
                                    <td class="d-none d-md-table-cell"><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($row['kode_barang'] ?? 'N/A') ?></td>
                                    <td>
                                        <div class="land-info">
                                            <div class="land-main">
                                                <i class="fas fa-map-marked-alt me-2 text-primary"></i>
                                                <strong><?= htmlspecialchars($row['nama_barang'] ?? '') ?></strong>
                                            </div>
                                            <div class="land-meta">
                                                <span class="text-muted">
                                                    <i class="fas fa-map-marker-alt"></i> 
                                                    <?= htmlspecialchars($row['lokasi'] ?? '') ?>
                                                </span>
                                                <span class="d-lg-none badge bg-info">
                                                    <?= number_format($row['luas'] ?? 0, 0, ',', '.') ?> m²
                                                </span>
                                                <span class="d-xl-none badge land-badge bg-<?= 
                                                    ($row['hak'] ?? '') == 'Hak Milik' ? 'success' : 
                                                    (($row['hak'] ?? '') == 'Hak Guna Bangunan' ? 'warning' : 'secondary') 
                                                ?>">
                                                    <?= htmlspecialchars($row['hak'] ?? 'N/A') ?>
                                                </span>
                                                <?php if (!empty($row['sertifikat'])): ?>
                                                    <span class="d-xl-none text-success">
                                                        <i class="fas fa-certificate"></i> 
                                                        <small><?= htmlspecialchars($row['sertifikat']) ?></small>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="d-none d-lg-table-cell">
                                        <span class="badge bg-info">
                                            <?= number_format($row['luas'] ?? 0, 0) ?> m²
                                        </span>
                                    </td>
                                    <td class="d-none d-xl-table-cell">
                                        <span class="badge land-badge bg-<?= 
                                            ($row['hak'] ?? '') == 'Hak Milik' ? 'success' : 
                                            (($row['hak'] ?? '') == 'Hak Guna Bangunan' ? 'warning' : 'secondary') 
                                        ?>">
                                            <?= htmlspecialchars($row['hak'] ?? 'Tidak diketahui') ?>
                                        </span>
                                    </td>
                                    <td class="d-none d-xl-table-cell">
                                        <?php if (!empty($row['sertifikat'])): ?>
                                            <i class="fas fa-certificate text-success me-1"></i>
                                            <small><?= htmlspecialchars($row['sertifikat']) ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">
                                                <i class="fas fa-times me-1"></i>Belum ada
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="d-none d-lg-table-cell">
                                        <span class="d-none d-xl-inline">Rp </span><?= number_format($row['harga'] ?? 0, 0, ',', '.') ?>
                                    </td>
                                    <td>
                                        <div class="land-actions">
                                            <button class="btn btn-sm btn-info" 
                                                    onclick="viewDetail(<?= htmlspecialchars(json_encode($row)) ?>)"
                                                    title="Lihat Detail">
                                                <i class="fas fa-eye"></i>
                                                <span class="d-none d-lg-inline ms-1">Detail</span>
                                            </button>
                                            <button class="btn btn-sm btn-warning" 
                                                    onclick="editKibA(<?= htmlspecialchars(json_encode($row)) ?>)"
                                                    title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <div class="d-none d-md-inline-block">
                                                <a href="?delete=<?= $row['id'] ?>" 
                                                   class="btn btn-sm btn-danger"
                                                   onclick="return confirm('Yakin ingin menghapus aset tanah ini?')"
                                                   title="Hapus">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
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

    <!-- Add/Edit Modal -->
    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">
                            <span class="d-none d-sm-inline">Tambah Aset Tanah</span>
                            <span class="d-sm-none">Tambah</span>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" id="formAction" value="add">
                        <input type="hidden" name="id" id="kibAId">
                        
                        <!-- Header Organisasi -->
                        <div class="alert alert-info">
                            <h6 class="mb-2"><i class="fas fa-building me-2"></i>Informasi Organisasi</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-2">
                                        <label class="form-label mb-1 small">Provinsi</label>
                                        <input type="text" class="form-control form-control-sm" name="provinsi" id="provinsi" 
                                               value="PROVINSI KALIMANTAN TENGAH" readonly>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label mb-1 small">Kab./Kota</label>
                                        <input type="text" class="form-control form-control-sm" name="kabupaten_kota" id="kabupaten_kota" 
                                               value="PEMERINTAH PROVINSI KALIMANTAN TENGAH" readonly>
                                    </div>
                                    <div class="mb-0">
                                        <label class="form-label mb-1 small">Bidang</label>
                                        <input type="text" class="form-control form-control-sm" name="bidang" id="bidang" 
                                               value="Bidang Perhubungan">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-2">
                                        <label class="form-label mb-1 small">Unit Organisasi</label>
                                        <input type="text" class="form-control form-control-sm" name="unit_organisasi" id="unit_organisasi" 
                                               value="Dinas Perhubungan">
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label mb-1 small">Sub Unit Organisasi</label>
                                        <input type="text" class="form-control form-control-sm" name="sub_unit_organisasi" id="sub_unit_organisasi" 
                                               value="Dinas Perhubungan">
                                    </div>
                                    <div class="mb-0">
                                        <label class="form-label mb-1 small">NO. KODE LOKASI</label>
                                        <input type="text" class="form-control form-control-sm" name="no_kode_lokasi" id="no_kode_lokasi" 
                                               placeholder="11.01.24.00.06.01.01.00.1987">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Kode Barang *</label>
                                    <input type="text" class="form-control" name="kode_barang" id="kode_barang" 
                                           placeholder="Contoh: KIB.A.001" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Nama Barang *</label>
                                    <input type="text" class="form-control" name="nama_barang" id="nama_barang" 
                                           placeholder="Contoh: Tanah Kantor Dishub" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Register</label>
                                    <input type="number" class="form-control" name="register" id="register" 
                                           placeholder="Nomor Register">
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label class="form-label">Lokasi *</label>
                                    <input type="text" class="form-control" name="lokasi" id="lokasi" 
                                           placeholder="Alamat lokasi tanah" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Luas (m²) *</label>
                                    <input type="text" class="form-control" name="luas" id="luas" 
                                           placeholder="11.618" required>
                                    <small class="text-muted">Format: 11.618</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Hak *</label>
                                    <select class="form-control" name="hak" id="hak" required>
                                        <option value="">Pilih Hak Tanah</option>
                                        <option value="Hak Milik">Hak Milik</option>
                                        <option value="Hak Guna Usaha">Hak Guna Usaha</option>
                                        <option value="Hak Guna Bangunan">Hak Guna Bangunan</option>
                                        <option value="Hak Pakai">Hak Pakai</option>
                                        <option value="Hak Pengelolaan">Hak Pengelolaan</option>
                                        <option value="Tanah Negara">Tanah Negara</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Tahun Pengadaan</label>
                                    <input type="number" class="form-control" name="tahun_pengadaan" id="tahun_pengadaan" 
                                           placeholder="2025" min="1900" max="2100">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Tanggal</label>
                                    <input type="date" class="form-control" name="tanggal" id="tanggal">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Sertifikat</label>
                                    <input type="text" class="form-control" name="sertifikat" id="sertifikat" 
                                           placeholder="Nomor sertifikat (opsional)">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Penggunaan *</label>
                                    <select class="form-control" name="penggunaan" id="penggunaan" required>
                                        <option value="">Pilih Penggunaan</option>
                                        <option value="Kantor">Kantor</option>
                                        <option value="Parkir">Parkir</option>
                                        <option value="Terminal">Terminal</option>
                                        <option value="Pool Kendaraan">Pool Kendaraan</option>
                                        <option value="Gudang">Gudang</option>
                                        <option value="Gudang">Dermaga</option>
                                        <option value="Lainnya">Lainnya</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Asal Usul *</label>
                                    <select class="form-control" name="asal_usul" id="asal_usul" required>
                                        <option value="">Pilih Asal Usul</option>
                                        <option value="Pembelian">Pembelian</option>
                                        <option value="Hibah">Hibah</option>
                                        <option value="Donasi">Donasi</option>
                                        <option value="Pertukaran">Pertukaran</option>
                                        <option value="Lainnya">Lainnya</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Harga (Rp) *</label>
                                    <input type="number" class="form-control" name="harga" id="harga" 
                                           placeholder="0" value="0" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Total (Rp) *</label>
                                    <input type="number" class="form-control" name="total" id="total" 
                                           placeholder="0" value="0" required>
                                    <small class="text-muted">Total nilai aset</small>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label class="form-label">Keterangan</label>
                                    <textarea class="form-control" name="keterangan" id="keterangan" rows="2" 
                                              placeholder="Keterangan tambahan (opsional)"></textarea>
                                </div>
                            </div>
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
                    <h5 class="modal-title">Detail Aset Tanah</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detailContent">
                    <!-- Detail content will be loaded here -->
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
            $('#kibATable').DataTable({
                language: {
                    url: "//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json"
                },
                order: [[1, 'asc']], // Sort by kode aset
                responsive: true,
                autoWidth: false,
                pageLength: window.innerWidth <= 768 ? 10 : 25, // Fewer items on mobile
                columnDefs: [
                    {
                        targets: [0], // No column
                        visible: window.innerWidth > 768
                    },
                    {
                        targets: [1], // Kode column
                        width: '140px',
                        className: 'text-wrap',
                        type: 'string',
                        render: function(data, type, row) {
                            // Untuk display dan filter, tampilkan sebagai HTML
                            if (type === 'display' || type === 'filter') {
                                // Escape untuk memastikan tidak diparse sebagai number
                                var escaped = String(data).replace(/\./g, '&#46;');
                                return '<span class="asset-code">' + escaped + '</span>';
                            }
                            // Untuk sorting, gunakan string asli
                            return String(data);
                        }
                    },
                    {
                        targets: [3], // Luas column
                        visible: window.innerWidth > 992
                    },
                    {
                        targets: [4, 5], // Hak tanah & sertifikat columns
                        visible: window.innerWidth > 1200
                    },
                    {
                        targets: [6], // Nilai column
                        visible: window.innerWidth > 992
                    },
                    {
                        targets: [7], // Action column
                        orderable: false
                    }
                ]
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

        // Submenu toggle function
        function toggleSubmenu(element) {
            const parentLi = element.parentElement;
            parentLi.classList.toggle('open');
        }
        
        function editKibA(data) {
            document.getElementById('modalTitle').innerHTML = window.innerWidth <= 576 ? 'Edit' : 'Edit Aset Tanah';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('kibAId').value = data.id;
            
            // Field organisasi
            document.getElementById('provinsi').value = data.provinsi || 'PROVINSI KALIMANTAN TENGAH';
            document.getElementById('kabupaten_kota').value = data.kabupaten_kota || 'PEMERINTAH PROVINSI KALIMANTAN TENGAH';
            document.getElementById('bidang').value = data.bidang || 'Bidang Perhubungan';
            document.getElementById('unit_organisasi').value = data.unit_organisasi || 'Dinas Perhubungan';
            document.getElementById('sub_unit_organisasi').value = data.sub_unit_organisasi || 'Dinas Perhubungan';
            document.getElementById('no_kode_lokasi').value = data.no_kode_lokasi || '';
            
            // Field aset
            document.getElementById('kode_barang').value = data.kode_barang || '';
            document.getElementById('nama_barang').value = data.nama_barang || '';
            document.getElementById('register').value = data.register || '';
            document.getElementById('lokasi').value = data.lokasi || '';
            
            // Format luas dengan pemisah ribuan tanpa desimal
            let luasValue = parseFloat(data.luas || 0);
            let luasFormatted = luasValue.toLocaleString('id-ID', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            });
            document.getElementById('luas').value = luasFormatted;
            
            document.getElementById('tahun_pengadaan').value = data.tahun_pengadaan || '';
            document.getElementById('tanggal').value = data.tanggal || '';
            document.getElementById('hak').value = data.hak || '';
            document.getElementById('sertifikat').value = data.sertifikat || '';
            document.getElementById('penggunaan').value = data.penggunaan || '';
            document.getElementById('asal_usul').value = data.asal_usul || '';
            document.getElementById('harga').value = data.harga || 0;
            document.getElementById('total').value = data.total || 0;
            document.getElementById('keterangan').value = data.keterangan || '';
            
            var modal = new bootstrap.Modal(document.getElementById('addModal'));
            modal.show();
        }

        function viewDetail(data) {
            const detailContent = `
                <div class="container-fluid">
                    <div class="row g-3">
                        <!-- Informasi Organisasi -->
                        <div class="col-12">
                            <div class="card shadow-sm border-primary">
                                <div class="card-header bg-primary text-white">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-building me-2"></i>Informasi Organisasi
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <table class="table table-sm table-borderless mb-0">
                                        <tr><td width="40%"><strong>Provinsi:</strong></td><td>${data.provinsi || 'PROVINSI KALIMANTAN TENGAH'}</td></tr>
                                        <tr><td width="40%"><strong>Kabupaten/Kota:</strong></td><td>${data.kabupaten_kota || 'PEMERINTAH PROVINSI KALIMANTAN TENGAH'}</td></tr>
                                        <tr><td width="40%"><strong>Bidang:</strong></td><td>${data.bidang || 'Bidang Perhubungan'}</td></tr>
                                        <tr><td width="40%"><strong>Unit Organisasi:</strong></td><td>${data.unit_organisasi || 'Dinas Perhubungan'}</td></tr>
                                        <tr><td width="40%"><strong>Sub Unit Organisasi:</strong></td><td>${data.sub_unit_organisasi || 'Dinas Perhubungan'}</td></tr>
                                        <tr><td width="40%"><strong>No. Kode Lokasi:</strong></td><td>${data.no_kode_lokasi || '-'}</td></tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Informasi Dasar -->
                        <div class="col-12">
                            <div class="card shadow-sm">
                                <div class="card-header bg-info text-white">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-info-circle me-2"></i>Informasi Dasar
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <table class="table table-sm table-borderless mb-0">
                                        <tr><td width="40%"><strong>Kode Barang:</strong></td><td><span class="badge bg-dark">${data.kode_barang || 'N/A'}</span></td></tr>
                                        <tr><td width="40%"><strong>Register:</strong></td><td>${data.register || '-'}</td></tr>
                                        <tr><td width="40%"><strong>Nama Barang:</strong></td><td>${data.nama_barang || ''}</td></tr>
                                        <tr><td width="40%"><strong>Lokasi:</strong></td><td>${data.lokasi || ''}</td></tr>
                                        <tr><td width="40%"><strong>Luas:</strong></td><td><span class="badge bg-info">${new Intl.NumberFormat('id-ID').format(data.luas || 0)} m²</span></td></tr>
                                        <tr><td width="40%"><strong>Penggunaan:</strong></td><td>${data.penggunaan || '-'}</td></tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Spesifikasi Tanah -->
                        <div class="col-12">
                            <div class="card shadow-sm">
                                <div class="card-header bg-success text-white">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-map-marked-alt me-2"></i>Spesifikasi Tanah
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <table class="table table-sm table-borderless mb-0">
                                        <tr><td width="40%"><strong>Tahun Pengadaan:</strong></td><td>${data.tahun_pengadaan || '-'}</td></tr>
                                        <tr><td width="40%"><strong>Tanggal:</strong></td><td>${data.tanggal ? new Date(data.tanggal).toLocaleDateString('id-ID', {day: '2-digit', month: 'long', year: 'numeric'}) : '-'}</td></tr>
                                        <tr><td width="40%"><strong>Hak:</strong></td><td><span class="badge bg-secondary">${data.hak || 'Tidak diketahui'}</span></td></tr>
                                        <tr><td width="40%"><strong>Sertifikat:</strong></td><td>${data.sertifikat || 'Belum ada'}</td></tr>
                                        <tr><td width="40%"><strong>Asal Usul:</strong></td><td>${data.asal_usul || '-'}</td></tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Informasi Harga -->
                        <div class="col-12">
                            <div class="card shadow-sm">
                                <div class="card-header bg-secondary text-white">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-money-bill-wave me-2"></i>Informasi Harga
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <table class="table table-sm table-borderless mb-0">
                                        <tr><td width="40%"><strong>Harga Satuan:</strong></td><td><strong class="text-success">Rp ${new Intl.NumberFormat('id-ID').format(data.harga || 0)}</strong></td></tr>
                                        <tr><td width="40%"><strong>Total Harga:</strong></td><td><strong class="text-success">Rp ${new Intl.NumberFormat('id-ID').format(data.total || 0)}</strong></td></tr>
                                        <tr><td width="40%"><strong>Terdaftar:</strong></td><td>${data.created_at ? new Date(data.created_at).toLocaleDateString('id-ID', {day: '2-digit', month: 'long', year: 'numeric'}) : '-'}</td></tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        ${data.keterangan ? `
                            <div class="col-12">
                                <div class="card shadow-sm">
                                    <div class="card-header bg-warning text-dark">
                                        <h6 class="card-title mb-0">
                                            <i class="fas fa-sticky-note me-2"></i>Keterangan
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-0">${data.keterangan}</p>
                                    </div>
                                </div>
                            </div>
                        ` : ''}
                    </div>
                </div>
            `;
            
            document.getElementById('detailContent').innerHTML = detailContent;
            var modal = new bootstrap.Modal(document.getElementById('detailModal'));
            modal.show();
        }
        
        // Reset form when modal is hidden
        document.getElementById('addModal').addEventListener('hidden.bs.modal', function() {
            document.getElementById('modalTitle').innerHTML = window.innerWidth <= 576 ? 'Tambah' : 'Tambah Aset Tanah';
            document.getElementById('formAction').value = 'add';
            this.querySelector('form').reset();
            document.getElementById('harga_perolehan').value = '0'; // Set default value
        });

        // Format luas input dengan pemisah ribuan (titik) tanpa desimal
        document.getElementById('luas').addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, ''); // Hanya angka
            
            // Format dengan titik sebagai pemisah ribuan
            this.value = value.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        });

        // Konversi format luas sebelum submit
        document.querySelector('#addModal form').addEventListener('submit', function(e) {
            let luasInput = document.getElementById('luas');
            let luasValue = luasInput.value;
            
            // Konversi format Indonesia ke format database (hapus titik pemisah ribuan)
            let luasNumeric = luasValue.replace(/\./g, '');
            
            // Buat hidden input untuk nilai numeric
            let hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'luas';
            hiddenInput.value = luasNumeric;
            
            // Ubah name input asli agar tidak terkirim
            luasInput.name = 'luas_display';
            
            // Tambahkan hidden input ke form
            this.appendChild(hiddenInput);
        });

        // Format number input
        document.getElementById('harga_perolehan').addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, ''); // Only allow numbers
            if (this.value === '') this.value = '0'; // Set default to 0
        });
    </script>
</body>
</html>