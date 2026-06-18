<?php
/**
 * Admin Notifications API
 * Fixed to properly fetch and display notifications from database
 */
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Start output buffering
ob_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');

function sendResponse($data) {
    ob_end_clean();
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    session_start();
    require_once __DIR__ . '/../../config.php';
    
    // Check if admin is logged in
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
        sendResponse([
            'success' => false,
            'message' => 'Not authenticated',
            'notifications' => [],
            'unread_count' => 0
        ]);
    }
    
    $role = $_SESSION['user_role'] ?? '';
    if (!in_array($role, ['admin', 'super_admin', 'sales_admin'])) {
        sendResponse([
            'success' => false,
            'message' => 'Access denied',
            'notifications' => [],
            'unread_count' => 0
        ]);
    }
    
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `admin_notifications` (
                `id` int NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `title` varchar(255) NOT NULL,
                `message` text NOT NULL,
                `type` varchar(50) DEFAULT 'system',
                `is_read` tinyint(1) DEFAULT 0,
                `related_id` int DEFAULT NULL,
                `action_url` varchar(500) DEFAULT NULL,
                `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    } catch (PDOException $e) {
        // Table might already exist
    }
    
    // Handle POST requests for mark read actions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $action = $input['action'] ?? '';
        
        if ($action === 'mark_read' && isset($input['notification_id'])) {
            $stmt = $pdo->prepare("UPDATE admin_notifications SET is_read = 1 WHERE id = ?");
            $stmt->execute([(int)$input['notification_id']]);
            sendResponse(['success' => true, 'message' => 'Notification marked as read']);
        }
        
        if ($action === 'mark_all_read') {
            $pdo->query("UPDATE admin_notifications SET is_read = 1");
            sendResponse(['success' => true, 'message' => 'All notifications marked as read']);
        }
        
        sendResponse(['success' => false, 'message' => 'Invalid action']);
    }
    
    // GET request - fetch notifications
    $limit = isset($_GET['limit']) ? min((int)$_GET['limit'], 100) : 50;
    $notifications = [];
    $unreadCount = 0;
    
    try {
        $stmt = $pdo->prepare("
            SELECT id, title, message, type, is_read, related_id, action_url, created_at 
            FROM admin_notifications 
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        $adminNotifs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($adminNotifs as $notif) {
            $notifications[] = [
                'id' => $notif['id'],
                'title' => $notif['title'],
                'message' => $notif['message'],
                'type' => $notif['type'],
                'is_read' => (int)$notif['is_read'],
                'related_id' => $notif['related_id'],
                'action_url' => $notif['action_url'],
                'created_at' => $notif['created_at'],
                'source' => 'admin'
            ];
        }
        
        $countStmt = $pdo->query("SELECT COUNT(*) as count FROM admin_notifications WHERE is_read = 0");
        $unreadCount = (int)($countStmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0);
    } catch (PDOException $e) {
        error_log("admin_notifications fetch error: " . $e->getMessage());
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT p.id, p.amount, p.created_at, u.name as user_name, p.plan_type
            FROM payments p
            JOIN users u ON p.user_id = u.id
            WHERE p.status = 'pending'
            ORDER BY p.created_at DESC
            LIMIT 10
        ");
        $stmt->execute();
        $pendingPayments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($pendingPayments as $payment) {
            $notifications[] = [
                'id' => 'payment_' . $payment['id'],
                'title' => 'Pending Payment',
                'message' => "{$payment['user_name']} submitted N\${$payment['amount']} for {$payment['plan_type']} plan",
                'type' => 'payment_proof',
                'is_read' => 0,
                'related_id' => $payment['id'],
                'action_url' => BASE_PATH . '/admin/payments',
                'created_at' => $payment['created_at'],
                'source' => 'payments'
            ];
        }
    } catch (PDOException $e) {
        error_log("pending payments fetch error: " . $e->getMessage());
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT id, name, email, created_at, selected_package
            FROM users
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ORDER BY created_at DESC
            LIMIT 10
        ");
        $stmt->execute();
        $newUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($newUsers as $user) {
            $notifications[] = [
                'id' => 'user_' . $user['id'],
                'title' => 'New User Registration',
                'message' => "{$user['name']} registered with {$user['selected_package']} package",
                'type' => 'new_user',
                'is_read' => 1, // Mark as read by default
                'related_id' => $user['id'],
                'action_url' => BASE_PATH . '/admin/user-detail?id=' . $user['id'],
                'created_at' => $user['created_at'],
                'source' => 'users'
            ];
        }
    } catch (PDOException $e) {
        error_log("new users fetch error: " . $e->getMessage());
    }
    
    // Sort all notifications by date
    usort($notifications, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    
    // Limit total results
    $notifications = array_slice($notifications, 0, $limit);
    
    // Count unread (pending payments count as unread)
    $pendingPaymentCount = 0;
    try {
        $pendingPaymentCount = (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn();
    } catch (PDOException $e) {}
    
    $totalUnread = $unreadCount + $pendingPaymentCount;
    
    sendResponse([
        'success' => true,
        'notifications' => $notifications,
        'unread_count' => $totalUnread
    ]);
    
} catch (PDOException $e) {
    error_log("Admin notifications DB error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    sendResponse([
        'success' => true,
        'notifications' => [],
        'unread_count' => 0,
        'debug' => 'Database error - table may not exist'
    ]);
} catch (Exception $e) {
    error_log("Admin notifications error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    sendResponse([
        'success' => true,
        'notifications' => [],
        'unread_count' => 0
    ]);
}
