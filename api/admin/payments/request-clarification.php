<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/EmailService.php';
require_once __DIR__ . '/../../../includes/NotificationService.php';

header('Content-Type: application/json');
requireLogin();
$adminUser = requireAdminAccess();

$input = json_decode(file_get_contents('php://input'), true);
$paymentId = $input['payment_id'] ?? 0;
$message = $input['message'] ?? '';

if ($paymentId <= 0 || empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Get payment details
    $stmt = $pdo->prepare("SELECT p.*, u.email, u.name FROM payments p LEFT JOIN users u ON p.user_id = u.id WHERE p.id = ?");
    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch();
    
    if (!$payment) {
        throw new Exception('Payment not found');
    }
    
    // Update payment status
    $stmt = $pdo->prepare("UPDATE payments SET status = 'clarification_requested', clarification_message = ?, clarification_requested_at = NOW(), updated_at = NOW() WHERE id = ?");
    $stmt->execute([$message, $paymentId]);
    
    // Log admin action
    $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, created_at) VALUES (?, 'request_clarification', 'payment', ?, ?, NOW())");
    $stmt->execute([$adminUser['id'], $paymentId, json_encode(['message' => $message])]);
    
    // Send notification to user
    try {
        $emailService = new EmailService($pdo);
        $emailService->sendEmail(
            $payment['email'],
            'Clarification Needed for Your Payment',
            "clarification_request",
            [
                'user_name' => $payment['name'],
                'payment_id' => $paymentId,
                'message' => $message,
                'payment_reference' => $payment['reference'] ?? 'N/A'
            ]
        );
        
        $notificationService = new NotificationService($pdo);
        $notificationService->createNotification(
            $payment['user_id'],
            'payment_clarification',
            'Clarification Needed',
            $message,
            "/dashboard/subscription?payment=$paymentId"
        );
    } catch (Exception $e) {
        error_log("Notification error: " . $e->getMessage());
    }
    
    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Clarification request sent to user']);
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Request clarification error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
