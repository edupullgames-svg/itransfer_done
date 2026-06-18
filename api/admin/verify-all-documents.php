<?php
/**
 * API: Verify all user documents and enable transfer posting
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$userId = $input['user_id'] ?? null;

if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'User ID required']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    $adminId = Auth::id();
    
    // Verify all documents for this user
    $stmt = $pdo->prepare("
        UPDATE documents SET 
            is_verified = 1,
            verified_by = ?,
            verified_at = NOW()
        WHERE user_id = ? AND is_verified = 0
    ");
    $stmt->execute([$adminId, $userId]);
    
    // Update user to allow transfer posting
    $stmt = $pdo->prepare("
        UPDATE users SET 
            documents_verified = 1,
            documents_verified_at = NOW(),
            documents_verified_by = ?,
            can_post_transfers = 1
        WHERE id = ?
    ");
    $stmt->execute([$adminId, $userId]);
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'All documents verified successfully']);
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Verify all documents error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
