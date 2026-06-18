<?php
/**
 * API: Get circuits by region
 * Endpoint: /api/locations/circuits?region_id=XX
 * Returns: {success: true, data: [{id, circuit_name}]}
 */
require_once __DIR__ . '/../../config.php';
header('Content-Type: application/json');
header('Cache-Control: no-cache');

$regionId = $_GET['region_id'] ?? null;

if (!$regionId || !is_numeric($regionId)) {
    echo json_encode([
        'success' => false, 
        'data' => [], 
        'message' => 'Region ID required'
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT id, name as circuit_name 
        FROM circuits 
        WHERE region_id = ? 
        ORDER BY name ASC
    ");
    $stmt->execute([(int)$regionId]);
    $circuits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true, 
        'data' => $circuits,
        'circuits' => $circuits, // Alias for compatibility
        'count' => count($circuits),
        'message' => count($circuits) > 0 ? 'Circuits loaded' : 'No circuits found for this region'
    ]);
} catch (PDOException $e) {
    error_log("Locations/Circuits API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Database error loading circuits',
        'data' => []
    ]);
}
