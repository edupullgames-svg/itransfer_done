<?php
/**
 * Admin Activate Advert API
 * New endpoint to activate adverts directly (set status to 'active')
 */

ob_start();
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

function sendJson($data, $code = 200) {
    while (ob_get_level()) ob_end_clean();
    http_response_code($code);
    echo json_encode($data);
    exit;
}

try {
    ob_start();
    require_once __DIR__ . '/../../config.php';
    require_once __DIR__ . '/../../includes/Auth.php';
    ob_end_clean();

    if (!Auth::check()) {
        sendJson(['success' => false, 'error' => 'Not authenticated'], 401);
    }

    $user = Auth::user();
    if (!in_array($user['role'], ['admin', 'sales_admin', 'super_admin'])) {
        sendJson(['success' => false, 'error' => 'Unauthorized'], 403);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJson(['success' => false, 'error' => 'Method not allowed'], 405);
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $advertId = $input['id'] ?? $input['advert_id'] ?? $_POST['id'] ?? null;
    $action = $input['action'] ?? 'activate';

    if (!$advertId) {
        sendJson(['success' => false, 'error' => 'Advert ID required'], 400);
    }

    $newStatus = ($action === 'deactivate') ? 'expired' : 'active';

    $stmt = $pdo->prepare("UPDATE adverts SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$newStatus, $advertId]);

    if ($stmt->rowCount() > 0) {
        // Also update invoice status if activating
        if ($newStatus === 'active') {
            $stmt = $pdo->prepare("UPDATE invoices SET status = 'paid', paid_at = NOW() WHERE advert_id = ? AND status = 'pending'");
            $stmt->execute([$advertId]);
        }
        
        sendJson([
            'success' => true,
            'message' => 'Advert ' . ($newStatus === 'active' ? 'activated' : 'deactivated') . ' successfully',
            'status' => $newStatus
        ]);
    } else {
        sendJson(['success' => false, 'error' => 'Advert not found'], 404);
    }

} catch (Exception $e) {
    error_log("Activate advert error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    sendJson(['success' => false, 'error' => 'Server error'], 500);
}
