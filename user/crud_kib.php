<?php
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../config/permissions.php';

// Set JSON header
header('Content-Type: application/json');

// Check if user is logged in
requireLogin();

// Check if user has permission to manage assets
if (!hasUserPermission($_SESSION['user_id'], 'kelola_aset')) {
    echo json_encode(['success' => false, 'message' => 'Anda tidak memiliki izin untuk mengelola aset']);
    exit();
}

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

// Handle GET request (get single item)
if ($method === 'GET') {
    $action = $_GET['action'] ?? '';
    $table = $_GET['table'] ?? '';
    $id = $_GET['id'] ?? '';
    
    if ($action === 'get' && $table && $id) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM {$table} WHERE id = ?");
            $stmt->execute([$id]);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($data) {
                echo json_encode(['success' => true, 'data' => $data]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Parameter tidak lengkap']);
    }
    exit();
}

// Handle POST request (add, update, delete)
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $action = $input['action'] ?? '';
    $table = $input['table'] ?? '';
    
    // Validate table name (security)
    $allowedTables = ['aset_kib_a', 'aset_kib_c', 'aset_kib_d'];
    if (!in_array($table, $allowedTables)) {
        echo json_encode(['success' => false, 'message' => 'Tabel tidak valid']);
        exit();
    }
    
    try {
        switch ($action) {
            case 'add':
                $data = $input['data'] ?? [];
                
                // Add default values for organizational fields
                $data['provinsi'] = $data['provinsi'] ?? 'PROVINSI KALIMANTAN TENGAH';
                $data['kabupaten_kota'] = $data['kabupaten_kota'] ?? 'PEMERINTAH PROVINSI KALIMANTAN TENGAH';
                $data['bidang'] = $data['bidang'] ?? 'Bidang Perhubungan';
                $data['unit_organisasi'] = $data['unit_organisasi'] ?? 'Dinas Perhubungan';
                $data['sub_unit_organisasi'] = $data['sub_unit_organisasi'] ?? 'Dinas Perhubungan';
                
                // Build INSERT query
                $fields = array_keys($data);
                $placeholders = array_fill(0, count($fields), '?');
                $sql = "INSERT INTO {$table} (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute(array_values($data));
                
                echo json_encode(['success' => true, 'message' => 'Data berhasil ditambahkan']);
                break;
                
            case 'update':
                $id = $input['id'] ?? '';
                $data = $input['data'] ?? [];
                
                if (!$id) {
                    echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
                    exit();
                }
                
                // Build UPDATE query
                $fields = array_keys($data);
                $setClause = implode(', ', array_map(function($field) {
                    return "{$field} = ?";
                }, $fields));
                
                $sql = "UPDATE {$table} SET {$setClause} WHERE id = ?";
                
                $values = array_values($data);
                $values[] = $id;
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($values);
                
                echo json_encode(['success' => true, 'message' => 'Data berhasil diupdate']);
                break;
                
            case 'delete':
                $id = $input['id'] ?? '';
                
                if (!$id) {
                    echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
                    exit();
                }
                
                $stmt = $pdo->prepare("DELETE FROM {$table} WHERE id = ?");
                $stmt->execute([$id]);
                
                echo json_encode(['success' => true, 'message' => 'Data berhasil dihapus']);
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Aksi tidak valid']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit();
}

// Method not allowed
echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);
?>
