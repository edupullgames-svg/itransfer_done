<?php
/**
 * Get Escrow Statistics
 * GET /api/escrow/statistics
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/EscrowService.php';

header('Content-Type: application/json');

$user = Auth::user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Only admin/sales can view full statistics
$isAdmin = in_array($user['role'], ['admin', 'super_admin', 'sales_admin']);
if (!$isAdmin) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

$period = $_GET['period'] ?? 'all';

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    
    $escrowService = new EscrowService($pdo);
    $stats = $escrowService->getStatistics($period);
    
    echo json_encode(['success' => true, 'data' => $stats]);
} catch (Exception $e) {
    error_log("Statistics error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
