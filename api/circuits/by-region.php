<?php
/**
 * Circuits API - Get circuits by region
 * Enhanced with proper response format for create_request.php
 */
require_once __DIR__ . '/../../config.php';
header('Content-Type: application/json');
header('Cache-Control: no-cache');

$regionId = $_GET['region_id'] ?? null;

if (!$regionId || !is_numeric($regionId)) {
    echo json_encode([
        'success' => false, 
        'data' => [],
        'circuits' => [],
        'message' => 'Valid region ID required'
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT id, name, region_id
        FROM circuits 
        WHERE region_id = ? 
        ORDER BY name ASC
    ");
    $stmt->execute([(int)$regionId]);
    $circuits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true, 
        'data' => $circuits,
        'circuits' => $circuits,
        'count' => count($circuits),
        'message' => count($circuits) > 0 ? 'Circuits loaded' : 'No circuits found for this region'
    ]);
} catch (PDOException $e) {
    error_log("Circuits by-region API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Database error loading circuits',
        'data' => [],
        'circuits' => []
    ]);
}
