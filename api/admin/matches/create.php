<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/UnifiedMatchingEngine.php';

try {
    if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $userAId = (int)($input['user_a_id'] ?? 0);
    $userBId = (int)($input['user_b_id'] ?? 0);
    $notes = trim($input['notes'] ?? '');

    if (!$userAId || !$userBId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing user IDs']);
        exit;
    }

    if ($userAId === $userBId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Cannot match user with themselves']);
        exit;
    }

    $engine = new UnifiedMatchingEngine($pdo);
    $result = $engine->calculateAndStoreMatch($userAId, $userBId);

    // Log admin action
    $stmt = $pdo->prepare("
        INSERT INTO admin_actions (admin_id, action_type, target_type, target_id, details)
        VALUES (?, 'manual_match_create', 'match', ?, ?)
    ");
    $stmt->execute([Auth::user()['id'], $userAId, json_encode([
        'user_b' => $userBId, 
        'notes' => $notes,
        'formula_version' => UnifiedMatchingEngine::FORMULA_VERSION,
        'scores' => $result
    ])]);

    echo json_encode([
        'success' => true, 
        'message' => 'Manual match created successfully using unified engine',
        'match_data' => $result
    ]);

} catch (Exception $e) {
    error_log("Create match error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
