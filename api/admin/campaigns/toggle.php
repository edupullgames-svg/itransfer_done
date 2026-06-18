<?php
/**
 * Admin Toggle Campaign Status API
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
    $action = $data['action'] ?? '';
    
    if (!$campaignId || !in_array($action, ['activate', 'deactivate'])) {
        throw new Exception('Invalid parameters');
    }
    
    $isActive = $action === 'activate' ? 1 : 0;
    
    $stmt = $pdo->prepare("UPDATE email_campaigns SET is_active = ? WHERE id = ?");
    $stmt->execute([$isActive, $campaignId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Campaign ' . ($isActive ? 'activated' : 'deactivated')
    ]);
    
} catch (Exception $e) {
    error_log("Toggle campaign error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
