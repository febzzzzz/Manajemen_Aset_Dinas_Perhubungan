<?php
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../includes/return_alerts.php';
require_once '../includes/notification_consistency.php';
require_once '../includes/logo_functions.php';
requireUser();

// Check if required columns exist and add them if necessary
try {
    $stmt = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'peminjaman' AND COLUMN_NAME = 'returned_by_user'");
    $stmt->execute();
    $column_exists = $stmt->fetch();
    
    if (!$column_exists) {
        // Column doesn't exist, add it
        try {
            $pdo->exec("ALTER TABLE peminjaman 
                        ADD COLUMN returned_by_user TINYINT(1) DEFAULT 0,
                        ADD COLUMN kondisi_kembali VARCHAR(50) DEFAULT NULL,
                        ADD COLUMN keterangan_kembali TEXT DEFAULT NULL,
                        ADD COLUMN km_akhir INT(11) DEFAULT NULL");
        } catch (PDOException $e2) {
            // Handle error if ALTER fails
            error_log("Failed to add columns: " . $e2->getMessage());
        }
    } else {
        // Check if km_akhir column exists
        $stmt_km = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'peminjaman' AND COLUMN_NAME = 'km_akhir'");
        $stmt_km->execute();
        $km_column_exists = $stmt_km->fetch();
        
        if (!$km_column_exists) {
            try {
                $pdo->exec("ALTER TABLE peminjaman ADD COLUMN km_akhir INT(11) DEFAULT NULL");
            } catch (PDOException $e3) {
                error_log("Failed to add km_akhir column: " . $e3->getMessage());
            }
        }
    }
} catch (PDOException $e) {
    // Handle error if table check fails
    error_log("Failed to check columns: " . $e->getMessage());
}

// Get current user's pegawai_id
$stmt_user = $pdo->prepare("SELECT pegawai_id FROM users WHERE id = ?");
$stmt_user->execute([$_SESSION['user_id']]);
$user_data = $stmt_user->fetch();

// Handle different role permissions for viewing history
$pegawai_id = $user_data['pegawai_id'] ?? null;
$user_role = $_SESSION['role'] ?? 'pegawai';

// PENTING: Setiap user hanya bisa melihat riwayat mereka sendiri
// Kecuali jika ada parameter khusus untuk admin view (tidak diimplementasikan disini)
$can_view_all = false; // Disabled untuk memastikan setiap user hanya lihat data sendiri

if (!$pegawai_id) {
    die("Error: Data pegawai tidak ditemukan untuk user ini. Silakan hubungi administrator.");
}

// Handle return vehicle
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'return_vehicle') {
    try {
        $peminjaman_id = $_POST['peminjaman_id'];
        $kondisi_kembali = $_POST['kondisi_kembali'];
        $keterangan_kembali = $_POST['keterangan_kembali'] ?? '';
        $km_akhir = isset($_POST['km_akhir']) && $_POST['km_akhir'] !== '' ? intval($_POST['km_akhir']) : null;
        
        // Verify this peminjaman belongs to current user and is active
        $stmt_verify = $pdo->prepare("
            SELECT p.kendaraan_id, p.status,
                   (SELECT p2.km_akhir 
                    FROM peminjaman p2 
                    WHERE p2.kendaraan_id = p.kendaraan_id 
                    AND p2.km_akhir IS NOT NULL 
                    AND p2.km_akhir > 0
                    AND p2.id < p.id
                    ORDER BY p2.tanggal_kembali DESC, p2.id DESC 
                    LIMIT 1) as km_terakhir_sebelumnya
            FROM peminjaman p
            WHERE p.id = ? AND p.pegawai_id = ? AND p.status = 'dipinjam'
        ");
        $stmt_verify->execute([$peminjaman_id, $pegawai_id]);
        $peminjaman_data = $stmt_verify->fetch();
        
        if (!$peminjaman_data) {
            throw new Exception("Peminjaman tidak valid atau sudah dikembalikan.");
        }
        
        // Validasi KM: KM akhir tidak boleh lebih rendah dari KM sebelumnya
        if ($km_akhir !== null && $peminjaman_data['km_terakhir_sebelumnya'] !== null) {
            if ($km_akhir < $peminjaman_data['km_terakhir_sebelumnya']) {
                throw new Exception("KM akhir (" . number_format($km_akhir, 0, ',', '.') . " km) tidak boleh lebih rendah dari KM sebelumnya (" . number_format($peminjaman_data['km_terakhir_sebelumnya'], 0, ',', '.') . " km). Harap periksa kembali input KM Anda.");
            }
        }
        
        $pdo->beginTransaction();
        
        // Check if columns exist before using them - use buffered query
        $stmt_columns = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'peminjaman'");
        $stmt_columns->execute();
        $columns_result = $stmt_columns->fetchAll(PDO::FETCH_COLUMN);
        
        $has_returned_by_user = in_array('returned_by_user', $columns_result);
        $has_kondisi_kembali = in_array('kondisi_kembali', $columns_result);
        $has_keterangan_kembali = in_array('keterangan_kembali', $columns_result);
        $has_km_akhir = in_array('km_akhir', $columns_result);
        
        // Build update query based on available columns
        $update_fields = [
            "status = 'dikembalikan'", 
            "tanggal_kembali = NOW()"
        ];
        $update_values = [];
        
        if ($has_kondisi_kembali) {
            $update_fields[] = "kondisi_kembali = ?";
            $update_values[] = $kondisi_kembali;
        }
        
        if ($has_keterangan_kembali) {
            $update_fields[] = "keterangan_kembali = ?";
            $update_values[] = $keterangan_kembali;
        }
        
        if ($has_km_akhir && $km_akhir > 0) {
            $update_fields[] = "km_akhir = ?";
            $update_values[] = $km_akhir;
        }
        
        if ($has_returned_by_user) {
            $update_fields[] = "returned_by_user = 1";
        }
        
        $update_values[] = $peminjaman_id;
        
        $sql = "UPDATE peminjaman SET " . implode(", ", $update_fields) . " WHERE id = ?";
        $stmt_return = $pdo->prepare($sql);
        $stmt_return->execute($update_values);
        
        // Update vehicle status back to tersedia
        $stmt_vehicle = $pdo->prepare("UPDATE aset_kendaraan SET status_pemakaian = 'tersedia' WHERE id = ?");
        $stmt_vehicle->execute([$peminjaman_data['kendaraan_id']]);
        
        // If vehicle condition is damaged, update vehicle condition
        if ($kondisi_kembali != 'baik') {
            $vehicle_kondisi = $kondisi_kembali == 'rusak ringan' ? 'rusak_ringan' : 'rusak_berat';
            $stmt_update_condition = $pdo->prepare("UPDATE aset_kendaraan SET kondisi = ? WHERE id = ?");
            $stmt_update_condition->execute([$vehicle_kondisi, $peminjaman_data['kendaraan_id']]);
            
            // If severely damaged, set to maintenance
            if ($kondisi_kembali == 'rusak berat') {
                $stmt_maintenance = $pdo->prepare("UPDATE aset_kendaraan SET status_pemakaian = 'maintenance' WHERE id = ?");
                $stmt_maintenance->execute([$peminjaman_data['kendaraan_id']]);
            }
        }
        
        $pdo->commit();
        $success_message = "Kendaraan berhasil dikembalikan. Terima kasih!";
        
    } catch (Exception $e) {
        // SAFE ROLLBACK: Only rollback if transaction is active
        try {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        } catch (Exception $e2) {}
        $error_message = "Error: " . $e->getMessage();
    }
}

// Fetch user's peminjaman history with safe column checking - use buffered query
$stmt_check_cols = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'peminjaman'");
$stmt_check_cols->execute();
$columns = $stmt_check_cols->fetchAll(PDO::FETCH_COLUMN);

$has_returned_by_user = in_array('returned_by_user', $columns);
$has_kondisi_kembali = in_array('kondisi_kembali', $columns);
$has_keterangan_kembali = in_array('keterangan_kembali', $columns);

$select_fields = [
    "p.*",
    "ak.jenis_kendaraan", 
    "ak.merk_type", 
    "ak.no_polisi", 
    "ak.tahun",
    "ak.nama_pemakai",
    "ak.status_pemakaian",
    "pg.nama as nama_pegawai",
    "pg.nip",
    "(SELECT p2.km_akhir 
      FROM peminjaman p2 
      WHERE p2.kendaraan_id = ak.id 
      AND p2.km_akhir IS NOT NULL 
      AND p2.km_akhir > 0
      AND p2.id < p.id
      ORDER BY p2.tanggal_kembali DESC, p2.id DESC 
      LIMIT 1) as km_terakhir"
];

