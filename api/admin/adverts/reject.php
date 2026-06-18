<?php
/**
 * Admin Reject Advert API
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
    $reason = $data['reason'] ?? '';
    
    if (!$advertId) {
        throw new Exception('Advert ID is required');
    }
    
    $stmt = $pdo->prepare("SELECT id, contact_email, company_name, title FROM adverts WHERE id = ?");
    $stmt->execute([$advertId]);
    $advert = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$advert) {
        throw new Exception('Advert not found');
    }
    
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
    
    try {
        $notifStmt = $pdo->prepare("
            INSERT INTO advert_notifications (advert_id, notification_type, recipient_email, message, scheduled_for, status, created_at)
            VALUES (?, 'rejected', ?, ?, NOW(), 'pending', NOW())
        ");
        $notifStmt->execute([$advertId, $advert['contact_email'], $reason]);
    } catch (Exception $e) {
        error_log("Failed to queue rejection notification: " . $e->getMessage());
    }
    
    // Log the action
    $stmt = $pdo->prepare("
        INSERT INTO admin_activity_log (admin_id, action, details, created_at)
        VALUES (?, 'reject_advert', ?, NOW())
    ");
    $stmt->execute([$currentUser['id'], json_encode(['advert_id' => $advertId, 'reason' => $reason])]);
    
    echo json_encode(['success' => true, 'message' => 'Advert rejected']);
    
} catch (Exception $e) {
    error_log("Reject advert error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
