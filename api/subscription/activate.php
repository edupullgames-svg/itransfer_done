<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/SubscriptionService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (!isset($data['plan'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Plan is required']);
    exit;
}

$service = new SubscriptionService($pdo);
$result = $service->activate($_SESSION['user_id'], $data['plan']);

echo json_encode($result);
?>
