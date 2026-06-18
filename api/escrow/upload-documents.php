<?php
/**
 * Upload Transfer Documents API
 * Allows payee to upload transfer completion documents
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/EscrowService.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$userId = Auth::id();
$escrowId = (int)($_POST['escrow_id'] ?? 0);
$documentType = $_POST['document_type'] ?? 'transfer_proof';
$description = trim($_POST['description'] ?? '');

if (!$escrowId) {
    echo json_encode(['success' => false, 'message' => 'Escrow ID required']);
    exit;
}

// Check if user is part of this escrow (payee)
$escrowService = new EscrowService($GLOBALS['pdo']);
$pdo = $GLOBALS['pdo'];

$stmt = $pdo->prepare("SELECT * FROM escrow_offers WHERE id = ? AND payee_id = ?");
$stmt->execute([$escrowId, $userId]);
$escrow = $stmt->fetch();

if (!$escrow) {
    echo json_encode(['success' => false, 'message' => 'Escrow not found or you are not the payee']);
    exit;
}

// Check status allows document upload
$allowedStatuses = ['payment_verified', 'documents_pending'];
if (!in_array($escrow['status'], $allowedStatuses)) {
    echo json_encode(['success' => false, 'message' => 'Documents cannot be uploaded at this stage']);
    exit;
}

// Handle file upload
if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
    exit;
}

$file = $_FILES['document'];
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];
$maxSize = 10 * 1024 * 1024; // 10MB

if (!in_array($file['type'], $allowedTypes)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Allowed: JPG, PNG, GIF, PDF']);
    exit;
}

if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'message' => 'File too large. Maximum 10MB']);
    exit;
}

// Create upload directory
$uploadDir = __DIR__ . '/../../uploads/escrow/' . $escrowId . '/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Generate unique filename
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = $documentType . '_' . time() . '_' . uniqid() . '.' . $extension;
$filePath = $uploadDir . $filename;
$relativePath = 'uploads/escrow/' . $escrowId . '/' . $filename;

if (!move_uploaded_file($file['tmp_name'], $filePath)) {
    echo json_encode(['success' => false, 'message' => 'Failed to save file']);
    exit;
}

try {
    // Save to escrow_documents table
    $stmt = $pdo->prepare("
        INSERT INTO escrow_documents (escrow_id, document_type, file_path, original_filename, description, uploaded_by, status, created_at)
        VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    $stmt->execute([$escrowId, $documentType, $relativePath, $file['name'], $description, $userId]);
    $documentId = $pdo->lastInsertId();
    
    // Update escrow status if first document
    $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM escrow_documents WHERE escrow_id = ?");
    $stmt->execute([$escrowId]);
    $docCount = $stmt->fetch()['cnt'];
    
    if ($docCount == 1) {
        $stmt = $pdo->prepare("UPDATE escrow_offers SET status = 'documents_pending', documents_uploaded_at = NOW() WHERE id = ?");
        $stmt->execute([$escrowId]);
    }
    
    // Log the action
    $stmt = $pdo->prepare("
        INSERT INTO escrow_logs (escrow_id, user_id, action, details, created_at)
        VALUES (?, ?, 'document_uploaded', ?, NOW())
    ");
    $stmt->execute([$escrowId, $userId, json_encode(['document_id' => $documentId, 'type' => $documentType])]);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Document uploaded successfully',
        'document_id' => $documentId
    ]);
} catch (PDOException $e) {
    error_log("Upload document error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to save document record']);
}
