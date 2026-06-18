<?php
/**
 * Locations Filter API
 * Returns regions, circuits, and schools for dashboard filters
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

try {
    // Get all regions
    $regionsStmt = $pdo->query("SELECT id, name FROM regions ORDER BY name ASC");
    $regions = $regionsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all circuits with their regions
    $circuitsStmt = $pdo->query("
        SELECT c.id, c.name, c.region_id, r.name as region_name 
        FROM circuits c 
        LEFT JOIN regions r ON c.region_id = r.id 
        ORDER BY c.name ASC
    ");
    $circuits = $circuitsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all schools with their circuits and regions
    $schoolsStmt = $pdo->query("
        SELECT s.id, s.name, s.circuit_id, c.name as circuit_name, c.region_id, r.name as region_name 
        FROM schools s 
        LEFT JOIN circuits c ON s.circuit_id = c.id 
        LEFT JOIN regions r ON c.region_id = r.id 
        ORDER BY s.name ASC
    ");
    $schools = $schoolsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'regions' => $regions,
            'circuits' => $circuits,
            'schools' => $schools
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
    error_log("Locations API error: " . $e->getMessage());
}
