<?php
/**
 * Admin Delete Payment API
 * Enhanced with proper authorization checks and audit logging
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
    
    // Check if payment exists and get details for logging
    $stmt = $pdo->prepare("
        SELECT p.*, u.name as user_name, u.email as user_email 
        FROM payments p 
        LEFT JOIN users u ON p.user_id = u.id 
        WHERE p.id = ?
    ");
    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch();
    
    if (!$payment) {
        echo json_encode(['success' => false, 'message' => 'Payment not found']);
        exit;
    }
    
    if ($payment['status'] === 'approved') {
        error_log("[v0] WARNING: Admin {$admin['name']} attempting to delete approved payment #{$paymentId}");
    }
    
    // Delete the payment
    $stmt = $pdo->prepare("DELETE FROM payments WHERE id = ?");
    $stmt->execute([$paymentId]);
    
    try {
        $logger = new ActivityLogger($pdo);
        $logger->log(
            $admin['id'], 
            'DELETE_PAYMENT', 
            "Deleted payment #{$paymentId} for user {$payment['user_name']} (ID: {$payment['user_id']}) - Amount: N$ {$payment['amount']} - Status: {$payment['status']}"
        );
    } catch (Exception $e) {
        error_log("[v0] Activity logging failed: " . $e->getMessage());
    }
    
    echo json_encode(['success' => true, 'message' => 'Payment deleted successfully']);
    
} catch (Exception $e) {
    error_log("[v0] Delete payment error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to delete payment: ' . $e->getMessage()]);
}
