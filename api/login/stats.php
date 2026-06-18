<?php
require_once __DIR__ . '/../../config.php';
header('Content-Type: application/json');

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'");
    $activeUsers = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM transfer_requests WHERE status IN ('matched', 'completed')");
    $matchesMade = $stmt->fetchColumn();
    
    echo json_encode([
        'success' => true,
        'data' => [
            'active_users' => (int)$activeUsers,
            'matches_made' => (int)$matchesMade
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
