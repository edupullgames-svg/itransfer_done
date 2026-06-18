<?php
/**
 * Admin Bulk Reject Users API
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/NotificationService.php';

header('Content-Type: application/json');

requireLogin();
$currentUser = requireAdminAccess();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $userIds = $data['user_ids'] ?? [];
    $reason = $data['reason'] ?? 'Registration rejected by administrator';
    
    if (empty($userIds)) {
        throw new Exception('No users selected');
    }
    
    $userIds = array_filter(array_map('intval', $userIds));
    
    if (empty($userIds)) {
        throw new Exception('Invalid user IDs');
    }
    
    $pdo->beginTransaction();
    
    $placeholders = implode(',', array_fill(0, count($userIds), '?'));
    $stmt = $pdo->prepare("
        UPDATE users 
        SET approval_status = 'rejected', 
            status = 'banned',
            rejection_reason = ?
        WHERE id IN ($placeholders) 
        AND role NOT IN ('admin', 'super_admin')
    ");
    $stmt->execute(array_merge([$reason], $userIds));
    $affected = $stmt->rowCount();
    
    // Send notifications
    if (class_exists('NotificationService')) {
        $notificationService = new NotificationService($pdo);
        foreach ($userIds as $userId) {
            try {
                $notificationService->createUserNotification(
                    $userId,
                    'Registration Rejected',
                    "Your registration was rejected. Reason: $reason",
                    'system',
                    null
                );
            } catch (Exception $e) {
                error_log("Notification error for user $userId: " . $e->getMessage());
            }
        }
    }
    
    // Log the action
    $stmt = $pdo->prepare("
        INSERT INTO admin_activity_log (admin_id, action, details, created_at)
        VALUES (?, 'bulk_reject_users', ?, NOW())
    ");
    $stmt->execute([
        $currentUser['id'],
        json_encode(['user_ids' => $userIds, 'affected' => $affected, 'reason' => $reason])
    ]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => "$affected user(s) rejected",
        'affected' => $affected
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Bulk reject error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
