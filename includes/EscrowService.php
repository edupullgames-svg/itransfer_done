<?php
require_once __DIR__ . '/EmailService.php';
require_once __DIR__ . '/NotificationService.php';

class EscrowService {
    private $pdo;
    private $platformFeePercentage = 5.0;
    private $minPlatformFee = 50;
    private $emailService;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->emailService = new EmailService($pdo);
    }
    
    /**
     * Check if user has premium subscription
     * @param int $userId
     * @return bool
     */
    public function isPremiumUser($userId) {
        try {
            // First check user's selected_package
            $stmt = $this->pdo->prepare("
                SELECT selected_package FROM users WHERE id = ? AND status = 'active'
            ");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && in_array($user['selected_package'], ['premium', 'ultimate'])) {
                // Verify subscription is active
                $stmt = $this->pdo->prepare("
                    SELECT COUNT(*) FROM subscriptions 
                    WHERE user_id = ? 
                    AND plan IN ('premium', 'ultimate') 
                    AND status = 'active'
                    AND (end_date IS NULL OR end_date > NOW())
                ");
                $stmt->execute([$userId]);
                return $stmt->fetchColumn() > 0;
            }
            
            return false;
        } catch (Exception $e) {
            error_log("EscrowService::isPremiumUser error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create a new escrow offer
     */
    public function createOffer($payerId, $payeeId, $amount, $notes = null, $deadline = null, $conversationId = null) {
        try {
            // Calculate fees
            $platformFee = max(round($amount * ($this->platformFeePercentage / 100), 2), $this->minPlatformFee);
            $netAmount = $amount - $platformFee;
            
            // Generate unique reference
            $reference = 'ESC-' . strtoupper(substr(md5(uniqid()), 0, 8));
            
            $stmt = $this->pdo->prepare("
                INSERT INTO escrow_offers (
                    offer_reference, payer_id, payee_id, amount, platform_fee, net_amount,
                    status, notes, deadline, conversation_id, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, 'sent', ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $reference, $payerId, $payeeId, $amount, $platformFee, $netAmount,
                $notes, $deadline, $conversationId
            ]);
            
            $offerId = $this->pdo->lastInsertId();
            
            // Get user details
            $payer = $this->getUserById($payerId);
            $payee = $this->getUserById($payeeId);
            
            // Create in-app notification for payee
            $this->createNotification(
                $payeeId,
                'escrow_offer',
                'New Escrow Offer Received',
                $payer['name'] . ' sent you an escrow offer of N$' . number_format($amount, 2),
                ['offer_id' => $offerId, 'reference' => $reference]
            );
            
            // Send email notification
            if ($payee && !empty($payee['email'])) {
                $this->emailService->send($payee['email'], 'New Escrow Offer Received', 'escrow_offer_received', [
                    'name' => $payee['name'],
                    'sender_name' => $payer['name'],
                    'reference' => $reference,
                    'amount' => $amount,
                    'platform_fee' => $platformFee,
                    'net_amount' => $netAmount,
                    'notes' => $notes
                ]);
            }
            
            // Log the action
            $this->logAction($offerId, $payerId, 'offer_created', 'Escrow offer created');
            
            return [
                'success' => true,
                'offer_id' => $offerId,
                'reference' => $reference,
                'amount' => $amount,
                'platform_fee' => $platformFee,
                'net_amount' => $netAmount
            ];
            
        } catch (Exception $e) {
            error_log("EscrowService::createOffer error: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Accept an escrow offer
     */
    public function acceptOffer($offerId, $userId) {
        try {
            $offer = $this->getOfferById($offerId);
            
            if (!$offer) {
                throw new Exception('Offer not found');
            }
            
            if ($offer['payee_id'] != $userId) {
                throw new Exception('You are not authorized to accept this offer');
            }
            
            if ($offer['status'] !== 'sent') {
                throw new Exception('This offer cannot be accepted');
            }
            
            $stmt = $this->pdo->prepare("
                UPDATE escrow_offers 
                SET status = 'accepted', accepted_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$offerId]);
            
            // Get bank details for email
            $bankDetails = $this->getBankDetails();
            
            // Get user details
            $payer = $this->getUserById($offer['payer_id']);
            $payee = $this->getUserById($offer['payee_id']);
            
            // Notify payer
            $this->createNotification(
                $offer['payer_id'],
                'escrow_accepted',
                'Escrow Offer Accepted',
                $payee['name'] . ' accepted your escrow offer. Please proceed with payment.',
                ['offer_id' => $offerId, 'reference' => $offer['offer_reference']]
            );
            
            $this->emailService->send($payer['email'], 'Escrow Offer Accepted - Make Payment', 'escrow_offer_accepted', [
                'name' => $payer['name'],
                'accepter_name' => $payee['name'],
                'reference' => $offer['offer_reference'],
                'amount' => $offer['amount'],
                'bank_name' => $bankDetails['bank_name'] ?? 'First National Bank',
                'account_name' => $bankDetails['account_holder'] ?? 'iTransfer Namibia',
                'account_number' => $bankDetails['account_number'] ?? '62345678901'
            ]);
            
            $this->logAction($offerId, $userId, 'offer_accepted', 'Offer accepted by payee');
            
            return ['success' => true, 'message' => 'Offer accepted successfully'];
            
        } catch (Exception $e) {
            error_log("EscrowService::acceptOffer error: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Reject an escrow offer
     */
    public function rejectOffer($offerId, $userId, $reason = null) {
        try {
            $offer = $this->getOfferById($offerId);
            
            if (!$offer) {
                throw new Exception('Offer not found');
            }
            
            if ($offer['payee_id'] != $userId) {
                throw new Exception('You are not authorized to reject this offer');
            }
            
            $stmt = $this->pdo->prepare("
                UPDATE escrow_offers 
                SET status = 'rejected', rejection_reason = ?, rejected_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$reason, $offerId]);
            
            // Notify payer
            $payer = $this->getUserById($offer['payer_id']);
            $payee = $this->getUserById($offer['payee_id']);
            
            $this->createNotification(
                $offer['payer_id'],
                'escrow_rejected',
                'Escrow Offer Rejected',
                $payee['name'] . ' rejected your escrow offer.' . ($reason ? ' Reason: ' . $reason : ''),
                ['offer_id' => $offerId]
            );
            
            $this->logAction($offerId, $userId, 'offer_rejected', 'Offer rejected: ' . $reason);
            
            return ['success' => true, 'message' => 'Offer rejected'];
            
        } catch (Exception $e) {
            error_log("EscrowService::rejectOffer error: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Upload proof of payment
     */
    public function uploadPaymentProof($offerId, $userId, $popUrl) {
        try {
            $offer = $this->getOfferById($offerId);
            
            if (!$offer) {
                throw new Exception('Offer not found');
            }
            
            if ($offer['payer_id'] != $userId) {
                throw new Exception('Only the payer can upload payment proof');
            }
            
            if (!in_array($offer['status'], ['accepted', 'awaiting_payment'])) {
                throw new Exception('Cannot upload payment proof at this stage');
            }
            
            $stmt = $this->pdo->prepare("
                UPDATE escrow_offers 
                SET pop_url = ?, pop_uploaded_at = NOW(), status = 'payment_uploaded' 
                WHERE id = ?
            ");
            $stmt->execute([$popUrl, $offerId]);
            
            // Notify admins
            $this->notifyAdmins(
                'escrow_pop_uploaded',
                'New Payment Proof Uploaded',
                'Escrow ' . $offer['offer_reference'] . ' has new payment proof awaiting verification',
                ['offer_id' => $offerId, 'amount' => $offer['amount']]
            );
            
            // Notify payee
            $payer = $this->getUserById($offer['payer_id']);
            $this->createNotification(
                $offer['payee_id'],
                'escrow_pop_uploaded',
                'Payment Proof Uploaded',
                $payer['name'] . ' has uploaded payment proof for escrow ' . $offer['offer_reference'],
                ['offer_id' => $offerId]
            );
            
            $this->logAction($offerId, $userId, 'pop_uploaded', 'Payment proof uploaded');
            
            return ['success' => true, 'message' => 'Payment proof uploaded successfully'];
            
        } catch (Exception $e) {
            error_log("EscrowService::uploadPaymentProof error: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Verify payment (Admin/Sales only)
     */
    public function verifyPayment($offerId, $adminId, $approved, $notes = null) {
        try {
            $offer = $this->getOfferById($offerId);
            
            if (!$offer) {
                throw new Exception('Offer not found');
            }
            
            if ($offer['status'] !== 'payment_uploaded') {
                throw new Exception('No payment proof to verify');
            }
            
            $newStatus = $approved ? 'payment_verified' : 'awaiting_payment';
            
            $stmt = $this->pdo->prepare("
                UPDATE escrow_offers 
                SET status = ?, 
                    pop_verified_at = ?, 
                    pop_verified_by = ?,
                    admin_notes = CONCAT(IFNULL(admin_notes, ''), ?)
                WHERE id = ?
            ");
            $stmt->execute([
                $newStatus,
                $approved ? date('Y-m-d H:i:s') : null,
                $approved ? $adminId : null,
                "\n[" . date('Y-m-d H:i:s') . "] " . ($approved ? 'Approved' : 'Rejected') . ": " . $notes,
                $offerId
            ]);
            
            // Get user details
            $payer = $this->getUserById($offer['payer_id']);
            $payee = $this->getUserById($offer['payee_id']);
            
            if ($approved) {
                // Notify both parties
                $this->createNotification(
                    $offer['payer_id'],
                    'payment_verified',
                    'Payment Verified',
                    'Your payment for escrow ' . $offer['offer_reference'] . ' has been verified',
                    ['offer_id' => $offerId]
                );
                
                $this->createNotification(
                    $offer['payee_id'],
                    'payment_verified',
                    'Payment Verified',
                    'Payment for escrow ' . $offer['offer_reference'] . ' has been verified. Please upload your transfer documents.',
                    ['offer_id' => $offerId]
                );
                
                $this->emailService->send($payer['email'], 'Payment Verified - Escrow ' . $offer['offer_reference'], 'escrow_payment_verified', [
                    'name' => $payer['name'],
                    'reference' => $offer['offer_reference'],
                    'amount' => $offer['amount']
                ]);
                
                $this->emailService->send($payee['email'], 'Payment Verified - Upload Documents', 'escrow_payment_verified', [
                    'name' => $payee['name'],
                    'reference' => $offer['offer_reference'],
                    'amount' => $offer['amount']
                ]);
            } else {
                // Notify payer of rejection
                $this->createNotification(
                    $offer['payer_id'],
                    'payment_rejected',
                    'Payment Proof Rejected',
                    'Your payment proof was rejected. ' . ($notes ? 'Reason: ' . $notes : 'Please upload a valid proof.'),
                    ['offer_id' => $offerId]
                );
            }
            
            $this->logAction($offerId, $adminId, $approved ? 'payment_verified' : 'payment_rejected', $notes);
            
            return ['success' => true, 'message' => $approved ? 'Payment verified' : 'Payment rejected'];
            
        } catch (Exception $e) {
            error_log("EscrowService::verifyPayment error: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Upload transfer document
     */
    public function uploadTransferDocument($offerId, $userId, $documentType, $documentUrl) {
        try {
            $offer = $this->getOfferById($offerId);
            
            if (!$offer) {
                throw new Exception('Offer not found');
            }
            
            if ($offer['payer_id'] != $userId && $offer['payee_id'] != $userId) {
                throw new Exception('You are not part of this escrow');
            }
            
            $role = ($offer['payer_id'] == $userId) ? 'payer' : 'payee';
            
            // Insert document record
            $stmt = $this->pdo->prepare("
                INSERT INTO transfer_documents (
                    escrow_offer_id, user_id, user_role, document_type, document_url, created_at
                ) VALUES (?, ?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE document_url = VALUES(document_url), created_at = NOW()
            ");
            $stmt->execute([$offerId, $userId, $role, $documentType, $documentUrl]);
            
            // Check if both parties have uploaded documents
            $stmt = $this->pdo->prepare("
                SELECT COUNT(DISTINCT user_role) as count 
                FROM transfer_documents 
                WHERE escrow_offer_id = ?
            ");
            $stmt->execute([$offerId]);
            $docCount = $stmt->fetch()['count'];
            
            if ($docCount >= 2) {
                // Update offer status
                $stmt = $this->pdo->prepare("UPDATE escrow_offers SET status = 'documents_uploaded' WHERE id = ?");
                $stmt->execute([$offerId]);
                
                // Notify admins
                $this->notifyAdmins(
                    'documents_ready',
                    'Escrow Documents Ready for Review',
                    'Both parties have uploaded documents for escrow ' . $offer['offer_reference'],
                    ['offer_id' => $offerId]
                );
            } else {
                $stmt = $this->pdo->prepare("UPDATE escrow_offers SET status = 'documents_pending' WHERE id = ?");
                $stmt->execute([$offerId]);
            }
            
            $this->logAction($offerId, $userId, 'document_uploaded', "Uploaded $documentType as $role");
            
            return ['success' => true, 'message' => 'Document uploaded successfully'];
            
        } catch (Exception $e) {
            error_log("EscrowService::uploadTransferDocument error: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Complete transfer (Admin only)
     */
    public function completeTransfer($offerId, $adminId) {
        try {
            $offer = $this->getOfferById($offerId);
            
            if (!$offer) {
                throw new Exception('Offer not found');
            }
            
            $stmt = $this->pdo->prepare("
                UPDATE escrow_offers 
                SET status = 'transfer_complete', 
                    transfer_completed_at = NOW(),
                    completed_by = ?
                WHERE id = ?
            ");
            $stmt->execute([$adminId, $offerId]);
            
            // Get user details
            $payer = $this->getUserById($offer['payer_id']);
            $payee = $this->getUserById($offer['payee_id']);
            
            // Notify both parties
            $this->createNotification(
                $offer['payer_id'],
                'transfer_complete',
                'Transfer Complete!',
                'Your transfer for escrow ' . $offer['offer_reference'] . ' has been marked as complete.',
                ['offer_id' => $offerId]
            );
            
            $this->createNotification(
                $offer['payee_id'],
                'transfer_complete',
                'Transfer Complete - Payout Pending!',
                'Transfer complete! Your payout of N$' . number_format($offer['net_amount'], 2) . ' will be processed soon.',
                ['offer_id' => $offerId]
            );
            
            $this->emailService->send($payer['email'], 'Transfer Complete - ' . $offer['offer_reference'], 'escrow_transfer_complete', [
                'name' => $payer['name'],
                'reference' => $offer['offer_reference'],
                'amount' => $offer['amount'],
                'platform_fee' => $offer['platform_fee'],
                'net_amount' => $offer['net_amount'],
                'is_recipient' => false
            ]);
            
            $this->emailService->send($payee['email'], 'Transfer Complete - Payout Pending', 'escrow_transfer_complete', [
                'name' => $payee['name'],
                'reference' => $offer['offer_reference'],
                'amount' => $offer['amount'],
                'platform_fee' => $offer['platform_fee'],
                'net_amount' => $offer['net_amount'],
                'is_recipient' => true
            ]);
            
            $this->logAction($offerId, $adminId, 'transfer_completed', 'Transfer marked as complete');
            
            return ['success' => true, 'message' => 'Transfer completed successfully'];
            
        } catch (Exception $e) {
            error_log("EscrowService::completeTransfer error: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Initiate payout (Admin only)
     */
    public function initiatePayout($offerId, $adminId, $payoutReference) {
        try {
            $offer = $this->getOfferById($offerId);
            
            if (!$offer) {
                throw new Exception('Offer not found');
            }
            
            if ($offer['status'] !== 'transfer_complete') {
                throw new Exception('Transfer must be complete before payout');
            }
            
            // Get payee bank details
            $stmt = $this->pdo->prepare("SELECT * FROM user_bank_details WHERE user_id = ?");
            $stmt->execute([$offer['payee_id']]);
            $bankDetails = $stmt->fetch();
            
            if (!$bankDetails) {
                throw new Exception('Payee has no bank details on file');
            }
            
            // Create payout record
            $stmt = $this->pdo->prepare("
                INSERT INTO escrow_payouts (
                    escrow_offer_id, payee_id, amount, bank_name, account_number, account_holder,
                    payout_reference, status, initiated_by, initiated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW())
            ");
            $stmt->execute([
                $offerId,
                $offer['payee_id'],
                $offer['net_amount'],
                $bankDetails['bank_name'],
                $bankDetails['account_number'],
                $bankDetails['account_holder_name'],
                $payoutReference,
                $adminId
            ]);
            
            // Update offer status
            $stmt = $this->pdo->prepare("UPDATE escrow_offers SET status = 'payout_initiated' WHERE id = ?");
            $stmt->execute([$offerId]);
            
            // Get payee details
            $payee = $this->getUserById($offer['payee_id']);
            
            // Notify payee
            $this->createNotification(
                $offer['payee_id'],
                'payout_initiated',
                'Payout Initiated!',
                'Your payout of N$' . number_format($offer['net_amount'], 2) . ' has been initiated.',
                ['offer_id' => $offerId]
            );
            
            $this->emailService->send($payee['email'], 'Payout Initiated - ' . $offer['offer_reference'], 'escrow_payout_initiated', [
                'name' => $payee['name'],
                'reference' => $offer['offer_reference'],
                'amount' => $offer['net_amount'],
                'bank_name' => $bankDetails['bank_name'],
                'account_number' => $bankDetails['account_number']
            ]);
            
            $this->logAction($offerId, $adminId, 'payout_initiated', 'Payout initiated: ' . $payoutReference);
            
            return ['success' => true, 'message' => 'Payout initiated successfully'];
            
        } catch (Exception $e) {
            error_log("EscrowService::initiatePayout error: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Complete payout (Admin only)
     */
    public function completePayout($offerId, $adminId) {
        try {
            $offer = $this->getOfferById($offerId);
            
            if (!$offer) {
                throw new Exception('Offer not found');
            }
            
            // Update payout record
            $stmt = $this->pdo->prepare("
                UPDATE escrow_payouts 
                SET status = 'completed', completed_at = NOW() 
                WHERE escrow_offer_id = ?
            ");
            $stmt->execute([$offerId]);
            
            // Update offer status
            $stmt = $this->pdo->prepare("
                UPDATE escrow_offers 
                SET status = 'completed', payout_completed_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$offerId]);
            
            // Notify payee
            $this->createNotification(
                $offer['payee_id'],
                'payout_complete',
                'Payout Complete!',
                'Your payout of N$' . number_format($offer['net_amount'], 2) . ' has been completed.',
                ['offer_id' => $offerId]
            );
            
            $this->logAction($offerId, $adminId, 'payout_completed', 'Payout completed');
            
            return ['success' => true, 'message' => 'Payout completed'];
            
        } catch (Exception $e) {
            error_log("EscrowService::completePayout error: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Get offer by ID
     */
    public function getOfferById($offerId) {
        $stmt = $this->pdo->prepare("SELECT * FROM escrow_offers WHERE id = ?");
        $stmt->execute([$offerId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get offers for a user
     */
    public function getUserOffers($userId, $status = null) {
        $sql = "
            SELECT eo.*, 
                   payer.name as payer_name, payer.email as payer_email,
                   payee.name as payee_name, payee.email as payee_email
            FROM escrow_offers eo
            JOIN users payer ON eo.payer_id = payer.id
            JOIN users payee ON eo.payee_id = payee.id
            WHERE (eo.payer_id = ? OR eo.payee_id = ?)
        ";
        
        $params = [$userId, $userId];
        
        if ($status) {
            $sql .= " AND eo.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY eo.created_at DESC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get all offers (Admin)
     */
    public function getAllOffers($status = null, $limit = 50) {
        $sql = "
            SELECT eo.*, 
                   payer.name as payer_name, payer.email as payer_email,
                   payee.name as payee_name, payee.email as payee_email
            FROM escrow_offers eo
            JOIN users payer ON eo.payer_id = payer.id
            JOIN users payee ON eo.payee_id = payee.id
        ";
        
        $params = [];
        
        if ($status) {
            $sql .= " WHERE eo.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY eo.created_at DESC LIMIT ?";
        $params[] = (int)$limit;
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get escrow statistics
     */
    public function getStatistics() {
        $stats = [];
        
        // Total escrow value
        $stmt = $this->pdo->query("SELECT SUM(amount) as total FROM escrow_offers WHERE status NOT IN ('rejected', 'cancelled', 'expired')");
        $stats['total_escrow_value'] = $stmt->fetch()['total'] ?? 0;
        
        // Pending verifications
        $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM escrow_offers WHERE status = 'payment_uploaded'");
        $stats['pending_verifications'] = $stmt->fetch()['count'] ?? 0;
        
        // Funds on hold
        $stmt = $this->pdo->query("SELECT SUM(amount) as total FROM escrow_offers WHERE status IN ('payment_verified', 'documents_pending', 'documents_uploaded', 'transfer_complete')");
        $stats['funds_on_hold'] = $stmt->fetch()['total'] ?? 0;
        
        // Pending payouts
        $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM escrow_offers WHERE status = 'transfer_complete'");
        $stats['pending_payouts'] = $stmt->fetch()['count'] ?? 0;
        
        // Completed this month
        $stmt = $this->pdo->query("SELECT COUNT(*) as count, SUM(amount) as total FROM escrow_offers WHERE status = 'completed' AND MONTH(payout_completed_at) = MONTH(NOW())");
        $row = $stmt->fetch();
        $stats['completed_this_month'] = $row['count'] ?? 0;
        $stats['completed_value_this_month'] = $row['total'] ?? 0;
        
        // Platform fees earned
        $stmt = $this->pdo->query("SELECT SUM(platform_fee) as total FROM escrow_offers WHERE status = 'completed'");
        $stats['total_fees_earned'] = $stmt->fetch()['total'] ?? 0;
        
        return $stats;
    }
    
    /**
     * Get escrow statistics for admin views
     */
    public function getStats() {
        try {
            $stats = [];
            
            // Pending offers (sent status)
            $stmt = $this->pdo->query("SELECT COUNT(*) FROM escrow_offers WHERE status = 'sent'");
            $stats['pending_offers'] = (int)$stmt->fetchColumn();
            
            // POPs pending verification (payment_uploaded or payment_pending status)
            $stmt = $this->pdo->query("SELECT COUNT(*) FROM escrow_offers WHERE status IN ('payment_uploaded', 'payment_pending')");
            $stats['pops_pending'] = (int)$stmt->fetchColumn();
            
            // Funds on hold
            $stmt = $this->pdo->query("SELECT COALESCE(SUM(amount), 0) FROM escrow_offers WHERE status IN ('payment_confirmed', 'awaiting_confirmation', 'payment_verified', 'documents_pending', 'documents_uploaded', 'transfer_complete')");
            $stats['funds_on_hold'] = (float)$stmt->fetchColumn();
            
            // Awaiting confirmation from payee
            $stmt = $this->pdo->query("SELECT COUNT(*) FROM escrow_offers WHERE status IN ('awaiting_confirmation', 'payment_confirmed')");
            $stats['awaiting_confirmation'] = (int)$stmt->fetchColumn();
            
            // Payouts pending (transfer complete but not paid out)
            $stmt = $this->pdo->query("SELECT COUNT(*) FROM escrow_offers WHERE status = 'transfer_complete'");
            $stats['payouts_pending'] = (int)$stmt->fetchColumn();
            
            // Disputes
            try {
                $stmt = $this->pdo->query("SELECT COUNT(*) FROM escrow_disputes WHERE status IN ('open', 'under_review')");
                $stats['disputes'] = (int)$stmt->fetchColumn();
            } catch (PDOException $e) {
                $stats['disputes'] = 0;
            }
            
            // Total completed
            $stmt = $this->pdo->query("SELECT COUNT(*) FROM escrow_offers WHERE status = 'completed'");
            $stats['total_completed'] = (int)$stmt->fetchColumn();
            
            // Total volume for sales escrow view
            $stmt = $this->pdo->query("SELECT COALESCE(SUM(amount), 0) FROM escrow_offers WHERE status = 'completed'");
            $stats['total_volume'] = (float)$stmt->fetchColumn();
            
            // Total fees for sales escrow view
            $stmt = $this->pdo->query("SELECT COALESCE(SUM(platform_fee), 0) FROM escrow_offers WHERE status = 'completed'");
            $stats['total_fees'] = (float)$stmt->fetchColumn();
            
            return $stats;
            
        } catch (PDOException $e) {
            error_log("EscrowService::getStats error: " . $e->getMessage());
            return [
                'pending_offers' => 0,
                'pops_pending' => 0,
                'funds_on_hold' => 0,
                'awaiting_confirmation' => 0,
                'payouts_pending' => 0,
                'disputes' => 0,
                'total_completed' => 0,
                'total_volume' => 0,
                'total_fees' => 0
            ];
        }
    }
    
    /**
     * Get user by ID
     */
    private function getUserById($userId) {
        $stmt = $this->pdo->prepare("SELECT id, name, email, phone FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get bank details from settings
     */
    public function getBankDetails() {
        try {
            $stmt = $this->pdo->query("SELECT key_name, value FROM settings WHERE key_name LIKE 'escrow_bank_%'");
            $settings = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $key = str_replace('escrow_bank_', '', $row['key_name']);
                $settings[$key] = $row['value'];
            }
            
            // Return defaults if no settings found
            if (empty($settings)) {
                return [
                    'bank_name' => 'First National Bank',
                    'account_holder' => 'iTransfer Namibia',
                    'account_number' => '62345678901',
                    'branch' => '280172',
                    'swift' => 'FIABORWIND',
                    'account_type' => 'Business Cheque'
                ];
            }
            
            return $settings;
        } catch (Exception $e) {
            error_log("getBankDetails error: " . $e->getMessage());
            return [
                'bank_name' => 'First National Bank',
                'account_holder' => 'iTransfer Namibia',
                'account_number' => '62345678901',
                'branch' => '280172',
                'swift' => 'FIABORWIND',
                'account_type' => 'Business Cheque'
            ];
        }
    }
    
    /**
     * Get offers for a specific user (as payer or payee)
     */
    public function getOffersByUser($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT eo.*, 
                       payer.name as payer_name, payer.email as payer_email,
                       payee.name as payee_name, payee.email as payee_email
                FROM escrow_offers eo
                LEFT JOIN users payer ON eo.payer_id = payer.id
                LEFT JOIN users payee ON eo.payee_id = payee.id
                WHERE eo.payer_id = ? OR eo.payee_id = ?
                ORDER BY eo.created_at DESC
            ");
            $stmt->execute([$userId, $userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getOffersByUser error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get escrow statistics for user display
     */
    public function getEscrowStats() {
        try {
            $stats = [];
            
            $stmt = $this->pdo->query("SELECT COUNT(*) FROM escrow_offers WHERE status NOT IN ('cancelled', 'rejected', 'expired')");
            $stats['total_offers'] = (int)$stmt->fetchColumn();
            
            $stmt = $this->pdo->query("SELECT COALESCE(SUM(amount), 0) FROM escrow_offers WHERE status IN ('payment_verified', 'documents_pending', 'documents_uploaded', 'transfer_complete')");
            $stats['funds_in_escrow'] = (float)$stmt->fetchColumn();
            
            $stmt = $this->pdo->query("SELECT COUNT(*) FROM escrow_offers WHERE status = 'completed'");
            $stats['completed_transfers'] = (int)$stmt->fetchColumn();
            
            return $stats;
        } catch (PDOException $e) {
            error_log("getEscrowStats error: " . $e->getMessage());
            return ['total_offers' => 0, 'funds_in_escrow' => 0, 'completed_transfers' => 0];
        }
    }

    /**
     * Get bank details for a specific user
     */
    public function getUserBankDetails($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT bank_name, account_holder, account_number, branch_code, account_type
                FROM user_bank_details 
                WHERE user_id = ?
                ORDER BY created_at DESC
                LIMIT 1
            ");
            $stmt->execute([$userId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ?: null;
        } catch (PDOException $e) {
            // Table may not exist yet - return null gracefully
            error_log("getUserBankDetails: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Save or update user's bank details
     * Added new method for saving bank details
     */
    public function saveUserBankDetails($userId, $bankData) {
        try {
            // Check if user already has bank details
            $stmt = $this->pdo->prepare("SELECT id FROM user_bank_details WHERE user_id = ?");
            $stmt->execute([$userId]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                $stmt = $this->pdo->prepare("
                    UPDATE user_bank_details 
                    SET bank_name = ?, 
                        account_holder = ?, 
                        account_number = ?, 
                        branch_code = ?, 
                        account_type = ?,
                        updated_at = NOW()
                    WHERE user_id = ?
                ");
                $stmt->execute([
                    $bankData['bank_name'] ?? '',
                    $bankData['account_holder'] ?? '',
                    $bankData['account_number'] ?? '',
                    $bankData['branch_code'] ?? '',
                    $bankData['account_type'] ?? 'savings',
                    $userId
                ]);
            } else {
                $stmt = $this->pdo->prepare("
                    INSERT INTO user_bank_details 
                    (user_id, bank_name, account_holder, account_number, branch_code, account_type, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
                ");
                $stmt->execute([
                    $userId,
                    $bankData['bank_name'] ?? '',
                    $bankData['account_holder'] ?? '',
                    $bankData['account_number'] ?? '',
                    $bankData['branch_code'] ?? '',
                    $bankData['account_type'] ?? 'savings'
                ]);
            }
            
            return ['success' => true, 'message' => 'Bank details saved'];
            
        } catch (PDOException $e) {
            error_log("saveUserBankDetails error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to save bank details'];
        }
    }

    /**
     * Get pending payouts that need to be processed
     */
    public function getPendingPayouts() {
        try {
            $stmt = $this->pdo->query("
                SELECT eo.*, 
                       payee.name as payee_name, 
                       payee.email as payee_email,
                       payee.phone as payee_phone,
                       ubd.bank_name, ubd.account_holder, ubd.account_number, ubd.branch_code,
                       (eo.amount - COALESCE(eo.platform_fee, 0)) as net_amount
                FROM escrow_offers eo
                LEFT JOIN users payee ON eo.payee_id = payee.id
                LEFT JOIN user_bank_details ubd ON eo.payee_id = ubd.user_id
                WHERE eo.status IN ('transfer_complete', 'awaiting_confirmation', 'documents_verified')
                ORDER BY eo.updated_at ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getPendingPayouts error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Log escrow action
     */
    private function logAction($offerId, $userId, $action, $details = null) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO escrow_logs (escrow_offer_id, user_id, action, details, created_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$offerId, $userId, $action, $details]);
        } catch (Exception $e) {
            error_log("EscrowService::logAction error: " . $e->getMessage());
        }
    }
    
    /**
     * Create in-app notification
     */
    private function createNotification($userId, $type, $title, $message, $data = []) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO notifications (user_id, type, title, message, data, is_read, created_at)
                VALUES (?, ?, ?, ?, ?, 0, NOW())
            ");
            $stmt->execute([$userId, $type, $title, $message, json_encode($data)]);
        } catch (Exception $e) {
            error_log("EscrowService::createNotification error: " . $e->getMessage());
        }
    }
    
    /**
     * Notify all admins
     */
    private function notifyAdmins($type, $title, $message, $data = []) {
        try {
            $stmt = $this->pdo->query("SELECT id FROM users WHERE role IN ('admin', 'super_admin', 'sales_admin') AND status = 'active'");
            while ($admin = $stmt->fetch()) {
                $this->createNotification($admin['id'], $type, $title, $message, $data);
            }
        } catch (Exception $e) {
            error_log("EscrowService::notifyAdmins error: " . $e->getMessage());
        }
    }

    
    /**
     * Get offers SENT by user (user is the payer)
     */
    public function getSentOffers($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT eo.*, 
                       payer.name as payer_name, payer.email as payer_email, payer.avatar as payer_avatar,
                       payee.name as payee_name, payee.email as payee_email, payee.avatar as payee_avatar
                FROM escrow_offers eo
                LEFT JOIN users payer ON eo.payer_id = payer.id
                LEFT JOIN users payee ON eo.payee_id = payee.id
                WHERE eo.payer_id = ?
                ORDER BY eo.created_at DESC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getSentOffers error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get offers RECEIVED by user (user is the payee)
     */
    public function getReceivedOffers($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT eo.*, 
                       payer.name as payer_name, payer.email as payer_email, payer.avatar as payer_avatar
                FROM escrow_offers eo
                LEFT JOIN users payer ON eo.payer_id = payer.id
                WHERE eo.payee_id = ?
                ORDER BY eo.created_at DESC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getReceivedOffers error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get pending offers that need user action
     */
    public function getPendingActionOffers($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT eo.*, 
                       payer.name as payer_name, payer.email as payer_email,
                       payee.name as payee_name, payee.email as payee_email
                FROM escrow_offers eo
                LEFT JOIN users payer ON eo.payer_id = payer.id
                LEFT JOIN users payee ON eo.payee_id = payee.id
                WHERE (eo.payer_id = ? OR eo.payee_id = ?)
                AND eo.status IN ('sent', 'accepted', 'payment_uploaded')
                ORDER BY eo.created_at DESC
            ");
            $stmt->execute([$userId, $userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getPendingActionOffers error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Cancel an escrow offer
     */
    public function cancelOffer($offerId, $userId, $reason = null) {
        try {
            $offer = $this->getOfferById($offerId);
            
            if (!$offer) {
                throw new Exception('Offer not found');
            }
            
            if ($offer['payer_id'] != $userId) {
                throw new Exception('Only the payer can cancel this offer');
            }
            
            if (!in_array($offer['status'], ['sent', 'accepted', 'awaiting_payment'])) {
                throw new Exception('This offer cannot be cancelled at this stage');
            }
            
            $stmt = $this->pdo->prepare("
                UPDATE escrow_offers 
                SET status = 'cancelled', cancellation_reason = ?, cancelled_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$reason, $offerId]);
            
            // Notify payee
            $payer = $this->getUserById($offer['payer_id']);
            $payee = $this->getUserById($offer['payee_id']);
            
            $this->createNotification(
                $offer['payee_id'],
                'escrow_cancelled',
                'Escrow Offer Cancelled',
                $payer['name'] . ' cancelled the escrow offer.' . ($reason ? ' Reason: ' . $reason : ''),
                ['offer_id' => $offerId]
            );
            
            $this->logAction($offerId, $userId, 'offer_cancelled', 'Offer cancelled: ' . $reason);
            
            return ['success' => true, 'message' => 'Offer cancelled'];
            
        } catch (Exception $e) {
            error_log("EscrowService::cancelOffer error: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Confirm delivery of transfer (by payee)
     */
    public function confirmDelivery($escrowId, $userId, $notes = null) {
        try {
            $offer = $this->getOfferById($escrowId);
            
            if (!$offer) {
                throw new Exception('Escrow not found');
            }
            
            // Check if user is part of this escrow
            $isPayee = $offer['payee_id'] == $userId;
            $isPayer = $offer['payer_id'] == $userId;
            
            if (!$isPayee && !$isPayer) {
                throw new Exception('You are not authorized for this action');
            }
            
            // Must be in a valid status
            if (!in_array($offer['status'], ['payment_verified', 'documents_uploaded', 'documents_pending', 'delivery_pending'])) {
                throw new Exception('Cannot confirm delivery at this stage');
            }
            
            // Update the appropriate confirmation field
            if ($isPayee) {
                $stmt = $this->pdo->prepare("
                    UPDATE escrow_offers 
                    SET payee_confirmed_at = NOW(),
                        delivery_notes = CONCAT(IFNULL(delivery_notes, ''), '\nPayee: ', ?),
                        delivery_status = 'confirmed'
                    WHERE id = ?
                ");
                $stmt->execute([$notes ?? 'Confirmed', $escrowId]);
            } else {
                $stmt = $this->pdo->prepare("
                    UPDATE escrow_offers 
                    SET payer_confirmed_at = NOW(),
                        delivery_notes = CONCAT(IFNULL(delivery_notes, ''), '\nPayer: ', ?)
                    WHERE id = ?
                ");
                $stmt->execute([$notes ?? 'Confirmed', $escrowId]);
            }
            
            // Check if both parties have confirmed
            $stmt = $this->pdo->prepare("SELECT payer_confirmed_at, payee_confirmed_at FROM escrow_offers WHERE id = ?");
            $stmt->execute([$escrowId]);
            $updated = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($updated['payer_confirmed_at'] && $updated['payee_confirmed_at']) {
                // Both confirmed - mark as transfer complete
                $stmt = $this->pdo->prepare("
                    UPDATE escrow_offers 
                    SET status = 'transfer_complete',
                        delivery_confirmed_at = NOW(),
                        delivery_confirmed_by = ?
                    WHERE id = ?
                ");
                $stmt->execute([$userId, $escrowId]);
                
                // Notify admin for payout
                $this->notifyAdmins(
                    'escrow_ready_payout',
                    'Escrow Ready for Payout',
                    'Escrow ' . $offer['offer_reference'] . ' is ready for payout. Amount: N$' . number_format($offer['net_amount'], 2),
                    ['offer_id' => $escrowId, 'amount' => $offer['net_amount']]
                );
            }
            
            // Notify other party
            $otherUserId = $isPayee ? $offer['payer_id'] : $offer['payee_id'];
            $confirmerName = $isPayee ? $offer['payee_name'] : $offer['payer_name'];
            $otherUser = $this->getUserById($otherUserId);
            
            $this->createNotification(
                $otherUserId,
                'escrow_delivery_confirmed',
                'Delivery Confirmed',
                $confirmerName . ' has confirmed delivery for escrow ' . $offer['offer_reference'],
                ['offer_id' => $escrowId]
            );
            
            // Send email
            if ($otherUser && !empty($otherUser['email'])) {
                $this->emailService->send(
                    $otherUser['email'],
                    'Escrow Delivery Confirmed',
                    'escrow_delivery_confirmed',
                    [
                        'name' => $otherUser['name'],
                        'confirmer_name' => $confirmerName,
                        'reference' => $offer['offer_reference'],
                        'amount' => $offer['amount'],
                        'escrow_id' => $escrowId,
                        'delivery_notes' => $notes
                    ],
                    true // priority email
                );
            }
            
            $this->logAction($escrowId, $userId, 'delivery_confirmed', 'Delivery confirmed by ' . ($isPayee ? 'payee' : 'payer'));
            
            return ['success' => true, 'message' => 'Delivery confirmed successfully'];
            
        } catch (Exception $e) {
            error_log("EscrowService::confirmDelivery error: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Upload document to escrow
     */
    public function uploadDocument($escrowId, $userId, $fileUrl, $fileName, $documentType = 'general', $title = null, $description = null) {
        try {
            $offer = $this->getOfferById($escrowId);
            
            if (!$offer) {
                throw new Exception('Escrow not found');
            }
            
            // Check if user is part of this escrow
            if ($offer['payee_id'] != $userId && $offer['payer_id'] != $userId) {
                throw new Exception('You are not authorized to upload documents');
            }
            
            // Check if escrow_documents table exists, if not use transfer_documents
            $tableName = 'escrow_documents';
            try {
                $this->pdo->query("SELECT 1 FROM escrow_documents LIMIT 1");
            } catch (PDOException $e) {
                $tableName = 'transfer_documents';
            }
            
            if ($tableName === 'escrow_documents') {
                $stmt = $this->pdo->prepare("
                    INSERT INTO escrow_documents 
                    (escrow_id, user_id, document_type, title, description, file_name, file_url, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$escrowId, $userId, $documentType, $title, $description, $fileName, $fileUrl]);
            } else {
                // Fall back to transfer_documents
                $stmt = $this->pdo->prepare("
                    INSERT INTO transfer_documents 
                    (offer_id, user_id, document_type, file_name, file_url, uploaded_at)
                    VALUES (?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$escrowId, $userId, $documentType, $fileName, $fileUrl]);
            }
            
            // Update escrow status if needed
            if (in_array($offer['status'], ['payment_verified', 'documents_pending'])) {
                $stmt = $this->pdo->prepare("UPDATE escrow_offers SET status = 'documents_uploaded' WHERE id = ?");
                $stmt->execute([$escrowId]);
            }
            
            // Notify other party and admin
            $otherUserId = $offer['payee_id'] == $userId ? $offer['payer_id'] : $offer['payee_id'];
            $uploaderName = $offer['payee_id'] == $userId ? $offer['payee_name'] : $offer['payer_name'];
            $otherUser = $this->getUserById($otherUserId);
            
            $this->createNotification(
                $otherUserId,
                'escrow_document_uploaded',
                'New Document Uploaded',
                $uploaderName . ' uploaded a document to escrow ' . $offer['offer_reference'],
                ['offer_id' => $escrowId, 'document_type' => $documentType]
            );
            
            // Send email notification
            if ($otherUser && !empty($otherUser['email'])) {
                $this->emailService->send(
                    $otherUser['email'],
                    'New Document Uploaded to Escrow',
                    'escrow_document_uploaded',
                    [
                        'name' => $otherUser['name'],
                        'uploader_name' => $uploaderName,
                        'reference' => $offer['offer_reference'],
                        'document_type' => $documentType,
                        'document_title' => $title ?: $fileName,
                        'escrow_id' => $escrowId
                    ],
                    true
                );
            }
            
            $this->logAction($escrowId, $userId, 'document_uploaded', 'Document uploaded: ' . $documentType);
            
            return ['success' => true, 'message' => 'Document uploaded successfully'];
            
        } catch (Exception $e) {
            error_log("EscrowService::uploadDocument error: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Get all documents for an escrow
     */
    public function getEscrowDocuments($escrowId) {
        $documents = [];
        
        // Try escrow_documents first
        try {
            $stmt = $this->pdo->prepare("
                SELECT ed.*, u.name as uploader_name
                FROM escrow_documents ed
                LEFT JOIN users u ON ed.user_id = u.id
                WHERE ed.escrow_id = ?
                ORDER BY ed.created_at DESC
            ");
            $stmt->execute([$escrowId]);
            $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            // Table might not exist
        }
        
        // Also check transfer_documents
        try {
            $stmt = $this->pdo->prepare("
                SELECT td.*, u.name as uploader_name, td.offer_id as escrow_id
                FROM transfer_documents td
                LEFT JOIN users u ON td.user_id = u.id
                WHERE td.offer_id = ?
                ORDER BY td.uploaded_at DESC
            ");
            $stmt->execute([$escrowId]);
            $transferDocs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Merge unique documents
            foreach ($transferDocs as $doc) {
                $documents[] = $doc;
            }
        } catch (PDOException $e) {
            // Table might not exist
        }
        
        return $documents;
    }
}
