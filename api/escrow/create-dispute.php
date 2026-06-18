<?php
/**
 * Create Dispute API
 * Allows users to raise disputes on escrow transactions
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/EscrowService.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = Auth::id();
$data = json_decode(file_get_contents('php://input'), true);

$escrowId = (int)($data['escrow_id'] ?? 0);
$reason = trim($data['reason'] ?? '');

if (!$escrowId) {
    echo json_encode(['success' => false, 'message' => 'Invalid escrow ID']);
    exit;
}

if (empty($reason)) {
    echo json_encode(['success' => false, 'message' => 'Please provide a reason for the dispute']);
    exit;
}

try {
    // Verify user is part of this escrow
    $stmt = $pdo->prepare("
        SELECT * FROM escrow_offers 
        WHERE id = ? AND (payer_id = ? OR payee_id = ?)
    ");
    $stmt->execute([$escrowId, $userId, $userId]);
    $escrow = $stmt->fetch();
    
    if (!$escrow) {
        echo json_encode(['success' => false, 'message' => 'Escrow not found or access denied']);
        exit;
    }
    
    // Check if dispute can be raised
    $allowedStatuses = ['payment_verified', 'payment_confirmed', 'documents_pending', 'documents_uploaded', 'transfer_complete'];
    if (!in_array($escrow['status'], $allowedStatuses)) {
        echo json_encode(['success' => false, 'message' => 'Dispute cannot be raised at this stage']);
        exit;
    }
    
    // Check if dispute already exists
    $stmt = $pdo->prepare("SELECT id FROM escrow_disputes WHERE escrow_id = ? AND status IN ('open', 'under_review')");
    $stmt->execute([$escrowId]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'A dispute already exists for this escrow']);
        exit;
    }
    
    $pdo->beginTransaction();
    
    // Create dispute record
    $stmt = $pdo->prepare("
        INSERT INTO escrow_disputes (escrow_id, raised_by, reason, status, created_at)
        VALUES (?, ?, ?, 'open', NOW())
    ");
    $stmt->execute([$escrowId, $userId, $reason]);
    $disputeId = $pdo->lastInsertId();
    
    // Update escrow status
    $stmt = $pdo->prepare("UPDATE escrow_offers SET status = 'disputed' WHERE id = ?");
    $stmt->execute([$escrowId]);
    
    // Log the action
    $stmt = $pdo->prepare("
        INSERT INTO escrow_logs (escrow_offer_id, user_id, action, description, created_at)
        VALUES (?, ?, 'dispute_raised', ?, NOW())
    ");
    $stmt->execute([$escrowId, $userId, 'Dispute raised: ' . substr($reason, 0, 200)]);
    
    // Notify admins
    $escrowService = new EscrowService($pdo);
    $escrowService->notifyAdmins(
        'escrow_dispute',
        'New Escrow Dispute',
        'A dispute has been raised for escrow #' . $escrow['offer_reference'],
        ['escrow_id' => $escrowId, 'dispute_id' => $disputeId]
    );
    
    // Notify other party
    $otherPartyId = ($escrow['payer_id'] == $userId) ? $escrow['payee_id'] : $escrow['payer_id'];
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, type, title, message, data, created_at)
        VALUES (?, 'escrow_dispute', 'Dispute Raised', ?, ?, NOW())
    ");
    $stmt->execute([
        $otherPartyId,
        'A dispute has been raised on escrow #' . $escrow['offer_reference'],
        json_encode(['escrow_id' => $escrowId])
    ]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Dispute submitted successfully. Our team will review and contact you.',
        'dispute_id' => $disputeId
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Create dispute error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to submit dispute. Please try again.']);
}
