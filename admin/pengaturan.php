<?php
// filepath: c:\xampp\htdocs\Manajemen_aset\admin\pengaturan.php
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

// determine which table the logged-in user belongs to (set by login flow)
$table_source = $_SESSION['table_source'] ?? 'users';
$user_table = ($table_source === 'admin') ? 'admin' : 'users';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        try {
            switch ($_POST['action']) {
                case 'update_profile':
                    // Update admin profile (including username)
                    $new_username = trim($_POST['username'] ?? '');
                    if ($new_username === '') {
                        $error = 'Username tidak boleh kosong.';
                        break;
                    }

                    // Preserve old username for optional sync
                    $old_username = $admin_data['username'] ?? $admin_data['nip'] ?? '';

                    // Check username uniqueness in the correct user table
                    $stmt_chk = $pdo->prepare("SELECT COUNT(*) FROM {$user_table} WHERE username = ? AND id != ?");
                    $stmt_chk->execute([$new_username, $_SESSION['user_id']]);
                    $count = $stmt_chk->fetchColumn();
                    if ($count > 0) {
                        $error = 'Username sudah digunakan oleh pengguna lain.';
                        break;
                    }

                    $stmt = $pdo->prepare("UPDATE {$user_table} SET nama=?, email=?, username=? WHERE id=?");
                    $stmt->execute([
                        $_POST['nama'],
                        $_POST['email'],
                        $new_username,
                        $_SESSION['user_id']
                    ]);

                    $_SESSION['nama'] = $_POST['nama'];

                    // If there is an admin table row that used the old username (or old NIP), sync it
                    try {
                        $syncStmt = $pdo->prepare('UPDATE admin SET username = ? WHERE username = ?');
                        $syncStmt->execute([$new_username, $old_username]);
                        if ($syncStmt->rowCount() > 0) {
                            $success = "Profil admin berhasil diperbarui! (username juga disinkronkan ke tabel admin)";
                        } else {
                            $success = "Profil admin berhasil diperbarui!";
                        }
                    } catch (PDOException $e) {
                        // Non-fatal: just report primary success
                        $success = "Profil admin berhasil diperbarui!";
                    }
                    break;
                    
                // Keep NIP-only comment but provide NIP-change feature for admin
                case 'change_password':
                    // Change admin password: verify current password then update
                    $current = $_POST['current_password'] ?? '';
                    $new = $_POST['new_password'] ?? '';
                    $confirm = $_POST['confirm_password'] ?? '';

                    if (trim($current) === '' || trim($new) === '' || trim($confirm) === '') {
                        $error = 'Semua field password harus diisi.';
                        break;
                    }

                    if ($new !== $confirm) {
                        $error = 'Password baru dan konfirmasi tidak cocok.';
                        break;
                    }

                    // Fetch current hashed password from correct table
                    $stmt_pw = $pdo->prepare("SELECT password FROM {$user_table} WHERE id = ? LIMIT 1");
                    $stmt_pw->execute([$_SESSION['user_id']]);
                    $row = $stmt_pw->fetch(PDO::FETCH_ASSOC);
                    if (!$row) {
                        $error = 'Akun tidak ditemukan.';
                        break;
                    }

                    if (!password_verify($current, $row['password'])) {
                        $error = 'Password saat ini salah.';
                        break;
                    }

                    // Update password
                    $new_hash = password_hash($new, PASSWORD_DEFAULT);
                    $stmt_upd = $pdo->prepare("UPDATE {$user_table} SET password = ? WHERE id = ?");
                    $stmt_upd->execute([$new_hash, $_SESSION['user_id']]);

                    $success = 'Password berhasil diperbarui.';
                    break;
                    
                case 'update_system_settings':
                    // Create system_settings table if not exists
                    $pdo->exec("CREATE TABLE IF NOT EXISTS system_settings (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        setting_key VARCHAR(100) UNIQUE,
                        setting_value TEXT,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                    )");
                    
                    // Update system settings
                    $settings = [
                        'app_name' => $_POST['app_name'],
                        'app_description' => $_POST['app_description'],
                        'organization_name' => $_POST['organization_name'],
                        'max_peminjaman_days' => $_POST['max_peminjaman_days'],
                        'notification_email' => $_POST['notification_email'],
                        'auto_return_reminder' => $_POST['auto_return_reminder'] ?? 0,
                        'maintenance_mode' => $_POST['maintenance_mode'] ?? 0
                    ];
                    
                    foreach ($settings as $key => $value) {
                        $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                        $stmt->execute([$key, $value]);
                    }
                    
                    $success = "Pengaturan sistem berhasil disimpan!";
                    break;
                    
                case 'backup_database':
                    // Create backup directory if not exists
                    $backup_dir = '../backups';
                    if (!file_exists($backup_dir)) {
                        mkdir($backup_dir, 0755, true);
                    }
                    
                    $backup_file = $backup_dir . '/backup_' . date('Y-m-d_H-i-s') . '.sql';
                    
                    // Simple backup implementation (you might want to use mysqldump for production)
                    $backup_content = "-- Database backup created on " . date('Y-m-d H:i:s') . "\n\n";
                    
                    // Get all tables
                    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
                    
                    foreach ($tables as $table) {
                        // Get table structure
                        $create_table = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
                        $backup_content .= "DROP TABLE IF EXISTS `$table`;\n";
                        $backup_content .= $create_table['Create Table'] . ";\n\n";
                        
                        // Get table data
                        $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
                        if (!empty($rows)) {
                            $columns = array_keys($rows[0]);
                            $backup_content .= "INSERT INTO `$table` (`" . implode('`, `', $columns) . "`) VALUES\n";
                            
                            $values = [];
                            foreach ($rows as $row) {
                                $escaped_values = array_map(function($value) use ($pdo) {
                                    return $pdo->quote($value);
                                }, array_values($row));
                                $values[] = "(" . implode(", ", $escaped_values) . ")";
                            }
                            $backup_content .= implode(",\n", $values) . ";\n\n";
                        }
                    }
                    
                    file_put_contents($backup_file, $backup_content);
                    $success = "Backup database berhasil dibuat: " . basename($backup_file);
                    break;
                    
                case 'clear_logs':
                    // Create activity_logs table if not exists and clear it
                    $pdo->exec("CREATE TABLE IF NOT EXISTS activity_logs (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        user_id INT,
                        activity TEXT,
                        ip_address VARCHAR(45),
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    )");
                    
                    $pdo->exec("DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
                    $success = "Log aktivitas yang lebih dari 30 hari berhasil dibersihkan!";
                    break;
                    
                case 'reset_passwords':
                    // Reset all user passwords except admin
                    $default_password = password_hash('123456', PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE role != 'admin'");
                    $stmt->execute([$default_password]);
                    $success = "Password semua user telah direset ke '123456'!";
                    break;
                    
                case 'delete_old_data':
                    // Delete old borrowing records (older than 1 year)
                    $stmt = $pdo->prepare("DELETE FROM peminjaman WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 YEAR)");
                    $stmt->execute();
                    $affected_rows = $stmt->rowCount();
                    $success = "Berhasil menghapus {$affected_rows} data peminjaman yang lebih dari 1 tahun!";
                    break;
                    
                case 'optimize_database':
                    // Optimize all tables
                    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
                    foreach ($tables as $table) {
                        $pdo->exec("OPTIMIZE TABLE `$table`");
                    }
                    $success = "Database berhasil dioptimasi!";
                    break;
            }
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Get current admin data from correct table
$stmt = $pdo->prepare("SELECT * FROM {$user_table} WHERE id=?");
$stmt->execute([$_SESSION['user_id']]);
$admin_data = $stmt->fetch();

// Get system settings (with error handling if table doesn't exist)
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
    $settings_raw = $stmt->fetchAll();
    $settings = [];
    foreach ($settings_raw as $setting) {
        $settings[$setting['setting_key']] = $setting['setting_value'];
    }
} catch (PDOException $e) {
    $settings = []; // Empty array if table doesn't exist
}

// Default values if not set
$settings = array_merge([
    'app_name' => 'Manajemen Aset Dishub',
    'app_description' => 'Sistem Manajemen Aset Dinas Perhubungan',
    'organization_name' => 'Dinas Perhubungan',
    'max_peminjaman_days' => '7',
    'notification_email' => 'admin@dishub.go.id',
    'auto_return_reminder' => '1',
    'maintenance_mode' => '0'
], $settings);

// Get system statistics with error handling
$stats = [];
try {
    $stats['total_users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $stats['total_pegawai'] = $pdo->query("SELECT COUNT(*) FROM pegawai")->fetchColumn();
    $stats['total_kendaraan'] = $pdo->query("SELECT COUNT(*) FROM aset_kendaraan")->fetchColumn();
    $stats['total_peminjaman'] = $pdo->query("SELECT COUNT(*) FROM peminjaman")->fetchColumn();
    
    // Calculate database size
    $db_name = $pdo->query("SELECT DATABASE()")->fetchColumn();
    $db_size_query = $pdo->query("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 1) AS DB FROM information_schema.tables WHERE table_schema='$db_name'");
    $stats['database_size'] = $db_size_query->fetchColumn() . ' MB';
    
    // Get last backup info
    $backup_dir = '../backups';
    if (file_exists($backup_dir)) {
        $files = glob($backup_dir . '/backup_*.sql');
        if (!empty($files)) {
            $latest_backup = max($files);
            $stats['last_backup'] = date('d/m/Y H:i', filemtime($latest_backup));
        } else {
            $stats['last_backup'] = 'Belum pernah';
        }
    } else {
        $stats['last_backup'] = 'Belum pernah';
    }
    
} catch (PDOException $e) {
    $stats = [
        'total_users' => 0,
        'total_pegawai' => 0,
        'total_kendaraan' => 0,
        'total_peminjaman' => 0,
        'database_size' => '0 MB',
        'last_backup' => 'Error'
    ];
}

// Get recent activity logs
$recent_activities = [];
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS activity_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        activity TEXT,
        ip_address VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    $stmt = $pdo->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 10");
    $recent_activities = $stmt->fetchAll();
} catch (PDOException $e) {
    $recent_activities = [];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - Manajemen Aset Dishub</title>
    <link rel="stylesheet" href="../assets/css/pengaturan.css">
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <!-- Add mobile meta tags -->
    <meta name="format-detection" content="telephone=no">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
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
                    <span>Dishub Admin</span>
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
                            <i class="fas fa-building"></i>
                            <span>Gedung (KIB C)</span>
                        </a>
                    </li>
                    <li>
                        <a href="aset_kib_d.php">
                            <i class="fas fa-road"></i>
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
            </li>
            <li>
                <a href="pengaturan.php" class="active">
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
                    <span class="h5 mb-0 d-none d-sm-inline">Pengaturan Sistem</span>
                    <span class="h6 mb-0 d-sm-none">Pengaturan</span>
                </div>
            </div>
            <div class="user-info">
                <div class="dropdown">
                    <button class="btn btn-link dropdown-toggle text-decoration-none p-0" type="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-2"></i>
                        <span class="d-none d-md-inline"><?= htmlspecialchars($_SESSION['nama']) ?></span>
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
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- System Statistics -->
            <div class="row mb-4">
                <div class="col-6 col-sm-4 col-lg-2 mb-3">
                    <div class="card stats-card bg-primary text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-users fa-2x mb-2"></i>
                            <h4><?= $stats['total_users'] ?></h4>
                            <small>Total Users</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-sm-4 col-lg-2 mb-3">
                    <div class="card stats-card bg-success text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-user-tie fa-2x mb-2"></i>
                            <h4><?= $stats['total_pegawai'] ?></h4>
                            <small>Total Pegawai</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-sm-4 col-lg-2 mb-3">
                    <div class="card stats-card bg-warning text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-car fa-2x mb-2"></i>
                            <h4><?= $stats['total_kendaraan'] ?></h4>
                            <small>Total Kendaraan</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-sm-4 col-lg-2 mb-3">
                    <div class="card stats-card bg-info text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-history fa-2x mb-2"></i>
                            <h4><?= $stats['total_peminjaman'] ?></h4>
                            <small>Total Peminjaman</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-sm-4 col-lg-2 mb-3">
                    <div class="card stats-card bg-secondary text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-database fa-2x mb-2"></i>
                            <h4><?= $stats['database_size'] ?></h4>
                            <small>Database Size</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-sm-4 col-lg-2 mb-3">
                    <div class="card stats-card bg-dark text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-save fa-2x mb-2"></i>
                            <small style="font-size: 0.7rem;"><?= $stats['last_backup'] ?></small>
                            <div><small>Last Backup</small></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Settings Tabs -->
            <div class="settings-section">
                <ul class="nav nav-pills mb-4" id="settingsTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="profile-tab" data-bs-toggle="pill" data-bs-target="#profile" type="button" role="tab">
                            <i class="fas fa-user me-2"></i>
                            <span class="d-none d-sm-inline">Profil Admin</span>
                            <span class="d-sm-none">Profil</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="system-tab" data-bs-toggle="pill" data-bs-target="#system" type="button" role="tab">
                            <i class="fas fa-cogs me-2"></i>
                            <span class="d-none d-sm-inline">Sistem</span>
                            <span class="d-sm-none">Sistem</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="security-tab" data-bs-toggle="pill" data-bs-target="#security" type="button" role="tab">
                            <i class="fas fa-shield-alt me-2"></i>
                            <span class="d-none d-sm-inline">Keamanan</span>
                            <span class="d-sm-none">Security</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="maintenance-tab" data-bs-toggle="pill" data-bs-target="#maintenance" type="button" role="tab">
                            <i class="fas fa-tools me-2"></i>
                            <span class="d-none d-sm-inline">Maintenance</span>
                            <span class="d-sm-none">Maint.</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="settingsTabsContent">
                    <!-- Profile Tab -->
                    <div class="tab-pane fade show active" id="profile" role="tabpanel">
                        <div class="row">
                            <div class="col-lg-6 mb-4">
                                <h5 class="section-title"><i class="fas fa-user-edit me-2"></i>Edit Profil Admin</h5>
                                <form method="POST" id="profileForm">
                                    <input type="hidden" name="action" value="update_profile">

                                    <div class="mb-3">
                                        <label class="form-label">Username</label>
                                        <input type="text" class="form-control" name="username" value="<?= htmlspecialchars($admin_data['username'] ?? $admin_data['nip']) ?>" required>
                                        <div class="form-text">Username awal diambil dari NIP; Anda dapat mengubahnya di sini.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Nama Lengkap *</label>
                                        <input type="text" class="form-control" name="nama" value="<?= htmlspecialchars($admin_data['nama']) ?>" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($admin_data['email'] ?? '') ?>">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Role</label>
                                        <input type="text" class="form-control bg-light" value="<?= ucfirst($admin_data['role']) ?>" readonly>
                                    </div>

                                    <button type="submit" class="btn btn-primary" id="profileSubmitBtn">
                                        <i class="fas fa-save me-2"></i>
                                        <span class="d-none d-sm-inline">Simpan Perubahan</span>
                                        <span class="d-sm-none">Simpan</span>
                                    </button>
                                </form>

                                <!-- Change Password form -->
                                <form method="POST" id="passwordForm" class="mt-4">
                                    <input type="hidden" name="action" value="change_password">

                                    <div class="mb-3">
                                        <label class="form-label">Password Saat Ini *</label>
                                        <input type="password" class="form-control" id="currentPassword" name="current_password" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Password Baru *</label>
                                        <input type="password" class="form-control" id="newPassword" name="new_password" required minlength="6">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Konfirmasi Password Baru *</label>
                                        <input type="password" class="form-control" id="confirmPassword" name="confirm_password" required minlength="6">
                                        <div id="passwordMatchError" class="text-danger small mt-1"></div>
                                    </div>

                                    <button type="submit" class="btn btn-danger" id="passwordSubmitBtn">
                                        <i class="fas fa-key me-2"></i>
                                        <span class="d-none d-sm-inline">Ganti Password</span>
                                        <span class="d-sm-none">Ganti</span>
                                    </button>
                                </form>
                            </div>
                            
                            <div class="col-lg-6">
                                <h5 class="section-title"><i class="fas fa-shield-alt me-2"></i>Sistem Login (Username)</h5>
                                <div class="card border-info">
                                    <div class="card-body">
                                        <div class="alert alert-info mb-3">
                                            <i class="fas fa-info-circle me-2"></i>
                                            <strong>Sistem Login Username Aktif</strong>
                                        </div>
                                        
                                        <p class="mb-3">
                                            <i class="fas fa-check-circle text-success me-2"></i>
                                            Login menggunakan NIP saja, tanpa password
                                        </p>
                                        
                                        <p class="mb-3">
                                            <i class="fas fa-check-circle text-success me-2"></i>
                                            Sistem lebih aman dan mudah digunakan
                                        </p>
                                        
                                        <p class="mb-3">
                                            <i class="fas fa-check-circle text-success me-2"></i>
                                            Tidak perlu mengingat password
                                        </p>
                                        
                                        <div class="alert alert-success">
                                            <i class="fas fa-user-shield me-2"></i>
                                            <strong>Username Anda:</strong> <?= htmlspecialchars($admin_data['username'] ?? $admin_data['nip'] ?? 'Belum diset') ?>
                                        </div>
                                    </div>
                                    
                            </div>
                        </div>
                    </div>

                    <!-- System Tab -->
                    <div class="tab-pane fade" id="system" role="tabpanel">
                        <h5 class="section-title"><i class="fas fa-cogs me-2"></i>Pengaturan Sistem</h5>
                        <form method="POST" id="systemForm">
                            <input type="hidden" name="action" value="update_system_settings">
                            
                            <div class="row">
                                <div class="col-lg-6 mb-4">
                                    <div class="mb-3">
                                        <label class="form-label">Nama Aplikasi</label>
                                        <input type="text" class="form-control" name="app_name" value="<?= htmlspecialchars($settings['app_name']) ?>">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Deskripsi Aplikasi</label>
                                        <textarea class="form-control" name="app_description" rows="3"><?= htmlspecialchars($settings['app_description']) ?></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Nama Organisasi</label>
                                        <input type="text" class="form-control" name="organization_name" value="<?= htmlspecialchars($settings['organization_name']) ?>">
                                    </div>
                                </div>
                                
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label class="form-label">Maksimal Hari Peminjaman</label>
                                        <input type="number" class="form-control" name="max_peminjaman_days" value="<?= htmlspecialchars($settings['max_peminjaman_days']) ?>" min="1" max="30">
                                        <div class="form-text">Dalam hari</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Email Notifikasi</label>
                                        <input type="email" class="form-control" name="notification_email" value="<?= htmlspecialchars($settings['notification_email']) ?>">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="auto_return_reminder" value="1" 
                                                   <?= $settings['auto_return_reminder'] ? 'checked' : '' ?>>
                                            <label class="form-check-label">Pengingat Pengembalian Otomatis</label>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="maintenance_mode" value="1" 
                                                   <?= $settings['maintenance_mode'] ? 'checked' : '' ?>>
                                            <label class="form-check-label">Mode Maintenance</label>
                                            <div class="form-text">Hanya admin yang bisa akses sistem</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary" id="systemSubmitBtn">
                                <i class="fas fa-save me-2"></i>
                                <span class="d-none d-sm-inline">Simpan Pengaturan</span>
                                <span class="d-sm-none">Simpan</span>
                            </button>
                        </form>
                    </div>

                    <!-- Security Tab -->
                    <div class="tab-pane fade" id="security" role="tabpanel">
                        <h5 class="section-title"><i class="fas fa-shield-alt me-2"></i>Pengaturan Keamanan</h5>
                        
                        <div class="row mb-4">
                            <div class="col-lg-6 mb-3">
                                <div class="card border-warning maintenance-card">
                                    <div class="card-header bg-warning text-dark">
                                        <h6 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Reset Password User</h6>
                                    </div>
                                    <div class="card-body text-center">
                                        <p class="card-text">Reset password semua user ke password default (123456)</p>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="reset_passwords">
                                            <button type="button" class="btn btn-warning" onclick="confirmAction(this, 'reset password semua user')">
                                                <i class="fas fa-key me-2"></i>
                                                <span class="d-none d-sm-inline">Reset All Passwords</span>
                                                <span class="d-sm-none">Reset</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-lg-6 mb-3">
                                <div class="card border-danger maintenance-card">
                                    <div class="card-header bg-danger text-white">
                                        <h6 class="mb-0"><i class="fas fa-trash me-2"></i>Hapus Data Lama</h6>
                                    </div>
                                    <div class="card-body text-center">
                                        <p class="card-text">Hapus data peminjaman yang sudah lebih dari 1 tahun</p>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="delete_old_data">
                                            <button type="button" class="btn btn-danger" onclick="confirmAction(this, 'menghapus data lama')">
                                                <i class="fas fa-trash me-2"></i>
                                                <span class="d-none d-sm-inline">Hapus Data Lama</span>
                                                <span class="d-sm-none">Hapus</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card maintenance-card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-history me-2"></i>Log Aktivitas Terbaru</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Waktu</th>
                                                <th>User</th>
                                                <th>Aktivitas</th>
                                                <th class="d-none d-md-table-cell">IP Address</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($recent_activities)): ?>
                                                <?php foreach ($recent_activities as $activity): ?>
                                                <tr>
                                                    <td><?= date('d/m/Y H:i', strtotime($activity['created_at'])) ?></td>
                                                    <td>User #<?= $activity['user_id'] ?></td>
                                                    <td><?= htmlspecialchars($activity['activity']) ?></td>
                                                    <td class="d-none d-md-table-cell"><?= htmlspecialchars($activity['ip_address']) ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                            <tr>
                                                <td colspan="4" class="text-center text-muted">Belum ada log aktivitas</td>
                                            </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Maintenance Tab -->
                    <div class="tab-pane fade" id="maintenance" role="tabpanel">
                        <h5 class="section-title"><i class="fas fa-tools me-2"></i>Maintenance Sistem</h5>
                        
                        <div class="row mb-4">
                            <div class="col-lg-4 mb-3">
                                <div class="card maintenance-card text-center">
                                    <div class="card-body">
                                        <i class="fas fa-download fa-3x text-primary mb-3"></i>
                                        <h6>Backup Database</h6>
                                        <p class="text-muted">Buat backup database sistem</p>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="backup_database">
                                            <button type="submit" class="btn btn-primary" id="backupBtn">
                                                <i class="fas fa-download me-2"></i>
                                                <span class="d-none d-sm-inline">Backup Now</span>
                                                <span class="d-sm-none">Backup</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-lg-4 mb-3">
                                <div class="card maintenance-card text-center">
                                    <div class="card-body">
                                        <i class="fas fa-broom fa-3x text-warning mb-3"></i>
                                        <h6>Clear Logs</h6>
                                        <p class="text-muted">Bersihkan log aktivitas sistem</p>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="clear_logs">
                                            <button type="button" class="btn btn-warning" onclick="confirmAction(this, 'membersihkan log aktivitas')">
                                                <i class="fas fa-broom me-2"></i>
                                                <span class="d-none d-sm-inline">Clear Logs</span>
                                                <span class="d-sm-none">Clear</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-lg-4 mb-3">
                                <div class="card maintenance-card text-center">
                                    <div class="card-body">
                                        <i class="fas fa-sync fa-3x text-success mb-3"></i>
                                        <h6>Optimize Database</h6>
                                        <p class="text-muted">Optimasi performa database</p>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="optimize_database">
                                            <button type="button" class="btn btn-success" onclick="confirmAction(this, 'mengoptimasi database')">
                                                <i class="fas fa-sync me-2"></i>
                                                <span class="d-none d-sm-inline">Optimize</span>
                                                <span class="d-sm-none">Optimize</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card maintenance-card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Informasi Sistem</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Versi PHP:</strong> <?= phpversion() ?></p>
                                        <p><strong>Server:</strong> <?= $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown' ?></p>
                                        <p><strong>Database:</strong> MySQL</p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Memory Usage:</strong> <?= round(memory_get_usage() / 1024 / 1024, 2) ?> MB</p>
                                        <p><strong>Last Modified:</strong> <?= date('d/m/Y H:i:s', filemtime(__FILE__)) ?></p>
                                        <p><strong>Current Time:</strong> <?= date('d/m/Y H:i:s') ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Enhanced mobile sidebar toggle function
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const body = document.body;
            
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
            
            // Prevent body scrolling when sidebar is open on mobile
            if (window.innerWidth <= 768) {
                if (sidebar.classList.contains('show')) {
                    body.style.overflow = 'hidden';
                } else {
                    body.style.overflow = '';
                }
            }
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
            const body = document.body;
            
            if (window.innerWidth > 768) {
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
                body.style.overflow = '';
            }
        });

        // Reset sidebar state on page load (fix for mobile navigation issue)
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const body = document.body;
            
            if (window.innerWidth <= 768) {
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
                body.style.overflow = '';
            }
            
            // Auto-dismiss alerts after 5 seconds
            setTimeout(() => {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(alert => {
                    if (alert.querySelector('.btn-close')) {
                        alert.style.transition = 'opacity 0.5s';
                        alert.style.opacity = '0';
                        setTimeout(() => alert.remove(), 500);
                    }
                });
            }, 5000);
        });

        // Submenu toggle function
        function toggleSubmenu(element) {
            const parentLi = element.parentElement;
            parentLi.classList.toggle('open');
        }

        // Password visibility toggle
        function togglePasswordVisibility(inputId, button) {
            const input = document.getElementById(inputId);
            const icon = button.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fas fa-eye-slash';
            } else {
                input.type = 'password';
                icon.className = 'fas fa-eye';
            }
        }

        // Enhanced password confirmation validation
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            const currentPassword = document.getElementById('currentPassword').value;
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            
            if (!currentPassword.trim()) {
                e.preventDefault();
                showAlert('Password saat ini harus diisi', 'warning');
                return;
            }
            
            if (newPassword.length < 6) {
                e.preventDefault();
                showAlert('Password baru harus minimal 6 karakter', 'warning');
                return;
            }
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                showAlert('Password baru dan konfirmasi password tidak cocok', 'warning');
                return;
            }

            // Set loading state
            setButtonLoading('passwordSubmitBtn', true);
        });

        // Real-time password confirmation check
        document.getElementById('confirmPassword').addEventListener('input', function() {
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = this.value;
            const errorDiv = document.getElementById('passwordMatchError');
            
            if (confirmPassword && newPassword !== confirmPassword) {
                this.setCustomValidity('Password tidak cocok');
                this.classList.add('is-invalid');
                errorDiv.textContent = 'Password tidak cocok';
            } else {
                this.setCustomValidity('');
                this.classList.remove('is-invalid');
                errorDiv.textContent = '';
            }
        });

        // Enhanced form submission with loading states
        function setButtonLoading(buttonId, loading) {
            const button = document.getElementById(buttonId);
            if (!button) return;
            
            if (loading) {
                button.classList.add('btn-loading');
                button.disabled = true;
                const originalText = button.innerHTML;
                button.setAttribute('data-original-text', originalText);
                button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
            } else {
                button.classList.remove('btn-loading');
                button.disabled = false;
                const originalText = button.getAttribute('data-original-text');
                if (originalText) {
                    button.innerHTML = originalText;
                }
            }
        }

        // Add loading states to all forms
        const forms = ['profileForm', 'passwordForm', 'systemForm'];
        forms.forEach(formId => {
            const form = document.getElementById(formId);
            if (form) {
                form.addEventListener('submit', function() {
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        setButtonLoading(submitBtn.id, true);
                    }
                });
            }
        });

        // Confirmation dialog for dangerous actions
        function confirmAction(button, actionName) {
            if (confirm(`Yakin ingin ${actionName}? Tindakan ini tidak dapat dibatalkan.`)) {
                // Set loading state
                const originalContent = button.innerHTML;
                button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
                button.disabled = true;
                
                // Submit the form
                const form = button.closest('form');
                if (form) {
                    form.submit();
                } else {
                    // Restore button if no form found
                    setTimeout(() => {
                        button.innerHTML = originalContent;
                        button.disabled = false;
                    }, 1000);
                }
            }
        }

        // Show alert function
        function showAlert(message, type = 'info') {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
            alertDiv.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            const container = document.querySelector('.content-wrapper');
            const firstChild = container.firstElementChild;
            container.insertBefore(alertDiv, firstChild);
            
            // Auto dismiss after 5 seconds
            setTimeout(() => {
                alertDiv.style.transition = 'opacity 0.5s';
                alertDiv.style.opacity = '0';
                setTimeout(() => {
                    if (alertDiv.parentNode) {
                        alertDiv.parentNode.removeChild(alertDiv);
                    }
                }, 500);
            }, 5000);
        }

                // Keyboard shortcuts
                document.addEventListener('keydown', function(e) {
                    // Escape key to close sidebar on mobile
                    if (e.key === 'Escape' && window.innerWidth <= 768) {
                        const sidebar = document.getElementById('sidebar');
                        if (sidebar.classList.contains('show')) {
                            toggleSidebar();
                        }
                    }
                });
            </script>
        </body>
</html>
