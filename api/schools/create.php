<?php
/**
 * API to create a new school (for onboarding when school not in list)
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check()) {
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
    $circuitId = (int)($data['circuit_id'] ?? 0);
    $type = $data['type'] ?? 'Combined';
    
    if (empty($name) || $circuitId <= 0) {
        echo json_encode(['success' => false, 'error' => 'School name and circuit are required']);
        exit;
    }
    
    // Check if school already exists in this circuit
    $stmt = $pdo->prepare("SELECT id FROM schools WHERE name = ? AND circuit_id = ?");
    $stmt->execute([$name, $circuitId]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        echo json_encode(['success' => true, 'school_id' => $existing['id'], 'message' => 'School already exists']);
        exit;
    }
    
    // Create new school
    $stmt = $pdo->prepare("INSERT INTO schools (name, circuit_id, type, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->execute([$name, $circuitId, $type]);
    $schoolId = $pdo->lastInsertId();
    
    echo json_encode([
        'success' => true, 
        'school_id' => $schoolId,
        'message' => 'School created successfully'
    ]);
    
} catch (PDOException $e) {
    error_log("Create school error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
