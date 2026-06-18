<?php
/**
 * Cancel Escrow Transaction
 * POST /api/admin/escrow/cancel.php
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/ActivityLogger.php';
require_once __DIR__ . '/../../../includes/NotificationService.php';
require_once __DIR__ . '/../../../includes/EmailService.php';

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
$reason = trim($data['reason'] ?? '');
$refundRequired = $data['refund_required'] ?? false;

if ($escrowId === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid escrow ID']);
    exit;
}

if (empty($reason)) {
    echo json_encode(['success' => false, 'message' => 'Cancellation reason is required']);
    exit;
}

try {
    // Get escrow details
    $stmt = $pdo->prepare("
        SELECT eo.*, 
               payer.name as payer_name, payer.email as payer_email,
               payee.name as payee_name, payee.email as payee_email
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
    
    // Cannot cancel completed escrows
    if ($escrow['status'] === 'completed') {
        echo json_encode(['success' => false, 'message' => 'Cannot cancel a completed escrow']);
        exit;
    }
    
    $pdo->beginTransaction();
    
    // Update escrow status
    $stmt = $pdo->prepare("
        UPDATE escrow_offers 
        SET status = 'cancelled',
            admin_notes = CONCAT(IFNULL(admin_notes, ''), '\n[', NOW(), '] CANCELLED by ', ?, ': ', ?),
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$admin['name'], $reason, $escrowId]);
    
    // Release any holds
    $stmt = $pdo->prepare("
        UPDATE escrow_holds 
        SET status = 'refunded', 
            released_at = NOW(), 
            released_by = ?,
            notes = ?
        WHERE offer_id = ? AND status = 'held'
    ");
    $stmt->execute([$admin['id'], 'Escrow cancelled: ' . $reason, $escrowId]);
    
    // Log the cancellation
    $stmt = $pdo->prepare("
        INSERT INTO escrow_logs (user_id, action, entity_type, entity_id, metadata, created_at)
        VALUES (?, 'cancel', 'offer', ?, ?, NOW())
    ");
    $stmt->execute([
        $admin['id'], 
        $escrowId, 
        json_encode(['reason' => $reason, 'refund_required' => $refundRequired])
    ]);
    
    $pdo->commit();
    
    // Notify both parties
    $notificationService = new NotificationService($pdo);
    $emailService = new EmailService($pdo);
    
    $notificationService->create(
        $escrow['payer_id'],
        'escrow_cancelled',
        'Escrow Cancelled',
        'Escrow ' . $escrow['offer_reference'] . ' has been cancelled. Reason: ' . $reason,
        ['offer_id' => $escrowId]
    );
    
    $notificationService->create(
        $escrow['payee_id'],
        'escrow_cancelled',
        'Escrow Cancelled',
        'Escrow ' . $escrow['offer_reference'] . ' has been cancelled. Reason: ' . $reason,
        ['offer_id' => $escrowId]
    );
    
    // Log activity
    $logger = new ActivityLogger($pdo);
    $logger->log($admin['id'], 'CANCEL_ESCROW', "Cancelled escrow {$escrow['offer_reference']}: $reason");
    
    echo json_encode([
        'success' => true, 
        'message' => 'Escrow cancelled successfully',
        'refund_required' => $refundRequired
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Cancel escrow error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
