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

$id = $_POST['id'] ?? '';
$name = $_POST['name'] ?? '';

if (empty($id) || empty($name)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID and name are required']);
    exit;
}

try {
    $schoolService = new SchoolService($pdo);
    $schoolService->updateRegion($id, $name);
    
    // Log activity
    $activityLogger = new ActivityLogger($pdo);
    $activityLogger->log(getCurrentUser()['id'], 'update_region', "Updated region ID: $id to $name");
    
    echo json_encode(['success' => true, 'message' => 'Region updated successfully']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
