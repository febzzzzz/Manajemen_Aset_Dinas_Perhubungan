<?php
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../includes/return_alerts.php';
require_once '../includes/notification_consistency.php';
require_once '../includes/logo_functions.php';

// Include vehicle status functions dengan error handling
$vehicle_functions_path = __DIR__ . '/../includes/vehicle_status_functions.php';
if (file_exists($vehicle_functions_path)) {
    require_once $vehicle_functions_path;
} else {
    error_log("Vehicle status functions file not found at: " . $vehicle_functions_path);
}

requireUser();

// Backup function jika include gagal
if (!function_exists('updateVehicleStatus')) {
    function updateVehicleStatus($pdo, $kendaraan_id) {
        try {
            // Cek apakah ada peminjaman aktif untuk kendaraan ini
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as active_loans 
                FROM peminjaman 
                WHERE kendaraan_id = ? 
                AND status IN ('dipinjam', 'menunggu_persetujuan')
            ");
            $stmt->execute([$kendaraan_id]);
            $result = $stmt->fetch();
            
            if ($result['active_loans'] > 0) {
                // Ada peminjaman aktif - set status ke dipinjam
                $update_stmt = $pdo->prepare("UPDATE aset_kendaraan SET status_pemakaian = 'dipinjam' WHERE id = ?");
                $update_stmt->execute([$kendaraan_id]);
                return 'dipinjam';
            } else {
                // Tidak ada peminjaman aktif - set status ke tersedia
                $update_stmt = $pdo->prepare("UPDATE aset_kendaraan SET status_pemakaian = 'tersedia' WHERE id = ?");
                $update_stmt->execute([$kendaraan_id]);
                return 'tersedia';
            }
        } catch (Exception $e) {
            error_log("Error updating vehicle status: " . $e->getMessage());
            return false;
        }
    }
}

// Get return alerts for current user
$return_alerts = getReturnAlerts($pdo, $_SESSION['user_id']);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Ambil pegawai_id dari tabel users berdasarkan user_id session
        $stmt_user = $pdo->prepare("SELECT pegawai_id FROM users WHERE id = ?");
        $stmt_user->execute([$_SESSION['user_id']]);
        $user_data = $stmt_user->fetch();
        
        if (!$user_data || !$user_data['pegawai_id']) {
            throw new Exception("Data pegawai tidak ditemukan. Silakan hubungi administrator untuk mengatur relasi pegawai Anda.");
        }
        
        $pegawai_id = $user_data['pegawai_id'];
        
        // Pastikan pegawai_id exist di tabel pegawai
        $stmt_check = $pdo->prepare("SELECT id FROM pegawai WHERE id = ?");
        $stmt_check->execute([$pegawai_id]);
        
        if (!$stmt_check->fetch()) {
            throw new Exception("Data pegawai dengan ID {$pegawai_id} tidak ditemukan dalam database.");
        }
        
        // Validasi: Cek apakah user sudah memiliki peminjaman aktif
        $stmt_check_active = $pdo->prepare("SELECT id, kendaraan_id FROM peminjaman WHERE pegawai_id = ? AND status IN ('dipinjam', 'menunggu_persetujuan') ORDER BY id DESC LIMIT 1");
        $stmt_check_active->execute([$pegawai_id]);
        $active_loan = $stmt_check_active->fetch();
        
        if ($active_loan) {
            // Ambil info kendaraan yang sedang dipinjam
            $stmt_vehicle_info = $pdo->prepare("SELECT merk_type, no_polisi FROM aset_kendaraan WHERE id = ?");
            $stmt_vehicle_info->execute([$active_loan['kendaraan_id']]);
            $vehicle_info = $stmt_vehicle_info->fetch();
            
            $vehicle_name = $vehicle_info ? "{$vehicle_info['merk_type']} ({$vehicle_info['no_polisi']})" : "Kendaraan tidak diketahui";
            
            throw new Exception("Anda masih memiliki peminjaman aktif untuk kendaraan: {$vehicle_name}. Silakan selesaikan peminjaman tersebut terlebih dahulu sebelum meminjam kendaraan lain.");
        }
        
        // Check if columns exist and add them if necessary
        try {
            $stmt_check_cols = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'peminjaman' AND COLUMN_NAME IN ('tanggal_kembali', 'reminder_hours')");
            $stmt_check_cols->execute();
            $existing_cols = $stmt_check_cols->fetchAll(PDO::FETCH_COLUMN);
            
            if (!in_array('tanggal_kembali', $existing_cols)) {
                $pdo->exec("ALTER TABLE peminjaman ADD COLUMN tanggal_kembali DATETIME DEFAULT NULL");
            }
            
            if (!in_array('reminder_hours', $existing_cols)) {
                $pdo->exec("ALTER TABLE peminjaman ADD COLUMN reminder_hours INT DEFAULT 24");
            }
        } catch (PDOException $e) {
            // Columns might already exist, continue
        }

        // Validasi input
        if (empty($_POST['kendaraan_id']) || empty($_POST['tanggal_pinjam']) || empty($_POST['tanggal_kembali']) || empty($_POST['tujuan']) || empty($_POST['keperluan'])) {
            throw new Exception("Semua field harus diisi!");
        }
        
        // Validasi kendaraan exists dan tersedia (double check)
        $stmt_check_vehicle = $pdo->prepare("
            SELECT ak.id, ak.merk_type, ak.status_pemakaian,
                   (SELECT COUNT(*) FROM peminjaman p 
                    WHERE p.kendaraan_id = ak.id 
                    AND p.status IN ('dipinjam', 'menunggu_persetujuan')) as active_loans
            FROM aset_kendaraan ak 
            WHERE ak.id = ?
        ");
        $stmt_check_vehicle->execute([$_POST['kendaraan_id']]);
        $vehicle_check = $stmt_check_vehicle->fetch();
        
        if (!$vehicle_check) {
            throw new Exception("Kendaraan tidak ditemukan!");
        }
        
        if ($vehicle_check['status_pemakaian'] != 'tersedia' || $vehicle_check['active_loans'] > 0) {
            throw new Exception("Kendaraan sedang dipinjam atau tidak tersedia! Silakan pilih kendaraan lain.");
        }
        
        // Validasi tanggal
        $tanggal_pinjam = $_POST['tanggal_pinjam'];
        $tanggal_kembali = $_POST['tanggal_kembali'];
        
        if (strtotime($tanggal_pinjam) < strtotime(date('Y-m-d'))) {
            throw new Exception("Tanggal pinjam tidak boleh kurang dari hari ini!");
        }
        
        if (strtotime($tanggal_kembali) <= strtotime($tanggal_pinjam)) {
            throw new Exception("Tanggal kembali harus setelah tanggal pinjam!");
        }
        
        // Check if approval columns exist
        $check_approval_cols = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'peminjaman' AND COLUMN_NAME IN ('approved_kepala_dinas', 'approved_staff_dinas', 'approved_pengurus_barang')");
        $check_approval_cols->execute();
        $approval_cols = $check_approval_cols->fetchAll(PDO::FETCH_COLUMN);
        
        $has_approval_system = count($approval_cols) >= 3;
        
        // Prepare INSERT based on available columns
        if ($has_approval_system) {
            // Insert with approval system (tanpa user_id - hanya pegawai_id)
            $stmt = $pdo->prepare("INSERT INTO peminjaman (pegawai_id, kendaraan_id, tanggal_pinjam, tanggal_kembali, tujuan, keperluan, reminder_hours, status, approved_kepala_dinas, approved_staff_dinas, approved_pengurus_barang) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $pegawai_id,
                $_POST['kendaraan_id'],
                $tanggal_pinjam,
                $tanggal_kembali,
                $_POST['tujuan'],
                $_POST['keperluan'],
                intval($_POST['reminder_hours'] ?? 24),
                'menunggu_persetujuan',
                'pending',
                'pending',
                'pending'
            ]);
        } else {
            // Insert without approval system (fallback - tanpa user_id)
            $stmt = $pdo->prepare("INSERT INTO peminjaman (pegawai_id, kendaraan_id, tanggal_pinjam, tanggal_kembali, tujuan, keperluan, reminder_hours, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $pegawai_id,
                $_POST['kendaraan_id'],
                $tanggal_pinjam,
                $tanggal_kembali,
                $_POST['tujuan'],
                $_POST['keperluan'],
                intval($_POST['reminder_hours'] ?? 24),
                'menunggu_persetujuan'
            ]);
        }
        
        // Get vehicle details for success message
        $stmt_vehicle = $pdo->prepare("SELECT merk_type, no_polisi, jenis_kendaraan FROM aset_kendaraan WHERE id = ?");
        $stmt_vehicle->execute([$_POST['kendaraan_id']]);
        $vehicle_detail = $stmt_vehicle->fetch();
        
        // Update status kendaraan menjadi dipinjam setelah peminjaman diajukan
        // Ini akan membuat kendaraan tidak tersedia untuk user lain
        updateVehicleStatus($pdo, $_POST['kendaraan_id']);
        
        $success = "Peminjaman kendaraan berhasil diajukan dan menunggu persetujuan!";
        $success_data = [
            'vehicle' => $vehicle_detail,
            'tujuan' => $_POST['tujuan'],
            'tanggal_pinjam' => $_POST['tanggal_pinjam'],
            'tanggal_kembali' => $_POST['tanggal_kembali'],
            'keperluan' => $_POST['keperluan'],
            'approval_needed' => true
        ];
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
        
        // Log error untuk debugging
        error_log("Peminjaman Error: " . $e->getMessage() . " | User ID: " . ($_SESSION['user_id'] ?? 'NULL') . " | Pegawai ID: " . ($pegawai_id ?? 'NULL'));
        
    } catch (PDOException $e) {
        // Improved error handling untuk database errors
        $error_msg = $e->getMessage();
        
        if (strpos($error_msg, 'foreign key constraint') !== false) {
            $error = "Error: Data referensi tidak valid. Silakan refresh halaman dan coba lagi.";
        } elseif (strpos($error_msg, 'cannot be null') !== false) {
            $error = "Error: Ada data yang tidak lengkap. Pastikan semua field telah diisi.";
        } elseif (strpos($error_msg, 'duplicate entry') !== false) {
            $error = "Error: Peminjaman sudah ada. Silakan periksa riwayat peminjaman Anda.";
        } else {
            $error = "Database Error: " . $error_msg;
        }
        
        // Log error untuk debugging
        error_log("Peminjaman Database Error: " . $error_msg . " | User ID: " . ($_SESSION['user_id'] ?? 'NULL'));
    }
}

