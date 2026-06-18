<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/EscrowService.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = Auth::id();
$escrowService = new EscrowService($pdo);

// Check if user is premium
if (!$escrowService->isPremiumUser($userId)) {
    echo json_encode(['success' => false, 'message' => 'Premium subscription required to make offers']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$payeeId = (int)($data['payee_id'] ?? 0);
$amount = (float)($data['amount'] ?? 0);
$notes = trim($data['notes'] ?? '');
$deadline = $data['deadline'] ?? null;
$conversationId = $data['conversation_id'] ?? null;

if (!$payeeId || $amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid payee or amount']);
    exit;
}

if ($payeeId === $userId) {
    echo json_encode(['success' => false, 'message' => 'Cannot make offer to yourself']);
    exit;
}

$result = $escrowService->createOffer($userId, $payeeId, $amount, $notes, $deadline, $conversationId);
echo json_encode($result);
