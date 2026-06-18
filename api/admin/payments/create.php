<?php
/**
 * Admin Create Payment API
 * Enhanced with proper validation and transaction reference
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/ActivityLogger.php';

header('Content-Type: application/json');

requireLogin();
$admin = requireAdminAccess();

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $testMode = $data['test_mode'] ?? false;
    $userEmail = trim($data['user_email'] ?? '');
    $amount = floatval($data['amount'] ?? 0);
    $planId = intval($data['plan_id'] ?? 0);
    $planType = $data['plan_type'] ?? 'standard';
    $paymentMethod = $data['payment_method'] ?? 'Bank Transfer';
    $status = $data['status'] ?? 'pending';
    $transactionReference = trim($data['transaction_reference'] ?? '');
    $adminNotes = trim($data['admin_notes'] ?? '');
    
    if ($testMode) {
        $userEmail = $admin['email'];
        if (empty($transactionReference)) {
            $transactionReference = 'TEST-' . time();
        }
        $adminNotes = 'TEST PAYMENT - Created via monitoring tool for approval testing';
    }
    
    if (empty($userEmail) || $amount <= 0) {
        echo json_encode(['success' => false, 'message' => 'User email and valid amount are required']);
        exit;
    }
    
    // Find user
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ?");
    $stmt->execute([$userEmail]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found with that email']);
        exit;
    }
    
    if ($planId > 0) {
        $stmt = $pdo->prepare("SELECT name, price FROM plans WHERE id = ?");
        $stmt->execute([$planId]);
        $plan = $stmt->fetch();
        if ($plan) {
            $planType = strtolower($plan['name']);
            if ($amount == 0) {
                $amount = $plan['price'];
            }
        }
    }
    
    // Generate transaction reference if not provided
    if (empty($transactionReference)) {
        $transactionReference = 'ITRANS-' . $user['id'] . '-' . time();
    }
    
    $pdo->beginTransaction();
    
    if ($planId > 0) {
        $stmt = $pdo->prepare("
            INSERT INTO payments (
                user_id, amount, plan_id, plan_type, payment_type, payment_method, 
                status, transaction_reference, admin_notes, created_at, updated_at
            )
            VALUES (?, ?, ?, ?, 'subscription', ?, ?, ?, ?, NOW(), NOW())
        ");
        $stmt->execute([
            $user['id'], 
            $amount,
            $planId,
            $planType, 
            $paymentMethod, 
            $status, 
            $transactionReference, 
            $adminNotes
        ]);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO payments (
                user_id, amount, plan_type, payment_type, payment_method, 
                status, transaction_reference, admin_notes, created_at, updated_at
            )
            VALUES (?, ?, ?, 'subscription', ?, ?, ?, ?, NOW(), NOW())
        ");
        $stmt->execute([
            $user['id'], 
            $amount, 
            $planType, 
            $paymentMethod, 
            $status, 
            $transactionReference, 
            $adminNotes
        ]);
    }
    
    $paymentId = $pdo->lastInsertId();
    
    // If status is approved, update user subscription
    if ($status === 'approved') {
        $isPremium = in_array($planType, ['premium', 'ultimate']) ? 1 : 0;
        $premiumExpires = date('Y-m-d H:i:s', strtotime('+30 days'));
        
        $stmt = $pdo->prepare("
            UPDATE payments SET approved_at = NOW(), approved_by = ? WHERE id = ?
        ");
        $stmt->execute([$admin['id'], $paymentId]);
        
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
        $stmt->execute([$planType, $planType, $isPremium, $premiumExpires, $user['id']]);
        
        // Cancel existing subscriptions
        $stmt = $pdo->prepare("UPDATE subscriptions SET status = 'cancelled' WHERE user_id = ? AND status = 'active'");
        $stmt->execute([$user['id']]);
        
        // Create new subscription
        $stmt = $pdo->prepare("
            INSERT INTO subscriptions (user_id, plan_type, plan, status, start_date, end_date, payment_id, created_at)
            VALUES (?, ?, ?, 'active', NOW(), ?, ?, NOW())
        ");
        $stmt->execute([$user['id'], $planType, $planType, $premiumExpires, $paymentId]);
    }
    
    // Log activity
    $logger = new ActivityLogger($pdo);
    $logger->log($admin['id'], 'CREATE_PAYMENT', "Created payment #{$paymentId} for user {$user['name']} ({$userEmail}) - Amount: N$ {$amount}, Plan: {$planType}, Status: {$status}");
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Payment created successfully',
        'payment_id' => $paymentId
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log("Create payment error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to create payment: ' . $e->getMessage()]);
}
