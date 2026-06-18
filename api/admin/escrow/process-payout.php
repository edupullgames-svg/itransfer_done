<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/EscrowService.php';
require_once __DIR__ . '/../../../includes/ErrorHandler.php';

header('Content-Type: application/json');

ErrorHandler::wrapAPI(function($pdo) {
    if (!isLoggedIn()) {
        ErrorHandler::jsonResponse(false, 'Not authenticated', [], 401);
    }

    $user = getCurrentUser();
    if (!in_array($user['role'], ['admin', 'super_admin', 'sales_admin'])) {
        ErrorHandler::jsonResponse(false, 'Unauthorized - Admin access required', [], 403);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $action = $data['action'] ?? 'legacy';

    $escrowService = new EscrowService($pdo);

    if ($action === 'request') {
        // Request payout for an offer
        $offerId = $data['offer_id'] ?? null;
        
        if (!$offerId) {
            ErrorHandler::jsonResponse(false, 'Offer ID required', [], 400);
        }
        
        $result = $escrowService->processPayout($offerId, $user['id']);
        
        if ($result['success']) {
            // Get payee name for response
            $stmt = $pdo->prepare("SELECT u.name FROM offers o JOIN users u ON o.payee_id = u.id WHERE o.id = ?");
            $stmt->execute([$offerId]);
            $payee = $stmt->fetch();
            
            ErrorHandler::jsonResponse(true, 'Payout requested successfully', [
                'payout_id' => $result['payout_id'],
                'reference' => $result['reference'],
                'net_amount' => $result['net_amount'],
                'payee_name' => $payee['name'] ?? 'Unknown'
            ]);
        } else {
            ErrorHandler::jsonResponse(false, $result['message'] ?? 'Payout request failed', [], 400);
        }
        
    } elseif ($action === 'complete') {
        // Mark payout as paid
        $payoutId = $data['payout_id'] ?? null;
        $txReference = $data['tx_reference'] ?? $data['transaction_reference'] ?? '';
        $receiptUrl = $data['receipt_url'] ?? null;
        
        if (!$payoutId || !$txReference) {
            ErrorHandler::jsonResponse(false, 'Payout ID and transaction reference required', [], 400);
        }
        
        $result = $escrowService->markPayoutPaid($payoutId, $user['id'], $txReference, $receiptUrl);
        
        if ($result['success']) {
            ErrorHandler::jsonResponse(true, $result['message'] ?? 'Payout completed', $result);
        } else {
            ErrorHandler::jsonResponse(false, $result['message'] ?? 'Payout completion failed', [], 400);
        }
    }

    // Legacy flow below
    $offerId = $data['offer_id'] ?? null;
    $transactionReference = $data['transaction_reference'] ?? $data['payout_reference'] ?? '';
    $adminNotes = $data['admin_notes'] ?? '';

    if (!$offerId || !$transactionReference) {
        ErrorHandler::jsonResponse(false, 'Offer ID and transaction reference required', [], 400);
    }

    $pdo->beginTransaction();
    
    // Get offer details - check both payment_confirmed and payment_verified
    $stmt = $pdo->prepare("SELECT * FROM escrow_offers WHERE id = ? AND status IN ('payment_confirmed', 'payment_verified', 'documents_submitted')");
    $stmt->execute([$offerId]);
    $offer = $stmt->fetch();
    
    if (!$offer) {
        $pdo->rollBack();
        ErrorHandler::jsonResponse(false, 'Offer not found or not ready for payout', [], 404);
    }
    
    // Create payout record
    $stmt = $pdo->prepare("
        INSERT INTO escrow_payouts (offer_id, payee_id, amount, payout_reference, processed_by, status, notes, created_at)
        VALUES (?, ?, ?, ?, ?, 'completed', ?, NOW())
    ");
    $stmt->execute([
        $offerId,
        $offer['payee_id'],
        $offer['amount'],
        $transactionReference,
        $user['id'],
        $adminNotes
    ]);
    $payoutId = $pdo->lastInsertId();
    
    // Update offer with payout reference and mark as completed
    $stmt = $pdo->prepare("
        UPDATE escrow_offers 
        SET payout_id = ?,
            status = 'completed',
            payout_processed_at = NOW(),
            admin_notes = CONCAT(IFNULL(admin_notes, ''), '\nPayout processed: ', ?),
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$payoutId, $transactionReference, $offerId]);
    
    // Release escrow hold
    try {
        $stmt = $pdo->prepare("
            UPDATE escrow_holds 
            SET status = 'released', released_at = NOW()
            WHERE offer_id = ? AND status = 'active'
        ");
        $stmt->execute([$offerId]);
    } catch (PDOException $e) {
        ErrorHandler::logError(['type' => 'WARNING', 'message' => 'Escrow hold release failed: ' . $e->getMessage()]);
    }
    
    // Notify payee
    try {
        $pdo->prepare("
            INSERT INTO notifications (user_id, type, title, message, created_at)
            VALUES (?, 'escrow', 'Payout Processed', ?, NOW())
        ")->execute([
            $offer['payee_id'], 
            'Your payout of N$ ' . number_format($offer['amount'], 2) . ' has been processed. Reference: ' . $transactionReference
        ]);
    } catch (PDOException $e) {
        ErrorHandler::logError(['type' => 'WARNING', 'message' => 'Notification failed: ' . $e->getMessage()]);
    }
    
    $pdo->commit();
    
    ErrorHandler::jsonResponse(true, 'Payout processed successfully', [
        'payout_id' => $payoutId,
        'amount' => $offer['amount'],
        'reference' => $transactionReference
    ]);
});
