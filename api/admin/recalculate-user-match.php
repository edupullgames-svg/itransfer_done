<?php
/**
 * Recalculate Single User Match API
 * Recalculates matches for a specific user using UnifiedMatchingEngine
 * 
 * Usage: GET /api/admin/recalculate-user-match.php?user_id=609
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/UnifiedMatchingEngine.php';

header('Content-Type: application/json');

$auth = new Auth($pdo);
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Admin access required']);
    exit;
}

if (!isset($_GET['user_id']) || !is_numeric($_GET['user_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'user_id parameter required']);
    exit;
}

$userId = (int)$_GET['user_id'];
$forceRecalculate = isset($_GET['force']) && $_GET['force'] === 'true';

try {
    $startTime = microtime(true);
    
    $userQuery = "
        SELECT u.id, u.name, u.email
        FROM users u
        JOIN transfer_requests tr ON u.id = tr.user_id
        WHERE u.id = :user_id
          AND u.status = 'active'
          AND tr.status = 'active'
    ";
    $stmt = $pdo->prepare($userQuery);
    $stmt->execute([':user_id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['error' => 'User not found or not eligible for matching']);
        exit;
    }
    
    $beforeQuery = "SELECT COUNT(*) as count FROM match_scores WHERE user_a_id = :user_id";
    $beforeStmt = $pdo->prepare($beforeQuery);
    $beforeStmt->execute([':user_id' => $userId]);
    $matchesBeforeCount = $beforeStmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($forceRecalculate) {
        $deleteStmt = $pdo->prepare("DELETE FROM match_scores WHERE user_a_id = ? OR user_b_id = ?");
        $deleteStmt->execute([$userId, $userId]);
    }
    
    $engine = new UnifiedMatchingEngine($pdo);
    $result = $engine->calculateMatchesForUser($userId);
    
    if (!$result['success']) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => $result['message'] ?? 'Failed to calculate matches'
        ]);
        exit;
    }
    
    $afterQuery = "SELECT COUNT(*) as count FROM match_scores WHERE user_a_id = :user_id";
    $afterStmt = $pdo->prepare($afterQuery);
    $afterStmt->execute([':user_id' => $userId]);
    $matchesAfterCount = $afterStmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    $highScoreQuery = "
        SELECT ms.user_b_id, u.name, ms.total_score, ms.location_score, 
               ms.phase_score, ms.subject_score, ms.grade_score, ms.is_mutual_match
        FROM match_scores ms
        JOIN users u ON ms.user_b_id = u.id
        WHERE ms.user_a_id = :user_id
          AND ms.total_score >= 65
        ORDER BY ms.total_score DESC
        LIMIT 10
    ";
    $highScoreStmt = $pdo->prepare($highScoreQuery);
    $highScoreStmt->execute([':user_id' => $userId]);
    $highScoreMatches = $highScoreStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $executionTime = round(microtime(true) - $startTime, 2);
    
    echo json_encode([
        'success' => true,
        'formula_version' => UnifiedMatchingEngine::FORMULA_VERSION,
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email']
        ],
        'matches' => [
            'before_count' => $matchesBeforeCount,
            'after_count' => $matchesAfterCount,
            'new_matches' => $matchesAfterCount - $matchesBeforeCount,
            'high_score_count' => count($highScoreMatches),
            'high_score_matches' => $highScoreMatches
        ],
        'execution_time' => $executionTime . 's',
        'force_recalculated' => $forceRecalculate
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'trace' => DEBUG ? $e->getTraceAsString() : null
    ]);
}
