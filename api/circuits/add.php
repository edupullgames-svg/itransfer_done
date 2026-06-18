<?php
/**
 * Add new circuit API
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$name = trim($data['name'] ?? '');
$regionId = (int)($data['region_id'] ?? 0);

if (empty($name) || $regionId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Circuit name and region are required']);
    exit;
}

try {
    // Check if circuit already exists in this region
    $stmt = $pdo->prepare("SELECT id FROM circuits WHERE name = ? AND region_id = ?");
    $stmt->execute([$name, $regionId]);
    
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Circuit already exists in this region']);
        exit;
    }
    
    // Insert new circuit
    $stmt = $pdo->prepare("INSERT INTO circuits (name, region_id, created_at) VALUES (?, ?, NOW())");
    $stmt->execute([$name, $regionId]);
    
    $circuitId = $pdo->lastInsertId();
    
    echo json_encode([
        'success' => true,
        'message' => 'Circuit added successfully',
        'circuit' => [
            'id' => $circuitId,
            'name' => $name,
            'region_id' => $regionId
        ]
    ]);
} catch (PDOException $e) {
    error_log("Add circuit error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
