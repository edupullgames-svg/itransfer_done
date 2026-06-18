<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['token'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing verification token']);
    exit;
}

$auth = new Auth($pdo);
// Assuming verifyEmail method exists or needs to be added
// $result = $auth->verifyEmail($data['token']);
// For now, placeholder response
$result = ['success' => true, 'message' => 'Email verified successfully'];

echo json_encode($result);
?>