// Include vehicle status functions
require_once '../includes/vehicle_status_functions.php';

// Sync vehicle status first
syncAllVehicleStatus($pdo);

// Update status semua kendaraan berdasarkan peminjaman aktif
$update_status_query = "
UPDATE aset_kendaraan ak 
SET status_pemakaian = CASE 
    WHEN EXISTS (
        SELECT 1 FROM peminjaman p 
        WHERE p.kendaraan_id = ak.id 
        AND p.status IN ('dipinjam', 'menunggu_persetujuan')
    ) THEN 'dipinjam'
    ELSE 'tersedia'
END
";
$pdo->exec($update_status_query);

// Get kendaraan dengan status real-time check
$stmt = $pdo->query("
    SELECT ak.*, 
           (SELECT p.km_akhir 
            FROM peminjaman p 
            WHERE p.kendaraan_id = ak.id 
            AND p.km_akhir IS NOT NULL 
            AND p.km_akhir > 0
            ORDER BY p.tanggal_kembali DESC, p.id DESC 
            LIMIT 1) as km_terakhir,
           -- Check untuk peminjaman aktif
           (SELECT COUNT(*) 
            FROM peminjaman p3 
            WHERE p3.kendaraan_id = ak.id 
            AND p3.status IN ('dipinjam', 'menunggu_persetujuan')) as active_loans,
           -- Info peminjam saat ini
           (SELECT CONCAT(peg.nama, ' (', peg.nip, ')') 
            FROM peminjaman p4 
            JOIN pegawai peg ON p4.pegawai_id = peg.id 
            WHERE p4.kendaraan_id = ak.id 
            AND p4.status IN ('dipinjam', 'menunggu_persetujuan') 
            LIMIT 1) as current_borrower,
           -- Status peminjaman
           (SELECT p5.status 
            FROM peminjaman p5 
            WHERE p5.kendaraan_id = ak.id 
            AND p5.status IN ('dipinjam', 'menunggu_persetujuan') 
            LIMIT 1) as loan_status
    FROM aset_kendaraan ak 
    ORDER BY 
        CASE WHEN ak.status_pemakaian = 'tersedia' THEN 1 ELSE 2 END,
        ak.jenis_kendaraan, ak.merk_type
");
$kendaraan = $stmt->fetchAll();

// Get debug info untuk troubleshooting
$stmt_debug = $pdo->query("SELECT status_pemakaian, COUNT(*) as jumlah FROM aset_kendaraan GROUP BY status_pemakaian ORDER BY status_pemakaian");
$debug_info = $stmt_debug->fetchAll();

// Get user's peminjaman history
$stmt = $pdo->prepare("
    SELECT p.*, ak.merk_type, ak.no_polisi, ak.jenis_kendaraan
    FROM peminjaman p
    JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id
    WHERE p.pegawai_id = ?
    ORDER BY p.created_at DESC
    LIMIT 10
");

// Cari pegawai_id berdasarkan user_id dari session
$stmt_pegawai = $pdo->prepare("SELECT pegawai_id FROM users WHERE id = ?");
$stmt_pegawai->execute([$_SESSION['user_id']]);
$user_data = $stmt_pegawai->fetch();

if ($user_data && $user_data['pegawai_id']) {
    $stmt->execute([$user_data['pegawai_id']]);
    $riwayat = $stmt->fetchAll();
} else {
    $riwayat = [];
}

// Get user profile information
if ($user_data && $user_data['pegawai_id']) {
    $stmt_profile = $pdo->prepare("SELECT * FROM pegawai WHERE id = ?");
    $stmt_profile->execute([$user_data['pegawai_id']]);
    $user_profile = $stmt_profile->fetch();
} else {
    $user_profile = null;
}

// Get current borrowings for return alerts
$current_borrowings = [];
if ($user_data && $user_data['pegawai_id']) {
    try {
        $stmt_current = $pdo->prepare("
            SELECT p.*, ak.merk_type, ak.no_polisi, ak.jenis_kendaraan
            FROM peminjaman p
            JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id
            WHERE p.pegawai_id = ? AND p.status = 'dipinjam'
            ORDER BY p.tanggal_pinjam DESC
        ");
        $stmt_current->execute([$user_data['pegawai_id']]);
        $current_borrowings = $stmt_current->fetchAll();
    } catch (PDOException $e) {
        // Column might not exist yet, ignore for now
        $current_borrowings = [];
    }
}

// Check if user has active borrowing (dipinjam or menunggu_persetujuan)
$has_active_loan = false;
$active_loan_info = null;
if ($user_data && $user_data['pegawai_id']) {
    try {
        $stmt_active = $pdo->prepare("
            SELECT p.*, ak.merk_type, ak.no_polisi, ak.jenis_kendaraan
            FROM peminjaman p
            JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id
            WHERE p.pegawai_id = ? AND p.status IN ('dipinjam', 'menunggu_persetujuan')
            ORDER BY p.id DESC
            LIMIT 1
        ");
        $stmt_active->execute([$user_data['pegawai_id']]);
        $active_loan_info = $stmt_active->fetch();
        $has_active_loan = ($active_loan_info !== false);
    } catch (PDOException $e) {
        $has_active_loan = false;
        $active_loan_info = null;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pinjam Kendaraan - Manajemen Aset Dishub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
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
            padding: 30px;
        }

        .kendaraan-card {
            transition: all 0.3s ease;
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-radius: 15px;
        }

        .kendaraan-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .kendaraan-card.condition-warning {
            border-left: 4px solid #ffc107;
        }

        .kendaraan-card.condition-good {
            border-left: 4px solid #28a745;
        }

        .vehicle-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .vehicle-mobil {
            color: #007bff;
        }

        .vehicle-motor {
            color: #28a745;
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

        .warning-box {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }

        .condition-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            z-index: 2;
        }

        .status-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            z-index: 2;
        }

        .vehicle-info {
            margin-top: 40px;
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

        .form-check-input:checked {
            background-color: #667eea;
            border-color: #667eea;
        }

        .duration-info {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border-left: 4px solid #2196f3;
        }

        .agreement-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
        }

        /* Custom SweetAlert Styling */
        .swal2-popup {
            font-family: 'Inter', sans-serif !important;
        }

        .swal2-title {
            font-size: 1.8rem !important;
            font-weight: 600 !important;
        }

        .swal2-html-container {
            font-size: 0.95rem !important;
        }

        .swal2-confirm {
            font-weight: 500 !important;
            padding: 0.5rem 1.5rem !important;
        }

        .swal2-cancel {
            font-weight: 500 !important;
            padding: 0.5rem 1.5rem !important;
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

            .kendaraan-card {
                margin-bottom: 1rem;
            }

            .vehicle-icon {
                font-size: 2rem;
            }
        }

        @media (max-width: 576px) {
            .content-wrapper {
                padding: 15px;
            }

            .form-section {
                padding: 1.5rem;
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
                <a href="pinjam_kendaraan.php" class="active">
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
                <span class="h5 mb-0">Pinjam Kendaraan</span>
                <small class="text-muted ms-2">
                    <i class="fas fa-sync-alt"></i> Auto-refresh setiap 30 detik
                </small>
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
            <!-- Alert Messages -->
            <?php if (isset($success) && isset($success_data)): ?>
                <!-- Hidden data for success popup -->
                <div id="successData" style="display: none;" 
                     data-success="true" 
                     data-message="<?= htmlspecialchars($success) ?>"
                     data-vehicle-name="<?= htmlspecialchars($success_data['vehicle']['merk_type']) ?>"
                     data-vehicle-plat="<?= htmlspecialchars($success_data['vehicle']['no_polisi']) ?>"
                     data-vehicle-type="<?= htmlspecialchars($success_data['vehicle']['jenis_kendaraan']) ?>"
                     data-tujuan="<?= htmlspecialchars($success_data['tujuan']) ?>"
                     data-keperluan="<?= htmlspecialchars($success_data['keperluan']) ?>"
                     data-tanggal-pinjam="<?= htmlspecialchars($success_data['tanggal_pinjam']) ?>"
                     data-tanggal-kembali="<?= htmlspecialchars($success_data['tanggal_kembali']) ?>">
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <!-- Error popup trigger -->
                <div id="errorData" style="display: none;" 
                     data-error="true" 
                     data-message="<?= htmlspecialchars($error) ?>">
                </div>
            <?php endif; ?>

            <!-- Return Alerts -->
            <?= displayReturnAlerts($return_alerts) ?>

            <!-- Real-time Status Info -->
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Status Real-time:</strong> 
                Halaman ini menampilkan status kendaraan secara real-time. 
                Kendaraan yang sedang dipinjam akan otomatis menjadi tidak dapat dipilih oleh user lain.
                <br><small><i class="fas fa-sync-alt"></i> Halaman akan refresh otomatis setiap 30 detik untuk memastikan status terkini.</small>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>

            <!-- Alert untuk peminjaman aktif -->
            <?php if ($has_active_loan && $active_loan_info): ?>
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Informasi Peminjaman Aktif</strong><br>
                    Anda sedang memiliki peminjaman aktif untuk kendaraan 
                    <strong><?= htmlspecialchars($active_loan_info['merk_type']) ?> (<?= htmlspecialchars($active_loan_info['no_polisi']) ?>)</strong>
                    dengan status <span class="badge bg-<?= $active_loan_info['status'] == 'dipinjam' ? 'success' : 'warning' ?>"><?= ucfirst(str_replace('_', ' ', $active_loan_info['status'])) ?></span>.
                    <br><small>Silakan selesaikan peminjaman tersebut terlebih dahulu sebelum meminjam kendaraan lain.</small>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- User Profile Check -->
            <?php if (!$user_profile): ?>
                <div class="warning-box">
                    <h5 class="text-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>Peringatan
                    </h5>
                    <p class="mb-2">Akun Anda belum terhubung dengan data pegawai.</p>
                    <p class="mb-0">Silakan hubungi administrator untuk mengatur relasi data pegawai Anda agar dapat meminjam kendaraan.</p>
                </div>
            <?php endif; ?>

            <!-- User Info Section -->
            <?php if ($user_profile): ?>
                <div class="form-section">
                    <div class="section-title">
                        <h4><i class="fas fa-user me-2"></i>Informasi Peminjam</h4>
                        <p class="text-muted mb-0">Data pegawai yang akan tercatat dalam peminjaman</p>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Nama:</strong> <?= htmlspecialchars($user_profile['nama']) ?></p>
                            <p><strong>NIP:</strong> <?= htmlspecialchars($user_profile['nip']) ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Jabatan:</strong> <?= htmlspecialchars($user_profile['jabatan']) ?></p>
                            <p><strong>Unit Kerja:</strong> <?= htmlspecialchars($user_profile['unit_kerja']) ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Available Vehicles -->
            <div class="form-section">
                <div class="section-title">
                    <h4><i class="fas fa-car me-2"></i>Kendaraan Tersedia (<?= count($kendaraan) ?> unit)</h4>
                    <p class="text-muted mb-0">Pilih kendaraan yang ingin dipinjam</p>
                </div>

                <!-- Summary Info -->
                <div class="alert alert-info mb-4">
                    <div class="row">
                        <div class="col-md-8">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Menampilkan <?= count($kendaraan) ?> kendaraan dinas.</strong>
                            <br><small class="text-muted">
                                📋 <strong>Aturan Peminjaman:</strong><br>
                                • <span class="badge bg-info">👥 Operasional Umum</span> = <strong class="text-success">BISA DIPINJAM</strong><br>
                                • <span class="badge bg-danger">🔒 Kendaraan Khusus</span> = <strong class="text-danger">TIDAK BISA DIPINJAM</strong> (Kepala Dinas, Kabid, Kasubag, Sekretaris, dll)<br>
                                • Semua kendaraan tetap ditampilkan untuk transparansi<br>
                                • Periksa status pajak sebelum menggunakan kendaraan
                            </small>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted">
                                <strong>Status Semua Kendaraan:</strong><br>
                                <?php foreach ($debug_info as $info): ?>
                                    <span class="badge bg-secondary me-1">
                                        <?= ucfirst($info['status_pemakaian']) ?>: <?= $info['jumlah'] ?>
                                    </span><br>
                                <?php endforeach; ?>
                            </small>
                        </div>
                    </div>
                </div>

                <?php if (count($kendaraan) > 0): ?>
                    <div class="row">
                        <?php foreach ($kendaraan as $k): ?>
                            <div class="col-lg-4 col-md-6 mb-4">
                                <div class="card kendaraan-card h-100 condition-good">
                                    <div class="card-body position-relative">
                                        <!-- Status Badge -->
                                        <span class="badge bg-success condition-badge">
                                            <i class="fas fa-car"></i> Tersedia
                                        </span>

                                        <!-- Status Badge Real-time -->
                                        <?php 
                                        // Cek nama_pemakai dan kategorikan
                                        $nama_pemakai_clean = isset($k['nama_pemakai']) ? trim($k['nama_pemakai']) : '';
                                        
                                        // Kendaraan yang BISA dipinjam: hanya "operasional umum" (case insensitive)
                                        $is_operasional_umum = (strtolower($nama_pemakai_clean) === 'operasional umum');
                                        
                                        // Kendaraan yang TIDAK bisa dipinjam: semua selain "operasional umum"
                                        $has_owner = !empty($nama_pemakai_clean) && 
                                                    $nama_pemakai_clean !== '' && 
                                                    $nama_pemakai_clean !== 'NULL' && 
                                                    $nama_pemakai_clean !== 'null' &&
                                                    strtolower($nama_pemakai_clean) !== 'kosong' &&
                                                    !$is_operasional_umum; // Yang BUKAN operasional umum
                                        
                                        $pajak_expired = false;
                                        if (!empty($k['tgl_pajak'])) {
                                            $tgl_pajak = new DateTime($k['tgl_pajak']);
                                            $today = new DateTime();
                                            $pajak_expired = $today > $tgl_pajak;
                                        }
                                        // Kendaraan tersedia = tidak sedang dipinjam + operasional umum ATAU kosong
                                        $is_available = ($k['active_loans'] == 0 && $k['status_pemakaian'] == 'tersedia' && ($is_operasional_umum || empty($nama_pemakai_clean)));
                                        $real_status = $has_owner ? 'milik_pribadi' : ($is_available ? 'tersedia' : 'dipinjam');
                                        ?>
                                        <?php if ($has_owner): ?>
                                            <span class="badge bg-danger status-badge">
                                                <i class="fas fa-lock"></i> Kendaraan Khusus
                                            </span>
                                        <?php elseif ($is_operasional_umum): ?>
                                            <span class="badge bg-info status-badge">
                                                <i class="fas fa-users"></i> Operasional Umum
                                            </span>
                                        <?php elseif ($is_available): ?>
                                            <span class="badge bg-success status-badge">
                                                <i class="fas fa-check-circle"></i> Tersedia
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-danger status-badge">
                                                <i class="fas fa-user"></i> Sedang Dipinjam
                                            </span>
                                        <?php endif; ?>
                                        
                                        <div class="text-center vehicle-info">
                                            <div class="vehicle-icon <?= $k['jenis_kendaraan'] == 'mobil' ? 'vehicle-mobil' : 'vehicle-motor' ?>">
                                                <i class="fas fa-<?= $k['jenis_kendaraan'] == 'mobil' ? 'car' : 'motorcycle' ?>"></i>
                                            </div>
                                            <h5 class="card-title"><?= htmlspecialchars($k['merk_type'] ?? 'N/A') ?></h5>
                                            <p class="card-text">
                                                <strong class="text-primary"><?= strtoupper($k['no_polisi'] ?? 'N/A') ?></strong><br>
                                                <span class="badge bg-<?= $k['jenis_kendaraan'] == 'mobil' ? 'primary' : 'success' ?>">
                                                    <i class="fas fa-<?= $k['jenis_kendaraan'] == 'mobil' ? 'car' : 'motorcycle' ?>"></i> <?= ucfirst($k['jenis_kendaraan'] ?? 'N/A') ?>
                                                </span>
                                                <span class="badge bg-secondary">
                                                    <i class="fas fa-calendar"></i> <?= $k['tahun'] ?>
                                                </span>
                                                <?php if (isset($k['km_terakhir']) && $k['km_terakhir'] > 0): ?>
                                                    <span class="badge bg-info">
                                                        <i class="fas fa-tachometer-alt"></i> <?= number_format($k['km_terakhir'], 0, ',', '.') ?> KM
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-dark">
                                                        <i class="fas fa-tachometer-alt"></i> KM belum tersedia
                                                    </span>
                                                <?php endif; ?>
                                            </p>
                                            
                                            <!-- Status Pemakaian -->
                                            <p class="mb-2">
                                                <span class="badge bg-<?= $k['status_pemakaian'] == 'tersedia' ? 'success' : ($k['status_pemakaian'] == 'dipinjam' ? 'warning' : 'secondary') ?>">
                                                    <i class="fas fa-<?= $k['status_pemakaian'] == 'tersedia' ? 'check' : ($k['status_pemakaian'] == 'dipinjam' ? 'clock' : 'ban') ?>"></i>
                                                    <?= ucfirst($k['status_pemakaian']) ?>
                                                </span>
                                            </p>

                                            <!-- Status Pajak -->
                                            <?php if (isset($k['status_pajak'])): ?>
                                                <p class="text-muted mb-2">
                                                    <i class="fas fa-file-invoice"></i> 
                                                    <strong>Pajak:</strong> 
                                                    <span class="badge bg-<?= strtolower($k['status_pajak']) == 'aktif' ? 'success' : 'danger' ?>">
                                                        <?= ucfirst($k['status_pajak'] ?? 'Belum diatur') ?>
                                                    </span>
                                                    <?php if (isset($k['tgl_pajak']) && !empty($k['tgl_pajak'])): ?>
                                                        <?php 
                                                        $tgl_pajak = new DateTime($k['tgl_pajak']);
                                                        $today = new DateTime();
                                                        $diff = $today->diff($tgl_pajak);
                                                        $is_expired = $today > $tgl_pajak;
                                                        ?>
                                                        <br><small class="<?= $is_expired ? 'text-danger' : 'text-muted' ?>">
                                                            <i class="fas fa-calendar"></i> 
                                                            <?php if ($is_expired): ?>
                                                                <strong>PAJAK TELAH BERAKHIR:</strong> <?= $tgl_pajak->format('d/m/Y') ?>
                                                                (<?= $diff->days ?> hari yang lalu)
                                                            <?php else: ?>
                                                                Berlaku sampai: <?= $tgl_pajak->format('d/m/Y') ?>
                                                                (<?= $diff->days ?> hari lagi)
                                                            <?php endif; ?>
                                                        </small>
                                                        <?php if (isset($k['nilai_pajak']) && !empty($k['nilai_pajak'])): ?>
                                                            <br><small class="text-muted">
                                                                <i class="fas fa-money-bill"></i> 
                                                                Nilai: Rp <?= number_format($k['nilai_pajak'], 0, ',', '.') ?>
                                                            </small>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </p>
                                            <?php endif; ?>

                                            <!-- Warning Pajak Expired -->
                                            <?php if ($pajak_expired): ?>
                                                <div class="alert alert-warning py-2 px-3 mb-3">
                                                    <small class="text-warning">
                                                        <i class="fas fa-exclamation-triangle"></i> 
                                                        <strong>PERINGATAN:</strong> Pajak kendaraan sudah berakhir!
                                                        <br>Harap perbarui pajak sebelum digunakan.
                                                    </small>
                                                </div>
                                            <?php endif; ?>

                                            <!-- Dipakai Oleh -->
                                            <?php if (!empty($nama_pemakai_clean)): ?>
                                                <p class="text-muted mb-2">
                                                    <i class="fas fa-<?= $is_operasional_umum ? 'users' : 'user' ?>"></i> 
                                                    <strong>Dipakai oleh:</strong> 
                                                    <span class="<?= $is_operasional_umum ? 'text-info' : 'text-warning' ?>">
                                                        <?= htmlspecialchars($nama_pemakai_clean) ?>
                                                    </span>
                                                </p>
                                            <?php endif; ?>

                                            <!-- Peringatan Kendaraan Dinas -->
                                            <?php if ($has_owner): ?>
                                                <div class="alert alert-danger py-2 px-3 mb-3">
                                                    <small>
                                                        <i class="fas fa-lock"></i> 
                                                        <strong class="text-danger">⚠️ TIDAK DAPAT DIPINJAM OLEH USER LAIN</strong>
                                                        <br><em>Kendaraan ini telah ditugaskan khusus untuk pejabat/pegawai tertentu</em>
                                                    </small>
                                                </div>
                                            <?php endif; ?>

                                            <!-- Info Peminjam Saat Ini -->
                                            <?php if (!$is_available && $k['current_borrower']): ?>
                                                <div class="alert alert-info py-2 px-3 mb-3">
                                                    <small>
                                                        <i class="fas fa-user"></i> 
                                                        <strong>Sedang dipinjam oleh:</strong><br>
                                                        <?= htmlspecialchars($k['current_borrower']) ?>
                                                        <?php if ($k['loan_status']): ?>
                                                            <br><span class="badge bg-warning"><?= ucfirst($k['loan_status']) ?></span>
                                                        <?php endif; ?>
                                                    </small>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <?php if ($user_profile): ?>
                                            <?php if ($has_active_loan): ?>
                                                <button class="btn btn-danger w-100" onclick="showActiveLoanWarning()">
                                                    <i class="fas fa-ban me-2"></i>Sudah Ada Peminjaman
                                                </button>
                                            <?php elseif ($has_owner): ?>
                                                <button class="btn btn-danger w-100" disabled>
                                                    <i class="fas fa-lock me-2"></i>Tidak Dapat Dipinjam
                                                </button>
                                            <?php elseif (!$is_available): ?>
                                                <button class="btn btn-secondary w-100" disabled>
                                                    <i class="fas fa-user me-2"></i>Sedang Dipinjam
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-primary w-100" onclick="selectKendaraan(<?= htmlspecialchars(json_encode($k)) ?>)">
                                                    <i class="fas fa-hand-paper me-2"></i>Pilih Kendaraan
                                                </button>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <button class="btn btn-secondary w-100" disabled>
                                                <i class="fas fa-lock me-2"></i>Data Pegawai Diperlukan
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-car-crash fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">Tidak Ada Kendaraan Tersedia</h5>
                        <p class="text-muted">Semua kendaraan sedang dipinjam, dalam maintenance, atau rusak berat</p>
                        
                        <!-- Debug Info untuk troubleshooting -->
                        <div class="alert alert-warning mt-3">
                            <strong>Status Semua Kendaraan:</strong><br>
                            <?php foreach ($debug_info as $info): ?>
                                <span class="badge bg-secondary me-1 mb-1">
                                    <?= ucfirst($info['status_pemakaian']) ?>: <?= $info['jumlah'] ?> unit
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Borrowing Form -->
            <?php if ($user_profile): ?>
                <div class="form-section" id="formSection" style="display: none;">
                    <div class="section-title">
                        <h4><i class="fas fa-edit me-2"></i>Form Peminjaman</h4>
                        <p class="text-muted mb-0">Lengkapi data peminjaman kendaraan</p>
                    </div>

                    <form method="POST" id="peminjamanForm">
                        <input type="hidden" name="kendaraan_id" id="selectedKendaraanId">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-car me-2"></i>Kendaraan Dipilih</label>
                                    <div class="form-control bg-light" id="selectedKendaraanInfo">
                                        Pilih kendaraan terlebih dahulu
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-tachometer-alt me-2"></i>KM Saat Ini</label>
                                    <div class="form-control bg-light" id="selectedKendaraanKM">
                                        <span class="text-muted">Pilih kendaraan terlebih dahulu</span>
                                    </div>
                                    <div class="form-text">
                                        <i class="fas fa-info-circle me-1"></i>
                                        KM terakhir saat kendaraan dikembalikan. Silakan catat untuk referensi.
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-clock me-2"></i>Tanggal & Waktu Pinjam *</label>
                                    <input type="datetime-local" class="form-control" name="tanggal_pinjam" required 
                                           min="<?= date('Y-m-d\TH:i') ?>">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-map-marker-alt me-2"></i>Tujuan *</label>
                                    <input type="text" class="form-control" name="tujuan" placeholder="Contoh: Dinas ke Bekasi" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-clipboard-list me-2"></i>Keperluan *</label>
                                    <select class="form-control" name="keperluan" required>
                                        <option value="">Pilih Keperluan</option>
                                        <option value="Dinas Luar">Dinas Luar</option>
                                        <option value="Rapat">Rapat</option>
                                        <option value="Monitoring">Monitoring</option>
                                        <option value="Pengambilan Dokumen">Pengambilan Dokumen</option>
                                        <option value="Koordinasi">Koordinasi</option>
                                        <option value="Lainnya">Lainnya</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Ketentuan Pengembalian -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-calendar-check me-2"></i>Tanggal & Waktu Kembali *</label>
                                    <input type="datetime-local" class="form-control" name="tanggal_kembali" id="tanggalKembali" required 
                                           min="<?= date('Y-m-d\TH:i') ?>" onchange="checkReturnDate()">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-bell me-2"></i>Pengingat Pengembalian</label>
                                    <select class="form-control" name="reminder_hours" id="reminderHours">
                                        <option value="24">1 Hari sebelumnya</option>
                                        <option value="12">12 Jam sebelumnya</option>
                                        <option value="6">6 Jam sebelumnya</option>
                                        <option value="3">3 Jam sebelumnya</option>
                                        <option value="1">1 Jam sebelumnya</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Alert untuk durasi peminjaman -->
                        <div class="alert alert-info duration-info" id="durationAlert" style="display: none;">
                            <i class="fas fa-info-circle me-2"></i>
                            <span id="durationText"></span>
                        </div>

                        <!-- Alert untuk peringatan waktu -->
                        <div class="alert alert-warning" id="warningAlert" style="display: none;">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <span id="warningText"></span>
                        </div>

                        <!-- Ketentuan dan Peraturan -->
                        <div class="alert alert-secondary">
                            <h6><i class="fas fa-exclamation-circle me-2"></i>Ketentuan Peminjaman:</h6>
                            <ul class="mb-0 small">
                                <li>Kendaraan harus dikembalikan sesuai waktu yang ditentukan</li>
                                <li>Peringatan otomatis akan dikirim sesuai pengaturan pengingat</li>
                                <li>Keterlambatan pengembalian akan dicatat dalam sistem</li>
                                <li>Jika terjadi masalah, segera hubungi admin</li>
                                <li>Pastikan kendaraan dalam kondisi baik saat dikembalikan</li>
                            </ul>
                        </div>

                        <!-- Checkbox persetujuan -->
                        <div class="mb-3 agreement-section">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="agreement" name="agreement" required>
                                <label class="form-check-label" for="agreement">
                                    <strong>Saya menyetujui ketentuan peminjaman</strong> dan akan mengembalikan kendaraan tepat waktu sesuai dengan tanggal yang telah ditentukan
                                </label>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <?php if ($has_active_loan): ?>
                                <button type="button" class="btn btn-danger" onclick="showActiveLoanWarning()">
                                    <i class="fas fa-ban me-2"></i>Peminjaman Tidak Tersedia
                                </button>
                            <?php else: ?>
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-paper-plane me-2"></i>Ajukan Peminjaman
                                </button>
                            <?php endif; ?>
                            <button type="button" class="btn btn-secondary" onclick="cancelSelection()">
                                <i class="fas fa-times me-2"></i>Batal
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Recent History -->
            <?php if (count($riwayat) > 0): ?>
                <div class="form-section">
                    <div class="section-title">
                        <h4><i class="fas fa-history me-2"></i>Riwayat Peminjaman Terbaru</h4>
                        <p class="text-muted mb-0">10 peminjaman terakhir Anda</p>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th><i class="fas fa-car me-1"></i>Kendaraan</th>
                                    <th><i class="fas fa-clock me-1"></i>Tanggal Pinjam</th>
                                    <th><i class="fas fa-map-marker-alt me-1"></i>Tujuan</th>
                                    <th><i class="fas fa-info-circle me-1"></i>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($riwayat as $r): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($r['merk_type']) ?></strong><br>
                                            <small class="text-muted">
                                                <i class="fas fa-<?= $r['jenis_kendaraan'] == 'mobil' ? 'car' : 'motorcycle' ?>"></i>
                                                <?= htmlspecialchars($r['no_polisi']) ?>
                                            </small>
                                        </td>
                                        <td><?= date('d/m/Y H:i', strtotime($r['tanggal_pinjam'])) ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($r['tujuan']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($r['keperluan']) ?></small>
                                        </td>
                                        <td>
                                            <?php if ($r['status'] == 'pending_approval'): ?>
                                                <span class="badge bg-warning">
                                                    <i class="fas fa-clock"></i> Menunggu Persetujuan
                                                </span>
                                            <?php elseif ($r['status'] == 'dipinjam'): ?>
                                                <span class="badge bg-primary">
                                                    <i class="fas fa-car"></i> Sedang Dipinjam
                                                </span>
                                            <?php elseif (isset($r['approval_status']) && $r['approval_status'] == 'rejected'): ?>
                                                <span class="badge bg-danger">
                                                    <i class="fas fa-times"></i> Ditolak
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-success">
                                                    <i class="fas fa-check"></i> Sudah Dikembalikan
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Debug Info (Hapus di production) -->
            <div class="form-section bg-light">
                <h6 class="text-muted"><i class="fas fa-bug me-2"></i>Debug Information:</h6>
                <div class="row">
                    <div class="col-md-6">
                        <small class="text-muted">
                            <strong>Session Info:</strong><br>
                            User ID: <?= $_SESSION['user_id'] ?><br>
                            Pegawai ID: <?= $user_data['pegawai_id'] ?? 'NULL' ?><br>
                            Profile Found: <?= $user_profile ? 'YES' : 'NO' ?>
                        </small>
                    </div>
                    <div class="col-md-6">
                        <small class="text-muted">
                            <strong>Kendaraan Query:</strong><br>
                            Total Found: <?= count($kendaraan) ?> vehicles<br>
                            Query: WHERE status_pemakaian = 'tersedia'
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Function to show warning when user has active loan
        function showActiveLoanWarning() {
            const activeLoanInfo = <?= json_encode($active_loan_info) ?>;
            const vehicleName = activeLoanInfo ? activeLoanInfo.merk_type : 'Kendaraan';
            const platNomor = activeLoanInfo ? activeLoanInfo.no_polisi : '';
            const status = activeLoanInfo ? activeLoanInfo.status : '';
            
            let statusText = 'aktif';
            let statusBadge = 'warning';
            if (status === 'dipinjam') {
                statusText = 'sedang dipinjam';
                statusBadge = 'success';
            } else if (status === 'menunggu_persetujuan') {
                statusText = 'menunggu persetujuan';
                statusBadge = 'warning';
            }
            
            Swal.fire({
                title: 'Peminjaman Tidak Dapat Dilakukan',
                html: `
                    <div style="text-align: left; margin: 20px 0;">
                        <div class="alert alert-warning" style="margin-bottom: 20px;">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Anda masih memiliki peminjaman aktif!</strong>
                        </div>
                        
                        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                            <h6 style="margin-bottom: 10px; color: #495057;">
                                <i class="fas fa-car me-2"></i>Kendaraan yang Sedang Dipinjam:
                            </h6>
                            <p style="margin: 5px 0; font-weight: 600;">${vehicleName}</p>
                            <p style="margin: 5px 0; color: #6c757d;">Plat Nomor: ${platNomor}</p>
                            <p style="margin: 5px 0;">
                                Status: <span class="badge bg-${statusBadge}">${statusText}</span>
                            </p>
                        </div>
                        
                        <div style="background: #e3f2fd; padding: 15px; border-radius: 8px; border-left: 4px solid #2196f3;">
                            <h6 style="margin-bottom: 10px; color: #1976d2;">
                                <i class="fas fa-info-circle me-2"></i>Langkah Selanjutnya:
                            </h6>
                            <ul style="margin: 0; padding-left: 20px; color: #1976d2;">
                                <li>Selesaikan peminjaman yang sedang berlangsung</li>
                                <li>Kembalikan kendaraan sesuai prosedur</li>
                                <li>Pastikan status peminjaman menjadi "selesai"</li>
                                <li>Setelah itu, Anda dapat meminjam kendaraan lain</li>
                            </ul>
                        </div>
                    </div>
                `,
                icon: 'warning',
                confirmButtonText: 'Mengerti',
                confirmButtonColor: '#dc3545',
                width: '500px',
                customClass: {
                    popup: 'text-start'
                }
            });
        }

        function selectKendaraan(kendaraan) {
            // Validasi: Cek apakah kendaraan memiliki nama_pemakai selain operasional umum
            const namaPemakai = kendaraan.nama_pemakai ? kendaraan.nama_pemakai.toString().trim() : '';
            const isOperasionalUmum = namaPemakai.toLowerCase() === 'operasional umum';
            
            if (namaPemakai && 
                namaPemakai !== '' && 
                namaPemakai.toLowerCase() !== 'null' && 
                namaPemakai.toLowerCase() !== 'kosong' &&
                !isOperasionalUmum) { // Kecualikan operasional umum
                Swal.fire({
                    icon: 'error',
                    title: 'Kendaraan Tidak Dapat Dipinjam!',
                    html: `
                        <div class="text-start">
                            <p><strong>Kendaraan ini adalah kendaraan khusus:</strong></p>
                            <p>🚗 <strong>${kendaraan.merk_type}</strong> - ${kendaraan.no_polisi}</p>
                            <p>👤 <strong>Dipakai oleh:</strong> ${namaPemakai}</p>
                            <hr>
                            <p class="text-danger">
                                <i class="fas fa-lock"></i> 
                                <strong>Hanya kendaraan "Operasional Umum" yang dapat dipinjam. Kendaraan lainnya khusus untuk pejabat/pegawai tertentu.</strong>
                            </p>
                        </div>
                    `,
                    confirmButtonText: 'Mengerti',
                    confirmButtonColor: '#dc3545'
                });
                return; // Stop execution
            }
            
            // Set form values
            document.getElementById('selectedKendaraanId').value = kendaraan.id;
            
            document.getElementById('selectedKendaraanInfo').innerHTML = 
                `<i class="fas fa-${kendaraan.jenis_kendaraan == 'mobil' ? 'car' : 'motorcycle'} me-2"></i>` +
                `<strong>${kendaraan.merk_type}</strong> - ${kendaraan.no_polisi}` +
                (kendaraan.km_terakhir && kendaraan.km_terakhir > 0 ? 
                    `<br><small class="text-info"><i class="fas fa-tachometer-alt"></i> KM Terakhir: ${new Intl.NumberFormat('id-ID').format(kendaraan.km_terakhir)} KM</small>` :
                    `<br><small class="text-muted"><i class="fas fa-tachometer-alt"></i> KM belum tersedia</small>`
                );
            
            // Set KM information
            if (kendaraan.km_terakhir && kendaraan.km_terakhir > 0) {
                document.getElementById('selectedKendaraanKM').innerHTML = 
                    `<span class="text-primary fw-bold">${new Intl.NumberFormat('id-ID').format(kendaraan.km_terakhir)} KM</span>`;
            } else {
                document.getElementById('selectedKendaraanKM').innerHTML = 
                    `<span class="text-muted">KM belum tersedia</span>`;
            }
            
            // Show form and scroll to it
            document.getElementById('formSection').style.display = 'block';
            document.getElementById('formSection').scrollIntoView({ behavior: 'smooth' });
            

        }

        function cancelSelection() {
            document.getElementById('formSection').style.display = 'none';
            document.getElementById('peminjamanForm').reset();
            
            // Reset kendaraan info dan KM
            document.getElementById('selectedKendaraanInfo').innerHTML = 'Pilih kendaraan terlebih dahulu';
            document.getElementById('selectedKendaraanKM').innerHTML = '<span class="text-muted">Pilih kendaraan terlebih dahulu</span>';
        }

        // Check return date and show alerts
        function checkReturnDate() {
            const tanggalPinjam = document.querySelector('input[name="tanggal_pinjam"]').value;
            const tanggalKembali = document.getElementById('tanggalKembali').value;
            const durationAlert = document.getElementById('durationAlert');
            const warningAlert = document.getElementById('warningAlert');
            const durationText = document.getElementById('durationText');
            const warningText = document.getElementById('warningText');

            if (tanggalPinjam && tanggalKembali) {
                const startDate = new Date(tanggalPinjam);
                const endDate = new Date(tanggalKembali);
                const diffTime = Math.abs(endDate - startDate);
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                const diffHours = Math.ceil(diffTime / (1000 * 60 * 60));

                // Show duration info
                if (diffDays > 1) {
                    durationText.textContent = `Durasi peminjaman: ${diffDays} hari (${diffHours} jam)`;
                } else {
                    durationText.textContent = `Durasi peminjaman: ${diffHours} jam`;
                }
                durationAlert.style.display = 'block';

                // Check if return date is too far (more than 7 days)
                if (diffDays > 7) {
                    warningText.textContent = `⚠️ Peminjaman lebih dari 7 hari memerlukan persetujuan khusus dari admin!`;
                    warningAlert.style.display = 'block';
                    warningAlert.className = 'alert alert-danger';
                } else if (diffDays > 3) {
                    warningText.textContent = `⚠️ Peminjaman lebih dari 3 hari, pastikan Anda benar-benar memerlukan waktu selama ini.`;
                    warningAlert.style.display = 'block';
                    warningAlert.className = 'alert alert-warning';
                } else {
                    warningAlert.style.display = 'none';
                }

                // Update minimum return date
                const minReturnDate = new Date(startDate.getTime() + (2 * 60 * 60 * 1000)); // Minimum 2 hours after start
                document.getElementById('tanggalKembali').min = minReturnDate.toISOString().slice(0, 16);
            }
        }

        // Function to show popup messages for success/error
        function showPopupMessages() {
            // Check for success popup
            const successData = document.getElementById('successData');
            if (successData && successData.dataset.success === 'true') {
                const vehicleName = successData.dataset.vehicleName;
                const vehiclePlat = successData.dataset.vehiclePlat;
                const vehicleType = successData.dataset.vehicleType;
                const tujuan = successData.dataset.tujuan;
                const keperluan = successData.dataset.keperluan;
                const tanggalPinjam = new Date(successData.dataset.tanggalPinjam).toLocaleDateString('id-ID', {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });
                const tanggalKembali = new Date(successData.dataset.tanggalKembali).toLocaleDateString('id-ID', {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });

                const vehicleIcon = vehicleType === 'mobil' ? '🚗' : '🏍️';

                Swal.fire({
                    title: '⏳ Peminjaman Berhasil Diajukan!',
                    html: `
                        <div class="text-start">
                            <div class="alert alert-warning border-0 mb-3" style="background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);">
                                <h5 class="alert-heading mb-2">
                                    <i class="fas fa-clock text-warning me-2"></i>
                                    Menunggu Persetujuan
                                </h5>
                                <p class="mb-0">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Peminjaman Anda sedang menunggu persetujuan dari Kepala Dinas, Staff Dinas, atau Pengurus Barang.
                                </p>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-12">
                                    <div class="card border-primary">
                                        <div class="card-header bg-primary text-white">
                                            <i class="fas fa-car me-2"></i>Detail Kendaraan yang Diajukan
                                        </div>
                                        <div class="card-body">
                                            <h5 class="card-title">${vehicleIcon} ${vehicleName}</h5>
                                            <p class="card-text">
                                                <strong>Plat Nomor:</strong> ${vehiclePlat}<br>
                                                <strong>Jenis:</strong> ${vehicleType.charAt(0).toUpperCase() + vehicleType.slice(1)}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <div class="card border-info h-100">
                                        <div class="card-header bg-info text-white">
                                            <i class="fas fa-calendar-alt me-2"></i>Waktu Pinjam
                                        </div>
                                        <div class="card-body">
                                            <small class="text-muted">Mulai:</small><br>
                                            <strong>${tanggalPinjam}</strong>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card border-warning h-100">
                                        <div class="card-header bg-warning text-dark">
                                            <i class="fas fa-calendar-check me-2"></i>Waktu Kembali
                                        </div>
                                        <div class="card-body">
                                            <small class="text-muted">Harus dikembalikan:</small><br>
                                            <strong class="text-warning">${tanggalKembali}</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card border-secondary">
                                <div class="card-header bg-secondary text-white">
                                    <i class="fas fa-info-circle me-2"></i>Detail Perjalanan
                                </div>
                                <div class="card-body">
                                    <p class="mb-2"><strong>Tujuan:</strong> ${tujuan}</p>
                                    <p class="mb-0"><strong>Keperluan:</strong> ${keperluan}</p>
                                </div>
                            </div>

                            <div class="alert alert-info border-0 mt-3" style="background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%);">
                                <h6 class="alert-heading mb-2">
                                    <i class="fas fa-info-circle me-2"></i>Langkah Selanjutnya:
                                </h6>
                                <ul class="mb-0 ps-3">
                                    <li>Peminjaman Anda akan diproses oleh pihak yang berwenang</li>
                                    <li>Anda akan mendapat notifikasi jika peminjaman disetujui atau ditolak</li>
                                    <li>Cek status peminjaman di menu "Riwayat Peminjaman"</li>
                                    <li>Kendaraan baru bisa digunakan setelah mendapat persetujuan</li>
                                </ul>
                            </div>
                        </div>
                    `,
                    icon: 'warning',
                    showConfirmButton: true,
                    confirmButtonText: '✅ Mengerti',
                    confirmButtonColor: '#ffc107',
                    showCancelButton: true,
                    cancelButtonText: '📋 Lihat Riwayat',
                    cancelButtonColor: '#6c757d',
                    width: '600px',
                    backdrop: 'rgba(0,0,0,0.4)',
                    allowOutsideClick: false,
                    customClass: {
                        popup: 'animate__animated animate__zoomIn',
                        title: 'text-success'
                    }
                }).then((result) => {
                    if (result.dismiss === Swal.DismissReason.cancel) {
                        // Redirect to riwayat peminjaman
                        window.location.href = 'riwayat_peminjaman.php';
                    }
                });
            }

            // Check for error popup
            const errorData = document.getElementById('errorData');
            if (errorData && errorData.dataset.error === 'true') {
                Swal.fire({
                    title: '❌ Peminjaman Gagal!',
                    text: errorData.dataset.message,
                    icon: 'error',
                    confirmButtonText: 'Coba Lagi',
                    confirmButtonColor: '#dc3545',
                    customClass: {
                        popup: 'animate__animated animate__shakeX'
                    }
                });
            }
        }

        // Function to check if user has overdue returns
        function checkOverdueReturns() {
            const currentTime = new Date();
            
            // Check if user has active borrowings approaching return time
            <?php if (!empty($current_borrowings)): ?>
                <?php foreach ($current_borrowings as $borrowing): ?>
                    <?php if (isset($borrowing['tanggal_kembali']) && $borrowing['tanggal_kembali']): ?>
                        const returnDate<?= $borrowing['id'] ?> = new Date('<?= $borrowing['tanggal_kembali'] ?>');
                        const hoursUntilReturn = (returnDate<?= $borrowing['id'] ?> - currentTime) / (1000 * 60 * 60);
                        
                        if (hoursUntilReturn <= 24 && hoursUntilReturn > 0) {
                            showReturnReminder('<?= addslashes($borrowing['merk_type']) ?>', '<?= addslashes($borrowing['no_polisi']) ?>', Math.round(hoursUntilReturn));
                        } else if (hoursUntilReturn <= 0) {
                            showOverdueAlert('<?= addslashes($borrowing['merk']) ?> <?= addslashes($borrowing['model']) ?>', '<?= addslashes($borrowing['plat_nomor']) ?>');
                        }
                    <?php else: ?>
                        // For borrowings without return date, assume default 1 day duration
                        const borrowDate<?= $borrowing['id'] ?> = new Date('<?= $borrowing['tanggal_pinjam'] ?>');
                        const defaultReturnDate = new Date(borrowDate<?= $borrowing['id'] ?>.getTime() + (24 * 60 * 60 * 1000));
                        const hoursUntilDefault = (defaultReturnDate - currentTime) / (1000 * 60 * 60);
                        
                        if (hoursUntilDefault <= 0) {
                            showOverdueAlert('<?= addslashes($borrowing['merk']) ?> <?= addslashes($borrowing['model']) ?>', '<?= addslashes($borrowing['plat_nomor']) ?>');
                        }
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        }

        // Show return reminder
        function showReturnReminder(vehicle, plat, hours) {
            const reminderHTML = `
                <div class="alert alert-warning alert-dismissible fade show return-reminder-alert" role="alert">
                    <i class="fas fa-clock me-2"></i>
                    <strong>Pengingat Pengembalian!</strong><br>
                    Kendaraan <strong>${vehicle} (${plat})</strong> harus dikembalikan dalam <strong>${hours} jam</strong>.
                    <br><small>Silakan persiapkan pengembalian atau hubungi admin jika ada kendala.</small>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            
            // Add to top of content
            const contentWrapper = document.querySelector('.content-wrapper');
            contentWrapper.insertAdjacentHTML('afterbegin', reminderHTML);
        }

        // Show overdue alert
        function showOverdueAlert(vehicle, plat) {
            const overdueHTML = `
                <div class="alert alert-danger alert-dismissible fade show overdue-alert" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>KENDARAAN TERLAMBAT DIKEMBALIKAN!</strong><br>
                    Kendaraan <strong>${vehicle} (${plat})</strong> sudah melewati batas waktu pengembalian.
                    <br><small><strong>Segera kembalikan kendaraan atau hubungi admin!</strong></small>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            
            // Add to top of content
            const contentWrapper = document.querySelector('.content-wrapper');
            contentWrapper.insertAdjacentHTML('afterbegin', overdueHTML);
        }

        // Set minimum datetime to current time and setup return date
        document.addEventListener('DOMContentLoaded', function() {
            const now = new Date();
            now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
            const datetimeInput = document.querySelector('input[name="tanggal_pinjam"]');
            const returnInput = document.getElementById('tanggalKembali');
            
            if (datetimeInput) {
                datetimeInput.value = now.toISOString().slice(0, 16);
                
                // Set default return date to 1 day later
                const tomorrow = new Date(now.getTime() + (24 * 60 * 60 * 1000));
                if (returnInput) {
                    returnInput.value = tomorrow.toISOString().slice(0, 16);
                    returnInput.min = now.toISOString().slice(0, 16);
                }
            }

            // Check for overdue returns on page load
            checkOverdueReturns();

            // Check for success/error messages and show popups
            showPopupMessages();

            // Update return date when borrow date changes
            datetimeInput?.addEventListener('change', function() {
                const borrowDate = new Date(this.value);
                const minReturnDate = new Date(borrowDate.getTime() + (2 * 60 * 60 * 1000)); // Minimum 2 hours
                if (returnInput) {
                    returnInput.min = minReturnDate.toISOString().slice(0, 16);
                    // If current return date is before new minimum, update it
                    if (new Date(returnInput.value) < minReturnDate) {
                        returnInput.value = minReturnDate.toISOString().slice(0, 16);
                    }
                    checkReturnDate();
                }
            });
        });

        // Auto refresh page every 5 minutes to show updated vehicle status
        setTimeout(function() {
            if (confirm('Refresh halaman untuk melihat status kendaraan terbaru?')) {
                location.reload();
            }
        }, 300000); // 5 minutes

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

        // Form validation to prevent submission if user has active loan
        document.addEventListener('DOMContentLoaded', function() {
            const peminjamanForm = document.querySelector('form[method="POST"]');
            
            // Auto-refresh halaman setiap 30 detik untuk update status kendaraan real-time
            setInterval(function() {
                // Cek apakah tidak sedang mengisi form untuk menghindari kehilangan data
                const activeElement = document.activeElement;
                const formInputs = document.querySelectorAll('input, textarea, select');
                let isFormActive = false;
                
                formInputs.forEach(input => {
                    if (input === activeElement || input.value.trim() !== '') {
                        isFormActive = true;
                    }
                });
                
                // Hanya refresh jika user tidak sedang mengisi form
                if (!isFormActive) {
                    window.location.reload();
                }
            }, 30000); // 30 detik
            const hasActiveLoan = <?= $has_active_loan ? 'true' : 'false' ?>;
            
            if (peminjamanForm && hasActiveLoan) {
                peminjamanForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    showActiveLoanWarning();
                    return false;
                });
            }
        });
    </script>
</body>
</html>