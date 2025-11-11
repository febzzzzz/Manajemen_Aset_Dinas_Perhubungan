<?php
// Return Alerts System - Global untuk semua halaman user
// File ini akan di-include di semua halaman user untuk menampilkan alert pengembalian

function getReturnAlerts($pdo, $user_id) {
    $alerts = [];
    
    try {
        // Get user's pegawai_id
        $stmt_user = $pdo->prepare("SELECT pegawai_id FROM users WHERE id = ?");
        $stmt_user->execute([$user_id]);
        $user_data = $stmt_user->fetch();
        
        if (!$user_data || !$user_data['pegawai_id']) {
            return $alerts;
        }
        
        $pegawai_id = $user_data['pegawai_id'];
        
        // Get current borrowings with return dates
        $stmt_current = $pdo->prepare("
            SELECT p.*, ak.merk_type, ak.no_polisi, ak.jenis_kendaraan
            FROM peminjaman p
            JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id
            WHERE p.pegawai_id = ? AND p.status = 'dipinjam'
            ORDER BY p.tanggal_pinjam DESC
        ");
        $stmt_current->execute([$pegawai_id]);
        $current_borrowings = $stmt_current->fetchAll();
        
        $current_time = new DateTime();
        
        foreach ($current_borrowings as $borrowing) {
            $alert = [];
            $alert['vehicle'] = $borrowing['merk_type'];
            $alert['plat'] = $borrowing['no_polisi'];
            $alert['jenis'] = $borrowing['jenis_kendaraan'];
            $alert['id'] = $borrowing['id'];
            $alert['tanggal_pinjam'] = $borrowing['tanggal_pinjam'];
            
            if (isset($borrowing['tanggal_kembali']) && $borrowing['tanggal_kembali']) {
                // Has return date
                $return_date = new DateTime($borrowing['tanggal_kembali']);
                $interval = $current_time->diff($return_date);
                $hours_until_return = ($return_date->getTimestamp() - $current_time->getTimestamp()) / 3600;
                
                $alert['tanggal_kembali'] = $borrowing['tanggal_kembali'];
                $alert['hours_until_return'] = $hours_until_return;
                
                if ($hours_until_return <= 0) {
                    // Overdue
                    $alert['type'] = 'overdue';
                    $alert['message'] = 'TERLAMBAT DIKEMBALIKAN!';
                    $alert['class'] = 'alert-danger overdue-alert';
                    $alert['icon'] = 'fas fa-exclamation-triangle';
                    $alert['hours_late'] = abs($hours_until_return);
                } elseif ($hours_until_return <= 24) {
                    // Due soon (within 24 hours)
                    $alert['type'] = 'due_soon';
                    $alert['message'] = 'Harus dikembalikan dalam ' . round($hours_until_return) . ' jam';
                    $alert['class'] = 'alert-warning return-reminder-alert';
                    $alert['icon'] = 'fas fa-clock';
                } else {
                    // Not due yet, skip
                    continue;
                }
            } else {
                // No return date, assume default 1 day duration
                $borrow_date = new DateTime($borrowing['tanggal_pinjam']);
                $default_return_date = $borrow_date->add(new DateInterval('P1D'));
                $hours_until_return = ($default_return_date->getTimestamp() - $current_time->getTimestamp()) / 3600;
                
                $alert['hours_until_return'] = $hours_until_return;
                
                if ($hours_until_return <= 0) {
                    // Overdue (default 1 day passed)
                    $alert['type'] = 'overdue_default';
                    $alert['message'] = 'Sudah lebih dari 1 hari dipinjam!';
                    $alert['class'] = 'alert-danger overdue-alert';
                    $alert['icon'] = 'fas fa-exclamation-triangle';
                    $alert['hours_late'] = abs($hours_until_return);
                } else {
                    // Still within default time, skip
                    continue;
                }
            }
            
            $alerts[] = $alert;
        }
        
    } catch (PDOException $e) {
        // Column might not exist yet, return empty alerts
        return [];
    }
    
    return $alerts;
}

function displayReturnAlerts($alerts) {
    if (empty($alerts)) {
        return '';
    }
    
    $html = '';
    foreach ($alerts as $alert) {
        $html .= '<div class="alert ' . $alert['class'] . ' alert-dismissible fade show mb-3" role="alert">';
        $html .= '<i class="' . $alert['icon'] . ' me-2"></i>';
        $html .= '<strong>' . $alert['message'] . '</strong><br>';
        $html .= 'Kendaraan <strong>' . htmlspecialchars($alert['vehicle']) . ' (' . htmlspecialchars($alert['plat']) . ')</strong>';
        
        if ($alert['type'] === 'overdue' || $alert['type'] === 'overdue_default') {
            $html .= '<br><small><strong>Segera kembalikan kendaraan atau hubungi admin!</strong></small>';
        } else {
            $html .= '<br><small>Silakan persiapkan pengembalian atau hubungi admin jika ada kendala.</small>';
        }
        
        $html .= '<div class="mt-2">';
        $html .= '<a href="riwayat_peminjaman.php" class="btn btn-sm btn-outline-primary me-2">';
        $html .= '<i class="fas fa-history me-1"></i>Lihat Detail';
        $html .= '</a>';
        $html .= '<a href="pengembalian_kendaraan.php" class="btn btn-sm btn-primary">';
        $html .= '<i class="fas fa-undo me-1"></i>Kembalikan Sekarang';
        $html .= '</a>';
        $html .= '</div>';
        
        $html .= '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        $html .= '</div>';
    }
    
    return $html;
}
?>