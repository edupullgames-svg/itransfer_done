<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdvertService.php';

header('Content-Type: application/json');

requireLogin();
$user = Auth::user();

$advertId = $_POST['id'] ?? null;

if (!$advertId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Campaign ID is required']);
    exit;
}

// Handle file upload
if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/../../assets/uploads/adverts/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $fileInfo = pathinfo($_FILES['image_file']['name']);
    $extension = strtolower($fileInfo['extension']);
    
    if (!in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid file type']);
        exit;
    }
    
    $fileName = 'ad_' . time() . '_' . uniqid() . '.' . $extension;
    $targetPath = $uploadDir . $fileName;
    
    if (move_uploaded_file($_FILES['image_file']['tmp_name'], $targetPath)) {
        $imageUrl = BASE_PATH . '/assets/uploads/adverts/' . $fileName;
        
        $advertService = new AdvertService($pdo);
        if ($advertService->updateCampaignImage($advertId, $user['id'], $imageUrl)) {
            echo json_encode(['success' => true, 'image_url' => $imageUrl, 'message' => 'Image updated successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to update database']);
        }
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to upload file']);
    }
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'No file uploaded']);
}
?>
