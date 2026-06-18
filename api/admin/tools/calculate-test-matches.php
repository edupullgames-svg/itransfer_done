<?php
/**
 * Calculate Test Matches API
 * Uses UnifiedMatchingEngine for consistent scoring
 */

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/UnifiedMatchingEngine.php';

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $userIds = $input['user_ids'] ?? [];
    
    if (count($userIds) < 2 || count($userIds) > 4) {
        echo json_encode([
            'success' => false,
            'message' => 'Please select 2-4 users'
        ]);
        exit;
    }
    
    global $pdo;
    
    $matchingEngine = new UnifiedMatchingEngine($pdo);
    
    // Get user profiles
    $users = [];
    foreach ($userIds as $userId) {
        $profile = $matchingEngine->getUserMatchProfile($userId);
        if ($profile) {
            $users[] = $profile;
        }
    }
    
    $matches = [];
    $formula = UnifiedMatchingEngine::getFormulaInfo();
    
    // Calculate all pairs
    for ($i = 0; $i < count($users); $i++) {
        for ($j = $i + 1; $j < count($users); $j++) {
            $userA = $users[$i];
            $userB = $users[$j];
            
            $scores = $matchingEngine->calculateMatchScore($userA, $userB, true);
            
            $matches[] = [
                'user_a_id' => $userA['id'],
                'user_a_name' => $userA['name'],
                'user_b_id' => $userB['id'],
                'user_b_name' => $userB['name'],
                'location_score' => $scores['location_score'],
                'phase_score' => $scores['phase_score'],
                'grade_score' => $scores['grade_score'],
                'subject_score' => $scores['subject_score'],
                'total_score' => $scores['total_score'],
                'is_mutual' => $scores['is_mutual'] ? 1 : 0,
                'disqualified' => $scores['disqualified'],
                'disqualified_reason' => $scores['disqualified_reason'] ?? null,
                'explanation' => $scores['explanation'] ?? [
                    'role' => $scores['disqualified_reason'] ?? 'N/A',
                    'location' => 'N/A - Disqualified',
                    'phase' => 'N/A - Disqualified',
                    'grade' => 'N/A - Disqualified',
                    'subject' => 'N/A - Disqualified'
                ]
            ];
        }
    }
    
    // Sort by total score descending
    usort($matches, function($a, $b) {
        return $b['total_score'] - $a['total_score'];
    });
    
    echo json_encode([
        'success' => true,
        'matches' => $matches,
        'formula' => [
            'version' => $formula['version'],
            'location_max' => $formula['components']['location']['max'],
            'phase_max' => $formula['components']['phase']['max'],
            'grade_max' => $formula['components']['grade']['max'],
            'subject_max' => $formula['components']['subject']['max'],
            'total_max' => $formula['total_max']
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Calculate test matches error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
