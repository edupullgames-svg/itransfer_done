<?php
/**
 * Advert Activation/Deactivation API
 * Admin-only endpoint to activate or deactivate adverts
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'sales_admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$advertId = $data['advert_id'] ?? null;
$action = $data['action'] ?? 'activate';

if (!$advertId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Advert ID is required']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM adverts WHERE id = ?");
    $stmt->execute([$advertId]);
    $advert = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$advert) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Advert not found']);
        exit;
    }
    
    if ($action === 'activate') {
        $stmt = $pdo->prepare("UPDATE adverts SET status = 'active', moderation_status = 'approved' WHERE id = ?");
        $stmt->execute([$advertId]);
        
        // Mark invoice as paid
        $pdo->prepare("UPDATE invoices SET status = 'paid' WHERE advert_id = ? AND status = 'pending'")->execute([$advertId]);
        
        $message = 'Advert activated successfully';
    } else {
        $stmt = $pdo->prepare("UPDATE adverts SET status = 'paused' WHERE id = ?");
        $stmt->execute([$advertId]);
        $message = 'Advert paused successfully';
    }
    
    $logStmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address, created_at) VALUES (?, ?, 'advert', ?, ?, ?, NOW())");
    $logStmt->execute([
        Auth::id(),
        $action === 'activate' ? 'advert_activated' : 'advert_deactivated',
        $advertId,
        json_encode(['title' => $advert['title'], 'by_admin' => Auth::user()['name']]),
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
    
    echo json_encode(['success' => true, 'message' => $message]);
    
} catch (Exception $e) {
    error_log("Advert activation error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
