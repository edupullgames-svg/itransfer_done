<?php
/**
 * Admin API - Change User Subscription Plan
 * Handles real-time plan upgrades and downgrades with email notifications
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/EmailService.php';

header('Content-Type: application/json');

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = $_POST['user_id'] ?? null;
$newPlan = $_POST['new_plan'] ?? null;
$notes = $_POST['notes'] ?? '';
$sendNotification = isset($_POST['send_notification']);

if (!$userId || !$newPlan) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$validPlans = ['free', 'standard', 'premium'];
if (!in_array($newPlan, $validPlans)) {
    echo json_encode(['success' => false, 'message' => 'Invalid plan selected']);
    exit;
}

try {
    // Get current user info
    $stmt = $pdo->prepare("SELECT id, name, email, subscription_plan FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    $oldPlan = $user['subscription_plan'] ?: 'free';
    
    if ($oldPlan === $newPlan) {
        echo json_encode(['success' => false, 'message' => 'User is already on this plan']);
        exit;
    }
    
    // Determine change type
    $planOrder = ['free' => 0, 'standard' => 1, 'premium' => 2];
    $changeType = $planOrder[$newPlan] > $planOrder[$oldPlan] ? 'upgrade' : 'downgrade';
    
    // Calculate expiry date for paid plans
    $expiryDate = null;
    $isPremium = 0;
    if ($newPlan !== 'free') {
        $expiryDate = date('Y-m-d H:i:s', strtotime('+30 days'));
        $isPremium = ($newPlan === 'premium') ? 1 : 0;
    }
    
    $pdo->beginTransaction();
    
    $stmt = $pdo->prepare("
        UPDATE users 
        SET subscription_plan = ?, 
            selected_package = ?,
            is_premium = ?,
            premium_expires_at = ?,
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$newPlan, $newPlan, $isPremium, $expiryDate, $userId]);
    
    // Log the change
    $stmt = $pdo->prepare("
        INSERT INTO subscription_history (user_id, old_plan, new_plan, change_type, admin_id, notes, created_at)
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$userId, $oldPlan, $newPlan, $changeType, Auth::id(), $notes]);
    
    if ($newPlan !== 'free') {
        // Cancel existing subscriptions
        $stmt = $pdo->prepare("UPDATE subscriptions SET status = 'cancelled', updated_at = NOW() WHERE user_id = ? AND status = 'active'");
        $stmt->execute([$userId]);
        
        // Create new subscription
        $stmt = $pdo->prepare("
            INSERT INTO subscriptions (user_id, plan_type, plan, status, start_date, end_date, created_at)
            VALUES (?, ?, ?, 'active', NOW(), ?, NOW())
        ");
        $stmt->execute([$userId, $newPlan, $newPlan, $expiryDate]);
    }
    
    try {
        if (file_exists(__DIR__ . '/../../includes/NotificationService.php')) {
            require_once __DIR__ . '/../../includes/NotificationService.php';
            $notificationService = new NotificationService($pdo);
            
            if ($changeType === 'upgrade') {
                $notificationService->createUserNotification(
                    $userId,
                    'Plan Upgraded!',
                    "Your plan has been upgraded to " . ucfirst($newPlan) . "! Enjoy your new features.",
                    'subscription',
                    '/dashboard'
                );
            } else {
                $notificationService->createUserNotification(
                    $userId,
                    'Plan Changed',
                    "Your plan has been changed to " . ucfirst($newPlan) . "." . ($notes ? " Note: {$notes}" : ""),
                    'subscription',
                    '/dashboard/subscription'
                );
            }
        }
    } catch (Exception $e) {
        error_log("Change plan notification error: " . $e->getMessage());
    }
    
    $emailSent = false;
    try {
        $emailService = new EmailService($pdo);
        $planPrices = ['free' => 0, 'standard' => 100, 'premium' => 200];
        
        $emailData = [
            'name' => $user['name'],
            'old_plan' => ucfirst($oldPlan),
            'new_plan' => ucfirst($newPlan),
            'change_type' => $changeType,
            'new_price' => 'N$' . $planPrices[$newPlan],
            'expiry_date' => $expiryDate ? date('F j, Y', strtotime($expiryDate)) : 'N/A',
            'notes' => $notes,
            'changed_at' => date('F j, Y g:i A'),
            'dashboard_url' => (defined('BASE_URL') ? BASE_URL : 'https://itransfernamibia.com') . '/dashboard'
        ];
        
        $template = ($changeType === 'upgrade') ? 'plan_upgrade' : 'plan_downgrade';
        $subject = ($changeType === 'upgrade') 
            ? "Congratulations! You've Been Upgraded to " . ucfirst($newPlan)
            : "Your Plan Has Been Changed to " . ucfirst($newPlan);
            
        $emailSent = $emailService->send($user['email'], $subject, $template, $emailData);
        
        if ($emailSent) {
            error_log("Plan change email sent to: {$user['email']}");
        }
    } catch (Exception $e) {
        error_log("Change plan email error: " . $e->getMessage());
    }
    
    $pdo->commit();
    
    $message = "User plan {$changeType}d successfully to " . ucfirst($newPlan) . ".";
    if ($emailSent) {
        $message .= " Email notification sent.";
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'email_sent' => $emailSent,
        'data' => [
            'user_id' => $userId,
            'old_plan' => $oldPlan,
            'new_plan' => $newPlan,
            'change_type' => $changeType,
            'expires_at' => $expiryDate
        ]
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log("Change Plan Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
