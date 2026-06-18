<?php
/**
 * Regions List API
 * Returns all regions for dropdowns
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../../config.php';

try {
    $stmt = $pdo->query("SELECT id, name FROM regions ORDER BY name ASC");
    $regions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $regions
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error',
        'data' => []
    ]);
}
