<?php
// Vehicle Status Management Functions
// File ini berisi function untuk mengelola status kendaraan secara real-time

/**
 * Update status kendaraan berdasarkan peminjaman aktif
 */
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

/**
 * Sinkronisasi semua status kendaraan
 */
function syncAllVehicleStatus($pdo) {
    try {
        // Set semua kendaraan ke tersedia dulu
        $pdo->exec("UPDATE aset_kendaraan SET status_pemakaian = 'tersedia'");
        
        // Update yang sedang dipinjam
        $pdo->exec("
            UPDATE aset_kendaraan 
            SET status_pemakaian = 'dipinjam' 
            WHERE id IN (
                SELECT DISTINCT kendaraan_id 
                FROM peminjaman 
                WHERE status IN ('dipinjam', 'menunggu_persetujuan')
            )
        ");
        
        return true;
    } catch (Exception $e) {
        error_log("Error syncing vehicle status: " . $e->getMessage());
        return false;
    }
}

/**
 * Get vehicle status dengan informasi peminjam
 */
function getVehicleStatusWithBorrower($pdo, $kendaraan_id) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                k.status,
                k.merk,
                k.model,
                k.plat_nomor,
                p.id as peminjaman_id,
                p.status as peminjaman_status,
                p.tanggal_pinjam,
                p.tanggal_kembali,
                peg.nama as peminjam_nama,
                peg.nip as peminjam_nip
            FROM aset_kendaraan k
            LEFT JOIN peminjaman p ON k.id = p.kendaraan_id 
                AND p.status IN ('dipinjam', 'menunggu_persetujuan')
            LEFT JOIN pegawai peg ON p.pegawai_id = peg.id
            WHERE k.id = ?
            ORDER BY p.tanggal_pinjam DESC
            LIMIT 1
        ");
        $stmt->execute([$kendaraan_id]);
        return $stmt->fetch();
    } catch (Exception $e) {
        error_log("Error getting vehicle status: " . $e->getMessage());
        return false;
    }
}

/**
 * Check apakah user bisa meminjam kendaraan
 */
function canUserBorrowVehicle($pdo, $pegawai_id, $kendaraan_id) {
    try {
        // Cek apakah user punya peminjaman aktif
        $stmt_user = $pdo->prepare("
            SELECT COUNT(*) as active_loans 
            FROM peminjaman 
            WHERE pegawai_id = ? 
            AND status IN ('dipinjam', 'menunggu_persetujuan')
        ");
        $stmt_user->execute([$pegawai_id]);
        $user_loans = $stmt_user->fetch();
        
        if ($user_loans['active_loans'] > 0) {
            return ['can_borrow' => false, 'reason' => 'Anda sudah memiliki peminjaman aktif'];
        }
        
        // Cek apakah kendaraan tersedia
        $stmt_vehicle = $pdo->prepare("
            SELECT status 
            FROM aset_kendaraan 
            WHERE id = ?
        ");
        $stmt_vehicle->execute([$kendaraan_id]);
        $vehicle = $stmt_vehicle->fetch();
        
        if (!$vehicle) {
            return ['can_borrow' => false, 'reason' => 'Kendaraan tidak ditemukan'];
        }
        
        if ($vehicle['status'] !== 'tersedia') {
            return ['can_borrow' => false, 'reason' => 'Kendaraan sedang tidak tersedia'];
        }
        
        return ['can_borrow' => true, 'reason' => 'Kendaraan dapat dipinjam'];
        
    } catch (Exception $e) {
        error_log("Error checking borrow permission: " . $e->getMessage());
        return ['can_borrow' => false, 'reason' => 'Terjadi kesalahan sistem'];
    }
}

/**
 * Get daftar kendaraan dengan status real-time
 */
function getVehiclesWithRealTimeStatus($pdo) {
    try {
        $stmt = $pdo->query("
            SELECT 
                k.*,
                p.id as active_loan_id,
                p.status as loan_status,
                p.tanggal_pinjam,
                p.tanggal_kembali,
                peg.nama as current_borrower,
                peg.nip as borrower_nip,
                CASE 
                    WHEN p.id IS NOT NULL THEN 'dipinjam'
                    ELSE 'tersedia'
                END as real_status
            FROM aset_kendaraan k
            LEFT JOIN peminjaman p ON k.id = p.kendaraan_id 
                AND p.status IN ('dipinjam', 'menunggu_persetujuan')
            LEFT JOIN pegawai peg ON p.pegawai_id = peg.id
            ORDER BY k.merk, k.model
        ");
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Error getting vehicles with status: " . $e->getMessage());
        return [];
    }
}
?>