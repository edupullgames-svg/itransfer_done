<?php
/**
 * Advert Delete API
 * Admin-only endpoint to delete adverts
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

if (!$advertId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Advert ID is required']);
    exit;
}

try {
    // Get advert details for logging
    $stmt = $pdo->prepare("SELECT * FROM adverts WHERE id = ?");
    $stmt->execute([$advertId]);
    $advert = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$advert) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Advert not found']);
        exit;
    }
    
    $pdo->beginTransaction();
    
    // Delete related invoices first
    $stmt = $pdo->prepare("DELETE FROM invoices WHERE advert_id = ?");
    $stmt->execute([$advertId]);
    
    // Delete the advert
    $stmt = $pdo->prepare("DELETE FROM adverts WHERE id = ?");
    $stmt->execute([$advertId]);
    
    // Delete the image file if it exists
    if (!empty($advert['image_url'])) {
        $imagePath = __DIR__ . '/../../' . ltrim($advert['image_url'], '/');
        if (file_exists($imagePath)) {
            @unlink($imagePath);
        }
    }
    
    $logStmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address, created_at) VALUES (?, 'advert_deleted', 'advert', ?, ?, ?, NOW())");
    $logStmt->execute([
        Auth::id(),
        $advertId,
        json_encode(['title' => $advert['title'], 'company' => $advert['company_name'], 'deleted_by' => Auth::user()['name']]),
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'Advert deleted successfully']);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log("Advert delete error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
