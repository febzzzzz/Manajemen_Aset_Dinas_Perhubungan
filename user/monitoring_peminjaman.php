<?php
require_once '../config/auth.php';
require_once '../config/database.php';
require_once '../config/permissions.php';

requireLogin();

// Cek permission untuk monitoring
if (!hasUserPermission($_SESSION['user_id'], 'monitoring_aktivitas')) {
    header('Location: dashboard.php?error=access_denied');
    exit();
}

// Filter parameters
$status_filter = $_GET['status'] ?? 'all';
$month_filter = $_GET['month'] ?? date('Y-m');

// Base query untuk statistik
$stats_query = "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN approval_status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN approval_status = 'approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN approval_status = 'rejected' THEN 1 ELSE 0 END) as rejected,
        SUM(CASE WHEN status = 'dikembalikan' THEN 1 ELSE 0 END) as returned
    FROM peminjaman 
    WHERE DATE_FORMAT(created_at, '%Y-%m') = ?
";

$stmt = $pdo->prepare($stats_query);
$stmt->execute([$month_filter]);
$stats = $stmt->fetch();

// Query untuk data peminjaman dengan filter
$where_conditions = ["DATE_FORMAT(p.created_at, '%Y-%m') = ?"];
$params = [$month_filter];

if ($status_filter !== 'all') {
    if ($status_filter === 'active') {
        $where_conditions[] = "p.approval_status = 'approved' AND p.status != 'dikembalikan'";
    } else {
        $where_conditions[] = "p.approval_status = ?";
        $params[] = $status_filter;
    }
}

$data_query = "
    SELECT p.*, 
           ak.kode_aset, ak.merk, ak.model, ak.plat_nomor,
           u.nama as peminjam_nama,
           pg.nama as pegawai_nama, pg.nip, pg.unit_kerja,
           approver.nama as approver_nama
    FROM peminjaman p 
    LEFT JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id 
    LEFT JOIN users u ON p.user_id = u.id
    LEFT JOIN pegawai pg ON u.pegawai_id = pg.id
    LEFT JOIN users approver ON p.approved_by = approver.id
    WHERE " . implode(' AND ', $where_conditions) . "
    ORDER BY p.created_at DESC
";

$stmt = $pdo->prepare($data_query);
$stmt->execute($params);
$peminjaman_data = $stmt->fetchAll();

