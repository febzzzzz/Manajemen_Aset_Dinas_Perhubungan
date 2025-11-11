<?php
// Integration file to be included in admin approval pages
// File: includes/approval_integration.php

require_once __DIR__ . '/notifications_pegawai.php';

// Function to handle approval completion
function handleApprovalComplete($pdo, $peminjaman_id) {
    try {
        // Get peminjaman details with pegawai info
        $stmt = $pdo->prepare("
            SELECT p.*, ak.merk, ak.model, ak.plat_nomor
            FROM peminjaman p
            JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id
            WHERE p.id = ?
        ");
        
        $stmt->execute([$peminjaman_id]);
        $peminjaman = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$peminjaman) {
            return false;
        }
        
        // Check if all three approvals are complete
        $all_approved = ($peminjaman['approved_kepala_dinas'] == 1) && 
                       ($peminjaman['approved_staff_dinas'] == 1) && 
                       ($peminjaman['approved_pengurus_barang'] == 1);
        
        if ($all_approved) {
            // Update status to approved if not already
            if ($peminjaman['status'] !== 'disetujui') {
                $stmt_update = $pdo->prepare("
                    UPDATE peminjaman 
                    SET status = 'disetujui' 
                    WHERE id = ?
                ");
                $stmt_update->execute([$peminjaman_id]);
            }
            
            // Create notification for the pegawai (using pegawai_id instead of user_id)
            $vehicle_info = $peminjaman['merk'] . ' ' . $peminjaman['model'] . ' (' . $peminjaman['plat_nomor'] . ')';
            return createApprovalNotification($pdo, $peminjaman['pegawai_id'], $peminjaman_id, $vehicle_info);
        }
        
        return false;
    } catch (PDOException $e) {
        error_log("Error in handleApprovalComplete: " . $e->getMessage());
        return false;
    }
}

// Function to be called after any approval action
function processApprovalUpdate($pdo, $peminjaman_id) {
    return handleApprovalComplete($pdo, $peminjaman_id);
}
?>