<?php
/**
 * Update User Plan API - Admin
 * Handles plan upgrades and downgrades
 * Enhanced with better subscription handling and payment status sync
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/ActivityLogger.php';

// Conditionally load notification service
if (file_exists(__DIR__ . '/../../../includes/NotificationService.php')) {
    require_once __DIR__ . '/../../../includes/NotificationService.php';
}

header('Content-Type: application/json');

requireLogin();
$admin = requireAdminAccess();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$userId = (int)($data['user_id'] ?? 0);
$plan = strtolower(trim($data['plan'] ?? ''));
$action = $data['action'] ?? 'upgrade';

$validPlans = ['free', 'standard', 'premium', 'ultimate'];

if ($userId === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
    exit;
}

if (!in_array($plan, $validPlans)) {
    echo json_encode(['success' => false, 'message' => 'Invalid plan: ' . $plan]);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Get current user data
    $stmt = $pdo->prepare("SELECT id, name, email, selected_package, subscription_plan, is_premium FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        throw new Exception('User not found');
    }
    
    $oldPlan = $user['selected_package'] ?? $user['subscription_plan'] ?? 'free';
    $isPremium = in_array($plan, ['premium', 'ultimate']) ? 1 : ($plan === 'standard' ? 1 : 0);
    $premiumExpires = $plan !== 'free' ? date('Y-m-d H:i:s', strtotime('+30 days')) : null;
    
    $stmt = $pdo->prepare("
        UPDATE users 
        SET selected_package = ?, 
            subscription_plan = ?,
            is_premium = ?,
            premium_expires_at = ?,
            premium_plan = ?,
            payment_status = 'exempt',
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$plan, $plan, $isPremium, $premiumExpires, $plan, $userId]);
    
    // Cancel any existing active subscriptions
    $stmt = $pdo->prepare("
        UPDATE subscriptions 
        SET status = 'cancelled', updated_at = NOW() 
        WHERE user_id = ? AND status = 'active'
    ");
    $stmt->execute([$userId]);
    
    // Create new subscription record if not free
    if ($plan !== 'free') {
        $endDate = date('Y-m-d H:i:s', strtotime('+30 days'));
        $stmt = $pdo->prepare("
            INSERT INTO subscriptions (user_id, plan_type, plan, status, start_date, end_date, created_at)
            VALUES (?, ?, ?, 'active', NOW(), ?, NOW())
        ");
        $stmt->execute([$userId, $plan, $plan, $endDate]);
    }
    
    // Notify user if NotificationService exists
    if (class_exists('NotificationService')) {
        $notificationService = new NotificationService($pdo);
        $actionText = $action === 'upgrade' ? 'upgraded' : 'changed';
        $notificationService->createUserNotification(
            $userId,
            "Plan {$actionText}!",
            "Your subscription has been {$actionText} to " . ucfirst($plan) . " by an administrator. " . 
            ($plan !== 'free' ? "You now have access to all " . ucfirst($plan) . " features." : ""),
            'subscription',
            null
        );
    }
    
    // Log activity
    $logger = new ActivityLogger($pdo);
    $logger->log($admin['id'], 'UPDATE_PLAN', "Changed user #{$userId} ({$user['name']}) plan from {$oldPlan} to {$plan}");
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Plan ' . ($action === 'upgrade' ? 'upgraded' : 'changed') . ' to ' . ucfirst($plan) . ' successfully',
        'new_plan' => $plan,
        'old_plan' => $oldPlan
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Update plan error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error updating plan: ' . $e->getMessage()]);
}
