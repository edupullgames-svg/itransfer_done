<?php
/**
 * Bulk Approve Payments API
 * FIXED: Corrected logging and notification methods
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/ActivityLogger.php';
require_once __DIR__ . '/../../../includes/NotificationService.php';
require_once __DIR__ . '/../../../includes/EmailService.php';

header('Content-Type: application/json');

requireLogin();
$admin = requireAdminAccess();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$paymentIds = $data['payment_ids'] ?? [];

if (empty($paymentIds) || !is_array($paymentIds)) {
    echo json_encode(['success' => false, 'message' => 'No payments selected']);
    exit;
}

// Sanitize IDs
$paymentIds = array_map('intval', $paymentIds);
$placeholders = implode(',', array_fill(0, count($paymentIds), '?'));

try {
    $pdo->beginTransaction();
    
    // Get all pending payments
    $stmt = $pdo->prepare("
        SELECT p.*, u.email, u.name as user_name 
        FROM payments p 
        LEFT JOIN users u ON p.user_id = u.id 
        WHERE p.id IN ($placeholders) AND p.status = 'pending'
    ");
    $stmt->execute($paymentIds);
    $payments = $stmt->fetchAll();
    
    if (empty($payments)) {
        echo json_encode(['success' => false, 'message' => 'No pending payments found']);
        exit;
    }
    
    $approvedCount = 0;
    $notificationService = new NotificationService($pdo);
    $emailService = new EmailService($pdo);
    
    foreach ($payments as $payment) {
        // Update payment status
        $stmt = $pdo->prepare("
            UPDATE payments 
            SET status = 'approved', 
                approved_at = NOW(), 
                approved_by = ?, 
                updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$admin['id'], $payment['id']]);
        
        if (!empty($payment['plan_type']) && $payment['plan_type'] !== 'free') {
            $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
            $planType = $payment['plan_type'];
            $isPremium = in_array($planType, ['premium', 'ultimate']) ? 1 : 0;
            
            $stmt = $pdo->prepare("
                UPDATE users 
                SET selected_package = ?, 
                    subscription_plan = ?,
                    is_premium = ?, 
                    payment_status = 'paid', 
                    premium_expires_at = ?, 
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$planType, $planType, $isPremium, $expiresAt, $payment['user_id']]);
            
            $stmt = $pdo->prepare("
                UPDATE subscriptions 
                SET status = 'cancelled', updated_at = NOW()
                WHERE user_id = ? AND status = 'active'
            ");
            $stmt->execute([$payment['user_id']]);
            
            $stmt = $pdo->prepare("
                INSERT INTO subscriptions (user_id, plan_type, plan, status, start_date, end_date, payment_id, amount_paid, created_at)
                VALUES (?, ?, ?, 'active', NOW(), ?, ?, ?, NOW())
            ");
            $stmt->execute([$payment['user_id'], $planType, $planType, $expiresAt, $payment['id'], $payment['amount']]);
        }
        
        try {
            $notificationService->createUserNotification(
                $payment['user_id'],
                'Payment Approved!',
                'Your payment of N$ ' . number_format($payment['amount'], 2) . ' has been approved and your subscription is now active!',
                'payment',
                BASE_PATH . '/dashboard'
            );
            
            // Send email
            $emailService->sendPaymentApproved(
                $payment['email'],
                $payment['user_name'],
                ucfirst($payment['plan_type'] ?? 'standard'),
                $expiresAt ?? date('Y-m-d H:i:s', strtotime('+30 days'))
            );
        } catch (Exception $e) {
            error_log("Notification/Email error for payment {$payment['id']}: " . $e->getMessage());
        }
        
        $approvedCount++;
    }
    
    try {
        $logger = new ActivityLogger($pdo);
        $logger->logActivity(
            $admin['id'], 
            'BULK_APPROVE_PAYMENTS', 
            "Bulk approved {$approvedCount} payments: IDs " . implode(', ', $paymentIds),
            'payment',
            null
        );
    } catch (Exception $e) {
        error_log("Activity logging error: " . $e->getMessage());
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => "{$approvedCount} payment(s) approved successfully",
        'approved' => $approvedCount
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Bulk approve error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error processing bulk approval: ' . $e->getMessage()]);
}
