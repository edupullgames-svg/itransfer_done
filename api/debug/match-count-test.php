<?php
/**
 * Match Count Debug Test v2.7.0
 * 
 * Tests the unified MatchCountHelper to verify consistent counts
 * URL: /api/debug/match-count-test.php?user_id=795
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/MatchCountHelper.php';

header('Content-Type: application/json');

// Allow testing for specific user (admin only) or current user
$testUserId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : null;

if (!$testUserId) {
    if (!Auth::check()) {
        echo json_encode(['error' => 'Please provide user_id parameter or login']);
        exit;
    }
    $testUserId = Auth::user()['id'];
}

try {
    // Get user info
    $userStmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
    $userStmt->execute([$testUserId]);
    $userInfo = $userStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$userInfo) {
        echo json_encode(['error' => 'User not found']);
        exit;
    }
    
    // Get user plan
    $userPlan = PlanHelper::getUserPlan($pdo, $testUserId);
    
    // Get unified match count with details
    $result = MatchCountHelper::getMatchCount($pdo, $testUserId, $userPlan, true);
    
    // Get raw match_scores count for comparison
    $rawStmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM match_scores 
        WHERE (user_a_id = ? OR user_b_id = ?)
        AND user_a_id != user_b_id
    ");
    $rawStmt->execute([$testUserId, $testUserId]);
    $rawCount = $rawStmt->fetchColumn();
    
    // Get raw count with minimum score filter
    $minScore = $result['min_score'];
    $filteredStmt = $pdo->prepare("
        SELECT COUNT(DISTINCT CASE WHEN user_a_id = ? THEN user_b_id ELSE user_a_id END) as count
        FROM match_scores 
        WHERE (user_a_id = ? OR user_b_id = ?)
        AND user_a_id != user_b_id
        AND total_score >= ?
    ");
    $filteredStmt->execute([$testUserId, $testUserId, $testUserId, $minScore]);
    $filteredCount = $filteredStmt->fetchColumn();
    
    echo json_encode([
        'success' => true,
        'user' => $userInfo,
        'plan' => $userPlan,
        'unified_count' => $result['count'],
        'min_score_threshold' => $minScore,
        'raw_total_matches' => $rawCount,
        'matches_above_threshold' => $filteredCount,
        'debug' => $result['debug'],
        'explanation' => [
            'raw_total_matches' => 'All match_scores records for this user',
            'matches_above_threshold' => "Unique matches with score >= {$minScore}%",
            'unified_count' => 'Final count after all filters (phase, role, status)'
        ]
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
