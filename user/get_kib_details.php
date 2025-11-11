<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log the request
error_log("KIB Details request: " . $_SERVER['REQUEST_URI']);

try {
    require_once '../config/database.php';
    require_once '../config/auth.php';
    requireUser();
    
} catch (Exception $e) {
    error_log("KIB Configuration Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Configuration error: ' . $e->getMessage()]);
    exit;
}

// Set headers for faster response
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');

if (!isset($_GET['type'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Type parameter is required']);
    exit;
}

$type = $_GET['type'];
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100; // Default limit 100
$data = [];

error_log("KIB Request - Type: $type, Limit: $limit");

try {
    switch ($type) {
        case 'kib_a':
            // Select specific fields excluding created_at and updated_at
            $stmt = $pdo->prepare("
                SELECT 
                    id, nama_barang, kode_barang, register, luas, tahun_pengadaan, 
                    lokasi, hak, tanggal, penggunaan, asal_usul, harga, sertifikat, 
                    total, keterangan
                FROM aset_kib_a 
                ORDER BY id DESC 
                LIMIT :limit
            ");
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Format dates if they exist
            foreach ($data as &$row) {
                if (isset($row['tanggal']) && $row['tanggal']) {
                    $row['tanggal_formatted'] = date('d/m/Y', strtotime($row['tanggal']));
                }
            }
            break;
            
        case 'kib_c':
            // Select specific fields excluding created_at and updated_at
            $stmt = $pdo->prepare("
                SELECT 
                    id, kode_barang, register, nama_barang, lokasi, status_tanah, 
                    no_kode_tanah, no_dokumen_gedung, tgl_dokumen_gedung, luas_lantai, 
                    luas_tanah, jenis_konstruksi, tingkat, tahun_dibangun, 
                    kondisi_bangunan, asal_usul, harga, keterangan
                FROM aset_kib_c 
                ORDER BY id DESC 
                LIMIT :limit
            ");
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Format dates if they exist
            foreach ($data as &$row) {
                if (isset($row['tgl_dokumen_gedung']) && $row['tgl_dokumen_gedung']) {
                    $row['tgl_dokumen_gedung_formatted'] = date('d/m/Y', strtotime($row['tgl_dokumen_gedung']));
                }
            }
            break;
            
        case 'kib_d':
            // Select specific fields excluding created_at and updated_at
            $stmt = $pdo->prepare("
                SELECT 
                    id, kode_barang, register, nama_barang, lokasi, jenis_konstruksi, 
                    panjang, lebar, luas, tgl_dokumen, no_dokumen, status_tanah, 
                    no_kode_tanah, asal_usul, harga, total_harga, kondisi, keterangan
                FROM aset_kib_d 
                ORDER BY id DESC 
                LIMIT :limit
            ");
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Format dates if they exist
            foreach ($data as &$row) {
                if (isset($row['tgl_dokumen']) && $row['tgl_dokumen']) {
                    $row['tgl_dokumen_formatted'] = date('d/m/Y', strtotime($row['tgl_dokumen']));
                }
            }
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid type']);
            exit;
    }
    
    // Return data immediately without additional processing
    echo json_encode($data);
    
} catch (PDOException $e) {
    error_log("KIB PDO Error: " . $e->getMessage());
    // Handle table not found error gracefully
    if (strpos($e->getMessage(), "doesn't exist") !== false) {
        echo json_encode([]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
} catch (Exception $e) {
    error_log("KIB General Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>