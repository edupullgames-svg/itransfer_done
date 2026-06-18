<?php
/**
 * Approve Payment API - Enhanced with EMAIL notifications
 * FIXED: Corrected ActivityLogger method call signature
 */
ob_start();

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/ActivityLogger.php';
require_once __DIR__ . '/../../../includes/EmailService.php';

// Load notification service if available
$hasNotificationService = false;
if (file_exists(__DIR__ . '/../../../includes/NotificationService.php')) {
    require_once __DIR__ . '/../../../includes/NotificationService.php';
    $hasNotificationService = true;
}

ob_end_clean();
ob_start();

requireLogin();
$admin = requireAdminAccess();

header('Content-Type: application/json');
ob_end_clean();

error_log("[v0] Payment approval request received");
error_log("[v0] POST data: " . file_get_contents('php://input'));

$data = json_decode(file_get_contents('php://input'), true);
$paymentId = (int)($data['payment_id'] ?? 0);

if ($paymentId === 0) {
    error_log("[v0] Invalid payment ID received");
    echo json_encode(['success' => false, 'message' => 'Invalid payment ID', 'error_code' => 'INVALID_ID']);
    exit;
}

try {
    error_log("[v0] Starting approval process for payment ID: $paymentId");
    $pdo->beginTransaction();
    
    // Get payment with user info
    $stmt = $pdo->prepare("
        SELECT p.*, u.id as user_id, u.name as user_name, u.email as user_email, 
               u.selected_package, u.subscription_plan
        FROM payments p
        LEFT JOIN users u ON p.user_id = u.id
        WHERE p.id = ?
    ");
    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch();

    if (!$payment) {
        error_log("[v0] Payment not found: $paymentId");
        throw new Exception('Payment not found');
    }

    if ($payment['status'] !== 'pending') {
        error_log("[v0] Payment status is not pending: {$payment['status']}");
        throw new Exception('Payment is not pending - current status: ' . $payment['status']);
    }

    error_log("[v0] Updating payment status to approved");
    // Update payment status
    $stmt = $pdo->prepare("
        UPDATE payments 
        SET status = 'approved', 
            approved_at = NOW(), 
            approved_by = ?,
            admin_notes = CONCAT(COALESCE(admin_notes, ''), '\n[', NOW(), '] Approved by ', ?)
        WHERE id = ?
    ");
    $stmt->execute([$admin['id'], $admin['name'] ?? 'Admin', $paymentId]);

    // Determine the plan from payment
    $planType = $payment['plan_type'] ?? $payment['selected_package'] ?? 'standard';
    if (empty($planType) || $planType === 'subscription') {
        $planType = $payment['selected_package'] ?? 'standard';
    }
    $isPremium = in_array($planType, ['premium', 'ultimate']) ? 1 : 0;
    $premiumExpires = date('Y-m-d H:i:s', strtotime('+30 days'));

    error_log("[v0] Updating user subscription plan: {$planType}");
    // Update user subscription plan
    $stmt = $pdo->prepare("
        UPDATE users 
        SET selected_package = ?,
            subscription_plan = ?,
            is_premium = ?,
            premium_expires_at = ?,
            payment_status = 'paid',
            approval_status = 'approved',
            status = 'active',
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$planType, $planType, $isPremium, $premiumExpires, $payment['user_id']]);

    // Cancel any existing active subscriptions
    $stmt = $pdo->prepare("
        UPDATE subscriptions 
        SET status = 'cancelled', updated_at = NOW() 
        WHERE user_id = ? AND status = 'active'
    ");
    $stmt->execute([$payment['user_id']]);

    error_log("[v0] Creating subscription record");
    // Create new subscription record
    $stmt = $pdo->prepare("
        INSERT INTO subscriptions (user_id, plan_type, plan, status, start_date, end_date, payment_id, amount_paid, created_at)
        VALUES (?, ?, ?, 'active', NOW(), ?, ?, ?, NOW())
    ");
    $stmt->execute([$payment['user_id'], $planType, $planType, $premiumExpires, $paymentId, $payment['amount']]);

    $emailSent = false;
    try {
        error_log("[v0] Attempting to send approval email to: {$payment['user_email']}");
        $emailService = new EmailService($pdo);
        $emailSent = $emailService->sendPaymentApproved(
            $payment['user_email'],
            $payment['user_name'],
            ucfirst($planType),
            $premiumExpires
        );
        error_log("[v0] Email send result: " . ($emailSent ? 'SUCCESS' : 'FAILED'));
    } catch (Exception $emailError) {
        error_log("[v0] Email service exception: " . $emailError->getMessage());
    }

    if ($hasNotificationService) {
        try {
            $notificationService = new NotificationService($pdo);
            $notificationService->createUserNotification(
                $payment['user_id'],
                'Payment Approved!',
                'Your payment has been verified and your ' . ucfirst($planType) . ' subscription is now active until ' . date('F j, Y', strtotime($premiumExpires)) . '. You can now create transfer requests and access all features.',
                'payment',
                BASE_PATH . '/dashboard'
            );
        } catch (Exception $e) {
            error_log("Notification error: " . $e->getMessage());
        }
    }

    try {
        $logger = new ActivityLogger($pdo);
        $logger->logActivity(
            $admin['id'], 
            'APPROVE_PAYMENT', 
            "Approved payment #" . ($payment['transaction_reference'] ?? $paymentId) . " for user #{$payment['user_id']} ({$payment['user_name']}) - Plan: {$planType}, Amount: N$ " . number_format($payment['amount'], 2),
            'payment',
            $paymentId
        );
    } catch (Exception $e) {
        error_log("Activity logging error: " . $e->getMessage());
    }

    $pdo->commit();
    error_log("[v0] Payment approval completed successfully");

    $message = "Payment approved! User upgraded to {$planType} plan.";
    if ($emailSent) {
        $message .= " Email notification sent.";
    }

    echo json_encode([
        'success' => true, 
        'message' => $message,
        'email_sent' => $emailSent,
        'payment_id' => $paymentId,
        'plan_type' => $planType,
        'user_id' => $payment['user_id']
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
        error_log("[v0] Transaction rolled back");
    }
    error_log("[v0] Approve payment error: " . $e->getMessage());
    error_log("[v0] Stack trace: " . $e->getTraceAsString());
    
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage(),
        'error_code' => 'APPROVAL_FAILED',
        'payment_id' => $paymentId ?? null,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
