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

$data = json_decode(file_get_contents('php://input'), true);

$offerId = (int)($data['offer_id'] ?? 0);
$action = $data['action'] ?? '';
$reason = $data['reason'] ?? '';

if (!$offerId || !in_array($action, ['accept', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

if ($action === 'accept') {
    $result = $escrowService->acceptOffer($offerId, $userId);
} else {
    $result = $escrowService->rejectOffer($offerId, $userId, $reason);
}

echo json_encode($result);
