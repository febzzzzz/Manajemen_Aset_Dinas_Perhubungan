<?php
// File: includes/notifications.php
// Updated untuk menggunakan pegawai_id instead of user_id

// Function untuk mengecek apakah tabel ada
function tableExists($pdo, $tableName) {
    try {
        $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$tableName]);
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

// Function untuk membuat tabel notifications - menggunakan pegawai_id
function createNotificationsTable($pdo) {
    try {
        $sql = "
        CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            pegawai_id INT NOT NULL,
            peminjaman_id INT NULL,
            type VARCHAR(50) NOT NULL DEFAULT 'approval',
            title VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            is_read BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE CASCADE,
            INDEX idx_pegawai_id (pegawai_id),
            INDEX idx_is_read (is_read),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
        
        return $pdo->exec($sql) !== false;
    } catch (PDOException $e) {
        error_log("Error creating notifications table: " . $e->getMessage());
        return false;
    }
}

// Function untuk membuat notifikasi persetujuan - menggunakan pegawai_id
function createApprovalNotification($pdo, $pegawai_id, $peminjaman_id, $vehicle_info) {
    try {
        // Buat tabel notifications jika belum ada
        if (!tableExists($pdo, 'notifications')) {
            createNotificationsTable($pdo);
        }
        
        $title = "🎉 Peminjaman Disetujui!";
        $message = "Peminjaman kendaraan {$vehicle_info} telah disetujui oleh semua pihak yang berwenang. Anda dapat mengambil kendaraan sesuai jadwal yang telah ditentukan.";
        
        $stmt = $pdo->prepare("
            INSERT INTO notifications (pegawai_id, peminjaman_id, type, title, message) 
            VALUES (?, ?, 'approval', ?, ?)
        ");
        
        return $stmt->execute([$pegawai_id, $peminjaman_id, $title, $message]);
        
    } catch (PDOException $e) {
        error_log("Error creating approval notification: " . $e->getMessage());
        return false;
    }
}

// Function untuk test notifikasi manual
function createTestNotification($pdo, $user_id, $peminjaman_id) {
    try {
        // Buat tabel notifications jika belum ada
        if (!tableExists($pdo, 'notifications')) {
            createNotificationsTable($pdo);
        }
        
        // Get vehicle info
        $stmt = $pdo->prepare("
            SELECT ak.merk, ak.model, ak.plat_nomor
            FROM peminjaman p
            JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id
            WHERE p.id = ?
        ");
        $stmt->execute([$peminjaman_id]);
        $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($vehicle) {
            $vehicle_info = $vehicle['merk'] . ' ' . $vehicle['model'] . ' (' . $vehicle['plat_nomor'] . ')';
            
            $title = "Test Notifikasi Peminjaman";
            $message = "Test notifikasi untuk peminjaman kendaraan " . $vehicle_info;
            
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, peminjaman_id, type, title, message) 
                VALUES (?, ?, 'test', ?, ?)
            ");
            
            return $stmt->execute([$user_id, $peminjaman_id, $title, $message]);
        }
        
        return false;
        
    } catch (PDOException $e) {
        error_log("Error creating test notification: " . $e->getMessage());
        return false;
    }
}

// Function untuk mendapatkan notifikasi yang belum dibaca
function getUnreadNotifications($pdo, $pegawai_id) {
    try {
        // Cek apakah tabel notifications ada
        if (!tableExists($pdo, 'notifications')) {
            return [];
        }
        
        $stmt = $pdo->prepare("
            SELECT 
                n.*,
                n.title as notification_title,
                n.message as notification_message,
                n.created_at as notification_time,
                p.tanggal_pinjam, 
                p.tanggal_kembali,
                p.approval_status,
                p.status,
                ak.merk, 
                ak.model, 
                ak.no_polisi as plat_nomor
            FROM notifications n
            LEFT JOIN peminjaman p ON n.peminjaman_id = p.id
            LEFT JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id
            WHERE n.pegawai_id = ? AND n.is_read = FALSE 
            ORDER BY n.created_at DESC
        ");
        
        $stmt->execute([$pegawai_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log("Error getting unread notifications: " . $e->getMessage());
        return [];
    }
}

// Function untuk menandai notifikasi sebagai dibaca
function markNotificationAsRead($pdo, $notification_id, $pegawai_id) {
    try {
        if (!tableExists($pdo, 'notifications')) {
            return false;
        }
        
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = TRUE 
            WHERE id = ? AND pegawai_id = ?
        ");
        
        return $stmt->execute([$notification_id, $pegawai_id]);
        
    } catch (PDOException $e) {
        error_log("Error marking notification as read: " . $e->getMessage());
        return false;
    }
}

// Function untuk menandai semua notifikasi sebagai dibaca
function markAllNotificationsAsRead($pdo, $pegawai_id) {
    try {
        if (!tableExists($pdo, 'notifications')) {
            return false;
        }
        
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = TRUE 
            WHERE pegawai_id = ? AND is_read = FALSE
        ");
        
        return $stmt->execute([$pegawai_id]);
        
    } catch (PDOException $e) {
        error_log("Error marking all notifications as read: " . $e->getMessage());
        return false;
    }
}

// Function untuk mendapatkan jumlah notifikasi yang belum dibaca
function getNotificationCount($pdo, $pegawai_id) {
    try {
        // Cek apakah tabel notifications ada
        if (!tableExists($pdo, 'notifications')) {
            return 0;
        }
        
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM notifications 
            WHERE pegawai_id = ? AND is_read = FALSE
        ");
        
        $stmt->execute([$pegawai_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
        
    } catch (PDOException $e) {
        error_log("Error getting notification count: " . $e->getMessage());
        return 0;
    }
}
?>