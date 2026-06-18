<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

try {
    if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $userAId = (int)($input['user_a_id'] ?? 0);
    $userBId = (int)($input['user_b_id'] ?? 0);

    if (!$userAId || !$userBId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing user IDs']);
        exit;
    }

    $stmt = $pdo->prepare("DELETE FROM match_scores WHERE (user_a_id = ? AND user_b_id = ?) OR (user_a_id = ? AND user_b_id = ?)");
    $stmt->execute([$userAId, $userBId, $userBId, $userAId]);

    echo json_encode(['success' => true, 'message' => 'Match deleted successfully']);

} catch (Exception $e) {
    error_log("Delete match error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
