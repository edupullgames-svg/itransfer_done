<?php
/**
 * Payment Proof Upload API
 * Handles subscription payment proof uploads
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

header('Content-Type: application/json');

// Check authentication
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

// Validate CSRF token
if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$user = Auth::user();
$userId = $user['id'];

// Validate required fields
$planType = $_POST['plan_type'] ?? '';
$amount = $_POST['amount'] ?? 0;

if (empty($planType) || $amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Check if file was uploaded
if (!isset($_FILES['proof']) || $_FILES['proof']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
    exit;
}

$file = $_FILES['proof'];
$allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
$maxSize = 5 * 1024 * 1024; // 5MB

// Validate file type
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, $allowedTypes)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Allowed: JPG, PNG, PDF']);
    exit;
}

// Validate file size
if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'message' => 'File too large. Maximum: 5MB']);
    exit;
}

// Create upload directory
$uploadDir = __DIR__ . '/../../uploads/payment_proofs/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Generate unique filename
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'payment_' . $userId . '_' . time() . '.' . $extension;
$filepath = $uploadDir . $filename;

// Move uploaded file
if (!move_uploaded_file($file['tmp_name'], $filepath)) {
    echo json_encode(['success' => false, 'message' => 'Failed to save file']);
    exit;
}

$proofUrl = BASE_PATH . '/uploads/payment_proofs/' . $filename;

try {
    // Insert payment record
    $stmt = $pdo->prepare("
        INSERT INTO payments (user_id, plan_type, amount, proof_of_payment, status, created_at)
        VALUES (?, ?, ?, ?, 'pending', NOW())
    ");
    $stmt->execute([$userId, $planType, $amount, $proofUrl]);
    $paymentId = $pdo->lastInsertId();
    
    // Create subscription record (pending approval)
    $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
    $stmt = $pdo->prepare("
        INSERT INTO subscriptions (user_id, plan_type, status, expires_at, created_at)
        VALUES (?, ?, 'pending', ?, NOW())
        ON DUPLICATE KEY UPDATE 
            plan_type = VALUES(plan_type),
            status = 'pending',
            expires_at = VALUES(expires_at),
            updated_at = NOW()
    ");
    $stmt->execute([$userId, $planType, $expiresAt]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Payment proof uploaded successfully. Awaiting admin approval.',
        'payment_id' => $paymentId
    ]);
    
} catch (PDOException $e) {
    error_log("Payment proof upload error: " . $e->getMessage());
    @unlink($filepath);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
