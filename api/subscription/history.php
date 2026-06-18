<?php
/**
 * Get user's payment history
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if (!Auth::check()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$userId = Auth::user()['id'];

try {
    $stmt = $pdo->prepare("
        SELECT id, amount, payment_type, plan_type, payment_method, status, created_at, approved_at
        FROM payments
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT 20
    ");
    $stmt->execute([$userId]);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $payments
    ]);
    
} catch (PDOException $e) {
    error_log("Payment history error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load payment history']);
}
