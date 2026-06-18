<?php
/**
 * Admin Bulk Approve Users API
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
    
    if (empty($userIds)) {
        throw new Exception('No users selected');
    }
    
    // Sanitize user IDs
    $userIds = array_filter(array_map('intval', $userIds));
    
    if (empty($userIds)) {
        throw new Exception('Invalid user IDs');
    }
    
    $pdo->beginTransaction();
    
    $placeholders = implode(',', array_fill(0, count($userIds), '?'));
    $stmt = $pdo->prepare("
        UPDATE users 
        SET approval_status = 'approved', 
            status = 'active',
            approved_at = NOW(),
            approved_by = ?
        WHERE id IN ($placeholders) 
        AND role NOT IN ('admin', 'super_admin')
    ");
    $stmt->execute(array_merge([$currentUser['id']], $userIds));
    $affected = $stmt->rowCount();
    
    // Send notifications
    if (class_exists('NotificationService')) {
        $notificationService = new NotificationService($pdo);
        foreach ($userIds as $userId) {
            try {
                $notificationService->createUserNotification(
                    $userId,
                    'Account Approved',
                    'Your account has been approved. You can now access all features.',
                    'system',
                    BASE_PATH . '/dashboard'
                );
            } catch (Exception $e) {
                error_log("Notification error for user $userId: " . $e->getMessage());
            }
        }
    }
    
    // Log the action
    $stmt = $pdo->prepare("
        INSERT INTO admin_activity_log (admin_id, action, details, created_at)
        VALUES (?, 'bulk_approve_users', ?, NOW())
    ");
    $stmt->execute([
        $currentUser['id'],
        json_encode(['user_ids' => $userIds, 'affected' => $affected])
    ]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => "$affected user(s) approved successfully",
        'affected' => $affected
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Bulk approve error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
