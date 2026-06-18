<?php
/**
 * User Document Upload API
 * Handles ID, CV, Recommendation Letters, Qualifications
 */

ob_start();

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/NotificationService.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $userId = Auth::id();
    $documentType = $_POST['document_type'] ?? '';
    
    // Valid document types
    $validTypes = [
        'id_document',           // ID/Passport
        'cv',                    // CV/Resume
        'recommendation_red',    // Recommendation from Regional Educational Directorate
        'recommendation_school', // Recommendation from School
        'qualification',         // Certificates/Degrees
        'appointment_letter',    // Appointment Letter
        'release_letter',        // Release Letter
        'other'                  // Other documents
    ];
    
    if (!in_array($documentType, $validTypes)) {
        throw new Exception('Invalid document type. Allowed: ' . implode(', ', $validTypes));
    }
    
    if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('No file uploaded or upload error');
    }
    
    $file = $_FILES['document'];
    $maxSize = 10 * 1024 * 1024; // 10MB
    
    if ($file['size'] > $maxSize) {
        throw new Exception('File too large. Maximum size is 10MB');
    }
    
    // Allowed file types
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
    $uploadDir = __DIR__ . '/../../uploads/documents/' . $userId . '/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $documentType . '_' . time() . '_' . uniqid() . '.' . $extension;
    $filePath = $uploadDir . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $filePath)) {
        throw new Exception('Failed to save file');
    }
    
    // Relative URL for database
    $documentUrl = '/uploads/documents/' . $userId . '/' . $filename;
    
    // Check if document of this type already exists
    $stmt = $pdo->prepare("SELECT id FROM user_documents WHERE user_id = ? AND document_type = ?");
    $stmt->execute([$userId, $documentType]);
    $existingDoc = $stmt->fetch();
    
    if ($existingDoc) {
        // Update existing document
        $stmt = $pdo->prepare("
            UPDATE user_documents 
            SET document_url = ?, 
                original_filename = ?, 
                file_size = ?, 
                mime_type = ?,
                verification_status = 'pending',
                verified_at = NULL,
                verified_by = NULL,
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $documentUrl,
            $file['name'],
            $file['size'],
            $mimeType,
            $existingDoc['id']
        ]);
        $documentId = $existingDoc['id'];
    } else {
        // Insert new document
        $stmt = $pdo->prepare("
            INSERT INTO user_documents (
                user_id, document_type, document_url, original_filename, 
                file_size, mime_type, verification_status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
        ");
        $stmt->execute([
            $userId,
            $documentType,
            $documentUrl,
            $file['name'],
            $file['size'],
            $mimeType
        ]);
        $documentId = $pdo->lastInsertId();
    }
    
    // Also update profile table with document reference for quick access
    $profileColumn = null;
    switch ($documentType) {
        case 'id_document':
            $profileColumn = 'id_document_url';
            break;
        case 'cv':
            $profileColumn = 'cv_url';
            break;
    }
    
    if ($profileColumn) {
        $stmt = $pdo->prepare("
            INSERT INTO profiles (user_id, $profileColumn) 
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE $profileColumn = VALUES($profileColumn)
        ");
        $stmt->execute([$userId, $documentUrl]);
    }
    
    // Notify admins about new document upload
    $notificationService = new NotificationService($pdo);
    
    $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    $typeLabels = [
        'id_document' => 'ID/Passport',
        'cv' => 'CV/Resume',
        'recommendation_red' => 'RED Recommendation',
        'recommendation_school' => 'School Recommendation',
        'qualification' => 'Qualification Certificate',
        'appointment_letter' => 'Appointment Letter',
        'release_letter' => 'Release Letter',
        'other' => 'Document'
    ];
    
    $notificationService->notifyAdmin(
        'New Document Upload',
        $user['name'] . ' uploaded a new ' . ($typeLabels[$documentType] ?? $documentType),
        'document',
        $documentId,
        BASE_URL . '/admin/users?view=' . $userId
    );
    
    ob_end_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Document uploaded successfully',
        'document' => [
            'id' => $documentId,
            'type' => $documentType,
            'url' => $documentUrl,
            'status' => 'pending'
        ]
    ]);
    
} catch (Exception $e) {
    ob_end_clean();
    error_log("Document Upload Error: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
