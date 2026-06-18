<?php
/**
 * Create Refund API
 * Process payment refunds for users
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/NotificationService.php';

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$paymentId = $data['payment_id'] ?? null;
$amount = $data['amount'] ?? null;
$reason = $data['reason'] ?? '';

if (!$paymentId || !$amount) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Payment ID and amount are required']);
    exit;
}

$adminId = Auth::id();

try {
    $pdo->beginTransaction();
    
    // Get payment details
    $stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch();
    
    if (!$payment) {
        throw new Exception('Payment not found');
    }
    
    if ($amount > $payment['amount']) {
        throw new Exception('Refund amount cannot exceed payment amount');
    }
    
    // Create refund record
    $stmt = $pdo->prepare("
        INSERT INTO refunds (payment_id, user_id, amount, reason, status, processed_by, created_at)
        VALUES (?, ?, ?, ?, 'pending', ?, NOW())
    ");
    $stmt->execute([$paymentId, $payment['user_id'], $amount, $reason, $adminId]);
    $refundId = $pdo->lastInsertId();
    
    // Update payment status
    $stmt = $pdo->prepare("UPDATE payments SET status = 'refunded', refund_amount = ? WHERE id = ?");
    $stmt->execute([$amount, $paymentId]);
    
    // Create notification
    $notificationService = new NotificationService($pdo);
    $notificationService->createUserNotification(
        $payment['user_id'],
        'Refund Processed',
        "Your payment of N\${$amount} has been refunded. Reason: {$reason}",
        'refund',
        null
    );
    
    // Log action
    $stmt = $pdo->prepare("
        INSERT INTO activity_logs (user_id, action, entity_type, entity_id, details, created_at)
        VALUES (?, 'refund_processed', 'payment', ?, ?, NOW())
    ");
    $stmt->execute([
        $adminId,
        $paymentId,
        json_encode(['amount' => $amount, 'reason' => $reason])
    ]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Refund processed successfully',
        'refund_id' => $refundId
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Refund error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
