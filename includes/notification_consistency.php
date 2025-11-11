<?php
// Start output buffering to prevent header issues
if (!ob_get_level()) {
    ob_start();
}

// Include file untuk menambahkan notifikasi konsisten di semua halaman
// File ini akan di-include di semua halaman user untuk memastikan notifikasi konsisten

// Hitung total kendaraan yang tersedia untuk notifikasi
$notification_total_available = 0;
try {
    if (!isset($pdo)) {
        require_once dirname(__FILE__) . '/../config/database.php';
    }
    
    // Gunakan query yang sama dengan dashboard.php
    $notification_stmt = $pdo->query("
        SELECT COUNT(*) as total 
        FROM aset_kendaraan 
        WHERE status_pemakaian = 'tersedia'
    ");
    $notification_total_available = $notification_stmt->fetch()['total'];
} catch (Exception $e) {
    // Ignore error, keep $notification_total_available = 0
}

// Get user notifications untuk bell icon jika belum di-set di halaman lain
if (!isset($user_notifications) || !isset($notification_count)) {
    $user_notifications = [];
    $notification_count = 0;
    
    // Get user's pegawai_id jika belum ada
    if (!isset($pegawai_id)) {
        $pegawai_id = null;
        if (isset($_SESSION['user_id'])) {
            try {
                $stmt_get_pegawai_id = $pdo->prepare("SELECT pegawai_id FROM users WHERE id = ?");
                $stmt_get_pegawai_id->execute([$_SESSION['user_id']]);
                $user_data = $stmt_get_pegawai_id->fetch();
                $pegawai_id = $user_data['pegawai_id'] ?? null;
            } catch (Exception $e) {
                // Ignore error
            }
        }
    }

    if ($pegawai_id) {
        try {
            // Query untuk notifikasi user berdasarkan status peminjaman mereka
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
            $stmt_notifications->execute([$pegawai_id]);
            $user_notifications = $stmt_notifications->fetchAll();
            $notification_count = count($user_notifications);
            
        } catch (Exception $e) {
            // Handle error silently, set default values
            $user_notifications = [];
            $notification_count = 0;
        }
    }
}
?>

<script>
// Prevent multiple executions
if (typeof notificationSystemLoaded === 'undefined') {
    window.notificationSystemLoaded = true;
    
    // Function untuk menambahkan notifikasi ke menu Pinjam Kendaraan
    function addVehicleNotificationBadge() {
        const totalAvailable = <?= $notification_total_available ?>;
        
        if (totalAvailable > 0) {
            // Cari link Pinjam Kendaraan di sidebar
            const pinjamLinks = document.querySelectorAll('a[href="pinjam_kendaraan.php"], a[href*="pinjam_kendaraan"]');
            
            pinjamLinks.forEach(function(link) {
                // Cek apakah sudah ada badge
                if (!link.querySelector('.notification-badge')) {
                    // Buat badge element
                    const badge = document.createElement('span');
                    badge.className = 'notification-badge';
                    badge.setAttribute('data-count', totalAvailable);
                    
                    // Tambahkan badge ke link
                    link.appendChild(badge);
                    
                    // Ensure link positioning
                    if (getComputedStyle(link).position === 'static') {
                        link.style.position = 'relative';
                    }
                }
            });
        }
    }

    // Global notification function untuk semua halaman
    function showNotifications() {
        const notifications = <?= json_encode($user_notifications) ?>;
        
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
            const vehicleInfo = `${notif.merk_type}`;
            const timeString = new Date(notif.notification_time).toLocaleDateString('id-ID', {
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
                        <div class="notification-vehicle">${vehicleInfo} • ${notif.no_polisi}</div>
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

    // CSS untuk notification badge yang konsisten
    const notificationCSS = `
    <style>
    .notification-badge {
        position: relative;
        display: inline-block;
        margin-left: auto;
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
        z-index: 10;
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

    /* Elegant popup styling */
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
    `;

    // Inject CSS hanya sekali
    if (!document.querySelector('#notification-consistency-css')) {
        const styleEl = document.createElement('div');
        styleEl.id = 'notification-consistency-css';
        styleEl.innerHTML = notificationCSS;
        document.head.appendChild(styleEl);
    }

    // Run when DOM is loaded
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', addVehicleNotificationBadge);
    } else {
        addVehicleNotificationBadge();
    }

    // Also run after a slight delay to catch any dynamically loaded content
    setTimeout(addVehicleNotificationBadge, 500);
}
</script>