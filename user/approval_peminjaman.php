<?php
require_once '../config/auth.php';
require_once '../config/database.php';
require_once '../config/permissions.php';
require_once '../includes/approval_integration.php';

requireLogin();

// Cek permission untuk approve peminjaman
if (!hasUserPermission($_SESSION['user_id'], 'approve_peminjaman')) {
    header('Location: dashboard.php?error=access_denied');
    exit();
}

$success_message = '';
$error_message = '';

// Handle approval actions untuk sistem 3-level approval
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        $peminjaman_id = $_POST['peminjaman_id'];
        $action = $_POST['action'];
        $notes = $_POST['notes'] ?? '';
        $user_role = $_SESSION['role'] ?? '';
        
        try {
            // Determine which approval column to update based on user role
            $approval_column = '';
            switch ($user_role) {
                case 'kepala_dinas':
                    $approval_column = 'approved_kepala_dinas';
                    break;
                case 'staff_dinas':
                    $approval_column = 'approved_staff_dinas';
                    break;
                case 'pengurus_barang':
                    $approval_column = 'approved_pengurus_barang';
                    break;
                default:
                    throw new Exception("Role tidak memiliki izin approval");
            }
            
            // Check if approval columns exist
            $check_cols = $pdo->prepare("SHOW COLUMNS FROM peminjaman LIKE ?");
            $check_cols->execute([$approval_column]);
            
            if (!$check_cols->fetch()) {
                throw new Exception("Sistem approval belum dikonfigurasi. Silakan hubungi administrator.");
            }
            
            if ($action == 'approve') {
                // Approve by specific role
                $stmt = $pdo->prepare("UPDATE peminjaman SET $approval_column = 'approved' WHERE id = ?");
                $stmt->execute([$peminjaman_id]);
                
                // Check if all approvals are complete
                $check_all = $pdo->prepare("
                    SELECT approved_kepala_dinas, approved_staff_dinas, approved_pengurus_barang 
                    FROM peminjaman WHERE id = ?
                ");
                $check_all->execute([$peminjaman_id]);
                $approvals = $check_all->fetch();
                
                if ($approvals && 
                    $approvals['approved_kepala_dinas'] == 'approved' && 
                    $approvals['approved_staff_dinas'] == 'approved' && 
                    $approvals['approved_pengurus_barang'] == 'approved') {
                    
                    // All approved - update status and create notification
                    $pdo->prepare("UPDATE peminjaman SET status = 'dipinjam' WHERE id = ?")->execute([$peminjaman_id]);
                    $pdo->prepare("UPDATE aset_kendaraan SET status_pemakaian = 'dipinjam' WHERE id = (SELECT kendaraan_id FROM peminjaman WHERE id = ?)")->execute([$peminjaman_id]);
                    
                    // Trigger notification
                    handleApprovalComplete($pdo, $peminjaman_id);
                }
                
                $success_message = "Peminjaman berhasil disetujui oleh " . ucfirst(str_replace('_', ' ', $user_role)) . "!";
                
            } elseif ($action == 'reject') {
                // Reject by specific role
                $stmt = $pdo->prepare("UPDATE peminjaman SET $approval_column = 'rejected', status = 'ditolak' WHERE id = ?");
                $stmt->execute([$peminjaman_id]);
                
                $success_message = "Peminjaman berhasil ditolak oleh " . ucfirst(str_replace('_', ' ', $user_role)) . "!";
            }
            
        } catch (Exception $e) {
            $error_message = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}

// Get current user role for filtering
$user_role = $_SESSION['role'] ?? '';

// Ambil data peminjaman yang perlu approval berdasarkan role
$where_condition = "p.status = 'menunggu_persetujuan'";

// Add role-specific filtering
switch ($user_role) {
    case 'kepala_dinas':
        $where_condition .= " AND (p.approved_kepala_dinas IS NULL OR p.approved_kepala_dinas = 'pending')";
        break;
    case 'staff_dinas':
        $where_condition .= " AND (p.approved_staff_dinas IS NULL OR p.approved_staff_dinas = 'pending')";
        break;
    case 'pengurus_barang':
        $where_condition .= " AND (p.approved_pengurus_barang IS NULL OR p.approved_pengurus_barang = 'pending')";
        break;
}

try {
    $stmt = $pdo->query("
        SELECT p.*, 
               ak.kode_aset, ak.merk, ak.model, ak.plat_nomor,
               pg.nama as pegawai_nama, pg.nip, pg.unit_kerja,
               p.approved_kepala_dinas, p.approved_staff_dinas, p.approved_pengurus_barang
        FROM peminjaman p 
        LEFT JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id 
        LEFT JOIN pegawai pg ON p.pegawai_id = pg.id
        WHERE $where_condition
        ORDER BY p.created_at DESC
    ");
    $pending_peminjaman = $stmt->fetchAll();
} catch (Exception $e) {
    // Fallback jika kolom approval belum ada
    $stmt = $pdo->query("
        SELECT p.*, 
               ak.kode_aset, ak.merk, ak.model, ak.plat_nomor,
               pg.nama as pegawai_nama, pg.nip, pg.unit_kerja
        FROM peminjaman p 
        LEFT JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id 
        LEFT JOIN pegawai pg ON p.pegawai_id = pg.id
        WHERE p.status = 'menunggu_persetujuan'
        ORDER BY p.created_at DESC
    ");
    $pending_peminjaman = $stmt->fetchAll();
}

// Ambil riwayat approval yang sudah diproses
$stmt = $pdo->query("
    SELECT p.*, 
           ak.kode_aset, ak.merk, ak.model, ak.plat_nomor,
           pg.nama as pegawai_nama, pg.nip, pg.unit_kerja,
           approver.nama as approver_nama
    FROM peminjaman p 
    LEFT JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id 
    LEFT JOIN pegawai pg ON p.pegawai_id = pg.id
    LEFT JOIN users approver ON p.approved_by = approver.id
    WHERE p.approval_status IN ('approved', 'rejected')
    ORDER BY p.approved_at DESC
    LIMIT 10
");
$riwayat_approval = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approval Peminjaman - Manajemen Aset Dishub</title>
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
                    <i class="fas fa-check-circle me-2 text-warning"></i>
                    Approval Peminjaman Kendaraan
                </h2>
                <p class="text-muted">Setujui atau tolak peminjaman kendaraan dinas</p>
            </div>
            <div class="d-flex gap-2">
                <span class="badge bg-warning fs-6">
                    <i class="fas fa-clock me-1"></i>
                    <?= count($pending_peminjaman) ?> Pending
                </span>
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

        <!-- Peminjaman Pending Approval -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-hourglass-half me-2"></i>
                            Peminjaman Menunggu Approval
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($pending_peminjaman)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                <h5 class="text-muted">Tidak ada peminjaman yang perlu disetujui</h5>
                                <p class="text-muted">Semua peminjaman sudah diproses</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-warning">
                                        <tr>
                                            <th>Tanggal Pengajuan</th>
                                            <th>Peminjam</th>
                                            <th>Kendaraan</th>
                                            <th>Tanggal Pinjam</th>
                                            <th>Tanggal Kembali</th>
                                            <th>Keperluan</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pending_peminjaman as $item): ?>
                                        <tr>
                                            <td><?= date('d/m/Y H:i', strtotime($item['created_at'])) ?></td>
                                            <td>
                                                <strong><?= htmlspecialchars($item['peminjam_nama']) ?></strong><br>
                                                <small class="text-muted">
                                                    <?= htmlspecialchars($item['nip'] ?? '-') ?> | 
                                                    <?= htmlspecialchars($item['unit_kerja'] ?? '-') ?>
                                                </small>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($item['merk']) ?> <?= htmlspecialchars($item['model']) ?></strong><br>
                                                <span class="badge bg-info"><?= htmlspecialchars($item['plat_nomor']) ?></span>
                                            </td>
                                            <td><?= date('d/m/Y', strtotime($item['tanggal_pinjam'])) ?></td>
                                            <td><?= date('d/m/Y', strtotime($item['tanggal_kembali'])) ?></td>
                                            <td><?= htmlspecialchars($item['keperluan']) ?></td>
                                            <td>
                                                <button class="btn btn-success btn-sm me-1" data-bs-toggle="modal" data-bs-target="#approveModal<?= $item['id'] ?>">
                                                    <i class="fas fa-check"></i> Setujui
                                                </button>
                                                <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal<?= $item['id'] ?>">
                                                    <i class="fas fa-times"></i> Tolak
                                                </button>
                                            </td>
                                        </tr>

                                        <!-- Modal Approve -->
                                        <div class="modal fade" id="approveModal<?= $item['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-success text-white">
                                                        <h5 class="modal-title">Setujui Peminjaman</h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="action" value="approve">
                                                            <input type="hidden" name="peminjaman_id" value="<?= $item['id'] ?>">
                                                            
                                                            <div class="alert alert-info">
                                                                <strong>Peminjam:</strong> <?= htmlspecialchars($item['peminjam_nama']) ?><br>
                                                                <strong>Kendaraan:</strong> <?= htmlspecialchars($item['merk']) ?> <?= htmlspecialchars($item['model']) ?> (<?= htmlspecialchars($item['plat_nomor']) ?>)<br>
                                                                <strong>Periode:</strong> <?= date('d/m/Y', strtotime($item['tanggal_pinjam'])) ?> - <?= date('d/m/Y', strtotime($item['tanggal_kembali'])) ?>
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Catatan Approval (Opsional)</label>
                                                                <textarea name="notes" class="form-control" rows="3" placeholder="Tambahkan catatan..."></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                            <button type="submit" class="btn btn-success">
                                                                <i class="fas fa-check"></i> Setujui Peminjaman
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Modal Reject -->
                                        <div class="modal fade" id="rejectModal<?= $item['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-danger text-white">
                                                        <h5 class="modal-title">Tolak Peminjaman</h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="action" value="reject">
                                                            <input type="hidden" name="peminjaman_id" value="<?= $item['id'] ?>">
                                                            
                                                            <div class="alert alert-warning">
                                                                <strong>Peminjam:</strong> <?= htmlspecialchars($item['peminjam_nama']) ?><br>
                                                                <strong>Kendaraan:</strong> <?= htmlspecialchars($item['merk']) ?> <?= htmlspecialchars($item['model']) ?> (<?= htmlspecialchars($item['plat_nomor']) ?>)
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Alasan Penolakan <span class="text-danger">*</span></label>
                                                                <textarea name="notes" class="form-control" rows="3" placeholder="Berikan alasan penolakan..." required></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                            <button type="submit" class="btn btn-danger">
                                                                <i class="fas fa-times"></i> Tolak Peminjaman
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
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Riwayat Approval -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-info text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-history me-2"></i>
                            Riwayat Approval (10 Terakhir)
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($riwayat_approval)): ?>
                            <div class="text-center py-3">
                                <i class="fas fa-history fa-2x text-muted mb-2"></i>
                                <p class="text-muted">Belum ada riwayat approval</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm">
                                    <thead class="table-info">
                                        <tr>
                                            <th>Tanggal Approval</th>
                                            <th>Peminjam</th>
                                            <th>Kendaraan</th>
                                            <th>Status</th>
                                            <th>Approver</th>
                                            <th>Alasan/Catatan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($riwayat_approval as $item): ?>
                                        <tr>
                                            <td><?= date('d/m/Y H:i', strtotime($item['approved_at'])) ?></td>
                                            <td><?= htmlspecialchars($item['peminjam_nama']) ?></td>
                                            <td><?= htmlspecialchars($item['merk']) ?> <?= htmlspecialchars($item['model']) ?></td>
                                            <td>
                                                <?php if ($item['approval_status'] == 'approved'): ?>
                                                    <span class="badge bg-success">Disetujui</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Ditolak</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($item['approver_nama']) ?></td>
                                            <td><?= htmlspecialchars($item['rejection_reason'] ?? '-') ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/theme.js"></script>
</body>
</html>