<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

// 1. Auth Check
requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// 2. Input Handling
$data = [];
$contentType = $_SERVER["CONTENT_TYPE"] ?? '';

if (strpos($contentType, 'application/json') !== false) {
    $data = json_decode(file_get_contents('php://input'), true);
} else {
    $data = $_POST;
}

$id = $data['id'] ?? null;

if (!$id) {
    http_response_code(400);
    echo json_encode(['error' => 'ID is required']);
    exit;
}

try {
    // 3. Handle Image Upload (Optional)
    $sqlSet = "company_name=?, contact_email=?, title=?, placement=?, target_url=?, duration_days=?, start_date=?";
    $params = [
        $data['company_name'],
        $data['contact_email'],
        $data['title'],
        $data['placement'],
        $data['target_url'] ?? '',
        (int)$data['duration_days'],
        $data['start_date']
    ];

    // Update Image if provided
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../assets/uploads/adverts/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        
        $fileInfo = pathinfo($_FILES['image_file']['name']);
        $extension = strtolower($fileInfo['extension']);
        
        if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $fileName = 'ad_' . time() . '_' . uniqid() . '.' . $extension;
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $uploadDir . $fileName)) {
                $imageUrl = BASE_PATH . '/assets/uploads/adverts/' . $fileName;
                $sqlSet .= ", image_url=?";
                $params[] = $imageUrl;
            }
        }
    } elseif (!empty($data['image_url'])) {
        // If URL string is updated directly
        $sqlSet .= ", image_url=?";
        $params[] = $data['image_url'];
    }

    // Recalculate End Date
    $startDate = $data['start_date'];
    $duration = (int)$data['duration_days'];
    $endDate = date('Y-m-d', strtotime("$startDate + $duration days"));
    
    $sqlSet .= ", end_date=?";
    $params[] = $endDate;

    // Where clause
    $sql = "UPDATE adverts SET $sqlSet WHERE id = ?";
    $params[] = $id;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    echo json_encode(['success' => true, 'message' => 'Advert updated successfully']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
