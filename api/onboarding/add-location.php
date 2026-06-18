<?php
/**
 * API: Add new circuit or school during onboarding
 * Allows users to add locations not in the database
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

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $type = $data['type'] ?? ''; // 'circuit' or 'school'
    $name = trim($data['name'] ?? '');
    
    if (empty($type) || empty($name)) {
        echo json_encode(['success' => false, 'message' => 'Type and name are required']);
        exit;
    }
    
    if ($type === 'circuit') {
        $regionId = (int)($data['region_id'] ?? 0);
        if (!$regionId) {
            echo json_encode(['success' => false, 'message' => 'Region is required for circuit']);
            exit;
        }
        
        // Check if circuit already exists
        $stmt = $pdo->prepare("SELECT id FROM circuits WHERE LOWER(name) = LOWER(?) AND region_id = ?");
        $stmt->execute([$name, $regionId]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            echo json_encode([
                'success' => true, 
                'message' => 'Circuit already exists',
                'data' => ['id' => $existing['id'], 'name' => $name, 'region_id' => $regionId]
            ]);
            exit;
        }
        
        // Insert new circuit
        $stmt = $pdo->prepare("INSERT INTO circuits (name, region_id) VALUES (?, ?)");
        $stmt->execute([$name, $regionId]);
        $newId = $pdo->lastInsertId();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Circuit added successfully',
            'data' => ['id' => $newId, 'name' => $name, 'region_id' => $regionId]
        ]);
        
    } elseif ($type === 'school') {
        $circuitId = (int)($data['circuit_id'] ?? 0);
        $schoolType = $data['school_type'] ?? 'Combined';
        
        if (!$circuitId) {
            echo json_encode(['success' => false, 'message' => 'Circuit is required for school']);
            exit;
        }
        
        // Check if school already exists
        $stmt = $pdo->prepare("SELECT id FROM schools WHERE LOWER(name) = LOWER(?) AND circuit_id = ?");
        $stmt->execute([$name, $circuitId]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            echo json_encode([
                'success' => true, 
                'message' => 'School already exists',
                'data' => ['id' => $existing['id'], 'name' => $name, 'circuit_id' => $circuitId]
            ]);
            exit;
        }
        
        // Insert new school
        $stmt = $pdo->prepare("INSERT INTO schools (name, circuit_id, type) VALUES (?, ?, ?)");
        $stmt->execute([$name, $circuitId, $schoolType]);
        $newId = $pdo->lastInsertId();
        
        echo json_encode([
            'success' => true, 
            'message' => 'School added successfully',
            'data' => ['id' => $newId, 'name' => $name, 'circuit_id' => $circuitId, 'type' => $schoolType]
        ]);
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid type. Use "circuit" or "school"']);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
