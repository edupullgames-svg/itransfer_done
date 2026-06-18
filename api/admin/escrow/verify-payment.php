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

    $paymentId = $data['payment_id'] ?? null;
    $offerId = $data['offer_id'] ?? null;
    $action = $data['action'] ?? null;
    $approved = $data['approved'] ?? ($action === 'approve');
    $reason = $data['reason'] ?? '';

    // If using new EscrowService with payment_id
    if ($paymentId) {
        $escrowService = new EscrowService($pdo);
        $result = $escrowService->verifyPayment($paymentId, $user['id'], $approved, $reason);
        
        if ($result['success']) {
            ErrorHandler::jsonResponse(true, $result['message'] ?? 'Payment verified successfully', $result);
        } else {
            ErrorHandler::jsonResponse(false, $result['message'] ?? 'Verification failed', $result, 400);
        }
    }

    // Legacy support for offer_id based verification
    if (!$offerId) {
        ErrorHandler::jsonResponse(false, 'Invalid request - payment_id or offer_id required', [], 400);
    }

    if (!$action || !in_array($action, ['approve', 'reject'])) {
        ErrorHandler::jsonResponse(false, 'Invalid action - must be approve or reject', [], 400);
    }

    $escrowService = new EscrowService($pdo);
    
    if ($action === 'approve') {
        // Update offer status to payment_verified
        $stmt = $pdo->prepare("
            UPDATE escrow_offers 
            SET status = 'payment_confirmed',
                pop_verified_at = NOW(),
                pop_verified_by = ?,
                updated_at = NOW()
            WHERE id = ? AND status IN ('payment_uploaded', 'payment_pending', 'awaiting_payment')
        ");
        $stmt->execute([$user['id'], $offerId]);
        
        if ($stmt->rowCount() === 0) {
            ErrorHandler::jsonResponse(false, 'Offer not found or not in pending verification status', [], 404);
        }
        
        // Get offer details for notification
        $stmt = $pdo->prepare("SELECT * FROM escrow_offers WHERE id = ?");
        $stmt->execute([$offerId]);
        $offer = $stmt->fetch();
        
        if ($offer) {
            // Create escrow hold record if table exists
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO escrow_holds (offer_id, amount, status, created_at)
                    VALUES (?, ?, 'active', NOW())
                    ON DUPLICATE KEY UPDATE amount = VALUES(amount), status = 'active'
                ");
                $stmt->execute([$offerId, $offer['amount']]);
            } catch (PDOException $e) {
                // Table may not exist, continue
                ErrorHandler::logError(['type' => 'WARNING', 'message' => 'Escrow holds table issue: ' . $e->getMessage()]);
            }
            
            // Notify both parties
            try {
                $pdo->prepare("
                    INSERT INTO notifications (user_id, type, title, message, created_at)
                    VALUES (?, 'escrow', 'Payment Verified', 'Your payment has been verified. Funds are now held in escrow.', NOW())
                ")->execute([$offer['payer_id']]);
                
                $pdo->prepare("
                    INSERT INTO notifications (user_id, type, title, message, created_at)
                    VALUES (?, 'escrow', 'Payment Received', 'The payer has made payment. Funds are held securely in escrow.', NOW())
                ")->execute([$offer['payee_id']]);
            } catch (PDOException $e) {
                ErrorHandler::logError(['type' => 'WARNING', 'message' => 'Notification failed: ' . $e->getMessage()]);
            }
        }
        
        ErrorHandler::jsonResponse(true, 'Payment verified successfully');
    } else {
        // Reject payment - reset status to awaiting_payment
        $stmt = $pdo->prepare("
            UPDATE escrow_offers 
            SET status = 'awaiting_payment',
                pop_url = NULL,
                pop_uploaded_at = NULL,
                admin_notes = CONCAT(IFNULL(admin_notes, ''), '\nPayment rejected: ', ?),
                updated_at = NOW()
            WHERE id = ? AND status IN ('payment_uploaded', 'payment_pending', 'awaiting_payment')
        ");
        $stmt->execute([$reason, $offerId]);
        
        if ($stmt->rowCount() === 0) {
            ErrorHandler::jsonResponse(false, 'Offer not found or not in pending verification status', [], 404);
        }
        
        // Get offer for notification
        $stmt = $pdo->prepare("SELECT payer_id FROM escrow_offers WHERE id = ?");
        $stmt->execute([$offerId]);
        $offer = $stmt->fetch();
        
        if ($offer) {
            try {
                $pdo->prepare("
                    INSERT INTO notifications (user_id, type, title, message, created_at)
                    VALUES (?, 'escrow', 'Payment Rejected', ?, NOW())
                ")->execute([$offer['payer_id'], 'Your payment proof was rejected. Reason: ' . $reason . '. Please re-upload.']);
            } catch (PDOException $e) {
                ErrorHandler::logError(['type' => 'WARNING', 'message' => 'Notification failed: ' . $e->getMessage()]);
            }
        }
        
        ErrorHandler::jsonResponse(true, 'Payment rejected. User has been notified.');
    }
});
