<?php
// POST /api/campaigns - Create new advertisement campaign
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

requireLogin();
$currentUser = Auth::user();

$data = $_POST;
$images = [];

// Handle multiple image uploads
if (isset($_FILES['images'])) {
    $uploadDir = __DIR__ . '/../../public/uploads/campaigns/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $fileCount = is_array($_FILES['images']['name']) ? count($_FILES['images']['name']) : 1;
    
    for ($i = 0; $i < $fileCount; $i++) {
        if (is_array($_FILES['images']['error'])) {
            $error = $_FILES['images']['error'][$i];
            $tmpName = $_FILES['images']['tmp_name'][$i];
            $name = $_FILES['images']['name'][$i];
            $size = $_FILES['images']['size'][$i];
        } else {
            $error = $_FILES['images']['error'];
            $tmpName = $_FILES['images']['tmp_name'];
            $name = $_FILES['images']['name'];
            $size = $_FILES['images']['size'];
        }

        if ($error === UPLOAD_ERR_OK) {
            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (!in_array($extension, $allowedExts)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid file type. Only images allowed.']);
                exit;
            }

            if ($size > 5 * 1024 * 1024) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'File size too large. Max 5MB per image.']);
                exit;
            }

            $filename = 'campaign_' . time() . '_' . $i . '_' . uniqid() . '.' . $extension;
            $targetPath = $uploadDir . $filename;
            
            if (move_uploaded_file($tmpName, $targetPath)) {
                $images[] = BASE_PATH . '/public/uploads/campaigns/' . $filename;
            }
        }
    }
}

// Handle single image upload (backward compatibility)
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/../../public/uploads/campaigns/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $file = $_FILES['image'];
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    if (!in_array($extension, $allowedExts)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid file type']);
        exit;
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'File too large']);
        exit;
    }

    $filename = 'campaign_' . time() . '_' . uniqid() . '.' . $extension;
    $targetPath = $uploadDir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        $images[] = BASE_PATH . '/public/uploads/campaigns/' . $filename;
    }
}

if (empty($images)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'At least one image is required']);
    exit;
}

// Validate required fields
$requiredFields = ['title', 'description', 'duration', 'start_date'];
foreach ($requiredFields as $field) {
    if (empty($data[$field])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
        exit;
    }
}

try {
    $pdo->beginTransaction();

    // Calculate end date and price based on duration
    $durationDays = (int)$data['duration'];
    $startDate = $data['start_date'];
    $endDate = date('Y-m-d', strtotime($startDate . ' + ' . $durationDays . ' days'));
    
    // Price calculation (example)
    $priceMap = [
        7 => 150,
        14 => 280,
        30 => 500,
        180 => 2400, // 6 months
        240 => 3000, // 8 months
        365 => 5000  // 1 year
    ];
    $amount = $priceMap[$durationDays] ?? 500;

    // Insert campaign
    $stmt = $pdo->prepare("
        INSERT INTO adverts 
        (title, company_name, contact_email, image_url, target_url, placement, 
         duration_days, start_date, end_date, status, created_by, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending_payment', ?, NOW())
    ");
    
    $stmt->execute([
        $data['title'],
        $data['company_name'] ?? $currentUser['name'],
        $data['contact_email'] ?? $currentUser['email'],
        $images[0], // Primary image
        $data['target_url'] ?? '',
        $data['placement'] ?? 'feed',
        $durationDays,
        $startDate,
        $endDate,
        $currentUser['id']
    ]);

    $campaignId = $pdo->lastInsertId();

    // Store all images as JSON if multiple
    if (count($images) > 1) {
        $stmt = $pdo->prepare("UPDATE adverts SET images = ? WHERE id = ?");
        $stmt->execute([json_encode($images), $campaignId]);
    }

    // Create invoice
    $invoiceNumber = 'INV-' . date('Ymd') . '-' . str_pad($campaignId, 6, '0', STR_PAD_LEFT);
    $dueDate = date('Y-m-d', strtotime('+7 days'));

    $stmt = $pdo->prepare("
        INSERT INTO invoices 
        (invoice_number, advert_id, amount, due_date, status, created_at) 
        VALUES (?, ?, ?, ?, 'unpaid', NOW())
    ");
    $stmt->execute([$invoiceNumber, $campaignId, $amount, $dueDate]);

    $pdo->commit();

    // Send invoice email (optional, can be done via queue)
    try {
        require_once __DIR__ . '/../../includes/EmailService.php';
        $emailService = new EmailService($pdo);
        
        $emailData = [
            'invoice_number' => $invoiceNumber,
            'company_name' => $data['company_name'] ?? $currentUser['name'],
            'placement' => $data['placement'] ?? 'feed',
            'duration_days' => $durationDays,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'due_date' => $dueDate,
            'amount' => $amount
        ];
        
        $emailService->sendAdvertInvoice(
            $data['contact_email'] ?? $currentUser['email'],
            $emailData
        );
    } catch (Exception $e) {
        error_log("Failed to send invoice email: " . $e->getMessage());
    }

    echo json_encode([
        'success' => true,
        'message' => 'Campaign created successfully',
        'campaign_id' => $campaignId,
        'invoice_number' => $invoiceNumber,
        'images' => $images
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Campaign creation error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to create campaign: ' . $e->getMessage()]);
}
?>
