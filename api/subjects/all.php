<?php
require_once __DIR__ . '/../../config.php';
header('Content-Type: application/json');

try {
    $stmt = $pdo->query("SELECT id, name, category FROM subjects ORDER BY name ASC");
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'data' => $subjects]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
