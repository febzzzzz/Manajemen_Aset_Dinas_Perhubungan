<?php
require_once '../config/auth.php';
require_once '../config/database.php';
require_once '../config/permissions.php';

requireLogin();

// Cek permission untuk kelola aset
// Hanya kepala_dinas, staff_dinas, admin, sekretaris_dinas, dan pengurus_barang yang boleh kelola
if (!hasUserPermission($_SESSION['user_id'], 'kelola_aset')) {
    header('Location: lihat_aset_kib.php?error=access_denied');
    exit();
}

// Get counts for each KIB type
$kib_a_count = $pdo->query("SELECT COUNT(*) FROM aset_kib_a")->fetchColumn();
$kib_c_count = $pdo->query("SELECT COUNT(*) FROM aset_kib_c")->fetchColumn();
$kib_d_count = $pdo->query("SELECT COUNT(*) FROM aset_kib_d")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Aset Lainnya - Manajemen Aset Dishub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/dashboard.css" rel="stylesheet">
    <style>
        .kib-card {
            transition: all 0.3s ease;
            border: 2px solid #e9ecef;
            height: 100%;
        }
        .kib-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
            border-color: #0d6efd;
        }
        .kib-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        .kib-count {
            font-size: 2.5rem;
            font-weight: bold;
            color: #0d6efd;
        }
        .btn-kelola {
            width: 100%;
            padding: 0.75rem;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <?php include '../includes/user_navbar.php'; ?>
    
    <div class="main-content">
        <!-- Header -->
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-2">Kelola Aset Lainnya (KIB)</h1>
                    <p class="text-muted mb-0">
                        <i class="fas fa-info-circle me-1"></i>
                        Kelola data aset lainnya berdasarkan Kartu Inventaris Barang (KIB)
                    </p>
                </div>
                <a href="lihat_aset_kib.php" class="btn btn-outline-secondary">
                    <i class="fas fa-eye me-2"></i>Lihat Aset
                </a>
            </div>

            <!-- Alert for access denied -->
            <?php if (isset($_GET['error']) && $_GET['error'] == 'access_denied'): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Akses Ditolak!</strong> Anda tidak memiliki izin untuk mengakses halaman tersebut.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- KIB Cards -->
            <div class="row g-4">
                <!-- KIB A - Tanah -->
                <div class="col-lg-4 col-md-6">
                    <div class="card kib-card">
                        <div class="card-body text-center p-4">
                            <div class="kib-icon text-success">
                                <i class="fas fa-map-marked-alt"></i>
                            </div>
                            <h4 class="card-title mb-3">KIB A - Tanah</h4>
                            <p class="text-muted mb-3">Kartu Inventaris Barang untuk aset tanah</p>
                            <div class="kib-count mb-4"><?= number_format($kib_a_count) ?></div>
                            <p class="text-muted small mb-3">Total Aset Terdaftar</p>
                            <a href="../admin/aset_kib_a.php" class="btn btn-success btn-kelola">
                                <i class="fas fa-cogs me-2"></i>Kelola KIB A
                            </a>
                        </div>
                    </div>
                </div>

                <!-- KIB C - Gedung dan Bangunan -->
                <div class="col-lg-4 col-md-6">
                    <div class="card kib-card">
                        <div class="card-body text-center p-4">
                            <div class="kib-icon text-primary">
                                <i class="fas fa-building"></i>
                            </div>
                            <h4 class="card-title mb-3">KIB C - Gedung & Bangunan</h4>
                            <p class="text-muted mb-3">Kartu Inventaris Barang untuk gedung dan bangunan</p>
                            <div class="kib-count mb-4"><?= number_format($kib_c_count) ?></div>
                            <p class="text-muted small mb-3">Total Aset Terdaftar</p>
                            <a href="../admin/aset_kib_c.php" class="btn btn-primary btn-kelola">
                                <i class="fas fa-cogs me-2"></i>Kelola KIB C
                            </a>
                        </div>
                    </div>
                </div>

                <!-- KIB D - Jalan, Jaringan, dan Instalasi -->
                <div class="col-lg-4 col-md-6">
                    <div class="card kib-card">
                        <div class="card-body text-center p-4">
                            <div class="kib-icon text-warning">
                                <i class="fas fa-road"></i>
                            </div>
                            <h4 class="card-title mb-3">KIB D - Jalan & Jaringan</h4>
                            <p class="text-muted mb-3">Kartu Inventaris Barang untuk jalan, jaringan, dan instalasi</p>
                            <div class="kib-count mb-4"><?= number_format($kib_d_count) ?></div>
                            <p class="text-muted small mb-3">Total Aset Terdaftar</p>
                            <a href="../admin/aset_kib_d.php" class="btn btn-warning btn-kelola">
                                <i class="fas fa-cogs me-2"></i>Kelola KIB D
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Info Section -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card border-info">
                        <div class="card-body">
                            <h5 class="card-title text-info">
                                <i class="fas fa-info-circle me-2"></i>Informasi Pengelolaan Aset
                            </h5>
                            <div class="row mt-3">
                                <div class="col-md-4">
                                    <h6><i class="fas fa-users text-success me-2"></i>Akses Pengelolaan</h6>
                                    <ul class="small text-muted">
                                        <li>Kepala Dinas</li>
                                        <li>Staff Dinas</li>
                                        <li>Sekretaris Dinas</li>
                                        <li>Pengurus Barang</li>
                                        <li>Admin</li>
                                    </ul>
                                </div>
                                <div class="col-md-4">
                                    <h6><i class="fas fa-tasks text-primary me-2"></i>Fitur Pengelolaan</h6>
                                    <ul class="small text-muted">
                                        <li>Tambah data aset baru</li>
                                        <li>Edit data aset</li>
                                        <li>Hapus data aset</li>
                                        <li>Export data ke Excel</li>
                                    </ul>
                                </div>
                                <div class="col-md-4">
                                    <h6><i class="fas fa-shield-alt text-warning me-2"></i>Catatan Penting</h6>
                                    <ul class="small text-muted">
                                        <li>User biasa hanya bisa melihat aset</li>
                                        <li>Semua perubahan data tercatat</li>
                                        <li>Data aset terintegrasi dengan sistem</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/theme.js"></script>
</body>
</html>
