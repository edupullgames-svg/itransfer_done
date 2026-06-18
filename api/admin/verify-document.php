<?php
/**
 * API: Verify individual document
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

$documentId = $input['document_id'] ?? null;
$status = $input['status'] ?? null; // 'approved' or 'rejected'
$notes = $input['notes'] ?? '';

if (!$documentId || !$status) {
    echo json_encode(['success' => false, 'message' => 'Document ID and status required']);
    exit;
}

try {
    $isVerified = $status === 'approved' ? 1 : 0;
    $adminId = Auth::id();
    
    $stmt = $pdo->prepare("
        UPDATE documents SET 
            is_verified = ?,
            verified_by = ?,
            verified_at = NOW(),
            verification_notes = ?
        WHERE id = ?
    ");
    $stmt->execute([$isVerified, $adminId, $notes, $documentId]);
    
    echo json_encode(['success' => true, 'message' => 'Document ' . $status]);
} catch (Exception $e) {
    error_log("Verify document error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
