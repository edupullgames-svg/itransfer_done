<?php
/**
 * Get Notifications API
 * Fixed to handle missing tables gracefully
 */
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ob_start();

header('Content-Type: application/json');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

ob_clean();

$user = Auth::user();
if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized', 'notifications' => [], 'unread_count' => 0]);
    exit;
}

try {
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $isAdmin = in_array($user['role'], ['admin', 'sales_admin']);
    
    $notifications = [];
    $unreadCount = 0;
    
    if ($isAdmin) {
        // Get admin notifications
        try {
            $stmt = $pdo->prepare("SELECT * FROM admin_notifications ORDER BY created_at DESC LIMIT ?");
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $countStmt = $pdo->query("SELECT COUNT(*) as count FROM admin_notifications WHERE is_read = 0");
            $unreadCount = $countStmt->fetch()['count'] ?? 0;
        } catch (PDOException $e) {
            // Table might not exist
            $notifications = [];
            $unreadCount = 0;
        }
    } else {
        // Get user notifications
        try {
            $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
            $stmt->bindValue(1, $user['id'], PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $countStmt = $pdo->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
            $countStmt->execute([$user['id']]);
            $unreadCount = $countStmt->fetch()['count'] ?? 0;
        } catch (PDOException $e) {
            $notifications = [];
            $unreadCount = 0;
        }
    }
    
    echo json_encode([
        'success' => true,
        'notifications' => $notifications,
        'unread_count' => (int)$unreadCount
    ]);
    
} catch (Exception $e) {
    error_log("Get notifications error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage(),
        'notifications' => [],
        'unread_count' => 0
    ]);
}
