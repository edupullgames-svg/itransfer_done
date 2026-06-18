<?php
/**
 * Admin Regenerate Single Match API
 * Recalculates match score for a specific user pair using UnifiedMatchingEngine
 * FIX: Now actually calculates the score instead of just inserting 0
 */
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

    $data = json_decode(file_get_contents('php://input'), true);
    $userAId = (int)($data['user_a_id'] ?? 0);
    $userBId = (int)($data['user_b_id'] ?? 0);

    if (!$userAId || !$userBId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing user IDs']);
        exit;
    }

    // Delete existing match (both orderings to be safe)
    $stmt = $pdo->prepare("DELETE FROM match_scores WHERE (user_a_id = ? AND user_b_id = ?) OR (user_a_id = ? AND user_b_id = ?)");
    $stmt->execute([$userAId, $userBId, $userBId, $userAId]);

    // Use UnifiedMatchingEngine to properly calculate the match
    $engine = new UnifiedMatchingEngine($pdo);
    $scores = $engine->calculateAndSaveMatch($userAId, $userBId);
    
    if ($scores === null) {
        echo json_encode([
            'success' => false,
            'message' => 'Could not calculate match - one or both users may be missing profile data or active transfer requests'
        ]);
        exit;
    }
    
    if ($scores['disqualified']) {
        echo json_encode([
            'success' => true,
            'message' => 'Match calculated but disqualified: ' . ($scores['disqualified_reason'] ?? 'Unknown reason'),
            'scores' => [
                'total_score' => 0,
                'disqualified' => true,
                'reason' => $scores['disqualified_reason'] ?? 'Unknown'
            ]
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Match regenerated successfully with accurate calculation',
        'scores' => [
            'total_score' => $scores['total_score'],
            'location_score' => $scores['location_score'],
            'phase_score' => $scores['phase_score'],
            'grade_score' => $scores['grade_score'],
            'subject_score' => $scores['subject_score'],
            'match_quality' => $scores['match_quality'],
            'is_mutual' => $scores['is_mutual']
        ]
    ]);

} catch (Exception $e) {
    error_log("Match regeneration error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to regenerate match: ' . $e->getMessage()]);
}
