<?php
/**
 * Initiate Payout (Admin/Sales)
 * POST /api/admin/escrow/initiate-payout
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/EscrowService.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$user = Auth::user();
if (!$user || !in_array($user['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$offerId = $data['offer_id'] ?? null;

if (!$offerId) {
    echo json_encode(['success' => false, 'message' => 'Offer ID is required']);
    exit;
}

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    
    $escrowService = new EscrowService($pdo);
    $result = $escrowService->initiatePayout($offerId, $user['id']);
    
    echo json_encode($result);
} catch (Exception $e) {
    error_log("Initiate payout error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
