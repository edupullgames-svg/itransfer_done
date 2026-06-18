<?php
/**
 * Create or Update Escrow Dispute
 * POST /api/admin/escrow/dispute.php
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
$reason = trim($data['reason'] ?? '');
$action = $data['action'] ?? 'create'; // create, resolve, close

if ($escrowId === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid escrow ID']);
    exit;
}

try {
    // Get escrow details
    $stmt = $pdo->prepare("
        SELECT eo.*, payer.name as payer_name, payee.name as payee_name,
               payer.email as payer_email, payee.email as payee_email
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
    
    if ($action === 'create') {
        if (empty($reason)) {
            echo json_encode(['success' => false, 'message' => 'Dispute reason is required']);
            exit;
        }
        
        // Generate dispute reference
        $disputeRef = 'DIS-' . strtoupper(substr(md5(uniqid()), 0, 8));
        
        // Create dispute record
        $stmt = $pdo->prepare("
            INSERT INTO escrow_disputes (
                dispute_reference, offer_id, raised_by, reason, status, 
                assigned_to, notes, created_at
            ) VALUES (?, ?, ?, ?, 'open', ?, ?, NOW())
        ");
        $stmt->execute([
            $disputeRef,
            $escrowId,
            $admin['id'],
            $reason,
            $admin['id'],
            "Dispute created by admin: " . $admin['name']
        ]);
        
        // Update escrow status
        $stmt = $pdo->prepare("
            UPDATE escrow_offers 
            SET status = 'disputed', 
                admin_notes = CONCAT(IFNULL(admin_notes, ''), '\n[', NOW(), '] DISPUTE: ', ?)
            WHERE id = ?
        ");
        $stmt->execute([$reason, $escrowId]);
        
        // Notify both parties
        $notificationService = new NotificationService($pdo);
        $notificationService->create(
            $escrow['payer_id'],
            'escrow_disputed',
            'Escrow Dispute Raised',
            'A dispute has been raised for escrow ' . $escrow['offer_reference'] . '. Our team will investigate and contact you.',
            ['offer_id' => $escrowId, 'dispute_ref' => $disputeRef]
        );
        
        $notificationService->create(
            $escrow['payee_id'],
            'escrow_disputed',
            'Escrow Dispute Raised',
            'A dispute has been raised for escrow ' . $escrow['offer_reference'] . '. Our team will investigate and contact you.',
            ['offer_id' => $escrowId, 'dispute_ref' => $disputeRef]
        );
        
        // Log activity
        $logger = new ActivityLogger($pdo);
        $logger->log($admin['id'], 'CREATE_DISPUTE', "Created dispute $disputeRef for escrow {$escrow['offer_reference']}: $reason");
        
        echo json_encode([
            'success' => true, 
            'message' => 'Dispute created successfully',
            'dispute_reference' => $disputeRef
        ]);
        
    } elseif ($action === 'resolve') {
        $resolution = $data['resolution'] ?? 'full_release';
        $resolutionAmount = $data['resolution_amount'] ?? null;
        
        // Update dispute
        $stmt = $pdo->prepare("
            UPDATE escrow_disputes 
            SET status = 'resolved', 
                resolution = ?,
                resolution_amount = ?,
                resolved_at = NOW(),
                resolved_by = ?,
                notes = CONCAT(IFNULL(notes, ''), '\n[', NOW(), '] Resolved: ', ?)
            WHERE offer_id = ? AND status IN ('open', 'under_review')
        ");
        $stmt->execute([$resolution, $resolutionAmount, $admin['id'], $reason, $escrowId]);
        
        // Update escrow status based on resolution
        $newStatus = 'completed';
        if ($resolution === 'refund') {
            $newStatus = 'cancelled';
        } elseif ($resolution === 'cancelled') {
            $newStatus = 'cancelled';
        }
        
        $stmt = $pdo->prepare("UPDATE escrow_offers SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $escrowId]);
        
        echo json_encode(['success' => true, 'message' => 'Dispute resolved successfully']);
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    
} catch (Exception $e) {
    error_log("Dispute API error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
