<?php
/**
 * Update Advertisement Status API
 * Enhanced with proper status history logging
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/AdvertService.php';

header('Content-Type: application/json');

// Admin check
requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $advertId = $data['advert_id'] ?? null;
    $action = $data['action'] ?? null; // activate, deactivate, delete, renew
    
    if (!$advertId || !$action) {
        throw new Exception('Missing required parameters');
    }
    
    $stmt = $pdo->prepare("SELECT * FROM adverts WHERE id = ?");
    $stmt->execute([$advertId]);
    $advert = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$advert) {
        throw new Exception('Advertisement not found');
    }
    
    $oldStatus = $advert['status'];
    $newStatus = $oldStatus;
    
    if ($action === 'delete') {
        // Soft delete
        $stmt = $pdo->prepare("UPDATE adverts SET status = 'deleted', deleted_at = NOW() WHERE id = ?");
        $stmt->execute([$advertId]);
        $newStatus = 'deleted';
        $message = 'Advertisement deleted successfully';
        
    } elseif ($action === 'activate') {
        $stmt = $pdo->prepare("UPDATE adverts SET status = 'active', moderation_status = 'approved' WHERE id = ?");
        $stmt->execute([$advertId]);
        
        // Update invoice to paid
        $pdo->prepare("UPDATE invoices SET status = 'paid', paid_at = NOW() WHERE advert_id = ?")->execute([$advertId]);
        $newStatus = 'active';
        $message = 'Advertisement activated successfully';
        
    } elseif ($action === 'deactivate') {
        $stmt = $pdo->prepare("UPDATE adverts SET status = 'paused' WHERE id = ?");
        $stmt->execute([$advertId]);
        $newStatus = 'paused';
        $message = 'Advertisement paused successfully';
        
    } elseif ($action === 'renew') {
        $days = $data['days'] ?? null;
        
        if (!$days || $days < 1) {
            throw new Exception('Invalid duration specified');
        }
        
        $advertService = new AdvertService($pdo);
        $result = $advertService->renewCampaign($advertId, $currentUser['id'], $days, true);
        
        if (!$result['success']) {
            throw new Exception($result['message'] ?? 'Failed to renew');
        }
        
        $message = "Advertisement renewed for {$days} more days";
        echo json_encode([
            'success' => true, 
            'message' => $message,
            'invoice_number' => $result['invoice_number'],
            'amount' => $result['amount']
        ]);
        exit;
        
    } else {
        throw new Exception('Invalid action');
    }
    
    if ($oldStatus !== $newStatus) {
        $stmt = $pdo->prepare("
            INSERT INTO advert_status_history (advert_id, old_status, new_status, changed_by, notes, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$advertId, $oldStatus, $newStatus, $currentUser['id'], "Action: {$action}"]);
    }
    
    echo json_encode(['success' => true, 'message' => $message]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
