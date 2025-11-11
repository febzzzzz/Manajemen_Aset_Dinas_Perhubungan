<?php
// API endpoint untuk notifikasi - menggunakan pegawai_id
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../includes/notifications.php';

// Set JSON header
header('Content-Type: application/json');

// Require login
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Get pegawai_id from session
$stmt = $pdo->prepare("SELECT pegawai_id FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user_data = $stmt->fetch();
$pegawai_id = $user_data['pegawai_id'];

if (!$pegawai_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Pegawai ID not found']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get':
        // Get unread notifications
        $notifications = getUnreadNotifications($pdo, $pegawai_id);
        echo json_encode([
            'success' => true,
            'notifications' => $notifications,
            'count' => count($notifications)
        ]);
        break;
        
    case 'count':
        // Get notification count only
        $count = getNotificationCount($pdo, $pegawai_id);
        echo json_encode([
            'success' => true,
            'count' => $count
        ]);
        break;
        
    case 'mark_read':
        // Mark specific notification as read
        $notification_id = $_POST['notification_id'] ?? null;
        if ($notification_id) {
            $result = markNotificationAsRead($pdo, $notification_id, $pegawai_id);
            echo json_encode([
                'success' => $result,
                'message' => $result ? 'Notification marked as read' : 'Failed to mark notification as read'
            ]);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'notification_id required']);
        }
        break;
        
    case 'mark_all_read':
        // Mark all notifications as read
        $result = markAllNotificationsAsRead($pdo, $pegawai_id);
        echo json_encode([
            'success' => $result,
            'message' => $result ? 'All notifications marked as read' : 'Failed to mark notifications as read'
        ]);
        break;
        
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
        break;
}
?>