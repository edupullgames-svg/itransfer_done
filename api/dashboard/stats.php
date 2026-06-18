<?php
/**
 * Dashboard Stats API v2.7.0
 * Uses unified MatchCountHelper for consistent match counts
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/MatchCountHelper.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = Auth::id();

try {
    // Get active requests count for this user
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM transfer_requests WHERE user_id = ? AND status = 'active'");
    $stmt->execute([$userId]);
    $activeRequests = $stmt->fetchColumn();

    // v2.7.0: Use unified MatchCountHelper for consistent counts
    // Pass true for returnDetails to get min_score and plan info
    $matchResult = MatchCountHelper::getMatchCount($pdo, $userId, null, true);
    $matches = $matchResult['count'];

    // Get unread messages count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    $unreadMessages = $stmt->fetchColumn();

    // Get profile views in last 7 days
    $stmt = $pdo->prepare("
        SELECT 
            (SELECT COUNT(DISTINCT user_a_id) FROM match_scores WHERE user_b_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) +
            (SELECT COUNT(DISTINCT user_b_id) FROM match_scores WHERE user_a_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as profile_views
    ");
    $stmt->execute([$userId, $userId]);
    $profileViews = $stmt->fetchColumn();

    // Get new matches count from last 7 days
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM match_scores 
        WHERE (user_a_id = ? OR user_b_id = ?) 
        AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $stmt->execute([$userId, $userId]);
    $newMatches = $stmt->fetchColumn();

    // Calculate match success rate
    $matchSuccessRate = 0;
    if ($activeRequests > 0) {
        $matchSuccessRate = round(($matches / $activeRequests) * 100);
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'active_requests' => $activeRequests,
            'matches' => $matches,
            'unread_messages' => $unreadMessages,
            'profile_views_week' => $profileViews,
            'new_matches' => $newMatches,
            'match_success_rate' => $matchSuccessRate,
            'min_score' => $matchResult['min_score'],
            'plan' => $matchResult['plan']
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
