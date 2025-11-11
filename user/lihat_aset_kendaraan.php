<?php
require_once '../config/auth.php';
require_once '../config/database.php';
require_once '../config/permissions.php';

requireLogin();

// Cek permission untuk melihat aset
if (!hasUserPermission($_SESSION['user_id'], 'lihat_aset')) {
    header('Location: dashboard.php?error=access_denied');
    exit();
}

// Ambil data kendaraan
$stmt = $pdo->query("SELECT * FROM aset_kendaraan ORDER BY created_at DESC");
$kendaraan = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lihat Aset Kendaraan - Manajemen Aset Dishub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/dashboard.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include '../includes/user_navbar.php'; ?>
    
    <div class="container-fluid mt-5 pt-4">
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-car me-2"></i>
                            Daftar Aset Kendaraan
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($kendaraan)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-car fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Belum ada data kendaraan</h5>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-success">
                                        <tr>
                                            <th>No</th>
                                            <th>Kode Aset</th>
                                            <th>Jenis</th>
                                            <th>Merk</th>
                                            <th>Model</th>
                                            <th>Tahun</th>
                                            <th>Plat Nomor</th>
                                            <th>Warna</th>
                                            <th>Status</th>
                                            <th>Kondisi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($kendaraan as $index => $item): ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><span class="badge bg-primary"><?= htmlspecialchars($item['kode_aset']) ?></span></td>
                                            <td>
                                                <i class="fas fa-<?= $item['jenis'] == 'mobil' ? 'car' : 'motorcycle' ?> me-1"></i>
                                                <?= ucfirst($item['jenis']) ?>
                                            </td>
                                            <td><?= htmlspecialchars($item['merk']) ?></td>
                                            <td><?= htmlspecialchars($item['model']) ?></td>
                                            <td><?= $item['tahun'] ?></td>
                                            <td><span class="badge bg-info"><?= htmlspecialchars($item['plat_nomor']) ?></span></td>
                                            <td><?= htmlspecialchars($item['warna']) ?></td>
                                            <td>
                                                <?php
                                                $status_class = '';
                                                switch ($item['status']) {
                                                    case 'tersedia':
                                                        $status_class = 'bg-success';
                                                        break;
                                                    case 'dipinjam':
                                                        $status_class = 'bg-warning';
                                                        break;
                                                    case 'maintenance':
                                                        $status_class = 'bg-danger';
                                                        break;
                                                }
                                                ?>
                                                <span class="badge <?= $status_class ?>"><?= ucfirst($item['status']) ?></span>
                                            </td>
                                            <td><?= ucfirst($item['kondisi']) ?></td>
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