<?php
/**
 * Edit Advertisement API
 * Full update capability for existing adverts
 */
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/CSRF.php';

header('Content-Type: application/json; charset=utf-8');
ob_start();

try {
    // ✅ API MUST NOT redirect (no requireLogin here)
if (!Auth::check()) {
    ob_end_clean();
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Session expired. Please login again.'
    ]);
    exit;
}

$currentUser = Auth::user();

if (!in_array($currentUser['role'], ['admin', 'sales_admin', 'super_admin'])) {

        ob_end_clean();
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $csrfToken = $_POST['csrf_token'] ?? $_POST['_token'] ?? $_POST['csrf'] ?? '';
if (!CSRF::validate($csrfToken)) {

        ob_end_clean();
        error_log("CSRF validation failed in edit.php. Token received: " . ($_POST['csrf_token'] ?? 'NONE'));
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh the page and try again.']);
        exit;
    }

    $advertId = $_POST['advert_id'] ?? $_GET['id'] ?? null;
    
    if (!$advertId) {
        throw new Exception('Advert ID is required');
    }
    
    error_log("Editing advert ID: " . $advertId . " by user: " . $currentUser['id']);
    
    // Check if advert exists
    $stmt = $pdo->prepare("SELECT * FROM adverts WHERE id = ?");
    $stmt->execute([$advertId]);
    $advert = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$advert) {
        throw new Exception('Advertisement not found');
    }
    
    // Build update query dynamically
    $updates = [];
    $params = [];
    
    $allowedFields = [
        'company_name', 'contact_email', 'title', 'target_url', 
        'placement', 'start_date', 'end_date', 'duration_days', 'status', 'is_sponsored'
    ];
    
    foreach ($allowedFields as $field) {
        if (isset($_POST[$field]) && $_POST[$field] !== '') {
            $updates[] = "$field = ?";
            if ($field === 'is_sponsored') {
                $params[] = $_POST[$field] === '1' || $_POST[$field] === 1 ? 1 : 0;
            } else {
                $params[] = $_POST[$field];
            }
        }
    }
    
    // Handle image upload if provided
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        error_log("Processing image upload for edit: " . $_FILES['image_file']['name']);
        
        $uploadDir = __DIR__ . '/../../../uploads/adverts/';
        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true)) {
                throw new Exception('Failed to create upload directory');
            }
        }
        
        $fileExtension = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        
        if (!in_array($fileExtension, $allowedExtensions)) {
            throw new Exception('Invalid file type. Allowed: JPG, PNG, WEBP, GIF');
        }
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $_FILES['image_file']['tmp_name']);
        finfo_close($finfo);
        
        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (!in_array($mimeType, $allowedMimeTypes)) {
            throw new Exception('Invalid file type. File may be corrupted.');
        }
        
        if ($_FILES['image_file']['size'] > 5 * 1024 * 1024) {
            throw new Exception('File too large. Max 5MB');
        }
        
        $fileName = 'ad_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $fileExtension;
        $filePath = $uploadDir . basename($fileName);
        
        if (!move_uploaded_file($_FILES['image_file']['tmp_name'], $filePath)) {
            throw new Exception('Failed to upload image. Check directory permissions.');
        }
        
        $updates[] = "image_url = ?";
        $params[] = '/uploads/adverts/' . $fileName;
        
        chmod($filePath, 0644);
        
        // Delete old image if exists
        if (!empty($advert['image_url'])) {
            $oldPath = __DIR__ . '/../../../' . ltrim($advert['image_url'], '/');
            if (file_exists($oldPath)) {
                @unlink($oldPath);
            }
        }
        
        error_log("Image uploaded successfully for advert: " . $advertId);
    }
    
    if (empty($updates)) {
        throw new Exception('No fields to update');
    }
    
    // Add updated_at
    $updates[] = "updated_at = NOW()";
    $params[] = $advertId;
    
    $sql = "UPDATE adverts SET " . implode(', ', $updates) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    error_log("Advert updated successfully: " . $advertId);
    
    // Fetch updated advert
    $stmt = $pdo->prepare("SELECT * FROM adverts WHERE id = ?");
    $stmt->execute([$advertId]);
    $updatedAdvert = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $newToken = CSRF::regenerate();
    
    ob_end_clean();
    
    echo json_encode([
    'success' => true,
    'message' => 'Advertisement updated successfully',
    'advert' => $updatedAdvert,
    'csrf_token' => $newToken
], JSON_UNESCAPED_SLASHES);
exit;

    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log("Advert edit FAILED: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    error_log("POST data: " . print_r($_POST, true));
    
    ob_end_clean();
    
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_SLASHES);
exit;

}
?>
