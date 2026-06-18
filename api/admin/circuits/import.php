<?php
require_once __DIR__ . '/../../config.php';
requireLogin();
requireRole('admin');

header('Content-Type: application/json');

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'File upload failed']);
    exit;
}

$region_id = $_POST['region_id'] ?? '';
if (empty($region_id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Region is required']);
    exit;
}

try {
    $file = $_FILES['file']['tmp_name'];
    
    // Simple CSV parsing
    $handle = fopen($file, "r");
    $circuits = [];
    
    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
        if (!empty($data[0])) {
            $circuits[] = [
                'region_id' => $region_id,
                'name' => trim($data[0])
            ];
        }
    }
    fclose($handle);
    
    if (empty($circuits)) {
        throw new Exception("No valid data found in file");
    }
    
    $schoolService = new SchoolService($pdo);
    $schoolService->bulkImportCircuits($circuits);
    
    // Log activity
    $activityLogger = new ActivityLogger($pdo);
    $activityLogger->log(getCurrentUser()['id'], 'import_circuits', "Imported " . count($circuits) . " circuits to region ID: $region_id");
    
    echo json_encode(['success' => true, 'count' => count($circuits)]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
