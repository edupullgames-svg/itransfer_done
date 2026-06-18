<?php
/**
 * Document Upload API
 * Handles document uploads (CV, ID copies, certifications, etc.)
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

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

$userId = Auth::id();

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

// Create upload directory
$uploadDir = __DIR__ . '/../../public/uploads/documents/' . $userId . '/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Generate secure filename
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$safeExtension = preg_replace('/[^a-zA-Z0-9]/', '', $extension);
$filename = $documentType . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $safeExtension;
$targetPath = $uploadDir . $filename;
$publicUrl = BASE_PATH . '/public/uploads/documents/' . $userId . '/' . $filename;

try {
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new Exception('Failed to save file');
    }
    
    // Store in database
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
            created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, NOW())
    ");
    
    $stmt->execute([
        $userId,
        $documentType,
        $file['name'],
        $targetPath,
        $publicUrl,
        $mimeType,
        $file['size'],
        $isPublic ? 1 : 0
    ]);
    
    $documentId = $pdo->lastInsertId();
    
    echo json_encode([
        'success' => true,
        'message' => 'Document uploaded successfully',
        'document' => [
            'id' => $documentId,
            'type' => $documentType,
            'filename' => $file['name'],
            'url' => $publicUrl,
            'is_public' => $isPublic
        ]
    ]);
    
} catch (PDOException $e) {
    // If the documents table doesn't exist, create it
    if (strpos($e->getMessage(), "doesn't exist") !== false || strpos($e->getMessage(), "no such table") !== false) {
        try {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS documents (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    document_type VARCHAR(50) NOT NULL DEFAULT 'other',
                    original_filename VARCHAR(255),
                    file_path VARCHAR(500),
                    file_url VARCHAR(500),
                    mime_type VARCHAR(100),
                    file_size INT,
                    is_public TINYINT(1) DEFAULT 0,
                    is_verified TINYINT(1) DEFAULT 0,
                    verified_by INT DEFAULT NULL,
                    verified_at DATETIME DEFAULT NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_user_id (user_id),
                    INDEX idx_document_type (document_type)
                )
            ");
            
            // Retry the insert
            $stmt = $pdo->prepare("
                INSERT INTO documents (
                    user_id, document_type, original_filename, file_path, file_url,
                    mime_type, file_size, is_public, is_verified, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, NOW())
            ");
            
            $stmt->execute([
                $userId, $documentType, $file['name'], $targetPath, $publicUrl,
                $mimeType, $file['size'], $isPublic ? 1 : 0
            ]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Document uploaded successfully',
                'document' => [
                    'id' => $pdo->lastInsertId(),
                    'type' => $documentType,
                    'filename' => $file['name'],
                    'url' => $publicUrl,
                    'is_public' => $isPublic
                ]
            ]);
            exit;
            
        } catch (PDOException $e2) {
            error_log("Document upload DB error: " . $e2->getMessage());
        }
    }
    
    // Clean up file if DB insert failed
    if (file_exists($targetPath)) {
        @unlink($targetPath);
    }
    
    error_log("Document upload error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error saving document']);
    
} catch (Exception $e) {
    error_log("Document upload error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
