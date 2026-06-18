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

if (!$offerId) {
    echo json_encode(['success' => false, 'message' => 'Invalid offer']);
    exit;
}

$result = $escrowService->confirmTransferComplete($offerId, $userId);
echo json_encode($result);
