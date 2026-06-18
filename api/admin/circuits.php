<?php
require_once __DIR__ . '/../../config.php';
requireLogin();
requireRole('admin');

header('Content-Type: application/json');

$region_id = $_GET['region_id'] ?? null;

try {
    $sql = "
        SELECT c.*, r.name as region_name,
               (SELECT COUNT(*) FROM schools s WHERE s.circuit_id = c.id) as school_count
        FROM circuits c 
        JOIN regions r ON c.region_id = r.id 
    ";
    
    if ($region_id) {
        $sql .= " WHERE c.region_id = :region_id";
    }
    
    $sql .= " ORDER BY r.name, c.name";
    
    $stmt = $pdo->prepare($sql);
    
    if ($region_id) {
        $stmt->execute(['region_id' => $region_id]);
    } else {
        $stmt->execute();
    }
    
    $circuits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $circuits]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
