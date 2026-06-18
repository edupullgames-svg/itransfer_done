<?php
require_once __DIR__ . '/../../config.php';
requireLogin();

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $request_id = $data['request_id'] ?? null;
    
    if (!$request_id) {
        echo json_encode(['success' => false, 'message' => 'Request ID required']);
        exit;
    }
    
    $user = getCurrentUser();
    
    // Check if user owns the request or is admin
    $stmt = $pdo->prepare("SELECT user_id FROM transfer_requests WHERE id = ?");
    $stmt->execute([$request_id]);
    $transfer = $stmt->fetch();
    
    if (!$transfer) {
        echo json_encode(['success' => false, 'message' => 'Request not found']);
        exit;
    }
    
    if ($transfer['user_id'] != $user['id'] && $user['role'] !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    // Delete transfer request
    $stmt = $pdo->prepare("DELETE FROM transfer_requests WHERE id = ?");
    $stmt->execute([$request_id]);
    
    require_once __DIR__ . '/../../includes/Toast.php';
    Toast::show('Transfer request deleted successfully', 'success');
    
    echo json_encode(['success' => true, 'message' => 'Request deleted successfully']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
