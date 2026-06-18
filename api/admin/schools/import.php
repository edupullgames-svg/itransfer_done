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

$circuit_id = $_POST['circuit_id'] ?? '';
if (empty($circuit_id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Circuit is required']);
    exit;
}

try {
    $file = $_FILES['file']['tmp_name'];
    
    // Simple CSV parsing
    $handle = fopen($file, "r");
    $schools = [];
    
    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
        if (!empty($data[0])) {
            $schools[] = [
                'circuit_id' => $circuit_id,
                'name' => trim($data[0]),
                'type' => !empty($data[1]) ? trim($data[1]) : 'Primary'
            ];
        }
    }
    fclose($handle);
    
    if (empty($schools)) {
        throw new Exception("No valid data found in file");
    }
    
    $schoolService = new SchoolService($pdo);
    $schoolService->bulkImportSchools($schools);
    
    // Log activity
    $activityLogger = new ActivityLogger($pdo);
    $activityLogger->log(getCurrentUser()['id'], 'import_schools', "Imported " . count($schools) . " schools to circuit ID: $circuit_id");
    
    echo json_encode(['success' => true, 'count' => count($schools)]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