// Build query based on role permissions - SELALU filter berdasarkan pegawai_id
$base_query = "
    SELECT " . implode(", ", $select_fields) . "
    FROM peminjaman p 
    JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id 
    LEFT JOIN pegawai pg ON p.pegawai_id = pg.id
";

// Pegawai hanya bisa melihat riwayat sendiri
$stmt = $pdo->prepare($base_query . " WHERE p.pegawai_id = ? ORDER BY p.tanggal_pinjam DESC");
$stmt->execute([$pegawai_id]);

$riwayat = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$total_peminjaman = count($riwayat);
$aktif = array_filter($riwayat, function($r) { return $r['status'] == 'dipinjam'; });
$selesai = array_filter($riwayat, function($r) { return $r['status'] == 'selesai'; });
$ditolak = array_filter($riwayat, function($r) { return $r['status'] == 'ditolak'; });
$menunggu = array_filter($riwayat, function($r) { return $r['status'] == 'menunggu_persetujuan'; });
$bulan_ini = array_filter($riwayat, function($r) { 
    return date('Y-m', strtotime($r['tanggal_pinjam'])) == date('Y-m'); 
});

// Get return alerts for this user
$return_alerts = getReturnAlerts($pdo, $_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Peminjaman - Manajemen Aset Dishub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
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
            padding: 30px;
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

        .status-badge {
            font-size: 0.85rem;
            padding: 0.5em 0.75em;
        }

        .duration-badge {
            font-size: 0.8rem;
            padding: 0.4em 0.6em;
        }

        .table-responsive {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter {
            margin-bottom: 20px;
        }

        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate {
            margin-top: 20px;
        }

        .empty-state {
            padding: 60px 20px;
            text-align: center;
        }

        .empty-state i {
            font-size: 4rem;
            color: #dee2e6;
            margin-bottom: 20px;
        }

        .vehicle-info {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .vehicle-icon {
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .return-btn {
            background: linear-gradient(45deg, #28a745, #20c997);
            border: none;
            border-radius: 25px;
            padding: 8px 16px;
            color: white;
            font-weight: 500;
            transition: all 0.3s;
        }

        .return-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
            color: white;
        }

        .active-loan-card {
            border-left: 4px solid #ffc107;
            background: linear-gradient(135deg, #fff3cd 0%, #ffffff 100%);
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

        /* Notification Popup Styling */
        .elegant-popup {
            text-align: center;
            padding: 20px;
        }

        .elegant-icon {
            margin-bottom: 20px;
        }

        .notification-card {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            background: #f8fafc;
            border-radius: 8px;
            padding: 12px;
            border-left: 3px solid #667eea;
        }

        .notification-status-icon {
            width: 36px;
            height: 36px;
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
            margin-bottom: 4px;
            font-size: 14px;
        }

        .notification-vehicle {
            color: #64748b;
            font-size: 13px;
            margin-bottom: 2px;
        }

        .notification-time {
            color: #94a3b8;
            font-size: 12px;
        }

        .notifications-container {
            max-height: 400px;
            overflow-y: auto;
        }

        .elegant-button {
            border-radius: 8px;
            padding: 10px 24px;
            font-weight: 600;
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

        /* Elegant popup styling - Konsisten dengan halaman lain */
        .elegant-popup {
            border: none !important;
            border-radius: 20px !important;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1) !important;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif !important;
        }

        /* Success Modal Styling */
        .success-modal .modal-content {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .success-modal .modal-header {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border-radius: 15px 15px 0 0;
            border: none;
        }

        .success-modal .success-icon {
            font-size: 4rem;
            color: #28a745;
            animation: successPulse 1.5s ease-in-out;
        }

        @keyframes successPulse {
            0% { transform: scale(0.5); opacity: 0; }
            50% { transform: scale(1.2); opacity: 1; }
            100% { transform: scale(1); opacity: 1; }
        }

        .success-details {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin: 15px 0;
        }

        /* Konsistensi style nama user dropdown seperti dashboard */
        .user-info .dropdown-toggle {
            color: #333 !important;
            font-weight: 500;
            background: none !important;
            border: none !important;
            font-size: 1rem;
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
                <a href="riwayat_peminjaman.php" class="active">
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
    <div class="main-content">
        <!-- Top Navbar -->
        <div class="top-navbar">
            <div class="d-flex align-items-center">
                <button class="toggle-btn me-3" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <span class="h5 mb-0">Riwayat Peminjaman</span>
            </div>
            <div class="d-flex align-items-center">
                <!-- Notification Bell Icon -->
                <div class="notification-icon me-3" id="notificationBtn">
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
            
            <!-- Alert Messages -->
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error_message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (!$has_returned_by_user): ?>
                <div class="alert alert-warning alert-dismissible fade show">
                    <i class="fas fa-database me-2"></i>
                    <strong>Database Update Required:</strong> Beberapa fitur mungkin terbatas karena struktur database belum diperbarui. Silakan hubungi administrator.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="card stats-card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1"><?= $total_peminjaman ?></h3>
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
                                    <h3 class="mb-1"><?= count($aktif) ?></h3>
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
                                    <h3 class="mb-1"><?= count($selesai) ?></h3>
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
                    <div class="card stats-card bg-danger text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1"><?= count($ditolak) ?></h3>
                                    <p class="mb-0 opacity-75">Ditolak</p>
                                </div>
                                <div>
                                    <i class="fas fa-times fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Additional Statistics -->
            <div class="row mb-4">
                <div class="col-lg-6 col-md-6 mb-3">
                    <div class="card stats-card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1"><?= count($menunggu) ?></h3>
                                    <p class="mb-0 opacity-75">Menunggu Persetujuan</p>
                                </div>
                                <div>
                                    <i class="fas fa-hourglass-half fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6 col-md-6 mb-3">
                    <div class="card stats-card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1"><?= count($bulan_ini) ?></h3>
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

            <!-- Quick Export Card -->
            <?php if($total_peminjaman > 0): ?>
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card border-success">
                            <div class="card-body text-center">
                                <i class="fas fa-file-excel fa-3x text-success mb-3"></i>
                                <h5 class="card-title">Export Riwayat ke Excel</h5>
                                <p class="card-text text-muted">
                                    Unduh seluruh riwayat peminjaman Anda dalam format Excel 
                                    untuk analisis dan dokumentasi pribadi.
                                </p>
                                <a href="export_riwayat_excel.php" class="btn btn-success me-2">
                                    <i class="fas fa-download me-2"></i>
                                    Download Excel
                                </a>
                                <a href="preview_export_excel.php" class="btn btn-outline-info btn-sm">
                                    <i class="fas fa-eye me-2"></i>
                                    Preview Data
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card border-info">
                            <div class="card-body">
                                <h6 class="card-title text-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Apa yang ada di file Excel?
                                </h6>
                                <ul class="list-unstyled mb-0 text-muted">
                                    <li><i class="fas fa-check text-success me-2"></i> Data lengkap semua peminjaman</li>
                                    <li><i class="fas fa-check text-success me-2"></i> Informasi kendaraan & plat nomor</li>
                                    <li><i class="fas fa-check text-success me-2"></i> Tanggal & durasi peminjaman</li>
                                    <li><i class="fas fa-check text-success me-2"></i> KM Akhir kendaraan</li>
                                    <li><i class="fas fa-check text-success me-2"></i> Status dan catatan</li>
                                    <li><i class="fas fa-check text-success me-2"></i> Statistik peminjaman</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Quick Actions for Active Loans -->
            <?php if (count($aktif) > 0): ?>
                <div class="card mb-4 active-loan-card">
                    <div class="card-header bg-transparent">
                        <h5 class="mb-0 text-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Kendaraan yang Sedang Dipinjam (<?= count($aktif) ?>)
                        </h5>
                    </div>
                    <div class="card-body">
                        <p class="mb-3">Silakan kembalikan kendaraan setelah selesai digunakan:</p>
                        <div class="row">
                            <?php foreach ($aktif as $a): ?>
                                <div class="col-lg-6 mb-3">
                                    <div class="card border-warning h-100">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <div>
                                                    <h6 class="card-title mb-1">
                                                        <i class="fas fa-<?= $a['jenis_kendaraan'] == 'mobil' ? 'car' : 'motorcycle' ?> me-2 text-<?= $a['jenis_kendaraan'] == 'mobil' ? 'primary' : 'success' ?>"></i>
                                                        <?= htmlspecialchars($a['merk_type']) ?>
                                                    </h6>
                                                    <span class="badge bg-secondary"><?= htmlspecialchars($a['no_polisi']) ?></span>
                                                    <span class="badge bg-info"><?= $a['tahun'] ?></span>
                                                </div>
                                                <button class="btn return-btn btn-sm" onclick="showReturnModal(<?= $a['id'] ?>, '<?= htmlspecialchars(str_replace("'", "\\'", $a['merk_type'])) ?>', '<?= htmlspecialchars($a['no_polisi']) ?>', <?= $a['km_terakhir'] ?? 0 ?>)">
                                                    <i class="fas fa-undo me-1"></i>Kembalikan
                                                </button>
                                            </div>
                                            
                                            <div class="row text-sm">
                                                <div class="col-6">
                                                    <small class="text-muted">Dipinjam:</small><br>
                                                    <small><?= date('d/m/Y H:i', strtotime($a['tanggal_pinjam'])) ?></small>
                                                </div>
                                                <div class="col-6">
                                                    <small class="text-muted">Tujuan:</small><br>
                                                    <small><?= htmlspecialchars($a['tujuan']) ?></small>
                                                </div>
                                            </div>
                                            
                                            <?php 
                                            $duration = time() - strtotime($a['tanggal_pinjam']);
                                            $hours = floor($duration / 3600);
                                            $days = floor($hours / 24);
                                            $remaining_hours = $hours % 24;
                                            ?>
                                            <div class="mt-2">
                                                <small class="text-muted">Durasi: </small>
                                                <span class="badge bg-<?= $days > 3 ? 'danger' : ($days > 1 ? 'warning' : 'info') ?>">
                                                    <?php if ($days > 0): ?>
                                                        <?= $days ?> hari 
                                                    <?php endif; ?>
                                                    <?= $remaining_hours ?> jam
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Export Info -->
            <?php if($total_peminjaman > 0): ?>
                <div class="alert alert-info d-flex align-items-center mb-4">
                    <i class="fas fa-file-excel fa-2x me-3 text-success"></i>
                    <div>
                        <strong>Export ke Excel:</strong> 
                        Anda dapat mengunduh seluruh riwayat peminjaman dalam format Excel untuk analisis lebih lanjut. 
                        File akan berisi data lengkap termasuk statistik peminjaman Anda.
                        <br><small class="text-muted">
                            <i class="fas fa-info-circle"></i> 
                            File Excel akan mencakup: Data kendaraan, tanggal peminjaman, durasi, status, KM akhir, dan statistik lengkap.
                        </small>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Table Card -->
            <div class="card">
                <div class="card-header bg-white border-bottom">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-history me-2"></i>
                            Riwayat Peminjaman Lengkap
                        </h5>
                        <?php if($total_peminjaman > 0): ?>
                            <div>
                                <a href="export_riwayat_excel.php" class="btn btn-success btn-sm">
                                    <i class="fas fa-file-excel me-2"></i>
                                    Export ke Excel
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body">
                    <?php if($total_peminjaman > 0): ?>
                        <div class="table-responsive">
                            <table id="riwayatTable" class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>No</th>
                                        <th>Tanggal Pinjam</th>
                                        <th>Kendaraan</th>
                                        <th>Tujuan</th>
                                        <th>Keperluan</th>
                                        <th>Tanggal Kembali</th>
                                        <th>Status</th>
                                        <th>Durasi</th>
                                        <?php if ($has_kondisi_kembali): ?>
                                        <th>Kondisi Kembali</th>
                                        <?php endif; ?>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; foreach($riwayat as $r): ?>
                                    <?php 
                                    if ($r['tanggal_kembali']) {
                                        $duration = strtotime($r['tanggal_kembali']) - strtotime($r['tanggal_pinjam']);
                                    } else {
                                        $duration = time() - strtotime($r['tanggal_pinjam']);
                                    }
                                    $hours = floor($duration / 3600);
                                    $days = floor($hours / 24);
                                    $remaining_hours = $hours % 24;
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <strong><?= date('d/m/Y', strtotime($r['tanggal_pinjam'])) ?></strong><br>
                                            <small class="text-muted"><?= date('H:i', strtotime($r['tanggal_pinjam'])) ?></small>
                                        </td>
                                        <td>
                                            <div class="vehicle-info">
                                                <div class="vehicle-icon">
                                                    <i class="fas fa-<?= $r['jenis_kendaraan'] == 'mobil' ? 'car' : 'motorcycle' ?> 
                                                       text-<?= $r['jenis_kendaraan'] == 'mobil' ? 'primary' : 'success' ?>"></i>
                                                </div>
                                                <div>
                                                    <strong><?= htmlspecialchars($r['merk_type']) ?></strong><br>
                                                    <small class="text-muted">
                                                        <?= htmlspecialchars($r['no_polisi']) ?> 
                                                        <span class="badge bg-secondary"><?= $r['tahun'] ?></span>
                                                    </small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="fw-bold"><?= htmlspecialchars($r['tujuan']) ?></span>
                                        </td>
                                        <td>
                                            <span class="d-inline-block text-truncate" style="max-width: 120px;" 
                                                  title="<?= htmlspecialchars($r['keperluan']) ?>">
                                                <?= htmlspecialchars($r['keperluan']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($r['tanggal_kembali']): ?>
                                                <strong><?= date('d/m/Y', strtotime($r['tanggal_kembali'])) ?></strong><br>
                                                <small class="text-muted"><?= date('H:i', strtotime($r['tanggal_kembali'])) ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                            switch($r['status']) {
                                                case 'dipinjam': 
                                            ?>
                                                <span class="badge bg-warning status-badge">
                                                    <i class="fas fa-clock me-1"></i>Dipinjam
                                                </span>
                                            <?php 
                                                    break;
                                                case 'menunggu_persetujuan': 
                                            ?>
                                                <span class="badge bg-info status-badge">
                                                    <i class="fas fa-hourglass-half me-1"></i>Menunggu Persetujuan
                                                </span>
                                            <?php 
                                                    break;
                                                case 'ditolak': 
                                            ?>
                                                <span class="badge bg-danger status-badge">
                                                    <i class="fas fa-times me-1"></i>Ditolak
                                                </span>
                                            <?php 
                                                    break;
                                                case 'selesai': 
                                            ?>
                                                <span class="badge bg-success status-badge">
                                                    <i class="fas fa-check me-1"></i>Selesai
                                                </span>
                                                <?php if ($has_returned_by_user && isset($r['returned_by_user']) && $r['returned_by_user']): ?>
                                                    <br><small class="text-muted">Self Return</small>
                                                <?php endif; ?>
                                            <?php 
                                                    break;
                                                default: 
                                            ?>
                                                <span class="badge bg-secondary status-badge">
                                                    <i class="fas fa-question me-1"></i><?= ucfirst(str_replace('_', ' ', $r['status'])) ?>
                                                </span>
                                            <?php 
                                                    break;
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $badge_class = 'info';
                                            if ($r['status'] == 'dipinjam' && $days > 3) {
                                                $badge_class = 'danger';
                                            } elseif ($r['status'] == 'dipinjam' && $days > 1) {
                                                $badge_class = 'warning';
                                            }
                                            ?>
                                            <span class="badge bg-<?= $badge_class ?> duration-badge">
                                                <?php if ($days > 0): ?>
                                                    <?= $days ?> hari
                                                <?php endif; ?>
                                                <?= $remaining_hours ?> jam
                                            </span>
                                        </td>
                                        <?php if ($has_kondisi_kembali): ?>
                                        <td>
                                            <?php if (isset($r['kondisi_kembali']) && $r['kondisi_kembali']): ?>
                                                <span class="badge bg-<?= 
                                                    $r['kondisi_kembali'] == 'baik' ? 'success' : 
                                                    ($r['kondisi_kembali'] == 'rusak ringan' ? 'warning' : 'danger') 
                                                ?>">
                                                    <?= ucfirst($r['kondisi_kembali']) ?>
                                                </span>
                                                <?php if ($has_keterangan_kembali && $r['keterangan_kembali']): ?>
                                                    <i class="fas fa-info-circle text-info ms-1" 
                                                       title="<?= htmlspecialchars($r['keterangan_kembali']) ?>"
                                                       data-bs-toggle="tooltip"></i>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <?php endif; ?>
                                        <td>
                                            <?php if ($r['status'] == 'dipinjam'): ?>
                                                <button class="btn btn-sm return-btn" onclick="showReturnModal(<?= $r['id'] ?>, '<?= htmlspecialchars(str_replace("'", "\\'", $r['merk_type'])) ?>', '<?= htmlspecialchars($r['no_polisi']) ?>', <?= $r['km_terakhir'] ?? 0 ?>)">
                                                    <i class="fas fa-undo me-1"></i>Kembalikan
                                                </button>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-history"></i>
                            <h4 class="text-muted">Belum Ada Riwayat Peminjaman</h4>
                            <p class="text-muted mb-4">Anda belum pernah melakukan peminjaman kendaraan.</p>
                            <a href="pinjam_kendaraan.php" class="btn btn-primary">
                                <i class="fas fa-plus-circle me-2"></i>Ajukan Peminjaman Pertama
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Return Vehicle Modal -->
    <div class="modal fade" id="returnModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-undo me-2"></i>Kembalikan Kendaraan
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="return_vehicle">
                        <input type="hidden" name="peminjaman_id" id="return_peminjaman_id">
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Kendaraan:</strong> <span id="return_vehicle_info"></span>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Kondisi Kendaraan Saat Dikembalikan *</label>
                            <select class="form-select" name="kondisi_kembali" required>
                                <option value="">Pilih Kondisi</option>
                                <option value="baik">Baik (Normal)</option>
                                <option value="rusak ringan">Rusak Ringan (Perlu service ringan)</option>
                                <option value="rusak berat">Rusak Berat (Perlu perbaikan major)</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">KM Akhir Setelah Peminjaman *</label>
                            <input type="number" class="form-control" name="km_akhir" id="return_km_akhir" required 
                                   placeholder="Masukkan KM akhir kendaraan" min="0" step="1">
                            <div class="form-text" id="return_km_info">
                                <i class="fas fa-info-circle me-1"></i>
                                Silakan lihat odometer kendaraan dan masukkan angka KM saat ini
                            </div>
                            <input type="hidden" id="return_km_terakhir" value="0">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Keterangan Tambahan</label>
                            <textarea class="form-control" name="keterangan_kembali" rows="3" placeholder="Jelaskan kondisi kendaraan atau masalah yang ditemukan (opsional)"></textarea>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <small>
                                Pastikan kendaraan sudah dikembalikan ke tempat yang semestinya dan dalam kondisi bersih. 
                                Jika ada kerusakan, harap laporkan dengan jujur.
                            </small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-2"></i>Batal
                        </button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-check me-2"></i>Konfirmasi Pengembalian
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div class="modal fade success-modal" id="successModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-check-circle me-2"></i>Pengembalian Berhasil!
                    </h5>
                </div>
                <div class="modal-body text-center">
                    <div class="success-icon mb-3">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h4 class="text-success mb-3">Terima Kasih!</h4>
                    <p class="mb-3">Kendaraan berhasil dikembalikan ke sistem.</p>
                    
                    <div class="success-details">
                        <div class="row">
                            <div class="col-6">
                                <small class="text-muted">Waktu Pengembalian:</small>
                                <br><strong id="return-time"></strong>
                            </div>
                            <div class="col-6">
                                <small class="text-muted">Status:</small>
                                <br><span class="badge bg-success">Dikembalikan</span>
                            </div>
                        </div>
                    </div>
                    
                    <p class="text-muted small mb-0">
                        <i class="fas fa-info-circle me-1"></i>
                        Data pengembalian telah tersimpan dalam sistem
                    </p>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-success" data-bs-dismiss="modal">
                        <i class="fas fa-check me-2"></i>OK, Mengerti
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Initialize DataTable
            $('#riwayatTable').DataTable({
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.11.5/i18n/id.json'
                },
                order: [[1, 'desc']], // Sort by tanggal_pinjam descending
                pageLength: 15,
                responsive: true,
                columnDefs: [
                    { 
                        targets: [-1, -2], // Last two columns (Kondisi Kembali & Aksi)
                        orderable: false 
                    }
                ]
            });

            // Initialize tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

            // Show success modal if there's a success message
            <?php if (isset($success_message)): ?>
            showSuccessModal();
            <?php endif; ?>
        });

        function showReturnModal(peminjamanId, vehicleInfo, platNomor, kmTerakhir = 0) {
            document.getElementById('return_peminjaman_id').value = peminjamanId;
            document.getElementById('return_vehicle_info').textContent = vehicleInfo + ' (' + platNomor + ')';
            
            // Set km_terakhir dan update info
            const kmInput = document.getElementById('return_km_akhir');
            const kmInfo = document.getElementById('return_km_info');
            const kmTerakhirInput = document.getElementById('return_km_terakhir');
            
            kmTerakhirInput.value = kmTerakhir;
            
            if (kmTerakhir > 0) {
                kmInput.setAttribute('min', kmTerakhir);
                kmInfo.innerHTML = `<i class="fas fa-info-circle me-1 text-info"></i>KM sebelumnya: <strong>${kmTerakhir.toLocaleString('id-ID')}</strong> km. Masukkan KM akhir (minimal ${kmTerakhir.toLocaleString('id-ID')} km)`;
            } else {
                kmInput.setAttribute('min', '0');
                kmInfo.innerHTML = '<i class="fas fa-info-circle me-1"></i>Silakan lihat odometer kendaraan dan masukkan angka KM saat ini';
            }
            
            // Reset form
            document.getElementById('returnModal').querySelector('form').reset();
            document.getElementById('return_peminjaman_id').value = peminjamanId;
            kmTerakhirInput.value = kmTerakhir;
            
            var modal = new bootstrap.Modal(document.getElementById('returnModal'));
            modal.show();
        }

        // Real-time validation for KM input
        document.getElementById('return_km_akhir').addEventListener('input', function() {
            const kmAkhir = parseInt(this.value) || 0;
            const kmTerakhir = parseInt(document.getElementById('return_km_terakhir').value) || 0;
            const kmInfo = document.getElementById('return_km_info');
            
            if (kmTerakhir > 0 && kmAkhir > 0) {
                if (kmAkhir < kmTerakhir) {
                    this.classList.add('is-invalid');
                    this.classList.remove('is-valid');
                    kmInfo.innerHTML = `<span class="text-danger"><i class="fas fa-exclamation-triangle"></i> KM akhir (${kmAkhir.toLocaleString('id-ID')}) tidak boleh lebih rendah dari KM sebelumnya (${kmTerakhir.toLocaleString('id-ID')}) km</span>`;
                } else {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                    const selisih = kmAkhir - kmTerakhir;
                    kmInfo.innerHTML = `<span class="text-success"><i class="fas fa-check-circle"></i> Valid! Jarak tempuh: ${selisih.toLocaleString('id-ID')} km</span>`;
                }
            }
        });
        
        // Handle form submission with success popup
        document.getElementById('returnModal').querySelector('form').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Validasi KM sebelum submit
            const kmAkhir = document.getElementById('return_km_akhir').value;
            const kmTerakhir = parseInt(document.getElementById('return_km_terakhir').value) || 0;
            
            if (kmAkhir) {
                const kmAkhirInt = parseInt(kmAkhir);
                
                if (kmTerakhir > 0 && kmAkhirInt < kmTerakhir) {
                    alert(`KM akhir (${kmAkhirInt.toLocaleString('id-ID')} km) tidak boleh lebih rendah dari KM sebelumnya (${kmTerakhir.toLocaleString('id-ID')} km).\n\nHarap masukkan KM yang benar.`);
                    document.getElementById('return_km_akhir').focus();
                    return false;
                }
                
                if (kmAkhirInt < 0) {
                    alert('KM akhir tidak boleh bernilai negatif.');
                    document.getElementById('return_km_akhir').focus();
                    return false;
                }
            }
            
            // Get form data
            const formData = new FormData(this);
            
            // Submit form via AJAX
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                // Close return modal
                bootstrap.Modal.getInstance(document.getElementById('returnModal')).hide();
                // Show success modal
                showSuccessModal();
                // Reload page after success modal is closed
                document.getElementById('successModal').addEventListener('hidden.bs.modal', function() {
                    window.location.reload();
                }, { once: true });
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan saat memproses pengembalian. Silakan coba lagi.');
            });
        });

        function showSuccessModal() {
            // Set current time
            const now = new Date();
            const timeString = now.toLocaleString('id-ID', {
                day: '2-digit',
                month: '2-digit', 
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
            document.getElementById('return-time').textContent = timeString;
            
            // Show success modal
            var successModal = new bootstrap.Modal(document.getElementById('successModal'));
            successModal.show();
        }

        // Reset modal form when closed
        document.getElementById('returnModal').addEventListener('hidden.bs.modal', function() {
            this.querySelector('form').reset();
        });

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

        // Debug notification system
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM loaded, checking notification system...');
            console.log('SweetAlert2 available:', typeof Swal !== 'undefined');
            console.log('showNotifications function available:', typeof showNotifications !== 'undefined');
            
            // Test notification icon click
            const notificationIcon = document.getElementById('notificationBtn');
            if (notificationIcon) {
                console.log('Notification icon found');
                notificationIcon.addEventListener('click', function(e) {
                    e.preventDefault();
                    console.log('Notification icon clicked');
                    if (typeof showNotifications === 'function') {
                        console.log('Calling showNotifications...');
                        showNotifications();
                    } else {
                        console.error('showNotifications function not found');
                        // Fallback alert
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                title: 'Notifikasi',
                                text: 'Sistem notifikasi sedang dimuat. Silakan refresh halaman dan coba lagi.',
                                icon: 'info',
                                confirmButtonText: 'OK',
                                confirmButtonColor: '#667eea'
                            });
                        } else {
                            alert('Sistem notifikasi sedang dimuat. Silakan refresh halaman dan coba lagi.');
                        }
                    }
                });
            } else {
                console.log('Notification icon not found');
            }
        });

        // Local showNotifications function as backup
        function showNotifications() {
            const notifications = <?= json_encode($user_notifications ?? []) ?>;
            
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
                
                const notificationMessage = notif.notification_message || 
                    (notif.approval_status === 'approved' ? 'Peminjaman Anda telah disetujui' : 
                     notif.approval_status === 'rejected' ? 'Peminjaman Anda ditolak' : 
                     notif.status === 'dikembalikan' ? 'Kendaraan telah dikembalikan' : 
                     'Status peminjaman berubah');
                
                notificationHtml += `
                    <div class="notification-card" style="margin-bottom: ${index === notifications.length - 1 ? '0' : '12px'};">
                        <div class="notification-status-icon" style="background: ${statusColor};">
                            <i class="fas ${statusIcon}"></i>
                        </div>
                        <div class="notification-content">
                            <div class="notification-title">${notificationMessage}</div>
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

        // Handle Excel Export
        document.addEventListener('DOMContentLoaded', function() {
            const exportBtn = document.querySelector('a[href="export_riwayat_excel.php"]');
            if (exportBtn) {
                exportBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    // Show loading indicator
                    Swal.fire({
                        title: 'Memproses Export...',
                        html: '<i class="fas fa-spinner fa-spin fa-2x mb-3"></i><br>Sedang menyiapkan file Excel Anda',
                        showConfirmButton: false,
                        allowOutsideClick: false,
                        timer: 2000
                    }).then(() => {
                        // Start download
                        window.location.href = 'export_riwayat_excel.php';
                        
                        // Show success message after a delay
                        setTimeout(() => {
                            Swal.fire({
                                icon: 'success',
                                title: 'Export Berhasil!',
                                html: `
                                    <div class="text-start">
                                        <p><strong>File Excel telah berhasil diunduh!</strong></p>
                                        <p class="mb-2">File berisi:</p>
                                        <ul class="text-muted mb-3" style="list-style-position: inside;">
                                            <li>Data lengkap riwayat peminjaman</li>
                                            <li>Informasi kendaraan dan durasi</li>
                                            <li>Status dan tanggal peminjaman</li>
                                            <li>Statistik peminjaman</li>
                                        </ul>
                                        <small class="text-success">
                                            <i class="fas fa-check-circle"></i> 
                                            Silakan cek folder Download Anda
                                        </small>
                                    </div>
                                `,
                                confirmButtonText: 'OK',
                                confirmButtonColor: '#28a745'
                            });
                        }, 3000);
                    });
                });
            }
        });
    </script>
</body>
</html>