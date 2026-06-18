<?php
require_once __DIR__ . '/../../config.php';
requireLogin();
requireRole('admin');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$name = $_POST['name'] ?? '';
$region_id = $_POST['region_id'] ?? '';

if (empty($name) || empty($region_id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Name and Region are required']);
    exit;
}

try {
    $schoolService = new SchoolService($pdo);
    $schoolService->createCircuit($region_id, $name);
    
    // Log activity
    $activityLogger = new ActivityLogger($pdo);
    $activityLogger->log(getCurrentUser()['id'], 'create_circuit', "Created circuit: $name");
    
    echo json_encode(['success' => true, 'message' => 'Circuit created successfully']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
