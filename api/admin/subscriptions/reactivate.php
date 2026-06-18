<?php
/**
 * Admin Reactivate Subscription API
 * Enhanced to upgrade user plan and send real-time email + in-app notification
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
    $extensionDays = (int)($data['extension_days'] ?? 30);
    
    if (!$subscriptionId) {
        throw new Exception('Subscription ID is required');
    }
    
    $stmt = $pdo->prepare("SELECT s.*, u.id as user_id, u.name as user_name, u.email as user_email FROM subscriptions s JOIN users u ON s.user_id = u.id WHERE s.id = ?");
    $stmt->execute([$subscriptionId]);
    $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$subscription) {
        throw new Exception('Subscription not found');
    }
    
    $pdo->beginTransaction();
    
    $newEndDate = date('Y-m-d H:i:s', strtotime("+{$extensionDays} days"));
    
    // Reactivate subscription with new end date
    $stmt = $pdo->prepare("
        UPDATE subscriptions 
        SET status = 'active', 
            cancelled_at = NULL,
            cancellation_reason = NULL,
            end_date = ?,
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$newEndDate, $subscriptionId]);
    
    $plan = $subscription['plan'] ?? 'standard';
    $isPremium = in_array($plan, ['premium', 'ultimate']) ? 1 : 0;
    
    $stmt = $pdo->prepare("
        UPDATE users 
        SET subscription_plan = ?,
            selected_package = ?,
            is_premium = ?,
            premium_expires_at = ?,
            payment_status = 'approved',
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$plan, $plan, $isPremium, $newEndDate, $subscription['user_id']]);
    
    // Log the action
    $stmt = $pdo->prepare("
        INSERT INTO admin_activity_log (admin_id, action, details, created_at)
        VALUES (?, 'reactivate_subscription', ?, NOW())
    ");
    $stmt->execute([
        $currentUser['id'],
        json_encode(['subscription_id' => $subscriptionId, 'user_id' => $subscription['user_id'], 'plan' => $plan, 'extension_days' => $extensionDays])
    ]);
    
    try {
        if (file_exists(__DIR__ . '/../../../includes/NotificationService.php')) {
            require_once __DIR__ . '/../../../includes/NotificationService.php';
            $notificationService = new NotificationService($pdo);
            $notificationService->createUserNotification(
                $subscription['user_id'],
                'Subscription Reactivated!',
                "Great news! Your " . ucfirst($plan) . " subscription has been reactivated and is valid until " . date('F j, Y', strtotime($newEndDate)) . ". Enjoy all premium features!",
                'subscription',
                '/dashboard'
            );
        }
    } catch (Exception $e) {
        error_log("Reactivate notification error: " . $e->getMessage());
    }
    
    $emailSent = false;
    try {
        $emailService = new EmailService($pdo);
        $emailSent = $emailService->send(
            $subscription['user_email'],
            'Your Subscription Has Been Reactivated!',
            'subscription_reactivated',
            [
                'name' => $subscription['user_name'],
                'plan' => ucfirst($plan),
                'end_date' => date('F j, Y', strtotime($newEndDate)),
                'reactivated_by' => $currentUser['name'] ?? 'Administrator',
                'reactivated_at' => date('F j, Y g:i A')
            ]
        );
        if ($emailSent) {
            error_log("Subscription reactivation email sent to: {$subscription['user_email']}");
        }
    } catch (Exception $e) {
        error_log("Reactivate email error: " . $e->getMessage());
    }
    
    $pdo->commit();
    
    $message = "Subscription reactivated. {$subscription['user_name']} upgraded to {$plan} plan until " . date('M j, Y', strtotime($newEndDate)) . ".";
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
    error_log("Reactivate subscription error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
