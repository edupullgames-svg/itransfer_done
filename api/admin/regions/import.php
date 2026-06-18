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

try {
    $file = $_FILES['file']['tmp_name'];
    
    // Simple CSV parsing for now (can be enhanced for real Excel parsing with libraries)
    // Assuming CSV format: Name
    $handle = fopen($file, "r");
    $regions = [];
    
    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
        if (!empty($data[0])) {
            $regions[] = ['name' => trim($data[0])];
        }
    }
    fclose($handle);
    
    if (empty($regions)) {
        throw new Exception("No valid data found in file");
    }
    
    $schoolService = new SchoolService($pdo);
    $schoolService->bulkImportRegions($regions);
    
    // Log activity
    $activityLogger = new ActivityLogger($pdo);
    $activityLogger->log(getCurrentUser()['id'], 'import_regions', "Imported " . count($regions) . " regions");
    
    echo json_encode(['success' => true, 'count' => count($regions)]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
