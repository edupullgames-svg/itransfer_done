<?php
/**
 * Bulk Reject Payments API
 * Fixed to handle missing columns gracefully
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/ActivityLogger.php';
require_once __DIR__ . '/../../../includes/EmailService.php';
require_once __DIR__ . '/../../../includes/NotificationService.php';

header('Content-Type: application/json');
requireLogin();
$adminUser = requireAdminAccess();

$input = json_decode(file_get_contents('php://input'), true);
$paymentIds = $input['payment_ids'] ?? [];
$reason = $input['reason'] ?? 'Payment rejected by administrator';

if (empty($paymentIds) || !is_array($paymentIds)) {
    echo json_encode(['success' => false, 'message' => 'No payments selected']);
    exit;
}

$rejected = 0;
$failed = 0;
$errors = [];

try {
    $pdo->beginTransaction();
    
    $emailService = new EmailService($pdo);
    $notificationService = new NotificationService($pdo);
    $logger = new ActivityLogger($pdo);
    
    $columnsStmt = $pdo->query("SHOW COLUMNS FROM payments");
    $existingColumns = array_column($columnsStmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
    
    foreach ($paymentIds as $paymentId) {
        try {
            // Get payment details
            $stmt = $pdo->prepare("SELECT p.*, u.email, u.name FROM payments p LEFT JOIN users u ON p.user_id = u.id WHERE p.id = ? AND p.status IN ('pending', 'pending_verification')");
            $stmt->execute([$paymentId]);
            $payment = $stmt->fetch();
            
            if (!$payment) {
                $failed++;
                $errors[] = "Payment #$paymentId not found or already processed";
                continue;
            }
            
            $updateFields = ["status = 'rejected'", "updated_at = NOW()"];
            $params = [];
            
            // Add rejection reason if column exists
            if (in_array('rejection_reason', $existingColumns)) {
                $updateFields[] = "rejection_reason = ?";
                $params[] = $reason;
            }
            
            // Add approved_by (who processed it)
            if (in_array('approved_by', $existingColumns)) {
                $updateFields[] = "approved_by = ?";
                $params[] = $adminUser['id'];
            }
            
            // Add rejected_at if column exists
            if (in_array('rejected_at', $existingColumns)) {
                $updateFields[] = "rejected_at = NOW()";
            }
            
            // Add rejected_by if column exists
            if (in_array('rejected_by', $existingColumns)) {
                $updateFields[] = "rejected_by = ?";
                $params[] = $adminUser['id'];
            }
            
            // Add payment ID to params
            $params[] = $paymentId;
            
            // Execute update
            $sql = "UPDATE payments SET " . implode(', ', $updateFields) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            try {
                $logger->logActivity(
                    $adminUser['id'], 
                    'REJECT_PAYMENT', 
                    "Rejected payment #{$paymentId} for user {$payment['name']} - Bulk action. Reason: {$reason}",
                    'payment',
                    $paymentId
                );
            } catch (Exception $e) {
                error_log("Activity logging error for payment #$paymentId: " . $e->getMessage());
            }
            
            try {
                $emailService->sendPaymentRejected($payment['email'], $payment['name'], $reason);
                
                $notificationService->createUserNotification(
                    $payment['user_id'],
                    'Payment Rejected',
                    "Your payment was rejected: $reason. Please submit a new payment or contact support.",
                    'error',
                    BASE_PATH . '/dashboard/subscription'
                );
            } catch (Exception $e) {
                error_log("Notification/Email error for payment #$paymentId: " . $e->getMessage());
            }
            
            $rejected++;
        } catch (Exception $e) {
            $failed++;
            $errors[] = "Payment #$paymentId: " . $e->getMessage();
            error_log("Bulk reject error for payment #$paymentId: " . $e->getMessage());
        }
    }
    
    $pdo->commit();
    
    $message = "$rejected payment(s) rejected successfully";
    if ($failed > 0) {
        $message .= ", $failed failed";
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'rejected' => $rejected,
        'failed' => $failed,
        'errors' => $errors
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Bulk reject transaction error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
