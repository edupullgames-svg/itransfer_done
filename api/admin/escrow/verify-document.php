<?php
/**
 * Verify Transfer Document (Admin/Sales)
 * POST /api/admin/escrow/verify-document
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/EscrowService.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$user = Auth::user();
if (!$user || !in_array($user['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$documentId = $data['document_id'] ?? null;
$approved = $data['approved'] ?? true;
$rejectionReason = $data['rejection_reason'] ?? '';

if (!$documentId) {
    echo json_encode(['success' => false, 'message' => 'Document ID is required']);
    exit;
}

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    
    $escrowService = new EscrowService($pdo);
    $result = $escrowService->verifyDocument($documentId, $user['id'], $approved, $rejectionReason);
    
    echo json_encode($result);
} catch (Exception $e) {
    error_log("Verify document error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