// Data untuk chart (6 bulan terakhir)
$chart_data = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $month_name = date('M Y', strtotime("-$i months"));
    
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN approval_status = 'approved' THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN approval_status = 'rejected' THEN 1 ELSE 0 END) as rejected
        FROM peminjaman 
        WHERE DATE_FORMAT(created_at, '%Y-%m') = ?
    ");
    $stmt->execute([$month]);
    $month_stats = $stmt->fetch();
    
    $chart_data[] = [
        'month' => $month_name,
        'total' => $month_stats['total'],
        'approved' => $month_stats['approved'],
        'rejected' => $month_stats['rejected']
    ];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Peminjaman - Manajemen Aset Dishub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/dashboard.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-light">
    <?php include '../includes/user_navbar.php'; ?>
    
    <div class="container-fluid mt-5 pt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="text-dark mb-1">
                    <i class="fas fa-chart-line me-2 text-primary"></i>
                    Monitoring Peminjaman Kendaraan
                </h2>
                <p class="text-muted">Dashboard monitoring dan analisis peminjaman kendaraan dinas</p>
            </div>
            <div>
                <button class="btn btn-success" onclick="exportData()">
                    <i class="fas fa-download me-2"></i>
                    Export Excel
                </button>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Bulan</label>
                                <input type="month" class="form-control" name="month" value="<?= $month_filter ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status">
                                    <option value="all" <?= $status_filter == 'all' ? 'selected' : '' ?>>Semua Status</option>
                                    <option value="pending" <?= $status_filter == 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="approved" <?= $status_filter == 'approved' ? 'selected' : '' ?>>Disetujui</option>
                                    <option value="rejected" <?= $status_filter == 'rejected' ? 'selected' : '' ?>>Ditolak</option>
                                    <option value="active" <?= $status_filter == 'active' ? 'selected' : '' ?>>Sedang Dipinjam</option>
                                </select>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-filter me-1"></i> Filter
                                </button>
                                <a href="monitoring_peminjaman.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-refresh me-1"></i> Reset
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center">
                        <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="fas fa-clipboard-list fa-2x text-primary"></i>
                        </div>
                        <h3 class="fw-bold text-primary"><?= $stats['total'] ?></h3>
                        <p class="text-muted mb-0">Total Peminjaman</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center">
                        <div class="rounded-circle bg-warning bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="fas fa-clock fa-2x text-warning"></i>
                        </div>
                        <h3 class="fw-bold text-warning"><?= $stats['pending'] ?></h3>
                        <p class="text-muted mb-0">Menunggu Approval</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center">
                        <div class="rounded-circle bg-success bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="fas fa-check-circle fa-2x text-success"></i>
                        </div>
                        <h3 class="fw-bold text-success"><?= $stats['approved'] ?></h3>
                        <p class="text-muted mb-0">Disetujui</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center">
                        <div class="rounded-circle bg-info bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="fas fa-undo fa-2x text-info"></i>
                        </div>
                        <h3 class="fw-bold text-info"><?= $stats['returned'] ?></h3>
                        <p class="text-muted mb-0">Dikembalikan</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chart Section -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-chart-bar me-2"></i>
                            Tren Peminjaman 6 Bulan Terakhir
                        </h5>
                    </div>
                    <div class="card-body">
                        <canvas id="chartPeminjaman" height="100"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Data Table -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-table me-2"></i>
                            Data Peminjaman - <?= date('F Y', strtotime($month_filter)) ?>
                        </h5>
                        <span class="badge bg-primary"><?= count($peminjaman_data) ?> Data</span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($peminjaman_data)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Tidak ada data peminjaman</h5>
                                <p class="text-muted">Tidak ada data peminjaman untuk filter yang dipilih</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Peminjam</th>
                                            <th>Kendaraan</th>
                                            <th>Periode Pinjam</th>
                                            <th>Status Approval</th>
                                            <th>Status Kembali</th>
                                            <th>Approver</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($peminjaman_data as $item): ?>
                                        <tr>
                                            <td><?= date('d/m/Y', strtotime($item['created_at'])) ?></td>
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
                                            <td>
                                                <?= date('d/m/Y', strtotime($item['tanggal_pinjam'])) ?><br>
                                                <small class="text-muted">s/d <?= date('d/m/Y', strtotime($item['tanggal_kembali'])) ?></small>
                                            </td>
                                            <td>
                                                <?php if ($item['approval_status'] == 'pending'): ?>
                                                    <span class="badge bg-warning">Pending</span>
                                                <?php elseif ($item['approval_status'] == 'approved'): ?>
                                                    <span class="badge bg-success">Disetujui</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Ditolak</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($item['status'] == 'dikembalikan'): ?>
                                                    <span class="badge bg-info">Dikembalikan</span>
                                                    <?php if ($item['tanggal_kembali_aktual']): ?>
                                                        <br><small class="text-muted"><?= date('d/m/Y', strtotime($item['tanggal_kembali_aktual'])) ?></small>
                                                    <?php endif; ?>
                                                <?php elseif ($item['approval_status'] == 'approved'): ?>
                                                    <span class="badge bg-primary">Dipinjam</span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($item['approver_nama'] ?? '-') ?></td>
                                            <td>
                                                <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#detailModal<?= $item['id'] ?>">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </td>
                                        </tr>

                                        <!-- Modal Detail -->
                                        <div class="modal fade" id="detailModal<?= $item['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog modal-lg">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-primary text-white">
                                                        <h5 class="modal-title">Detail Peminjaman</h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="row">
                                                            <div class="col-md-6">
                                                                <h6 class="fw-bold">Informasi Peminjam</h6>
                                                                <table class="table table-borderless table-sm">
                                                                    <tr><td><strong>Nama:</strong></td><td><?= htmlspecialchars($item['peminjam_nama']) ?></td></tr>
                                                                    <tr><td><strong>NIP:</strong></td><td><?= htmlspecialchars($item['nip'] ?? '-') ?></td></tr>
                                                                    <tr><td><strong>Unit Kerja:</strong></td><td><?= htmlspecialchars($item['unit_kerja'] ?? '-') ?></td></tr>
                                                                </table>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <h6 class="fw-bold">Informasi Kendaraan</h6>
                                                                <table class="table table-borderless table-sm">
                                                                    <tr><td><strong>Kode Aset:</strong></td><td><?= htmlspecialchars($item['kode_aset']) ?></td></tr>
                                                                    <tr><td><strong>Merk/Model:</strong></td><td><?= htmlspecialchars($item['merk']) ?> <?= htmlspecialchars($item['model']) ?></td></tr>
                                                                    <tr><td><strong>Plat Nomor:</strong></td><td><?= htmlspecialchars($item['plat_nomor']) ?></td></tr>
                                                                </table>
                                                            </div>
                                                        </div>
                                                        <hr>
                                                        <div class="row">
                                                            <div class="col-12">
                                                                <h6 class="fw-bold">Detail Peminjaman</h6>
                                                                <table class="table table-borderless table-sm">
                                                                    <tr><td><strong>Tanggal Pengajuan:</strong></td><td><?= date('d/m/Y H:i', strtotime($item['created_at'])) ?></td></tr>
                                                                    <tr><td><strong>Tanggal Pinjam:</strong></td><td><?= date('d/m/Y', strtotime($item['tanggal_pinjam'])) ?></td></tr>
                                                                    <tr><td><strong>Tanggal Kembali:</strong></td><td><?= date('d/m/Y', strtotime($item['tanggal_kembali'])) ?></td></tr>
                                                                    <tr><td><strong>Keperluan:</strong></td><td><?= htmlspecialchars($item['keperluan']) ?></td></tr>
                                                                    <tr><td><strong>Status Approval:</strong></td><td>
                                                                        <?php if ($item['approval_status'] == 'pending'): ?>
                                                                            <span class="badge bg-warning">Pending</span>
                                                                        <?php elseif ($item['approval_status'] == 'approved'): ?>
                                                                            <span class="badge bg-success">Disetujui</span>
                                                                        <?php else: ?>
                                                                            <span class="badge bg-danger">Ditolak</span>
                                                                        <?php endif; ?>
                                                                    </td></tr>
                                                                    <?php if ($item['approver_nama']): ?>
                                                                        <tr><td><strong>Disetujui/Ditolak oleh:</strong></td><td><?= htmlspecialchars($item['approver_nama']) ?></td></tr>
                                                                        <tr><td><strong>Tanggal Approval:</strong></td><td><?= date('d/m/Y H:i', strtotime($item['approved_at'])) ?></td></tr>
                                                                    <?php endif; ?>
                                                                    <?php if ($item['rejection_reason']): ?>
                                                                        <tr><td><strong>Alasan Penolakan:</strong></td><td><?= htmlspecialchars($item['rejection_reason']) ?></td></tr>
                                                                    <?php endif; ?>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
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
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/theme.js"></script>
    
    <script>
        // Chart configuration
        const chartData = <?= json_encode($chart_data) ?>;
        
        const ctx = document.getElementById('chartPeminjaman').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartData.map(item => item.month),
                datasets: [
                    {
                        label: 'Total Peminjaman',
                        data: chartData.map(item => item.total),
                        borderColor: 'rgb(54, 162, 235)',
                        backgroundColor: 'rgba(54, 162, 235, 0.1)',
                        tension: 0.4
                    },
                    {
                        label: 'Disetujui',
                        data: chartData.map(item => item.approved),
                        borderColor: 'rgb(75, 192, 192)',
                        backgroundColor: 'rgba(75, 192, 192, 0.1)',
                        tension: 0.4
                    },
                    {
                        label: 'Ditolak',
                        data: chartData.map(item => item.rejected),
                        borderColor: 'rgb(255, 99, 132)',
                        backgroundColor: 'rgba(255, 99, 132, 0.1)',
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });

        function exportData() {
            const month = '<?= $month_filter ?>';
            const status = '<?= $status_filter ?>';
            window.location.href = `export_monitoring.php?month=${month}&status=${status}`;
        }
    </script>
</body>
</html>