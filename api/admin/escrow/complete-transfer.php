<?php
/**
 * Complete Transfer (Admin/Sales)
 * POST /api/admin/escrow/complete-transfer
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/EscrowService.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$user = Auth::user();
if (!$user || !in_array($user['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$offerId = $data['escrow_id'] ?? $data['offer_id'] ?? null;
$notes = $data['notes'] ?? '';

if (!$offerId) {
    echo json_encode(['success' => false, 'message' => 'Escrow ID is required']);
    exit;
}

try {
    $escrowService = new EscrowService($pdo);
    $result = $escrowService->completeTransfer($offerId, $user['id'], $notes);
    
    echo json_encode($result);
} catch (Exception $e) {
    error_log("Complete transfer error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
