<?php
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../includes/notification_consistency.php';
requireUser();

// Get user's pegawai_id
$stmt_user = $pdo->prepare("SELECT pegawai_id FROM users WHERE id = ?");
$stmt_user->execute([$_SESSION['user_id']]);
$user_data = $stmt_user->fetch();
$pegawai_id = $user_data['pegawai_id'] ?? null;

// Get pending peminjaman for this user
$pending_peminjaman = [];
if ($pegawai_id) {
    $stmt = $pdo->prepare("
        SELECT p.*, ak.merk, ak.model, ak.plat_nomor, ak.jenis, ak.warna,
               DATEDIFF(p.tanggal_pinjam, NOW()) as hari_tersisa,
               DATE_FORMAT(p.created_at, '%d/%m/%Y %H:%i') as tanggal_ajukan,
               DATE_FORMAT(p.tanggal_pinjam, '%d/%m/%Y %H:%i') as tanggal_rencana_pinjam,
               CASE 
                   WHEN p.approval_status = 'pending' THEN 'Menunggu Persetujuan'
                   WHEN p.approval_status = 'rejected' THEN 'Ditolak'
                   ELSE 'Disetujui'
               END as status_text,
               CASE 
                   WHEN p.approval_status = 'pending' THEN 'warning'
                   WHEN p.approval_status = 'rejected' THEN 'danger'
                   ELSE 'success'
               END as status_color
        FROM peminjaman p
        JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id
        WHERE p.pegawai_id = ? 
        AND p.approval_status IN ('pending', 'rejected')
        ORDER BY p.created_at DESC
    ");
    $stmt->execute([$pegawai_id]);
    $pending_peminjaman = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get statistics for this user
$stats = [
    'pending' => 0,
    'approved' => 0,
    'rejected' => 0,
    'total' => 0
];

if ($pegawai_id) {
    $stmt = $pdo->prepare("SELECT approval_status, COUNT(*) as count FROM peminjaman WHERE pegawai_id = ? GROUP BY approval_status");
    $stmt->execute([$pegawai_id]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($results as $result) {
        $stats[$result['approval_status']] = $result['count'];
        $stats['total'] += $result['count'];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Peminjaman Saya - Manajemen Aset</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-gradient: linear-gradient(135deg, #56ab2f 0%, #a8e6cf 100%);
            --warning-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --danger-gradient: linear-gradient(135deg, #ff6b6b 0%, #feca57 100%);
            --info-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --card-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            --card-hover-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            --border-radius: 20px;
            --transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: var(--primary-gradient);
            min-height: 100vh;
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(120, 219, 255, 0.2) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }

        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .glass-morphism {
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: var(--card-shadow);
        }

        .status-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 30px;
            overflow: hidden;
            transition: var(--transition);
        }

        .status-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--card-hover-shadow);
        }

        .header-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-align: center;
            padding: 40px 30px;
            position: relative;
            overflow: hidden;
        }

        .header-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(5deg); }
        }

        .header-card h2 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            text-align: center;
            padding: 30px 20px;
            border-radius: var(--border-radius);
            color: white;
            margin-bottom: 20px;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            cursor: pointer;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.2);
            transition: left 0.5s;
        }

        .stat-card:hover::before {
            left: 100%;
        }

        .stat-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }

        .stat-pending { 
            background: var(--warning-gradient);
            box-shadow: 0 10px 25px rgba(240, 147, 251, 0.4);
        }
        
        .stat-approved { 
            background: var(--success-gradient);
            box-shadow: 0 10px 25px rgba(86, 171, 47, 0.4);
        }
        
        .stat-rejected { 
            background: var(--danger-gradient);
            box-shadow: 0 10px 25px rgba(255, 107, 107, 0.4);
        }
        
        .stat-total { 
            background: var(--info-gradient);
            box-shadow: 0 10px 25px rgba(79, 172, 254, 0.4);
        }

        .vehicle-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.9;
            filter: drop-shadow(0 2px 5px rgba(0, 0, 0, 0.2));
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            margin: 10px 0;
            text-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }

        .pending-item, .rejected-item {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 18px;
            padding: 25px;
            margin-bottom: 20px;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .pending-item {
            border-left: 6px solid #f093fb;
            box-shadow: 0 10px 25px rgba(240, 147, 251, 0.2);
        }

        .rejected-item {
            border-left: 6px solid #ff6b6b;
            box-shadow: 0 10px 25px rgba(255, 107, 107, 0.2);
        }

        .pending-item:hover, .rejected-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--card-hover-shadow);
        }

        .vehicle-display {
            text-align: center;
            padding: 20px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 15px;
            margin-bottom: 20px;
        }

        .vehicle-display .vehicle-icon {
            font-size: 3.5rem;
            color: #6c757d;
            margin-bottom: 15px;
        }

        .status-badge {
            font-size: 0.9rem;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .vehicle-details h5 {
            font-size: 1.4rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .detail-row {
            display: flex;
            align-items: center;
            margin-bottom: 8px;
            font-size: 0.95rem;
        }

        .detail-row i {
            width: 20px;
            color: #6c757d;
            margin-right: 10px;
        }

        .timeline-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 15px;
            padding: 20px;
            margin: 15px 0;
        }

        .timeline-item {
            position: relative;
            padding: 15px 0;
            border-left: 3px solid #e9ecef;
            padding-left: 25px;
            margin-bottom: 15px;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: -8px;
            top: 20px;
            width: 14px;
            height: 14px;
            background: #007bff;
            border-radius: 50%;
            border: 3px solid white;
            box-shadow: 0 0 0 2px #007bff;
        }

        .timeline-item:last-child {
            border-left-color: transparent;
        }

        .timeline-label {
            font-size: 0.85rem;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }

        .timeline-value {
            font-size: 1rem;
            font-weight: 600;
            color: #2c3e50;
            margin-top: 5px;
        }

        .alert-custom {
            border: none;
            border-radius: 12px;
            padding: 15px 20px;
            font-size: 0.9rem;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .no-pending {
            text-align: center;
            padding: 80px 20px;
            color: #6c757d;
        }

        .no-pending .success-icon {
            font-size: 5rem;
            color: #28a745;
            margin-bottom: 30px;
            filter: drop-shadow(0 4px 10px rgba(40, 167, 69, 0.3));
        }

        .no-pending h4 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 15px;
            color: #2c3e50;
        }

        .btn-modern {
            padding: 15px 30px;
            border-radius: 25px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            border: none;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .btn-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.2);
            transition: left 0.5s;
        }

        .btn-modern:hover::before {
            left: 100%;
        }

        .btn-primary-modern {
            background: var(--primary-gradient);
            color: white;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }

        .btn-primary-modern:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(102, 126, 234, 0.6);
        }

        .refresh-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--warning-gradient);
            border: none;
            color: white;
            font-size: 1.2rem;
            transition: var(--transition);
            box-shadow: 0 8px 25px rgba(240, 147, 251, 0.4);
        }

        .refresh-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 12px 35px rgba(240, 147, 251, 0.6);
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .animate-in {
            animation: slideInUp 0.6s ease-out;
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .main-container {
                padding: 20px 15px;
            }
            
            .header-card h2 {
                font-size: 2rem;
            }
            
            .vehicle-icon {
                font-size: 2.5rem;
            }
            
            .stat-number {
                font-size: 2rem;
            }
            
            .pending-item, .rejected-item {
                padding: 20px;
            }
            
            .refresh-btn {
                width: 50px;
                height: 50px;
                bottom: 20px;
                right: 20px;
            }
        }

        /* Loading Animation */
        .loading-shimmer {
            background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
            background-size: 200% 100%;
            animation: shimmer 1.5s infinite;
        }

        @keyframes shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }

        /* Notification Icon Styling */
        .notification-icon {
            position: relative;
            cursor: pointer;
            padding: 12px;
            border-radius: 12px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            color: #64748b;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            backdrop-filter: blur(10px);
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
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Header -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="status-card header-card animate-in">
                    <!-- Top Actions Bar -->
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <a href="dashboard.php" class="btn glass-morphism text-white" style="border-radius: 50px; padding: 12px 25px;">
                            <i class="fas fa-arrow-left me-2"></i>
                            Kembali ke Dashboard
                        </a>
                        
                        <!-- Notification Bell Icon -->
                        <div class="notification-icon" onclick="showNotifications()">
                            <i class="fas fa-bell position-relative"></i>
                            <?php if ($notification_count > 0): ?>
                                <span class="notification-badge"><?= $notification_count ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <h2 class="mb-3">
                        <i class="fas fa-clock me-3"></i>
                        Status Peminjaman Saya
                    </h2>
                    <p class="mb-0 opacity-75" style="font-size: 1.1rem;">
                        Pantau status persetujuan peminjaman kendaraan Anda secara real-time
                    </p>
                </div>
            </div>
        </div>

        <!-- Statistics -->
        <div class="row mb-5">
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stat-card stat-pending animate-in" style="animation-delay: 0.1s;">
                    <div class="vehicle-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?= $stats['pending'] ?></div>
                    <p class="mb-0 fw-bold">Menunggu Persetujuan</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stat-card stat-approved animate-in" style="animation-delay: 0.2s;">
                    <div class="vehicle-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number"><?= $stats['approved'] ?></div>
                    <p class="mb-0 fw-bold">Disetujui</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stat-card stat-rejected animate-in" style="animation-delay: 0.3s;">
                    <div class="vehicle-icon">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-number"><?= $stats['rejected'] ?></div>
                    <p class="mb-0 fw-bold">Ditolak</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stat-card stat-total animate-in" style="animation-delay: 0.4s;">
                    <div class="vehicle-icon">
                        <i class="fas fa-list"></i>
                    </div>
                    <div class="stat-number"><?= $stats['total'] ?></div>
                    <p class="mb-0 fw-bold">Total Pengajuan</p>
                </div>
            </div>
        </div>

        <!-- Pending Peminjaman -->
        <div class="row">
            <div class="col-12">
                <div class="status-card animate-in" style="animation-delay: 0.5s;">
                    <div class="card-header bg-transparent border-0 pb-0" style="padding: 30px 30px 0;">
                        <h4 class="mb-0 d-flex align-items-center">
                            <i class="fas fa-hourglass-half text-warning me-3" style="font-size: 1.5rem;"></i>
                            <span>Peminjaman Menunggu Persetujuan</span>
                            <?php if (count($pending_peminjaman) > 0): ?>
                                <span class="badge bg-warning ms-3 pulse px-3 py-2"><?= count($pending_peminjaman) ?></span>
                            <?php endif; ?>
                        </h4>
                    </div>
                    <div class="card-body" style="padding: 30px;">
                        <?php if (count($pending_peminjaman) > 0): ?>
                            <?php foreach ($pending_peminjaman as $index => $item): ?>
                                <div class="<?= $item['approval_status'] == 'rejected' ? 'rejected-item' : 'pending-item' ?> animate-in" style="animation-delay: <?= 0.6 + ($index * 0.1) ?>s;">
                                    <div class="row">
                                        <!-- Vehicle Display -->
                                        <div class="col-lg-3 col-md-4 mb-4 mb-md-0">
                                            <div class="vehicle-display">
                                                <div class="vehicle-icon">
                                                    <i class="fas fa-<?= $item['jenis'] == 'mobil' ? 'car' : 'motorcycle' ?>"></i>
                                                </div>
                                                <span class="badge bg-<?= $item['status_color'] ?> status-badge">
                                                    <?= $item['status_text'] ?>
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <!-- Vehicle Details -->
                                        <div class="col-lg-4 col-md-8 mb-4 mb-lg-0">
                                            <div class="vehicle-details">
                                                <h5><?= htmlspecialchars($item['merk']) ?> <?= htmlspecialchars($item['model']) ?></h5>
                                                
                                                <div class="detail-row">
                                                    <i class="fas fa-hashtag"></i>
                                                    <strong><?= strtoupper($item['plat_nomor']) ?></strong>
                                                </div>
                                                
                                                <?php if ($item['warna']): ?>
                                                    <div class="detail-row">
                                                        <i class="fas fa-palette"></i>
                                                        <span><?= htmlspecialchars($item['warna']) ?></span>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <div class="detail-row">
                                                    <i class="fas fa-map-marker-alt"></i>
                                                    <span><?= htmlspecialchars($item['tujuan']) ?></span>
                                                </div>
                                                
                                                <div class="detail-row">
                                                    <i class="fas fa-clipboard-list"></i>
                                                    <span><?= htmlspecialchars($item['keperluan']) ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Timeline -->
                                        <div class="col-lg-3 col-md-6 mb-4 mb-lg-0">
                                            <div class="timeline-section">
                                                <div class="timeline-item">
                                                    <div class="timeline-label">Diajukan</div>
                                                    <div class="timeline-value"><?= $item['tanggal_ajukan'] ?></div>
                                                </div>
                                                <div class="timeline-item">
                                                    <div class="timeline-label">Rencana Pinjam</div>
                                                    <div class="timeline-value"><?= $item['tanggal_rencana_pinjam'] ?></div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Status & Actions -->
                                        <div class="col-lg-2 col-md-6">
                                            <?php if ($item['approval_status'] == 'pending'): ?>
                                                <?php if ($item['hari_tersisa'] < 0): ?>
                                                    <div class="alert alert-danger alert-custom mb-3">
                                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                                        <strong>Terlewat <?= abs($item['hari_tersisa']) ?> hari</strong>
                                                    </div>
                                                <?php elseif ($item['hari_tersisa'] <= 1): ?>
                                                    <div class="alert alert-warning alert-custom mb-3">
                                                        <i class="fas fa-clock me-2"></i>
                                                        <strong><?= $item['hari_tersisa'] == 0 ? 'Hari ini' : '1 hari lagi' ?></strong>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="alert alert-info alert-custom mb-3">
                                                        <i class="fas fa-calendar me-2"></i>
                                                        <strong><?= $item['hari_tersisa'] ?> hari lagi</strong>
                                                    </div>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            
                                            <?php if ($item['approval_status'] == 'rejected' && $item['rejection_reason']): ?>
                                                <div class="alert alert-danger alert-custom mb-3">
                                                    <div class="fw-bold mb-2">Alasan ditolak:</div>
                                                    <small><?= htmlspecialchars($item['rejection_reason']) ?></small>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-pending animate-in" style="animation-delay: 0.6s;">
                                <div class="success-icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <h4>Tidak Ada Peminjaman Pending</h4>
                                <p class="text-muted mb-5">
                                    Semua peminjaman Anda sudah diproses atau belum ada pengajuan pending.
                                </p>
                                <a href="pinjam_kendaraan.php" class="btn btn-modern btn-primary-modern">
                                    <i class="fas fa-plus me-2"></i>
                                    Ajukan Peminjaman Baru
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-5">
            <div class="col-12 text-center">
                <div class="animate-in" style="animation-delay: 0.8s;">
                    <a href="pinjam_kendaraan.php" class="btn btn-modern btn-primary-modern me-4 mb-3">
                        <i class="fas fa-plus me-2"></i>
                        Ajukan Peminjaman Baru
                    </a>
                    <a href="riwayat_peminjaman.php" class="btn btn-modern glass-morphism text-white mb-3">
                        <i class="fas fa-history me-2"></i>
                        Lihat Semua Riwayat
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Refresh Button -->
    <button class="refresh-btn" onclick="refreshPage()" title="Refresh Status">
        <i class="fas fa-sync-alt"></i>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enhanced refresh functionality
        function refreshPage() {
            const refreshBtn = document.querySelector('.refresh-btn');
            const icon = refreshBtn.querySelector('i');
            
            // Add loading state
            icon.className = 'fas fa-spinner fa-spin';
            refreshBtn.style.transform = 'scale(0.9)';
            
            // Show loading toast
            showToast('Memperbarui status...', 'info');
            
            setTimeout(() => {
                location.reload();
            }, 1000);
        }

        // Auto refresh every 60 seconds with notification
        let refreshInterval;
        function startAutoRefresh() {
            refreshInterval = setInterval(function() {
                showToast('Status diperbarui otomatis', 'success');
                setTimeout(() => {
                    location.reload();
                }, 2000);
            }, 60000);
        }

        // Toast notification system
        function showToast(message, type = 'info') {
            // Remove existing toast
            const existingToast = document.querySelector('.custom-toast');
            if (existingToast) {
                existingToast.remove();
            }

            const toast = document.createElement('div');
            toast.className = `custom-toast toast-${type}`;
            toast.innerHTML = `
                <div class="toast-content">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'}"></i>
                    <span>${message}</span>
                </div>
            `;

            // Toast styles
            toast.style.cssText = `
                position: fixed;
                top: 30px;
                right: 30px;
                background: ${type === 'success' ? 'linear-gradient(135deg, #56ab2f 0%, #a8e6cf 100%)' : 
                           type === 'warning' ? 'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)' : 
                           'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)'};
                color: white;
                padding: 15px 25px;
                border-radius: 50px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
                z-index: 9999;
                transform: translateX(400px);
                transition: transform 0.3s ease;
                font-weight: 600;
                backdrop-filter: blur(10px);
            `;

            document.body.appendChild(toast);

            // Show animation
            setTimeout(() => {
                toast.style.transform = 'translateX(0)';
            }, 100);

            // Hide animation
            setTimeout(() => {
                toast.style.transform = 'translateX(400px)';
                setTimeout(() => {
                    if (toast.parentNode) {
                        toast.parentNode.removeChild(toast);
                    }
                }, 300);
            }, 3000);
        }

        // Smooth scroll to top function
        function scrollToTop() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        // Add scroll to top button
        function addScrollToTop() {
            const scrollBtn = document.createElement('button');
            scrollBtn.innerHTML = '<i class="fas fa-arrow-up"></i>';
            scrollBtn.className = 'scroll-to-top';
            scrollBtn.title = 'Kembali ke Atas';
            scrollBtn.onclick = scrollToTop;
            
            scrollBtn.style.cssText = `
                position: fixed;
                bottom: 110px;
                right: 30px;
                width: 50px;
                height: 50px;
                border-radius: 50%;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                border: none;
                color: white;
                font-size: 1.1rem;
                cursor: pointer;
                box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
                transition: all 0.3s ease;
                opacity: 0;
                transform: scale(0);
                z-index: 999;
            `;

            document.body.appendChild(scrollBtn);

            // Show/hide on scroll
            window.addEventListener('scroll', () => {
                if (window.pageYOffset > 300) {
                    scrollBtn.style.opacity = '1';
                    scrollBtn.style.transform = 'scale(1)';
                } else {
                    scrollBtn.style.opacity = '0';
                    scrollBtn.style.transform = 'scale(0)';
                }
            });

            scrollBtn.addEventListener('mouseenter', () => {
                scrollBtn.style.transform = 'scale(1.1)';
                scrollBtn.style.boxShadow = '0 12px 35px rgba(102, 126, 234, 0.6)';
            });

            scrollBtn.addEventListener('mouseleave', () => {
                scrollBtn.style.transform = 'scale(1)';
                scrollBtn.style.boxShadow = '0 8px 25px rgba(102, 126, 234, 0.4)';
            });
        }

        // Enhanced hover effects for stat cards
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover sound effect (optional)
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });

            // Add click animation to buttons
            const buttons = document.querySelectorAll('.btn-modern');
            buttons.forEach(btn => {
                btn.addEventListener('click', function() {
                    this.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        this.style.transform = '';
                    }, 150);
                });
            });

            // Initialize features
            startAutoRefresh();
            addScrollToTop();
            
            // Show welcome message
            setTimeout(() => {
                showToast('Halaman status peminjaman berhasil dimuat!', 'success');
            }, 1000);
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl + R untuk refresh
            if (e.ctrlKey && e.key === 'r') {
                e.preventDefault();
                refreshPage();
            }
            
            // ESC untuk scroll to top
            if (e.key === 'Escape') {
                scrollToTop();
            }
        });

        // Page visibility API untuk pause/resume auto refresh
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                clearInterval(refreshInterval);
            } else {
                startAutoRefresh();
                showToast('Selamat datang kembali! Status diperbarui.', 'info');
            }
        });

        // Loading shimmer effect untuk future updates
        function showLoadingShimmer() {
            document.querySelectorAll('.pending-item, .rejected-item').forEach(item => {
                item.classList.add('loading-shimmer');
            });
        }

        function hideLoadingShimmer() {
            document.querySelectorAll('.loading-shimmer').forEach(item => {
                item.classList.remove('loading-shimmer');
            });
        }
    </script>
</body>
</html>