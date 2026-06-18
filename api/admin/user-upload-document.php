<?php
/**
 * Admin Upload Document for User
 * Allows admin to upload documents on behalf of users
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $userId = $_POST['user_id'] ?? null;
    $documentType = $_POST['document_type'] ?? null;
    
    if (!$userId || !$documentType) {
        echo json_encode(['success' => false, 'message' => 'User ID and document type required']);
        exit;
    }
    
    if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'No file uploaded']);
        exit;
    }
    
    $file = $_FILES['document'];
    $allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    
    if (!in_array($file['type'], $allowedTypes)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Only PDF and images allowed.']);
        exit;
    }
    
    $uploadDir = __DIR__ . '/../../uploads/documents/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'doc_' . $userId . '_' . $documentType . '_' . time() . '.' . $extension;
    $filepath = $uploadDir . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        echo json_encode(['success' => false, 'message' => 'Failed to save file']);
        exit;
    }
    
    $documentUrl = BASE_PATH . '/uploads/documents/' . $filename;
    $adminId = Auth::user()['id'];
    
    $stmt = $pdo->prepare("
        INSERT INTO user_documents 
        (user_id, document_type, document_name, document_url, file_size, mime_type, uploaded_by, is_verified, verified_by, verified_at, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, NOW(), NOW())
    ");
    
    $stmt->execute([
        $userId,
        $documentType,
        $file['name'],
        $documentUrl,
        $file['size'],
        $file['type'],
        $adminId,
        $adminId
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Document uploaded successfully',
        'document_id' => $pdo->lastInsertId(),
        'document_url' => $documentUrl
    ]);
    
} catch (Exception $e) {
    error_log("[v0] Document upload error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Upload failed: ' . $e->getMessage()]);
}
