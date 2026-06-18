<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/FileService.php';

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

$userId = Auth::user()['id'];
$fileService = new FileService($pdo);

try {
    $uploadedFiles = [];
    $requiredFiles = ['cv', 'certificate', 'employment'];
    
    // Validate required files
    foreach ($requiredFiles as $field) {
        if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
            echo json_encode([
                'success' => false, 
                'message' => ucfirst($field) . ' is required'
            ]);
            exit;
        }
    }
    
    // Upload each file
    foreach ($_FILES as $field => $file) {
        if ($file['error'] === UPLOAD_ERR_OK) {
            $result = $fileService->uploadVerificationDocument($userId, $field, $file);
            if (!$result['success']) {
                echo json_encode($result);
                exit;
            }
            $uploadedFiles[$field] = $result['file_path'];
        }
    }
    
    // Update user verification status to pending
    $stmt = $pdo->prepare("
        UPDATE users 
        SET verification_status = 'pending',
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$userId]);
    
    // Update session
    $_SESSION['user']['verification_status'] = 'pending';
    
    echo json_encode([
        'success' => true,
        'message' => 'Documents uploaded successfully',
        'files' => $uploadedFiles
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Upload failed: ' . $e->getMessage()
    ]);
}
?>
