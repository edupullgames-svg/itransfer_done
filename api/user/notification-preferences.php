<?php
/**
 * User Notification Preferences API
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

requireLogin();
$user = getCurrentUser();
$userId = $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $pdo->prepare("
            SELECT email_notifications, push_notifications, sms_notifications,
                   notify_matches, notify_messages, notify_payments, notify_system
            FROM user_notification_preferences
            WHERE user_id = ?
        ");
        $stmt->execute([$userId]);
        $prefs = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$prefs) {
            // Return defaults
            $prefs = [
                'email_notifications' => true,
                'push_notifications' => true,
                'sms_notifications' => false,
                'notify_matches' => true,
                'notify_messages' => true,
                'notify_payments' => true,
                'notify_system' => true
            ];
        }
        
        echo json_encode(['success' => true, 'preferences' => $prefs]);
        
    } catch (Exception $e) {
        error_log("Get notification preferences error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error fetching preferences']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $stmt = $pdo->prepare("
            INSERT INTO user_notification_preferences (
                user_id, email_notifications, push_notifications, sms_notifications,
                notify_matches, notify_messages, notify_payments, notify_system
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                email_notifications = VALUES(email_notifications),
                push_notifications = VALUES(push_notifications),
                sms_notifications = VALUES(sms_notifications),
                notify_matches = VALUES(notify_matches),
                notify_messages = VALUES(notify_messages),
                notify_payments = VALUES(notify_payments),
                notify_system = VALUES(notify_system)
        ");
        
        $stmt->execute([
            $userId,
            $data['email_notifications'] ?? true,
            $data['push_notifications'] ?? true,
            $data['sms_notifications'] ?? false,
            $data['notify_matches'] ?? true,
            $data['notify_messages'] ?? true,
            $data['notify_payments'] ?? true,
            $data['notify_system'] ?? true
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Preferences updated']);
        
    } catch (Exception $e) {
        error_log("Save notification preferences error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error saving preferences']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);
