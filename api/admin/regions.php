<?php
require_once __DIR__ . '/../../config.php';
requireLogin();
requireRole('admin');

header('Content-Type: application/json');

try {
    // Get regions with counts
    $stmt = $pdo->query("
        SELECT r.*, 
               (SELECT COUNT(*) FROM circuits c WHERE c.region_id = r.id) as circuit_count,
               (SELECT COUNT(*) FROM schools s JOIN circuits c ON s.circuit_id = c.id WHERE c.region_id = r.id) as school_count
        FROM regions r 
        ORDER BY r.name
    ");
    
    $regions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $regions]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
