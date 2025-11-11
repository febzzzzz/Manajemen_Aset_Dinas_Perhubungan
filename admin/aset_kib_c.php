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

// Handle add/edit KIB C
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $stmt = $pdo->prepare("
            INSERT INTO aset_kib_c (
                provinsi, kabupaten_kota, bidang, unit_organisasi, sub_unit_organisasi, no_kode_lokasi,
                kode_barang, register, nama_barang, lokasi, 
                status_tanah, no_kode_tanah, no_dokumen_gedung, tgl_dokumen_gedung,
                luas_lantai, luas_tanah, jenis_konstruksi, tingkat, tahun_dibangun, 
                kondisi_bangunan, asal_usul, harga, keterangan
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $_POST['provinsi'] ?? 'PROVINSI KALIMANTAN TENGAH',
            $_POST['kabupaten_kota'] ?? 'PEMERINTAH PROVINSI KALIMANTAN TENGAH',
            $_POST['bidang'] ?? 'Bidang Perhubungan',
            $_POST['unit_organisasi'] ?? 'Dinas Perhubungan',
            $_POST['sub_unit_organisasi'] ?? 'Dinas Perhubungan',
            $_POST['no_kode_lokasi'] ?? '',
            $_POST['kode_barang'] ?? '',
            $_POST['register'] ?? 0,
            $_POST['nama_barang'] ?? '',
            $_POST['lokasi'] ?? '',
            $_POST['status_tanah'] ?? '',
            $_POST['no_kode_tanah'] ?? '',
            $_POST['no_dokumen_gedung'] ?? '',
            $_POST['tgl_dokumen_gedung'] ?? null,
            $_POST['luas_lantai'] ?? 0,
            $_POST['luas_tanah'] ?? 0,
            $_POST['jenis_konstruksi'] ?? '',
            $_POST['tingkat'] ?? '',
            $_POST['tahun_dibangun'] ?? null,
            $_POST['kondisi_bangunan'] ?? '',
            $_POST['asal_usul'] ?? '',
            $_POST['harga'] ?? 0,
            $_POST['keterangan'] ?? ''
        ]);
        $success = "Data gedung & bangunan berhasil ditambahkan!";
    } else if ($_POST['action'] === 'edit') {
        $stmt = $pdo->prepare("
            UPDATE aset_kib_c SET 
                provinsi = ?, kabupaten_kota = ?, bidang = ?, unit_organisasi = ?, 
                sub_unit_organisasi = ?, no_kode_lokasi = ?,
                kode_barang = ?, register = ?, nama_barang = ?, lokasi = ?,
                status_tanah = ?, no_kode_tanah = ?, no_dokumen_gedung = ?, tgl_dokumen_gedung = ?,
                luas_lantai = ?, luas_tanah = ?, jenis_konstruksi = ?, tingkat = ?, tahun_dibangun = ?, 
                kondisi_bangunan = ?, asal_usul = ?, harga = ?, keterangan = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $_POST['provinsi'] ?? 'PROVINSI KALIMANTAN TENGAH',
            $_POST['kabupaten_kota'] ?? 'PEMERINTAH PROVINSI KALIMANTAN TENGAH',
            $_POST['bidang'] ?? 'Bidang Perhubungan',
            $_POST['unit_organisasi'] ?? 'Dinas Perhubungan',
            $_POST['sub_unit_organisasi'] ?? 'Dinas Perhubungan',
            $_POST['no_kode_lokasi'] ?? '',
            $_POST['kode_barang'] ?? '',
            $_POST['register'] ?? 0,
            $_POST['nama_barang'] ?? '',
            $_POST['lokasi'] ?? '',
            $_POST['status_tanah'] ?? '',
            $_POST['no_kode_tanah'] ?? '',
            $_POST['no_dokumen_gedung'] ?? '',
            $_POST['tgl_dokumen_gedung'] ?? null,
            $_POST['luas_lantai'] ?? 0,
            $_POST['luas_tanah'] ?? 0,
            $_POST['jenis_konstruksi'] ?? '',
            $_POST['tingkat'] ?? '',
            $_POST['tahun_dibangun'] ?? null,
            $_POST['kondisi_bangunan'] ?? '',
            $_POST['asal_usul'] ?? '',
            $_POST['harga'] ?? 0,
            $_POST['keterangan'] ?? '',
            $_POST['id'] ?? null
        ]);
        $success = "Data gedung & bangunan berhasil diperbarui!";
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM aset_kib_c WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $success = "Aset gedung & bangunan berhasil dihapus!";
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Get KIB C data - HANYA GEDUNG & BANGUNAN (is_dermaga = 'Tidak')
try {
    $stmt = $pdo->query("SELECT * FROM aset_kib_c WHERE is_dermaga = 'Tidak' ORDER BY id DESC");
    $kib_c = $stmt->fetchAll();
} catch (PDOException $e) {
    // If error, get all data
    $stmt = $pdo->query("SELECT * FROM aset_kib_c ORDER BY id DESC");
    $kib_c = $stmt->fetchAll();
}

