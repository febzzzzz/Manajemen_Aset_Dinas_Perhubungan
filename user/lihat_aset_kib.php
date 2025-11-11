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

// Ambil data aset lainnya
$kib_a = $pdo->query("SELECT * FROM aset_kib_a ORDER BY created_at DESC")->fetchAll();
$kib_c = $pdo->query("SELECT * FROM aset_kib_c ORDER BY created_at DESC")->fetchAll();
$kib_d = $pdo->query("SELECT * FROM aset_kib_d ORDER BY created_at DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lihat Aset Lainnya - Manajemen Aset Dishub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/dashboard.css" rel="stylesheet">
    <style>
        .asset-card {
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .asset-card .table {
            font-size: 0.9rem;
        }
        .asset-card .table td, 
        .asset-card .table th {
            vertical-align: middle;
            padding: 0.75rem 0.5rem;
            white-space: normal;
            word-wrap: break-word;
        }
        .asset-card .badge {
            white-space: normal;
            word-wrap: break-word;
            display: inline-block;
        }
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            position: relative;
        }
        
        /* Scrollbar styling */
        .table-responsive::-webkit-scrollbar {
            height: 10px;
        }
        
        .table-responsive::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        .table-responsive::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 10px;
        }
        
        .table-responsive::-webkit-scrollbar-thumb:hover {
            background: #555;
        }
        
        /* Alert scroll horizontal */
        .scroll-alert {
            background: #d1ecf1;
            color: #0c5460;
            padding: 10px 15px;
            border-radius: 6px;
            margin-bottom: 15px;
            border-left: 4px solid #17a2b8;
            font-size: 0.9rem;
        }
        
        @media (max-width: 768px) {
            .asset-card .table {
                font-size: 0.8rem;
            }
            .asset-card .table td, 
            .asset-card .table th {
                padding: 0.5rem 0.25rem;
            }
        }
    </style>
