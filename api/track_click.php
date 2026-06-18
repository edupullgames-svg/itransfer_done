<?php
/**
 * Track Ad Click API
 * Simple endpoint to track ad clicks
 * Updated to accept both GET, POST form data, and JSON body
 */

ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Cache-Control: no-cache');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    require_once __DIR__ . '/../config.php';
    
    $advertId = $_GET['id'] ?? $_GET['advert_id'] ?? $_POST['id'] ?? $_POST['advert_id'] ?? null;
    
    // Check JSON body if not found in GET/POST
    if (!$advertId) {
        $jsonInput = file_get_contents('php://input');
        if ($jsonInput) {
            $jsonData = json_decode($jsonInput, true);
            if ($jsonData) {
                $advertId = $jsonData['id'] ?? $jsonData['advert_id'] ?? null;
            }
        }
    }
    
    if ($advertId && (is_numeric($advertId) || preg_match('/^sys-/', $advertId))) {
        // Only update if it's a real database ID (numeric)
        if (is_numeric($advertId)) {
            $stmt = $pdo->prepare("UPDATE adverts SET clicks = COALESCE(clicks, 0) + 1 WHERE id = ?");
            $stmt->execute([$advertId]);
        }
        
        echo json_encode(['success' => true, 'tracked' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid ID']);
    }
} catch (Exception $e) {
    error_log("Track click error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    echo json_encode(['success' => false, 'error' => 'Server error']);
}
