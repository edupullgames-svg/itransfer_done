<?php
/**
 * Admin Create Advert API
 * FIXED: Ensure clean JSON output with no HTML contamination
 * Handles both admin and sales_admin roles
 */

// CRITICAL: Must be the very first thing - prevent ANY output
ob_start();
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Set JSON headers immediately
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle OPTIONS preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

function sendJsonResponse($data, $statusCode = 200) {
    // Clear all output buffers
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Wrap everything in try-catch to prevent any PHP errors from producing HTML
try {
    // Suppress any output from includes
    ob_start();
    
    require_once __DIR__ . '/../../config.php';
    require_once __DIR__ . '/../../includes/Auth.php';
    require_once __DIR__ . '/../../includes/AdvertService.php';

    // Clear output from includes
    ob_end_clean();
    ob_start();

    // Auth Check
    if (!Auth::check()) {
        sendJsonResponse(['success' => false, 'error' => 'Not authenticated'], 401);
    }

    $currentUser = Auth::user();
    if (!in_array($currentUser['role'], ['admin', 'sales_admin', 'super_admin'])) {
        sendJsonResponse(['success' => false, 'error' => 'Unauthorized - Admin access required'], 403);
    }

    // Only accept POST requests
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
    }

    // Input Handling - Support both JSON and form data
    $data = [];
    $contentType = $_SERVER["CONTENT_TYPE"] ?? '';

    if (strpos($contentType, 'application/json') !== false) {
        $rawInput = file_get_contents('php://input');
        $data = json_decode($rawInput, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            sendJsonResponse(['success' => false, 'error' => 'Invalid JSON input: ' . json_last_error_msg()], 400);
        }
    } else {
        // Form data submission (multipart/form-data)
        $data = $_POST;
    }

    if (!$data || !is_array($data)) {
        $data = $_POST;
    }

    // File Upload Handling
    $imageUrl = $data['image_url'] ?? '';

    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../assets/uploads/adverts/';
        
        // Create directory if it doesn't exist
        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true)) {
                sendJsonResponse(['success' => false, 'error' => 'Failed to create upload directory'], 500);
            }
        }
        
        // Validate file
        $fileInfo = pathinfo($_FILES['image_file']['name']);
        $extension = strtolower($fileInfo['extension'] ?? 'jpg');
        
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($extension, $allowedExtensions)) {
            sendJsonResponse(['success' => false, 'error' => 'Invalid file type. Allowed: ' . implode(', ', $allowedExtensions)], 400);
        }
        
        // Check file size (max 5MB)
        $maxSize = 5 * 1024 * 1024;
        if ($_FILES['image_file']['size'] > $maxSize) {
            sendJsonResponse(['success' => false, 'error' => 'File too large. Maximum 5MB allowed.'], 400);
        }
        
        // Validate it's actually an image
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $_FILES['image_file']['tmp_name']);
        finfo_close($finfo);
        
        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($mimeType, $allowedMimes)) {
            sendJsonResponse(['success' => false, 'error' => 'Invalid file type. Only images allowed.'], 400);
        }
        
        // Generate unique filename
        $fileName = 'ad_' . time() . '_' . uniqid() . '.' . $extension;
        $targetPath = $uploadDir . $fileName;
        
        if (move_uploaded_file($_FILES['image_file']['tmp_name'], $targetPath)) {
            $imageUrl = '/assets/uploads/adverts/' . $fileName;
        } else {
            sendJsonResponse(['success' => false, 'error' => 'Failed to upload image. Check directory permissions.'], 500);
        }
    }

    // Validate required fields
    if (empty($imageUrl)) {
        sendJsonResponse(['success' => false, 'error' => 'Banner image is required'], 400);
    }

    $requiredFields = ['company_name', 'contact_email', 'title', 'placement', 'duration_days', 'start_date'];
    foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
            sendJsonResponse(['success' => false, 'error' => "Missing required field: $field"], 400);
        }
    }

    // Validate email format
    if (!filter_var($data['contact_email'], FILTER_VALIDATE_EMAIL)) {
        sendJsonResponse(['success' => false, 'error' => 'Invalid email format'], 400);
    }

    // Create the advert
    $advertService = new AdvertService($pdo);
    
    $result = $advertService->createAdvert(
        [
            'company_name' => trim($data['company_name']),
            'contact_email' => trim($data['contact_email']),
            'title' => trim($data['title']),
            'placement' => $data['placement'],
            'image_url' => $imageUrl,
            'target_url' => $data['target_url'] ?? '',
            'duration_days' => (int)$data['duration_days'],
            'start_date' => $data['start_date']
        ],
        $currentUser['id']
    );

    if ($result['success']) {
        sendJsonResponse([
            'success' => true,
            'message' => 'Advert created successfully',
            'advert_id' => $result['advert_id'],
            'invoice_number' => $result['invoice_number'],
            'image_url' => $imageUrl
        ]);
    } else {
        sendJsonResponse(['success' => false, 'error' => $result['message'] ?? 'Failed to create advert'], 500);
    }

} catch (PDOException $e) {
    error_log("Create advert DB error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    sendJsonResponse(['success' => false, 'error' => 'Database error occurred'], 500);
} catch (Exception $e) {
    error_log("Create advert error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    sendJsonResponse(['success' => false, 'error' => 'An error occurred: ' . $e->getMessage()], 500);
}
