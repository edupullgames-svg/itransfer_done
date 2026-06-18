<?php
/**
 * Process Escrow Refund
 * POST /api/admin/escrow/refund.php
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
if (!in_array($admin['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Only super admins can process refunds']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$escrowId = (int)($data['escrow_id'] ?? 0);
$refundAmount = (float)($data['refund_amount'] ?? 0);
$refundReason = trim($data['reason'] ?? '');
$bankReference = trim($data['bank_reference'] ?? '');

if ($escrowId === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid escrow ID']);
    exit;
}

try {
    // Get escrow details
    $stmt = $pdo->prepare("
        SELECT eo.*, 
               payer.name as payer_name, payer.email as payer_email,
               ubd.bank_name, ubd.account_number, ubd.account_name
        FROM escrow_offers eo
        LEFT JOIN users payer ON eo.payer_id = payer.id
        LEFT JOIN user_bank_details ubd ON eo.payer_id = ubd.user_id
        WHERE eo.id = ?
    ");
    $stmt->execute([$escrowId]);
    $escrow = $stmt->fetch();
    
    if (!$escrow) {
        echo json_encode(['success' => false, 'message' => 'Escrow not found']);
        exit;
    }
    
    // Validate refund amount
    if ($refundAmount <= 0) {
        $refundAmount = $escrow['amount']; // Full refund
    }
    
    if ($refundAmount > $escrow['amount']) {
        echo json_encode(['success' => false, 'message' => 'Refund amount cannot exceed escrow amount']);
        exit;
    }
    
    $pdo->beginTransaction();
    
    // Create refund record in escrow_payouts (as refund type)
    $refundRef = 'REF-' . strtoupper(substr(md5(uniqid()), 0, 8));
    
    $stmt = $pdo->prepare("
        INSERT INTO escrow_payouts (
            payout_reference, offer_id, payee_id, gross_amount, fee_amount, 
            net_amount, bank_account_name, bank_name, bank_account_number,
            status, tx_reference, requested_by, requested_at, created_at
        ) VALUES (?, ?, ?, ?, 0, ?, ?, ?, ?, 'pending', ?, ?, NOW(), NOW())
    ");
    $stmt->execute([
        $refundRef,
        $escrowId,
        $escrow['payer_id'], // Refund goes to payer
        $refundAmount,
        $refundAmount,
        $escrow['account_name'] ?? $escrow['payer_name'],
        $escrow['bank_name'] ?? 'Unknown',
        $escrow['account_number'] ?? 'Unknown',
        $bankReference,
        $admin['id']
    ]);
    
    // Update escrow status
    $stmt = $pdo->prepare("
        UPDATE escrow_offers 
        SET status = 'cancelled',
            admin_notes = CONCAT(IFNULL(admin_notes, ''), '\n[', NOW(), '] REFUND processed: N$', ?, ' - ', ?)
        WHERE id = ?
    ");
    $stmt->execute([number_format($refundAmount, 2), $refundReason, $escrowId]);
    
    // Update holds to refunded
    $stmt = $pdo->prepare("
        UPDATE escrow_holds 
        SET status = 'refunded', 
            released_at = NOW(), 
            released_by = ?
        WHERE offer_id = ?
    ");
    $stmt->execute([$admin['id'], $escrowId]);
    
    $pdo->commit();
    
    // Notify payer
    $notificationService = new NotificationService($pdo);
    $notificationService->create(
        $escrow['payer_id'],
        'escrow_refund',
        'Escrow Refund Initiated',
        'A refund of N$' . number_format($refundAmount, 2) . ' has been initiated for escrow ' . $escrow['offer_reference'],
        ['offer_id' => $escrowId, 'refund_ref' => $refundRef, 'amount' => $refundAmount]
    );
    
    // Log activity
    $logger = new ActivityLogger($pdo);
    $logger->log($admin['id'], 'PROCESS_REFUND', "Refund $refundRef for N$" . number_format($refundAmount, 2) . " - Escrow {$escrow['offer_reference']}");
    
    echo json_encode([
        'success' => true,
        'message' => 'Refund initiated successfully',
        'refund_reference' => $refundRef,
        'amount' => $refundAmount
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Refund error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
