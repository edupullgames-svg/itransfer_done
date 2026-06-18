<?php
/**
 * Admin Document Verification API
 * Allows admins to verify user documents
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

// Ensure admin access
if (!Auth::check() || Auth::user()['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$documentId = $data['document_id'] ?? null;
$action = $data['action'] ?? 'verify'; // 'verify' or 'unverify'

if (!$documentId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Document ID is required']);
    exit;
}

$adminId = Auth::id();

try {
    // Check document exists
    $stmt = $pdo->prepare("SELECT d.*, u.name as user_name FROM documents d JOIN users u ON d.user_id = u.id WHERE d.id = ?");
    $stmt->execute([$documentId]);
    $document = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$document) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Document not found']);
        exit;
    }
    
    $isVerified = $action === 'verify' ? 1 : 0;
    
    // Update document verification status
    $stmt = $pdo->prepare("
        UPDATE documents SET 
            is_verified = ?,
            verified_by = ?,
            verified_at = ?
        WHERE id = ?
    ");
    
    $stmt->execute([
        $isVerified,
        $isVerified ? $adminId : null,
        $isVerified ? date('Y-m-d H:i:s') : null,
        $documentId
    ]);
    
    // Log the action
    $stmt = $pdo->prepare("
        INSERT INTO activity_logs (user_id, action, entity_type, entity_id, details, created_at)
        VALUES (?, ?, 'document', ?, ?, NOW())
    ");
    $stmt->execute([
        $adminId,
        $action === 'verify' ? 'document_verified' : 'document_unverified',
        $documentId,
        json_encode([
            'user_id' => $document['user_id'],
            'user_name' => $document['user_name'],
            'document_type' => $document['document_type']
        ])
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => $action === 'verify' ? 'Document verified successfully' : 'Document verification removed',
        'is_verified' => (bool)$isVerified
    ]);
    
} catch (PDOException $e) {
    error_log("Document verification error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
