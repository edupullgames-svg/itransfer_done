<?php
require_once __DIR__ . '/../../config.php';
requireLogin();

header('Content-Type: application/json');

try {
    $query = $_GET['q'] ?? '';
    $circuit_id = $_GET['circuit_id'] ?? null;
    
    if (empty($query) && empty($circuit_id)) {
        echo json_encode(['success' => true, 'data' => []]);
        exit;
    }
    
    $sql = "
        SELECT s.id, s.name, s.type, c.name as circuit_name, r.name as region_name
        FROM schools s
        JOIN circuits c ON s.circuit_id = c.id
        JOIN regions r ON c.region_id = r.id
        WHERE 1=1
    ";
    
    $params = [];
    if (!empty($query)) {
        $sql .= " AND s.name LIKE CONCAT('%', ?, '%')";
        $params[] = $query;
    }
    if (!empty($circuit_id)) {
        $sql .= " AND s.circuit_id = ?";
        $params[] = $circuit_id;
    }
    
    $sql .= " ORDER BY s.name ASC LIMIT 20";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $schools]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
