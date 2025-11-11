<?php
require_once '../config/database.php';
require_once '../config/auth.php';
securePageHeaders();
// Add security headers
securePageHeaders();

// Require admin access
requireAdmin();

// Check login source
checkLoginSource();

// Get statistics
$stats = [];
$stats['total_users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$stats['total_pegawai'] = $pdo->query("SELECT COUNT(*) FROM pegawai")->fetchColumn();
$stats['total_kendaraan'] = $pdo->query("SELECT COUNT(*) FROM aset_kendaraan")->fetchColumn();
$stats['total_peminjaman'] = $pdo->query("SELECT COUNT(*) FROM peminjaman")->fetchColumn();
$stats['peminjaman_aktif'] = $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'dipinjam'")->fetchColumn();
$stats['peminjaman_hari_ini'] = $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE DATE(tanggal_pinjam) = CURDATE()")->fetchColumn();

// Get recent activities
$recent_activities = $pdo->query("
    SELECT p.*, ak.merk_type, ak.no_polisi, pg.nama as nama_pegawai
    FROM peminjaman p
    JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id
    JOIN pegawai pg ON p.pegawai_id = pg.id
    ORDER BY p.created_at DESC
    LIMIT 10
")->fetchAll();

// Get vehicles needing attention
$vehicles_attention = $pdo->query("
    SELECT ak.*, 
           CASE 
               WHEN p.status = 'dipinjam' THEN CONCAT('Dipinjam oleh ', pg.nama)
               ELSE 'Tersedia'
           END as current_status
    FROM aset_kendaraan ak
    LEFT JOIN peminjaman p ON ak.id = p.kendaraan_id AND p.status = 'dipinjam'
    LEFT JOIN pegawai pg ON p.pegawai_id = pg.id
    WHERE p.status = 'dipinjam'
    ORDER BY p.tanggal_pinjam ASC
    LIMIT 5
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Manajemen Aset Dishub</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.css" rel="stylesheet">
    <?php
    require_once '../includes/logo_functions.php';
    includeLogoCss();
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
                    <span>Dishub Admin</span>
                </h5>
            </div>
        </div>
        
        <ul class="sidebar-menu">
            <li>
                <a href="dashboard.php" class="active">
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
                    <span>Riwayat Peminjaman</span>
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
                    <span>Peminjaman</span>
                </a>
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
                    <span class="h5 mb-0 d-none d-sm-inline">Dashboard Admin</span>
                    <span class="h6 mb-0 d-sm-none">Dashboard</span>
                    <small class="text-muted d-block">Selamat datang, <?= $_SESSION['nama'] ?></small>
                </div>
            </div>
            <div class="user-info">
                <div class="dropdown">
                    <button class="btn btn-link dropdown-toggle text-decoration-none p-0" type="button" onclick="toggleAdminDashboardDropdown(event)" style="cursor: pointer;">
                        <i class="fas fa-user-circle me-2"></i>
                        <span class="d-none d-md-inline"><?= $_SESSION['nama'] ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" id="adminDashboardDropdownMenu" style="display: none;">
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
            <!-- Statistics Cards - Improved Mobile Layout -->
            <div class="row mb-4">
                <div class="col-6 col-md-4 col-xl-2 mb-3">
                    <div class="card stats-card bg-primary text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-users fa-2x mb-2"></i>
                            <h3><?= $stats['total_users'] ?></h3>
                            <p class="mb-0 small">Total Users</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-6 col-md-4 col-xl-2 mb-3">
                    <div class="card stats-card bg-success text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-user-tie fa-2x mb-2"></i>
                            <h3><?= $stats['total_pegawai'] ?></h3>
                            <p class="mb-0 small">Total Pegawai</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-6 col-md-4 col-xl-2 mb-3">
                    <div class="card stats-card bg-warning text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-car fa-2x mb-2"></i>
                            <h3><?= $stats['total_kendaraan'] ?></h3>
                            <p class="mb-0 small">Total Kendaraan</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-6 col-md-4 col-xl-2 mb-3">
                    <div class="card stats-card bg-info text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-history fa-2x mb-2"></i>
                            <h3><?= $stats['total_peminjaman'] ?></h3>
                            <p class="mb-0 small">Total Peminjaman</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-6 col-md-4 col-xl-2 mb-3">
                    <div class="card stats-card bg-danger text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-clock fa-2x mb-2"></i>
                            <h3><?= $stats['peminjaman_aktif'] ?></h3>
                            <p class="mb-0 small">Sedang Dipinjam</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-6 col-md-4 col-xl-2 mb-3">
                    <div class="card stats-card bg-secondary text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-calendar-day fa-2x mb-2"></i>
                            <h3><?= $stats['peminjaman_hari_ini'] ?></h3>
                            <p class="mb-0 small">Hari Ini</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts and Activities -->
            <div class="row">
                <!-- Chart -->
                <div class="col-lg-8 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-chart-line me-2"></i>
                                <span class="d-none d-sm-inline">Statistik Peminjaman (7 Hari Terakhir)</span>
                                <span class="d-sm-none">Statistik 7 Hari</span>
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="peminjamanChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activities -->
                <div class="col-lg-4 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-clock me-2"></i>
                                Aktivitas Terbaru
                            </h5>
                        </div>
                        <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                            <?php if (count($recent_activities) > 0): ?>
                                <?php foreach ($recent_activities as $activity): ?>
                                    <div class="activity-item">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div class="flex-grow-1 me-2">
                                                <strong class="text-primary">
                                                    <?= htmlspecialchars($activity['nama_pegawai']) ?>
                                                </strong>
                                                <p class="mb-1 small">
                                                    <?= $activity['status'] == 'dipinjam' ? 'Meminjam' : 'Mengembalikan' ?> 
                                                    <?= htmlspecialchars($activity['merk_type']) ?>
                                                    <span class="d-block d-sm-inline">(<?= htmlspecialchars($activity['no_polisi']) ?>)</span>
                                                </p>
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    <?= date('d/m/Y H:i', strtotime($activity['created_at'])) ?>
                                                </small>
                                            </div>
                                            <span class="badge bg-<?= $activity['status'] == 'dipinjam' ? 'warning' : 'success' ?> flex-shrink-0">
                                                <?= ucfirst($activity['status']) ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                                    <p class="text-muted">Belum ada aktivitas</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Vehicles Status -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <span class="d-none d-sm-inline">Catatan Kendaraan</span>
                                <span class="d-sm-none">Perlu Perhatian</span>
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (count($vehicles_attention) > 0): ?>
                                <div class="row">
                                    <?php foreach ($vehicles_attention as $vehicle): ?>
                                        <div class="col-md-6 col-lg-4 mb-3">
                                            <div class="vehicle-item dipinjam">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div class="flex-grow-1 me-2">
                                                        <strong>
                                                            <i class="fas fa-<?= $vehicle['jenis_kendaraan'] == 'mobil' ? 'car' : 'motorcycle' ?> me-2"></i>
                                                            <?= htmlspecialchars($vehicle['merk_type']) ?>
                                                        </strong>
                                                        <p class="mb-1 small"><?= htmlspecialchars($vehicle['no_polisi']) ?></p>
                                                        <small class="text-muted"><?= htmlspecialchars($vehicle['current_status']) ?></small>
                                                    </div>
                                                    <span class="badge bg-warning flex-shrink-0">
                                                        Dipinjam
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                    <p class="text-muted">Semua kendaraan dalam kondisi baik!</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-bolt me-2"></i>
                                Quick Actions
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-sm-6 col-lg-4 col-xl-3 mb-2">
                                    <a href="data_pegawai.php" class="btn btn-primary w-100">
                                        <i class="fas fa-user-plus me-2"></i>Tambah Pegawai
                                    </a>
                                </div>
                                <div class="col-sm-6 col-lg-4 col-xl-3 mb-2">
                                    <a href="aset_kendaraan.php" class="btn btn-success w-100">
                                        <i class="fas fa-car me-2"></i>Tambah Kendaraan
                                    </a>
                                </div>
                                <div class="col-sm-6 col-lg-4 col-xl-3 mb-2">
                                    <a href="riwayat_peminjaman.php" class="btn btn-info w-100">
                                        <i class="fas fa-history me-2"></i>Lihat Riwayat
                                    </a>
                                </div>
                                <div class="col-sm-6 col-lg-4 col-xl-3 mb-2">
                                    <a href="peminjaman_realtime.php" class="btn btn-warning w-100">
                                        <i class="fas fa-clipboard-list me-2"></i>Peminjaman
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script>
        // Simple mobile sidebar toggle function
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }
        
        // Admin dashboard dropdown toggle function
        function toggleAdminDashboardDropdown(event) {
            event.preventDefault();
            event.stopPropagation();
            
            const menu = document.getElementById('adminDashboardDropdownMenu');
            const isVisible = menu.style.display === 'block';
            
            // Hide all other dropdowns first
            document.querySelectorAll('.dropdown-menu').forEach(function(dropdown) {
                if (dropdown.id !== 'adminDashboardDropdownMenu') {
                    dropdown.style.display = 'none';
                }
            });
            
            // Toggle current dropdown
            if (isVisible) {
                menu.style.display = 'none';
            } else {
                menu.style.display = 'block';
                menu.classList.add('show');
            }
        }
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const menu = document.getElementById('adminDashboardDropdownMenu');
            const button = event.target.closest('.dropdown-toggle');
            
            if (menu && !button) {
                menu.style.display = 'none';
                menu.classList.remove('show');
            }
        });
        
        // Close dropdown when pressing ESC
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const menu = document.getElementById('adminDashboardDropdownMenu');
                if (menu) {
                    menu.style.display = 'none';
                    menu.classList.remove('show');
                }
            }
        });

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
        // Prevent back button after logout
        window.addEventListener('pageshow', function(event) {
            if (event.persisted || (window.performance && window.performance.navigation.type === 2)) {
                // User came from back button
                window.location.reload();
            }
        });
        
        // Detect if user is trying to access after logout
        window.addEventListener('beforeunload', function() {
            // Clear any cached data
            if (typeof(Storage) !== "undefined") {
                sessionStorage.clear();
            }
        });
        
        // Auto logout after inactivity
        let inactivityTime = function () {
            let time;
            window.onload = resetTimer;
            document.onmousemove = resetTimer;
            document.onkeypress = resetTimer;
            document.onscroll = resetTimer;
            document.onclick = resetTimer;

            function logout() {
                alert("Anda telah logout karena tidak aktif selama 30 menit.");
                window.location.href = '../logout.php';
            }

            function resetTimer() {
                clearTimeout(time);
                time = setTimeout(logout, 1800000); // 30 minutes
            }
        };
        inactivityTime();

        // Submenu toggle function
        function toggleSubmenu(element) {
            const parentLi = element.parentElement;
            parentLi.classList.toggle('open');
        }

        // Chart Configuration with responsive options
        const ctx = document.getElementById('peminjamanChart').getContext('2d');
        const peminjamanChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: [
                    <?php
                    for ($i = 6; $i >= 0; $i--) {
                        echo "'" . date('d/m', strtotime("-$i days")) . "',";
                    }
                    ?>
                ],
                datasets: [{
                    label: 'Peminjaman',
                    data: [
                        <?php
                        for ($i = 6; $i >= 0; $i--) {
                            $date = date('Y-m-d', strtotime("-$i days"));
                            $count = $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE DATE(tanggal_pinjam) = '$date'")->fetchColumn();
                            echo $count . ",";
                        }
                        ?>
                    ],
                    borderColor: 'rgb(102, 126, 234)',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    },
                    x: {
                        ticks: {
                            maxRotation: window.innerWidth <= 576 ? 45 : 0
                        }
                    }
                }
            }
        });

        // Auto refresh every 5 minutes
        setInterval(function() {
            location.reload();
        }, 300000);
    </script>
</body>
</html>