</head>
<body class="bg-light">
    <?php include '../includes/user_navbar.php'; ?>
    
    <div class="container-fluid mt-5 pt-4">
        <!-- Header dengan tombol Kelola (jika punya permission) -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1">Lihat Aset Lainnya (KIB)</h2>
                <p class="text-muted mb-0">
                    <i class="fas fa-archive me-1"></i>
                    Daftar aset berdasarkan Kartu Inventaris Barang (KIB)
                </p>
            </div>
            <?php if (hasUserPermission($_SESSION['user_id'], 'kelola_aset')): ?>
                <a href="kelola_aset_lainnya.php" class="btn btn-primary">
                    <i class="fas fa-cogs me-2"></i>Kelola Aset KIB
                </a>
            <?php endif; ?>
        </div>

        <!-- Alert untuk akses ditolak -->
        <?php if (isset($_GET['error']) && $_GET['error'] == 'access_denied'): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <strong>Akses Ditolak!</strong> Anda tidak memiliki izin untuk mengelola aset. Hubungi administrator jika Anda memerlukan akses.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Info untuk user biasa -->
        <?php if (!hasUserPermission($_SESSION['user_id'], 'kelola_aset')): ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <i class="fas fa-info-circle me-2"></i>
            <strong>Mode Lihat:</strong> Anda dapat melihat data aset, tetapi tidak dapat mengedit atau menghapus. Hubungi Kepala Dinas atau Staff Dinas untuk pengelolaan aset.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Alert Scroll Info -->
        <div class="scroll-alert">
            <i class="fas fa-info-circle me-2"></i>
            <strong>Tips:</strong> Tabel dapat di-scroll ke kanan dan kiri untuk melihat semua kolom data. Gunakan mouse/touchpad atau geser layar untuk melihat informasi lengkap.
        </div>

        <!-- KIB A - Tanah -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm asset-card">
                    <div class="card-header bg-info text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-map me-2"></i>
                            KIB A - Aset Tanah
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($kib_a)): ?>
                            <div class="text-center py-3">
                                <i class="fas fa-map fa-2x text-muted mb-2"></i>
                                <p class="text-muted">Belum ada data aset tanah</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm table-striped">
                                    <thead class="table-info">
                                        <tr>
                                            <th style="width: 50px;">No</th>
                                            <th style="min-width: 150px;">Nama Barang</th>
                                            <th style="width: 100px;">Kode</th>
                                            <th style="width: 80px;">Register</th>
                                            <th style="width: 100px;">Luas (m²)</th>
                                            <th style="min-width: 150px;">Lokasi</th>
                                            <th style="width: 120px;">Hak</th>
                                            <th style="width: 80px;">Tahun</th>
                                            <th style="min-width: 120px;">Harga</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($kib_a as $index => $item): ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><?= htmlspecialchars($item['nama_barang']) ?></td>
                                            <td><span class="badge bg-info text-dark"><?= htmlspecialchars($item['kode_barang']) ?></span></td>
                                            <td><?= htmlspecialchars($item['register']) ?></td>
                                            <td class="text-end"><?= number_format($item['luas'], 2) ?></td>
                                            <td><?= htmlspecialchars($item['lokasi']) ?></td>
                                            <td><?= htmlspecialchars($item['hak']) ?></td>
                                            <td class="text-center"><?= $item['tahun_pengadaan'] ?></td>
                                            <td class="text-end">Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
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

        <!-- KIB C - Bangunan -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm asset-card">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-building me-2"></i>
                            KIB C - Aset Bangunan
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($kib_c)): ?>
                            <div class="text-center py-3">
                                <i class="fas fa-building fa-2x text-muted mb-2"></i>
                                <p class="text-muted">Belum ada data aset bangunan</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm table-striped">
                                    <thead class="table-warning">
                                        <tr>
                                            <th style="width: 50px;">No</th>
                                            <th style="min-width: 150px;">Nama Barang</th>
                                            <th style="width: 100px;">Kode</th>
                                            <th style="width: 80px;">Register</th>
                                            <th style="min-width: 150px;">Lokasi</th>
                                            <th style="width: 100px;">Luas (m²)</th>
                                            <th style="min-width: 120px;">Konstruksi</th>
                                            <th style="width: 80px;">Tingkat</th>
                                            <th style="width: 80px;">Tahun</th>
                                            <th style="width: 100px;">Kondisi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($kib_c as $index => $item): ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><?= htmlspecialchars($item['nama_barang']) ?></td>
                                            <td><span class="badge bg-warning text-dark"><?= htmlspecialchars($item['kode_barang']) ?></span></td>
                                            <td><?= htmlspecialchars($item['register']) ?></td>
                                            <td><?= htmlspecialchars($item['lokasi']) ?></td>
                                            <td class="text-end"><?= number_format($item['luas_lantai'], 2) ?></td>
                                            <td><?= htmlspecialchars($item['jenis_konstruksi']) ?></td>
                                            <td class="text-center"><?= $item['tingkat'] ?></td>
                                            <td class="text-center"><?= $item['tahun_dibangun'] ?></td>
                                            <td>
                                                <span class="badge <?= $item['kondisi_bangunan'] == 'baik' ? 'bg-success' : 'bg-warning' ?>">
                                                    <?= ucfirst($item['kondisi_bangunan']) ?>
                                                </span>
                                            </td>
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

        <!-- KIB D - Jalan -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm asset-card">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-road me-2"></i>
                            KIB D - Aset Jalan, Irigasi, dan Jaringan
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($kib_d)): ?>
                            <div class="text-center py-3">
                                <i class="fas fa-road fa-2x text-muted mb-2"></i>
                                <p class="text-muted">Belum ada data aset jalan</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm table-striped">
                                    <thead class="table-secondary">
                                        <tr>
                                            <th style="width: 50px;">No</th>
                                            <th style="width: 120px;">Kode</th>
                                            <th style="width: 80px;">Register</th>
                                            <th style="min-width: 180px;">Nama Barang</th>
                                            <th style="min-width: 180px;">Lokasi</th>
                                            <th style="min-width: 140px;">Konstruksi</th>
                                            <th style="width: 110px;">Panjang (m)</th>
                                            <th style="width: 100px;">Lebar (m)</th>
                                            <th style="width: 100px;">Kondisi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($kib_d as $index => $item): ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><span class="badge bg-secondary"><?= htmlspecialchars($item['kode_barang'] ?: '-') ?></span></td>
                                            <td><?= htmlspecialchars($item['register']) ?></td>
                                            <td><?= htmlspecialchars($item['nama_barang'] ?: '-') ?></td>
                                            <td><?= htmlspecialchars($item['lokasi']) ?></td>
                                            <td><?= htmlspecialchars($item['jenis_konstruksi']) ?></td>
                                            <td class="text-end"><?= number_format($item['panjang'], 2) ?></td>
                                            <td class="text-end"><?= number_format($item['lebar'], 2) ?></td>
                                            <td>
                                                <span class="badge <?= $item['kondisi'] == 'baik' ? 'bg-success' : 'bg-warning' ?>">
                                                    <?= ucfirst($item['kondisi']) ?>
                                                </span>
                                            </td>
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