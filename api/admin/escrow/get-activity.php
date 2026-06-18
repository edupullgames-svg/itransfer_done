<?php
/**
 * Get Escrow Activity Log API
 * Returns activity timeline for an escrow transaction
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check() || !Auth::isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$escrowId = (int)($_GET['escrow_id'] ?? 0);

if (!$escrowId) {
    echo json_encode(['success' => false, 'message' => 'Escrow ID required']);
    exit;
}

try {
    // Get logs from escrow_logs table
    $stmt = $pdo->prepare("
        SELECT el.*, u.name as user_name
        FROM escrow_logs el
        LEFT JOIN users u ON el.user_id = u.id
        WHERE el.escrow_id = ?
        ORDER BY el.created_at DESC
        LIMIT 50
    ");
    $stmt->execute([$escrowId]);
    $logs = $stmt->fetchAll();
    
    // Also get key events from escrow_offers table
    $stmt = $pdo->prepare("
        SELECT created_at, accepted_at, payment_uploaded_at, payment_verified_at, 
               documents_uploaded_at, documents_verified_at, transfer_completed_at,
               payout_initiated_at, payout_completed_at, completed_at, cancelled_at,
               disputed_at
        FROM escrow_offers WHERE id = ?
    ");
    $stmt->execute([$escrowId]);
    $escrow = $stmt->fetch();
    
    $timeline = [];
    
    // Build timeline from escrow dates
    if ($escrow['created_at']) {
        $timeline[] = ['action' => 'Offer Created', 'date' => $escrow['created_at'], 'type' => 'create'];
    }
    if ($escrow['accepted_at']) {
        $timeline[] = ['action' => 'Offer Accepted', 'date' => $escrow['accepted_at'], 'type' => 'accept'];
    }
    if ($escrow['payment_uploaded_at']) {
        $timeline[] = ['action' => 'Payment Proof Uploaded', 'date' => $escrow['payment_uploaded_at'], 'type' => 'upload'];
    }
    if ($escrow['payment_verified_at']) {
        $timeline[] = ['action' => 'Payment Verified by Admin', 'date' => $escrow['payment_verified_at'], 'type' => 'verify'];
    }
    if ($escrow['documents_uploaded_at']) {
        $timeline[] = ['action' => 'Transfer Documents Uploaded', 'date' => $escrow['documents_uploaded_at'], 'type' => 'upload'];
    }
    if ($escrow['documents_verified_at']) {
        $timeline[] = ['action' => 'Documents Verified by Admin', 'date' => $escrow['documents_verified_at'], 'type' => 'verify'];
    }
    if ($escrow['transfer_completed_at']) {
        $timeline[] = ['action' => 'Transfer Marked Complete', 'date' => $escrow['transfer_completed_at'], 'type' => 'complete'];
    }
    if ($escrow['payout_initiated_at']) {
        $timeline[] = ['action' => 'Payout Initiated', 'date' => $escrow['payout_initiated_at'], 'type' => 'payout'];
    }
    if ($escrow['payout_completed_at']) {
        $timeline[] = ['action' => 'Payout Completed', 'date' => $escrow['payout_completed_at'], 'type' => 'complete'];
    }
    if ($escrow['completed_at']) {
        $timeline[] = ['action' => 'Escrow Completed', 'date' => $escrow['completed_at'], 'type' => 'complete'];
    }
    if ($escrow['cancelled_at']) {
        $timeline[] = ['action' => 'Escrow Cancelled', 'date' => $escrow['cancelled_at'], 'type' => 'cancel'];
    }
    if ($escrow['disputed_at']) {
        $timeline[] = ['action' => 'Dispute Opened', 'date' => $escrow['disputed_at'], 'type' => 'dispute'];
    }
    
    // Add admin notes from logs
    foreach ($logs as $log) {
        $timeline[] = [
            'action' => $log['action'],
            'date' => $log['created_at'],
            'type' => 'log',
            'user' => $log['user_name'] ?? 'System',
            'details' => $log['details']
        ];
    }
    
    // Sort by date descending
    usort($timeline, function($a, $b) {
        return strtotime($b['date']) - strtotime($a['date']);
    });
    
    echo json_encode(['success' => true, 'timeline' => $timeline]);
} catch (PDOException $e) {
    error_log("Get escrow activity error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load activity']);
}
