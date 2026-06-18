<?php
/**
 * Admin Subscription Downgrade API
 * Real-time downgrade with email notification
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/PlanHelper.php';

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
    $userId = $data['user_id'] ?? null;
    $targetPlan = strtolower($data['target_plan'] ?? 'free');
    $reason = $data['reason'] ?? 'Admin downgrade';
    $sendEmail = $data['send_email'] ?? true;
    
    if (!$userId) {
        throw new Exception('User ID is required');
    }
    
    // Get user info
    $stmt = $pdo->prepare("SELECT id, name, email, subscription_plan FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        throw new Exception('User not found');
    }
    
    $previousPlan = $user['subscription_plan'];
    
    // Perform downgrade
    if ($targetPlan === 'free') {
        $result = PlanHelper::downgradeToFree($pdo, $userId, $reason);
    } else {
        // Downgrade to standard
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("
            UPDATE users SET 
                subscription_plan = ?,
                selected_package = ?,
                is_premium = 0,
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$targetPlan, $targetPlan, $userId]);
        
        $stmt = $pdo->prepare("
            UPDATE subscriptions SET 
                plan = ?,
                plan_type = ?,
                updated_at = NOW()
            WHERE user_id = ? AND status = 'active'
        ");
        $stmt->execute([$targetPlan, $targetPlan, $userId]);
        
        // Log admin action
        $stmt = $pdo->prepare("
            INSERT INTO admin_activity_log (admin_id, action, details, created_at)
            VALUES (?, 'downgrade_user', ?, NOW())
        ");
        $stmt->execute([
            $currentUser['id'],
            json_encode(['user_id' => $userId, 'from' => $previousPlan, 'to' => $targetPlan, 'reason' => $reason])
        ]);
        
        // Notify user
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type, created_at)
            VALUES (?, 'Subscription Changed', ?, 'subscription', NOW())
        ");
        $stmt->execute([
            $userId,
            "Your subscription has been changed to " . ucfirst($targetPlan) . " plan. " . ($reason ? "Reason: {$reason}" : "")
        ]);
        
        $pdo->commit();
        
        $result = ['success' => true];
    }
    
    if (!$result['success']) {
        throw new Exception($result['message'] ?? 'Downgrade failed');
    }
    
    // Send email notification
    if ($sendEmail) {
        try {
            if (file_exists(__DIR__ . '/../../../includes/EmailService.php')) {
                require_once __DIR__ . '/../../../includes/EmailService.php';
                $emailService = new EmailService($pdo);
                $emailService->sendDowngradeEmail($user['email'], $user['name'], $targetPlan, $reason);
            }
        } catch (Exception $e) {
            error_log("Admin downgrade email error: " . $e->getMessage());
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => "{$user['name']} has been downgraded from {$previousPlan} to {$targetPlan}",
        'user_id' => $userId,
        'previous_plan' => $previousPlan,
        'new_plan' => $targetPlan
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Admin downgrade error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
