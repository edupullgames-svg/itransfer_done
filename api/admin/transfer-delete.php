<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AuditLogger.php';

header('Content-Type: application/json');

try {
    $auth = new Auth();
    if (!$auth->isAdmin()) {
        throw new Exception('Admin access required');
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $transferId = $input['id'] ?? null;
    
    if (!$transferId) {
        throw new Exception('Transfer ID is required');
    }
    
    // Get transfer details for audit log
    $stmt = $pdo->prepare("SELECT * FROM transfer_requests WHERE id = ?");
    $stmt->execute([$transferId]);
    $transfer = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$transfer) {
        throw new Exception('Transfer request not found');
    }
    
    // Delete transfer
    $stmt = $pdo->prepare("DELETE FROM transfer_requests WHERE id = ?");
    $stmt->execute([$transferId]);
    
    // Audit log
    $logger = new AuditLogger($pdo);
    $logger->log(
        Auth::id(),
        'DELETE_TRANSFER',
        "Deleted transfer request #{$transferId} for user #{$transfer['user_id']}"
    );
    
    echo json_encode([
        'success' => true,
        'message' => 'Transfer request deleted successfully'
    ]);
    
} catch (Exception $e) {
    error_log("[v0] Transfer deletion error: " . $e->getMessage());
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
