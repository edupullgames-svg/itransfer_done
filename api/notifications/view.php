<?php
/**
 * View Single Notification API
 * New file to handle viewing individual notifications
 */
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);
ob_start();

header('Content-Type: application/json');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

ob_clean();

$user = Auth::user();
if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$notificationId = $_GET['id'] ?? null;

if (!$notificationId) {
    echo json_encode(['success' => false, 'message' => 'Notification ID required']);
    exit;
}

try {
    $isAdmin = in_array($user['role'], ['admin', 'sales_admin']);
    
    if ($isAdmin) {
        $stmt = $pdo->prepare("SELECT * FROM admin_notifications WHERE id = ?");
        $stmt->execute([$notificationId]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE id = ? AND user_id = ?");
        $stmt->execute([$notificationId, $user['id']]);
    }
    
    $notification = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$notification) {
        echo json_encode(['success' => false, 'message' => 'Notification not found']);
        exit;
    }
    
    // Mark as read
    if ($isAdmin) {
        $stmt = $pdo->prepare("UPDATE admin_notifications SET is_read = 1 WHERE id = ?");
    } else {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
    }
    $stmt->execute([$notificationId]);
    
    echo json_encode([
        'success' => true,
        'notification' => $notification
    ]);
    
} catch (Exception $e) {
    error_log("View notification error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
