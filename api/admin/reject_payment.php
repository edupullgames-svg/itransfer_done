<?php
/**
 * Reject Payment API
 * Quick rejection endpoint for admin dashboard
 */

ob_start();

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/CSRF.php';

// Clear any output that might have been generated
ob_end_clean();

// Set JSON header immediately
header('Content-Type: application/json; charset=utf-8');

try {
    // Verify admin access
    requireLogin();
    $adminUser = requireAdminAccess();
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid JSON input');
    }
    
    $paymentId = (int)($input['payment_id'] ?? 0);
    $reason = trim($input['reason'] ?? '');
    
    if (!$paymentId) {
        throw new Exception('Payment ID is required');
    }
    
    if (empty($reason)) {
        throw new Exception('Rejection reason is required');
    }
    
    // Get payment
    $stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch();
    
    if (!$payment) {
        throw new Exception('Payment not found');
    }
    
    // Update payment status
    $stmt = $pdo->prepare("
        UPDATE payments 
        SET status = 'rejected',
            rejection_reason = ?,
            rejected_by = ?,
            rejected_at = NOW()
        WHERE id = ?
    ");
    
    $stmt->execute([$reason, $adminUser['id'], $paymentId]);
    
    // Log the action
    $stmt = $pdo->prepare("
        INSERT INTO audit_logs (user_id, action, resource_type, resource_id, details, ip_address)
        VALUES (?, 'reject_payment', 'payment', ?, ?, ?)
    ");
    
    $details = json_encode([
        'payment_id' => $paymentId,
        'amount' => $payment['amount'],
        'user_id' => $payment['user_id'],
        'reason' => $reason
    ]);
    
    $stmt->execute([
        $adminUser['id'],
        $paymentId,
        $details,
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Payment rejected successfully'
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
