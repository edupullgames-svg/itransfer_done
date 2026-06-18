<?php
// API must return JSON only
header('Content-Type: application/json; charset=utf-8');

// Disable HTML errors (production safe)
ini_set('display_errors', 1);
ini_set('log_errors', 1);
error_reporting(E_ALL);

ob_start();

register_shutdown_function(function () {
    $error = error_get_last();
    if ($error !== null) {
        if (ob_get_length()) {
            ob_clean();
        }
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Server error',
            'error' => $error['message']
        ]);
    }
});

// Reject non-POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit;
}

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/CSRF.php';
require_once __DIR__ . '/../../../includes/PricingService.php';

try {
    // Ensure user is logged in (NO redirect allowed)
    if (!Auth::check()) {
        throw new Exception('Authentication required');
    }

    $currentUser = Auth::user();
    if (!$currentUser || !in_array($currentUser['role'], ['admin', 'sales_admin', 'super_admin'])) {
        throw new Exception('Unauthorized access');
    }

// CSRF check
if (!CSRF::validate($_POST['csrf_token'] ?? '')) {
    throw new Exception('Invalid security token. Please refresh and try again.');
}


    
    // Required fields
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
        throw new Exception('Invalid target URL');
    }

    $isSponsored = ($_POST['is_sponsored'] ?? '0') === '1';
    $durationDays = (int) $_POST['duration_days'];

    // Pricing
    $pricingService = new PricingService($pdo);
    $advertType = $isSponsored ? 'sponsored' : 'paid';

    if (!$pricingService->validateDuration($advertType, $durationDays)) {
        throw new Exception('Invalid advert duration');
    }

    $amount = $pricingService->calculateAmount($advertType, $durationDays);

    // Dates
    $startDate = $_POST['start_date'];
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
        throw new Exception('Invalid start date');
    }
    $endDate = date('Y-m-d', strtotime("$startDate + $durationDays days"));

    // Image upload (optional)
    $imageUrl = '';
    if (!empty($_FILES['image_file']) && $_FILES['image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['image_file']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Image upload failed');
        }

        $uploadDir = __DIR__ . '/../../../uploads/adverts/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
            throw new Exception('Invalid image type');
        }

        $fileName = 'ad_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $filePath = $uploadDir . $fileName;

        if (!move_uploaded_file($_FILES['image_file']['tmp_name'], $filePath)) {
            throw new Exception('Failed to save image');
        }

        $imageUrl = '/uploads/adverts/' . $fileName;
    }

    // Status logic
    $activateImmediately = ($_POST['activate_immediately'] ?? '') === 'on';

    if ($isSponsored) {
        $status = 'active';
        $moderationStatus = 'approved';
    } else {
        $status = $activateImmediately ? 'active' : 'pending_payment';
        $moderationStatus = $activateImmediately ? 'approved' : 'pending';
    }

    // Insert advert
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
      INSERT INTO adverts (
    company_name, contact_email, title, placement,
    image_url, target_url, start_date, end_date,
    duration_days, status, moderation_status,
    amount, is_sponsored, created_by
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)

    ");

    $stmt->execute([
        trim($_POST['company_name']),
        $_POST['contact_email'],
        trim($_POST['title']),
        $_POST['placement'],
        $imageUrl,
        $_POST['target_url'] ?? '',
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

    // Invoice for paid adverts
    if (!$isSponsored && $amount > 0) {
        $invoiceNo = 'INV-AD-' . date('Ymd') . '-' . str_pad($advertId, 5, '0', STR_PAD_LEFT);

        $stmt = $pdo->prepare("
            INSERT INTO invoices (
                invoice_number, advert_id, user_id,
                amount, currency, status, due_date, description
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $invoiceNo,
            $advertId,
            $currentUser['id'],
            $amount,
            'NAD',
            $status === 'active' ? 'paid' : 'pending',
            date('Y-m-d', strtotime('+7 days')),
            "Advertisement: {$_POST['title']}"
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => $isSponsored
            ? 'Sponsored advert created and activated'
            : 'Advert created successfully',
        'advert_id' => $advertId,
        'amount' => $amount,
       'csrf_token' => CSRF::regenerate()

    ]);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
