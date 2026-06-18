<?php
/**
 * Renew Advertisement API
 * Extends an existing advert with proper invoice generation
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/AdvertService.php';

header('Content-Type: application/json');

requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $advertId = $data['advert_id'] ?? null;
    $durationDays = $data['duration_days'] ?? null;
    
    if (!$advertId) {
        throw new Exception('Advert ID is required');
    }
    
    if (!$durationDays || $durationDays < 1) {
        throw new Exception('Valid duration is required');
    }
    
    $advertService = new AdvertService($pdo);
    $result = $advertService->renewCampaign($advertId, $currentUser['id'], $durationDays, true);
    
    if (!$result['success']) {
        throw new Exception($result['message'] ?? 'Failed to renew advert');
    }
    
    echo json_encode([
        'success' => true,
        'message' => "Advert renewed for {$durationDays} days",
        'invoice_number' => $result['invoice_number'],
        'amount' => $result['amount'],
        'new_start_date' => $result['new_start_date'],
        'new_end_date' => $result['new_end_date']
    ]);
    
} catch (Exception $e) {
    error_log("Renew advert error: " . $e->getMessage());
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
