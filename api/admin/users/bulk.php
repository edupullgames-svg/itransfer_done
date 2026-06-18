<?php
/**
 * Admin Bulk User Actions API
 * Handles bulk approve, suspend, delete, plan changes, and email operations
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/NotificationService.php';
require_once __DIR__ . '/../../../includes/EmailService.php';

header('Content-Type: application/json');

// Admin check
if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$userIds = $input['user_ids'] ?? [];

if (empty($userIds) || !is_array($userIds)) {
    echo json_encode(['success' => false, 'message' => 'No users selected']);
    exit;
}

// Sanitize user IDs
$userIds = array_filter(array_map('intval', $userIds));

if (empty($userIds)) {
    echo json_encode(['success' => false, 'message' => 'Invalid user IDs']);
    exit;
}

// Prevent modification of admin users
$adminId = Auth::id();
$adminUser = Auth::user();
$userIds = array_filter($userIds, function($id) use ($adminId) {
    return $id !== $adminId;
});

try {
    $pdo->beginTransaction();
    $notificationService = new NotificationService($pdo);
    $affected = 0;
    
    switch ($action) {
        case 'approve':
        case 'bulk_approve':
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
            $stmt->execute(array_merge([$adminId], $userIds));
            $affected = $stmt->rowCount();
            
            // Send notifications to approved users
            foreach ($userIds as $userId) {
                $notificationService->createUserNotification(
                    $userId,
                    'Account Approved',
                    'Your account has been approved. You can now access all features.',
                    'system',
                    BASE_PATH . '/dashboard'
                );
            }
            break;
        
        case 'reject':
        case 'bulk_reject':
            $placeholders = implode(',', array_fill(0, count($userIds), '?'));
            $stmt = $pdo->prepare("
                UPDATE users 
                SET approval_status = 'rejected',
                    status = 'inactive'
                WHERE id IN ($placeholders) 
                AND role NOT IN ('admin', 'super_admin')
            ");
            $stmt->execute($userIds);
            $affected = $stmt->rowCount();
            
            foreach ($userIds as $userId) {
                $notificationService->createUserNotification(
                    $userId,
                    'Account Rejected',
                    'Your account application has been rejected. Please contact support for more information.',
                    'system',
                    null
                );
            }
            break;
            
        case 'suspend':
            $placeholders = implode(',', array_fill(0, count($userIds), '?'));
            $stmt = $pdo->prepare("
                UPDATE users 
                SET status = 'banned',
                    account_status = 'suspended'
                WHERE id IN ($placeholders) 
                AND role NOT IN ('admin', 'super_admin')
            ");
            $stmt->execute($userIds);
            $affected = $stmt->rowCount();
            
            foreach ($userIds as $userId) {
                $notificationService->createUserNotification(
                    $userId,
                    'Account Suspended',
                    'Your account has been suspended. Please contact support for more information.',
                    'system',
                    null
                );
            }
            break;
            
        case 'delete':
        case 'bulk_delete':
            // Only super admin can bulk delete
            if ($adminUser['role'] !== 'super_admin') {
                throw new Exception('Only super admin can delete users');
            }
            
            // First get user data for logging
            $placeholders = implode(',', array_fill(0, count($userIds), '?'));
            
            // Delete related records first
            $tables = ['notifications', 'messages', 'subscriptions', 'payments', 'documents', 'profiles'];
            foreach ($tables as $table) {
                try {
                    $stmt = $pdo->prepare("DELETE FROM $table WHERE user_id IN ($placeholders)");
                    $stmt->execute($userIds);
                } catch (Exception $e) {
                    // Table might not exist or column name might differ
                    error_log("Bulk delete: Could not delete from $table: " . $e->getMessage());
                }
            }
            
            // Delete users
            $stmt = $pdo->prepare("
                DELETE FROM users 
                WHERE id IN ($placeholders) 
                AND role NOT IN ('admin', 'super_admin')
            ");
            $stmt->execute($userIds);
            $affected = $stmt->rowCount();
            break;
        
        case 'change_plan':
        case 'bulk_change_plan':
            $newPlan = $input['plan'] ?? 'free';
            $validPlans = ['free', 'standard', 'premium'];
            
            if (!in_array($newPlan, $validPlans)) {
                throw new Exception('Invalid plan selected');
            }
            
            $placeholders = implode(',', array_fill(0, count($userIds), '?'));
            $isPremium = in_array($newPlan, ['premium', 'ultimate']) ? 1 : 0;
            
            $stmt = $pdo->prepare("
                UPDATE users 
                SET selected_package = ?,
                    subscription_plan = ?,
                    is_premium = ?
                WHERE id IN ($placeholders) 
                AND role NOT IN ('admin', 'super_admin')
            ");
            $params = array_merge([$newPlan, $newPlan, $isPremium], $userIds);
            $stmt->execute($params);
            $affected = $stmt->rowCount();
            
            foreach ($userIds as $userId) {
                $notificationService->createUserNotification(
                    $userId,
                    'Subscription Updated',
                    "Your subscription plan has been changed to " . ucfirst($newPlan) . " by an administrator.",
                    'system',
                    BASE_PATH . '/dashboard/subscription'
                );
            }
            break;
        
        case 'send_email':
        case 'bulk_send_email':
            $emailSubject = $input['subject'] ?? '';
            $emailMessage = $input['message'] ?? '';
            
            if (empty($emailSubject) || empty($emailMessage)) {
                throw new Exception('Email subject and message are required');
            }
            
            $placeholders = implode(',', array_fill(0, count($userIds), '?'));
            $stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE id IN ($placeholders)");
            $stmt->execute($userIds);
            $users = $stmt->fetchAll();
            
            $emailService = new EmailService($pdo);
            $emailsSent = 0;
            
            foreach ($users as $user) {
                $sent = $emailService->send(
                    $user['email'],
                    $emailSubject,
                    'admin_custom',
                    [
                        'name' => $user['name'],
                        'message' => $emailMessage,
                        'admin_name' => $adminUser['name']
                    ]
                );
                
                if ($sent) {
                    $emailsSent++;
                }
            }
            
            $affected = $emailsSent;
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO audit_logs (user_id, action, entity_type, details, ip_address, created_at)
            VALUES (?, ?, 'users', ?, ?, NOW())
        ");
        $stmt->execute([
            $adminId,
            'bulk_' . $action,
            json_encode([
                'user_ids' => $userIds,
                'affected' => $affected,
                'admin_name' => $adminUser['name'],
                'admin_email' => $adminUser['email'],
                'additional_data' => [
                    'plan' => $input['plan'] ?? null,
                    'email_subject' => $input['subject'] ?? null
                ]
            ]),
            $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    } catch (Exception $e) {
        error_log("Audit log error: " . $e->getMessage());
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => ucfirst($action) . " completed. $affected user(s) affected.",
        'affected' => $affected
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Bulk action error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Operation failed: ' . $e->getMessage()
    ]);
}
