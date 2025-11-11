<?php
require_once '../config/auth.php';
require_once '../config/database.php';
require_once '../config/permissions.php';

requireLogin();

// Cek permission untuk kelola aset
if (!hasUserPermission($_SESSION['user_id'], 'kelola_aset')) {
    header('Location: dashboard.php?error=access_denied');
    exit();
}

$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        try {
            if ($_POST['action'] == 'add') {
                $stmt = $pdo->prepare("INSERT INTO aset_kendaraan (kode_aset, merk, model, tahun_pembuatan, plat_nomor, warna, kondisi, status, tanggal_pembelian, harga_pembelian, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_POST['kode_aset'],
                    $_POST['merk'],
                    $_POST['model'],
                    $_POST['tahun_pembuatan'],
                    $_POST['plat_nomor'],
                    $_POST['warna'],
                    $_POST['kondisi'],
                    'tersedia',
                    $_POST['tanggal_pembelian'],
                    $_POST['harga_pembelian'],
                    $_POST['keterangan']
                ]);
                $success_message = "Aset kendaraan berhasil ditambahkan!";
                
            } elseif ($_POST['action'] == 'edit') {
                $stmt = $pdo->prepare("UPDATE aset_kendaraan SET merk=?, model=?, tahun_pembuatan=?, plat_nomor=?, warna=?, kondisi=?, tanggal_pembelian=?, harga_pembelian=?, keterangan=? WHERE id=?");
                $stmt->execute([
                    $_POST['merk'],
                    $_POST['model'],
                    $_POST['tahun_pembuatan'],
                    $_POST['plat_nomor'],
                    $_POST['warna'],
                    $_POST['kondisi'],
                    $_POST['tanggal_pembelian'],
                    $_POST['harga_pembelian'],
                    $_POST['keterangan'],
                    $_POST['id']
                ]);
                $success_message = "Aset kendaraan berhasil diperbarui!";
                
            } elseif ($_POST['action'] == 'delete') {
                // Cek apakah kendaraan sedang dipinjam
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE kendaraan_id = ? AND status != 'dikembalikan' AND approval_status = 'approved'");
                $stmt->execute([$_POST['id']]);
                $count = $stmt->fetchColumn();
                
                if ($count > 0) {
                    $error_message = "Tidak dapat menghapus kendaraan yang sedang dipinjam!";
                } else {
                    $stmt = $pdo->prepare("DELETE FROM aset_kendaraan WHERE id = ?");
                    $stmt->execute([$_POST['id']]);
                    $success_message = "Aset kendaraan berhasil dihapus!";
                }
            }
        } catch (Exception $e) {
            $error_message = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}

// Get all vehicles
$stmt = $pdo->query("SELECT * FROM aset_kendaraan ORDER BY kode_aset");
$vehicles = $stmt->fetchAll();

// Get statistics
$stmt = $pdo->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'tersedia' THEN 1 ELSE 0 END) as tersedia,
    SUM(CASE WHEN status = 'dipinjam' THEN 1 ELSE 0 END) as dipinjam,
    SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as maintenance,
    SUM(CASE WHEN kondisi = 'baik' THEN 1 ELSE 0 END) as baik,
    SUM(CASE WHEN kondisi = 'rusak ringan' THEN 1 ELSE 0 END) as rusak_ringan,
    SUM(CASE WHEN kondisi = 'rusak berat' THEN 1 ELSE 0 END) as rusak_berat
    FROM aset_kendaraan");
$stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Aset Kendaraan - Manajemen Aset Dishub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/dashboard.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include '../includes/user_navbar.php'; ?>
    
    <div class="container-fluid mt-5 pt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="text-dark mb-1">
                    <i class="fas fa-car me-2 text-primary"></i>
                    Kelola Aset Kendaraan
                </h2>
                <p class="text-muted">Manajemen data kendaraan dinas</p>
            </div>
            <div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                    <i class="fas fa-plus me-2"></i>
                    Tambah Kendaraan
                </button>
            </div>
        </div>

        <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?= $success_message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?= $error_message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center">
                        <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="fas fa-car fa-2x text-primary"></i>
                        </div>
                        <h3 class="fw-bold text-primary"><?= $stats['total'] ?></h3>
                        <p class="text-muted mb-0">Total Kendaraan</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center">
                        <div class="rounded-circle bg-success bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="fas fa-check-circle fa-2x text-success"></i>
                        </div>
                        <h3 class="fw-bold text-success"><?= $stats['tersedia'] ?></h3>
                        <p class="text-muted mb-0">Tersedia</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center">
                        <div class="rounded-circle bg-warning bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="fas fa-key fa-2x text-warning"></i>
                        </div>
                        <h3 class="fw-bold text-warning"><?= $stats['dipinjam'] ?></h3>
                        <p class="text-muted mb-0">Dipinjam</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center">
                        <div class="rounded-circle bg-danger bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="fas fa-tools fa-2x text-danger"></i>
                        </div>
                        <h3 class="fw-bold text-danger"><?= $stats['maintenance'] ?></h3>
                        <p class="text-muted mb-0">Maintenance</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Vehicles Table -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-list me-2"></i>
                            Daftar Kendaraan
                        </h5>
                        <span class="badge bg-primary"><?= count($vehicles) ?> Kendaraan</span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Kode Aset</th>
                                        <th>Kendaraan</th>
                                        <th>Plat Nomor</th>
                                        <th>Tahun</th>
                                        <th>Kondisi</th>
                                        <th>Status</th>
                                        <th>Harga</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($vehicles as $vehicle): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($vehicle['kode_aset']) ?></strong></td>
                                        <td>
                                            <strong><?= htmlspecialchars($vehicle['merk']) ?> <?= htmlspecialchars($vehicle['model']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($vehicle['warna']) ?></small>
                                        </td>
                                        <td><span class="badge bg-info"><?= htmlspecialchars($vehicle['plat_nomor']) ?></span></td>
                                        <td><?= htmlspecialchars($vehicle['tahun_pembuatan']) ?></td>
                                        <td>
                                            <?php if ($vehicle['kondisi'] == 'baik'): ?>
                                                <span class="badge bg-success">Baik</span>
                                            <?php elseif ($vehicle['kondisi'] == 'rusak ringan'): ?>
                                                <span class="badge bg-warning">Rusak Ringan</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Rusak Berat</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($vehicle['status'] == 'tersedia'): ?>
                                                <span class="badge bg-success">Tersedia</span>
                                            <?php elseif ($vehicle['status'] == 'dipinjam'): ?>
                                                <span class="badge bg-warning">Dipinjam</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Maintenance</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>Rp <?= number_format($vehicle['harga_pembelian'], 0, ',', '.') ?></td>
                                        <td>
                                            <button class="btn btn-outline-primary btn-sm me-1" data-bs-toggle="modal" data-bs-target="#editModal<?= $vehicle['id'] ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-outline-danger btn-sm" onclick="confirmDelete(<?= $vehicle['id'] ?>, '<?= htmlspecialchars($vehicle['merk']) ?> <?= htmlspecialchars($vehicle['model']) ?>')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>

                                    <!-- Modal Edit -->
                                    <div class="modal fade" id="editModal<?= $vehicle['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header bg-warning text-dark">
                                                    <h5 class="modal-title">Edit Kendaraan</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="action" value="edit">
                                                        <input type="hidden" name="id" value="<?= $vehicle['id'] ?>">
                                                        
                                                        <div class="row">
                                                            <div class="col-md-6">
                                                                <div class="mb-3">
                                                                    <label class="form-label">Kode Aset</label>
                                                                    <input type="text" class="form-control" value="<?= htmlspecialchars($vehicle['kode_aset']) ?>" readonly>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <div class="mb-3">
                                                                    <label class="form-label">Merk <span class="text-danger">*</span></label>
                                                                    <input type="text" class="form-control" name="merk" value="<?= htmlspecialchars($vehicle['merk']) ?>" required>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        
                                                        <div class="row">
                                                            <div class="col-md-6">
                                                                <div class="mb-3">
                                                                    <label class="form-label">Model <span class="text-danger">*</span></label>
                                                                    <input type="text" class="form-control" name="model" value="<?= htmlspecialchars($vehicle['model']) ?>" required>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <div class="mb-3">
                                                                    <label class="form-label">Tahun Pembuatan <span class="text-danger">*</span></label>
                                                                    <input type="number" class="form-control" name="tahun_pembuatan" value="<?= htmlspecialchars($vehicle['tahun_pembuatan']) ?>" min="1990" max="<?= date('Y') ?>" required>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        
                                                        <div class="row">
                                                            <div class="col-md-6">
                                                                <div class="mb-3">
                                                                    <label class="form-label">Plat Nomor <span class="text-danger">*</span></label>
                                                                    <input type="text" class="form-control" name="plat_nomor" value="<?= htmlspecialchars($vehicle['plat_nomor']) ?>" required>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <div class="mb-3">
                                                                    <label class="form-label">Warna</label>
                                                                    <input type="text" class="form-control" name="warna" value="<?= htmlspecialchars($vehicle['warna']) ?>">
                                                                </div>
                                                            </div>
                                                        </div>
                                                        
                                                        <div class="row">
                                                            <div class="col-md-6">
                                                                <div class="mb-3">
                                                                    <label class="form-label">Kondisi <span class="text-danger">*</span></label>
                                                                    <select class="form-select" name="kondisi" required>
                                                                        <option value="baik" <?= $vehicle['kondisi'] == 'baik' ? 'selected' : '' ?>>Baik</option>
                                                                        <option value="rusak ringan" <?= $vehicle['kondisi'] == 'rusak ringan' ? 'selected' : '' ?>>Rusak Ringan</option>
                                                                        <option value="rusak berat" <?= $vehicle['kondisi'] == 'rusak berat' ? 'selected' : '' ?>>Rusak Berat</option>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <div class="mb-3">
                                                                    <label class="form-label">Tanggal Pembelian</label>
                                                                    <input type="date" class="form-control" name="tanggal_pembelian" value="<?= htmlspecialchars($vehicle['tanggal_pembelian']) ?>">
                                                                </div>
                                                            </div>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label class="form-label">Harga Pembelian</label>
                                                            <input type="number" class="form-control" name="harga_pembelian" value="<?= htmlspecialchars($vehicle['harga_pembelian']) ?>" min="0">
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label class="form-label">Keterangan</label>
                                                            <textarea class="form-control" name="keterangan" rows="3"><?= htmlspecialchars($vehicle['keterangan']) ?></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                        <button type="submit" class="btn btn-warning">
                                                            <i class="fas fa-save"></i> Update Kendaraan
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Add -->
    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Tambah Kendaraan Baru</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Kode Aset <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="kode_aset" placeholder="Contoh: KD001" required>
                                    <div class="form-text">Kode unik untuk identifikasi aset</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Merk <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="merk" placeholder="Contoh: Toyota" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Model <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="model" placeholder="Contoh: Avanza" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Tahun Pembuatan <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" name="tahun_pembuatan" min="1990" max="<?= date('Y') ?>" value="<?= date('Y') ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Plat Nomor <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="plat_nomor" placeholder="Contoh: B 1234 ABC" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Warna</label>
                                    <input type="text" class="form-control" name="warna" placeholder="Contoh: Putih">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Kondisi <span class="text-danger">*</span></label>
                                    <select class="form-select" name="kondisi" required>
                                        <option value="">Pilih Kondisi</option>
                                        <option value="baik" selected>Baik</option>
                                        <option value="rusak ringan">Rusak Ringan</option>
                                        <option value="rusak berat">Rusak Berat</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Tanggal Pembelian</label>
                                    <input type="date" class="form-control" name="tanggal_pembelian">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Harga Pembelian</label>
                            <input type="number" class="form-control" name="harga_pembelian" placeholder="0" min="0">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Keterangan</label>
                            <textarea class="form-control" name="keterangan" rows="3" placeholder="Keterangan tambahan (opsional)"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Kendaraan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Form Delete (Hidden) -->
    <form id="deleteForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="deleteId">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/theme.js"></script>
    
    <script>
        function confirmDelete(id, name) {
            if (confirm(`Yakin ingin menghapus kendaraan "${name}"?\n\nData yang sudah dihapus tidak dapat dikembalikan.`)) {
                document.getElementById('deleteId').value = id;
                document.getElementById('deleteForm').submit();
            }
        }
    </script>
</body>
</html>