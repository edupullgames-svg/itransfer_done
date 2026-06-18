<?php
/**
 * Admin Pause Advert API
 * Enhanced with status history logging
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
    $reason = $data['reason'] ?? 'Paused by admin';
    
    if (!$advertId) {
        throw new Exception('Advert ID is required');
    }
    
    $stmt = $pdo->prepare("SELECT status FROM adverts WHERE id = ?");
    $stmt->execute([$advertId]);
    $advert = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$advert) {
        throw new Exception('Advert not found');
    }
    
    $stmt = $pdo->prepare("UPDATE adverts SET status = 'paused' WHERE id = ?");
    $stmt->execute([$advertId]);
    
    $stmt = $pdo->prepare("
        INSERT INTO advert_status_history (advert_id, old_status, new_status, changed_by, notes, created_at)
        VALUES (?, ?, 'paused', ?, ?, NOW())
    ");
    $stmt->execute([$advertId, $advert['status'], $currentUser['id'], $reason]);
    
    echo json_encode(['success' => true, 'message' => 'Advert paused']);
    
} catch (Exception $e) {
    error_log("Pause advert error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