// Calculate safe statistics
$total_kib_c = count($kib_c);
$total_kondisi_baik = count(array_filter($kib_c, function($k) { 
    return ($k['kondisi_bangunan'] ?? '') == 'baik'; 
}));
$total_luas_lantai = array_sum(array_map(function($k) { 
    return $k['luas_lantai'] ?? 0; 
}, $kib_c));
$total_nilai = array_sum(array_map(function($k) { 
    return $k['harga'] ?? 0; 
}, $kib_c));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KIB C (Gedung & Bangunan) - Manajemen Aset Dishub</title>
    <link rel="stylesheet" href="../assets/css/aset_kib_c.css">
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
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
                    <span class="h5 mb-0 d-none d-sm-inline">KIB C (Gedung & Bangunan)</span>
                    <span class="h6 mb-0 d-sm-none">KIB C</span>
                    <small class="text-muted d-block d-none d-sm-block">Kelola data aset gedung & bangunan Dinas Perhubungan</small>
                </div>
            </div>
            <div class="user-info">
                <div class="dropdown">
                    <button class="btn btn-link dropdown-toggle text-decoration-none p-0" type="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-2"></i>
                        <span class="d-none d-md-inline"><?= $_SESSION['nama'] ?></span>
                        <span class="d-md-none">Menu</span>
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
                    <div class="card building-card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1"><?= $total_kib_c ?></h3>
                                    <p class="mb-0">
                                        <span class="d-none d-sm-inline">Total Gedung</span>
                                        <span class="d-sm-none">Total</span>
                                    </p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-building fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card building-card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1"><?= $total_kondisi_baik ?></h3>
                                    <p class="mb-0">
                                        <span class="d-none d-sm-inline">Kondisi Baik</span>
                                        <span class="d-sm-none">Baik</span>
                                    </p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-check-circle fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card building-card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1"><?= number_format($total_luas_lantai, 0) ?></h3>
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
                    <div class="card building-card bg-warning text-white">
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
                        <span class="d-none d-sm-inline">
                            <div class="btn-group">
                                <button type="button" class="btn btn-outline-primary active">
                                    <i class="fas fa-building me-2"></i>Gedung & Bangunan
                                </button>
                                <button type="button" class="btn btn-outline-primary" onclick="window.location.href='aset_kib_c_dermaga.php'">
                                    <i class="fas fa-ship me-2"></i>Dermaga
                                </button>
                            </div>
                            <small class="d-block mt-2 text-muted">KIB C - Kartu Inventaris Barang</small>
                        </span>
                        <span class="d-sm-none">
                            <select class="form-select form-select-sm" onchange="if(this.value) window.location.href=this.value">
                                <option value="">Gedung & Bangunan</option>
                                <option value="aset_kib_c_dermaga.php">Dermaga</option>
                            </select>
                        </span>
                    </h2>
                    <p class="text-muted mb-0">
                        <span class="d-none d-sm-inline">Kelola data aset gedung & bangunan milik Dinas Perhubungan</span>
                        <span class="d-sm-none">Kelola gedung Dishub</span>
                    </p>
                </div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Tambah Gedung & Bangunan</span>
                    <span class="d-sm-none">Tambah</span>
                </button>
            </div>

            <!-- Data Table -->
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="kibCTable" class="table table-striped">
                            <thead>
                                <tr>
                                    <th class="d-none d-md-table-cell">No</th>
                                    <th>Kode</th>
                                    <th>Informasi Bangunan</th>
                                    <th class="d-none d-lg-table-cell">Konstruksi</th>
                                    <th class="d-none d-xl-table-cell">Luas (m²)</th>
                                    <th class="d-none d-lg-table-cell">Tingkat</th>
                                    <th class="d-none d-xl-table-cell">Tahun</th>
                                    <th class="d-none d-lg-table-cell">Kondisi</th>
                                    <th class="d-none d-xl-table-cell">Nilai</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; foreach ($kib_c as $row): ?>
                                <tr>
                                    <td class="d-none d-md-table-cell"><?= $no++ ?></td>
                                    <td>
                                        <span class="asset-code"><?= htmlspecialchars($row['kode_barang'] ?? 'N/A') ?></span>
                                    </td>
                                    <td>
                                        <div class="building-info">
                                            <div class="building-main">
                                                <i class="fas fa-building me-2 text-primary"></i>
                                                <strong><?= htmlspecialchars($row['nama_barang'] ?? '') ?></strong>
                                            </div>
                                            <div class="building-meta">
                                                <span class="text-muted">
                                                    <i class="fas fa-map-marker-alt"></i> 
                                                    <?= htmlspecialchars($row['lokasi'] ?? '') ?>
                                                </span>
                                                <span class="d-lg-none badge construction-badge bg-<?= 
                                                    ($row['jenis_konstruksi'] ?? '') == 'Beton Bertulang' ? 'success' : 
                                                    (($row['jenis_konstruksi'] ?? '') == 'Baja' ? 'info' : 'secondary') 
                                                ?>">
                                                    <?= htmlspecialchars($row['jenis_konstruksi'] ?? 'N/A') ?>
                                                </span>
                                                <span class="d-xl-none badge bg-info">
                                                    Lantai: <?= number_format($row['luas_lantai'] ?? 0, 0) ?> m²
                                                </span>
                                                <span class="d-lg-none badge bg-info">
                                                    <?= ($row['tingkat'] ?? 0) ?> Lantai
                                                </span>
                                                <span class="d-lg-none badge condition-badge bg-<?= 
                                                    ($row['kondisi_bangunan'] ?? '') == 'baik' ? 'success' : 
                                                    (($row['kondisi_bangunan'] ?? '') == 'rusak ringan' ? 'warning' : 'danger') 
                                                ?>">
                                                    <?= ucfirst(str_replace('_', ' ', $row['kondisi_bangunan'] ?? 'N/A')) ?>
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="d-none d-lg-table-cell">
                                        <span class="badge construction-badge bg-<?= 
                                            ($row['jenis_konstruksi'] ?? '') == 'Beton Bertulang' ? 'success' : 
                                            (($row['jenis_konstruksi'] ?? '') == 'Baja' ? 'info' : 'secondary') 
                                        ?>">
                                            <?= htmlspecialchars($row['jenis_konstruksi'] ?? 'Tidak diketahui') ?>
                                        </span>
                                    </td>
                                    <td class="d-none d-xl-table-cell">
                                        <div class="small">
                                            <strong>Lantai:</strong> <?= number_format($row['luas_lantai'] ?? 0, 0) ?> m²<br>
                                            <span class="text-muted">Tanah: <?= number_format($row['luas_tanah'] ?? 0, 0) ?> m²</span>
                                        </div>
                                    </td>
                                    <td class="d-none d-lg-table-cell">
                                        <span class="badge bg-info">
                                            <?= ($row['tingkat'] ?? 0) ?> Lantai
                                        </span>
                                    </td>
                                    <td class="d-none d-xl-table-cell"><?= htmlspecialchars($row['tahun_dibangun'] ?? '') ?></td>
                                    <td class="d-none d-lg-table-cell">
                                        <span class="badge condition-badge bg-<?= 
                                            ($row['kondisi_bangunan'] ?? '') == 'baik' ? 'success' : 
                                            (($row['kondisi_bangunan'] ?? '') == 'rusak ringan' ? 'warning' : 'danger') 
                                        ?>">
                                            <?= ucfirst(str_replace('_', ' ', $row['kondisi_bangunan'] ?? 'Tidak diketahui')) ?>
                                        </span>
                                    </td>
                                    <td class="d-none d-xl-table-cell">
                                        <span class="d-none d-xl-inline">Rp </span><?= number_format($row['harga'] ?? 0, 0, ',', '.') ?>
                                    </td>
                                    <td>
                                        <div class="building-actions">
                                            <button class="btn btn-sm btn-info" 
                                                    data-row="<?= base64_encode(json_encode($row)) ?>"
                                                    onclick="viewDetail(JSON.parse(atob(this.getAttribute('data-row'))))"
                                                    title="Lihat Detail">
                                                <i class="fas fa-eye"></i>
                                                <span class="d-none d-lg-inline ms-1">Detail</span>
                                            </button>
                                            <button class="btn btn-sm btn-warning" 
                                                    data-row="<?= base64_encode(json_encode($row)) ?>"
                                                    onclick="editKibC(JSON.parse(atob(this.getAttribute('data-row'))))"
                                                    title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <div class="d-none d-md-inline-block">
                                                <a href="?delete=<?= $row['id'] ?>" 
                                                   class="btn btn-sm btn-danger"
                                                   onclick="return confirm('Yakin ingin menghapus aset gedung & bangunan ini?')"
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
                            <span class="d-none d-sm-inline">Tambah Gedung & Bangunan</span>
                            <span class="d-sm-none">Tambah</span>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" id="formAction" value="add">
                        <input type="hidden" name="id" id="kibCId">
                        
                        <!-- Informasi Organisasi -->
                        <div class="alert alert-info">
                            <h6 class="alert-heading mb-3">
                                <i class="fas fa-building me-2"></i>Informasi Organisasi
                            </h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Provinsi</label>
                                        <input type="text" class="form-control" name="provinsi" id="provinsi" 
                                               value="PROVINSI KALIMANTAN TENGAH" readonly>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Kabupaten/Kota</label>
                                        <input type="text" class="form-control" name="kabupaten_kota" id="kabupaten_kota" 
                                               value="PEMERINTAH PROVINSI KALIMANTAN TENGAH" readonly>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Bidang</label>
                                        <input type="text" class="form-control" name="bidang" id="bidang" 
                                               value="Bidang Perhubungan">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Unit Organisasi</label>
                                        <input type="text" class="form-control" name="unit_organisasi" id="unit_organisasi" 
                                               value="Dinas Perhubungan">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Sub Unit Organisasi</label>
                                        <input type="text" class="form-control" name="sub_unit_organisasi" id="sub_unit_organisasi" 
                                               value="Dinas Perhubungan">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="mb-0">
                                        <label class="form-label">No. Kode Lokasi</label>
                                        <input type="text" class="form-control" name="no_kode_lokasi" id="no_kode_lokasi" 
                                               placeholder="Contoh: 62.01.01">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Kode Barang</label>
                                    <input type="text" class="form-control" name="kode_barang" id="kode_barang" 
                                           placeholder="Contoh: KIB.C.G001 atau KIBC.G001">
                                    <small class="text-muted">Gunakan prefix KIB.C.G atau KIBC.G untuk gedung</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Register *</label>
                                    <input type="number" class="form-control" name="register" id="register" 
                                           placeholder="Nomor Register" required>
                                </div>
                            </div>
                            <!-- <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Tahun Dibangun</label>
                                    <input type="number" class="form-control" name="tahun_dibangun" id="tahun_dibangun" 
                                           min="1900" max="<?= date('Y') ?>" placeholder="<?= date('Y') ?>">
                                </div>
                            </div> -->
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label">Nama Barang</label>
                                    <input type="text" class="form-control" name="nama_barang" id="nama_barang" 
                                           placeholder="Contoh: Gedung Kantor Dishub">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label">Lokasi</label>
                                    <textarea class="form-control" name="lokasi" id="lokasi" rows="2"
                                              placeholder="Alamat atau lokasi gedung"></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Luas Lantai (m²)</label>
                                    <input type="number" step="0.01" class="form-control" name="luas_lantai" id="luas_lantai" 
                                           placeholder="0.00">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Luas Tanah (m²)</label>
                                    <input type="number" step="0.01" class="form-control" name="luas_tanah" id="luas_tanah" 
                                           placeholder="0.00">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Jenis Konstruksi</label>
                                    <select class="form-control" name="jenis_konstruksi" id="jenis_konstruksi">
                                        <option value="">Pilih Jenis Konstruksi</option>
                                        <option value="Beton Bertulang">Beton Bertulang</option>
                                        <option value="Baja">Baja</option>
                                        <option value="Kayu">Kayu</option>
                                        <option value="Bambu">Bambu</option>
                                        <option value="Campuran">Campuran</option>
                                        <option value="Lainnya">Lainnya</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Tingkat (Lantai)</label>
                                    <input type="number" class="form-control" name="tingkat" id="tingkat" 
                                           placeholder="Contoh: 2">
                                    <small class="text-muted">Jumlah lantai bangunan</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Tahun Dibangun</label>
                                    <input type="number" class="form-control" name="tahun_dibangun" id="tahun_dibangun" 
                                           placeholder="2025" min="1900" max="2100">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Kondisi Bangunan</label>
                                    <select class="form-control" name="kondisi_bangunan" id="kondisi_bangunan">
                                        <option value="">Pilih Kondisi</option>
                                        <option value="baik">Baik</option>
                                        <option value="rusak ringan">Rusak Ringan</option>
                                        <option value="rusak berat">Rusak Berat</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Asal Usul</label>
                                    <select class="form-control" name="asal_usul" id="asal_usul">
                                        <option value="">Pilih Asal Usul</option>
                                        <option value="Pembangunan Sendiri">Pembangunan Sendiri</option>
                                        <option value="Pembelian">Pembelian</option>
                                        <option value="Hibah">Hibah</option>
                                        <option value="Donasi">Donasi</option>
                                        <option value="Lainnya">Lainnya</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Harga Perolehan (Rp)</label>
                                    <input type="text" class="form-control" name="harga_display" id="harga_display" 
                                           placeholder="0">
                                    <input type="hidden" name="harga" id="harga" value="0">
                                    <small class="text-muted">Format otomatis: Rp 1.000.000</small>
                                </div>
                            </div>
                        </div>
                        
                        <hr>
                        <h6 class="mb-3"><i class="fas fa-file-alt me-2"></i>Informasi Tanah & Dokumen</h6>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Status Tanah *</label>
                                    <input type="text" class="form-control" name="status_tanah" id="status_tanah" 
                                           placeholder="Contoh: Tanah Negara / Hak Milik" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">No. Kode Tanah *</label>
                                    <input type="text" class="form-control" name="no_kode_tanah" id="no_kode_tanah" 
                                           placeholder="Nomor Kode Tanah" maxlength="15" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">No. Dokumen Gedung *</label>
                                    <input type="text" class="form-control" name="no_dokumen_gedung" id="no_dokumen_gedung" 
                                           placeholder="Nomor IMB / Dokumen Bangunan" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Tanggal Dokumen Gedung</label>
                                    <input type="date" class="form-control" name="tgl_dokumen_gedung" id="tgl_dokumen_gedung">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label">Keterangan</label>
                                    <textarea class="form-control" name="keterangan" id="keterangan" rows="3" 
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
                    <h5 class="modal-title">Detail Gedung & Bangunan</h5>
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
            $('#kibCTable').DataTable({
                language: {
                    url: "//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json"
                },
                order: [[1, 'asc']], // Sort by kode aset
                responsive: true,
                pageLength: window.innerWidth <= 768 ? 10 : 25, // Fewer items on mobile
                columnDefs: [
                    {
                        targets: [0], // No column
                        visible: window.innerWidth > 768
                    },
                    {
                        targets: [3], // Konstruksi column
                        visible: window.innerWidth > 992
                    },
                    {
                        targets: [4, 6, 8], // Luas, Tahun, Nilai columns
                        visible: window.innerWidth > 1200
                    },
                    {
                        targets: [5, 7], // Tingkat, Kondisi columns
                        visible: window.innerWidth > 992
                    },
                    {
                        targets: [9], // Action column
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

        // Format Rupiah untuk input harga
        function formatRupiah(angka) {
            const number_string = angka.replace(/[^,\d]/g, '').toString();
            const split = number_string.split(',');
            const sisa = split[0].length % 3;
            let rupiah = split[0].substr(0, sisa);
            const ribuan = split[0].substr(sisa).match(/\d{3}/gi);
            
            if (ribuan) {
                const separator = sisa ? '.' : '';
                rupiah += separator + ribuan.join('.');
            }
            
            rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
            return rupiah;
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

        function toggleSubmenu(element) {
            const parentLi = element.parentElement;
            parentLi.classList.toggle('open');
        }
        
        function editKibC(data) {
            console.log('Edit data:', data); // Debug
            
            document.getElementById('modalTitle').innerHTML = window.innerWidth <= 576 ? 'Edit' : 'Edit Gedung & Bangunan';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('kibCId').value = data.id;
            
            // Field Organisasi - dengan pengecekan null
            const setValueSafe = (id, value, defaultValue = '') => {
                const element = document.getElementById(id);
                if (element) {
                    element.value = value || defaultValue;
                } else {
                    console.warn('Element not found:', id);
                }
            };
            
            setValueSafe('provinsi', data.provinsi, 'PROVINSI KALIMANTAN TENGAH');
            setValueSafe('kabupaten_kota', data.kabupaten_kota, 'PEMERINTAH PROVINSI KALIMANTAN TENGAH');
            setValueSafe('bidang', data.bidang, 'Bidang Perhubungan');
            setValueSafe('unit_organisasi', data.unit_organisasi, 'Dinas Perhubungan');
            setValueSafe('sub_unit_organisasi', data.sub_unit_organisasi, 'Dinas Perhubungan');
            setValueSafe('no_kode_lokasi', data.no_kode_lokasi, '');
            
            // Field Aset Dasar
            setValueSafe('kode_barang', data.kode_barang, '');
            setValueSafe('register', data.register, '');
            setValueSafe('nama_barang', data.nama_barang, '');
            setValueSafe('lokasi', data.lokasi, '');
            
            // Field Luas & Konstruksi
            setValueSafe('luas_lantai', data.luas_lantai, '');
            setValueSafe('luas_tanah', data.luas_tanah, '');
            setValueSafe('jenis_konstruksi', data.jenis_konstruksi, '');
            setValueSafe('tingkat', data.tingkat, '');
            setValueSafe('tahun_dibangun', data.tahun_dibangun, '');
            setValueSafe('kondisi_bangunan', data.kondisi_bangunan, '');
            
            // Field Tanah & Dokumen
            setValueSafe('status_tanah', data.status_tanah, '');
            setValueSafe('no_kode_tanah', data.no_kode_tanah, '');
            setValueSafe('no_dokumen_gedung', data.no_dokumen_gedung, '');
            setValueSafe('tgl_dokumen_gedung', data.tgl_dokumen_gedung, '');
            
            // Field Asal Usul
            setValueSafe('asal_usul', data.asal_usul, '');
            
            // Set harga dengan format Rupiah
            const hargaValue = data.harga || 0;
            setValueSafe('harga', hargaValue, '0');
            
            const hargaDisplayField = document.getElementById('harga_display');
            if (hargaDisplayField) {
                hargaDisplayField.value = formatRupiah(hargaValue.toString());
            }
            
            setValueSafe('keterangan', data.keterangan, '');
            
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
                                        <tr><td width="40%"><strong>Nama Bangunan:</strong></td><td>${data.nama_barang || ''}</td></tr>
                                        <tr><td width="40%"><strong>Lokasi:</strong></td><td>${data.lokasi || ''}</td></tr>
                                        <tr><td width="40%"><strong>Luas Lantai:</strong></td><td><span class="badge bg-info">${new Intl.NumberFormat('id-ID').format(data.luas_lantai || 0)} m²</span></td></tr>
                                        <tr><td width="40%"><strong>Luas Tanah:</strong></td><td><span class="badge bg-info">${new Intl.NumberFormat('id-ID').format(data.luas_tanah || 0)} m²</span></td></tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Spesifikasi Bangunan -->
                        <div class="col-12">
                            <div class="card shadow-sm">
                                <div class="card-header bg-success text-white">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-building me-2"></i>Spesifikasi Bangunan
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <table class="table table-sm table-borderless mb-0">
                                        <tr><td width="40%"><strong>Jenis Konstruksi:</strong></td><td><span class="badge bg-secondary">${data.jenis_konstruksi || 'Tidak diketahui'}</span></td></tr>
                                        <tr><td width="40%"><strong>Jumlah Tingkat:</strong></td><td><span class="badge bg-info">${data.tingkat || 0} Lantai</span></td></tr>
                                        <tr><td width="40%"><strong>Tahun Dibangun:</strong></td><td>${data.tahun_dibangun || '-'}</td></tr>
                                        <tr><td width="40%"><strong>Kondisi:</strong></td><td><span class="badge bg-${data.kondisi_bangunan === 'baik' ? 'success' : data.kondisi_bangunan === 'rusak ringan' ? 'warning' : 'danger'}">${(data.kondisi_bangunan || 'Tidak diketahui').toUpperCase()}</span></td></tr>
                                        <tr><td width="40%"><strong>Asal Usul:</strong></td><td>${data.asal_usul || ''}</td></tr>
                                        <tr><td width="40%"><strong>Harga Perolehan:</strong></td><td><strong class="text-success">Rp ${new Intl.NumberFormat('id-ID').format(data.harga || 0)}</strong></td></tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Informasi Tanah & Dokumen -->
                        <div class="col-12">
                            <div class="card shadow-sm">
                                <div class="card-header bg-secondary text-white">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-file-alt me-2"></i>Informasi Tanah & Dokumen
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <table class="table table-sm table-borderless mb-0">
                                        <tr><td width="40%"><strong>Status Tanah:</strong></td><td>${data.status_tanah || '-'}</td></tr>
                                        <tr><td width="40%"><strong>No. Kode Tanah:</strong></td><td><span class="badge bg-secondary">${data.no_kode_tanah || '-'}</span></td></tr>
                                        <tr><td width="40%"><strong>No. Dokumen Gedung:</strong></td><td>${data.no_dokumen_gedung || '-'}</td></tr>
                                        <tr><td width="40%"><strong>Tgl. Dokumen Gedung:</strong></td><td>${data.tgl_dokumen_gedung ? new Date(data.tgl_dokumen_gedung).toLocaleDateString('id-ID', {day: '2-digit', month: 'long', year: 'numeric'}) : '-'}</td></tr>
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
        
        document.getElementById('addModal').addEventListener('hidden.bs.modal', function() {
            document.getElementById('modalTitle').innerHTML = window.innerWidth <= 576 ? 'Tambah' : 'Tambah Gedung & Bangunan';
            document.getElementById('formAction').value = 'add';
            this.querySelector('form').reset();
            document.getElementById('harga').value = '0';
            document.getElementById('harga_display').value = '0';
        });

        // Event listener untuk format input harga
        document.getElementById('harga_display').addEventListener('input', function(e) {
            let nilai = this.value;
            this.value = formatRupiah(nilai);
            // Simpan nilai asli tanpa format ke hidden input
            document.getElementById('harga').value = nilai.replace(/\D/g, '') || '0';
        });

        console.log('✅ KIB C (Gedung & Bangunan) system loaded successfully');
        console.log('📱 Mobile responsive features enabled');
    </script>
</body>
</html>