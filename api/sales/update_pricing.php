<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

// 1. Auth Check
requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// 2. Input Handling
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON data']);
    exit;
}

// 3. Allowed Keys
$allowedKeys = [
    'ad_price_7_days',
    'ad_price_14_days',
    'ad_price_30_days',
    'ad_price_180_days',
    'ad_price_240_days',
    'ad_price_365_days'
];

try {
    $pdo->beginTransaction();

    $sql = "INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) 
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)";
    $stmt = $pdo->prepare($sql);

    foreach ($allowedKeys as $key) {
        if (isset($data[$key])) {
            $value = (float)$data[$key]; // Ensure numeric
            $stmt->execute([$key, $value]);
        }
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Pricing updated successfully']);

} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
