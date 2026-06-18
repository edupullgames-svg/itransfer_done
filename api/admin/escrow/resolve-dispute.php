<?php
/**
 * Resolve Dispute API (Admin)
 * Resolves an escrow dispute
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/EscrowService.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$user = getCurrentUser();
if (!in_array($user['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Admin access required']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$escrowId = (int)($data['escrow_id'] ?? 0);
$disputeId = (int)($data['dispute_id'] ?? 0);
$resolution = trim($data['resolution'] ?? '');
$outcome = $data['outcome'] ?? 'complete'; // complete, refund, partial

if (!$escrowId) {
    echo json_encode(['success' => false, 'message' => 'Invalid escrow ID']);
    exit;
}

if (empty($resolution)) {
    echo json_encode(['success' => false, 'message' => 'Resolution details required']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Get escrow details
    $stmt = $pdo->prepare("SELECT * FROM escrow_offers WHERE id = ?");
    $stmt->execute([$escrowId]);
    $escrow = $stmt->fetch();
    
    if (!$escrow) {
        throw new Exception('Escrow not found');
    }
    
    // Update dispute if disputeId provided
    if ($disputeId) {
        $stmt = $pdo->prepare("
            UPDATE escrow_disputes 
            SET status = 'resolved',
                resolution = ?,
                resolved_by = ?,
                resolved_at = NOW()
            WHERE id = ? AND escrow_id = ?
        ");
        $stmt->execute([$resolution, $user['id'], $disputeId, $escrowId]);
    } else {
        // Resolve all open disputes for this escrow
        $stmt = $pdo->prepare("
            UPDATE escrow_disputes 
            SET status = 'resolved',
                resolution = ?,
                resolved_by = ?,
                resolved_at = NOW()
            WHERE escrow_id = ? AND status IN ('open', 'under_review')
        ");
        $stmt->execute([$resolution, $user['id'], $escrowId]);
    }
    
    // Update escrow status based on outcome
    $newStatus = 'completed';
    if ($outcome === 'refund') {
        $newStatus = 'refunded';
        $stmt = $pdo->prepare("
            UPDATE escrow_offers 
            SET status = 'refunded',
                refunded_at = NOW(),
                refund_amount = amount,
                refund_reason = ?,
                admin_notes = CONCAT(IFNULL(admin_notes, ''), '\n[', NOW(), '] Dispute resolved with refund: ', ?)
            WHERE id = ?
        ");
        $stmt->execute([$resolution, $resolution, $escrowId]);
    } else {
        $stmt = $pdo->prepare("
            UPDATE escrow_offers 
            SET status = 'completed',
                payout_completed_at = NOW(),
                admin_notes = CONCAT(IFNULL(admin_notes, ''), '\n[', NOW(), '] Dispute resolved: ', ?)
            WHERE id = ?
        ");
        $stmt->execute([$resolution, $escrowId]);
    }
    
    // Log the action
    $stmt = $pdo->prepare("
        INSERT INTO escrow_logs (escrow_offer_id, user_id, action, description, created_at)
        VALUES (?, ?, 'dispute_resolved', ?, NOW())
    ");
    $stmt->execute([$escrowId, $user['id'], 'Dispute resolved by admin. Outcome: ' . $outcome . '. Resolution: ' . substr($resolution, 0, 200)]);
    
    // Notify both parties
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, type, title, message, data, created_at)
        VALUES (?, 'escrow_dispute_resolved', 'Dispute Resolved', ?, ?, NOW())
    ");
    
    $message = 'The dispute for escrow #' . ($escrow['offer_reference'] ?? $escrowId) . ' has been resolved.';
    $notifData = json_encode(['escrow_id' => $escrowId, 'outcome' => $outcome]);
    
    $stmt->execute([$escrow['payer_id'], $message, $notifData]);
    $stmt->execute([$escrow['payee_id'], $message, $notifData]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Dispute resolved successfully'
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Resolve dispute error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
