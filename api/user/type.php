<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user = getCurrentUser();
echo json_encode(['success' => true, 'role' => $user['role']]);
?>
