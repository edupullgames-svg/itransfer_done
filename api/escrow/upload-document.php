<?php
/**
 * Upload Transfer Document (Appointment Letter)
 * POST /api/escrow/upload-document
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/EscrowService.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$user = Auth::user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userPackage = $user['selected_package'] ?? $user['subscription_plan'] ?? 'free';
$isPremium = in_array($userPackage, ['standard', 'premium', 'ultimate']);
if (!$isPremium) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Premium subscription required']);
    exit;
}

$offerId = $_POST['offer_id'] ?? null;
$documentType = $_POST['document_type'] ?? 'appointment_letter';
$newSchoolName = $_POST['new_school_name'] ?? '';
$appointmentDate = $_POST['appointment_date'] ?? null;

if (!$offerId) {
    echo json_encode(['success' => false, 'message' => 'Offer ID is required']);
    exit;
}

// Handle file upload
if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Please upload a valid document']);
    exit;
}

$file = $_FILES['document'];
$allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
$maxSize = 10 * 1024 * 1024; // 10MB

if (!in_array($file['type'], $allowedTypes)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Allowed: JPG, PNG, WebP, PDF']);
    exit;
}

if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'message' => 'File too large. Maximum size is 10MB']);
    exit;
}

$uploadDir = __DIR__ . '/../../assets/uploads/documents/' . date('Y/m');
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Generate unique filename
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'doc_' . $user['id'] . '_' . $offerId . '_' . time() . '.' . $extension;
$filepath = $uploadDir . '/' . $filename;

if (!move_uploaded_file($file['tmp_name'], $filepath)) {
    echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
    exit;
}

$documentUrl = '/assets/uploads/documents/' . date('Y/m') . '/' . $filename;

try {
    $escrowService = new EscrowService($pdo);
    $result = $escrowService->uploadTransferDocument(
        $offerId, 
        $user['id'], 
        $documentType,
        $documentUrl
    );
    
    echo json_encode($result);
} catch (Exception $e) {
    error_log("Upload document error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
