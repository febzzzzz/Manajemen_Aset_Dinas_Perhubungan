<?php
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../includes/return_alerts.php';
require_once '../includes/notifications.php';
require_once '../includes/logo_functions.php';
requireUser();

// Get current user's data
$stmt_user = $pdo->prepare("SELECT u.*, p.* FROM users u LEFT JOIN pegawai p ON u.pegawai_id = p.id WHERE u.id = ?");
$stmt_user->execute([$_SESSION['user_id']]);
$user_data = $stmt_user->fetch();

if (!$user_data) {
    die("Error: Data user tidak ditemukan.");
}

// Handle success message from session (after redirect)
$success = null;
if (isset($_SESSION['success_message'])) {
    $success = $_SESSION['success_message'];
    unset($_SESSION['success_message']); // Clear the message
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        try {
            switch ($_POST['action']) {
                case 'update_profile':
                    // Update pegawai data
                    if ($user_data['pegawai_id']) {
                        $stmt = $pdo->prepare("UPDATE pegawai SET nama=?, jabatan=?, unit_kerja=?, telepon=?, email=? WHERE id=?");
                        $stmt->execute([
                            $_POST['nama'],
                            $_POST['jabatan'],
                            $_POST['unit_kerja'],
                            $_POST['telepon'],
                            $_POST['email'],
                            $user_data['pegawai_id']
                        ]);
                    }
                    
                    // Update users table
                    $stmt = $pdo->prepare("UPDATE users SET nama=? WHERE id=?");
                    $stmt->execute([$_POST['nama'], $_SESSION['user_id']]);
                    
                    // Update session
                    $_SESSION['nama'] = $_POST['nama'];
                    
                    // Set success message in session for redirect
                    $_SESSION['success_message'] = "Profil berhasil diperbarui!";
                    
                    // Redirect to prevent form resubmission and lag
                    header("Location: profil.php");
                    exit();
                    break;
                    
                case 'change_password':
                    // Verify current password
                    if (password_verify($_POST['current_password'], $user_data['password'])) {
                        if ($_POST['new_password'] === $_POST['confirm_password']) {
                            $new_password_hash = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
                            
                            $stmt = $pdo->prepare("UPDATE users SET password=? WHERE id=?");
                            $stmt->execute([$new_password_hash, $_SESSION['user_id']]);
                            
                            // Set success message in session for redirect
                            $_SESSION['success_message'] = "Password berhasil diubah!";
                            
                            // Redirect to prevent form resubmission and lag
                            header("Location: profil.php");
                            exit();
                        } else {
                            $error = "Password baru dan konfirmasi password tidak cocok!";
                        }
                    } else {
                        $error = "Password saat ini salah!";
                    }
                    break;
            }
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Get user statistics
$stmt_stats = $pdo->prepare("
    SELECT 
        COUNT(*) as total_peminjaman,
        COUNT(CASE WHEN status = 'dipinjam' THEN 1 END) as aktif,
        COUNT(CASE WHEN status = 'dikembalikan' THEN 1 END) as selesai,
        COUNT(CASE WHEN DATE_FORMAT(tanggal_pinjam, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m') THEN 1 END) as bulan_ini
    FROM peminjaman 
    WHERE pegawai_id = ?
");
$stmt_stats->execute([$user_data['pegawai_id']]);
$stats = $stmt_stats->fetch();

// Get recent activities
$stmt_recent = $pdo->prepare("
    SELECT p.*, ak.merk_type, ak.no_polisi, ak.jenis_kendaraan
    FROM peminjaman p
    JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id
    WHERE p.pegawai_id = ?
    ORDER BY p.created_at DESC
    LIMIT 5
");
$stmt_recent->execute([$user_data['pegawai_id']]);
$recent_activities = $stmt_recent->fetchAll();

// Get return alerts for this user
$return_alerts = getReturnAlerts($pdo, $_SESSION['user_id']);

// Get unread notifications for this user
$unread_notifications = getUnreadNotifications($pdo, $_SESSION['user_id']);

// Initialize notification variables for consistency
$notification_count = 0;
$user_notifications = [];

// Get user's notifications for notification bell
if ($user_data['pegawai_id']) {
    try {
        $stmt_notifications = $pdo->prepare("
            SELECT p.*, 
                   ak.merk_type, ak.no_polisi,
                   CASE 
                       WHEN p.approval_status = 'approved' THEN 'Peminjaman Anda telah disetujui'
                       WHEN p.approval_status = 'rejected' THEN 'Peminjaman Anda ditolak'
                       WHEN p.status = 'dikembalikan' THEN 'Kendaraan telah dikembalikan'
                       ELSE 'Status peminjaman berubah'
                   END as notification_message,
                   p.updated_at as notification_time
            FROM peminjaman p 
            LEFT JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id 
            WHERE p.pegawai_id = ? 
            AND (p.approval_status IN ('approved', 'rejected') OR p.status = 'dikembalikan')
            AND p.updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ORDER BY p.updated_at DESC
            LIMIT 10
        ");
        $stmt_notifications->execute([$user_data['pegawai_id']]);
        $user_notifications = $stmt_notifications->fetchAll();
        $notification_count = count($user_notifications);
    } catch (Exception $e) {
        $user_notifications = [];
        $notification_count = 0;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - Manajemen Aset Dishub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?php includeLogoCss(); ?>
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 250px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px 0;
            transition: all 0.3s;
            z-index: 1000;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar-header {
            padding: 0 20px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-menu li {
            margin: 5px 0;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
            border-radius: 0 25px 25px 0;
            margin-right: 15px;
        }

        .sidebar-menu a:hover {
            background: rgba(255,255,255,0.1);
            transform: translateX(5px);
            color: white;
        }

        .sidebar-menu a.active {
            background: rgba(255,255,255,0.2);
            border-left: 4px solid #fff;
        }

        .sidebar-menu i {
            width: 20px;
            margin-right: 15px;
            text-align: center;
        }

        .main-content {
            margin-left: 250px;
            transition: all 0.3s;
            min-height: 100vh;
            background: #f8f9fa;
        }

        .top-navbar {
            background: white;
            padding: 15px 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .content-wrapper {
            padding: 20px;
        }

        /* SweetAlert2 Custom Styles */
        .swal2-custom-popup {
            border-radius: 20px !important;
            font-family: inherit !important;
        }
        
        .swal2-custom-confirm {
            border-radius: 25px !important;
            padding: 10px 30px !important;
            font-weight: 500 !important;
        }
        
        .swal2-custom-cancel {
            border-radius: 25px !important;
            padding: 10px 30px !important;
            font-weight: 500 !important;
        }
        
        /* Notification popup special styling */
        .notification-popup {
            animation: slideInDown 0.5s ease-out !important;
        }
        
        .notification-popup .swal2-header {
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 20px;
        }
        
        @keyframes slideInDown {
            from {
                transform: translate3d(0, -100%, 0);
                visibility: visible;
            }
            to {
                transform: translate3d(0, 0, 0);
            }
        }        .profile-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            padding: 2rem;
            color: white;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            margin: 0 auto 1rem;
            border: 4px solid rgba(255,255,255,0.3);
        }

        .stats-card {
            transition: all 0.3s ease;
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .form-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .section-title {
            border-bottom: 2px solid #f8f9fa;
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
        }

        .activity-item {
            padding: 1rem;
            border-left: 4px solid #e9ecef;
            margin-bottom: 1rem;
            background: #f8f9fa;
            border-radius: 0 10px 10px 0;
            transition: all 0.3s;
        }

        .activity-item:hover {
            border-left-color: #667eea;
            background: #e7f3ff;
        }

        .activity-item.dipinjam {
            border-left-color: #ffc107;
        }

        .activity-item.dikembalikan {
            border-left-color: #28a745;
        }

        .toggle-btn {
            display: none;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 10px 15px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .toggle-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            color: white;
        }

        .sidebar-mobile-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }

        @media (max-width: 768px) {
            .toggle-btn {
                display: block;
            }

            .sidebar {
                transform: translateX(-100%);
                width: 280px;
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .sidebar-mobile-overlay.active {
                display: block;
            }
            
            .main-content {
                margin-left: 0;
            }

            .content-wrapper {
                padding: 20px;
            }

            .top-navbar {
                padding: 15px 20px;
            }
            
            .profile-card {
                text-align: center;
            }
        }

        @media (max-width: 576px) {
            .content-wrapper {
                padding: 15px;
            }

            .top-navbar {
                padding: 10px 15px;
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }

            .toggle-btn {
                padding: 8px 12px;
            }
        }

        .return-reminder-alert {
            border-left: 4px solid #ffc107;
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            animation: pulse 2s infinite;
        }

        .overdue-alert {
            border-left: 4px solid #fd7e14;
            background: linear-gradient(135deg, #fff3e0 0%, #ffe0b3 100%);
            border: 1px solid #fd7e14;
            color: #d84315;
            animation: gentle-pulse 3s ease-in-out infinite;
        }
        
        .return-reminder-alert {
            border-left: 4px solid #ffc107;
            background: linear-gradient(135deg, #fff8e1 0%, #ffecb3 100%);
            border: 1px solid #ffc107;
            color: #e65100;
        }

        @keyframes gentle-pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.01); opacity: 0.95; }
        }

        /* Custom alert styling to make it less intrusive */
        .alert {
            border-radius: 15px !important;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1) !important;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #fff3e0 0%, #ffe0b3 100%) !important;
            border: 1px solid #fd7e14 !important;
            color: #d84315 !important;
        }
        
        .alert-warning {
            background: linear-gradient(135deg, #fff8e1 0%, #ffecb3 100%) !important;
            border: 1px solid #ffc107 !important;
            color: #e65100 !important;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.02); }
            100% { transform: scale(1); }
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-2px); }
            20%, 40%, 60%, 80% { transform: translateX(2px); }
        }

        /* SweetAlert2 Custom Animations */
        @keyframes bounceIn {
            0% {
                opacity: 0;
                transform: scale(0.3) translate3d(0, 0, 0);
            }
            50% {
                opacity: 1;
                transform: scale(1.05);
            }
            70% {
                transform: scale(0.9);
            }
            100% {
                opacity: 1;
                transform: scale(1) translate3d(0, 0, 0);
            }
        }

        @keyframes shakeX {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-10px); }
            20%, 40%, 60%, 80% { transform: translateX(10px); }
        }

        .animated {
            animation-duration: 0.6s;
            animation-fill-mode: both;
        }

        .bounceIn {
            animation-name: bounceIn;
        }

        .shakeX {
            animation-name: shakeX;
        }

        /* Custom SweetAlert2 Styling */
        .swal2-popup {
            border-radius: 15px !important;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2) !important;
        }

        .swal2-icon.swal2-success {
            border-color: #28a745 !important;
            color: #28a745 !important;
        }

        .swal2-icon.swal2-error {
            border-color: #dc3545 !important;
            color: #dc3545 !important;
        }

        .swal2-title {
            color: #333 !important;
            font-weight: 600 !important;
        }

        .swal2-content {
            color: #666 !important;
        }

        /* Success popup special styling */
        .swal2-title-success {
            background: linear-gradient(45deg, #28a745, #20c997) !important;
            -webkit-background-clip: text !important;
            -webkit-text-fill-color: transparent !important;
            background-clip: text !important;
            font-size: 1.8rem !important;
            font-weight: 700 !important;
        }

        /* Button hover effects */
        .swal2-confirm:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4) !important;
        }

        /* Progress bar styling */
        .swal2-timer-progress-bar {
            background: linear-gradient(90deg, #28a745, #20c997) !important;
        }

        /* Success icon pulse animation */
        .swal2-icon.swal2-success .swal2-success-ring {
            animation: successRingPulse 0.75s ease-in-out !important;
        }

        @keyframes successRingPulse {
            0% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.1); opacity: 0.8; }
            100% { transform: scale(1); opacity: 1; }
        }

        /* Notification Icon Styling */
        .notification-icon {
            position: relative;
            cursor: pointer;
            padding: 12px;
            border-radius: 12px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            color: #64748b;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
        }

        .notification-icon:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .notification-icon .notification-badge {
            position: absolute;
            top: -6px;
            right: -6px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 600;
            border: 2px solid white;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.4);
            animation: subtlePulse 3s ease-in-out infinite;
        }

        @keyframes subtlePulse {
            0%, 100% { 
                transform: scale(1);
                box-shadow: 0 2px 8px rgba(102, 126, 234, 0.4);
            }
            50% { 
                transform: scale(1.05);
                box-shadow: 0 4px 12px rgba(102, 126, 234, 0.6);
            }
        }

        /* Notification Card Styling - Konsisten dengan halaman lain */
        .notification-card {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 16px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            transition: all 0.2s ease;
        }

        .notification-card:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
            transform: translateY(-1px);
        }

        .notification-status-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
            flex-shrink: 0;
        }

        .notification-content {
            flex: 1;
            text-align: left;
        }

        .notification-title {
            font-weight: 600;
            color: #1e293b;
            font-size: 14px;
            margin-bottom: 4px;
            line-height: 1.4;
        }

        .notification-vehicle {
            color: #64748b;
            font-size: 13px;
            margin-bottom: 4px;
        }

        .notification-time {
            color: #94a3b8;
            font-size: 12px;
            font-weight: 500;
        }

        .notifications-container {
            max-height: 400px;
            overflow-y: auto;
        }

        /* Elegant popup styling - Konsisten dengan halaman lain */
        .elegant-popup {
            border: none !important;
            border-radius: 20px !important;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1) !important;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif !important;
        }

        .elegant-button {
            border-radius: 8px;
            padding: 10px 24px;
            font-weight: 600;
        }

        /* Konsistensi style nama user dropdown seperti dashboard */
        .user-info .dropdown-toggle {
            color: #333 !important;
            font-weight: 500;
            background: none !important;
            border: none !important;
            font-size: 1rem;
        }

        /* User Info Styling */
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: #667eea;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <?php displayUserSidebarHeader(); ?>
        
        <ul class="sidebar-menu">
            <li>
                <a href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="pinjam_kendaraan.php">
                    <i class="fas fa-plus-circle"></i>
                    <span>Pinjam Kendaraan</span>
                </a>
            </li>
            <li>
                <a href="riwayat_peminjaman.php">
                    <i class="fas fa-history"></i>
                    <span>Riwayat Peminjaman</span>
                </a>
            </li>
            <li>
                <a href="profil.php" class="active">
                    <i class="fas fa-user-circle"></i>
                    <span>Profil</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Mobile Overlay -->
    <div class="sidebar-mobile-overlay" onclick="toggleSidebar()"></div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navbar -->
        <div class="top-navbar">
            <div class="d-flex align-items-center">
                <button class="toggle-btn me-3" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <span class="h5 mb-0">Profil Saya</span>
            </div>
            <div class="d-flex align-items-center">
                <!-- Notification Bell Icon -->
                <div class="notification-icon me-3" onclick="showNotifications()">
                    <i class="fas fa-bell position-relative"></i>
                    <?php if ($notification_count > 0): ?>
                        <span class="notification-badge"><?= $notification_count ?></span>
                    <?php endif; ?>
                </div>
                
                <div class="user-info">
                    <div class="user-avatar">
                        <?= substr($_SESSION['nama'], 0, 1) ?>
                    </div>
                    <div class="dropdown">
                        <button class="btn btn-link dropdown-toggle text-decoration-none" type="button" data-bs-toggle="dropdown">
                            <?= $_SESSION['nama'] ?>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profil.php">
                                <i class="fas fa-user me-2"></i>Profil
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div class="content-wrapper">
            <!-- Return Alerts -->
            <?= displayReturnAlerts($return_alerts) ?>
            
            <!-- Alert Messages akan ditampilkan dengan SweetAlert2 -->
            <?php if (isset($success)): ?>
                <!-- Custom Success Modal -->
                <div class="modal fade" id="successModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
                            <!-- Success Animation Background -->
                            <div class="modal-body text-center p-5" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; position: relative;">
                                <!-- Animated Success Icon -->
                                <div class="success-checkmark mb-4">
                                    <div class="check-icon">
                                        <span class="icon-line line-tip"></span>
                                        <span class="icon-line line-long"></span>
                                        <div class="icon-circle"></div>
                                        <div class="icon-fix"></div>
                                    </div>
                                </div>
                                
                                <!-- Success Content -->
                                <h3 class="mb-3" style="font-weight: 600; color: white;">🎉 Berhasil!</h3>
                                <p class="mb-4" style="font-size: 1.1rem; opacity: 0.95;">
                                    <?= htmlspecialchars($success) ?>
                                </p>
                                
                                <!-- Action Button -->
                                <button type="button" class="btn btn-light btn-lg px-4 py-2" 
                                        data-bs-dismiss="modal" 
                                        style="border-radius: 25px; font-weight: 500; box-shadow: 0 4px 15px rgba(0,0,0,0.2);">
                                    <i class="fas fa-check me-2"></i>Selesai
                                </button>
                                
                                <!-- Floating Particles -->
                                <div class="floating-particles">
                                    <div class="particle"></div>
                                    <div class="particle"></div>
                                    <div class="particle"></div>
                                    <div class="particle"></div>
                                    <div class="particle"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Custom CSS Animations -->
                <style>
                    /* Success Checkmark Animation */
                    .success-checkmark {
                        width: 80px;
                        height: 80px;
                        position: relative;
                        margin: 0 auto;
                    }
                    
                    .success-checkmark .check-icon {
                        width: 80px;
                        height: 80px;
                        position: relative;
                        border-radius: 50%;
                        box-sizing: content-box;
                        border: 4px solid #4CAF50;
                        background: #4CAF50;
                        animation: checkmark-bounce 0.6s ease-in-out;
                    }
                    
                    .success-checkmark .check-icon::before {
                        top: 3px;
                        left: -2px;
                        width: 30px;
                        transform-origin: 100% 50%;
                        border-radius: 100px 0 0 100px;
                    }
                    
                    .success-checkmark .check-icon::after {
                        top: 0;
                        left: 30px;
                        width: 60px;
                        transform-origin: 0 50%;
                        border-radius: 0 100px 100px 0;
                        animation: checkmark-unfold 0.6s 0.1s ease-in-out both;
                    }
                    
                    .success-checkmark .check-icon::before,
                    .success-checkmark .check-icon::after {
                        content: '';
                        height: 100px;
                        position: absolute;
                        background: #4CAF50;
                        transform: rotate(-45deg);
                    }
                    
                    .success-checkmark .icon-line {
                        height: 5px;
                        background-color: #fff;
                        display: block;
                        border-radius: 2px;
                        position: absolute;
                        z-index: 10;
                    }
                    
                    .success-checkmark .icon-line.line-tip {
                        top: 46px;
                        left: 14px;
                        width: 25px;
                        transform: rotate(45deg);
                        animation: checkmark-tip 0.75s 0.36s ease-in-out both;
                    }
                    
                    .success-checkmark .icon-line.line-long {
                        top: 38px;
                        right: 8px;
                        width: 47px;
                        transform: rotate(-45deg);
                        animation: checkmark-long 0.75s 0.65s ease-in-out both;
                    }
                    
                    /* Floating Particles */
                    .floating-particles {
                        position: absolute;
                        top: 0;
                        left: 0;
                        width: 100%;
                        height: 100%;
                        overflow: hidden;
                        z-index: 1;
                    }
                    
                    .particle {
                        position: absolute;
                        background: rgba(255, 255, 255, 0.8);
                        border-radius: 50%;
                        animation: float 3s infinite ease-in-out;
                    }
                    
                    .particle:nth-child(1) {
                        width: 6px;
                        height: 6px;
                        top: 20%;
                        left: 20%;
                        animation-delay: 0s;
                    }
                    
                    .particle:nth-child(2) {
                        width: 8px;
                        height: 8px;
                        top: 40%;
                        left: 80%;
                        animation-delay: 0.5s;
                    }
                    
                    .particle:nth-child(3) {
                        width: 4px;
                        height: 4px;
                        top: 60%;
                        left: 10%;
                        animation-delay: 1s;
                    }
                    
                    .particle:nth-child(4) {
                        width: 7px;
                        height: 7px;
                        top: 80%;
                        left: 70%;
                        animation-delay: 1.5s;
                    }
                    
                    .particle:nth-child(5) {
                        width: 5px;
                        height: 5px;
                        top: 30%;
                        left: 50%;
                        animation-delay: 2s;
                    }
                    
                    /* Keyframe Animations */
                    @keyframes checkmark-bounce {
                        0%, 20%, 53%, 80%, 100% {
                            transform: scale3d(1, 1, 1);
                        }
                        40%, 43% {
                            transform: scale3d(1.32, 0.68, 1);
                        }
                        70% {
                            transform: scale3d(0.68, 1.32, 1);
                        }
                        90% {
                            transform: scale3d(1.25, 0.75, 1);
                        }
                    }
                    
                    @keyframes checkmark-unfold {
                        0% {
                            transform: rotate(-45deg) scale(0);
                        }
                        100% {
                            transform: rotate(-45deg) scale(1);
                        }
                    }
                    
                    @keyframes checkmark-tip {
                        0% {
                            width: 0;
                            left: 1px;
                            top: 19px;
                        }
                        54% {
                            width: 0;
                            left: 1px;
                            top: 19px;
                        }
                        70% {
                            width: 50px;
                            left: -8px;
                            top: 37px;
                        }
                        84% {
                            width: 17px;
                            left: 21px;
                            top: 48px;
                        }
                        100% {
                            width: 25px;
                            left: 14px;
                            top: 45px;
                        }
                    }
                    
                    @keyframes checkmark-long {
                        0% {
                            width: 0;
                            right: 46px;
                            top: 54px;
                        }
                        65% {
                            width: 0;
                            right: 46px;
                            top: 54px;
                        }
                        84% {
                            width: 55px;
                            right: 0px;
                            top: 35px;
                        }
                        100% {
                            width: 47px;
                            right: 8px;
                            top: 38px;
                        }
                    }
                    
                    @keyframes float {
                        0%, 100% {
                            transform: translateY(0px) rotate(0deg);
                            opacity: 1;
                        }
                        50% {
                            transform: translateY(-20px) rotate(180deg);
                            opacity: 0.7;
                        }
                    }
                    
                    /* Modal entrance animation */
                    .modal.fade .modal-dialog {
                        transform: scale(0.8) rotateY(20deg);
                        transition: all 0.3s ease-in-out;
                    }
                    
                    .modal.show .modal-dialog {
                        transform: scale(1) rotateY(0deg);
                    }
                    
                    /* Ensure success modal button is clickable */
                    #successModal button[data-bs-dismiss="modal"] {
                        pointer-events: auto !important;
                        cursor: pointer !important;
                        z-index: 10000 !important;
                        position: relative !important;
                    }
                    
                    #successModal button[data-bs-dismiss="modal"]:hover {
                        transform: translateY(-2px) !important;
                        box-shadow: 0 6px 20px rgba(0,0,0,0.3) !important;
                    }
                    
                    #successModal button[data-bs-dismiss="modal"]:active {
                        transform: translateY(0) !important;
                    }
                </style>

                <script>
                    // Show modal immediately with proper button handling
                    document.addEventListener('DOMContentLoaded', function() {
                        var successModal = new bootstrap.Modal(document.getElementById('successModal'));
                        successModal.show();
                        
                        // Make sure button is clickable
                        const selesaiBtn = document.querySelector('#successModal button[data-bs-dismiss="modal"]');
                        if (selesaiBtn) {
                            // Remove any existing listeners and add new one
                            selesaiBtn.onclick = function(e) {
                                e.preventDefault();
                                e.stopPropagation();
                                successModal.hide();
                            };
                            
                            // Ensure button is clickable
                            selesaiBtn.style.pointerEvents = 'auto';
                            selesaiBtn.style.cursor = 'pointer';
                            selesaiBtn.style.zIndex = '10000';
                        }
                        
                        // Alternative: Allow clicking anywhere on modal to close
                        document.getElementById('successModal').onclick = function(e) {
                            if (e.target === this || e.target.closest('.modal-content') === null) {
                                successModal.hide();
                            }
                        };
                        
                        // Alternative: ESC key to close
                        document.addEventListener('keydown', function(e) {
                            if (e.key === 'Escape' && successModal._isShown) {
                                successModal.hide();
                            }
                        });
                        
                        // Auto hide after 5 seconds (increased time)
                        setTimeout(function() {
                            successModal.hide();
                        }, 5000);
                    });
                </script>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'Oops...',
                            text: '<?= addslashes($error) ?>',
                            showConfirmButton: true,
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#dc3545',
                            customClass: {
                                popup: 'animated shakeX'
                            }
                        });
                    });
                </script>
            <?php endif; ?>

            <!-- Profile Header -->
            <div class="profile-card">
                <div class="row align-items-center">
                    <div class="col-md-3 text-center">
                        <div class="profile-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                    </div>
                    <div class="col-md-9">
                        <h2 class="mb-2"><?= htmlspecialchars($user_data['nama']) ?></h2>
                        <p class="mb-1 opacity-75">
                            <i class="fas fa-id-badge me-2"></i>
                            <?= htmlspecialchars($user_data['nip'] ?? 'NIP tidak tersedia') ?>
                        </p>
                        <p class="mb-1 opacity-75">
                            <i class="fas fa-briefcase me-2"></i>
                            <?= htmlspecialchars($user_data['jabatan'] ?? 'Jabatan tidak tersedia') ?>
                        </p>
                        <p class="mb-1 opacity-75">
                            <i class="fas fa-building me-2"></i>
                            <?= htmlspecialchars($user_data['unit_kerja'] ?? 'Unit kerja tidak tersedia') ?>
                        </p>
                        <p class="mb-0 opacity-75">
                            <i class="fas fa-user-tag me-2"></i>
                            NIP: <strong><?= htmlspecialchars($user_data['nip']) ?></strong>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Statistics -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="card stats-card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1"><?= $stats['total_peminjaman'] ?? 0 ?></h3>
                                    <p class="mb-0 opacity-75">Total Peminjaman</p>
                                </div>
                                <div>
                                    <i class="fas fa-chart-bar fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="card stats-card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1"><?= $stats['aktif'] ?? 0 ?></h3>
                                    <p class="mb-0 opacity-75">Sedang Dipinjam</p>
                                </div>
                                <div>
                                    <i class="fas fa-clock fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="card stats-card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1"><?= $stats['selesai'] ?? 0 ?></h3>
                                    <p class="mb-0 opacity-75">Sudah Dikembalikan</p>
                                </div>
                                <div>
                                    <i class="fas fa-check-circle fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="card stats-card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1"><?= $stats['bulan_ini'] ?? 0 ?></h3>
                                    <p class="mb-0 opacity-75">Bulan Ini</p>
                                </div>
                                <div>
                                    <i class="fas fa-calendar fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Profile Form -->
                <div class="col-lg-8">
                    <div class="form-section">
                        <div class="section-title">
                            <h4><i class="fas fa-user-edit me-2"></i>Edit Profil</h4>
                            <p class="text-muted mb-0">Perbarui informasi profil Anda</p>
                        </div>

                        <form method="POST" id="profileForm">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">NIP</label>
                                        <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($user_data['nip'] ?? '') ?>" readonly>
                                        <div class="form-text">NIP tidak dapat diubah</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Nama Lengkap *</label>
                                        <input type="text" class="form-control" name="nama" value="<?= htmlspecialchars($user_data['nama']) ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Jabatan *</label>
                                        <input type="text" class="form-control" name="jabatan" value="<?= htmlspecialchars($user_data['jabatan'] ?? '') ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Unit Kerja *</label>
                                        <input type="text" class="form-control" name="unit_kerja" value="<?= htmlspecialchars($user_data['unit_kerja'] ?? '') ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Telepon</label>
                                        <input type="text" class="form-control" name="telepon" value="<?= htmlspecialchars($user_data['telepon'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($user_data['email'] ?? '') ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Simpan Perubahan
                                </button>
                                <button type="button" id="resetProfileBtn" class="btn btn-secondary">
                                    <i class="fas fa-undo me-2"></i>Reset
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Change Password -->
                    <div class="form-section">
                        <div class="section-title">
                            <h4><i class="fas fa-key me-2"></i>Ganti Password</h4>
                            <p class="text-muted mb-0">Ubah password login Anda</p>
                        </div>

                        <form method="POST" id="passwordForm">
                            <input type="hidden" name="action" value="change_password">
                            
                            <div class="mb-3">
                                <label class="form-label">Password Saat Ini *</label>
                                <input type="password" class="form-control" name="current_password" required>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Password Baru *</label>
                                        <input type="password" class="form-control" name="new_password" id="newPassword" required>
                                        <div class="form-text">Minimal 6 karakter</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Konfirmasi Password Baru *</label>
                                        <input type="password" class="form-control" name="confirm_password" id="confirmPassword" required>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-key me-2"></i>Ganti Password
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Recent Activities -->
                <div class="col-lg-4">
                    <div class="form-section">
                        <div class="section-title">
                            <h4><i class="fas fa-history me-2"></i>Aktivitas Terbaru</h4>
                            <p class="text-muted mb-0">5 peminjaman terakhir</p>
                        </div>

                        <?php if (count($recent_activities) > 0): ?>
                            <?php foreach ($recent_activities as $activity): ?>
                                <div class="activity-item <?= $activity['status'] ?>">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <strong class="text-primary">
                                            <i class="fas fa-<?= $activity['jenis_kendaraan'] == 'mobil' ? 'car' : 'motorcycle' ?> me-1"></i>
                                            <?= htmlspecialchars($activity['merk_type']) ?>
                                        </strong>
                                        <span class="badge bg-<?= $activity['status'] == 'dipinjam' ? 'warning' : 'success' ?>">
                                            <?= ucfirst($activity['status']) ?>
                                        </span>
                                    </div>
                                    <p class="mb-1">
                                        <small class="text-muted">
                                            <i class="fas fa-map-marker-alt me-1"></i>
                                            <?= htmlspecialchars($activity['tujuan']) ?>
                                        </small>
                                    </p>
                                    <p class="mb-0">
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i>
                                            <?= date('d/m/Y H:i', strtotime($activity['tanggal_pinjam'])) ?>
                                        </small>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                            
                            <div class="text-center mt-3">
                                <a href="riwayat_peminjaman.php" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye me-1"></i>Lihat Semua
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-history fa-2x text-muted mb-2"></i>
                                <p class="text-muted">Belum ada aktivitas</p>
                                <a href="pinjam_kendaraan.php" class="btn btn-sm btn-primary">
                                    <i class="fas fa-plus me-1"></i>Mulai Peminjaman
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Account Info -->
                    <div class="form-section">
                        <div class="section-title">
                            <h4><i class="fas fa-info-circle me-2"></i>Info Akun</h4>
                        </div>

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">NIP:</span>
                            <strong><?= htmlspecialchars($user_data['nip']) ?></strong>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Role:</span>
                            <span class="badge bg-info"><?= ucfirst($user_data['role']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Akun dibuat:</span>
                            <small><?= date('d/m/Y', strtotime($user_data['created_at'])) ?></small>
                        </div>
                        <div class="d-flex justify-content-between py-2">
                            <span class="text-muted">Terakhir update:</span>
                            <small><?= date('d/m/Y H:i', strtotime($user_data['updated_at'])) ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        // Toggle sidebar function for mobile
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const overlay = document.querySelector('.sidebar-mobile-overlay');
            
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            const sidebar = document.querySelector('.sidebar');
            const toggleBtn = document.querySelector('.toggle-btn');
            const overlay = document.querySelector('.sidebar-mobile-overlay');
            
            if (window.innerWidth <= 768 && 
                !sidebar.contains(e.target) && 
                !toggleBtn.contains(e.target) && 
                sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            }
        });

        // Simple and reliable confirmation using SweetAlert2
        function showConfirmationModal(title, message, icon, onConfirm, onCancel = null) {
            Swal.fire({
                title: title,
                text: message,
                icon: icon === 'question' ? 'question' : 'warning',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-check"></i> Ya, Lanjutkan',
                cancelButtonText: '<i class="fas fa-times"></i> Batal',
                background: '#fff',
                customClass: {
                    popup: 'swal2-custom-popup',
                    confirmButton: 'swal2-custom-confirm',
                    cancelButton: 'swal2-custom-cancel'
                },
                allowOutsideClick: false,
                allowEscapeKey: false,
                focusConfirm: true
            }).then((result) => {
                if (result.isConfirmed) {
                    if (onConfirm) onConfirm();
                } else {
                    if (onCancel) onCancel();
                }
            });
        }

        // Function untuk menampilkan notifikasi
        function showNotifications() {
            const notifications = <?= json_encode($user_notifications) ?>;
            
            if (notifications.length === 0) {
                Swal.fire({
                    title: '',
                    html: `
                        <div class="elegant-popup">
                            <div class="elegant-icon">
                                <div style="width: 60px; height: 60px; background: #6c757d; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px; color: white; font-size: 24px;">
                                    <i class="fas fa-bell-slash"></i>
                                </div>
                            </div>
                            <p style="color: #64748b; font-size: 15px; margin: 0;">Tidak ada notifikasi baru dalam 7 hari terakhir</p>
                        </div>
                    `,
                    confirmButtonText: 'Tutup',
                    confirmButtonColor: '#667eea',
                    customClass: {
                        popup: 'elegant-popup',
                        confirmButton: 'elegant-button'
                    }
                });
                return;
            }

            let notificationHtml = `
                <div class="elegant-popup">
                    <div class="elegant-icon">
                        <div style="width: 60px; height: 60px; background: #667eea; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px; color: white; font-size: 24px;">
                            <i class="fas fa-bell"></i>
                        </div>
                    </div>
                    
                    <h6 style="color: #2c3e50; font-weight: 600; margin-bottom: 20px; font-size: 16px;">
                        ${notifications.length} Notifikasi Terbaru
                    </h6>
                    
                    <div class="notifications-container">
            `;
            
            notifications.forEach(function(notif, index) {
                const vehicleInfo = `${notif.merk_type || 'N/A'}`;
                const timeString = new Date(notif.notification_time || notif.updated_at).toLocaleDateString('id-ID', {
                    day: 'numeric',
                    month: 'short',
                    hour: '2-digit',
                    minute: '2-digit'
                });
                
                let statusColor = '#667eea';
                let statusIcon = 'fa-info-circle';
                
                if (notif.approval_status === 'approved') {
                    statusColor = '#28a745';
                    statusIcon = 'fa-check-circle';
                } else if (notif.approval_status === 'rejected') {
                    statusColor = '#dc3545';
                    statusIcon = 'fa-times-circle';
                } else if (notif.status === 'dikembalikan') {
                    statusColor = '#17a2b8';
                    statusIcon = 'fa-undo';
                }
                
                notificationHtml += `
                    <div class="notification-card" style="margin-bottom: ${index === notifications.length - 1 ? '0' : '12px'};">
                        <div class="notification-status-icon" style="background: ${statusColor};">
                            <i class="fas ${statusIcon}"></i>
                        </div>
                        <div class="notification-content">
                            <div class="notification-title">${notif.notification_message}</div>
                            <div class="notification-vehicle">${vehicleInfo} • ${notif.no_polisi || 'N/A'}</div>
                            <div class="notification-time">${timeString}</div>
                        </div>
                    </div>
                `;
            });
            
            notificationHtml += `
                    </div>
                </div>
            `;
            
            Swal.fire({
                title: '',
                html: notificationHtml,
                showCancelButton: false,
                confirmButtonText: 'Tutup',
                confirmButtonColor: '#667eea',
                customClass: {
                    popup: 'elegant-popup',
                    confirmButton: 'elegant-button'
                },
                width: '500px'
            });
        }

        // Simple and reliable form submission handling
        document.addEventListener('DOMContentLoaded', function() {
            // Profile form handler
            const profileForm = document.getElementById('profileForm');
            if (profileForm) {
                // Remove any existing listeners
                profileForm.replaceWith(profileForm.cloneNode(true));
                const newProfileForm = document.getElementById('profileForm');
                
                newProfileForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    showConfirmationModal(
                        'Konfirmasi Perubahan',
                        'Apakah Anda yakin ingin menyimpan perubahan profil?',
                        'question',
                        function() {
                            // Create a new form element to submit
                            const form = document.createElement('form');
                            form.method = 'POST';
                            form.action = '';
                            
                            // Copy all form data
                            const formData = new FormData(newProfileForm);
                            for (let [key, value] of formData.entries()) {
                                const input = document.createElement('input');
                                input.type = 'hidden';
                                input.name = key;
                                input.value = value;
                                form.appendChild(input);
                            }
                            
                            document.body.appendChild(form);
                            form.submit();
                        }
                    );
                });
            }
            
            // Password form handler
            const passwordForm = document.getElementById('passwordForm');
            if (passwordForm) {
                // Remove any existing listeners
                passwordForm.replaceWith(passwordForm.cloneNode(true));
                const newPasswordForm = document.getElementById('passwordForm');
                
                newPasswordForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    // Validate password
                    const newPassword = this.querySelector('#newPassword').value;
                    const confirmPassword = this.querySelector('#confirmPassword').value;
                    
                    if (newPassword.length < 6) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Password baru harus minimal 6 karakter'
                        });
                        return;
                    }
                    
                    if (newPassword !== confirmPassword) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Password baru dan konfirmasi password tidak cocok'
                        });
                        return;
                    }
                    
                    showConfirmationModal(
                        'Konfirmasi Password',
                        'Apakah Anda yakin ingin mengubah password?',
                        'warning',
                        function() {
                            // Create a new form element to submit
                            const form = document.createElement('form');
                            form.method = 'POST';
                            form.action = '';
                            
                            // Copy all form data
                            const formData = new FormData(newPasswordForm);
                            for (let [key, value] of formData.entries()) {
                                const input = document.createElement('input');
                                input.type = 'hidden';
                                input.name = key;
                                input.value = value;
                                form.appendChild(input);
                            }
                            
                            document.body.appendChild(form);
                            form.submit();
                        }
                    );
                });
                
                // Password confirmation validation
                const confirmPasswordInput = newPasswordForm.querySelector('#confirmPassword');
                const newPasswordInput = newPasswordForm.querySelector('#newPassword');
                
                if (confirmPasswordInput && newPasswordInput) {
                    confirmPasswordInput.addEventListener('input', function() {
                        if (newPasswordInput.value !== this.value) {
                            this.setCustomValidity('Password tidak cocok');
                        } else {
                            this.setCustomValidity('');
                        }
                    });
                }
            }
            
            // Handle reset button with confirmation
            const resetBtn = document.getElementById('resetProfileBtn');
            if (resetBtn) {
                resetBtn.addEventListener('click', function() {
                    showConfirmationModal(
                        'Konfirmasi Reset',
                        'Apakah Anda yakin ingin mereset semua data dalam form? Semua perubahan yang belum disimpan akan hilang.',
                        'warning',
                        function() {
                            // Reset the form
                            const profileForm = document.getElementById('profileForm');
                            if (profileForm) {
                                profileForm.reset();
                                
                                // Show success message with back button
                                Swal.fire({
                                    icon: 'success',
                                    title: '✅ Berhasil Reset!',
                                    text: 'Form profil telah berhasil direset ke kondisi awal.',
                                    showConfirmButton: true,
                                    confirmButtonText: '<i class="fas fa-arrow-left"></i> Back',
                                    confirmButtonColor: '#6c757d',
                                    allowOutsideClick: false,
                                    allowEscapeKey: false,
                                    customClass: {
                                        popup: 'swal2-custom-popup',
                                        confirmButton: 'swal2-custom-confirm'
                                    }
                                });
                            }
                        }
                    );
                });
            }
            
            // Notification System - Show approval notifications
            <?php if (!empty($unread_notifications)): ?>
                showApprovalNotifications();
            <?php endif; ?>
        });
        
        // Function to show approval notifications
        function showApprovalNotifications() {
            fetch('api/notifications.php?action=get_unread')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.notifications.length > 0) {
                        showNotificationQueue(data.notifications, 0);
                    }
                })
                .catch(error => {
                    console.error('Error fetching notifications:', error);
                });
        }
        
        // Function to show notifications one by one
        function showNotificationQueue(notifications, index) {
            if (index >= notifications.length) {
                return;
            }
            
            const notification = notifications[index];
            const vehicle_info = notification.merk_type ? 
                `${notification.merk_type} (${notification.no_polisi})` : 
                'Kendaraan';
            
            Swal.fire({
                icon: 'success',
                title: notification.title,
                html: `
                    <div class="text-start">
                        <p><strong>Kendaraan:</strong> ${vehicle_info}</p>
                        <p><strong>Tanggal Pinjam:</strong> ${formatDate(notification.tanggal_pinjam)}</p>
                        ${notification.tanggal_kembali ? `<p><strong>Tanggal Kembali:</strong> ${formatDate(notification.tanggal_kembali)}</p>` : ''}
                        <hr>
                        <p class="text-muted">${notification.message}</p>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: index < notifications.length - 1 ? '<i class="fas fa-arrow-right"></i> Selanjutnya' : '<i class="fas fa-check"></i> Selesai',
                cancelButtonText: '<i class="fas fa-times"></i> Tutup Semua',
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                allowOutsideClick: false,
                allowEscapeKey: false,
                customClass: {
                    popup: 'swal2-custom-popup notification-popup',
                    confirmButton: 'swal2-custom-confirm',
                    cancelButton: 'swal2-custom-cancel'
                },
                didOpen: () => {
                    // Add some custom styling for notification popup
                    const popup = Swal.getPopup();
                    popup.style.borderTop = '5px solid #28a745';
                }
            }).then((result) => {
                // Mark current notification as read
                markNotificationAsRead(notification.id);
                
                if (result.isConfirmed) {
                    // Show next notification
                    showNotificationQueue(notifications, index + 1);
                } else {
                    // Mark all remaining notifications as read if user cancels
                    markAllNotificationsAsRead();
                }
            });
        }
        
        // Function to mark notification as read
        function markNotificationAsRead(notificationId) {
            fetch('api/notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=mark_read&notification_id=${notificationId}`
            });
        }
        
        // Function to mark all notifications as read
        function markAllNotificationsAsRead() {
            fetch('api/notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=mark_all_read'
            });
        }
        
        // Helper function to format date
        function formatDate(dateString) {
            if (!dateString) return '-';
            const date = new Date(dateString);
            return date.toLocaleDateString('id-ID', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }
    </script>   
</body>
</html>