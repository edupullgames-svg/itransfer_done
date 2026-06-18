<?php
/**
 * Admin Cancel Subscription API
 * Enhanced to send real-time email notification on cancellation
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/EmailService.php';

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
    $subscriptionId = $data['subscription_id'] ?? null;
    $reason = $data['reason'] ?? '';
    
    if (!$subscriptionId) {
        throw new Exception('Subscription ID is required');
    }
    
    $stmt = $pdo->prepare("
        SELECT s.*, u.id as user_id, u.name as user_name, u.email as user_email, s.plan as plan_name
        FROM subscriptions s 
        JOIN users u ON s.user_id = u.id 
        WHERE s.id = ?
    ");
    $stmt->execute([$subscriptionId]);
    $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$subscription) {
        throw new Exception('Subscription not found');
    }
    
    $pdo->beginTransaction();
    
    // Cancel subscription
    $stmt = $pdo->prepare("
        UPDATE subscriptions 
        SET status = 'cancelled', 
            cancelled_at = NOW(),
            cancellation_reason = ?,
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$reason, $subscriptionId]);
    
    $stmt = $pdo->prepare("
        UPDATE users 
        SET subscription_plan = 'free',
            selected_package = 'free',
            is_premium = 0,
            premium_expires_at = NULL,
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$subscription['user_id']]);
    
    // Log the action
    $stmt = $pdo->prepare("
        INSERT INTO admin_activity_log (admin_id, action, details, created_at)
        VALUES (?, 'cancel_subscription', ?, NOW())
    ");
    $stmt->execute([
        $currentUser['id'],
        json_encode(['subscription_id' => $subscriptionId, 'user_id' => $subscription['user_id'], 'reason' => $reason])
    ]);
    
    $emailSent = false;
    try {
        $emailService = new EmailService($pdo);
        $emailSent = $emailService->send(
            $subscription['user_email'],
            'Your Subscription Has Been Cancelled',
            'subscription_cancelled',
            [
                'name' => $subscription['user_name'],
                'plan' => ucfirst($subscription['plan_name'] ?? 'Premium'),
                'reason' => $reason ?: 'No specific reason provided',
                'cancelled_by' => 'Administrator',
                'cancelled_at' => date('F j, Y g:i A'),
                'renew_url' => (defined('BASE_URL') ? BASE_URL : 'https://itransfernamibia.com') . '/dashboard/subscription'
            ]
        );
        if ($emailSent) {
            error_log("Subscription cancellation email sent to: {$subscription['user_email']}");
        }
    } catch (Exception $emailError) {
        error_log("Email service error on cancel: " . $emailError->getMessage());
    }
    
    // Send in-app notification
    try {
        if (file_exists(__DIR__ . '/../../../includes/NotificationService.php')) {
            require_once __DIR__ . '/../../../includes/NotificationService.php';
            $notificationService = new NotificationService($pdo);
            $notificationService->createUserNotification(
                $subscription['user_id'],
                'Subscription Cancelled',
                "Your subscription has been cancelled" . ($reason ? ". Reason: {$reason}" : "") . ". Your account has been downgraded to the free plan.",
                'subscription',
                '/dashboard/subscription'
            );
        }
    } catch (Exception $e) {
        error_log("Cancel notification error: " . $e->getMessage());
    }
    
    $pdo->commit();
    
    $message = "Subscription cancelled. {$subscription['user_name']} downgraded to free plan.";
    if ($emailSent) {
        $message .= " Email notification sent.";
    }
    
    echo json_encode([
        'success' => true, 
        'message' => $message,
        'email_sent' => $emailSent
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log("Cancel subscription error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
