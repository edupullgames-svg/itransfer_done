<?php
/**
 * Recalculate Matches for a Single User API
 * Uses UnifiedMatchingEngine for consistent scoring
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/UnifiedMatchingEngine.php';

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $userId = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
    
    if ($userId <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Please provide a valid user_id'
        ]);
        exit;
    }
    
    global $pdo;
    
    $matchingEngine = new UnifiedMatchingEngine($pdo);
    
    // Get user profile
    $user = $matchingEngine->getUserMatchProfile($userId);
    if (!$user) {
        echo json_encode([
            'success' => false,
            'message' => 'User not found or has no active transfer request'
        ]);
        exit;
    }
    
    // Delete old matches for this user
    $deleteStmt = $pdo->prepare("
        DELETE FROM match_scores 
        WHERE user_a_id = ? OR user_b_id = ?
    ");
    $deleteStmt->execute([$userId, $userId]);
    $deletedCount = $deleteStmt->rowCount();
    
    // Get all potential candidates
    $candidateStmt = $pdo->prepare("
        SELECT DISTINCT u.id
        FROM users u
        JOIN transfer_requests tr ON u.id = tr.user_id AND tr.status = 'active'
        WHERE u.id != ?
        AND u.status = 'active'
        AND u.approval_status = 'approved'
        AND u.role = ?
    ");
    $candidateStmt->execute([$userId, $user['role']]);
    $candidateIds = $candidateStmt->fetchAll(PDO::FETCH_COLUMN);
    
    $matchesCreated = 0;
    $disqualified = 0;
    $topMatches = [];
    
    foreach ($candidateIds as $candidateId) {
        $candidate = $matchingEngine->getUserMatchProfile($candidateId);
        if (!$candidate) continue;
        
        $scores = $matchingEngine->calculateMatchScore($user, $candidate);
        
        if ($scores['disqualified']) {
            $disqualified++;
            continue;
        }
        
        if ($scores['total_score'] >= 30) {
            $matchingEngine->saveMatchScore($userId, $candidateId, $scores);
            $matchesCreated++;
            
            if ($scores['total_score'] >= 65) {
                $topMatches[] = [
                    'user_id' => $candidateId,
                    'name' => $candidate['name'],
                    'total_score' => $scores['total_score'],
                    'location_score' => $scores['location_score'],
                    'phase_score' => $scores['phase_score'],
                    'grade_score' => $scores['grade_score'],
                    'subject_score' => $scores['subject_score'],
                    'is_mutual' => $scores['is_mutual'],
                    'match_quality' => $scores['match_quality']
                ];
            }
        }
    }
    
    // Sort top matches by score
    usort($topMatches, function($a, $b) {
        return $b['total_score'] - $a['total_score'];
    });
    
    echo json_encode([
        'success' => true,
        'user_id' => $userId,
        'user_name' => $user['name'],
        'formula_version' => UnifiedMatchingEngine::getFormulaInfo()['version'],
        'old_matches_deleted' => $deletedCount,
        'candidates_checked' => count($candidateIds),
        'matches_created' => $matchesCreated,
        'disqualified' => $disqualified,
        'top_matches' => array_slice($topMatches, 0, 10)
    ]);
    
} catch (Exception $e) {
    error_log("Recalculate user matches error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
