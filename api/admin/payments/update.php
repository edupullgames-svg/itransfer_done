<?php
/**
 * Admin Update Payment API
 * Enhanced with proper field mapping and status transitions
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/ActivityLogger.php';

header('Content-Type: application/json');

requireLogin();
$admin = requireAdminAccess();

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $paymentId = $data['payment_id'] ?? null;
    
    if (!$paymentId) {
        echo json_encode(['success' => false, 'message' => 'Payment ID required']);
        exit;
    }
    
    // Get current payment
    $stmt = $pdo->prepare("SELECT p.*, u.name as user_name, u.email as user_email FROM payments p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch();
    
    if (!$payment) {
        echo json_encode(['success' => false, 'message' => 'Payment not found']);
        exit;
    }
    
    $pdo->beginTransaction();
    
    $updates = [];
    $params = [];
    
    if (isset($data['amount'])) { 
        $updates[] = "amount = ?"; 
        $params[] = floatval($data['amount']); 
    }
    if (isset($data['plan_type'])) { 
        $updates[] = "plan_type = ?"; 
        $params[] = $data['plan_type']; 
    }
    if (isset($data['payment_method'])) { 
        $updates[] = "payment_method = ?"; 
        $params[] = $data['payment_method']; 
    }
    if (isset($data['transaction_reference'])) { 
        $updates[] = "transaction_reference = ?"; 
        $params[] = $data['transaction_reference']; 
    }
    if (isset($data['admin_notes'])) { 
        $updates[] = "admin_notes = ?"; 
        $params[] = $data['admin_notes']; 
    }
    
    $oldStatus = $payment['status'];
    $newStatus = $data['status'] ?? $oldStatus;
    $planType = $data['plan_type'] ?? $payment['plan_type'];
    
    if ($newStatus !== $oldStatus) {
        $updates[] = "status = ?";
        $params[] = $newStatus;
        
        // Handle status transitions
        if ($newStatus === 'approved' && $oldStatus !== 'approved') {
            $updates[] = "approved_at = NOW()";
            $updates[] = "approved_by = ?";
            $params[] = $admin['id'];
            
            $isPremium = in_array($planType, ['premium', 'ultimate']) ? 1 : 0;
            $premiumExpires = date('Y-m-d H:i:s', strtotime('+30 days'));
            
            // Update user subscription
            $stmt = $pdo->prepare("
                UPDATE users SET 
                    subscription_plan = ?,
                    selected_package = ?,
                    is_premium = ?,
                    premium_expires_at = ?,
                    payment_status = 'approved',
                    account_status = 'active',
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$planType, $planType, $isPremium, $premiumExpires, $payment['user_id']]);
            
            // Cancel existing and create new subscription
            $stmt = $pdo->prepare("UPDATE subscriptions SET status = 'cancelled' WHERE user_id = ? AND status = 'active'");
            $stmt->execute([$payment['user_id']]);
            
            $stmt = $pdo->prepare("
                INSERT INTO subscriptions (user_id, plan_type, plan, status, start_date, end_date, payment_id, created_at)
                VALUES (?, ?, ?, 'active', NOW(), ?, ?, NOW())
            ");
            $stmt->execute([$payment['user_id'], $planType, $planType, $premiumExpires, $paymentId]);
        } 
        elseif ($newStatus === 'refunded' && $oldStatus === 'approved') {
            // Downgrade user to free
            $stmt = $pdo->prepare("
                UPDATE users SET 
                    subscription_plan = 'free',
                    selected_package = 'free',
                    is_premium = 0,
                    premium_expires_at = NULL,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$payment['user_id']]);
            
            $stmt = $pdo->prepare("UPDATE subscriptions SET status = 'cancelled' WHERE user_id = ? AND status = 'active'");
            $stmt->execute([$payment['user_id']]);
        }
    }
    
    if (empty($updates)) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'No changes to update']);
        exit;
    }
    
    $updates[] = "updated_at = NOW()";
    $params[] = $paymentId;
    
    $sql = "UPDATE payments SET " . implode(', ', $updates) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    // Log activity
    $logger = new ActivityLogger($pdo);
    $logger->log($admin['id'], 'UPDATE_PAYMENT', "Updated payment #{$paymentId} for {$payment['user_name']} - Status: {$oldStatus} -> {$newStatus}");
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'Payment updated successfully']);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log("Update payment error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to update payment: ' . $e->getMessage()]);
}
