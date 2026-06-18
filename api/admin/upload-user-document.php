<?php
/**
 * Admin Upload Document for User API
 * Allows admin to upload documents on behalf of users
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/NotificationService.php';
require_once __DIR__ . '/../../includes/EmailService.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $userId = $_POST['user_id'] ?? null;
    $documentType = $_POST['document_type'] ?? '';
    
    if (!$userId) {
        throw new Exception('User ID is required');
    }
    
    // Verify user exists
    $stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        throw new Exception('User not found');
    }
    
    $validTypes = [
        'id_document',
        'cv',
        'recommendation_red',
        'recommendation_school',
        'qualification',
        'appointment_letter',
        'release_letter',
        'persal_slip',
        'other'
    ];
    
    if (!in_array($documentType, $validTypes)) {
        throw new Exception('Invalid document type');
    }
    
    if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('No file uploaded or upload error');
    }
    
    $file = $_FILES['document'];
    $maxSize = 10 * 1024 * 1024; // 10MB
    
    if ($file['size'] > $maxSize) {
        throw new Exception('File too large. Maximum size is 10MB');
    }
    
    $allowedMimes = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ];
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedMimes)) {
        throw new Exception('Invalid file type. Allowed: PDF, JPG, PNG, WEBP, DOC, DOCX');
    }
    
    // Create upload directory
    $uploadDir = __DIR__ . '/../../assets/uploads/documents/' . $userId . '/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $documentType . '_' . time() . '_' . uniqid() . '.' . $extension;
    $filePath = $uploadDir . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $filePath)) {
        throw new Exception('Failed to save file');
    }
    
    $documentUrl = '/assets/uploads/documents/' . $userId . '/' . $filename;
    
    // Check if document of this type already exists
    $stmt = $pdo->prepare("SELECT id FROM user_documents WHERE user_id = ? AND document_type = ?");
    $stmt->execute([$userId, $documentType]);
    $existingDoc = $stmt->fetch();
    
    if ($existingDoc) {
        $stmt = $pdo->prepare("
            UPDATE user_documents 
            SET document_url = ?, 
                original_filename = ?, 
                file_size = ?, 
                mime_type = ?,
                verification_status = 'approved',
                verified_at = NOW(),
                verified_by = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $documentUrl,
            $file['name'],
            $file['size'],
            $mimeType,
            Auth::id(),
            $existingDoc['id']
        ]);
        $documentId = $existingDoc['id'];
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO user_documents (
                user_id, document_type, document_url, original_filename, 
                file_size, mime_type, verification_status, verified_at, verified_by, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, 'approved', NOW(), ?, NOW())
        ");
        $stmt->execute([
            $userId,
            $documentType,
            $documentUrl,
            $file['name'],
            $file['size'],
            $mimeType,
            Auth::id()
        ]);
        $documentId = $pdo->lastInsertId();
    }
    
    // Notify user about the document upload
    $notificationService = new NotificationService($pdo);
    $notificationService->createUserNotification(
        $userId,
        'Document Uploaded',
        'An administrator has uploaded a ' . str_replace('_', ' ', $documentType) . ' to your profile.',
        'document',
        BASE_PATH . '/dashboard/profile'
    );
    
    // Send email notification
    $emailService = new EmailService($pdo);
    $emailService->send(
        $user['email'],
        'Document Added to Your Profile',
        'admin_alert',
        [
            'name' => $user['name'],
            'title' => 'Document Uploaded',
            'message' => 'An administrator has uploaded a ' . str_replace('_', ' ', $documentType) . ' document to your profile. Please login to view it.',
            'type' => 'info',
            'action_url' => (defined('BASE_URL') ? BASE_URL : '') . '/dashboard/profile'
        ]
    );
    
    echo json_encode([
        'success' => true,
        'message' => 'Document uploaded successfully',
        'document' => [
            'id' => $documentId,
            'type' => $documentType,
            'url' => $documentUrl,
            'status' => 'approved'
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Admin Document Upload Error: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
