<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/NotificationService.php';

header('Content-Type: application/json');
requireLogin();
$adminUser = requireAdminAccess();

$input = json_decode(file_get_contents('php://input'), true);
$paymentId = $input['payment_id'] ?? 0;
$reason = $input['reason'] ?? '';

if ($paymentId <= 0 || empty($reason)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Get payment details
    $stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch();
    
    if (!$payment) {
        throw new Exception('Payment not found');
    }
    
    // Update payment status
    $stmt = $pdo->prepare("UPDATE payments SET status = 'flagged', flag_reason = ?, flagged_by = ?, flagged_at = NOW(), updated_at = NOW() WHERE id = ?");
    $stmt->execute([$reason, $adminUser['id'], $paymentId]);
    
    // Log admin action
    $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, created_at) VALUES (?, 'flag_payment', 'payment', ?, ?, NOW())");
    $stmt->execute([$adminUser['id'], $paymentId, json_encode(['reason' => $reason])]);
    
    // Notify senior admins
    try {
        $stmt = $pdo->query("SELECT id FROM users WHERE role = 'super_admin' OR role = 'senior_admin'");
        $seniorAdmins = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $notificationService = new NotificationService($pdo);
        foreach ($seniorAdmins as $adminId) {
            $notificationService->createNotification(
                $adminId,
                'payment_flagged',
                'Payment Flagged for Review',
                "Payment #{$paymentId} has been flagged: $reason",
                "/admin/payments/detail?id=$paymentId"
            );
        }
    } catch (Exception $e) {
        error_log("Notification error: " . $e->getMessage());
    }
    
    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Payment flagged for senior review']);
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Flag payment error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
