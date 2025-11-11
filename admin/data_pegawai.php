<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        try {
            switch ($_POST['action']) {
                case 'add':
                    // Add new pegawai
                    $stmt = $pdo->prepare("INSERT INTO pegawai (nip, nama, jabatan, unit_kerja, telepon, email) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $_POST['nip'],
                        $_POST['nama'],
                        $_POST['jabatan'],
                        $_POST['unit_kerja'],
                        $_POST['telepon'],
                        $_POST['email']
                    ]);
                    
                    $pegawai_id = $pdo->lastInsertId();
                    
                    // Create user account if requested (NIP-only system)
                    if (isset($_POST['create_account']) && $_POST['create_account'] == '1') {
                        $nip = $_POST['nip'];
                        
                        $stmt = $pdo->prepare("INSERT INTO users (nip, nama, role, pegawai_id, created_at) VALUES (?, ?, 'pegawai', ?, NOW())");
                        $stmt->execute([$nip, $_POST['nama'], $pegawai_id]);
                    }
                    
                    $success = "Pegawai berhasil ditambahkan!";
                    break;
                    
                case 'edit':
                    // Update pegawai
                    $stmt = $pdo->prepare("UPDATE pegawai SET nip=?, nama=?, jabatan=?, unit_kerja=?, telepon=?, email=? WHERE id=?");
                    $stmt->execute([
                        $_POST['nip'],
                        $_POST['nama'],
                        $_POST['jabatan'],
                        $_POST['unit_kerja'],
                        $_POST['telepon'],
                        $_POST['email'],
                        $_POST['id']
                    ]);
                    
                    // Update user account if exists
                    $stmt = $pdo->prepare("SELECT * FROM users WHERE pegawai_id = ?");
                    $stmt->execute([$_POST['id']]);
                    $user = $stmt->fetch();
                    
                    if ($user) {
                        $stmt = $pdo->prepare("UPDATE users SET nip=?, nama=?, updated_at=NOW() WHERE pegawai_id=?");
                        $stmt->execute([
                            $_POST['nip'],
                            $_POST['nama'],
                            $_POST['id']
                        ]);
                    }
                    
                    $success = "Data pegawai berhasil diperbarui!";
                    break;
                    
                case 'create_account':
                    // Create account for existing pegawai (NIP-only system)
                    $nip = $_POST['nip'];
                    
                    $stmt = $pdo->prepare("INSERT INTO users (nip, nama, role, pegawai_id, created_at) VALUES (?, ?, 'pegawai', ?, NOW())");
                    $stmt->execute([$nip, $_POST['nama'], $_POST['pegawai_id']]);
                    
                    $success = "Akun login berhasil dibuat!";
                    break;
                    
                case 'delete_account':
                    // Delete user account
                    $stmt = $pdo->prepare("DELETE FROM users WHERE pegawai_id = ?");
                    $stmt->execute([$_POST['pegawai_id']]);
                    
                    $success = "Akun login berhasil dihapus!";
                    break;
                    
                // Note: Password reset removed - NIP-only system tidak memerlukan password
            }
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    try {
        // Delete user account first
        $stmt = $pdo->prepare("DELETE FROM users WHERE pegawai_id = ?");
        $stmt->execute([$_GET['delete']]);
        
        // Delete pegawai
        $stmt = $pdo->prepare("DELETE FROM pegawai WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        
        $success = "Pegawai dan akun berhasil dihapus!";
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Get data with user account info
$query = "
    SELECT p.*, 
           u.id as user_id,
           u.nip as user_nip,
           u.created_at as account_created
    FROM pegawai p
    LEFT JOIN users u ON p.id = u.pegawai_id
    ORDER BY p.nama ASC
";
$stmt = $pdo->query($query);
$pegawai = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pegawai - Manajemen Aset Dishub</title>
        <link rel="stylesheet" href="../assets/css/data_pegawai.css">
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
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
                <a href="data_pegawai.php" class="active">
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
                    <span class="h5 mb-0 d-none d-sm-inline">Data Pegawai & Akun</span>
                    <span class="h6 mb-0 d-sm-none">Data Pegawai</span>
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

            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4 page-header">
                <div>
                    <h2 class="mb-1">
                        <span class="d-none d-sm-inline">Data Pegawai & Manajemen Akun</span>
                        <span class="d-sm-none">Data Pegawai</span>
                    </h2>
                    <p class="text-muted mb-0">
                        <span class="d-none d-sm-inline">Kelola data pegawai dan akun login mereka</span>
                        <span class="d-sm-none">Kelola pegawai & akun</span>
                    </p>
                </div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Tambah Pegawai</span>
                    <span class="d-sm-none">Tambah</span>
                </button>
            </div>

            <!-- Statistics -->
            <div class="row mb-4">
                <div class="col-6 col-md-3">
                    <div class="card stats-card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">
                                        <span class="d-none d-sm-inline">Total Pegawai</span>
                                        <span class="d-sm-none">Pegawai</span>
                                    </h6>
                                    <h3 class="mb-0"><?= count($pegawai) ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-users fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card stats-card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">
                                        <span class="d-none d-sm-inline">Punya Akun</span>
                                        <span class="d-sm-none">Ada Akun</span>
                                    </h6>
                                    <h3 class="mb-0"><?= count(array_filter($pegawai, function($p) { return $p['user_id']; })) ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-user-check fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card stats-card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">
                                        <span class="d-none d-sm-inline">Belum Akun</span>
                                        <span class="d-sm-none">Belum</span>
                                    </h6>
                                    <h3 class="mb-0"><?= count(array_filter($pegawai, function($p) { return !$p['user_id']; })) ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-user-times fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card stats-card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">
                                        <span class="d-none d-sm-inline">Akun Aktif</span>
                                        <span class="d-sm-none">Aktif</span>
                                    </h6>
                                    <h3 class="mb-0"><?= count(array_filter($pegawai, function($p) { return $p['user_id']; })) ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-user-cog fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Data Table -->
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="table-responsive table-responsive-mobile">
                        <table id="pegawaiTable" class="table table-striped">
                            <thead>
                                <tr>
                                    <th class="d-none d-md-table-cell">No</th>
                                    <th>NIP</th>
                                    <th>Nama</th>
                                    <th class="d-none d-lg-table-cell">Jabatan</th>
                                    <th class="d-none d-xl-table-cell">Kontak</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; foreach ($pegawai as $row): ?>
                                <tr>
                                    <td class="d-none d-md-table-cell"><?= $no++ ?></td>
                                    <td>
                                        <strong class="text-primary"><?= htmlspecialchars($row['nip']) ?></strong>
                                        <!-- Show unit kerja on mobile under NIP -->
                                        <div class="d-lg-none">
                                            <small class="text-muted"><?= htmlspecialchars($row['unit_kerja']) ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?= htmlspecialchars($row['nama']) ?></strong>
                                            <!-- Show jabatan on mobile under nama -->
                                            <div class="d-lg-none">
                                                <small class="text-secondary"><?= htmlspecialchars($row['jabatan']) ?></small>
                                            </div>
                                            <!-- Show contact on mobile -->
                                            <div class="d-xl-none contact-info">
                                                <?php if ($row['telepon']): ?>
                                                    <small class="text-muted">
                                                        <i class="fas fa-phone"></i> <?= htmlspecialchars($row['telepon']) ?>
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="d-none d-lg-table-cell"><?= htmlspecialchars($row['jabatan']) ?></td>
                                    <td class="d-none d-xl-table-cell contact-info">
                                        <?php if ($row['telepon']): ?>
                                            <div><i class="fas fa-phone text-primary"></i> <?= htmlspecialchars($row['telepon']) ?></div>
                                        <?php endif; ?>
                                        <?php if ($row['email']): ?>
                                            <div><i class="fas fa-envelope text-info"></i> <?= htmlspecialchars($row['email']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($row['user_id']): ?>
                                            <div class="account-status">
                                                <span class="badge bg-success">
                                                    <i class="fas fa-check-circle"></i> 
                                                    <span class="d-none d-sm-inline">Ada Akun</span>
                                                    <span class="d-sm-none">✓</span>
                                                </span>
                                            </div>
                                            <small class="text-muted d-block d-sm-none">
                                                <?= htmlspecialchars($row['user_nip']) ?>
                                            </small>
                                            <small class="text-muted d-none d-sm-block">
                                                NIP: <strong><?= htmlspecialchars($row['user_nip']) ?></strong>
                                            </small>
                                        <?php else: ?>
                                            <span class="badge bg-warning">
                                                <i class="fas fa-times-circle"></i> 
                                                <span class="d-none d-sm-inline">Belum Ada</span>
                                                <span class="d-sm-none">✗</span>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="account-actions">
                                            <!-- Edit Pegawai -->
                                            <button class="btn btn-sm btn-primary" 
                                                    onclick="editPegawai(<?= htmlspecialchars(json_encode($row)) ?>)"
                                                    title="Edit Pegawai">
                                                <i class="fas fa-edit"></i>
                                                <span class="d-none d-lg-inline ms-1">Edit</span>
                                            </button>
                                            
                                            <?php if ($row['user_id']): ?>
                                                <!-- Delete Account -->
                                                <button class="btn btn-sm btn-danger" 
                                                        onclick="deleteAccount(<?= $row['id'] ?>, '<?= htmlspecialchars($row['nama']) ?>')"
                                                        title="Hapus Akun">
                                                    <i class="fas fa-user-times"></i>
                                                </button>
                                            <?php else: ?>
                                                <!-- Create Account -->
                                                <button class="btn btn-sm btn-success" 
                                                        onclick="createAccount(<?= htmlspecialchars(json_encode($row)) ?>)"
                                                        title="Buat Akun">
                                                    <i class="fas fa-user-plus"></i>
                                                </button>
                                            <?php endif; ?>
                                            
                                            <!-- Delete Pegawai - Only show on larger screens or as dropdown on mobile -->
                                            <div class="d-none d-md-inline-block">
                                                <a href="?delete=<?= $row['id'] ?>" 
                                                   class="btn btn-sm btn-outline-danger"
                                                   onclick="return confirm('Yakin ingin menghapus pegawai ini? Akun login juga akan terhapus!')"
                                                   title="Hapus Pegawai">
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

    <!-- Add/Edit Pegawai Modal -->
    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Tambah Pegawai</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" id="formAction" value="add">
                        <input type="hidden" name="id" id="pegawaiId">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nip" class="form-label">NIP *</label>
                                    <input type="text" class="form-control" name="nip" id="nip" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nama" class="form-label">Nama Lengkap *</label>
                                    <input type="text" class="form-control" name="nama" id="nama" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="jabatan" class="form-label">Jabatan *</label>
                                    <input type="text" class="form-control" name="jabatan" id="jabatan" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="unit_kerja" class="form-label">Unit Kerja *</label>
                                    <select class="form-control" name="unit_kerja" id="unit_kerja" required>
                                        <option value="">Pilih Unit Kerja</option>
                                        <option value="Sekretariat">Sekretariat</option>
                                        <option value="Bidang Lalu Lintas">Bidang Lalu Lintas</option>
                                        <option value="Bidang Angkutan">Bidang Angkutan</option>
                                        <option value="Bidang LLAJ">Bidang LLAJ</option>
                                        <option value="Bidang Sarana Prasarana">Bidang Sarana Prasarana</option>
                                        <option value="UPT Terminal">UPT Terminal</option>
                                        <option value="UPT Pengujian">UPT Pengujian</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="telepon" class="form-label">No. Telepon</label>
                                    <input type="tel" class="form-control" name="telepon" id="telepon" placeholder="08xxxxxxxxxx">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" name="email" id="email" placeholder="nama@dishub.go.id">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Create Account Option (Only for Add) -->
                        <div id="createAccountCheck">
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="create_account" value="1" id="createAccount">
                                <label class="form-check-label" for="createAccount">
                                    <strong>Buat akun login untuk pegawai ini</strong>
                                </label>
                            </div>
                        </div>
                        
                        <!-- Account Fields -->
                        <div id="accountFields" style="display: none;">
                            <hr>
                            <h6 class="text-primary mb-3">
                                <i class="fas fa-user-plus me-2"></i>Informasi Akun Login
                            </h6>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="username" class="form-label">Username</label>
                                        <input type="text" class="form-control" name="username" id="username" placeholder="Akan diisi NIP jika kosong">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="password" class="form-label">Password</label>
                                        <input type="password" class="form-control" name="password" id="password" placeholder="Kosongkan untuk password default (123456)">
                                        <small class="form-text text-muted">Biarkan kosong untuk menggunakan password default: 123456</small>
                                    </div>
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

    <!-- Create Account Modal -->
    <div class="modal fade" id="createAccountModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-user-plus me-2"></i>Buat Akun Login
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create_account">
                        <input type="hidden" name="pegawai_id" id="createAccountPegawaiId">
                        <input type="hidden" name="nama" id="createAccountNama">
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Membuat akun login untuk: <strong id="createAccountNamaDisplay"></strong>
                        </div>
                        
                        <input type="hidden" name="nip" id="createAccountNip">
                        
                        <div class="mb-3">
                            <label class="form-label">NIP Login</label>
                            <input type="text" class="form-control" id="createAccountNipDisplay" readonly>
                            <small class="form-text text-muted">NIP akan digunakan untuk login ke sistem</small>
                        </div>
                        
                        <div class="alert alert-success">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Sistem Login NIP:</strong> Pegawai akan login hanya menggunakan NIP mereka. Tidak diperlukan password.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-user-plus me-2"></i>Buat Akun
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Reset Password Modal removed - NIP-only system tidak memerlukan password -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        $(document).ready(function() {
            $('#pegawaiTable').DataTable({
                language: {
                    url: "//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json"
                },
                order: [[2, 'asc']], // Sort by name
                responsive: true,
                pageLength: window.innerWidth <= 768 ? 10 : 25, // Fewer items on mobile
                columnDefs: [
                    {
                        targets: [0], // No column
                        visible: window.innerWidth > 768
                    },
                    {
                        targets: [3], // Jabatan column
                        visible: window.innerWidth > 992
                    },
                    {
                        targets: [4], // Kontak column  
                        visible: window.innerWidth > 1200
                    }
                ]
            });
            
            // Toggle account fields
            $('#createAccount').change(function() {
                if (this.checked) {
                    $('#accountFields').show();
                } else {
                    $('#accountFields').hide();
                }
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
        
        function editPegawai(data) {
            document.getElementById('modalTitle').innerHTML = window.innerWidth <= 576 ? 'Edit' : 'Edit Pegawai';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('pegawaiId').value = data.id;
            document.getElementById('nip').value = data.nip;
            document.getElementById('nama').value = data.nama;
            document.getElementById('jabatan').value = data.jabatan;
            document.getElementById('unit_kerja').value = data.unit_kerja;
            document.getElementById('telepon').value = data.telepon || '';
            document.getElementById('email').value = data.email || '';
            document.getElementById('username').value = data.username || '';
            
            // Hide create account option for edit
            document.getElementById('createAccountCheck').style.display = 'none';
            
            if (data.user_id) {
                document.getElementById('accountFields').style.display = 'block';
                document.querySelector('label[for="password"]').textContent = 'Password Baru (kosongkan jika tidak diubah)';
                document.getElementById('password').placeholder = 'Kosongkan jika tidak ingin mengubah password';
            } else {
                document.getElementById('accountFields').style.display = 'none';
            }
            
            var modal = new bootstrap.Modal(document.getElementById('addModal'));
            modal.show();
        }
        
        function createAccount(data) {
            document.getElementById('createAccountPegawaiId').value = data.id;
            document.getElementById('createAccountNama').value = data.nama;
            document.getElementById('createAccountNamaDisplay').textContent = data.nama;
            document.getElementById('createAccountNip').value = data.nip;
            document.getElementById('createAccountNipDisplay').value = data.nip;
            
            var modal = new bootstrap.Modal(document.getElementById('createAccountModal'));
            modal.show();
        }
        
        // resetPassword function removed - NIP-only system
        
        function deleteAccount(pegawaiId, nama) {
            if (confirm(`Yakin ingin menghapus akun login untuk ${nama}?\n\nPegawai akan tetap ada tapi tidak bisa login lagi.`)) {
                var form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_account">
                    <input type="hidden" name="pegawai_id" value="${pegawaiId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Reset form when modal is hidden
        document.getElementById('addModal').addEventListener('hidden.bs.modal', function() {
            document.getElementById('modalTitle').innerHTML = window.innerWidth <= 576 ? 'Tambah' : 'Tambah Pegawai';
            document.getElementById('formAction').value = 'add';
            document.getElementById('createAccountCheck').style.display = 'block';
            document.getElementById('accountFields').style.display = 'none';
            document.getElementById('createAccount').checked = false;
            document.querySelector('label[for="password"]').textContent = 'Password';
            document.getElementById('password').placeholder = 'Kosongkan untuk password default (123456)';
            this.querySelector('form').reset();
        });

        // Phone number formatting
        document.getElementById('telepon').addEventListener('input', function() {
            let value = this.value.replace(/\D/g, ''); // Remove non-digits
            if (value.length > 0 && !value.startsWith('08') && !value.startsWith('62')) {
                if (value.startsWith('8')) {
                    value = '0' + value;
                }
            }
            this.value = value;
        });

        // Email validation
        document.getElementById('email').addEventListener('blur', function() {
            if (this.value && !this.value.includes('@')) {
                this.classList.add('is-invalid');
                if (!this.nextElementSibling || !this.nextElementSibling.classList.contains('invalid-feedback')) {
                    const feedback = document.createElement('div');
                    feedback.className = 'invalid-feedback';
                    feedback.textContent = 'Format email tidak valid';
                    this.parentNode.appendChild(feedback);
                }
            } else {
                this.classList.remove('is-invalid');
                const feedback = this.parentNode.querySelector('.invalid-feedback');
                if (feedback) feedback.remove();
            }
        });

        // Username validation
        document.getElementById('username').addEventListener('input', function() {
            this.value = this.value.toLowerCase().replace(/[^a-z0-9]/g, '');
        });

        document.getElementById('createAccountUsername').addEventListener('input', function() {
            this.value = this.value.toLowerCase().replace(/[^a-z0-9]/g, '');
        });
    </script>
</body>
</html>