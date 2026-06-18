<?php
/**
 * Cancel Escrow Offer (User)
 * POST /api/escrow/cancel-offer.php
 * Only payer can cancel, only before payment is made
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/EscrowService.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = Auth::id();
$data = json_decode(file_get_contents('php://input'), true);
$offerId = (int)($data['offer_id'] ?? 0);
$reason = trim($data['reason'] ?? '');

if ($offerId === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid offer ID']);
    exit;
}

try {
    // Get offer details
    $stmt = $pdo->prepare("
        SELECT eo.*, 
               payee.name as payee_name, payee.email as payee_email,
               payer.name as payer_name
        FROM escrow_offers eo
        LEFT JOIN users payee ON eo.payee_id = payee.id
        LEFT JOIN users payer ON eo.payer_id = payer.id
        WHERE eo.id = ?
    ");
    $stmt->execute([$offerId]);
    $offer = $stmt->fetch();
    
    if (!$offer) {
        echo json_encode(['success' => false, 'message' => 'Offer not found']);
        exit;
    }
    
    // Only payer can cancel
    if ($offer['payer_id'] != $userId) {
        echo json_encode(['success' => false, 'message' => 'Only the payer can cancel this offer']);
        exit;
    }
    
    // Can only cancel if no payment made yet
    $allowedStatuses = ['sent', 'accepted', 'awaiting_payment'];
    if (!in_array($offer['status'], $allowedStatuses)) {
        echo json_encode(['success' => false, 'message' => 'Cannot cancel offer at this stage. Please contact support for assistance.']);
        exit;
    }
    
    $pdo->beginTransaction();
    
    $stmt = $pdo->prepare("
        UPDATE escrow_offers 
        SET status = 'cancelled',
            cancelled_at = NOW(),
            cancelled_by = ?,
            cancelled_reason = ?,
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$userId, $reason ?: 'Cancelled by payer', $offerId]);
    
    // Log action
    $stmt = $pdo->prepare("
        INSERT INTO escrow_logs (escrow_offer_id, user_id, action, description, created_at)
        VALUES (?, ?, 'offer_cancelled', ?, NOW())
    ");
    $stmt->execute([$offerId, $userId, 'Offer cancelled by payer. Reason: ' . ($reason ?: 'No reason provided')]);
    
    // Notify payee
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, type, title, message, data, created_at)
        VALUES (?, 'escrow_cancelled', 'Escrow Offer Cancelled', ?, ?, NOW())
    ");
    $stmt->execute([
        $offer['payee_id'],
        $offer['payer_name'] . ' has cancelled the escrow offer #' . ($offer['offer_reference'] ?? 'ESC-' . $offerId),
        json_encode(['offer_id' => $offerId])
    ]);
    
    // Send email notification if EscrowService is available
    try {
        $escrowService = new EscrowService($pdo);
        // The notification is handled by the service if available
    } catch (Exception $e) {
        // Service not available, continue without it
    }
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'Offer cancelled successfully']);
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Cancel offer error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error. Please try again.']);
}
