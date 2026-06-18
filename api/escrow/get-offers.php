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

$type = $_GET['type'] ?? 'all'; // all, sent, received

$offers = $escrowService->getUserOffers($userId, $type);

echo json_encode([
    'success' => true,
    'offers' => $offers,
    'is_premium' => $escrowService->isPremiumUser($userId)
]);
