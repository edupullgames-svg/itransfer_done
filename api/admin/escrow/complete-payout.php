<?php
/**
 * Complete Payout (Admin/Sales)
 * POST /api/admin/escrow/complete-payout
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
$escrowId = $data['escrow_id'] ?? null;
$payoutId = $data['payout_id'] ?? null;
$txReference = $data['tx_reference'] ?? $data['transaction_reference'] ?? $data['payout_reference'] ?? '';
$receiptUrl = $data['receipt_url'] ?? null;

if (!$escrowId && !$payoutId) {
    echo json_encode(['success' => false, 'message' => 'Escrow ID or Payout ID is required']);
    exit;
}

try {
    if ($escrowId) {
        $pdo->beginTransaction();
        
        // Update escrow status to completed
        $stmt = $pdo->prepare("
            UPDATE escrow_offers 
            SET status = 'completed',
                payout_completed_at = NOW(),
                completed_at = NOW()
            WHERE id = ? AND status IN ('payout_initiated', 'transfer_complete', 'payout_pending')
        ");
        $stmt->execute([$escrowId]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('Escrow not found or not in valid state for payout completion');
        }
        
        // Update or create payout record
        $stmt = $pdo->prepare("SELECT id FROM escrow_payouts WHERE escrow_offer_id = ? ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$escrowId]);
        $payout = $stmt->fetch();
        
        if ($payout) {
            $stmt = $pdo->prepare("
                UPDATE escrow_payouts 
                SET status = 'completed',
                    transaction_reference = ?,
                    completed_at = NOW(),
                    completed_by = ?
                WHERE id = ?
            ");
            $stmt->execute([$txReference, $user['id'], $payout['id']]);
        }
        
        // Log the action
        $stmt = $pdo->prepare("
            INSERT INTO escrow_logs (escrow_offer_id, user_id, action, description, created_at)
            VALUES (?, ?, 'payout_completed', ?, NOW())
        ");
        $stmt->execute([$escrowId, $user['id'], 'Payout completed. Reference: ' . $txReference]);
        
        // Get escrow for notifications
        $stmt = $pdo->prepare("SELECT * FROM escrow_offers WHERE id = ?");
        $stmt->execute([$escrowId]);
        $escrow = $stmt->fetch();
        
        // Notify payee
        if ($escrow) {
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, type, title, message, data, created_at)
                VALUES (?, 'escrow_payout_completed', 'Payout Completed', ?, ?, NOW())
            ");
            $stmt->execute([
                $escrow['payee_id'],
                'Your payout for escrow #' . ($escrow['offer_reference'] ?? $escrowId) . ' has been completed.',
                json_encode(['escrow_id' => $escrowId])
            ]);
        }
        
        $pdo->commit();
        
        echo json_encode(['success' => true, 'message' => 'Payout completed successfully']);
    } else {
        // Use existing EscrowService method for payout_id
        $escrowService = new EscrowService($pdo);
        $result = $escrowService->completePayout($payoutId, $user['id'], $txReference, $receiptUrl);
        echo json_encode($result);
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Complete payout error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
