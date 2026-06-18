<?php
// GET /api/campaigns/:id - Get campaign details with images
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

requireLogin();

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
               i.status as invoice_status,
               u.name as creator_name,
               u.email as creator_email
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

    // Parse images JSON if exists
    if (!empty($campaign['images'])) {
        $campaign['images'] = json_decode($campaign['images'], true);
    } else {
        $campaign['images'] = [$campaign['image_url']];
    }

    echo json_encode(['success' => true, 'campaign' => $campaign]);

} catch (Exception $e) {
    error_log("Campaign details error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
