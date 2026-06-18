<?php
/**
 * Save Test Match API
 * Saves a tested match to the database
 */

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $userAId = (int)($input['user_a_id'] ?? 0);
    $userBId = (int)($input['user_b_id'] ?? 0);
    
    if (!$userAId || !$userBId) {
        echo json_encode(['success' => false, 'message' => 'Invalid user IDs']);
        exit;
    }
    
    global $pdo;
    
    // Re-calculate match to ensure data is current
    $stmt = $pdo->prepare("
        SELECT 
            u.id,
            u.role,
            p.grades_taught,
            p.subjects_taught,
            tr.id as request_id,
            tr.current_region,
            tr.current_circuit,
            tr.current_school,
            tr.desired_region,
            tr.desired_circuit,
            tr.desired_school
        FROM users u
        LEFT JOIN profiles p ON u.id = p.user_id
        LEFT JOIN transfer_requests tr ON u.id = tr.user_id
        WHERE u.id IN (?, ?)
    ");
    $stmt->execute([$userAId, $userBId]);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($users) !== 2) {
        echo json_encode(['success' => false, 'message' => 'Users not found']);
        exit;
    }
    
    $userA = $users[0];
    $userB = $users[1];
    
    // Include helper functions from calculate-test-matches.php
    require_once __DIR__ . '/calculate-test-matches.php';
    
    $phaseScore = calculatePhaseScore($pdo, $userA['id'], $userB['id'], $userA['grades_taught'], $userB['grades_taught']);
    $subjectScore = calculateSubjectScore($userA['subjects_taught'], $userB['subjects_taught']);
    $locationScore = calculateLocationScore($userA, $userB);
    
    $totalScore = $phaseScore['score'] + $subjectScore['score'] + $locationScore['score'];
    
    $matchQuality = $totalScore >= 85 ? 'excellent' :
                   ($totalScore >= 70 ? 'good' :
                   ($totalScore >= 55 ? 'fair' : 'poor'));
    
    $isMutual = ($locationScore['score'] >= 20) ? 1 : 0;
    
    // Normalize IDs
    $userId1 = min($userA['id'], $userB['id']);
    $userId2 = max($userA['id'], $userB['id']);
    $requestId1 = ($userA['id'] == $userId1) ? $userA['request_id'] : $userB['request_id'];
    $requestId2 = ($userB['id'] == $userId2) ? $userB['request_id'] : $userA['request_id'];
    
    // Insert match
    $insertStmt = $pdo->prepare("
        INSERT INTO match_scores (
            user_a_id, user_b_id,
            request_a_id, request_b_id,
            phase_score, subject_score, location_score,
            total_score, match_quality, is_mutual,
            is_mutual_match, match_status, last_calculated
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'potential', NOW()
        )
        ON DUPLICATE KEY UPDATE
            phase_score = VALUES(phase_score),
            subject_score = VALUES(subject_score),
            location_score = VALUES(location_score),
            total_score = VALUES(total_score),
            match_quality = VALUES(match_quality),
            is_mutual = VALUES(is_mutual),
            is_mutual_match = VALUES(is_mutual_match),
            last_calculated = NOW(),
            updated_at = CURRENT_TIMESTAMP
    ");
    
    $insertStmt->execute([
        $userId1, $userId2,
        $requestId1, $requestId2,
        $phaseScore['score'], $subjectScore['score'], $locationScore['score'],
        $totalScore, $matchQuality, $isMutual, $isMutual
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Match saved successfully',
        'match_id' => $pdo->lastInsertId() ?: 'updated'
    ]);
    
} catch (Exception $e) {
    error_log("Save test match error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
