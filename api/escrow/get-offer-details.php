<?php
/**
 * Get Offer Details with Documents
 * GET /api/escrow/get-offer-details?id=X
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/EscrowService.php';

header('Content-Type: application/json');

$user = Auth::user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$offerId = $_GET['id'] ?? null;
if (!$offerId) {
    echo json_encode(['success' => false, 'message' => 'Offer ID is required']);
    exit;
}

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    
    $escrowService = new EscrowService($pdo);
    $offer = $escrowService->getOfferDetails($offerId);
    
    if (!$offer) {
        echo json_encode(['success' => false, 'message' => 'Offer not found']);
        exit;
    }
    
    // Check if user is part of this offer or is admin
    $isAdmin = in_array($user['role'], ['admin', 'super_admin', 'sales_admin']);
    if (!$isAdmin && $offer['payer_id'] != $user['id'] && $offer['payee_id'] != $user['id']) {
        echo json_encode(['success' => false, 'message' => 'Access denied']);
        exit;
    }
    
    // Get documents
    $documents = $escrowService->getOfferDocuments($offerId);
    
    // Get bank details for display
    $bankDetails = $escrowService->getBankDetails();
    
    echo json_encode([
        'success' => true,
        'data' => [
            'offer' => $offer,
            'documents' => $documents,
            'bank_details' => $bankDetails,
            'is_payer' => ($offer['payer_id'] == $user['id']),
            'is_payee' => ($offer['payee_id'] == $user['id']),
            'user_has_uploaded_doc' => !empty(array_filter($documents, fn($d) => $d['user_id'] == $user['id']))
        ]
    ]);
} catch (Exception $e) {
    error_log("Get offer details error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
