<?php
// API untuk menandai notifikasi sebagai dibaca
// File: user/api/mark_notifications_read.php

require_once '../../config/database.php';
require_once '../../config/auth.php';
require_once '../../includes/notifications.php';

// Pastikan user sudah login
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Set header untuk JSON response
header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (isset($input['mark_all']) && $input['mark_all'] === true) {
            // Tandai semua notifikasi sebagai dibaca
            $success = markAllNotificationsAsRead($pdo, $_SESSION['user_id']);
            
            if ($success) {
                echo json_encode(['success' => true, 'message' => 'Semua notifikasi ditandai sebagai dibaca']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Gagal menandai notifikasi']);
            }
        } else if (isset($input['notification_id'])) {
            // Tandai notifikasi spesifik sebagai dibaca
            $notification_id = intval($input['notification_id']);
            $success = markNotificationAsRead($pdo, $notification_id, $_SESSION['user_id']);
            
            if ($success) {
                echo json_encode(['success' => true, 'message' => 'Notifikasi ditandai sebagai dibaca']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Gagal menandai notifikasi']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Parameter tidak valid']);
        }
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>