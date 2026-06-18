<?php
/**
 * Admin Resume Advert API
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
    
    $stmt = $pdo->prepare("SELECT status FROM adverts WHERE id = ?");
    $stmt->execute([$advertId]);
    $oldStatus = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("UPDATE adverts SET status = 'active' WHERE id = ? AND moderation_status = 'approved'");
    $stmt->execute([$advertId]);
    
    if ($stmt->rowCount() === 0) {
        throw new Exception('Cannot resume unapproved advert');
    }
    
    try {
        $historyStmt = $pdo->prepare("
            INSERT INTO advert_status_history (advert_id, old_status, new_status, changed_by, notes, created_at)
            VALUES (?, ?, 'active', ?, 'Advert resumed by admin', NOW())
        ");
        $historyStmt->execute([$advertId, $oldStatus, $currentUser['id']]);
    } catch (Exception $e) {
        error_log("Failed to log status history: " . $e->getMessage());
    }
    
    echo json_encode(['success' => true, 'message' => 'Advert resumed']);
    
} catch (Exception $e) {
    error_log("Resume advert error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
