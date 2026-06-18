<?php
/**
 * Admin Refund Payment API - FIXED JSON Output
 */

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
ob_start(); // Start output buffering immediately

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/ActivityLogger.php';

ini_set('display_errors', 0);
error_reporting(E_ALL);

try {
    requireLogin();
    $admin = requireAdminAccess();
    
    ob_clean();

    $rawInput = file_get_contents('php://input');
    error_log("[v0] Refund API - Raw input: " . $rawInput);
    
    $data = json_decode($rawInput, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid JSON payload: ' . json_last_error_msg());
    }
    
    $paymentId = (int)($data['payment_id'] ?? 0);
    $refundAmount = (float)($data['refund_amount'] ?? 0);
    $reason = trim($data['reason'] ?? '');

    error_log("[v0] Refund request - Payment ID: {$paymentId}, Amount: {$refundAmount}, Reason: {$reason}");

    if ($paymentId === 0) {
        throw new Exception('Payment ID is required and must be a valid number');
    }

    if ($refundAmount <= 0) {
        throw new Exception('Refund amount must be greater than zero');
    }
    
    if (empty($reason)) {
        throw new Exception('Refund reason is required');
    }

    // Get payment with user info
    $stmt = $pdo->prepare("
        SELECT p.*, u.id as user_id, u.name as user_name, u.email as user_email 
        FROM payments p 
        JOIN users u ON p.user_id = u.id 
        WHERE p.id = ?
    ");
    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch();

    if (!$payment) {
        throw new Exception("Payment #$paymentId not found in database");
    }

    if ($payment['status'] !== 'approved') {
        throw new Exception("Payment status is '{$payment['status']}'. Only approved payments can be refunded.");
    }

    if ($refundAmount > $payment['amount']) {
        throw new Exception("Refund amount N$ " . number_format($refundAmount, 2) . " exceeds payment amount N$ " . number_format($payment['amount'], 2));
    }

    error_log("[v0] Payment validation passed, beginning transaction");
    $pdo->beginTransaction();

    try {
        // Update payment status
        $stmt = $pdo->prepare("
            UPDATE payments 
            SET status = 'refunded', 
                admin_notes = CONCAT(COALESCE(admin_notes, ''), '\n[Refunded ', NOW(), ' by Admin ID: ', ?, '] Reason: ', ?),
                updated_at = NOW()
            WHERE id = ?
        ");
        $result = $stmt->execute([$admin['id'], $reason, $paymentId]);
        
        if (!$result) {
            throw new Exception('Database error: Failed to update payment status');
        }
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('Database error: No rows affected when updating payment status');
        }

        error_log("[v0] Payment status updated, rows affected: " . $stmt->rowCount());

        // Downgrade user account
        $stmt = $pdo->prepare("
            UPDATE users SET 
                subscription_plan = 'free',
                selected_package = 'free',
                is_premium = 0,
                premium_expires_at = NULL,
                payment_status = 'refunded',
                updated_at = NOW()
            WHERE id = ?
        ");
        $result = $stmt->execute([$payment['user_id']]);
        
        if (!$result) {
            throw new Exception('Database error: Failed to downgrade user account');
        }

        error_log("[v0] User account downgraded, rows affected: " . $stmt->rowCount());

        // Cancel active subscriptions
        $stmt = $pdo->prepare("
            UPDATE subscriptions 
            SET status = 'cancelled', 
                cancelled_at = NOW(),
                cancellation_reason = ?
            WHERE user_id = ? AND status = 'active'
        ");
        $stmt->execute(['Payment refunded: ' . $reason, $payment['user_id']]);
        error_log("[v0] Subscriptions cancelled, rows affected: " . $stmt->rowCount());

        $pdo->commit();
        error_log("[v0] Transaction committed successfully");

        // Send notification to user (non-critical, after commit)
        try {
            if (file_exists(__DIR__ . '/../../../includes/NotificationService.php')) {
                require_once __DIR__ . '/../../../includes/NotificationService.php';
                $notificationService = new NotificationService($pdo);
                $notificationService->createUserNotification(
                    $payment['user_id'],
                    'Payment Refunded',
                    "Your payment of N$ " . number_format($refundAmount, 2) . " has been refunded. Your account has been downgraded to the free plan. Reason: {$reason}",
                    'payment',
                    null
                );
            }
        } catch (Exception $e) {
            error_log("[v0] Refund notification error (non-critical): " . $e->getMessage());
        }

        error_log("[v0] Refund processed successfully - Payment ID: {$paymentId}");

        ob_clean();
        echo json_encode([
            'success' => true, 
            'message' => "Refund of N$ " . number_format($refundAmount, 2) . " processed successfully. {$payment['user_name']} has been downgraded to free plan.",
            'payment_id' => $paymentId,
            'refund_amount' => $refundAmount
        ], JSON_PRETTY_PRINT);

    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("[v0] Transaction rollback - Error: " . $e->getMessage());
        throw new Exception('Transaction failed: ' . $e->getMessage());
    }

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    $errorMessage = $e->getMessage();
    $errorFile = $e->getFile();
    $errorLine = $e->getLine();
    
    error_log("[v0] Refund processing error: {$errorMessage} in {$errorFile}:{$errorLine}");
    error_log("[v0] Stack trace: " . $e->getTraceAsString());
    
    ob_clean();
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'message' => $errorMessage,
        'error_code' => 'REFUND_ERROR',
        'debug_info' => [
            'file' => basename($errorFile),
            'line' => $errorLine,
            'timestamp' => date('Y-m-d H:i:s')
        ]
    ], JSON_PRETTY_PRINT);
}

ob_end_flush();
