<?php
/**
 * Reject Payment API
 * Rejects subscription payment with reason
 * Made more robust to handle missing columns gracefully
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
$reason = trim($_POST['reason'] ?? '');

if (!$paymentId || empty($reason)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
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
    
    $columnsStmt = $pdo->query("SHOW COLUMNS FROM payments");
    $existingColumns = array_column($columnsStmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
    
    $updateFields = ["status = 'rejected'", "updated_at = NOW()"];
    $params = [];
    
    // Always set admin_notes
    $updateFields[] = "admin_notes = ?";
    $params[] = $reason;
    
    // Add approved_by if exists (stores who processed it)
    if (in_array('approved_by', $existingColumns)) {
        $updateFields[] = "approved_by = ?";
        $params[] = Auth::user()['id'];
    }
    
    // Add rejection-specific columns if they exist
    if (in_array('rejected_at', $existingColumns)) {
        $updateFields[] = "rejected_at = NOW()";
    }
    
    if (in_array('rejected_by', $existingColumns)) {
        $updateFields[] = "rejected_by = ?";
        $params[] = Auth::user()['id'];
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
    
    // Update subscription to rejected
    $stmt = $pdo->prepare("
        UPDATE subscriptions 
        SET status = 'rejected',
            updated_at = NOW()
        WHERE user_id = ?
    ");
    $stmt->execute([$payment['user_id']]);
    
    // Send notification to user
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type, created_at)
            VALUES (?, ?, ?, 'payment', NOW())
        ");
        $stmt->execute([
            $payment['user_id'],
            'Payment Rejected',
            "Your payment submission has been rejected. Reason: {$reason}. Please upload a new proof of payment."
        ]);
    } catch (Exception $e) {
        // Non-critical - log and continue
        error_log("Notification insert error: " . $e->getMessage());
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Payment rejected successfully'
    ]);
    
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Reject payment error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to reject payment: ' . $e->getMessage()]);
}
