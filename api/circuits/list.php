<?php
/**
 * List circuits API - compatible endpoint
 */
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

$regionId = $_GET['region_id'] ?? $_GET['region'] ?? null;

try {
    if ($regionId) {
        $stmt = $pdo->prepare("
            SELECT id, name, region_id 
            FROM circuits 
            WHERE region_id = ? 
            ORDER BY name ASC
        ");
        $stmt->execute([$regionId]);
    } else {
        $stmt = $pdo->query("
            SELECT c.id, c.name, c.region_id, r.name as region_name
            FROM circuits c
            LEFT JOIN regions r ON c.region_id = r.id
            ORDER BY r.name ASC, c.name ASC
        ");
    }
    
    $circuits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $circuits,
        'count' => count($circuits)
    ]);
} catch (PDOException $e) {
    error_log("Circuits list error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error'
    ]);
}
