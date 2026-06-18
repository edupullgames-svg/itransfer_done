<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $name = trim($data['name'] ?? '');
    $region_id = (int)($data['region_id'] ?? 0);
    
    if (empty($name) || $region_id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Circuit name and region are required']);
        exit;
    }
    
    // Check if circuit already exists
    $stmt = $pdo->prepare("SELECT id FROM circuits WHERE name = ? AND region_id = ?");
    $stmt->execute([$name, $region_id]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        echo json_encode(['success' => true, 'circuit_id' => $existing['id'], 'message' => 'Circuit already exists']);
        exit;
    }
    
    // Insert new circuit
    $stmt = $pdo->prepare("INSERT INTO circuits (name, region_id, created_at) VALUES (?, ?, NOW())");
    $stmt->execute([$name, $region_id]);
    $circuit_id = $pdo->lastInsertId();
    
    echo json_encode([
        'success' => true, 
        'circuit_id' => $circuit_id,
        'message' => 'Circuit created successfully'
    ]);
} catch (PDOException $e) {
    error_log("Create circuit error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
