<?php
ini_set('display_errors', 0);
error_reporting(0);

ob_start();

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/CSRF.php';
require_once __DIR__ . '/../../../includes/PricingService.php';

ob_end_clean();
ob_start();

header('Content-Type: application/json; charset=utf-8');

try {
    // Admin check
    if (!Auth::check()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Session expired. Please login again.'
    ]);
    exit;
}

    $currentUser = Auth::user();
    if (!in_array($currentUser['role'], ['admin', 'sales_admin', 'super_admin'])) {
        throw new Exception('Unauthorized access');
    }

    $csrfToken = $_POST['csrf_token'] ?? $_POST['_token'] ?? $_POST['csrf'] ?? '';

if (!CSRF::validate($csrfToken)) {
    error_log("CSRF validation failed. Token present? " . (!empty($csrfToken) ? 'YES' : 'NO'));
    throw new Exception('Invalid security token. Please refresh and try again.');
}


    
    error_log("Create advert request from user: " . $currentUser['id']);
    error_log("POST data: " . json_encode(array_keys($_POST)));
    error_log("FILES data: " . json_encode(array_keys($_FILES)));

    // Validate required fields
    $required = ['company_name', 'contact_email', 'title', 'placement', 'duration_days', 'start_date'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("Missing required field: $field");
        }
    }
    
    if (!filter_var($_POST['contact_email'], FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email address');
    }
    
    if (!empty($_POST['target_url']) && !filter_var($_POST['target_url'], FILTER_VALIDATE_URL)) {
        throw new Exception('Invalid target URL format');
    }

    $isSponsored = isset($_POST['is_sponsored']) && $_POST['is_sponsored'] === '1';
    $durationDays = intval($_POST['duration_days']);
    
    $pricingService = new PricingService($pdo);
    $advertType = $isSponsored ? 'sponsored' : 'paid';
    
    // Validate duration exists in pricing table
    if (!$pricingService->validateDuration($advertType, $durationDays)) {
        throw new Exception('Invalid duration for ' . ($isSponsored ? 'sponsored' : 'paid') . ' advert');
    }
    
    $amount = $pricingService->calculateAmount($advertType, $durationDays);
    
    // Calculate dates
    $startDate = $_POST['start_date'];
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
        throw new Exception('Invalid date format');
    }
    $endDate = date('Y-m-d', strtotime($startDate . " + $durationDays days"));
    
    $imageUrl = '';
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        error_log("Image upload attempt. Error code: " . $_FILES['image_file']['error']);
        
        if ($_FILES['image_file']['error'] !== UPLOAD_ERR_OK) {
            $uploadErrors = [
                UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize directive in php.ini',
                UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE directive in HTML form',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
                UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload'
            ];
            throw new Exception('Upload error: ' . ($uploadErrors[$_FILES['image_file']['error']] ?? 'Unknown error'));
        }
        
        error_log("Processing image upload: " . $_FILES['image_file']['name']);
        
        $uploadDir = __DIR__ . '/../../../uploads/adverts/';
        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true)) {
                throw new Exception('Failed to create upload directory. Check permissions.');
            }
        }
        
        // Verify directory is writable
        if (!is_writable($uploadDir)) {
            throw new Exception('Upload directory is not writable. Check permissions.');
        }
        
        $fileExtension = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        
        if (!in_array($fileExtension, $allowedExtensions)) {
            throw new Exception('Invalid file type. Allowed: JPG, PNG, WEBP, GIF');
        }
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $_FILES['image_file']['tmp_name']);
        finfo_close($finfo);
        
        $allowedMimeTypes = [
            'image/jpeg' => ['jpg', 'jpeg'],
            'image/png' => ['png'],
            'image/webp' => ['webp'],
            'image/gif' => ['gif']
        ];
        
        $validMime = false;
        foreach ($allowedMimeTypes as $mime => $extensions) {
            if ($mimeType === $mime && in_array($fileExtension, $extensions)) {
                $validMime = true;
                break;
            }
        }
        
        if (!$validMime) {
            throw new Exception('File type mismatch. The file may be corrupted or invalid.');
        }
        
        if ($_FILES['image_file']['size'] > 5 * 1024 * 1024) {
            throw new Exception('File too large. Max 5MB');
        }
        
        $fileName = 'ad_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $fileExtension;
        $filePath = $uploadDir . basename($fileName);
        
        if (!move_uploaded_file($_FILES['image_file']['tmp_name'], $filePath)) {
            throw new Exception('Failed to upload image. Check directory permissions.');
        }
        
        $imageUrl = '/uploads/adverts/' . $fileName;
        chmod($filePath, 0644);
        
        error_log("Image uploaded successfully: " . $imageUrl);
    }
    
    $pdo->beginTransaction();
    
    $activateImmediately = isset($_POST['activate_immediately']) && $_POST['activate_immediately'] === 'on';
    
    if ($isSponsored) {
        $status = 'active'; // Sponsored always active
        $moderationStatus = 'approved'; // Auto-approved per requirements
    } else {
        $status = $activateImmediately ? 'active' : 'pending_payment';
        $moderationStatus = $activateImmediately ? 'approved' : 'pending';
    }
    
    $companyName = htmlspecialchars(trim($_POST['company_name']), ENT_QUOTES, 'UTF-8');
    $title = htmlspecialchars(trim($_POST['title']), ENT_QUOTES, 'UTF-8');
    $targetUrl = !empty($_POST['target_url']) ? filter_var($_POST['target_url'], FILTER_SANITIZE_URL) : '';
    
    $stmt = $pdo->prepare("
        INSERT INTO adverts (
            company_name, contact_email, title, placement, 
            image_url, target_url, start_date, end_date, 
            duration_days, status, moderation_status, amount, is_sponsored, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $companyName,
        $_POST['contact_email'],
        $title,
        $_POST['placement'],
        $imageUrl,
        $targetUrl,
        $startDate,
        $endDate,
        $durationDays,
        $status,
        $moderationStatus,
        $amount,
        $isSponsored ? 1 : 0,
        $currentUser['id']
    ]);
    
    $advertId = $pdo->lastInsertId();
    
    error_log("Advert created successfully. ID: " . $advertId);
    
    if (!$isSponsored && $amount > 0) {
        $invoiceNumber = 'INV-AD-' . date('Ymd') . '-' . str_pad($advertId, 5, '0', STR_PAD_LEFT);
        
        $stmt = $pdo->prepare("
            INSERT INTO invoices (
                invoice_number, advert_id, user_id, amount, 
                currency, status, due_date, description
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $invoiceNumber,
            $advertId,
            $currentUser['id'],
            $amount,
            'NAD',
            $status === 'active' ? 'paid' : 'pending',
            date('Y-m-d', strtotime('+7 days')),
            "Advertisement: {$title} - {$durationDays} days"
        ]);
        
        error_log("Invoice created: " . $invoiceNumber);
    }
    
    $pdo->commit();
    
    $newToken = CSRF::generate();

    
    if ($isSponsored) {
        $message = 'Sponsored advert created and auto-approved!';
    } else {
        $message = $status === 'active' ? 'Advert created and activated!' : 'Advert created. Awaiting payment confirmation.';
    }
    
    ob_end_clean();
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'advert_id' => $advertId,
        'is_sponsored' => $isSponsored,
        'amount' => $amount,
        'csrf_token' => $newToken
    ], JSON_UNESCAPED_SLASHES);
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log("Advert creation FAILED: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    ob_end_clean();
    
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage(),
        'error_type' => get_class($e)
    ], JSON_UNESCAPED_SLASHES);
}
?>
