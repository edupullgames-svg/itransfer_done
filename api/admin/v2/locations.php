<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/functions.php';

header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$conn = get_db_connection();

try {
    $type = $_GET['type'] ?? 'regions';
    
    switch ($type) {
        case 'regions':
            // Fetch all regions
            $stmt = $conn->prepare("SELECT id, name FROM regions ORDER BY name ASC");
            $stmt->execute();
            $regions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'data' => $regions
            ]);
            break;
            
        case 'circuits':
            // Fetch circuits for a specific region
            $region_id = $_GET['region_id'] ?? null;
            
            if ($region_id) {
                $stmt = $conn->prepare("SELECT id, name, region_id FROM circuits WHERE region_id = ? ORDER BY name ASC");
                $stmt->execute([$region_id]);
            } else {
                $stmt = $conn->prepare("SELECT id, name, region_id FROM circuits ORDER BY name ASC");
                $stmt->execute();
            }
            
            $circuits = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'data' => $circuits
            ]);
            break;
            
        case 'schools':
            // Fetch schools for a specific circuit
            $circuit_id = $_GET['circuit_id'] ?? null;
            
            if ($circuit_id) {
                $stmt = $conn->prepare("SELECT id, name, circuit_id FROM schools WHERE circuit_id = ? ORDER BY name ASC");
                $stmt->execute([$circuit_id]);
            } else {
                $stmt = $conn->prepare("SELECT id, name, circuit_id FROM schools ORDER BY name ASC");
                $stmt->execute();
            }
            
            $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'data' => $schools
            ]);
            break;
            
        default:
            throw new Exception('Invalid type parameter');
    }
    
} catch (Exception $e) {
    error_log("Locations API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch location data: ' . $e->getMessage()
    ]);
}
?>
