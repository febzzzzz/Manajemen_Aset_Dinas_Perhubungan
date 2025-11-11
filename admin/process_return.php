<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $id = $_POST['id'];
    
    // Update status peminjaman
    $stmt = $pdo->prepare("UPDATE peminjaman SET status = 'dikembalikan', tanggal_kembali = NOW() WHERE id = ?");
    $result = $stmt->execute([$id]);
    
    if ($result) {
        // Get kendaraan_id from peminjaman
        $stmt_get = $pdo->prepare("SELECT kendaraan_id FROM peminjaman WHERE id = ?");
        $stmt_get->execute([$id]);
        $peminjaman = $stmt_get->fetch();
        
        if ($peminjaman) {
            // Update status kendaraan menjadi tersedia
            $stmt_update = $pdo->prepare("UPDATE aset_kendaraan SET status_pemakaian = 'tersedia' WHERE id = ?");
            $stmt_update->execute([$peminjaman['kendaraan_id']]);
        }
        
        echo json_encode(['success' => true, 'message' => 'Kendaraan berhasil dikembalikan']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal mengembalikan kendaraan']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
