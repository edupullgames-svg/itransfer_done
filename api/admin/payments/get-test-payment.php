<?php
/**
 * Get Test Payment for Diagnostics
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

requireLogin();
requireAdminAccess();

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("SELECT id, user_id, amount, status FROM payments WHERE status = 'pending' ORDER BY created_at DESC LIMIT 1");
    $payment = $stmt->fetch();
    
    if ($payment) {
        echo json_encode([
            'success' => true,
            'payment_id' => $payment['id'],
            'user_id' => $payment['user_id'],
            'amount' => $payment['amount'],
            'status' => $payment['status']
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'No pending payments found'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
