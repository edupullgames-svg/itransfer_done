<?php
/**
 * Approve Payment API
 * Approves subscription payment and activates subscription
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../middleware/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

header('Content-Type: application/json');

AuthMiddleware::requireRole(['admin', 'super_admin', 'sales_admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

CSRF::verifyPost();

$paymentId = $_POST['payment_id'] ?? 0;

if (!$paymentId) {
    echo json_encode(['success' => false, 'message' => 'Missing payment ID']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Get payment details
    $stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$payment) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Payment not found']);
        exit;
    }
    
    // Update payment status
    $stmt = $pdo->prepare("
        UPDATE payments 
        SET status = 'approved', 
            approved_by = ?, 
            approved_at = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([Auth::user()['id'], $paymentId]);
    
    $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
    $stmt = $pdo->prepare("
        UPDATE subscriptions 
        SET status = 'active',
            plan_type = ?,
            expires_at = ?,
            updated_at = NOW()
        WHERE user_id = ?
    ");
    $stmt->execute([$payment['plan_type'], $expiresAt, $payment['user_id']]);
    
    // Update user's selected package
    $stmt = $pdo->prepare("
        UPDATE users 
        SET selected_package = ?,
            subscription_plan = ?,
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$payment['plan_type'], $payment['plan_type'], $payment['user_id']]);
    
    // Log activity
    $stmt = $pdo->prepare("
        INSERT INTO activity_logs (user_id, action, description, ip_address, created_at)
        VALUES (?, 'payment_approved', ?, ?, NOW())
    ");
    $stmt->execute([
        $payment['user_id'], 
        "Payment approved for {$payment['plan_type']} subscription", 
        $_SERVER['REMOTE_ADDR'] ?? ''
    ]);
    
    // Send notification to user
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type, created_at)
            VALUES (?, ?, ?, 'payment', NOW())
        ");
        $stmt->execute([
            $payment['user_id'],
            'Payment Approved',
            "Your {$payment['plan_type']} subscription payment has been approved. Your account is now active!"
        ]);
    } catch (Exception $e) {
        // Non-critical, continue
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Payment approved and subscription activated'
    ]);
    
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Approve payment error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to approve payment']);
}
