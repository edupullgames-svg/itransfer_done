<?php
/**
 * Admin Document Upload API
 * Allows admins to upload documents on behalf of users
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

// Get target user ID from request
$targetUserId = $_POST['user_id'] ?? null;
if (!$targetUserId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'User ID is required']);
    exit;
}

// Verify target user exists
$stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ?");
$stmt->execute([$targetUserId]);
$targetUser = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$targetUser) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

// Check if file was uploaded
if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
    $errorMessages = [
        UPLOAD_ERR_INI_SIZE => 'File exceeds server upload limit',
        UPLOAD_ERR_FORM_SIZE => 'File exceeds form upload limit',
        UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded',
        UPLOAD_ERR_NO_TMP_DIR => 'Server missing temp folder',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
        UPLOAD_ERR_EXTENSION => 'File upload stopped by extension'
    ];
    $errorCode = $_FILES['document']['error'] ?? UPLOAD_ERR_NO_FILE;
    $message = $errorMessages[$errorCode] ?? 'File upload failed';
    
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

$file = $_FILES['document'];
$documentType = $_POST['document_type'] ?? 'other';
$isPublic = isset($_POST['is_public']) ? (bool)$_POST['is_public'] : false;
$adminId = Auth::id();

// Allowed document types
$allowedTypes = [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'image/jpeg',
    'image/png',
    'image/webp'
];

$maxSize = 10 * 1024 * 1024; // 10MB

// Verify MIME type
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, $allowedTypes)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Allowed: PDF, DOC, DOCX, JPG, PNG, WEBP']);
    exit;
}

if ($file['size'] > $maxSize) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'File too large. Maximum size is 10MB']);
    exit;
}

// Create upload directory for target user
$uploadDir = __DIR__ . '/../../../public/uploads/documents/' . $targetUserId . '/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Generate secure filename
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$safeExtension = preg_replace('/[^a-zA-Z0-9]/', '', $extension);
$filename = $documentType . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $safeExtension;
$targetPath = $uploadDir . $filename;
$publicUrl = BASE_PATH . '/public/uploads/documents/' . $targetUserId . '/' . $filename;

try {
    // Check if document of this type already exists, if so update instead of insert
    $stmt = $pdo->prepare("SELECT id, file_path FROM documents WHERE user_id = ? AND document_type = ?");
    $stmt->execute([$targetUserId, $documentType]);
    $existingDoc = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new Exception('Failed to save file');
    }
    
    if ($existingDoc) {
        // Delete old file
        if (file_exists($existingDoc['file_path'])) {
            @unlink($existingDoc['file_path']);
        }
        
        // Update existing record
        $stmt = $pdo->prepare("
            UPDATE documents SET 
                original_filename = ?,
                file_path = ?,
                file_url = ?,
                mime_type = ?,
                file_size = ?,
                is_public = ?,
                uploaded_by_admin = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        
        $stmt->execute([
            $file['name'],
            $targetPath,
            $publicUrl,
            $mimeType,
            $file['size'],
            $isPublic ? 1 : 0,
            $adminId,
            $existingDoc['id']
        ]);
        
        $documentId = $existingDoc['id'];
    } else {
        // Insert new document
        $stmt = $pdo->prepare("
            INSERT INTO documents (
                user_id, 
                document_type, 
                original_filename, 
                file_path, 
                file_url,
                mime_type, 
                file_size,
                is_public,
                is_verified,
                uploaded_by_admin,
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, NOW())
        ");
        
        $stmt->execute([
            $targetUserId,
            $documentType,
            $file['name'],
            $targetPath,
            $publicUrl,
            $mimeType,
            $file['size'],
            $isPublic ? 1 : 0,
            $adminId
        ]);
        
        $documentId = $pdo->lastInsertId();
    }
    
    // Log the admin action
    $stmt = $pdo->prepare("
        INSERT INTO activity_logs (user_id, action, entity_type, entity_id, details, created_at)
        VALUES (?, 'admin_document_upload', 'document', ?, ?, NOW())
    ");
    $stmt->execute([
        $adminId,
        $documentId,
        json_encode([
            'target_user_id' => $targetUserId,
            'target_user_name' => $targetUser['name'],
            'document_type' => $documentType,
            'filename' => $file['name']
        ])
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Document uploaded successfully for ' . $targetUser['name'],
        'document' => [
            'id' => $documentId,
            'type' => $documentType,
            'filename' => $file['name'],
            'url' => $publicUrl,
            'is_public' => $isPublic
        ]
    ]);
    
} catch (PDOException $e) {
    // Clean up file if DB insert failed
    if (file_exists($targetPath)) {
        @unlink($targetPath);
    }
    
    error_log("Admin document upload error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error saving document']);
    
} catch (Exception $e) {
    error_log("Admin document upload error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
