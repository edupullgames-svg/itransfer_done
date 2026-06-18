<?php
require_once __DIR__ . '/../../config.php';
requireLogin();

header('Content-Type: application/json');

try {
    $query = $_GET['q'] ?? '';
    $regionId = $_GET['region_id'] ?? null;
    
    if (empty($query) && empty($regionId)) {
        echo json_encode(['success' => true, 'data' => []]);
        exit;
    }
    
    $sql = "
        SELECT c.id, c.name, r.name as region_name, r.id as region_id
        FROM circuits c
        JOIN regions r ON c.region_id = r.id
        WHERE 1=1
    ";
    
    $params = [];
    
    if (!empty($query)) {
        $sql .= " AND (c.name LIKE CONCAT('%', ?, '%') OR r.name LIKE CONCAT('%', ?, '%'))";
        $params[] = $query;
        $params[] = $query;
    }
    
    if (!empty($regionId)) {
        $sql .= " AND c.region_id = ?";
        $params[] = $regionId;
    }
    
    $sql .= " ORDER BY c.name ASC LIMIT 20";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $circuits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $circuits]);
} catch (PDOException $e) {
    error_log("Circuit search error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
