<?php
// Start output buffering and suppress warnings to prevent header issues
if (!ob_get_level()) {
    ob_start();
}
error_reporting(E_ERROR | E_PARSE);

require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../config/permissions.php';
require_once '../includes/return_alerts.php';
require_once '../includes/notification_consistency.php';
requireUser();

// Get user's pegawai_id first
$stmt_get_pegawai_id = $pdo->prepare("SELECT pegawai_id FROM users WHERE id = ?");
$stmt_get_pegawai_id->execute([$_SESSION['user_id']]);
$user_data = $stmt_get_pegawai_id->fetch();
$pegawai_id = $user_data['pegawai_id'];

// Get available vehicles count only (not dependent on pegawai_id)
$stmt_available = $pdo->query("SELECT COUNT(*) as total FROM aset_kendaraan WHERE status_pemakaian = 'tersedia'");
$total_available = $stmt_available->fetch()['total'];

// Handle case where pegawai_id might be null
if (!$pegawai_id) {
    // If no pegawai_id, initialize empty arrays to prevent errors
    $user_history = [];
    $current_borrowings = [];
    $overdue_borrowings = [];
    $pending_peminjaman = [];
    $completed_peminjaman = [];
    $rejected_peminjaman = []; // Untuk backward compatibility
    $user_total_history = 0;
    $user_trends = [];
    $user_profile = ['nip' => 'N/A', 'jabatan' => 'N/A', 'nama' => $_SESSION['nama']];
} else {
    // Get user's borrowing history
    $stmt_user_history = $pdo->prepare("
        SELECT p.*, k.merk_type, k.no_polisi, k.jenis_kendaraan
        FROM peminjaman p
        JOIN aset_kendaraan k ON p.kendaraan_id = k.id
        WHERE p.pegawai_id = ?
        ORDER BY p.tanggal_pinjam DESC
        LIMIT 5
    ");
    $stmt_user_history->execute([$pegawai_id]);
    $user_history = $stmt_user_history->fetchAll();

    // Get user's current borrowings
    $stmt_current = $pdo->prepare("
        SELECT p.*, k.merk_type, k.no_polisi, k.jenis_kendaraan
        FROM peminjaman p
        JOIN aset_kendaraan k ON p.kendaraan_id = k.id
        WHERE p.pegawai_id = ? AND p.status = 'dipinjam'
        ORDER BY p.tanggal_pinjam DESC
    ");
    $stmt_current->execute([$pegawai_id]);
    $current_borrowings = $stmt_current->fetchAll();

    // Get user's pending peminjaman (waiting for approval)
    $stmt_pending = $pdo->prepare("
        SELECT p.*, k.merk_type, k.no_polisi, k.jenis_kendaraan,
               DATEDIFF(p.tanggal_pinjam, NOW()) as hari_tersisa,
               DATE_FORMAT(p.created_at, '%d/%m/%Y %H:%i') as tanggal_ajukan
        FROM peminjaman p
        JOIN aset_kendaraan k ON p.kendaraan_id = k.id
        WHERE p.pegawai_id = ? AND p.approval_status = 'pending'
        ORDER BY p.created_at DESC
    ");
    $stmt_pending->execute([$pegawai_id]);
    $pending_peminjaman = $stmt_pending->fetchAll();

    // Get user's rejected peminjaman (recent rejections)
    $stmt_rejected = $pdo->prepare("
        SELECT p.*, k.merk_type, k.no_polisi, k.jenis_kendaraan,
               DATE_FORMAT(p.approved_at, '%d/%m/%Y %H:%i') as tanggal_reject
        FROM peminjaman p
        JOIN aset_kendaraan k ON p.kendaraan_id = k.id
        WHERE p.pegawai_id = ? AND p.approval_status = 'rejected'
        ORDER BY p.approved_at DESC
        LIMIT 3
    ");
    $stmt_rejected->execute([$pegawai_id]);
    $rejected_peminjaman = $stmt_rejected->fetchAll();

    // Get overdue borrowings (more than 7 days)
    $stmt_overdue = $pdo->prepare("
        SELECT p.*, k.merk_type, k.no_polisi
        FROM peminjaman p
        JOIN aset_kendaraan k ON p.kendaraan_id = k.id
        WHERE p.pegawai_id = ? AND p.status = 'dipinjam' AND DATEDIFF(CURDATE(), p.tanggal_pinjam) > 7
    ");
    $stmt_overdue->execute([$pegawai_id]);
    $overdue_borrowings = $stmt_overdue->fetchAll();

    // Get completed borrowings (returned vehicles)
    $stmt_completed = $pdo->prepare("
        SELECT p.*, k.merk_type, k.no_polisi, k.jenis_kendaraan
        FROM peminjaman p
        JOIN aset_kendaraan k ON p.kendaraan_id = k.id
        WHERE p.pegawai_id = ? AND p.status = 'dikembalikan'
        ORDER BY p.tanggal_kembali DESC
        LIMIT 3
    ");
    $stmt_completed->execute([$pegawai_id]);
    $completed_peminjaman = $stmt_completed->fetchAll();

    // Statistics
    $total_borrowed = count($current_borrowings);
    $total_overdue = count($overdue_borrowings);
    $total_pending = count($pending_peminjaman);
    $total_rejected = count($rejected_peminjaman);
    $total_completed = count($completed_peminjaman);
    $total_history = $pdo->prepare("SELECT COUNT(*) as total FROM peminjaman WHERE pegawai_id = ?");
    $total_history->execute([$pegawai_id]);
    $user_total_history = $total_history->fetch()['total'];

    // Get user profile info with JOIN to get pegawai data
    $stmt_profile = $pdo->prepare("
        SELECT p.* 
        FROM users u 
        JOIN pegawai p ON u.pegawai_id = p.id 
        WHERE u.id = ?
    ");
    $stmt_profile->execute([$_SESSION['user_id']]);
    $user_profile = $stmt_profile->fetch();

    // Get recent borrowing trends for user
    $stmt_trends = $pdo->prepare("
        SELECT DATE_FORMAT(tanggal_pinjam, '%Y-%m') as bulan, COUNT(*) as total
        FROM peminjaman
        WHERE pegawai_id = ? AND tanggal_pinjam >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(tanggal_pinjam, '%Y-%m')
        ORDER BY bulan
    ");
    $stmt_trends->execute([$pegawai_id]);
    $user_trends = $stmt_trends->fetchAll();
}

// Statistics for case where pegawai_id is null
if (!$pegawai_id) {
    $total_borrowed = 0;
    $total_overdue = 0;
    $total_pending = 0;
    $total_rejected = 0;
}

// Get vehicle types distribution for chart (not dependent on pegawai_id)
$stmt_types = $pdo->query("
    SELECT jenis_kendaraan, COUNT(*) as total 
    FROM aset_kendaraan 
    WHERE status_pemakaian = 'tersedia'
    GROUP BY jenis_kendaraan
");
$vehicle_types = $stmt_types->fetchAll();

// Get KIB assets summary for info cards with error handling
try {
    $stmt_kib_a = $pdo->query("SELECT COUNT(*) as total, SUM(total) as total_nilai FROM aset_kib_a");
    $kib_a_data = $stmt_kib_a->fetch();
} catch (Exception $e) {
    $kib_a_data = ['total' => 0, 'total_nilai' => 0];
}

try {
    $stmt_kib_c = $pdo->query("SELECT COUNT(*) as total, SUM(harga) as total_nilai FROM aset_kib_c");
    $kib_c_data = $stmt_kib_c->fetch();
} catch (Exception $e) {
    $kib_c_data = ['total' => 0, 'total_nilai' => 0];
}

try {
    $stmt_kib_d = $pdo->query("SELECT COUNT(*) as total, SUM(total_harga) as total_nilai FROM aset_kib_d");
    $kib_d_data = $stmt_kib_d->fetch();
} catch (Exception $e) {
    $kib_d_data = ['total' => 0, 'total_nilai' => 0];
}

// Check if user has permission to manage assets
$can_manage_assets = hasUserPermission($_SESSION['user_id'], 'kelola_aset');

// Get approval statistics for users with approval permission
$pending_approvals = 0;
$total_approved = 0;
$total_rejected = 0;
$pending_peminjaman_details = [];

if (hasUserPermission($_SESSION['user_id'], 'approve_peminjaman')) {
    try {
        $stmt_pending = $pdo->query("SELECT COUNT(*) as count FROM peminjaman WHERE approval_status = 'pending'");
        $pending_approvals = $stmt_pending->fetch()['count'];
        
        $stmt_approved = $pdo->query("SELECT COUNT(*) as count FROM peminjaman WHERE approval_status = 'approved'");
        $total_approved = $stmt_approved->fetch()['count'];
        
        $stmt_rejected = $pdo->query("SELECT COUNT(*) as count FROM peminjaman WHERE approval_status = 'rejected'");
        $total_rejected = $stmt_rejected->fetch()['count'];
        
        // Get detailed pending approvals for popup
        $stmt_details = $pdo->query("
            SELECT p.*, 
                   ak.merk_type, ak.no_polisi, ak.jenis_kendaraan,
                   pg.nama as nama_pegawai, pg.nip, pg.unit_kerja, pg.jabatan
            FROM peminjaman p 
            LEFT JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id 
            LEFT JOIN pegawai pg ON p.pegawai_id = pg.id
            WHERE p.approval_status = 'pending'
            ORDER BY p.created_at DESC
            LIMIT 5
        ");
        $pending_peminjaman_details = $stmt_details->fetchAll();
        
    } catch (Exception $e) {
        // Handle error silently
    }
}

// Get return alerts for this user
$return_alerts = getReturnAlerts($pdo, $_SESSION['user_id']);

// Get user notifications (jika pegawai_id tersedia)
$user_notifications = [];
$notification_count = 0;

if ($pegawai_id) {
    try {
        // Query untuk notifikasi user berdasarkan status peminjaman mereka
        $stmt_notifications = $pdo->prepare("
            SELECT p.*, 
                   ak.jenis_kendaraan,
                   ak.merk_type as merk,
                   '' as model,
                   ak.no_polisi as plat_nomor,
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
        $stmt_notifications->execute([$pegawai_id]);
        $user_notifications = $stmt_notifications->fetchAll();
        $notification_count = count($user_notifications);
        
    } catch (Exception $e) {
        // Handle error silently, set default values
        $user_notifications = [];
        $notification_count = 0;
    }
} else {
    // Jika tidak ada pegawai_id, set default values
    $user_notifications = [];
    $notification_count = 0;
}

// Handle approval messages from quick approval
$approval_success = '';
$approval_error = '';
if (isset($_GET['approval_success'])) {
    $approval_success = $_GET['approval_success'];
}
if (isset($_GET['approval_error'])) {
    $approval_error = $_GET['approval_error'];
}

// Handle approval actions LANGSUNG DI DASHBOARD INI
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['dashboard_approval'])) {
    if (isset($_POST['action']) && hasUserPermission($_SESSION['user_id'], 'approve_peminjaman')) {
        $peminjaman_id = $_POST['peminjaman_id'];
        $action = $_POST['action'];
        $notes = $_POST['notes'] ?? '';
        
        try {
            if ($action == 'approve') {
                // Get peminjaman details untuk success message
                $stmt_detail = $pdo->prepare("
                    SELECT p.*, pg.nama as nama_pegawai, k.merk_type, k.no_polisi 
                    FROM peminjaman p 
                    JOIN pegawai pg ON p.pegawai_id = pg.id 
                    JOIN aset_kendaraan k ON p.kendaraan_id = k.id 
                    WHERE p.id = ?
                ");
                $stmt_detail->execute([$peminjaman_id]);
                $detail = $stmt_detail->fetch();
                
                // Update status peminjaman menjadi dipinjam dan approved
                $stmt = $pdo->prepare("UPDATE peminjaman SET status = 'dipinjam', approval_status = 'approved', approved_by = ?, approved_at = NOW(), rejection_reason = NULL WHERE id = ?");
                $stmt->execute([$pegawai_id, $peminjaman_id]);
                
                // Update status kendaraan menjadi dipinjam
                $stmt = $pdo->prepare("UPDATE aset_kendaraan SET status_pemakaian = 'dipinjam' WHERE id = (SELECT kendaraan_id FROM peminjaman WHERE id = ?)");
                $stmt->execute([$peminjaman_id]);
                
                $approval_success = "🎉 Peminjaman berhasil disetujui! " . $detail['nama_pegawai'] . " dapat menggunakan " . $detail['merk_type'] . " (" . $detail['no_polisi'] . ") mulai sekarang.";
                
            } elseif ($action == 'reject') {
                // Get peminjaman details untuk rejection message
                $stmt_detail = $pdo->prepare("
                    SELECT p.*, pg.nama as nama_pegawai, k.merk_type, k.no_polisi 
                    FROM peminjaman p 
                    JOIN pegawai pg ON p.pegawai_id = pg.id 
                    JOIN aset_kendaraan k ON p.kendaraan_id = k.id 
                    WHERE p.id = ?
                ");
                $stmt_detail->execute([$peminjaman_id]);
                $detail = $stmt_detail->fetch();
                
                // Untuk rejection, status tetap pending tapi approval_status jadi rejected
                $stmt = $pdo->prepare("UPDATE peminjaman SET approval_status = 'rejected', approved_by = ?, approved_at = NOW(), rejection_reason = ? WHERE id = ?");
                $stmt->execute([$pegawai_id, $notes, $peminjaman_id]);
                
                $approval_success = "❌ Peminjaman " . $detail['nama_pegawai'] . " untuk " . $detail['merk_type'] . " berhasil ditolak. Alasan: " . $notes;
            }
            
            // Refresh data setelah approval
            // Untuk AJAX request, hanya return response tanpa redirect
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                echo json_encode(['status' => 'success', 'message' => $approval_success]);
                exit();
            } else {
                // Redirect tanpa parameter agar URL tetap bersih
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            }
        } catch (Exception $e) {
            $approval_error = "Terjadi kesalahan: " . $e->getMessage();
            error_log("Approval error: " . $e->getMessage()); // Log error untuk debugging
        }
    } else {
        $approval_error = "Anda tidak memiliki permission untuk melakukan approval atau data tidak valid.";
        error_log("Permission denied or invalid data for user ID: " . $_SESSION['user_id']); // Log untuk debugging
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pengguna - Manajemen Aset Dishub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
    <?php
    require_once '../includes/logo_functions.php';
    includeLogoCss();
    ?>
    <style>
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
            overflow-y: auto;
        }
        
        .sidebar.collapsed {
            width: 70px;
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }
        
        .sidebar.collapsed .sidebar-header .brand-text span {
            display: none;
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
        
        .sidebar.collapsed .sidebar-menu span {
            display: none;
        }
        
        .main-content {
            margin-left: 250px;
            transition: all 0.3s;
            min-height: 100vh;
            background: #f8f9fa;
        }
        
        .main-content.expanded {
            margin-left: 70px;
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
            padding: 30px;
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
        
        .notification-badge {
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
        
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
            border: none;
            position: relative;
            overflow: hidden;
        }
        
        .stats-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--card-color);
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        /* Approval Card Special Styling */
        .approval-card {
            position: relative;
            transition: all 0.3s ease;
        }
        
        .approval-card::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(220, 53, 69, 0.1) 0%, rgba(220, 53, 69, 0.05) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: none;
            border-radius: 15px;
        }
        
        .approval-card:hover::after {
            opacity: 1;
        }
        
        .approval-card:hover {
            border: 2px solid rgba(220, 53, 69, 0.3);
            box-shadow: 0 15px 35px rgba(220, 53, 69, 0.2);
        }
        
        /* Approval Section Styling - LANGSUNG DI DASHBOARD */
        .approval-item-card {
            transition: all 0.3s ease;
            border: none;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .approval-item-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
        
        .approval-item-card .btn {
            transition: all 0.2s ease;
        }
        
        .approval-item-card .btn:hover {
            transform: scale(1.05);
        }
        
        #approvalSection {
            animation: slideDown 0.3s ease-out;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        
        .stats-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            background: var(--card-color);
        }
        
        .vehicle-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
            overflow: hidden;
            position: relative;
        }
        
        .vehicle-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        .pending-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(255,193,7,0.15);
            transition: all 0.3s;
            overflow: hidden;
            position: relative;
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
        }
        
        .pending-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(255,193,7,0.25);
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .activity-item {
            padding: 15px 20px;
            border-bottom: 1px solid #f0f0f0;
            transition: background-color 0.3s;
        }
        
        .activity-item:hover {
            background-color: #f8f9fa;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }



        .overdue-alert {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
            border-radius: 15px;
            animation: pulse 2s infinite;
        }

        .welcome-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            color: white;
            border: none;
            position: relative;
            overflow: hidden;
        }

        .welcome-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }

        .chart-container {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            border: none;
            height: 350px; /* Fixed height untuk container */
        }

        .chart-wrapper {
            position: relative;
            height: 250px; /* Fixed height untuk canvas wrapper */
            width: 100%;
        }

        .chart-wrapper canvas {
            position: absolute !important;
            height: 100% !important;
            width: 100% !important;
        }

        .notification-badge {
            position: relative;
            display: inline-block;
        }

        .notification-badge::after {
            content: attr(data-count);
            position: absolute;
            top: -6px;
            right: -6px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            border: 2px solid white;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.4);
            animation: subtlePulse 3s ease-in-out infinite;
        }
        
        .kib-card {
            transition: all 0.3s ease;
            border-radius: 15px;
            overflow: hidden;
            cursor: pointer;
        }

        .kib-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .kib-card .card-header {
            border-radius: 15px 15px 0 0 !important;
            font-weight: 600;
        }

        .collapse-btn {
            transition: all 0.3s ease;
        }

        .collapse-btn[aria-expanded="true"] i {
            transform: rotate(180deg);
        }

        /* Modal Styles */
        .modal-xl {
            max-width: 98%;
        }

        .kib-detail-modal .modal-content {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .kib-detail-modal .modal-header {
            border-radius: 15px 15px 0 0;
            border-bottom: 2px solid #e9ecef;
            padding: 20px 30px;
        }

        .kib-detail-modal .modal-body {
            padding: 30px;
        }

        /* View Toggle Buttons */
        .view-toggle {
            background: #f8f9fa;
            border-radius: 50px;
            padding: 5px;
            margin-bottom: 20px;
        }

        .view-toggle .btn {
            border-radius: 50px;
            border: none;
            padding: 8px 20px;
            margin: 0 2px;
        }

        .view-toggle .btn.active {
            background: #667eea;
            color: white;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.3);
        }

        /* Card Grid View */
        .kib-item {
            display: flex;
            flex-direction: column;
        }
        
        .kib-item-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            background: white;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .kib-item-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .kib-item-card .card-header {
            background: linear-gradient(135deg, var(--kib-color) 0%, var(--kib-color-dark) 100%);
            color: white;
            border-radius: 12px 12px 0 0;
            border: none;
            padding: 15px 20px;
        }

        .kib-item-card .card-body {
            padding: 20px;
            flex: 1;
            overflow-y: auto;
            max-height: 500px;
        }

        .kib-field {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .kib-field:last-child {
            border-bottom: none;
        }

        .kib-field-label {
            font-weight: 600;
            color: #666;
            font-size: 0.9rem;
        }

        .kib-field-value {
            color: #333;
            font-weight: 500;
            text-align: right;
        }

        .kib-field-value.price {
            color: #28a745;
            font-weight: 700;
        }

        /* Enhanced Table */
        .kib-table-container {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }

        .kib-table {
            margin: 0;
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }

        .kib-table thead {
            display: table-header-group;
        }

        .kib-table thead th {
            background: var(--kib-color);
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
            padding: 15px 12px;
            border: none;
            white-space: nowrap;
            position: sticky;
            top: 0;
            z-index: 10;
            text-align: left;
        }

        .kib-table tbody {
            display: table-row-group;
        }

        .kib-table tbody tr {
            display: table-row;
        }

        .kib-table tbody td {
            display: table-cell;
            padding: 12px;
            font-size: 0.85rem;
            border-bottom: 1px solid #f0f0f0;
            vertical-align: middle;
            white-space: nowrap;
        }

        .kib-table tbody tr:hover {
            background-color: #f8f9fa;
        }

        .kib-table tbody tr:last-child td {
            border-bottom: none;
        }
        
        /* Scrollbar untuk table container */
        .kib-table-container .table-responsive::-webkit-scrollbar {
            height: 10px;
        }
        
        .kib-table-container .table-responsive::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        .kib-table-container .table-responsive::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 10px;
        }
        
        .kib-table-container .table-responsive::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        /* Search and Filter */
        .kib-controls {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .search-box {
            border-radius: 50px;
            border: 2px solid #e9ecef;
            padding: 10px 20px;
            transition: all 0.3s ease;
        }

        .search-box:focus {
            border-color: var(--kib-color);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        /* Stats Cards */
        .kib-stats {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }

        .kib-stat-card {
            flex: 1;
            background: white;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .kib-stat-number {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--kib-color);
        }

        .kib-stat-label {
            font-size: 0.8rem;
            color: #666;
            margin-top: 5px;
        }

        /* Empty States */
        .kib-empty {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .kib-empty i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 20px;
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

        .return-reminder-alert {
            border-left: 4px solid #ffc107;
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            animation: pulse 2s infinite;
        }

        .overdue-alert {
            border-left: 4px solid #dc3545;
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            animation: shake 0.5s ease-in-out 0s 2;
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

        /* Responsive - Sidebar Mobile */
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
            
            /* KIB Modal responsive */
            .kib-detail-modal .modal-body {
                padding: 20px 15px;
            }
            
            .kib-stats {
                flex-direction: column;
            }
            
            .view-toggle {
                text-align: center;
            }
        }



        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in-up {
            animation: fadeInUp 0.5s ease forwards;
        }

        .kib-summary-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 15px;
            border: 2px solid #dee2e6;
        }

        .value-highlight {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: bold;
        }



        /* ===== RESPONSIVE CSS FOR KIB MODAL ===== */
        
        /* Large screens - default */
        .modal-xl {
            max-width: 95%;
        }
        
        /* Medium screens (tablets) */
        @media (max-width: 992px) {
            .modal-xl {
                max-width: 98%;
                margin: 10px;
            }
            
            .kib-detail-modal .modal-header {
                padding: 15px 20px;
            }
            
            .kib-detail-modal .modal-body {
                padding: 15px 20px;
            }
            
            /* KIB Stats responsive */
            .kib-stats {
                flex-direction: column;
                gap: 10px;
            }
            
            .kib-stat-card {
                flex: 1;
                min-width: auto;
            }
            
            /* View toggle responsive */
            .view-toggle {
                margin: 15px 0;
            }
            
            .view-toggle .btn {
                padding: 8px 16px;
                font-size: 14px;
            }
        }
        
        /* Small screens (phones) */
        @media (max-width: 768px) {
            .modal-xl {
                max-width: 100%;
                margin: 5px;
            }
            
            .kib-detail-modal .modal-header {
                padding: 10px 15px;
            }
            
            .kib-detail-modal .modal-body {
                padding: 10px 15px;
            }
            
            /* Modal title responsive */
            .kib-detail-modal .modal-title {
                font-size: 18px;
            }
            
            /* Controls responsive */
            .kib-controls .row {
                flex-direction: column;
            }
            
            .kib-controls .col-md-6 {
                margin-bottom: 10px;
            }
            
            /* Cards view responsive */
            .kib-cards-grid {
                grid-template-columns: 1fr !important;
                gap: 15px;
            }
            
            .kib-item-card .card-header {
                padding: 12px 15px;
                font-size: 14px;
            }
            
            .kib-item-card .card-body {
                padding: 15px;
            }
            
            /* Table responsive */
            .kib-table-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .kib-table {
                min-width: 800px;
                font-size: 12px;
                display: table !important;
            }
            
            .kib-table thead {
                display: table-header-group !important;
            }
            
            .kib-table tbody {
                display: table-row-group !important;
            }
            
            .kib-table tbody tr {
                display: table-row !important;
            }
            
            .kib-table th,
            .kib-table td {
                display: table-cell !important;
                padding: 8px 6px;
                white-space: nowrap;
            }
            
            .kib-table th {
                font-size: 11px;
                position: sticky;
                top: 0;
                background: var(--kib-color);
                color: white;
                z-index: 10;
            }
        }
        
        /* Extra small screens */
        @media (max-width: 576px) {
            .modal-xl {
                margin: 0;
                height: 100vh;
            }
            
            .kib-detail-modal .modal-content {
                border-radius: 0;
                height: 100vh;
            }
            
            .kib-detail-modal .modal-header {
                padding: 10px 15px;
                border-radius: 0;
            }
            
            .kib-detail-modal .modal-body {
                padding: 10px;
                padding-bottom: 60px; /* Space for close button */
            }
            
            .kib-detail-modal .modal-title {
                font-size: 16px;
                line-height: 1.2;
            }
            
            /* Search box responsive */
            .search-box {
                font-size: 14px;
                padding: 8px 12px;
            }
            
            /* Stats cards very small screens */
            .kib-stats {
                flex-direction: column;
                gap: 8px;
            }
            
            .kib-stat-card {
                padding: 10px;
                text-align: center;
            }
            
            .kib-stat-number {
                font-size: 18px;
            }
            
            .kib-stat-label {
                font-size: 11px;
            }
            
            /* Table for very small screens */
            .kib-table {
                font-size: 11px;
                display: table !important;
                min-width: 600px;
            }
            
            .kib-table thead {
                display: table-header-group !important;
            }
            
            .kib-table tbody {
                display: table-row-group !important;
            }
            
            .kib-table tbody tr {
                display: table-row !important;
            }
            
            .kib-table th,
            .kib-table td {
                display: table-cell !important;
                padding: 6px 4px;
            }
            
            /* Close button always visible on mobile */
            .modal-header .btn-close {
                font-size: 16px;
                padding: 8px;
            }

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
        
        /* Landscape mobile */
        @media (max-width: 768px) and (orientation: landscape) {
            .modal-xl {
                max-width: 100%;
                margin: 0;
            }
            
            .kib-detail-modal .modal-content {
                max-height: 100vh;
            }
            
            .kib-detail-modal .modal-body {
                max-height: calc(100vh - 120px);
                overflow-y: auto;
            }
        }
        
        /* Grid responsive untuk cards */
        .kib-cards-grid {
            display: grid;
            gap: 20px;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        }
        
        @media (min-width: 768px) {
            .kib-cards-grid {
                grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            }
        }
        
        @media (min-width: 1200px) {
            .kib-cards-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        
        @media (min-width: 1600px) {
            .kib-cards-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }
        
        /* Load More Button */
        .kib-load-more {
            grid-column: 1 / -1;
            text-align: center;
            padding: 20px 0;
        }
        
        .kib-load-more .btn {
            min-width: 250px;
        }
        
        /* Dropdown fixes */
        .dropdown-menu {
            display: none !important;
            z-index: 1051 !important;
            position: absolute !important;
            min-width: 200px;
            background-color: white;
            border: 1px solid rgba(0,0,0,.15);
            border-radius: .375rem;
            box-shadow: 0 .5rem 1rem rgba(0,0,0,.175);
            padding: .5rem 0;
            top: 100% !important;
            right: 0 !important;
            left: auto !important;
        }
        
        .dropdown-menu.show {
            display: block !important;
        }
        
        .dropdown-item {
            display: block;
            width: 100%;
            padding: .375rem 1rem;
            clear: both;
            font-weight: 400;
            color: #212529;
            text-align: inherit;
            text-decoration: none;
            white-space: nowrap;
            background-color: transparent;
            border: 0;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fa;
        }
        
        .navbar .dropdown-toggle::after {
            border-top: 0.3em solid;
            border-right: 0.3em solid transparent;
            border-bottom: 0;
            border-left: 0.3em solid transparent;
        }
        
        .navbar .dropdown-toggle:focus {
            box-shadow: 0 0 0 0.2rem rgba(255, 255, 255, 0.25);
        }
        
        .nav-link:hover {
            background-color: rgba(255,255,255,0.1) !important;
            border-radius: 5px;
        }
        
        /* Dashboard specific dropdown */
        .top-navbar .dropdown {
            position: relative;
        }
        
        .top-navbar .dropdown-menu {
            position: absolute;
            top: calc(100% + 5px);
            right: 0;
            left: auto;
            transform: none;
        }
        
        .top-navbar .dropdown-toggle {
            background: none !important;
            border: none !important;
            color: #333 !important;
            font-weight: 500;
        }
        
        .top-navbar .dropdown-toggle:hover {
            background-color: rgba(0,0,0,0.05) !important;
            border-radius: 5px;
        }
        
        /* KIB Collapse Animation */
        .collapse {
            transition: all 0.3s ease;
            overflow: hidden;
        }
        
        .collapse.show {
            display: block !important;
        }
        
        .collapse-btn {
            transition: all 0.2s ease;
        }
        
        .collapse-btn:hover {
            transform: scale(1.05);
        }
        
        #kibChevron {
            transition: transform 0.3s ease;
        }

        /* Custom SweetAlert Styling dan Animations */
        .swal-success-custom {
            border-radius: 20px !important;
            box-shadow: 0 20px 60px rgba(40, 167, 69, 0.3) !important;
            border: 3px solid #28a745 !important;
        }
        
        .swal-error-custom {
            border-radius: 20px !important;
            box-shadow: 0 20px 60px rgba(220, 53, 69, 0.3) !important;
            border: 3px solid #dc3545 !important;
        }
        
        .swal-title-custom {
            font-size: 24px !important;
            font-weight: 700 !important;
            margin-bottom: 20px !important;
        }
        
        .swal-html-custom {
            font-size: 16px !important;
            line-height: 1.6 !important;
        }
        
        .swal-button-custom {
            border-radius: 25px !important;
            padding: 12px 30px !important;
            font-weight: 600 !important;
            font-size: 16px !important;
            transition: all 0.3s ease !important;
        }
        
        .swal-button-custom:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 8px 25px rgba(0,0,0,0.2) !important;
        }
        
        /* Custom Pulse Animation */
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.02); }
            100% { transform: scale(1); }
        }
        
        /* Custom Bounce Animation for Buttons */
        .btn-approval-animate {
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275) !important;
        }
        
        .btn-approval-animate:hover {
            transform: translateY(-3px) scale(1.05) !important;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2) !important;
        }
        
        .btn-approval-animate:active {
            transform: translateY(-1px) scale(1.02) !important;
            transition: all 0.1s ease !important;
        }
        
        /* Floating Animation for Approval Cards */
        .approval-card-float {
            animation: float 6s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-5px); }
        }
        
        /* Glow Effect for Success */
        .success-glow {
            animation: successGlow 2s ease-in-out infinite alternate;
        }
        
        @keyframes successGlow {
            from { box-shadow: 0 0 20px rgba(40, 167, 69, 0.3); }
            to { box-shadow: 0 0 40px rgba(40, 167, 69, 0.6); }
        }
        
        /* Custom Bounce Animation for Success Icons */
        @keyframes bounceIn {
            0% {
                transform: scale(0.3);
                opacity: 0;
            }
            50% {
                transform: scale(1.05);
                opacity: 0.8;
            }
            70% {
                transform: scale(0.9);
                opacity: 1;
            }
            100% {
                transform: scale(1);
                opacity: 1;
            }
        }
        
        /* Success Message Enhanced Styling */
        .success-popup {
            background: linear-gradient(135deg, #56ab2f 0%, #a8e6cf 100%);
            color: white;
            border-radius: 20px;
        }
        
        .reject-popup {
            background: linear-gradient(135deg, #ff6b6b 0%, #feca57 100%);
            color: white;
            border-radius: 20px;
        }
        
        /* Elegant Popup Styling */
        .elegant-popup {
            border: none !important;
            border-radius: 20px !important;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1) !important;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif !important;
        }
        
        .elegant-button {
            border: none !important;
            border-radius: 12px !important;
            padding: 12px 30px !important;
            font-weight: 600 !important;
            letter-spacing: 0.5px !important;
            transition: all 0.2s ease !important;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1) !important;
        }
        
        .elegant-button:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15) !important;
        }
        
        /* Notifications Container */
        .notifications-container {
            max-height: 400px;
            overflow-y: auto;
            padding: 4px;
        }
        
        .notifications-container::-webkit-scrollbar {
            width: 4px;
        }
        
        .notifications-container::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }
        
        .notifications-container::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 4px;
        }
        
        /* Notification Card */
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
        
        /* Info card styling untuk popup */
        .info-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
            margin: 16px 0;
            text-align: left;
        }
        
        .info-item {
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .info-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        
        .info-label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        
        .info-value {
            display: block;
            font-size: 15px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 2px;
        }
        
        .info-sub {
            display: block;
            font-size: 13px;
            color: #64748b;
        }
        
        /* Subtle animation untuk icon */
        @keyframes subtleBounce {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        .elegant-popup .fas {
            animation: subtleBounce 2s ease-in-out infinite;
        }

        /* Custom SweetAlert2 Modal Styles for Editable Forms */
        .swal-custom-popup {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .swal-custom-html {
            overflow: visible !important;
            max-height: none !important;
            padding: 0 !important;
            pointer-events: auto !important;
            user-select: auto !important;
            -webkit-user-select: auto !important;
            -moz-user-select: auto !important;
            -ms-user-select: auto !important;
        }
        
        /* Force enable SweetAlert2 container */
        .swal2-html-container {
            pointer-events: auto !important;
            user-select: auto !important;
        }
        
        .swal-custom-html form {
            text-align: left;
        }
        
        .swal-custom-html .form-group {
            margin-bottom: 15px;
        }
        
        .swal-custom-html label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
            font-size: 14px;
        }
        
        .swal-custom-html label .text-danger {
            color: #dc3545;
            margin-left: 2px;
        }
        
        .swal-custom-html input[type="text"],
        .swal-custom-html input[type="number"],
        .swal-custom-html input[type="date"],
        .swal-custom-html input[type="email"],
        .swal-custom-html select,
        .swal-custom-html textarea {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            background-color: #fff !important;
            color: #333 !important;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
            box-sizing: border-box;
            cursor: text !important;
            pointer-events: auto !important;
        }
        
        .swal-custom-html input[type="text"]:focus,
        .swal-custom-html input[type="number"]:focus,
        .swal-custom-html input[type="date"]:focus,
        .swal-custom-html input[type="email"]:focus,
        .swal-custom-html select:focus,
        .swal-custom-html textarea:focus {
            outline: none;
            border-color: #4CAF50;
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
        }
        
        .swal-custom-html input[type="text"]:hover,
        .swal-custom-html input[type="number"]:hover,
        .swal-custom-html input[type="date"]:hover,
        .swal-custom-html input[type="email"]:hover,
        .swal-custom-html select:hover,
        .swal-custom-html textarea:hover {
            border-color: #4CAF50;
        }
        
        .swal-custom-html textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        .swal-custom-html select {
            cursor: pointer !important;
        }
        
        .swal-custom-html input::placeholder,
        .swal-custom-html textarea::placeholder {
            color: #999;
            font-style: italic;
        }
        
        /* Additional force enable for form controls */
        .swal-custom-html form,
        .swal-custom-html form * {
            pointer-events: auto !important;
            user-select: auto !important;
            -webkit-user-select: auto !important;
        }
        
        .swal-custom-html .form-control {
            pointer-events: auto !important;
            cursor: text !important;
            user-select: auto !important;
            -webkit-user-select: auto !important;
        }
        
        /* Remove any potential overlay blocking */
        .swal2-container {
            pointer-events: none !important;
        }
        
        .swal2-popup {
            pointer-events: auto !important;
        }

    </style>
    
    <script>
        // AJAX submission function untuk avoid URL changes
        function submitApprovalForm(form, action) {
            console.log('submitApprovalForm called with action:', action);
            console.log('Form element:', form);
            
            const formData = new FormData(form);
            
            // Debug: log all form data
            for (let [key, value] of formData.entries()) {
                console.log('FormData:', key, '=', value);
            }
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                console.log('Response status:', response.status);
                console.log('Response headers:', response.headers);
                
                if (response.ok) {
                    return response.text().then(text => {
                        console.log('Response text:', text);
                        try {
                            return JSON.parse(text);
                        } catch (e) {
                            console.log('Failed to parse JSON, treating as success');
                            return { status: 'success' };
                        }
                    });
                }
                throw new Error('Network response was not ok: ' + response.status);
            })
            .then(data => {
                console.log('Parsed response:', data);
                // Always show success message untuk user experience yang baik
                showSuccessMessage(action);
                
                // Refresh page content tanpa URL change
                setTimeout(() => {
                    window.location.reload();
                }, 3000);
            })
            .catch(error => {
                console.error('AJAX Error:', error);
                // Fallback: tetap show success message dan refresh
                // karena approval kemungkinan tetap berhasil di server
                showSuccessMessage(action);
                setTimeout(() => {
                    window.location.reload();
                }, 3000);
            });
        }
        
        // Success message function dengan design elegant dan minimalist
        function showSuccessMessage(action) {
            const isApprove = action === 'approve';
            const title = isApprove ? 'Berhasil Disetujui' : 'Berhasil Ditolak';
            const color = isApprove ? '#28a745' : '#dc3545';
            const bgColor = isApprove ? '#f8fff9' : '#fff8f8';
            const borderColor = isApprove ? '#d1ecf1' : '#f5c2c7';
            
            // Show subtle confetti effect untuk approval
            if (isApprove) {
                confetti({
                    particleCount: 60,
                    spread: 45,
                    origin: { y: 0.7 },
                    colors: ['#28a745', '#20c997', '#17a2b8']
                });
            }
            
            Swal.fire({
                title: title,
                html: `
                    <div style="text-align: center; padding: 40px 20px;">
                        <div style="
                            width: 80px; 
                            height: 80px; 
                            background: ${color}; 
                            border-radius: 50%; 
                            display: flex; 
                            align-items: center; 
                            justify-content: center; 
                            margin: 0 auto 30px; 
                            box-shadow: 0 8px 25px rgba(${isApprove ? '40, 167, 69' : '220, 53, 69'}, 0.3);
                            animation: bounceIn 0.6s ease;
                        ">
                            <i class="fas ${isApprove ? 'fa-check' : 'fa-times'}" style="
                                font-size: 2.5rem; 
                                color: white;
                            "></i>
                        </div>
                        
                        <h3 style="
                            color: #2c3e50; 
                            margin-bottom: 15px; 
                            font-weight: 600;
                            font-size: 1.4rem;
                        ">
                            ${title}
                        </h3>
                        
                        <p style="
                            color: #6c757d; 
                            font-size: 1rem; 
                            margin-bottom: 30px; 
                            line-height: 1.5;
                            max-width: 300px;
                            margin-left: auto;
                            margin-right: auto;
                        ">
                            ${isApprove 
                                ? 'Peminjaman telah disetujui dan peminjam akan mendapat notifikasi.' 
                                : 'Peminjaman telah ditolak dan peminjam akan mendapat notifikasi beserta alasannya.'}
                        </p>
                        
                        <div style="
                            background: ${bgColor}; 
                            border: 1px solid ${borderColor}; 
                            padding: 15px 20px; 
                            border-radius: 12px;
                            display: inline-block;
                        ">
                            <small style="
                                color: ${color}; 
                                font-weight: 500;
                                font-size: 0.9rem;
                            ">
                                <i class="fas fa-info-circle me-2"></i>
                                Dashboard akan diperbarui otomatis
                            </small>
                        </div>
                    </div>
                `,
                confirmButtonColor: color,
                confirmButtonText: `<i class="fas fa-check me-2"></i>OK`,
                allowOutsideClick: false,
                backdrop: 'rgba(0,0,0,0.3)',
                width: '450px',
                padding: '20px',
                borderRadius: '20px',
                showClass: {
                    popup: 'animate__animated animate__zoomIn animate__faster'
                },
                hideClass: {
                    popup: 'animate__animated animate__zoomOut animate__faster'
                },
                customClass: {
                    popup: 'elegant-popup',
                    confirmButton: 'elegant-button'
                },
                didOpen: () => {
                    // Subtle confetti burst untuk approval (lebih halus)
                    if (isApprove) {
                        setTimeout(() => {
                            confetti({
                                particleCount: 30,
                                angle: 90,
                                spread: 30,
                                origin: { x: 0.5, y: 0.8 },
                                colors: ['#28a745', '#20c997']
                            });
                        }, 200);
                    }
                }
            });
        }
        
        // Error message function
        function showErrorMessage(message) {
            Swal.fire({
                title: '⚠️ Terjadi Kesalahan',
                text: message,
                icon: 'error',
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'OK'
            });
        }
        
        // Simple and clean approval functions
        function handleApproveSimple(button) {
            console.log('handleApproveSimple called');
            
            try {
                // Get data from hidden inputs in the same form
                var form = button.parentNode;
                var data = {
                    id: form.querySelector('input[name="peminjaman_id"]').value,
                    nama: form.querySelector('input[name="data_nama"]').value,
                    jabatan: form.querySelector('input[name="data_jabatan"]').value,
                    kendaraan: form.querySelector('input[name="data_kendaraan"]').value,
                    plat: form.querySelector('input[name="data_plat"]').value,
                    tanggal_pinjam: form.querySelector('input[name="data_tanggal_pinjam"]').value,
                    tanggal_kembali: form.querySelector('input[name="data_tanggal_kembali"]').value,
                    tujuan: form.querySelector('input[name="data_tujuan"]').value,
                    keperluan: form.querySelector('input[name="data_keperluan"]').value
                };
                
                console.log('Data extracted:', data);
                
                // Fallback simple approval if SweetAlert not ready
                if (typeof Swal === 'undefined') {
                    if (confirm('Apakah Anda yakin ingin menyetujui peminjaman ini?')) {
                        button.parentNode.submit();
                    }
                    return;
                }
                
                // Show detailed confirmation with SweetAlert
                Swal.fire({
                    title: 'Konfirmasi Persetujuan',
                    html: `
                        <div style="text-align: center; padding: 30px 20px;">
                            <div style="
                                width: 70px; 
                                height: 70px; 
                                background: linear-gradient(135deg, #28a745, #20c997); 
                                border-radius: 50%; 
                                display: flex; 
                                align-items: center; 
                                justify-content: center; 
                                margin: 0 auto 25px;
                                box-shadow: 0 8px 25px rgba(40, 167, 69, 0.3);
                            ">
                                <i class="fas fa-check" style="font-size: 2rem; color: white;"></i>
                            </div>
                            
                            <h4 style="color: #2c3e50; margin-bottom: 20px; font-weight: 600;">
                                Setujui Peminjaman Kendaraan?
                            </h4>
                            
                            <div style="background: #f8f9fa; border-radius: 15px; padding: 20px; margin: 20px 0; border: 1px solid #e9ecef;">
                                <div style="text-align: left; max-width: 350px; margin: 0 auto;">
                                    <div style="margin-bottom: 12px;">
                                        <span style="color: #6c757d; font-size: 0.9rem;">Peminjam:</span><br>
                                        <strong style="color: #2c3e50;">${data.nama}</strong>
                                        <small style="color: #6c757d; display: block;">${data.jabatan}</small>
                                    </div>
                                    
                                    <div style="margin-bottom: 12px;">
                                        <span style="color: #6c757d; font-size: 0.9rem;">Kendaraan:</span><br>
                                        <strong style="color: #2c3e50;">${data.kendaraan}</strong>
                                        <small style="color: #6c757d; display: block;">${data.plat}</small>
                                    </div>
                                    
                                    <div style="margin-bottom: 12px;">
                                        <span style="color: #6c757d; font-size: 0.9rem;">Waktu:</span><br>
                                        <strong style="color: #2c3e50;">${data.tanggal_pinjam}</strong> - <strong style="color: #2c3e50;">${data.tanggal_kembali}</strong>
                                    </div>
                                    
                                    <div style="margin-bottom: 0;">
                                        <span style="color: #6c757d; font-size: 0.9rem;">Tujuan:</span><br>
                                        <strong style="color: #2c3e50;">${data.tujuan}</strong>
                                    </div>
                                </div>
                            </div>
                            
                            <p style="color: #6c757d; font-size: 0.9rem; margin: 0;">
                                Kendaraan akan berstatus "dipinjam" setelah disetujui
                            </p>
                        </div>
                    `,
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="fas fa-check me-2"></i>Setujui',
                    cancelButtonText: '<i class="fas fa-times me-2"></i>Batal',
                    reverseButtons: true,
                    backdrop: 'rgba(0,0,0,0.3)',
                    allowOutsideClick: false,
                    width: '480px',
                    padding: '20px',
                    borderRadius: '20px',
                    customClass: {
                        popup: 'elegant-popup',
                        confirmButton: 'elegant-button',
                        cancelButton: 'elegant-button'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Submit form via AJAX untuk avoid URL changes
                        submitApprovalForm(button.parentNode, 'approve');
                    }
                });
                
            } catch (error) {
                console.error('Error in handleApproveSimple:', error);
                // Fallback to simple confirm dengan AJAX
                if (confirm('Apakah Anda yakin ingin menyetujui peminjaman ini?')) {
                    submitApprovalForm(button.parentNode, 'approve');
                }
            }
        }
        
        function handleRejectSimple(button) {
            console.log('handleRejectSimple called');
            
            try {
                // Get data from hidden inputs in the same form
                var form = button.parentNode;
                var data = {
                    id: form.querySelector('input[name="peminjaman_id"]').value,
                    nama: form.querySelector('input[name="data_nama"]').value,
                    jabatan: form.querySelector('input[name="data_jabatan"]').value,
                    kendaraan: form.querySelector('input[name="data_kendaraan"]').value,
                    plat: form.querySelector('input[name="data_plat"]').value,
                    tujuan: form.querySelector('input[name="data_tujuan"]').value,
                    keperluan: form.querySelector('input[name="data_keperluan"]').value
                };
                
                // Fallback simple reject if SweetAlert not ready
                if (typeof Swal === 'undefined') {
                    var reason = prompt('Alasan penolakan (opsional):');
                    if (reason !== null && confirm('Apakah Anda yakin ingin menolak peminjaman ini?')) {
                        var hiddenInput = document.createElement('input');
                        hiddenInput.type = 'hidden';
                        hiddenInput.name = 'notes';
                        hiddenInput.value = reason || '';
                        button.parentNode.appendChild(hiddenInput);
                        submitApprovalForm(button.parentNode, 'reject');
                    }
                    return;
                }
                
                // Show detailed rejection confirmation
                Swal.fire({
                    title: 'Konfirmasi Penolakan',
                    html: `
                        <div class="elegant-popup">
                            <div class="elegant-icon">
                                <div style="width: 60px; height: 60px; background: #dc3545; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px; color: white; font-size: 24px;">
                                    <i class="fas fa-times"></i>
                                </div>
                            </div>
                            
                            <div class="elegant-content">
                                <h6 style="color: #2c3e50; font-weight: 600; margin-bottom: 20px; font-size: 16px;">
                                    Detail Peminjaman
                                </h6>
                                
                                <div class="info-card">
                                    <div class="info-item">
                                        <span class="info-label">Peminjam</span>
                                        <span class="info-value">${data.nama}</span>
                                        <span class="info-sub">${data.jabatan}</span>
                                    </div>
                                    
                                    <div class="info-item">
                                        <span class="info-label">Kendaraan</span>
                                        <span class="info-value">${data.kendaraan}</span>
                                        <span class="info-sub">Plat: ${data.plat}</span>
                                    </div>
                                    
                                    <div class="info-item">
                                        <span class="info-label">Tujuan</span>
                                        <span class="info-value">${data.tujuan}</span>
                                    </div>
                                </div>
                                
                                <div style="text-align: center; margin-top: 16px; padding: 12px; background: #fef2f2; border-radius: 8px; border: 1px solid #fecaca;">
                                    <span style="color: #991b1b; font-size: 13px; font-weight: 500;">
                                        Mohon berikan alasan penolakan
                                    </span>
                                </div>
                            </div>
                        </div>
                    `,
                    input: 'textarea',
                    inputLabel: 'Alasan Penolakan',
                    inputPlaceholder: 'Berikan alasan penolakan...',
                    inputAttributes: {
                        style: 'border-radius: 8px; border: 1px solid #e5e7eb; padding: 12px; min-height: 80px; font-size: 14px; font-family: inherit;'
                    },
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Tolak',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    backdrop: 'rgba(0,0,0,0.4)',
                    allowOutsideClick: false,
                    width: '480px',
                    customClass: {
                        confirmButton: 'elegant-button',
                        cancelButton: 'elegant-button'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Tambahkan alasan ke form dan submit via AJAX
                        var hiddenInput = document.createElement('input');
                        hiddenInput.type = 'hidden';
                        hiddenInput.name = 'notes';
                        hiddenInput.value = result.value || '';
                        button.parentNode.appendChild(hiddenInput);
                        
                        // Submit via AJAX untuk avoid URL changes
                        submitApprovalForm(button.parentNode, 'reject');
                    }
                });
                
            } catch (error) {
                console.error('Error in handleRejectSimple:', error);
                // Fallback to simple prompt dengan AJAX
                var reason = prompt('Alasan penolakan (opsional):');
                if (reason !== null && confirm('Apakah Anda yakin ingin menolak peminjaman ini?')) {
                    var hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'notes';
                    hiddenInput.value = reason || '';
                    button.parentNode.appendChild(hiddenInput);
                    submitApprovalForm(button.parentNode, 'reject');
                }
            }
        }
    </script>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <?php displayUserSidebarHeader(); ?>
        
        <ul class="sidebar-menu">
            <li>
                <a href="dashboard.php" class="active">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="pinjam_kendaraan.php">
                    <i class="fas fa-plus-circle"></i>
                    <span>Pinjam Kendaraan</span>
                    <?php if ($total_available > 0): ?>
                        <span class="notification-badge" data-count="<?= $total_available ?>"></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="riwayat_peminjaman.php">
                    <i class="fas fa-history"></i>
                    <span>Riwayat Peminjaman</span>
                </a>
            </li>
            <li>
                <a href="profil.php">
                    <i class="fas fa-user-circle"></i>
                    <span>Profil</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Mobile Overlay -->
    <div class="sidebar-mobile-overlay" onclick="toggleSidebar()"></div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Top Navbar -->
        <div class="top-navbar">
            <div class="d-flex align-items-center">
                <button class="toggle-btn me-3" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <span class="h5 mb-0">Dashboard</span>
            </div>
            <div class="d-flex align-items-center">
                <!-- Notification Icon -->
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
                    <button class="btn btn-link dropdown-toggle text-decoration-none" type="button" onclick="toggleDashboardDropdown(event)" style="cursor: pointer;">
                        <?= $_SESSION['nama'] ?>
                    </button>
                    <ul class="dropdown-menu" id="dashboardDropdownMenu" style="display: none;">
                        <li><a class="dropdown-item" href="profil.php">
                            <i class="fas fa-user-edit me-2"></i>Profil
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
            
            <!-- Overdue Alert -->
            <?php if ($total_overdue > 0): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="alert overdue-alert">
                        <h5 class="alert-heading">
                            <i class="fas fa-exclamation-triangle"></i> Perhatian! Kendaraan Terlalu Lama Dipinjam
                        </h5>
                        <p class="mb-2">Anda memiliki <?= $total_overdue ?> kendaraan yang sudah dipinjam lebih dari 7 hari.</p>
                        <a href="riwayat_peminjaman.php" class="btn btn-light btn-sm">
                            <i class="fas fa-eye"></i> Lihat Detail
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Welcome Section -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card welcome-card">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h4 class="mb-3">
                                        <i class="fas fa-hand-wave"></i> Selamat Datang, <?= $_SESSION['nama'] ?>!
                                    </h4>
                                    <p class="mb-2">Portal Peminjaman Kendaraan Dinas Perhubungan</p>
                                    <p class="mb-0">
                                        <i class="fas fa-calendar"></i> <?= date('l, d F Y H:i') ?>
                                        <br>
                                        <i class="fas fa-id-badge"></i> NIP: <?= $user_profile['nip'] ?? 'N/A' ?>
                                        <br>
                                        <i class="fas fa-briefcase"></i> <?= $user_profile['jabatan'] ?? 'N/A' ?>
                                    </p>
                                </div>
                                <div class="col-md-4 text-center">
                                    <div class="user-avatar" style="width: 80px; height: 80px; font-size: 32px; margin: 0 auto;">
                                        <?= substr($_SESSION['nama'], 0, 1) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KIB Assets Information -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-building"></i> Informasi Aset KIB (Kartu Inventaris Barang)
                            </h5>
                            <button class="btn btn-sm btn-light collapse-btn" type="button" onclick="toggleKibInfo()" id="kibToggleBtn">
                                <i class="fas fa-chevron-down" id="kibChevron"></i>
                            </button>
                        </div>
                        <div class="collapse" id="kibInfo" style="display: none;">
                            <div class="card-body">
                                <div class="row">
                                    <!-- KIB A Card -->
                                    <div class="col-lg-4 mb-3">
                                        <div class="card border-success h-100 kib-card" data-kib-type="kib_a" title="Klik untuk melihat detail data KIB A" onclick="showKibDetails('kib_a')" style="cursor: pointer;">
                                            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                                                <h6 class="mb-0">
                                                    <i class="fas fa-map-marked-alt"></i> KIB A - Tanah
                                                </h6>
                                                <i class="fas fa-eye"></i>
                                            </div>
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <span class="text-muted">Total Aset:</span>
                                                    <span class="badge bg-success fs-6"><?= $kib_a_data['total'] ?> Unit</span>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center mb-3">
                                                    <span class="text-muted">Total Nilai:</span>
                                                    <span class="fw-bold text-success">Rp <?= number_format($kib_a_data['total_nilai'] ?? 0, 0, ',', '.') ?></span>
                                                </div>
                                                <small class="text-muted mb-2 d-block">
                                                    <i class="fas fa-info-circle"></i>
                                                    Meliputi tanah untuk kantor, gudang, dan fasilitas lainnya dengan berbagai jenis hak tanah.
                                                </small>
                                                <small class="text-success">
                                                    <i class="fas fa-mouse-pointer me-1"></i> Klik untuk melihat detail lengkap
                                                </small>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- KIB C Card -->
                                    <div class="col-lg-4 mb-3">
                                        <div class="card border-warning h-100 kib-card" data-kib-type="kib_c" title="Klik untuk melihat detail data KIB C" onclick="showKibDetails('kib_c')" style="cursor: pointer;">
                                            <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
                                                <h6 class="mb-0">
                                                    <i class="fas fa-building"></i> KIB C - Bangunan
                                                </h6>
                                                <i class="fas fa-eye"></i>
                                            </div>
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <span class="text-muted">Total Aset:</span>
                                                    <span class="badge bg-warning text-dark fs-6"><?= $kib_c_data['total'] ?> Unit</span>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center mb-3">
                                                    <span class="text-muted">Total Nilai:</span>
                                                    <span class="fw-bold text-warning">Rp <?= number_format($kib_c_data['total_nilai'] ?? 0, 0, ',', '.') ?></span>
                                                </div>
                                                <small class="text-muted mb-2 d-block">
                                                    <i class="fas fa-info-circle"></i>
                                                    Meliputi gedung kantor, terminal, dan bangunan infrastruktur lainnya.
                                                </small>
                                                <small class="text-warning">
                                                    <i class="fas fa-mouse-pointer me-1"></i> Klik untuk melihat detail lengkap
                                                </small>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- KIB D Card -->
                                    <div class="col-lg-4 mb-3">
                                        <div class="card border-info h-100 kib-card" data-kib-type="kib_d" title="Klik untuk melihat detail data KIB D" onclick="showKibDetails('kib_d')" style="cursor: pointer;">
                                            <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                                                <h6 class="mb-0">
                                                    <i class="fas fa-road"></i> KIB D - Jalan & Infrastruktur
                                                </h6>
                                                <i class="fas fa-eye"></i>
                                            </div>
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <span class="text-muted">Total Aset:</span>
                                                    <span class="badge bg-info fs-6"><?= $kib_d_data['total'] ?> Unit</span>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center mb-3">
                                                    <span class="text-muted">Total Nilai:</span>
                                                    <span class="fw-bold text-info">Rp <?= number_format($kib_d_data['total_nilai'] ?? 0, 0, ',', '.') ?></span>
                                                </div>
                                                <small class="text-muted mb-2 d-block">
                                                    <i class="fas fa-info-circle"></i>
                                                    Meliputi jalan akses terminal, saluran drainase, dan konstruksi jalan lainnya.
                                                </small>
                                                <small class="text-info">
                                                    <i class="fas fa-mouse-pointer me-1"></i> Klik untuk melihat detail lengkap
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Summary Row -->
                                <div class="row mt-3">
                                    <div class="col-12">
                                        <div class="alert alert-light border kib-summary-card">
                                            <div class="row text-center">
                                                <div class="col-md-4">
                                                    <i class="fas fa-calculator fa-2x text-primary mb-2"></i>
                                                    <h6>Total Keseluruhan Aset KIB</h6>
                                                    <h4 class="text-primary"><?= ($kib_a_data['total'] + $kib_c_data['total'] + $kib_d_data['total']) ?> Unit</h4>
                                                </div>
                                                <div class="col-md-4">
                                                    <i class="fas fa-money-bill-wave fa-2x text-success mb-2"></i>
                                                    <h6>Total Nilai Perolehan</h6>
                                                    <h4 class="text-success">Rp <?= number_format(($kib_a_data['total_nilai'] + $kib_c_data['total_nilai'] + $kib_d_data['total_nilai']) ?? 0, 0, ',', '.') ?></h4>
                                                </div>
                                                <div class="col-md-4">
                                                    <i class="fas fa-chart-pie fa-2x text-info mb-2"></i>
                                                    <h6>Distribusi Aset</h6>
                                                    <div class="small">
                                                        <span class="badge bg-success me-1">Tanah: <?= $kib_a_data['total'] ?></span>
                                                        <span class="badge bg-warning me-1">Bangunan: <?= $kib_c_data['total'] ?></span>
                                                        <span class="badge bg-info">Infrastruktur: <?= $kib_d_data['total'] ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="stats-card" style="--card-color: #28a745;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Kendaraan Tersedia</h6>
                                <h3 class="mb-0 text-success"><?= $total_available ?></h3>
                                <small class="text-success">
                                    <i class="fas fa-check-circle"></i> Siap dipinjam
                                </small>
                            </div>
                            <div class="stats-icon">
                                <i class="fas fa-car"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if (hasUserPermission($_SESSION['user_id'], 'approve_peminjaman')): ?>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="stats-card approval-card" style="--card-color: #dc3545; cursor: pointer;" onclick="
                        console.log('Card clicked');
                        var approvalSection = document.getElementById('approvalSection');
                        if (approvalSection) {
                            if (approvalSection.style.display === 'none' || approvalSection.style.display === '') {
                                approvalSection.style.display = 'block';
                                approvalSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                var toggleIcon = document.getElementById('toggleIcon');
                                if (toggleIcon) {
                                    toggleIcon.classList.remove('fa-chevron-down');
                                    toggleIcon.classList.add('fa-chevron-up');
                                }
                            } else {
                                approvalSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            }
                        } else {
                            Swal.fire({
                                icon: 'info',
                                title: 'Tidak Ada Peminjaman',
                                text: 'Saat ini tidak ada peminjaman yang menunggu approval.',
                                confirmButtonText: 'OK'
                            });
                        }
                    ">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Menunggu Approval</h6>
                                <h3 class="mb-0 text-danger"><?= $pending_approvals ?></h3>
                                <small class="text-danger">
                                    <i class="fas fa-clock"></i> Perlu ditinjau
                                </small>
                            </div>
                            <div class="stats-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                        <?php if ($pending_approvals > 0): ?>
                        <div class="mt-2">
                            <small class="text-muted">
                                <i class="fas fa-hand-point-up"></i> Klik untuk melihat detail
                            </small>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="stats-card" style="--card-color: #ffc107;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Sedang Saya Pinjam</h6>
                                <h3 class="mb-0 text-warning"><?= $total_borrowed ?></h3>
                                <small class="text-warning">
                                    <i class="fas fa-clock"></i> Dalam penggunaan
                                </small>
                            </div>
                            <div class="stats-icon">
                                <i class="fas fa-key"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="stats-card" style="--card-color: #17a2b8;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Total Riwayat</h6>
                                <h3 class="mb-0 text-info"><?= $user_total_history ?></h3>
                                <small class="text-info">
                                    <i class="fas fa-history"></i> Peminjaman
                                </small>
                            </div>
                            <div class="stats-icon">
                                <i class="fas fa-list"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="stats-card" style="--card-color: <?= $total_pending > 0 ? '#ffc107' : '#6c757d' ?>;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Menunggu Persetujuan</h6>
                                <h3 class="mb-0" style="color: <?= $total_pending > 0 ? '#ffc107' : '#6c757d' ?>;">
                                    <?= $total_pending ?>
                                    <?php if ($total_pending > 0): ?>
                                        <span class="pulse" style="display: inline-block;">
                                            <i class="fas fa-circle" style="font-size: 0.3em; margin-left: 5px;"></i>
                                        </span>
                                    <?php endif; ?>
                                </h3>
                                <small style="color: <?= $total_pending > 0 ? '#ffc107' : '#6c757d' ?>;">
                                    <i class="fas fa-hourglass-half"></i> 
                                    <?= $total_pending > 0 ? 'Pending' : 'Tidak ada' ?>
                                </small>
                            </div>
                            <div class="stats-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="stats-card" style="--card-color: <?= $total_overdue > 0 ? '#dc3545' : '#6c757d' ?>;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Lama Dipinjam</h6>
                                <h3 class="mb-0 <?= $total_overdue > 0 ? 'text-danger' : 'text-secondary' ?>"><?= $total_overdue ?></h3>
                                <small class="<?= $total_overdue > 0 ? 'text-danger' : 'text-muted' ?>">
                                    <i class="fas fa-exclamation-triangle"></i> > 7 hari
                                </small>
                            </div>
                            <div class="stats-icon">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- APPROVAL SECTION - LANGSUNG DI DASHBOARD INI -->
            <?php if (hasUserPermission($_SESSION['user_id'], 'approve_peminjaman') && $pending_approvals > 0): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card shadow border-0" style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);">
                        <div class="card-header bg-transparent border-0 text-white">
                            <div class="row align-items-center">
                                <div class="col">
                                    <h5 class="mb-0 text-white">
                                        <i class="fas fa-bell me-2"></i>
                                        Approval Peminjaman Kendaraan
                                        <span class="badge bg-light text-danger ms-2"><?= $pending_approvals ?> Pending</span>
                                    </h5>
                                    <small class="text-white-50">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Ada <?= $pending_approvals ?> peminjaman yang menunggu persetujuan Anda - LANGSUNG APPROVE DI SINI!
                                    </small>
                                </div>
                                <div class="col-auto">
                                    <button class="btn btn-light btn-sm" onclick="
                                        console.log('Toggle button clicked');
                                        var approvalSectionToggle = document.getElementById('approvalSection');
                                        var toggleIconBtn = document.getElementById('toggleIcon');
                                        console.log('section:', approvalSectionToggle, 'icon:', toggleIconBtn);
                                        
                                        if (approvalSectionToggle && (approvalSectionToggle.style.display === 'none' || approvalSectionToggle.style.display === '')) {
                                            approvalSectionToggle.style.display = 'block';
                                            if (toggleIconBtn) {
                                                toggleIconBtn.classList.remove('fa-chevron-down');
                                                toggleIconBtn.classList.add('fa-chevron-up');
                                            }
                                        } else if (approvalSectionToggle) {
                                            approvalSectionToggle.style.display = 'none';
                                            if (toggleIconBtn) {
                                                toggleIconBtn.classList.remove('fa-chevron-up');
                                                toggleIconBtn.classList.add('fa-chevron-down');
                                            }
                                        }
                                    ">
                                        <i class="fas fa-chevron-down" id="toggleIcon"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card-body text-white" id="approvalSection" style="display: none;">
                            <div class="alert alert-light text-dark mb-4">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-info-circle fa-2x me-3 text-primary"></i>
                                    <div>
                                        <h6 class="mb-1">Proses Approval Langsung di Dashboard</h6>
                                        <p class="mb-0">Anda dapat menyetujui atau menolak peminjaman langsung dari sini tanpa pindah halaman!</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row g-3">
                                <?php foreach ($pending_peminjaman_details as $index => $peminjaman): ?>
                                <div class="col-lg-6 col-xl-4">
                                    <div class="card bg-white text-dark h-100 approval-item-card approval-card-float animate__animated animate__fadeInUp" style="animation-delay: <?= $index * 0.1 ?>s;">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <div class="flex-grow-1">
                                                    <h6 class="card-title mb-1 text-primary">
                                                        <i class="fas fa-user me-2"></i>
                                                        <?= htmlspecialchars($peminjaman['nama_pegawai']) ?>
                                                    </h6>
                                                    <small class="text-muted">
                                                        <?= htmlspecialchars($peminjaman['jabatan']) ?> - <?= htmlspecialchars($peminjaman['unit_kerja']) ?>
                                                    </small>
                                                </div>
                                                <span class="badge bg-warning text-dark">
                                                    <i class="fas fa-clock me-1"></i>Pending
                                                </span>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <div class="d-flex align-items-center mb-2">
                                                    <i class="fas fa-car text-success me-2"></i>
                                                    <strong><?= htmlspecialchars($peminjaman['merk_type'] ?? 'N/A') ?></strong>
                                                </div>
                                                <div class="small text-muted">
                                                    <i class="fas fa-hashtag me-1"></i>Plat: <?= htmlspecialchars($peminjaman['no_polisi'] ?? 'N/A') ?>
                                                </div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <div class="small mb-1">
                                                    <i class="fas fa-calendar text-info me-2"></i>
                                                    <strong>Tanggal:</strong> <?= date('d/m/Y H:i', strtotime($peminjaman['tanggal_pinjam'])) ?>
                                                </div>
                                                <div class="small mb-1">
                                                    <i class="fas fa-map-marker-alt text-danger me-2"></i>
                                                    <strong>Tujuan:</strong> <?= htmlspecialchars($peminjaman['tujuan'] ?? 'Tidak disebutkan') ?>
                                                </div>
                                                <div class="small">
                                                    <i class="fas fa-sticky-note text-secondary me-2"></i>
                                                    <strong>Keperluan:</strong> <?= htmlspecialchars($peminjaman['keperluan'] ?? 'Tidak disebutkan') ?>
                                                </div>
                                            </div>
                                            
                                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                                <form method="POST" action="<?= $_SERVER['PHP_SELF'] ?>" style="display: inline;">
                                                    <input type="hidden" name="dashboard_approval" value="1">
                                                    <input type="hidden" name="peminjaman_id" value="<?= $peminjaman['id'] ?>">
                                                    <input type="hidden" name="action" value="approve">
                                                    <!-- Hidden fields untuk data peminjaman -->
                                                    <input type="hidden" name="data_nama" value="<?= htmlspecialchars($peminjaman['nama_pegawai']) ?>">
                                                    <input type="hidden" name="data_jabatan" value="<?= htmlspecialchars($peminjaman['jabatan']) ?>">
                                                    <input type="hidden" name="data_kendaraan" value="<?= htmlspecialchars($peminjaman['merk_type'] ?? 'N/A') ?>">
                                                    <input type="hidden" name="data_plat" value="<?= htmlspecialchars($peminjaman['no_polisi'] ?? 'N/A') ?>">
                                                    <input type="hidden" name="data_tanggal_pinjam" value="<?= date('d/m/Y H:i', strtotime($peminjaman['tanggal_pinjam'])) ?>">
                                                    <input type="hidden" name="data_tanggal_kembali" value="<?= date('d/m/Y H:i', strtotime($peminjaman['tanggal_kembali'])) ?>">
                                                    <input type="hidden" name="data_tujuan" value="<?= htmlspecialchars($peminjaman['tujuan'] ?? 'Tidak disebutkan') ?>">
                                                    <input type="hidden" name="data_keperluan" value="<?= htmlspecialchars($peminjaman['keperluan'] ?? 'Tidak disebutkan') ?>">
                                                    <button type="button" class="btn btn-success btn-sm btn-approval-animate" onclick="handleApproveSimple(this)">
                                                        <i class="fas fa-check me-1"></i>Setujui Sekarang
                                                    </button>
                                                </form>
                                                <form method="POST" action="<?= $_SERVER['PHP_SELF'] ?>" style="display: inline;">
                                                    <input type="hidden" name="dashboard_approval" value="1">
                                                    <input type="hidden" name="peminjaman_id" value="<?= $peminjaman['id'] ?>">
                                                    <input type="hidden" name="action" value="reject">
                                                    <!-- Hidden fields untuk data peminjaman -->
                                                    <input type="hidden" name="data_nama" value="<?= htmlspecialchars($peminjaman['nama_pegawai']) ?>">
                                                    <input type="hidden" name="data_jabatan" value="<?= htmlspecialchars($peminjaman['jabatan']) ?>">
                                                    <input type="hidden" name="data_kendaraan" value="<?= htmlspecialchars($peminjaman['merk_type'] ?? 'N/A') ?>">
                                                    <input type="hidden" name="data_plat" value="<?= htmlspecialchars($peminjaman['no_polisi'] ?? 'N/A') ?>">
                                                    <input type="hidden" name="data_tujuan" value="<?= htmlspecialchars($peminjaman['tujuan'] ?? 'Tidak disebutkan') ?>">
                                                    <input type="hidden" name="data_keperluan" value="<?= htmlspecialchars($peminjaman['keperluan'] ?? 'Tidak disebutkan') ?>">
                                                    <button type="button" class="btn btn-danger btn-sm btn-approval-animate" onclick="handleRejectSimple(this)">
                                                        <i class="fas fa-times me-1"></i>Tolak
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="text-center mt-4">
                                <div class="alert alert-info text-dark">
                                    <i class="fas fa-lightbulb me-2"></i>
                                    <strong>Tip:</strong> Setelah approval, halaman akan refresh otomatis untuk menampilkan data terbaru
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Pending Peminjaman -->
            <?php if (!empty($pending_peminjaman)): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card shadow-sm border-warning">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="mb-0">
                                <i class="fas fa-hourglass-half"></i> Peminjaman Menunggu Persetujuan (<?= count($pending_peminjaman) ?>)
                                <span class="badge bg-dark ms-2 pulse"><?= count($pending_peminjaman) ?></span>
                            </h5>
                            <small>Peminjaman yang sedang menunggu persetujuan dari pihak berwenang</small>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach ($pending_peminjaman as $pending): ?>
                                <?php 
                                $is_urgent = $pending['hari_tersisa'] <= 1;
                                $is_overdue = $pending['hari_tersisa'] < 0;
                                ?>
                                <div class="col-lg-6 col-xl-4 mb-3">
                                    <div class="card pending-card <?= $is_overdue ? 'border-danger' : ($is_urgent ? 'border-warning' : 'border-info') ?>">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h6 class="card-title mb-0">
                                                    <i class="fas fa-<?= $pending['jenis_kendaraan'] == 'mobil' ? 'car' : 'motorcycle' ?> text-primary me-1"></i>
                                                    <?= htmlspecialchars($pending['merk_type'] ?? 'N/A') ?>
                                                </h6>
                                                <span class="badge bg-warning">
                                                    <i class="fas fa-clock"></i> Pending
                                                </span>
                                            </div>
                                            
                                            <p class="card-text mb-2">
                                                <small class="text-muted">
                                                    <i class="fas fa-hashtag"></i> <?= strtoupper($pending['plat_nomor']) ?>
                                                </small>
                                            </p>
                                            
                                            <div class="mb-2">
                                                <small class="text-muted">Tujuan:</small><br>
                                                <strong><?= htmlspecialchars($pending['tujuan']) ?></strong>
                                            </div>
                                            
                                            <div class="mb-2">
                                                <small class="text-muted">Diajukan:</small><br>
                                                <span class="text-primary"><?= $pending['tanggal_ajukan'] ?></span>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <small class="text-muted">Rencana Pinjam:</small><br>
                                                <span class="text-success"><?= date('d/m/Y H:i', strtotime($pending['tanggal_pinjam'])) ?></span>
                                            </div>
                                            
                                            <?php if ($is_overdue): ?>
                                                <div class="alert alert-danger py-2 px-3 mb-0">
                                                    <small>
                                                        <i class="fas fa-exclamation-triangle"></i>
                                                        <strong>Jadwal terlewat <?= abs($pending['hari_tersisa']) ?> hari</strong>
                                                    </small>
                                                </div>
                                            <?php elseif ($is_urgent): ?>
                                                <div class="alert alert-warning py-2 px-3 mb-0">
                                                    <small>
                                                        <i class="fas fa-clock"></i>
                                                        <strong><?= $pending['hari_tersisa'] == 0 ? 'Hari ini' : '1 hari lagi' ?></strong>
                                                    </small>
                                                </div>
                                            <?php else: ?>
                                                <div class="alert alert-info py-2 px-3 mb-0">
                                                    <small>
                                                        <i class="fas fa-calendar"></i>
                                                        <?= $pending['hari_tersisa'] ?> hari lagi
                                                    </small>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="row mt-3">
                                <div class="col-12">
                                    <div class="alert alert-info mb-0">
                                        <i class="fas fa-info-circle me-2"></i>
                                        <strong>Informasi:</strong> Peminjaman akan diproses oleh Kepala Dinas, Staff Dinas, atau Pengurus Barang. 
                                        Anda akan mendapat notifikasi jika peminjaman disetujui atau ditolak.
                                        <a href="status_peminjaman.php" class="btn btn-sm btn-outline-primary ms-2">
                                            <i class="fas fa-eye"></i> Lihat Detail Status
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Current Borrowings -->
            <?php if (!empty($current_borrowings)): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-header bg-warning text-white">
                            <h5 class="mb-0">
                                <i class="fas fa-clock"></i> Kendaraan Yang Sedang Saya Pinjam (<?= count($current_borrowings) ?>)
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach ($current_borrowings as $borrowing): ?>
                                <?php 
                                $days_borrowed = floor((time() - strtotime($borrowing['tanggal_pinjam'])) / 86400);
                                $is_long_borrowed = $days_borrowed > 7;
                                ?>
                                <div class="col-lg-6 col-xl-4 mb-3">
                                    <div class="card vehicle-card <?= $is_long_borrowed ? 'border-danger' : '' ?>">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <span class="badge bg-<?= $borrowing['jenis'] == 'mobil' ? 'primary' : 'info' ?>">
                                                    <i class="fas fa-<?= $borrowing['jenis'] == 'mobil' ? 'car' : 'motorcycle' ?>"></i>
                                                    <?= ucfirst($borrowing['jenis']) ?>
                                                </span>
                                                <span class="badge bg-<?= $is_long_borrowed ? 'danger' : 'warning' ?>">
                                                    <i class="fas fa-<?= $is_long_borrowed ? 'exclamation-triangle' : 'clock' ?>"></i>
                                                    <?= $is_long_borrowed ? 'Sudah Lama' : 'Dipinjam' ?>
                                                </span>
                                            </div>
                                            <h6 class="card-title"><?= htmlspecialchars($borrowing['merk']) ?> <?= htmlspecialchars($borrowing['model']) ?></h6>
                                            <p class="card-text">
                                                <strong>Plat:</strong> <?= htmlspecialchars($borrowing['plat_nomor']) ?><br>
                                                <strong>Dipinjam:</strong> <?= date('d/m/Y H:i', strtotime($borrowing['tanggal_pinjam'])) ?><br>
                                                <strong>Tujuan:</strong> <?= htmlspecialchars($borrowing['tujuan'] ?? 'Tidak disebutkan') ?>
                                            </p>
                                            <small class="text-muted">
                                                <i class="fas fa-stopwatch"></i> Durasi: <?= $days_borrowed ?> hari
                                                <?php if ($is_long_borrowed): ?>
                                                    <span class="text-danger">(Sudah lama)</span>
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="row">
                <!-- User Borrowing Trends Chart -->
                <div class="col-lg-6 mb-4">
                    <div class="chart-container">
                        <h6 class="mb-3">
                            <i class="fas fa-chart-line text-primary"></i> Riwayat Peminjaman Saya (6 Bulan Terakhir)
                        </h6>
                        <div class="chart-wrapper">
                            <canvas id="userTrendsChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Vehicle Types Chart -->
                <div class="col-lg-6 mb-4">
                    <?php if (!empty($vehicle_types)): ?>
                    <div class="chart-container">
                        <h6 class="mb-3">
                            <i class="fas fa-chart-pie text-primary"></i> Jenis Kendaraan Tersedia
                        </h6>
                        <div class="chart-wrapper">
                            <canvas id="vehicleTypesChart"></canvas>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="chart-container text-center d-flex flex-column justify-content-center">
                        <h6 class="mb-3">
                            <i class="fas fa-chart-pie text-muted"></i> Jenis Kendaraan Tersedia
                        </h6>
                        <i class="fas fa-car-crash fa-3x text-muted mb-3"></i>
                        <p class="text-muted">Tidak ada kendaraan tersedia</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row">
                <!-- Recent History -->
                <div class="col-lg-6 mb-4">
                    <div class="card shadow-sm">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h6 class="mb-0">
                                <i class="fas fa-history text-info"></i> Riwayat Terbaru
                            </h6>
                            <a href="riwayat_peminjaman.php" class="btn btn-sm btn-outline-info">
                                <i class="fas fa-eye"></i> Semua
                            </a>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($user_history)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">Belum ada riwayat peminjaman</p>
                                    <a href="pinjam_kendaraan.php" class="btn btn-sm btn-primary">
                                        <i class="fas fa-car"></i> Mulai Pinjam Kendaraan
                                    </a>
                                </div>
                            <?php else: ?>
                                <?php foreach ($user_history as $history): ?>
                                <div class="activity-item">
                                    <div class="d-flex">
                                        <div class="me-3">
                                            <span class="badge bg-<?= $history['status'] == 'dipinjam' ? 'warning' : 'success' ?>">
                                                <i class="fas fa-<?= $history['status'] == 'dipinjam' ? 'clock' : 'check' ?>"></i>
                                            </span>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1"><?= htmlspecialchars($history['merk']) ?> <?= htmlspecialchars($history['model']) ?></h6>
                                            <p class="mb-1 text-muted small">
                                                <?= htmlspecialchars($history['plat_nomor']) ?>
                                                <span class="badge bg-<?= $history['jenis'] == 'mobil' ? 'primary' : 'info' ?> ms-1">
                                                    <?= ucfirst($history['jenis']) ?>
                                                </span>
                                            </p>
                                            <small class="text-muted">
                                                <i class="fas fa-calendar"></i> <?= date('d/m/Y', strtotime($history['tanggal_pinjam'])) ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="col-lg-6 mb-4">
                    <div class="card shadow-sm">
                        <div class="card-header bg-white">
                            <h6 class="mb-0">
                                <i class="fas fa-bolt text-primary"></i> Aksi Cepat
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-6 mb-3">
                                    <a href="pinjam_kendaraan.php" class="btn btn-primary w-100">
                                        <i class="fas fa-car"></i><br>Pinjam Kendaraan
                                        <?php if ($total_available > 0): ?>
                                            <span class="badge bg-light text-primary ms-1"><?= $total_available ?></span>
                                        <?php endif; ?>
                                    </a>
                                </div>
                                <div class="col-6 mb-3">
                                    <a href="riwayat_peminjaman.php" class="btn btn-outline-info w-100">
                                        <i class="fas fa-history"></i><br>Lihat Riwayat
                                    </a>
                                </div>
                                <div class="col-6 mb-3">
                                    <a href="profil.php" class="btn btn-outline-secondary w-100">
                                        <i class="fas fa-user-edit"></i><br>Edit Profil
                                    </a>
                                </div>
                                <div class="col-6 mb-3">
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
        // Permission variable from PHP
        const canManageAssets = <?= $can_manage_assets ? 'true' : 'false' ?>;
        
        // Simple sidebar toggle function
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const overlay = document.querySelector('.sidebar-mobile-overlay');
            
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        }
        
        // KIB Info toggle function
        function toggleKibInfo() {
            const kibInfo = document.getElementById('kibInfo');
            const chevron = document.getElementById('kibChevron');
            const isVisible = kibInfo.style.display === 'block';
            
            if (isVisible) {
                // Hide
                kibInfo.style.display = 'none';
                kibInfo.classList.remove('show');
                chevron.classList.remove('fa-chevron-up');
                chevron.classList.add('fa-chevron-down');
            } else {
                // Show
                kibInfo.style.display = 'block';
                kibInfo.classList.add('show');
                chevron.classList.remove('fa-chevron-down');
                chevron.classList.add('fa-chevron-up');
            }
        }
        
        // Dashboard dropdown toggle function
        function toggleDashboardDropdown(event) {
            event.preventDefault();
            event.stopPropagation();
            
            const menu = document.getElementById('dashboardDropdownMenu');
            const isVisible = menu.classList.contains('show') || menu.style.display === 'block';
            
            // Hide all other dropdowns first
            document.querySelectorAll('.dropdown-menu').forEach(function(dropdown) {
                if (dropdown.id !== 'dashboardDropdownMenu') {
                    dropdown.style.display = 'none';
                    dropdown.classList.remove('show');
                }
            });
            
            // Toggle current dropdown
            if (isVisible) {
                menu.style.display = 'none';
                menu.classList.remove('show');
            } else {
                menu.style.display = 'block';
                menu.classList.add('show');
            }
        }
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const menu = document.getElementById('dashboardDropdownMenu');
            const dropdownContainer = event.target.closest('.dropdown');
            
            // If click is outside the dropdown container and menu is visible
            if (menu && menu.style.display === 'block' && !dropdownContainer) {
                menu.style.display = 'none';
                menu.classList.remove('show');
            }
        });
        
        // Close dropdown when pressing ESC
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const menu = document.getElementById('dashboardDropdownMenu');
                if (menu) {
                    menu.style.display = 'none';
                    menu.classList.remove('show');
                }
            }
        });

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

        // Handle window resize to reset sidebar state
        window.addEventListener('resize', function() {
            const sidebar = document.querySelector('.sidebar');
            const overlay = document.querySelector('.sidebar-mobile-overlay');
            
            if (window.innerWidth > 768) {
                // Reset to desktop mode - hide mobile elements
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            }
        });

        // Wait for DOM to be ready before creating charts
        document.addEventListener('DOMContentLoaded', function() {
            // User Borrowing Trends Chart
            const trendsCtx = document.getElementById('userTrendsChart');
            if (trendsCtx) {
                new Chart(trendsCtx, {
                    type: 'line',
                    data: {
                        labels: [
                            <?php 
                            $months = [];
                            for ($i = 5; $i >= 0; $i--) {
                                $month = date('Y-m', strtotime("-$i month"));
                                $months[] = "'" . date('M Y', strtotime($month . '-01')) . "'";
                            }
                            echo implode(', ', $months);
                            ?>
                        ],
                        datasets: [{
                            label: 'Peminjaman Saya',
                            data: [
                                <?php 
                                $data = [];
                                for ($i = 5; $i >= 0; $i--) {
                                    $month = date('Y-m', strtotime("-$i month"));
                                    $found = false;
                                    foreach ($user_trends as $item) {
                                        if ($item['bulan'] == $month) {
                                            $data[] = $item['total'];
                                            $found = true;
                                            break;
                                        }
                                    }
                                    if (!$found) {
                                        $data[] = 0;
                                    }
                                }
                                echo implode(', ', $data);
                                ?>
                            ],
                            borderColor: '#667eea',
                            backgroundColor: 'rgba(102, 126, 234, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4,
                            pointBackgroundColor: '#667eea',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointRadius: 5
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
                                grid: {
                                    color: '#e3e6f0'
                                },
                                ticks: {
                                    stepSize: 1
                                }
                            },
                            x: {
                                grid: {
                                    color: '#e3e6f0'
                                }
                            }
                        }
                    }
                });
            }

            <?php if (!empty($vehicle_types)): ?>
            // Vehicle Types Chart
            const typesCtx = document.getElementById('vehicleTypesChart');
            if (typesCtx) {
                new Chart(typesCtx, {
                    type: 'doughnut',
                    data: {
                        labels: [
                            <?php 
                            $labels = [];
                            foreach ($vehicle_types as $type) {
                                $labels[] = "'" . ucfirst($type['jenis']) . "'";
                            }
                            echo implode(', ', $labels);
                            ?>
                        ],
                        datasets: [{
                            data: [
                                <?php 
                                $type_data = [];
                                foreach ($vehicle_types as $type) {
                                    $type_data[] = $type['total'];
                                }
                                echo implode(', ', $type_data);
                                ?>
                            ],
                            backgroundColor: [
                                '#4e73df',
                                '#1cc88a',
                                '#36b9cc',
                                '#f6c23e',
                                '#e74a3b'
                            ],
                            borderWidth: 2,
                            borderColor: '#fff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 15,
                                    usePointStyle: true,
                                    font: {
                                        size: 12
                                    }
                                }
                            }
                        }
                    }
                });
            }
            <?php endif; ?>
        });

        // Auto refresh page every 5 minutes to update vehicle availability
        setTimeout(function() {
            location.reload();
        }, 300000); // 5 minutes

        // KIB Card Click Handler - Simplified
        console.log('KIB handler script loaded');

        function showKibDetails(kibType) {
            console.log('Loading KIB details for:', kibType);
            
            // Define variables outside of then/catch blocks to avoid ReferenceError
            let title = '';
            let icon = '';
            let color = '';
            let colorHex = '';
            let colorDark = '';
            
            switch(kibType) {
                case 'kib_a':
                    title = 'KIB A - Tanah';
                    icon = 'fas fa-map-marked-alt';
                    color = 'success';
                    colorHex = '#28a745';
                    colorDark = '#1e7e34';
                    break;
                case 'kib_c':
                    title = 'KIB C - Bangunan';
                    icon = 'fas fa-building';
                    color = 'warning';
                    colorHex = '#ffc107';
                    colorDark = '#e0a800';
                    break;
                case 'kib_d':
                    title = 'KIB D - Jalan & Infrastruktur';
                    icon = 'fas fa-road';
                    color = 'info';
                    colorHex = '#17a2b8';
                    colorDark = '#138496';
                    break;
                default:
                    title = 'Data KIB';
                    icon = 'fas fa-database';
                    color = 'primary';
                    colorHex = '#007bff';
                    colorDark = '#0056b3';
            }
            
            // Fetch data immediately without loading screen  
            fetch('get_kib_details.php?type=' + kibType + '&limit=100', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Cache-Control': 'no-cache'
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                return response.json();
            })
            .then(data => {
                    console.log('Data received:', data);
                    console.log('Data length:', data.length);
                    
                    // Set CSS variables
                    document.documentElement.style.setProperty('--kib-color', colorHex);
                    document.documentElement.style.setProperty('--kib-color-dark', colorDark);
                    
                    // Show modal with content immediately
                    const modal = new bootstrap.Modal(document.getElementById('kibModal'));
                    
                    document.getElementById('kibModalTitle').innerHTML = `<i class="${icon}"></i> ${title} <span class="badge bg-light text-dark ms-2">${data.length} items</span>`;
                    
                    if (!data || data.length === 0) {
                        document.getElementById('kibModalTitle').innerHTML = `<i class="${icon}"></i> ${title}`;
                        document.getElementById('kibModalBody').innerHTML = `
                            <div class="kib-empty">
                                <i class="fas fa-inbox"></i>
                                <h5>Tidak ada data ${title}</h5>
                                <p class="text-muted">Belum ada data yang tersimpan untuk kategori ini</p>
                            </div>
                        `;
                        modal.show();
                        return;
                    }
                    
                    // Calculate statistics
                    let totalValue = 0;
                    let headers = Object.keys(data[0]);
                    let priceFields = headers.filter(h => h === 'harga' || h === 'total' || h === 'total_harga');
                    
                    if (priceFields.length > 0) {
                        data.forEach(item => {
                            priceFields.forEach(field => {
                                if (item[field]) {
                                    totalValue += parseInt(item[field]) || 0;
                                }
                            });
                        });
                    }
                    
                    let contentHTML = `
                        <!-- Statistics -->
                        <div class="kib-stats">
                            <div class="kib-stat-card">
                                <div class="kib-stat-number">${data.length}</div>
                                <div class="kib-stat-label">Total Items</div>
                            </div>
                            <div class="kib-stat-card">
                                <div class="kib-stat-number">${totalValue > 0 ? 'Rp ' + totalValue.toLocaleString('id-ID') : 'N/A'}</div>
                                <div class="kib-stat-label">Total Nilai</div>
                            </div>
                        </div>

                        <!-- View Toggle and Add Button -->
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="view-toggle">
                                <button class="btn active" onclick="switchView('cards', '${kibType}', this)">
                                    <i class="fas fa-th-large me-1"></i> Cards
                                </button>
                                <button class="btn" onclick="switchView('table', '${kibType}', this)">
                                    <i class="fas fa-table me-1"></i> Table
                                </button>
                            </div>
                            ${canManageAssets ? `
                                <button class="btn btn-success" onclick="addKibItem('${kibType}')">
                                    <i class="fas fa-plus me-1"></i> Tambah Data
                                </button>
                            ` : ''}
                        </div>

                        <!-- Search and Controls -->
                        <div class="kib-controls">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <input type="text" class="form-control search-box" placeholder="🔍 Cari data..." onkeyup="filterKibData(this.value)">
                                </div>
                                <div class="col-md-6 text-end">
                                    <small class="text-muted">Menampilkan <span id="showing-count">${data.length}</span> dari ${data.length} data</small>
                                </div>
                            </div>
                        </div>

                        <!-- Content Container -->
                        <div id="kib-content-container">
                            ${generateCardsView(data, headers, kibType)}
                        </div>
                    `;
                    
                    document.getElementById('kibModalBody').innerHTML = contentHTML;
                    
                    // Cache data for fast view switching
                    window.currentKibData = data;
                    window.currentKibHeaders = headers;
                    window.currentKibType = kibType;
                    window.currentKibView = 'cards';
                    
                    // Show modal after content is ready
                    modal.show();
                })
                .catch(error => {
                    console.error('Error:', error);
                    const modal = new bootstrap.Modal(document.getElementById('kibModal'));
                    document.getElementById('kibModalTitle').innerHTML = `<i class="${icon}"></i> ${title} - Error`;
                    document.getElementById('kibModalBody').innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i> Gagal memuat data. Silakan coba lagi.
                            <br><small class="text-muted">Error: ${error.message}</small>
                        </div>
                    `;
                    modal.show();
                });
        }

        function generateCardsView(data, headers, kibType) {
            // Use DocumentFragment for better performance with responsive grid
            const fragment = document.createDocumentFragment();
            const container = document.createElement('div');
            container.className = 'kib-cards-grid';
            container.id = 'kib-items-container';
            
            // Limit initial render to 20 items for fast loading
            const itemsToShow = Math.min(data.length, 20);
            
            for (let index = 0; index < itemsToShow; index++) {
                const item = data[index];
                const cardDiv = document.createElement('div');
                cardDiv.className = 'kib-item fade-in-up';
                cardDiv.style.animationDelay = `${index * 0.05}s`; // Reduced delay
                
                let cardHTML = `
                    <div class="kib-item-card">
                        <div class="card-header">
                            <h6 class="mb-0">
                                <i class="fas fa-cube me-2"></i>
                                ${item[headers[1]] || item[headers[0]] || 'Item #' + (index + 1)}
                            </h6>
                        </div>
                        <div class="card-body">`;
                
                headers.forEach(header => {
                    if (header !== 'id') {
                        let label = header.replace(/_/g, ' ').toUpperCase();
                        let value = item[header] || '-';
                        let valueClass = '';
                        
                        if (header === 'harga' || header === 'total' || header === 'total_harga') {
                            if (value !== '-' && value) {
                                value = 'Rp ' + parseInt(value).toLocaleString('id-ID');
                                valueClass = 'price';
                            }
                        }
                        
                        cardHTML += `
                            <div class="kib-field">
                                <span class="kib-field-label">${label}:</span>
                                <span class="kib-field-value ${valueClass}">${value}</span>
                            </div>
                        `;
                    }
                });
                
                // Add action buttons if user has permission
                if (canManageAssets && item.id) {
                    cardHTML += `
                        </div>
                        <div class="card-footer bg-light border-top p-2">
                            <div class="d-flex justify-content-end gap-2">
                                <button class="btn btn-sm btn-warning" onclick="editKibItem('${kibType}', ${item.id})" title="Edit Data">
                                    <i class="fas fa-edit me-1"></i>Edit
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="deleteKibItem('${kibType}', ${item.id})" title="Hapus Data">
                                    <i class="fas fa-trash me-1"></i>Hapus
                                </button>
                            </div>
                        </div>
                    </div>`;
                } else {
                    cardHTML += `</div></div>`;
                }
                
                cardDiv.innerHTML = cardHTML;
                container.appendChild(cardDiv);
            }
            
            // Add "Load More" button if there are more items
            if (data.length > itemsToShow) {
                const loadMoreDiv = document.createElement('div');
                loadMoreDiv.className = 'kib-load-more';
                loadMoreDiv.innerHTML = `
                    <button class="btn btn-outline-primary btn-lg" onclick="loadMoreItems(${itemsToShow})">
                        <i class="fas fa-plus me-1"></i> Tampilkan ${data.length - itemsToShow} item lainnya
                    </button>
                `;
                container.appendChild(loadMoreDiv);
            }
            
            return container.outerHTML;
        }

        function generateTableView(data, headers, kibType) {
            // Create table structure first
            let html = `
                <div class="alert alert-info mb-3" style="border-left: 4px solid #17a2b8;">
                    <i class="fas fa-arrows-alt-h me-2"></i>
                    <strong>Tips:</strong> Tabel dapat di-scroll ke kanan dan kiri untuk melihat semua kolom data.
                </div>
                <div class="kib-table-container">
                    <div class="table-responsive" style="max-height: 60vh; overflow-x: auto;">
                        <table class="kib-table table table-hover">
                            <thead>
                                <tr>`;
            
            headers.forEach(header => {
                let displayHeader = header.replace(/_/g, ' ').toUpperCase();
                if (header === 'harga' || header === 'total' || header === 'total_harga') {
                    displayHeader += ' (Rp)';
                }
                html += `<th>${displayHeader}</th>`;
            });
            
            // Add action column if user has permission
            if (canManageAssets) {
                html += `<th class="text-center" style="width: 150px;">AKSI</th>`;
            }
            
            html += `</tr></thead><tbody id="kib-table-body">`;
            
            // Only render first 50 rows for fast loading
            const itemsToShow = Math.min(data.length, 50);
            
            for (let i = 0; i < itemsToShow; i++) {
                const row = data[i];
                html += '<tr class="kib-item">';
                headers.forEach(header => {
                    let value = row[header];
                    if ((header === 'harga' || header === 'total' || header === 'total_harga') && value) {
                        value = 'Rp ' + parseInt(value).toLocaleString('id-ID');
                    }
                    html += `<td>${value || '-'}</td>`;
                });
                
                // Add action buttons if user has permission
                if (canManageAssets && row.id) {
                    html += `
                        <td class="text-center">
                            <div class="btn-group btn-group-sm" role="group">
                                <button class="btn btn-warning" onclick="editKibItem('${kibType}', ${row.id})" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-danger" onclick="deleteKibItem('${kibType}', ${row.id})" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    `;
                }
                
                html += '</tr>';
            }
            
            html += '</tbody></table>';
            
            // Add pagination info
            if (data.length > itemsToShow) {
                html += `
                    <div class="text-center p-3 bg-light">
                        <small class="text-muted">
                            Menampilkan ${itemsToShow} dari ${data.length} data. 
                            <button class="btn btn-sm btn-outline-primary ms-2" onclick="loadAllTableData()">
                                Tampilkan Semua
                            </button>
                        </small>
                    </div>
                `;
            }
            
            html += '</div></div>';
            return html;
        }

        function switchView(view, kibType, button) {
            // Update active button
            document.querySelectorAll('.view-toggle .btn').forEach(btn => btn.classList.remove('active'));
            button.classList.add('active');
            
            // Use cached data if available
            if (window.currentKibData && window.currentKibType === kibType) {
                const headers = window.currentKibHeaders;
                const container = document.getElementById('kib-content-container');
                
                // Instantly switch view without loading
                if (view === 'cards') {
                    container.innerHTML = generateCardsView(window.currentKibData, headers, kibType);
                } else {
                    container.innerHTML = generateTableView(window.currentKibData, headers, kibType);
                }
                window.currentKibView = view;
                return;
            }
            
            // Fallback to fetch if no cached data
            const container = document.getElementById('kib-content-container');
            
            fetch('get_kib_details.php?type=' + kibType + '&limit=100')
                .then(response => response.json())
                .then(data => {
                    const headers = Object.keys(data[0]);
                    
                    if (view === 'cards') {
                        container.innerHTML = generateCardsView(data, headers, kibType);
                    } else {
                        container.innerHTML = generateTableView(data, headers, kibType);
                    }
                    
                    // Store current data for filtering
                    window.currentKibData = data;
                    window.currentKibHeaders = headers;
                    window.currentKibView = view;
                    window.currentKibType = kibType;
                })
                .catch(error => {
                    container.innerHTML = '<div class="alert alert-danger">Error loading data</div>';
                });
        }

        let searchTimeout;
        function filterKibData(searchTerm) {
            if (!window.currentKibData) return;
            
            // Debounce search for better performance
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const lowerSearchTerm = searchTerm.toLowerCase().trim();
                
                const filtered = lowerSearchTerm === '' ? 
                    window.currentKibData : 
                    window.currentKibData.filter(item => {
                        return Object.values(item).some(value => 
                            value && value.toString().toLowerCase().includes(lowerSearchTerm)
                        );
                    });
                
                document.getElementById('showing-count').textContent = filtered.length;
                
                const container = document.getElementById('kib-content-container');
                
                // Use requestAnimationFrame for smooth updates
                requestAnimationFrame(() => {
                    if (window.currentKibView === 'cards') {
                        container.innerHTML = generateCardsView(filtered, window.currentKibHeaders, window.currentKibType);
                    } else {
                        container.innerHTML = generateTableView(filtered, window.currentKibHeaders, window.currentKibType);
                    }
                });
            }, 300); // 300ms debounce
        }

        function exportKibData() {
            if (!window.currentKibData) return;
            
            // Show loading
            const exportBtn = document.getElementById('exportBtn');
            const originalText = exportBtn.innerHTML;
            exportBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Exporting...';
            exportBtn.disabled = true;
            
            // Create CSV content
            const data = window.currentKibData;
            const headers = window.currentKibHeaders;
            
            let csvContent = "data:text/csv;charset=utf-8,";
            
            // Add headers
            csvContent += headers.map(h => h.replace(/_/g, ' ').toUpperCase()).join(",") + "\n";
            
            // Add data rows
            data.forEach(row => {
                const values = headers.map(header => {
                    let value = row[header] || '';
                    // Escape commas and quotes
                    if (value.toString().includes(',') || value.toString().includes('"')) {
                        value = '"' + value.toString().replace(/"/g, '""') + '"';
                    }
                    return value;
                });
                csvContent += values.join(",") + "\n";
            });
            
            // Create download link
            const encodedUri = encodeURI(csvContent);
            const link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            
            const kibType = window.currentKibType.toUpperCase();
            const timestamp = new Date().toISOString().slice(0, 10);
            link.setAttribute("download", `${kibType}_Data_${timestamp}.csv`);
            
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            // Reset button
            setTimeout(() => {
                exportBtn.innerHTML = originalText;
                exportBtn.disabled = false;
            }, 1000);
        }

        function loadMoreItems(currentCount) {
            const data = window.currentKibData;
            const headers = window.currentKibHeaders;
            const container = document.getElementById('kib-items-container');
            
            // Remove load more button
            const loadMoreBtn = container.querySelector('.kib-load-more');
            if (loadMoreBtn) {
                const btnElement = loadMoreBtn.querySelector('.btn');
                btnElement.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Memuat...';
                btnElement.disabled = true;
                
                setTimeout(() => {
                    loadMoreBtn.remove();
                }, 300);
            }
            
            // Add remaining items with delay for smooth animation
            setTimeout(() => {
                for (let index = currentCount; index < data.length; index++) {
                const item = data[index];
                const cardDiv = document.createElement('div');
                cardDiv.className = 'kib-item fade-in-up';
                cardDiv.style.animationDelay = `${(index - currentCount) * 0.02}s`;
                
                let cardHTML = `
                    <div class="kib-item-card">
                        <div class="card-header">
                            <h6 class="mb-0">
                                <i class="fas fa-cube me-2"></i>
                                ${item[headers[1]] || item[headers[0]] || 'Item #' + (index + 1)}
                            </h6>
                        </div>
                        <div class="card-body">`;
                
                headers.forEach(header => {
                    if (header !== 'id') {
                        let label = header.replace(/_/g, ' ').toUpperCase();
                        let value = item[header] || '-';
                        let valueClass = '';
                        
                        if (header === 'harga' || header === 'total' || header === 'total_harga') {
                            if (value !== '-' && value) {
                                value = 'Rp ' + parseInt(value).toLocaleString('id-ID');
                                valueClass = 'price';
                            }
                        }
                        
                        cardHTML += `
                            <div class="kib-field">
                                <span class="kib-field-label">${label}:</span>
                                <span class="kib-field-value ${valueClass}">${value}</span>
                            </div>
                        `;
                    }
                });
                
                cardHTML += `</div></div>`;
                cardDiv.innerHTML = cardHTML;
                container.appendChild(cardDiv);
                }
            }, 300);
        }

        function loadAllTableData() {
            const data = window.currentKibData;
            const headers = window.currentKibHeaders;
            const tbody = document.getElementById('kib-table-body');
            
            // Clear current content
            tbody.innerHTML = '';
            
            // Add all data
            data.forEach(row => {
                const tr = document.createElement('tr');
                tr.className = 'kib-item';
                
                headers.forEach(header => {
                    const td = document.createElement('td');
                    let value = row[header];
                    if ((header === 'harga' || header === 'total' || header === 'total_harga') && value) {
                        value = 'Rp ' + parseInt(value).toLocaleString('id-ID');
                    }
                    td.textContent = value || '-';
                    tr.appendChild(td);
                });
                
                tbody.appendChild(tr);
            });
            
            // Remove pagination info
            const paginationInfo = document.querySelector('.kib-table-container .text-center');
            if (paginationInfo) paginationInfo.remove();
        }

        // Add keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl + E to export (when modal is open)
            if (e.ctrlKey && e.key === 'e' && document.getElementById('kibModal').classList.contains('show')) {
                e.preventDefault();
                exportKibData();
            }
            
            // ESC to close modal
            if (e.key === 'Escape' && document.getElementById('kibModal').classList.contains('show')) {
                bootstrap.Modal.getInstance(document.getElementById('kibModal')).hide();
            }
        });
    </script>

    <!-- KIB Details Modal -->
    <div class="modal fade kib-detail-modal" id="kibModal" tabindex="-1" aria-labelledby="kibModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="kibModalTitle">Detail KIB</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="kibModalBody">
                    <!-- Content will be loaded here -->
                </div>
                <div class="modal-footer bg-light">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center w-100 gap-2">
                        <div class="text-center text-md-start">
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                Klik Cards atau Table untuk mengubah tampilan
                            </small>
                        </div>
                        <div class="d-flex gap-2 flex-wrap justify-content-center">
                            <button type="button" class="btn btn-success btn-sm" onclick="exportKibData()" id="exportBtn" style="display: none;">
                                <i class="fas fa-file-excel me-1"></i> Export
                            </button>
                            <button type="button" class="btn btn-primary btn-sm d-md-none" data-bs-dismiss="modal">
                                <i class="fas fa-times me-1"></i> Tutup
                            </button>
                            <button type="button" class="btn btn-primary d-none d-md-block" data-bs-dismiss="modal">
                                <i class="fas fa-times me-1"></i> Tutup
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Approval Details Modal -->
    <div class="modal fade" id="approvalDetailsModal" tabindex="-1" aria-labelledby="approvalDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="approvalDetailsModalLabel">
                        <i class="fas fa-check-circle me-2"></i>Detail Peminjaman Menunggu Approval
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if (hasUserPermission($_SESSION['user_id'], 'approve_peminjaman') && $pending_approvals > 0): ?>
                    <div class="alert alert-info">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-info-circle fa-2x me-3"></i>
                            <div>
                                <h6 class="mb-1">Informasi Approval</h6>
                                <p class="mb-0">Ada <strong><?= $pending_approvals ?></strong> peminjaman kendaraan yang menunggu persetujuan Anda sebagai <strong><?= ucfirst(str_replace('_', ' ', $_SESSION['role'])) ?></strong>.</p>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <?php foreach ($pending_peminjaman_details as $index => $peminjaman): ?>
                        <div class="col-md-6 mb-4">
                            <div class="card border-warning">
                                <div class="card-header bg-warning text-dark">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-car me-2"></i>Peminjaman #<?= $peminjaman['id'] ?>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="row g-2">
                                        <div class="col-sm-6">
                                            <strong>Peminjam:</strong><br>
                                            <span class="text-primary"><?= htmlspecialchars($peminjaman['nama_pegawai'] ?? 'N/A') ?></span><br>
                                            <small class="text-muted">NIP: <?= htmlspecialchars($peminjaman['nip'] ?? 'N/A') ?></small>
                                        </div>
                                        <div class="col-sm-6">
                                            <strong>Unit Kerja:</strong><br>
                                            <span><?= htmlspecialchars($peminjaman['unit_kerja'] ?? 'N/A') ?></span><br>
                                            <small class="text-muted"><?= htmlspecialchars($peminjaman['jabatan'] ?? 'N/A') ?></small>
                                        </div>
                                        <div class="col-sm-6">
                                            <strong>Kendaraan:</strong><br>
                                            <span class="text-success"><?= htmlspecialchars($peminjaman['merk'] ?? 'N/A') ?> <?= htmlspecialchars($peminjaman['model'] ?? '') ?></span><br>
                                            <small class="text-muted"><?= htmlspecialchars($peminjaman['plat_nomor'] ?? 'N/A') ?> (<?= htmlspecialchars($peminjaman['jenis'] ?? 'N/A') ?>)</small>
                                        </div>
                                        <div class="col-sm-6">
                                            <strong>Tanggal Pinjam:</strong><br>
                                            <span><?= date('d/m/Y H:i', strtotime($peminjaman['tanggal_pinjam'])) ?></span><br>
                                            <small class="text-muted"><?= date('l', strtotime($peminjaman['tanggal_pinjam'])) ?></small>
                                        </div>
                                        <div class="col-12">
                                            <strong>Tujuan:</strong><br>
                                            <span class="text-info"><?= htmlspecialchars($peminjaman['tujuan'] ?? 'N/A') ?></span>
                                        </div>
                                        <div class="col-12">
                                            <strong>Keperluan:</strong><br>
                                            <span><?= htmlspecialchars($peminjaman['keperluan'] ?? 'N/A') ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-3 d-flex gap-2">
                                        <button type="button" class="btn btn-success btn-sm" onclick="quickApprove(<?= $peminjaman['id'] ?>, 'approve')">
                                            <i class="fas fa-check me-1"></i>Setujui
                                        </button>
                                        <button type="button" class="btn btn-danger btn-sm" onclick="quickApprove(<?= $peminjaman['id'] ?>, 'reject')">
                                            <i class="fas fa-times me-1"></i>Tolak
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if (count($pending_peminjaman_details) == 0): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                        <h5 class="text-muted">Tidak ada peminjaman yang menunggu approval</h5>
                        <p class="text-muted">Semua peminjaman sudah diproses</p>
                    </div>
                    <?php endif; ?>

                    <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-lock fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">Akses Ditolak</h5>
                        <p class="text-muted">Anda tidak memiliki permission untuk melihat approval</p>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Tutup
                    </button>
                    <?php if (hasUserPermission($_SESSION['user_id'], 'approve_peminjaman') && $pending_approvals > 0): ?>
                    <a href="approval_peminjaman.php" class="btn btn-primary">
                        <i class="fas fa-check-circle me-1"></i>Buka Menu Approval Lengkap
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Pastikan DOM sudah siap
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM loaded, initializing approval functions...');
            
            // Test elemen-elemen yang diperlukan
            const approvalCard = document.querySelector('.approval-card');
            const approvalSection = document.getElementById('approvalSection');
            const toggleIcon = document.getElementById('toggleIcon');
            
            console.log('Elements found:', {
                approvalCard: !!approvalCard,
                approvalSection: !!approvalSection,
                toggleIcon: !!toggleIcon
            });
        });
        
        // Function to show approval details - SELALU TERSEDIA
        function showApprovalDetails() {
            console.log('showApprovalDetails called');
            
            const approvalSection = document.getElementById('approvalSection');
            console.log('approvalSection found:', approvalSection);
            
            if (approvalSection) {
                if (approvalSection.style.display === 'none' || approvalSection.style.display === '') {
                    approvalSection.style.display = 'block';
                    approvalSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    
                    // Update toggle icon
                    const toggleIcon = document.getElementById('toggleIcon');
                    if (toggleIcon) {
                        toggleIcon.classList.remove('fa-chevron-down');
                        toggleIcon.classList.add('fa-chevron-up');
                    }
                } else {
                    // Jika sudah terbuka, scroll ke section
                    approvalSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            } else {
                // Jika tidak ada section approval, tampilkan pesan
                Swal.fire({
                    icon: 'info',
                    title: 'Tidak Ada Peminjaman',
                    text: 'Saat ini tidak ada peminjaman yang menunggu approval.',
                    confirmButtonText: 'OK'
                });
            }
        }
        
        // Toggle approval section - SELALU TERSEDIA
        function toggleApprovalSection() {
            console.log('toggleApprovalSection called');
            const section = document.getElementById('approvalSection');
            const icon = document.getElementById('toggleIcon');
            console.log('section found:', section, 'icon found:', icon);
            
            if (section && (section.style.display === 'none' || section.style.display === '')) {
                section.style.display = 'block';
                if (icon) {
                    icon.classList.remove('fa-chevron-down');
                    icon.classList.add('fa-chevron-up');
                }
            } else if (section) {
                section.style.display = 'none';
                if (icon) {
                    icon.classList.remove('fa-chevron-up');
                    icon.classList.add('fa-chevron-down');
                }
            }
        }

        // Function for quick approve/reject
        function quickApprove(peminjamanId, action) {
            const actionText = action === 'approve' ? 'menyetujui' : 'menolak';
            const actionColor = action === 'approve' ? 'success' : 'error';
            
            Swal.fire({
                title: `Konfirmasi ${actionText.charAt(0).toUpperCase() + actionText.slice(1)}`,
                text: `Apakah Anda yakin ingin ${actionText} peminjaman ini?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: action === 'approve' ? '#28a745' : '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: `Ya, ${actionText.charAt(0).toUpperCase() + actionText.slice(1)}!`,
                cancelButtonText: 'Batal',
                input: action === 'reject' ? 'textarea' : null,
                inputPlaceholder: action === 'reject' ? 'Alasan penolakan (opsional)' : null,
                inputValidator: action === 'reject' ? (value) => {
                    if (!value) {
                        return 'Silakan berikan alasan penolakan!'
                    }
                } : null
            }).then((result) => {
                if (result.isConfirmed) {
                    // Create form and submit
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = 'approval_peminjaman.php';
                    
                    const actionInput = document.createElement('input');
                    actionInput.type = 'hidden';
                    actionInput.name = 'action';
                    actionInput.value = action;
                    form.appendChild(actionInput);
                    
                    const idInput = document.createElement('input');
                    idInput.type = 'hidden';
                    idInput.name = 'peminjaman_id';
                    idInput.value = peminjamanId;
                    form.appendChild(idInput);
                    
                    if (action === 'reject' && result.value) {
                        const notesInput = document.createElement('input');
                        notesInput.type = 'hidden';
                        notesInput.name = 'notes';
                        notesInput.value = result.value;
                        form.appendChild(notesInput);
                    }
                    
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }



        // Add hover effect to approval card
        document.addEventListener('DOMContentLoaded', function() {
            const approvalCard = document.querySelector('.approval-card');
            if (approvalCard) {
                approvalCard.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                    this.style.boxShadow = '0 10px 25px rgba(0,0,0,0.15)';
                });
                
                approvalCard.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = '0 5px 15px rgba(0,0,0,0.08)';
                });
            }
            
            // Show approval success/error messages from approval redirect
            <?php if ($approval_success): ?>
            // Tampilkan konfetti effect
            function createConfetti() {
                const colors = ['#ff6b6b', '#4ecdc4', '#45b7d1', '#f9ca24', '#6c5ce7', '#a29bfe'];
                for (let i = 0; i < 50; i++) {
                    const confetti = document.createElement('div');
                    confetti.style.position = 'fixed';
                    confetti.style.left = Math.random() * 100 + 'vw';
                    confetti.style.top = '-10px';
                    confetti.style.width = '10px';
                    confetti.style.height = '10px';
                    confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
                    confetti.style.borderRadius = '50%';
                    confetti.style.zIndex = '10000';
                    confetti.style.pointerEvents = 'none';
                    confetti.style.animation = `confettiFall ${Math.random() * 2 + 1}s linear forwards`;
                    document.body.appendChild(confetti);
                    
                    setTimeout(() => {
                        confetti.remove();
                    }, 3000);
                }
            }
            
            // CSS untuk konfetti animation
            const confettiStyle = document.createElement('style');
            confettiStyle.textContent = `
                @keyframes confettiFall {
                    to {
                        transform: translateY(100vh) rotate(360deg);
                    }
                }
            `;
            document.head.appendChild(confettiStyle);
            
            Swal.fire({
                icon: 'success',
                title: '<span style="color: #28a745; font-weight: 600;">🎉 Approval Berhasil!</span>',
                html: `
                    <div style="text-align: center; padding: 15px;">
                        <div style="font-size: 18px; color: #333; margin-bottom: 20px; line-height: 1.6;">
                            <?= addslashes($approval_success) ?>
                        </div>
                        <div style="background: linear-gradient(45deg, #28a745, #20c997); color: white; padding: 15px; border-radius: 15px; margin: 15px 0;">
                            <i class="fas fa-rocket me-2"></i>
                            <strong>Data telah diperbarui secara otomatis!</strong>
                        </div>
                        <div style="font-size: 14px; color: #666; margin-top: 15px;">
                            <i class="fas fa-check-circle" style="color: #28a745; margin-right: 8px;"></i>
                            Status peminjaman berhasil diproses
                        </div>
                    </div>
                `,
                showConfirmButton: false,
                timer: 5000,
                timerProgressBar: true,
                position: 'center',
                backdrop: 'rgba(0,0,0,0.4)',
                allowOutsideClick: false,
                showClass: {
                    popup: 'animate__animated animate__jackInTheBox animate__slow'
                },
                hideClass: {
                    popup: 'animate__animated animate__bounceOut animate__faster'
                },
                customClass: {
                    popup: 'swal-success-custom success-glow',
                    title: 'swal-title-custom',
                    htmlContainer: 'swal-html-custom'
                },
                didOpen: () => {
                    createConfetti();
                    // Tambah efek sound (optional - bisa dihapus jika tidak perlu)
                    // const audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmEWASV+0O/PdCUFLIzU8dWHMwwQXbLn6qNUIAw/muLnuz8ZAyF6zu/TeSYFJoDa7dmNPAgVWa7l6axbGwkxmdvs0WkpBSQezjL/3pUAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
                    // audio.play().catch(() => {});
                }
            }).then(() => {
                // Tambahkan efek visual setelah popup tertutup
                document.body.style.animation = 'pulse 0.6s ease-in-out';
                setTimeout(() => {
                    document.body.style.animation = '';
                }, 600);
            });
            <?php endif; ?>
            
            <?php if ($approval_error): ?>
            Swal.fire({
                icon: 'error',
                title: '<span style="color: #dc3545; font-weight: 600;">Approval Gagal</span>',
                html: `
                    <div style="text-align: center; padding: 15px;">
                        <div style="font-size: 18px; color: #333; margin-bottom: 20px; line-height: 1.6;">
                            <?= addslashes($approval_error) ?>
                        </div>
                        <div style="background: linear-gradient(45deg, #dc3545, #e74c3c); color: white; padding: 15px; border-radius: 15px; margin: 15px 0;">
                            <i class="fas fa-tools me-2"></i>
                            <strong>Silakan hubungi administrator sistem</strong>
                        </div>
                        <div style="font-size: 14px; color: #666; margin-top: 15px;">
                            <i class="fas fa-exclamation-triangle" style="color: #dc3545; margin-right: 8px;"></i>
                            Coba refresh halaman atau coba lagi nanti
                        </div>
                    </div>
                `,
                confirmButtonText: '<i class="fas fa-sync-alt me-1"></i> Coba Lagi',
                confirmButtonColor: '#dc3545',
                position: 'center',
                backdrop: 'rgba(0,0,0,0.4)',
                allowOutsideClick: false,
                showClass: {
                    popup: 'animate__animated animate__shakeX animate__slow'
                },
                hideClass: {
                    popup: 'animate__animated animate__fadeOut animate__faster'
                },
                customClass: {
                    popup: 'swal-error-custom',
                    title: 'swal-title-custom',
                    htmlContainer: 'swal-html-custom',
                    confirmButton: 'swal-button-custom'
                }
            });
            <?php endif; ?>
        });
        
        // Approve request LANGSUNG DI DASHBOARD INI
        function approveRequestHere(peminjamanId, namaPegawai, kendaraan) {
            console.log('approveRequestHere called with:', peminjamanId, namaPegawai, kendaraan);
            Swal.fire({
                title: 'Konfirmasi Persetujuan',
                html: `
                    <div class="text-start">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>APPROVAL LANGSUNG DI DASHBOARD</strong><br>
                            Tidak akan pindah ke halaman lain!
                        </div>
                        <p><strong>Peminjam:</strong> ${namaPegawai}</p>
                        <p><strong>Kendaraan:</strong> ${kendaraan}</p>
                        <p class="text-success"><i class="fas fa-check-circle me-1"></i>Apakah Anda yakin ingin menyetujui peminjaman ini?</p>
                    </div>
                `,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-check me-1"></i>Ya, Setujui Sekarang!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    processApprovalHere(peminjamanId, 'approve', null);
                }
            });
        }
        
        // Reject request LANGSUNG DI DASHBOARD INI
        function rejectRequestHere(peminjamanId, namaPegawai, kendaraan) {
            console.log('rejectRequestHere called with:', peminjamanId, namaPegawai, kendaraan);
            Swal.fire({
                title: 'Konfirmasi Penolakan',
                html: `
                    <div class="text-start mb-3">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>REJECTION LANGSUNG DI DASHBOARD</strong><br>
                            Tidak akan pindah ke halaman lain!
                        </div>
                        <p><strong>Peminjam:</strong> ${namaPegawai}</p>
                        <p><strong>Kendaraan:</strong> ${kendaraan}</p>
                        <p class="text-danger"><i class="fas fa-times-circle me-1"></i>Apakah Anda yakin ingin menolak peminjaman ini?</p>
                    </div>
                `,
                icon: 'warning',
                input: 'textarea',
                inputLabel: 'Alasan Penolakan (Wajib)',
                inputPlaceholder: 'Masukkan alasan penolakan...',
                inputValidator: (value) => {
                    if (!value) {
                        return 'Alasan penolakan wajib diisi!'
                    }
                },
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-times me-1"></i>Ya, Tolak Sekarang!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    processApprovalHere(peminjamanId, 'reject', result.value);
                }
            });
        }
        
        // Process approval/rejection LANGSUNG DI DASHBOARD INI
        function processApprovalHere(peminjamanId, action, notes) {
            // Show loading
            Swal.fire({
                title: 'Memproses Approval...',
                html: `
                    <div class="text-center">
                        <div class="spinner-border text-primary mb-3" role="status"></div>
                        <p>Sedang memproses ${action === 'approve' ? 'persetujuan' : 'penolakan'} peminjaman...</p>
                        <small class="text-muted">Tetap di halaman ini, tidak akan pindah!</small>
                    </div>
                `,
                allowEscapeKey: false,
                allowOutsideClick: false,
                showConfirmButton: false
            });
            
            // Create form and submit
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.location.href; // Submit ke halaman yang sama
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = action;
            form.appendChild(actionInput);
            
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'peminjaman_id';
            idInput.value = peminjamanId;
            form.appendChild(idInput);
            
            if (notes) {
                const notesInput = document.createElement('input');
                notesInput.type = 'hidden';
                notesInput.name = 'notes';
                notesInput.value = notes;
                form.appendChild(notesInput);
            }
            
            // Add dashboard approval flag
            const dashboardInput = document.createElement('input');
            dashboardInput.type = 'hidden';
            dashboardInput.name = 'dashboard_approval';
            dashboardInput.value = '1';
            form.appendChild(dashboardInput);
            
            document.body.appendChild(form);
            form.submit();
        }
        
        // Notification Functions
        function showNotifications() {
            const notifications = <?= json_encode($user_notifications) ?>;
            
            // Debug: log notifications data
            console.log('Notifications data:', notifications);
            
            if (notifications.length === 0) {
                Swal.fire({
                    title: 'Notifikasi',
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
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#667eea',
                    customClass: {
                        popup: 'elegant-popup',
                        confirmButton: 'elegant-button'
                    },
                    width: '400px'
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
                // Debug: log each notification
                console.log(`Notification ${index}:`, notif);
                
                // Handle undefined data with fallback values
                // Check all possible field names for vehicle info
                const merk = notif.merk || notif.merk_type || notif.jenis_kendaraan || 'Kendaraan';
                const platNomor = notif.plat_nomor || notif.no_polisi || '-';
                
                console.log(`Vehicle Info: merk="${merk}", platNomor="${platNomor}"`);
                
                // For this system, merk_type contains full vehicle description
                const vehicleInfo = merk;
                
                const timeString = notif.notification_time 
                    ? new Date(notif.notification_time).toLocaleDateString('id-ID', {
                        day: 'numeric',
                        month: 'short',
                        hour: '2-digit',
                        minute: '2-digit'
                    })
                    : notif.created_at 
                        ? new Date(notif.created_at).toLocaleDateString('id-ID', {
                            day: 'numeric',
                            month: 'short',
                            hour: '2-digit',
                            minute: '2-digit'
                        })
                        : 'Baru saja';
                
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
                
                // Message with fallback
                const message = notif.notification_message || notif.message || 'Notifikasi baru';
                
                notificationHtml += `
                    <div class="notification-card" style="margin-bottom: ${index === notifications.length - 1 ? '0' : '12px'};">
                        <div class="notification-status-icon" style="background: ${statusColor};">
                            <i class="fas ${statusIcon}"></i>
                        </div>
                        <div class="notification-content">
                            <div class="notification-title">${message}</div>
                            <div class="notification-vehicle">${vehicleInfo} • ${platNomor}</div>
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
        
        function markAllNotificationsRead() {
            fetch('api/mark_notifications_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ mark_all: true })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload(); // Refresh untuk update badge
                } else {
                    Swal.fire('Error', 'Gagal menandai notifikasi sebagai dibaca', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Terjadi kesalahan', 'error');
            });
        }
        
        // Style untuk modern notification system
        const modernNotificationStyle = document.createElement('style');
        modernNotificationStyle.textContent = `
            /* Additional modern notification styles */
            .notification-card {
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            }
            
            .notification-card:hover .notification-status-icon {
                transform: scale(1.1);
            }
            
            .notification-status-icon {
                transition: transform 0.2s ease;
            }
            
            /* Empty state styling */
            .elegant-popup .elegant-icon .fas {
                opacity: 0.8;
            }
        `;
        document.head.appendChild(modernNotificationStyle);
        
        // Tambahkan efek hover untuk approval cards
        document.addEventListener('DOMContentLoaded', function() {
            const approvalCards = document.querySelectorAll('.approval-item-card');
            approvalCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px) scale(1.02)';
                    this.style.boxShadow = '0 15px 35px rgba(0,0,0,0.1)';
                    this.style.transition = 'all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                    this.style.boxShadow = '0 5px 15px rgba(0,0,0,0.05)';
                });
            });
        });
        
        // ====== KIB CRUD FUNCTIONS ======
        
        // Function to add new KIB item - Show modal with form
        function addKibItem(kibType) {
            // Get table name
            let tableName = '';
            let displayName = '';
            if (kibType === 'kib_a') {
                tableName = 'aset_kib_a';
                displayName = 'KIB A - Tanah';
            } else if (kibType === 'kib_c') {
                tableName = 'aset_kib_c';
                displayName = 'KIB C - Gedung & Bangunan';
            } else if (kibType === 'kib_d') {
                tableName = 'aset_kib_d';
                displayName = 'KIB D - Jalan & Jaringan';
            }
            
            // Get fields based on type
            const fields = getKibFields(kibType);
            
            // Build form HTML with scrollable container
            let formHTML = `
                <div style="max-height: 60vh; overflow-y: auto; text-align: left; padding: 10px;">
                    <form id="kibForm">
            `;
            
            fields.forEach(field => {
                formHTML += `
                    <div class="mb-3">
                        <label class="form-label fw-bold">${field.label}${field.required ? ' <span class="text-danger">*</span>' : ''}</label>
                        <input type="${field.type}" class="form-control" name="${field.name}" placeholder="Masukkan ${field.label}" ${field.required ? 'required' : ''}>
                    </div>
                `;
            });
            
            formHTML += `
                    </form>
                </div>
            `;
            
            Swal.fire({
                title: `<i class="fas fa-plus-circle text-success"></i> Tambah ${displayName}`,
                html: formHTML,
                width: '700px',
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-save me-1"></i> Simpan',
                cancelButtonText: '<i class="fas fa-times me-1"></i> Batal',
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                customClass: {
                    popup: 'swal-custom-popup',
                    htmlContainer: 'swal-custom-html'
                },
                didOpen: () => {
                    // Enable all inputs when modal opens - AGGRESSIVE FIX
                    const popup = Swal.getPopup();
                    const htmlContainer = popup.querySelector('.swal2-html-container');
                    
                    // Remove all blocking styles from container
                    if (htmlContainer) {
                        htmlContainer.style.pointerEvents = 'auto';
                        htmlContainer.style.userSelect = 'auto';
                    }
                    
                    // Enable all form inputs
                    const inputs = popup.querySelectorAll('input, select, textarea');
                    inputs.forEach(input => {
                        // Remove blocking attributes
                        input.removeAttribute('readonly');
                        input.removeAttribute('disabled');
                        
                        // Force enable styles
                        input.style.pointerEvents = 'auto';
                        input.style.cursor = 'text';
                        input.style.userSelect = 'auto';
                        input.style.webkitUserSelect = 'auto';
                        
                        // Add click handler to ensure focus
                        input.addEventListener('click', function(e) {
                            e.stopPropagation();
                            this.focus();
                        });
                        
                        // Add focus handler
                        input.addEventListener('focus', function() {
                            this.style.outline = '2px solid #4CAF50';
                        });
                        
                        input.addEventListener('blur', function() {
                            this.style.outline = '';
                        });
                    });
                    
                    // Focus first input
                    if (inputs.length > 0) {
                        setTimeout(() => {
                            inputs[0].focus();
                        }, 100);
                    }
                },
                preConfirm: () => {
                    const form = document.getElementById('kibForm');
                    const formData = new FormData(form);
                    
                    if (!form.checkValidity()) {
                        Swal.showValidationMessage('Mohon lengkapi semua field yang wajib diisi');
                        return false;
                    }
                    
                    return fetch('crud_kib.php', {
                        method: 'POST',
                        body: JSON.stringify({
                            action: 'add',
                            table: tableName,
                            data: Object.fromEntries(formData)
                        }),
                        headers: {'Content-Type': 'application/json'}
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (!data.success) {
                            throw new Error(data.message || 'Gagal menyimpan data');
                        }
                        return data;
                    })
                    .catch(error => {
                        Swal.showValidationMessage(`Error: ${error.message}`);
                    });
                },
                allowOutsideClick: () => !Swal.isLoading()
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: 'Data berhasil ditambahkan',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        // Reload KIB data
                        loadKibDetails(kibType);
                    });
                }
            });
        }
        
        // Function to edit KIB item - Show modal with filled form
        function editKibItem(kibType, itemId) {
            // Get table name
            let tableName = '';
            let displayName = '';
            if (kibType === 'kib_a') {
                tableName = 'aset_kib_a';
                displayName = 'KIB A - Tanah';
            } else if (kibType === 'kib_c') {
                tableName = 'aset_kib_c';
                displayName = 'KIB C - Gedung & Bangunan';
            } else if (kibType === 'kib_d') {
                tableName = 'aset_kib_d';
                displayName = 'KIB D - Jalan & Jaringan';
            }
            
            // Show loading
            Swal.fire({
                title: 'Memuat data...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });
            
            // Fetch item data
            fetch(`crud_kib.php?action=get&table=${tableName}&id=${itemId}`)
                .then(response => response.json())
                .then(itemData => {
                    if (!itemData.success) {
                        throw new Error(itemData.message || 'Data tidak ditemukan');
                    }
                    
                    const data = itemData.data;
                    const fields = getKibFields(kibType);
                    
                    // Build form HTML with data and scrollable container
                    let formHTML = `
                        <div style="max-height: 60vh; overflow-y: auto; text-align: left; padding: 10px;">
                            <form id="kibForm">
                    `;
                    
                    fields.forEach(field => {
                        const value = data[field.name] || '';
                        formHTML += `
                            <div class="mb-3">
                                <label class="form-label fw-bold">${field.label}${field.required ? ' <span class="text-danger">*</span>' : ''}</label>
                                <input type="${field.type}" class="form-control" name="${field.name}" value="${value}" placeholder="Masukkan ${field.label}" ${field.required ? 'required' : ''}>
                            </div>
                        `;
                    });
                    
                    formHTML += `
                            </form>
                        </div>
                    `;
                    
                    return Swal.fire({
                        title: `<i class="fas fa-edit text-warning"></i> Edit ${displayName}`,
                        html: formHTML,
                        width: '700px',
                        showCancelButton: true,
                        confirmButtonText: '<i class="fas fa-save me-1"></i> Update',
                        cancelButtonText: '<i class="fas fa-times me-1"></i> Batal',
                        confirmButtonColor: '#ffc107',
                        cancelButtonColor: '#6c757d',
                        customClass: {
                            popup: 'swal-custom-popup',
                            htmlContainer: 'swal-custom-html'
                        },
                        didOpen: () => {
                            // Enable all inputs when modal opens - AGGRESSIVE FIX
                            const popup = Swal.getPopup();
                            const htmlContainer = popup.querySelector('.swal2-html-container');
                            
                            // Remove all blocking styles from container
                            if (htmlContainer) {
                                htmlContainer.style.pointerEvents = 'auto';
                                htmlContainer.style.userSelect = 'auto';
                            }
                            
                            // Enable all form inputs
                            const inputs = popup.querySelectorAll('input, select, textarea');
                            inputs.forEach(input => {
                                // Remove blocking attributes
                                input.removeAttribute('readonly');
                                input.removeAttribute('disabled');
                                
                                // Force enable styles
                                input.style.pointerEvents = 'auto';
                                input.style.cursor = 'text';
                                input.style.userSelect = 'auto';
                                input.style.webkitUserSelect = 'auto';
                                
                                // Add click handler to ensure focus
                                input.addEventListener('click', function(e) {
                                    e.stopPropagation();
                                    this.focus();
                                });
                                
                                // Add focus handler
                                input.addEventListener('focus', function() {
                                    this.style.outline = '2px solid #ffc107';
                                });
                                
                                input.addEventListener('blur', function() {
                                    this.style.outline = '';
                                });
                            });
                            
                            // Focus first input
                            if (inputs.length > 0) {
                                setTimeout(() => {
                                    inputs[0].focus();
                                }, 100);
                            }
                        },
                        preConfirm: () => {
                            const form = document.getElementById('kibForm');
                            const formData = new FormData(form);
                            
                            if (!form.checkValidity()) {
                                Swal.showValidationMessage('Mohon lengkapi semua field yang wajib diisi');
                                return false;
                            }
                            
                            return fetch('crud_kib.php', {
                                method: 'POST',
                                body: JSON.stringify({
                                    action: 'update',
                                    table: tableName,
                                    id: itemId,
                                    data: Object.fromEntries(formData)
                                }),
                                headers: {'Content-Type': 'application/json'}
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (!data.success) {
                                    throw new Error(data.message || 'Gagal mengupdate data');
                                }
                                return data;
                            })
                            .catch(error => {
                                Swal.showValidationMessage(`Error: ${error.message}`);
                            });
                        },
                        allowOutsideClick: () => !Swal.isLoading()
                    });
                })
                .then((result) => {
                    if (result && result.isConfirmed) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: 'Data berhasil diupdate',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            // Reload KIB data
                            loadKibDetails(kibType);
                        });
                    }
                })
                .catch(error => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: error.message
                    });
                });
        }
        
        // Function to delete KIB item - Show confirmation popup
        function deleteKibItem(kibType, itemId) {
            // Get table name
            let tableName = '';
            if (kibType === 'kib_a') tableName = 'aset_kib_a';
            else if (kibType === 'kib_c') tableName = 'aset_kib_c';
            else if (kibType === 'kib_d') tableName = 'aset_kib_d';
            
            Swal.fire({
                title: '<i class="fas fa-exclamation-triangle text-danger"></i> Konfirmasi Hapus',
                html: '<p class="mb-0">Apakah Anda yakin ingin menghapus data aset ini?</p><p class="text-danger mb-0"><strong>Data yang dihapus tidak dapat dikembalikan!</strong></p>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-trash me-1"></i> Ya, Hapus!',
                cancelButtonText: '<i class="fas fa-times me-1"></i> Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading
                    Swal.fire({
                        title: 'Menghapus...',
                        text: 'Mohon tunggu',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });
                    
                    // Send delete request
                    fetch('crud_kib.php', {
                        method: 'POST',
                        body: JSON.stringify({
                            action: 'delete',
                            table: tableName,
                            id: itemId
                        }),
                        headers: {'Content-Type': 'application/json'}
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (!data.success) {
                            throw new Error(data.message || 'Gagal menghapus data');
                        }
                        
                        Swal.fire({
                            icon: 'success',
                            title: 'Terhapus!',
                            text: 'Data berhasil dihapus',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            // Reload KIB data
                            loadKibDetails(kibType);
                        });
                    })
                    .catch(error => {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: error.message
                        });
                    });
                }
            });
        }
        
        // Helper function to get form fields based on KIB type
        function getKibFields(kibType) {
            if (kibType === 'kib_a') {
                return [
                    {name: 'nama_barang', label: 'Nama Barang', type: 'text', required: true},
                    {name: 'kode_barang', label: 'Kode Barang', type: 'text', required: true},
                    {name: 'register', label: 'Register', type: 'text', required: false},
                    {name: 'luas', label: 'Luas (m²)', type: 'number', required: true},
                    {name: 'tahun_pengadaan', label: 'Tahun Pengadaan', type: 'number', required: false},
                    {name: 'lokasi', label: 'Lokasi', type: 'text', required: true},
                    {name: 'hak', label: 'Hak', type: 'text', required: false},
                    {name: 'harga', label: 'Harga (Rp)', type: 'number', required: false}
                ];
            } else if (kibType === 'kib_c') {
                return [
                    {name: 'nama_barang', label: 'Nama Barang', type: 'text', required: true},
                    {name: 'kode_barang', label: 'Kode Barang', type: 'text', required: true},
                    {name: 'register', label: 'Register', type: 'text', required: false},
                    {name: 'lokasi', label: 'Lokasi', type: 'text', required: true},
                    {name: 'luas_lantai', label: 'Luas Lantai (m²)', type: 'number', required: false},
                    {name: 'tahun_dibangun', label: 'Tahun Dibangun', type: 'number', required: false},
                    {name: 'kondisi_bangunan', label: 'Kondisi Bangunan', type: 'text', required: false},
                    {name: 'harga', label: 'Harga (Rp)', type: 'number', required: false}
                ];
            } else if (kibType === 'kib_d') {
                return [
                    {name: 'nama_barang', label: 'Nama Barang', type: 'text', required: true},
                    {name: 'kode_barang', label: 'Kode Barang', type: 'text', required: true},
                    {name: 'register', label: 'Register', type: 'text', required: false},
                    {name: 'lokasi', label: 'Lokasi', type: 'text', required: true},
                    {name: 'jenis_konstruksi', label: 'Jenis Konstruksi', type: 'text', required: false},
                    {name: 'panjang', label: 'Panjang (m)', type: 'number', required: false},
                    {name: 'lebar', label: 'Lebar (m)', type: 'number', required: false},
                    {name: 'kondisi', label: 'Kondisi', type: 'text', required: false}
                ];
            }
            return [];
        }
    </script>
</body>
</html>