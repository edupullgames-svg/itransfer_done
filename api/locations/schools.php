<?php
/**
 * API: Get schools by circuit
 * Endpoint: /api/locations/schools?circuit_id=XX
 * Returns: {success: true, data: [{id, name, type}]}
 */
require_once __DIR__ . '/../../config.php';
header('Content-Type: application/json');
header('Cache-Control: no-cache');

$circuitId = $_GET['circuit_id'] ?? null;
$regionId = $_GET['region_id'] ?? null;

// If neither provided, return error
if (!$circuitId && !$regionId) {
    echo json_encode([
        'success' => false, 
        'data' => [], 
        'schools' => [],
        'message' => 'Circuit ID or Region ID required'
    ]);
    exit;
}

try {
    $schools = [];
    
    if ($circuitId && is_numeric($circuitId)) {
        // Get schools by circuit
        $stmt = $pdo->prepare("
            SELECT s.id, s.name, s.type,
                   c.name as circuit_name,
                   r.name as region_name
            FROM schools s
            LEFT JOIN circuits c ON s.circuit_id = c.id
            LEFT JOIN regions r ON c.region_id = r.id
            WHERE s.circuit_id = ? 
            ORDER BY s.name ASC
        ");
        $stmt->execute([(int)$circuitId]);
        $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($regionId && is_numeric($regionId)) {
        // Get all schools in region (across all circuits)
        $stmt = $pdo->prepare("
            SELECT s.id, s.name, s.type,
                   c.name as circuit_name,
                   r.name as region_name
            FROM schools s
            JOIN circuits c ON s.circuit_id = c.id
            JOIN regions r ON c.region_id = r.id
            WHERE c.region_id = ? 
            ORDER BY c.name ASC, s.name ASC
        ");
        $stmt->execute([(int)$regionId]);
        $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    echo json_encode([
        'success' => true, 
        'data' => $schools,
        'schools' => $schools, // Alias for compatibility
        'count' => count($schools),
        'message' => count($schools) > 0 ? 'Schools loaded' : 'No schools found'
    ]);
} catch (PDOException $e) {
    error_log("Locations/Schools API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Database error loading schools',
        'data' => [],
        'schools' => []
    ]);
}
