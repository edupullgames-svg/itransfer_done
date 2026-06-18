<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/EscrowService.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = Auth::id();
$escrowService = new EscrowService($pdo);

$offerId = (int)($_POST['offer_id'] ?? 0);
$bankReference = trim($_POST['bank_reference'] ?? $_POST['transaction_reference'] ?? '');
$paymentMethod = $_POST['payment_method'] ?? 'Bank Transfer';
$senderName = trim($_POST['sender_name'] ?? '');
$senderBank = trim($_POST['sender_bank'] ?? '');
$senderAccount = trim($_POST['sender_account'] ?? '');

if (!$offerId) {
    echo json_encode(['success' => false, 'message' => 'Invalid offer']);
    exit;
}

// Handle file upload - support both 'pop' and 'pop_file' field names
$file = null;
if (isset($_FILES['pop']) && $_FILES['pop']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['pop'];
} elseif (isset($_FILES['pop_file']) && $_FILES['pop_file']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['pop_file'];
}

if (!$file) {
    echo json_encode(['success' => false, 'message' => 'Please upload a valid payment proof']);
    exit;
}

$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];
$maxSize = 10 * 1024 * 1024; // 10MB

if (!in_array($file['type'], $allowedTypes)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Allowed: JPG, PNG, GIF, WEBP, PDF']);
    exit;
}

if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'message' => 'File too large. Maximum 10MB']);
    exit;
}

// Generate unique filename
$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'pop_' . $userId . '_' . $offerId . '_' . time() . '.' . $ext;
$uploadDir = __DIR__ . '/../../assets/uploads/escrow/pop/';

if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$uploadPath = $uploadDir . $filename;
$popUrl = '/assets/uploads/escrow/pop/' . $filename;

if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
    echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        UPDATE escrow_offers SET 
            sender_name = COALESCE(NULLIF(?, ''), sender_name),
            sender_bank = COALESCE(NULLIF(?, ''), sender_bank),
            sender_account = COALESCE(NULLIF(?, ''), sender_account),
            transaction_reference = COALESCE(NULLIF(?, ''), transaction_reference),
            payment_method = ?
        WHERE id = ? AND payer_id = ?
    ");
    $stmt->execute([$senderName, $senderBank, $senderAccount, $bankReference, $paymentMethod, $offerId, $userId]);
} catch (PDOException $e) {
    error_log("Update sender details error: " . $e->getMessage());
}

$result = $escrowService->uploadPaymentProof($offerId, $userId, $popUrl);
echo json_encode($result);
