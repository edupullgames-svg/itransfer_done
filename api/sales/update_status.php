<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

// 1. Auth Check
requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// 2. Input Handling
$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? null;
$status = $data['status'] ?? null;

if (!$id || !$status) {
    http_response_code(400);
    echo json_encode(['error' => 'ID and Status are required']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE adverts SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);

    if ($status === 'active') {
        // If activating, ensure start_date is set to today if it was pending
        $stmt = $pdo->prepare("UPDATE adverts SET start_date = CURRENT_DATE WHERE id = ? AND start_date IS NULL");
        $stmt->execute([$id]);
    }

    echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
