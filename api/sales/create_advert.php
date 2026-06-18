<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdvertService.php';

header('Content-Type: application/json');

// 1. Auth Check
requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// 2. Input Handling (Support both JSON and Form Data)
$data = [];
$contentType = $_SERVER["CONTENT_TYPE"] ?? '';

if (strpos($contentType, 'application/json') !== false) {
    $data = json_decode(file_get_contents('php://input'), true);
} else {
    $data = $_POST;
}

if (!$data) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid data provided']);
    exit;
}

// 3. File Upload Handling - Fixed path to use correct directory
$imageUrl = $data['image_url'] ?? '';

if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/../../assets/uploads/adverts/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $fileInfo = pathinfo($_FILES['image_file']['name']);
    $extension = strtolower($fileInfo['extension']);
    
    // Validate extension
    if (!in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid file type. Only images allowed.']);
        exit;
    }
    
    $fileName = 'ad_' . time() . '_' . uniqid() . '.' . $extension;
    $targetPath = $uploadDir . $fileName;
    
    if (move_uploaded_file($_FILES['image_file']['tmp_name'], $targetPath)) {
        $imageUrl = '/assets/uploads/adverts/' . $fileName;
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to upload image']);
        exit;
    }
}

// Ensure we have an image URL (either uploaded or provided)
if (empty($imageUrl)) {
    http_response_code(400);
    echo json_encode(['error' => 'Banner image is required']);
    exit;
}

$requiredFields = ['company_name', 'contact_email', 'title', 'placement', 'duration_days', 'start_date'];
foreach ($requiredFields as $field) {
    if (empty($data[$field])) {
        http_response_code(400);
        echo json_encode(['error' => "Missing required field: $field"]);
        exit;
    }
}

try {
    $advertService = new AdvertService($pdo);
    
    // 4. Create Advert & Invoice
    $result = $advertService->createAdvert(
        [
            'company_name' => $data['company_name'],
            'contact_email' => $data['contact_email'],
            'title' => $data['title'],
            'placement' => $data['placement'],
            'image_url' => $imageUrl,
            'target_url' => $data['target_url'] ?? '',
            'duration_days' => (int)$data['duration_days'],
            'start_date' => $data['start_date']
        ],
        $currentUser['id']
    );

    echo json_encode([
        'success' => true,
        'message' => 'Advert created and invoice sent successfully',
        'advert_id' => $result['advert_id'],
        'invoice_number' => $result['invoice_number']
    ]);

} catch (Exception $e) {
    error_log("Error creating advert: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
