<?php
/**
 * Verify All Documents for an Escrow
 * POST /api/admin/escrow/verify-documents.php
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/ActivityLogger.php';
require_once __DIR__ . '/../../../includes/NotificationService.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$admin = getCurrentUser();
if (!in_array($admin['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$escrowId = (int)($data['escrow_id'] ?? 0);

if ($escrowId === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid escrow ID']);
    exit;
}

try {
    // Get escrow details
    $stmt = $pdo->prepare("
        SELECT eo.*, payer.name as payer_name, payee.name as payee_name
        FROM escrow_offers eo
        LEFT JOIN users payer ON eo.payer_id = payer.id
        LEFT JOIN users payee ON eo.payee_id = payee.id
        WHERE eo.id = ?
    ");
    $stmt->execute([$escrowId]);
    $escrow = $stmt->fetch();
    
    if (!$escrow) {
        echo json_encode(['success' => false, 'message' => 'Escrow not found']);
        exit;
    }
    
    // Verify all documents in transfer_documents table
    $stmt = $pdo->prepare("
        UPDATE transfer_documents 
        SET status = 'verified', 
            verified_by = ?, 
            verified_at = NOW() 
        WHERE offer_id = ? AND status = 'pending'
    ");
    $stmt->execute([$admin['id'], $escrowId]);
    $verifiedCount = $stmt->rowCount();
    
    // Update escrow status to documents_verified/transfer_verified
    $stmt = $pdo->prepare("
        UPDATE escrow_offers 
        SET status = 'transfer_verified',
            transfer_verified_at = NOW(),
            transfer_verified_by = ?,
            admin_notes = CONCAT(IFNULL(admin_notes, ''), '\n[', NOW(), '] Documents verified by ', ?)
        WHERE id = ?
    ");
    $stmt->execute([$admin['id'], $admin['name'], $escrowId]);
    
    // Notify both parties
    $notificationService = new NotificationService($pdo);
    
    $notificationService->create(
        $escrow['payer_id'],
        'documents_verified',
        'Transfer Documents Verified',
        'All documents for escrow ' . $escrow['offer_reference'] . ' have been verified. The transfer can now proceed.',
        ['offer_id' => $escrowId]
    );
    
    $notificationService->create(
        $escrow['payee_id'],
        'documents_verified',
        'Transfer Documents Verified',
        'All documents for escrow ' . $escrow['offer_reference'] . ' have been verified. Payout will be processed soon.',
        ['offer_id' => $escrowId]
    );
    
    // Log activity
    $logger = new ActivityLogger($pdo);
    $logger->log($admin['id'], 'VERIFY_DOCUMENTS', "Verified $verifiedCount documents for escrow {$escrow['offer_reference']}");
    
    echo json_encode([
        'success' => true, 
        'message' => "Documents verified successfully ($verifiedCount document(s))"
    ]);
    
} catch (Exception $e) {
    error_log("Verify documents error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
