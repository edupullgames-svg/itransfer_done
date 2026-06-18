<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

try {
    $adminUser = requireAdminAccess();
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $userId = $data['user_id'] ?? null;
    $currentSchoolId = $data['current_school_id'] ?? null;
    $preferredRegions = $data['preferred_regions'] ?? null;
    $reason = $data['reason'] ?? null;
    
    if (!$userId || !$currentSchoolId) {
        throw new Exception('Missing required fields');
    }
    
    $stmt = $pdo->prepare("
        INSERT INTO transfer_requests 
        (user_id, current_school_id, preferred_regions, reason, status, created_by_admin, created_at)
        VALUES (?, ?, ?, ?, 'approved', ?, NOW())
    ");
    
    $stmt->execute([
        $userId,
        $currentSchoolId,
        $preferredRegions,
        $reason,
        $adminUser['id']
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Transfer request created successfully and automatically approved',
        'transfer_id' => $pdo->lastInsertId()
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
