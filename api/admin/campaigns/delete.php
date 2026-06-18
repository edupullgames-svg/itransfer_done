<?php
/**
 * Admin Delete Campaign API
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

requireLogin();
$currentUser = requireAdminAccess();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $campaignId = $data['campaign_id'] ?? null;
    
    if (!$campaignId) {
        throw new Exception('Campaign ID is required');
    }
    
    // Delete related queue items first
    $stmt = $pdo->prepare("DELETE FROM email_queue WHERE campaign_id = ?");
    $stmt->execute([$campaignId]);
    
    // Delete campaign
    $stmt = $pdo->prepare("DELETE FROM email_campaigns WHERE id = ?");
    $stmt->execute([$campaignId]);
    
    echo json_encode(['success' => true, 'message' => 'Campaign deleted']);
    
} catch (Exception $e) {
    error_log("Delete campaign error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
