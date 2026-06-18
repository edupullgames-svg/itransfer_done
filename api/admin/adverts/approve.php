<?php
/**
 * Admin Approve Advert API
 * Updated with proper workflow
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

requireLogin();
$currentUser = requireAdminAccess();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $advertId = $data['advert_id'] ?? null;
    
    if (!$advertId) {
        throw new Exception('Advert ID is required');
    }
    
    $stmt = $pdo->prepare("SELECT * FROM adverts WHERE id = ?");
    $stmt->execute([$advertId]);
    $advert = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$advert) {
        throw new Exception('Advert not found');
    }
    
    // Sponsored: pending -> active (auto-approved)
    // Paid: pending -> pending_payment (needs payment) OR active (if already paid)
    $isSponsored = $advert['is_sponsored'];
    
    if ($isSponsored) {
        $newStatus = 'active';
    } else {
        // Check if invoice is paid
        $stmt = $pdo->prepare("SELECT status FROM invoices WHERE advert_id = ? ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$advertId]);
        $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $newStatus = ($invoice && $invoice['status'] === 'paid') ? 'active' : 'pending_payment';
    }
    
    $stmt = $pdo->prepare("
        UPDATE adverts 
        SET moderation_status = 'approved', 
            status = ?,
            moderated_by = ?,
            moderated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$newStatus, $currentUser['id'], $advertId]);
    
    $stmt = $pdo->prepare("
        INSERT INTO advert_status_history (advert_id, old_status, new_status, changed_by, notes, created_at)
        VALUES (?, ?, ?, ?, 'Advert approved by admin', NOW())
    ");
    $stmt->execute([$advertId, $advert['status'], $newStatus, $currentUser['id']]);
    
    // Log admin action
    $stmt = $pdo->prepare("
        INSERT INTO admin_activity_log (admin_id, action, details, created_at)
        VALUES (?, 'approve_advert', ?, NOW())
    ");
    $stmt->execute([$currentUser['id'], json_encode(['advert_id' => $advertId, 'new_status' => $newStatus])]);
    
    $message = $isSponsored ? 'Sponsored advert approved and activated!' : 
               ($newStatus === 'active' ? 'Advert approved and activated!' : 'Advert approved. Awaiting payment.');
    
    echo json_encode([
        'success' => true, 
        'message' => $message,
        'new_status' => $newStatus
    ]);
    
} catch (Exception $e) {
    error_log("Approve advert error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
