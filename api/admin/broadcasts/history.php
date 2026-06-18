<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/Paginator.php';
require_once __DIR__ . '/../../../includes/CSRF.php';

header('Content-Type: application/json');

requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $headers = getallheaders();
    $csrfToken = $headers['X-CSRF-Token'] ?? '';
    if (!CSRF::validate($csrfToken)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
}

try {
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $perPage = isset($_GET['per_page']) ? min(100, max(10, (int)$_GET['per_page'])) : 20;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM scheduled_broadcasts");
    $stmt->execute();
    $totalItems = $stmt->fetchColumn();
    
    $paginator = new Paginator($totalItems, $perPage, $page);
    
    $stmt = $pdo->prepare("
        SELECT sb.*, u.name as created_by_name 
        FROM scheduled_broadcasts sb
        LEFT JOIN users u ON sb.created_by = u.id
        ORDER BY sb.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$paginator->getLimit(), $paginator->getOffset()]);
    $broadcasts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $broadcasts,
        'pagination' => $paginator->getMeta()
    ]);

} catch (Exception $e) {
    error_log("Broadcast history error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to load broadcast history']);
}
