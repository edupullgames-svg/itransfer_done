<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdvertService.php';

header('Content-Type: application/json');

requireLogin();
$user = Auth::user();

$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['id']) || empty($data['duration_days'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

try {
    $advertService = new AdvertService($pdo);
    $result = $advertService->renewCampaign($data['id'], $user['id'], $data['duration_days']);
    
    echo json_encode($result);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
