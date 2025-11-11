<?php
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../includes/logo_functions.php';
requireAdmin();

// Function to generate unique asset code
function generateAssetCode($pdo, $jenis) {
    $prefix = $jenis === 'mobil' ? 'MB' : 'MT';
    $year = date('Y');
    
    // Get the last asset code for this year and type
    $stmt = $pdo->prepare("SELECT kode_aset FROM aset_kendaraan WHERE kode_aset LIKE ? ORDER BY kode_aset DESC LIMIT 1");
    $stmt->execute([$prefix . $year . '%']);
    $lastCode = $stmt->fetchColumn();
    
    if ($lastCode) {
        // Extract the sequence number
        $lastSequence = intval(substr($lastCode, -3));
        $newSequence = $lastSequence + 1;
    } else {
        $newSequence = 1;
    }
    
    return $prefix . $year . str_pad($newSequence, 3, '0', STR_PAD_LEFT);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add':
                    // Generate unique asset code
                    $kodeAset = generateAssetCode($pdo, $_POST['jenis_kendaraan']);
                    
                    $stmt = $pdo->prepare("INSERT INTO aset_kendaraan (jenis_kendaraan, merk_type, ukuran_cc, bahan, tahun, no_rangka, no_mesin, no_polisi, no_bpkb, nama_pemilik, lokasi, tgl_pajak, nilai_pajak, status_pajak, status_rsk, no_srt_lelang, no_srt_kehilangan, status_pemakaian, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'tersedia', NOW())");
                    $stmt->execute([
                        $_POST['jenis_kendaraan'] ?? '',
                        $_POST['merk_type'] ?? '',
                        $_POST['ukuran_cc'] ?? 0,
                        $_POST['bahan'] ?? '',
                        $_POST['tahun'] ?? 0,
                        $_POST['no_rangka'] ?? '',
                        $_POST['no_mesin'] ?? '',
                        $_POST['no_polisi'] ?? '',
                        $_POST['no_bpkb'] ?? '',
                        $_POST['nama_pemilik'] ?? '',
                        $_POST['lokasi'] ?? '',
                        $_POST['tgl_pajak'] ?? null,
                        $_POST['nilai_pajak'] ?? 0,
                        $_POST['status_pajak'] ?? 'belum_bayar',
                        $_POST['status_rsk'] ?? 'normal',
                        $_POST['no_srt_lelang'] ?? '',
                        $_POST['no_srt_kehilangan'] ?? ''
                    ]);
                    $success = "Kendaraan berhasil ditambahkan dengan kode aset: " . $kodeAset;
                    break;
                    
                case 'edit':
                    $stmt = $pdo->prepare("UPDATE aset_kendaraan SET jenis_kendaraan=?, merk_type=?, ukuran_cc=?, bahan=?, tahun=?, no_rangka=?, no_mesin=?, no_polisi=?, no_bpkb=?, nama_pemilik=?, lokasi=?, tgl_pajak=?, nilai_pajak=?, status_pajak=?, status_rsk=?, no_srt_lelang=?, no_srt_kehilangan=?, updated_at=NOW() WHERE id=?");
                    $stmt->execute([
                        $_POST['jenis_kendaraan'] ?? '',
                        $_POST['merk_type'] ?? '',
                        $_POST['ukuran_cc'] ?? 0,
                        $_POST['bahan'] ?? '',
                        $_POST['tahun'] ?? 0,
                        $_POST['no_rangka'] ?? '',
                        $_POST['no_mesin'] ?? '',
                        $_POST['no_polisi'] ?? '',
                        $_POST['no_bpkb'] ?? '',
                        $_POST['nama_pemilik'] ?? '',
                        $_POST['lokasi'] ?? '',
                        $_POST['tgl_pajak'] ?? null,
                        $_POST['nilai_pajak'] ?? 0,
                        $_POST['status_pajak'] ?? 'belum_bayar',
                        $_POST['status_rsk'] ?? 'normal',
                        $_POST['no_srt_lelang'] ?? '',
                        $_POST['no_srt_kehilangan'] ?? '',
                        $_POST['id']
                    ]);
                    $success = "Data kendaraan berhasil diperbarui!";
                    break;
            }
        }
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            if (strpos($e->getMessage(), 'kode_aset') !== false) {
                $error = "Kode aset sudah ada. Sistem akan generate kode baru secara otomatis.";
            } elseif (strpos($e->getMessage(), 'no_polisi') !== false) {
                $error = "Nomor polisi sudah terdaftar dalam sistem!";
            } else {
                $error = "Data duplikat terdeteksi: " . $e->getMessage();
            }
        } else {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    try {
        // Check if vehicle is currently being borrowed
        $checkBorrow = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE kendaraan_id = ? AND status IN ('pending', 'approved', 'dipinjam')");
        $checkBorrow->execute([$_GET['delete']]);
        $activeBorrow = $checkBorrow->fetchColumn();
        
        if ($activeBorrow > 0) {
            $error = "Tidak dapat menghapus kendaraan yang sedang dalam proses peminjaman atau sedang dipinjam.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM aset_kendaraan WHERE id = ?");
            $stmt->execute([$_GET['delete']]);
            $success = "Kendaraan berhasil dihapus!";
        }
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Get kendaraan data with additional info
try {
    $stmt = $pdo->query("SELECT *, 
        CASE 
            WHEN status_pemakaian = 'tersedia' THEN 'Tersedia'
            WHEN status_pemakaian = 'dipinjam' THEN 'Dipinjam'
            WHEN status_pemakaian = 'maintenance' THEN 'Maintenance'
            ELSE 'Tidak Aktif'
        END as status_display
        FROM aset_kendaraan 
        ORDER BY created_at DESC");
    $kendaraan = $stmt->fetchAll();
} catch (PDOException $e) {
    $kendaraan = [];
    $error = "Error mengambil data: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kendaraan - Manajemen Aset Dishub</title>
    <link rel="stylesheet" href="../assets/css/aset_kendaraan.css">
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <?php includeLogoCss(); 
?>
</head>
<body>
    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
    
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <?php displayNavbarLogo('text-center mb-3'); ?>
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
                    <i class="fas fa-clipboard-check"></i>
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
                    <span class="h5 mb-0 d-none d-sm-inline">Data Kendaraan</span>
                    <span class="h6 mb-0 d-sm-none">Kendaraan</span>
                    <small class="text-muted d-block d-none d-sm-block">Kelola data kendaraan Dinas Perhubungan</small>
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
                    <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-6 col-md-3">
                    <div class="card vehicle-card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1"><?= count($kendaraan) ?></h3>
                                    <p class="mb-0">
                                        <span class="d-none d-sm-inline">Total Kendaraan</span>
                                        <span class="d-sm-none">Total</span>
                                    </p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-car fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card vehicle-card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1"><?= count(array_filter($kendaraan, function($k) { return $k['status_pemakaian'] == 'tersedia'; })) ?></h3>
                                    <p class="mb-0">Tersedia</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-check-circle fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card vehicle-card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1"><?= count(array_filter($kendaraan, function($k) { return $k['status_pemakaian'] == 'dipinjam'; })) ?></h3>
                                    <p class="mb-0">Dipinjam</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-user-clock fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card vehicle-card bg-danger text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                        <h3 class="mb-1"><?= count(array_filter($kendaraan, function($k) { $kond = $k['kondisi'] ?? ''; return ($k['status_pemakaian'] ?? '') == 'maintenance' || $kond == 'rusak_berat'; })) ?></h3>
                                    <p class="mb-0">
                                        <span class="d-none d-sm-inline">Maintenance</span>
                                        <span class="d-sm-none">Perbaikan</span>
                                    </p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-tools fa-2x opacity-75"></i>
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
                        <span class="d-none d-sm-inline">Data Kendaraan</span>
                        <span class="d-sm-none">Kendaraan</span>
                    </h2>
                    <p class="text-muted mb-0">
                        <span class="d-none d-sm-inline">Kelola data kendaraan milik Dinas Perhubungan</span>
                        <span class="d-sm-none">Kelola kendaraan Dishub</span>
                    </p>
                </div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Tambah Kendaraan</span>
                    <span class="d-sm-none">Tambah</span>
                </button>
            </div>

            <!-- Data Table -->
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="kendaraanTable" class="table table-striped">
                            <thead>
                                <tr>
                                    <th class="d-none d-md-table-cell">No</th>
                                    <th>Kode</th>
                                    <th>Kendaraan</th>
                                    <th class="d-none d-lg-table-cell">Tahun</th>
                                    <th class="d-none d-xl-table-cell">Warna</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; foreach ($kendaraan as $row): ?>
                                <tr>
                                    <td class="d-none d-md-table-cell"><?= $no++ ?></td>
                                    <td>
                                        <span class="asset-code"><?= htmlspecialchars($row['kode_aset'] ?? 'N/A') ?></span>
                                    </td>
                                    <td>
                                        <div class="vehicle-info">
                                            <div class="vehicle-main">
                                                <i class="fas fa-<?= $row['jenis_kendaraan'] == 'mobil' ? 'car' : 'motorcycle' ?> me-2 text-primary"></i>
                                                <strong><?= htmlspecialchars($row['merk_type'] ?? 'N/A') ?></strong>
                                            </div>
                                            <div class="vehicle-meta">
                                                <span class="badge bg-secondary"><?= htmlspecialchars($row['no_polisi'] ?? 'N/A') ?></span>
                                                <span class="d-lg-none text-muted"><?= htmlspecialchars($row['tahun'] ?? 'N/A') ?></span>
                                                <span class="d-xl-none text-muted"><?= htmlspecialchars($row['bahan'] ?? 'N/A') ?></span>
                                                <span class="badge bg-<?= 
                                                    ($row['status_pajak'] ?? 'belum_bayar') == 'sudah_bayar' ? 'success' : 'warning'
                                                ?>">
                                                    <?= ucfirst(str_replace('_', ' ', ($row['status_pajak'] ?? 'belum_bayar'))) ?>
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="d-none d-lg-table-cell"><?= htmlspecialchars($row['tahun']) ?></td>
                                    <td class="d-none d-xl-table-cell"><?= htmlspecialchars($row['warna'] ?? 'Tidak diketahui') ?></td>
                                    <td>
                                        <span class="badge bg-<?= 
                                            $row['status_pemakaian'] == 'tersedia' ? 'success' : 
                                            ($row['status_pemakaian'] == 'dipinjam' ? 'warning' : 
                                            ($row['status_pemakaian'] == 'maintenance' ? 'info' : 'secondary'))
                                        ?>">
                                            <?= htmlspecialchars($row['status_display']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="vehicle-actions">
                                            <button class="btn btn-sm btn-info btn-view-detail" 
                                                    data-vehicle='<?= json_encode($row) ?>'
                                                    title="Lihat Detail">
                                                <i class="fas fa-eye"></i>
                                                <span class="d-none d-lg-inline ms-1">Detail</span>
                                            </button>
                                            <button class="btn btn-sm btn-warning btn-edit-vehicle" 
                                                    data-vehicle='<?= json_encode($row) ?>'
                                                    title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <div class="d-none d-md-inline-block">
                                                <a href="?delete=<?= $row['id'] ?>" 
                                                   class="btn btn-sm btn-danger"
                                                   onclick="return confirm('Yakin ingin menghapus kendaraan ini?')"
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
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">
                            <span class="d-none d-sm-inline">Tambah Kendaraan</span>
                            <span class="d-sm-none">Tambah</span>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" id="formAction" value="add">
                        <input type="hidden" name="id" id="kendaraanId">
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <small>Kode aset akan di-generate otomatis berdasarkan jenis kendaraan dan tahun.</small>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Jenis Kendaraan *</label>
                                    <select class="form-control" name="jenis_kendaraan" id="jenis_kendaraan" required>
                                        <option value="">Pilih Jenis</option>
                                        <option value="mobil">Mobil</option>
                                        <option value="motor">Motor</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Merk/Type *</label>
                                    <input type="text" class="form-control" name="merk_type" id="merk_type" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Ukuran CC</label>
                                    <input type="number" class="form-control" name="ukuran_cc" id="ukuran_cc" min="0">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Tahun *</label>
                                    <input type="number" class="form-control" name="tahun" id="tahun" 
                                           min="1980" max="<?= date('Y') ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">No. Polisi *</label>
                                    <input type="text" class="form-control" name="no_polisi" id="no_polisi" 
                                           style="text-transform: uppercase;" required>
                                    <small class="text-muted">Contoh: B1234XYZ</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Bahan</label>
                                    <input type="text" class="form-control" name="bahan" id="bahan">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">No. Rangka</label>
                                    <input type="text" class="form-control" name="no_rangka" id="no_rangka">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">No. Mesin</label>
                                    <input type="text" class="form-control" name="no_mesin" id="no_mesin">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">No. BPKB</label>
                                    <input type="text" class="form-control" name="no_bpkb" id="no_bpkb">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Nama Pemilik</label>
                                    <input type="text" class="form-control" name="nama_pemilik" id="nama_pemilik">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Lokasi</label>
                                    <input type="text" class="form-control" name="lokasi" id="lokasi">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Status Pajak</label>
                                    <select class="form-control" name="status_pajak" id="status_pajak">
                                        <option value="sudah_bayar">Sudah Bayar</option>
                                        <option value="belum_bayar" selected>Belum Bayar</option>
                                    </select>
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
                    <h5 class="modal-title">Detail Kendaraan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detailContent">
                    <!-- Content will be populated by JavaScript -->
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
            $('#kendaraanTable').DataTable({
                language: {
                    url: "//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json"
                },
                order: [[1, 'desc']], // Sort by asset code (newest first)
                responsive: true,
                pageLength: window.innerWidth <= 768 ? 10 : 25, // Fewer items on mobile
                columnDefs: [
                    {
                        targets: [0], // No column
                        visible: window.innerWidth > 768
                    },
                    {
                        targets: [3], // Tahun column
                        visible: window.innerWidth > 992
                    },
                    {
                        targets: [4], // Warna column
                        visible: window.innerWidth > 1200
                    },
                    {
                        targets: [6], // Action column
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
        
        function editKendaraan(data) {
            document.getElementById('modalTitle').innerHTML = window.innerWidth <= 576 ? 'Edit' : 'Edit Kendaraan';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('kendaraanId').value = data.id;
            document.getElementById('jenis_kendaraan').value = data.jenis_kendaraan;
            document.getElementById('merk_type').value = data.merk_type;
            document.getElementById('ukuran_cc').value = data.ukuran_cc || '';
            document.getElementById('tahun').value = data.tahun;
            document.getElementById('no_polisi').value = data.no_polisi;
            document.getElementById('bahan').value = data.bahan || '';
            document.getElementById('no_rangka').value = data.no_rangka || '';
            document.getElementById('no_mesin').value = data.no_mesin || '';
            document.getElementById('no_bpkb').value = data.no_bpkb || '';
            document.getElementById('nama_pemilik').value = data.nama_pemilik || '';
            document.getElementById('lokasi').value = data.lokasi || '';
            document.getElementById('status_pajak').value = data.status_pajak || 'belum_bayar';
            
            var modal = new bootstrap.Modal(document.getElementById('addModal'));
            modal.show();
        }

        function viewDetails(data) {
            const content = `
                <div class="row g-3">
                    <!-- Informasi Dasar -->
                    <div class="col-12">
                        <div class="card shadow-sm mb-3">
                            <div class="card-header bg-primary text-white py-2">
                                <span class="badge bg-light text-primary me-2">
                                    <i class="fas fa-info-circle"></i>
                                </span>
                                <strong>Informasi Dasar</strong>
                            </div>
                            <div class="card-body p-0">
                                <table class="table table-sm table-borderless mb-0">
                                    <tr>
                                        <td width="40%" class="ps-3">Kode Aset:</td>
                                        <td><span class="badge bg-dark">${data.kode_aset || 'N/A'}</span></td>
                                    </tr>
                                    <tr>
                                        <td width="40%" class="ps-3">Jenis Kendaraan:</td>
                                        <td><i class="fas fa-${data.jenis_kendaraan === 'mobil' ? 'car' : 'motorcycle'} me-2"></i><strong>${data.jenis_kendaraan ? data.jenis_kendaraan.charAt(0).toUpperCase() + data.jenis_kendaraan.slice(1) : 'N/A'}</strong></td>
                                    </tr>
                                    <tr>
                                        <td width="40%" class="ps-3">Merk/Type:</td>
                                        <td>${data.merk_type || 'N/A'}</td>
                                    </tr>
                                    <tr>
                                        <td width="40%" class="ps-3">Ukuran CC:</td>
                                        <td>${data.ukuran_cc || '-'}</td>
                                    </tr>
                                    <tr>
                                        <td width="40%" class="ps-3">Tahun Pembuatan:</td>
                                        <td><span class="badge bg-info">${data.tahun || 'N/A'}</span></td>
                                    </tr>
                                    <tr>
                                        <td width="40%" class="ps-3">No. Polisi:</td>
                                        <td><span class="badge bg-secondary">${data.no_polisi || 'N/A'}</span></td>
                                    </tr>
                                    <tr>
                                        <td width="40%" class="ps-3">Bahan Bakar:</td>
                                        <td>${data.bahan || '-'}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Spesifikasi Teknis -->
                    <div class="col-12">
                        <div class="card shadow-sm mb-3">
                            <div class="card-header bg-success text-white py-2">
                                <span class="badge bg-light text-success me-2">
                                    <i class="fas fa-cogs"></i>
                                </span>
                                <strong>Spesifikasi Teknis</strong>
                            </div>
                            <div class="card-body p-0">
                                <table class="table table-sm table-borderless mb-0">
                                    <tr>
                                        <td width="40%" class="ps-3">No. Rangka:</td>
                                        <td>${data.no_rangka || '-'}</td>
                                    </tr>
                                    <tr>
                                        <td width="40%" class="ps-3">No. Mesin:</td>
                                        <td>${data.no_mesin || '-'}</td>
                                    </tr>
                                    <tr>
                                        <td width="40%" class="ps-3">No. BPKB:</td>
                                        <td>${data.no_bpkb || '-'}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Kepemilikan & Status -->
                    <div class="col-12">
                        <div class="card shadow-sm mb-3">
                            <div class="card-header bg-info text-white py-2">
                                <span class="badge bg-light text-info me-2">
                                    <i class="fas fa-user"></i>
                                </span>
                                <strong>Kepemilikan & Status</strong>
                            </div>
                            <div class="card-body p-0">
                                <table class="table table-sm table-borderless mb-0">
                                    <tr>
                                        <td width="40%" class="ps-3">Nama Pemilik:</td>
                                        <td>${data.nama_pemilik || '-'}</td>
                                    </tr>
                                    <tr>
                                        <td width="40%" class="ps-3">Lokasi:</td>
                                        <td>${data.lokasi || '-'}</td>
                                    </tr>
                                    <tr>
                                        <td width="40%" class="ps-3">Status Pajak:</td>
                                        <td><span class="badge bg-${(data.status_pajak || 'belum_bayar') === 'sudah_bayar' ? 'success' : 'warning'}">${(data.status_pajak || 'belum_bayar').replace('_', ' ').toUpperCase()}</span></td>
                                    </tr>
                                    <tr>
                                        <td width="40%" class="ps-3">Tanggal Terdaftar:</td>
                                        <td>${data.created_at ? new Date(data.created_at).toLocaleDateString('id-ID', {day: 'numeric', month: 'long', year: 'numeric'}) : '-'}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            document.getElementById('detailContent').innerHTML = content;
            var modal = new bootstrap.Modal(document.getElementById('detailModal'));
            modal.show();
        }
        
        // Event listeners for detail and edit buttons
        document.addEventListener('click', function(e) {
            // Handle detail button
            if (e.target.closest('.btn-view-detail')) {
                const btn = e.target.closest('.btn-view-detail');
                const data = JSON.parse(btn.getAttribute('data-vehicle'));
                viewDetails(data);
            }
            
            // Handle edit button
            if (e.target.closest('.btn-edit-vehicle')) {
                const btn = e.target.closest('.btn-edit-vehicle');
                const data = JSON.parse(btn.getAttribute('data-vehicle'));
                editKendaraan(data);
            }
        });
        
        // Reset form when modal is hidden
        document.getElementById('addModal').addEventListener('hidden.bs.modal', function() {
            document.getElementById('modalTitle').innerHTML = window.innerWidth <= 576 ? 'Tambah' : 'Tambah Kendaraan';
            document.getElementById('formAction').value = 'add';
            this.querySelector('form').reset();
        });

        // Auto uppercase plat nomor
        document.getElementById('plat_nomor').addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });

        // Validate plat nomor format
        document.getElementById('plat_nomor').addEventListener('blur', function() {
            const platRegex = /^[A-Z]{1,2}\s?\d{1,4}\s?[A-Z]{1,3}$/;
            if (this.value && !platRegex.test(this.value)) {
                this.classList.add('is-invalid');
                if (!this.nextElementSibling || !this.nextElementSibling.classList.contains('invalid-feedback')) {
                    const feedback = document.createElement('div');
                    feedback.className = 'invalid-feedback';
                    feedback.textContent = 'Format plat nomor tidak valid. Contoh: B1234XYZ';
                    this.parentNode.appendChild(feedback);
                }
            } else {
                this.classList.remove('is-invalid');
                const feedback = this.parentNode.querySelector('.invalid-feedback');
                if (feedback) feedback.remove();
            }
        });
    </script>
</body>
</html>