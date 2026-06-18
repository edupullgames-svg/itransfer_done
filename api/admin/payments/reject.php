<?php
/**
 * Admin Reject Payment API
 * Fixed to handle missing columns gracefully and prevent SQL errors
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/ActivityLogger.php';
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
$paymentId = (int)($data['payment_id'] ?? 0);
$reason = trim($data['reason'] ?? 'Payment does not meet requirements');

if ($paymentId === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid payment ID']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT p.*, u.id as user_id, u.name as user_name, u.email as user_email 
        FROM payments p 
        JOIN users u ON p.user_id = u.id 
        WHERE p.id = ?
    ");
    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$payment) {
        echo json_encode(['success' => false, 'message' => 'Payment not found']);
        exit;
    }

    if ($payment['status'] !== 'pending') {
        echo json_encode(['success' => false, 'message' => 'Only pending payments can be rejected']);
        exit;
    }

    $pdo->beginTransaction();

    $columnsStmt = $pdo->query("SHOW COLUMNS FROM payments");
    $existingColumns = array_column($columnsStmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
    
    $adminName = $admin['name'] ?? 'Admin';
    
    $updateFields = ["status = 'rejected'", "updated_at = NOW()"];
    $params = [];
    
    // Always update admin_notes with rejection info
    $updateFields[] = "admin_notes = CONCAT(COALESCE(admin_notes, ''), '\n[Rejected on ', NOW(), ' by {$adminName}] ', ?)";
    $params[] = $reason;
    
    // Add rejection-specific columns only if they exist
    if (in_array('rejected_at', $existingColumns)) {
        $updateFields[] = "rejected_at = NOW()";
    }
    
    if (in_array('rejected_by', $existingColumns)) {
        $updateFields[] = "rejected_by = ?";
        $params[] = $admin['id'];
    }
    
    if (in_array('rejection_reason', $existingColumns)) {
        $updateFields[] = "rejection_reason = ?";
        $params[] = $reason;
    }
    
    // Add payment ID to params
    $params[] = $paymentId;
    
    // Execute the update
    $sql = "UPDATE payments SET " . implode(', ', $updateFields) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    // Update user payment status
    $stmt = $pdo->prepare("UPDATE users SET payment_status = 'pending', updated_at = NOW() WHERE id = ?");
    $stmt->execute([$payment['user_id']]);

    // Log activity
    try {
        $logger = new ActivityLogger($pdo);
        $logger->logActivity(
            $admin['id'], 
            'REJECT_PAYMENT', 
            "Rejected payment #{$paymentId} ({$payment['user_name']}) - Reason: {$reason}",
            'payment',
            $paymentId
        );
    } catch (Exception $e) {
        error_log("Activity logging error: " . $e->getMessage());
    }

    // Send email notification
    $emailSent = false;
    try {
        $emailService = new EmailService($pdo);
        $emailSent = $emailService->sendPaymentRejected(
            $payment['user_email'],
            $payment['user_name'],
            $reason
        );
        if ($emailSent) {
            error_log("Payment rejection email sent to: {$payment['user_email']}");
        } else {
            error_log("Payment rejection email failed for: {$payment['user_email']}");
        }
    } catch (Exception $emailError) {
        error_log("Email service error: " . $emailError->getMessage());
    }

    // Create in-app notification
    try {
        if (file_exists(__DIR__ . '/../../../includes/NotificationService.php')) {
            require_once __DIR__ . '/../../../includes/NotificationService.php';
            $notificationService = new NotificationService($pdo);
            $notificationService->createUserNotification(
                $payment['user_id'],
                'Payment Rejected',
                "Your payment of N$ " . number_format($payment['amount'], 2) . " has been rejected. Reason: {$reason}. Please submit a new payment with the correct details or contact support if you believe this is an error.",
                'error',
                BASE_PATH . '/dashboard/subscription'
            );
        }
    } catch (Exception $e) {
        error_log("Reject notification error: " . $e->getMessage());
    }

    $pdo->commit();

    $message = "Payment rejected. {$payment['user_name']} has been notified.";
    if ($emailSent) {
        $message .= " Email sent.";
    }

    echo json_encode([
        'success' => true, 
        'message' => $message,
        'email_sent' => $emailSent
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log("Reject payment error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error rejecting payment: ' . $e->getMessage()]);
}
