<?php
/**
 * Bulk Actions API for Adverts
 * Approve, reject, delete, pause, or resume multiple adverts
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $advertIds = $data['advert_ids'] ?? [];
    $action = $data['action'] ?? null;
    
    if (empty($advertIds) || !is_array($advertIds)) {
        throw new Exception('No adverts selected');
    }
    
    if (!$action) {
        throw new Exception('Action is required');
    }
    
    $validActions = ['approve', 'reject', 'delete', 'pause', 'resume', 'activate'];
    if (!in_array($action, $validActions)) {
        throw new Exception('Invalid action');
    }
    
    $pdo->beginTransaction();
    
    $successCount = 0;
    $failCount = 0;
    $errors = [];
    
    foreach ($advertIds as $advertId) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM adverts WHERE id = ?");
            $stmt->execute([$advertId]);
            $advert = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$advert) {
                $errors[] = "Advert #{$advertId} not found";
                $failCount++;
                continue;
            }
            
            switch ($action) {
                case 'approve':
                    $isSponsored = $advert['is_sponsored'];
                    
                    if ($isSponsored) {
                        $newStatus = 'active';
                    } else {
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
                    break;
                    
                case 'reject':
                    $reason = $data['rejection_reason'] ?? 'Bulk rejection';
                    $stmt = $pdo->prepare("
                        UPDATE adverts 
                        SET moderation_status = 'rejected', 
                            status = 'rejected',
                            rejection_reason = ?,
                            moderated_by = ?,
                            moderated_at = NOW()
                        WHERE id = ?
                    ");
                    $stmt->execute([$reason, $currentUser['id'], $advertId]);
                    
                    // Cancel pending invoices
                    $stmt = $pdo->prepare("UPDATE invoices SET status = 'cancelled' WHERE advert_id = ? AND status = 'pending'");
                    $stmt->execute([$advertId]);
                    break;
                    
                case 'delete':
                    $stmt = $pdo->prepare("UPDATE adverts SET status = 'deleted', deleted_at = NOW() WHERE id = ?");
                    $stmt->execute([$advertId]);
                    
                    $stmt = $pdo->prepare("UPDATE invoices SET status = 'cancelled' WHERE advert_id = ? AND status = 'pending'");
                    $stmt->execute([$advertId]);
                    break;
                    
                case 'pause':
                    $stmt = $pdo->prepare("UPDATE adverts SET status = 'paused' WHERE id = ?");
                    $stmt->execute([$advertId]);
                    break;
                    
                case 'resume':
                    $stmt = $pdo->prepare("UPDATE adverts SET status = 'active' WHERE id = ? AND status = 'paused'");
                    $stmt->execute([$advertId]);
                    break;
                    
                case 'activate':
                    $stmt = $pdo->prepare("UPDATE adverts SET status = 'active', moderation_status = 'approved' WHERE id = ?");
                    $stmt->execute([$advertId]);
                    
                    $stmt = $pdo->prepare("UPDATE invoices SET status = 'paid', paid_at = NOW() WHERE advert_id = ? AND status = 'pending'");
                    $stmt->execute([$advertId]);
                    break;
            }
            
            // Log status history
            $stmt = $pdo->prepare("
                INSERT INTO advert_status_history (advert_id, old_status, new_status, changed_by, notes, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$advertId, $advert['status'], $action, $currentUser['id'], "Bulk action: {$action}"]);
            
            $successCount++;
            
        } catch (Exception $e) {
            $errors[] = "Advert #{$advertId}: " . $e->getMessage();
            $failCount++;
        }
    }
    
    $pdo->commit();
    
    // Log admin action
    $stmt = $pdo->prepare("
        INSERT INTO admin_activity_log (admin_id, action, details, created_at)
        VALUES (?, 'bulk_action', ?, NOW())
    ");
    $stmt->execute([
        $currentUser['id'], 
        json_encode([
            'action' => $action,
            'advert_ids' => $advertIds,
            'success_count' => $successCount,
            'fail_count' => $failCount
        ])
    ]);
    
    $message = "{$successCount} advert(s) {$action}d successfully";
    if ($failCount > 0) {
        $message .= ", {$failCount} failed";
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'success_count' => $successCount,
        'fail_count' => $failCount,
        'errors' => $errors
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Bulk action error: " . $e->getMessage());
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
