<?php
/**
 * Delete Email Campaign
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$campaignId = $data['campaign_id'] ?? null;

if (!$campaignId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Campaign ID is required']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Check if campaign exists
    $stmt = $pdo->prepare("SELECT status FROM email_campaigns WHERE id = ?");
    $stmt->execute([$campaignId]);
    $campaign = $stmt->fetch();
    
    if (!$campaign) {
        throw new Exception('Campaign not found');
    }
    
    if ($campaign['status'] === 'sent') {
        throw new Exception('Cannot delete sent campaigns');
    }
    
    // Delete recipients (will cascade if FK exists)
    $stmt = $pdo->prepare("DELETE FROM email_recipients WHERE campaign_id = ?");
    $stmt->execute([$campaignId]);
    
    // Delete campaign
    $stmt = $pdo->prepare("DELETE FROM email_campaigns WHERE id = ?");
    $stmt->execute([$campaignId]);
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'Campaign deleted successfully']);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Campaign delete error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
