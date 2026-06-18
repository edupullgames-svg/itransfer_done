<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

requireLogin();
$adminUser = requireAdminAccess();
Auth::requireFinancialAccess();

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['payment_id'])) {
    echo json_encode(['success' => false, 'message' => 'Payment ID required']);
    exit;
}

$paymentId = (int)$input['payment_id'];
$notes = $input['notes'] ?? '';
$adminId = $adminUser['id'];

try {
    $stmt = $pdo->prepare("
        UPDATE payments 
        SET last_followed_up_at = NOW(),
            followed_up_by = ?,
            follow_up_notes = ?
        WHERE id = ?
    ");
    
    $stmt->execute([$adminId, $notes, $paymentId]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Payment marked as followed up',
            'followed_up_at' => date('Y-m-d H:i:s'),
            'followed_up_by' => $adminUser['name']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Payment not found']);
    }
    
} catch (PDOException $e) {
    error_log("Follow-up update error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
