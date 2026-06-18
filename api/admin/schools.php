<?php
require_once __DIR__ . '/../../config.php';
requireLogin();
requireRole('admin');

header('Content-Type: application/json');

$region_id = $_GET['region_id'] ?? null;
$circuit_id = $_GET['circuit_id'] ?? null;

try {
    $sql = "
        SELECT s.*, c.name as circuit_name, r.name as region_name, c.region_id
        FROM schools s 
        JOIN circuits c ON s.circuit_id = c.id 
        JOIN regions r ON c.region_id = r.id 
    ";
    
    $params = [];
    $conditions = [];
    
    if ($region_id) {
        $conditions[] = "c.region_id = :region_id";
        $params['region_id'] = $region_id;
    }
    
    if ($circuit_id) {
        $conditions[] = "s.circuit_id = :circuit_id";
        $params['circuit_id'] = $circuit_id;
    }
    
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }
    
    $sql .= " ORDER BY r.name, c.name, s.name LIMIT 500"; // Limit to prevent overload
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $schools]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
