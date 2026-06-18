<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$campaignId = $_GET['id'] ?? null;

if (!$campaignId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Campaign ID required']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT a.*, 
               i.invoice_number, 
               i.amount,
               u.name as created_by_name
        FROM adverts a 
        LEFT JOIN invoices i ON a.id = i.advert_id 
        LEFT JOIN users u ON a.created_by = u.id 
        WHERE a.id = ?
    ");
    $stmt->execute([$campaignId]);
    $campaign = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$campaign) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Campaign not found']);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'campaign' => $campaign
    ]);

} catch (Exception $e) {
    error_log("Get campaign error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to load campaign']);
}
