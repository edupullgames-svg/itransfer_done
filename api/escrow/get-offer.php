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

$offerId = (int)($_GET['id'] ?? 0);

if (!$offerId) {
    echo json_encode(['success' => false, 'message' => 'Invalid offer ID']);
    exit;
}

$offer = $escrowService->getOfferDetails($offerId);

if (!$offer) {
    echo json_encode(['success' => false, 'message' => 'Offer not found']);
    exit;
}

// Check if user has access to this offer
if ($offer['payer_id'] != $userId && $offer['payee_id'] != $userId) {
    // Check if admin
    $user = Auth::user();
    if (!in_array($user['role'], ['admin', 'super_admin', 'sales_admin'])) {
        echo json_encode(['success' => false, 'message' => 'Access denied']);
        exit;
    }
}

echo json_encode([
    'success' => true,
    'offer' => $offer
]);
