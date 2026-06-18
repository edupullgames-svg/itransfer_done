<?php
/**
 * Schools API - Get schools by circuit
 * Enhanced with proper response format
 */
require_once __DIR__ . '/../../config.php';
header('Content-Type: application/json');
header('Cache-Control: no-cache');

$circuitId = $_GET['circuit_id'] ?? null;

if (!$circuitId || !is_numeric($circuitId)) {
    echo json_encode([
        'success' => false, 
        'data' => [],
        'schools' => [],
        'message' => 'Valid circuit ID required'
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT s.id, s.name, s.type,
               c.name as circuit_name,
               c.region_id,
               r.name as region_name
        FROM schools s
        LEFT JOIN circuits c ON s.circuit_id = c.id
        LEFT JOIN regions r ON c.region_id = r.id
        WHERE s.circuit_id = ? 
        ORDER BY s.name ASC
    ");
    $stmt->execute([(int)$circuitId]);
    $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true, 
        'data' => $schools,
        'schools' => $schools,
        'count' => count($schools),
        'message' => count($schools) > 0 ? 'Schools loaded' : 'No schools found in this circuit'
    ]);
} catch (PDOException $e) {
    error_log("Schools by-circuit API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Database error loading schools',
        'data' => [],
        'schools' => []
    ]);
}
