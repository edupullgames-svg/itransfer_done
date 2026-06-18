<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check() || Auth::user()['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$userId = $data['user_id'] ?? null;

if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Missing user ID']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Delete related records first
    $pdo->prepare("DELETE FROM transfer_requests WHERE user_id = ?")->execute([$userId]);
    $pdo->prepare("DELETE FROM subscriptions WHERE user_id = ?")->execute([$userId]);
    $pdo->prepare("DELETE FROM profiles WHERE user_id = ?")->execute([$userId]);
    $pdo->prepare("DELETE FROM notifications WHERE user_id = ?")->execute([$userId]);
    
    // Delete user
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$userId]);
    
    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
