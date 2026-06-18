<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$bankDetails = $data['bank_details'] ?? '';

try {
    $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES ('invoice_bank_details', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $stmt->execute([$bankDetails]);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
