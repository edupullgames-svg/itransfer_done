<?php
/**
 * Confirm Delivery/Transfer Complete API
 * Allows payer or payee to confirm they received the transfer/goods
 * This triggers the payout processing workflow
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/EscrowService.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$userId = Auth::id();
$data = json_decode(file_get_contents('php://input'), true);

$escrowId = (int)($data['offer_id'] ?? $data['escrow_id'] ?? 0);
$notes = trim($data['notes'] ?? $data['delivery_notes'] ?? '');

if (!$escrowId) {
    echo json_encode(['success' => false, 'message' => 'Escrow ID required']);
    exit;
}

$pdo = $GLOBALS['pdo'];

$stmt = $pdo->prepare("SELECT * FROM escrow_offers WHERE id = ?");
$stmt->execute([$escrowId]);
$escrow = $stmt->fetch();

if (!$escrow) {
    echo json_encode(['success' => false, 'message' => 'Escrow not found']);
    exit;
}

$isPayee = $escrow['payee_id'] == $userId;
$isPayer = $escrow['payer_id'] == $userId;

if (!$isPayee && !$isPayer) {
    echo json_encode(['success' => false, 'message' => 'You are not part of this escrow']);
    exit;
}

$allowedStatuses = ['payment_verified', 'payment_confirmed', 'documents_pending', 'documents_uploaded', 'transfer_in_progress'];
if (!in_array($escrow['status'], $allowedStatuses)) {
    echo json_encode(['success' => false, 'message' => 'Delivery cannot be confirmed at this stage. Current status: ' . $escrow['status']]);
    exit;
}

try {
    // Use EscrowService for proper workflow
    $escrowService = new EscrowService($pdo);
    $result = $escrowService->confirmDelivery($escrowId, $userId, $notes);
    
    echo json_encode($result);
    
} catch (Exception $e) {
    error_log("Confirm delivery error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to confirm delivery: ' . $e->getMessage()]);
}
