<?php
/**
 * User Matches API
 * Get potential matches for a specific user
 * Method: GET
 * 
 * UPDATED: Now uses UnifiedMatchingEngine for consistent scoring
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/UnifiedMatchingEngine.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    $admin = requireAdminAccess();
    
    $userId = $_GET['user_id'] ?? null;
    $limit = min((int)($_GET['limit'] ?? 20), 50);
    $recalculate = isset($_GET['recalculate']) && $_GET['recalculate'] === 'true';
    
    if (!$userId || !is_numeric($userId)) {
        jsonResponse(false, 'Valid user_id required', [], 400);
    }
    
    $stmt = $pdo->prepare("
        SELECT tr.id, tr.status 
        FROM transfer_requests tr 
        WHERE tr.user_id = ? AND tr.status = 'active'
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $userTransfer = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$userTransfer) {
        // User has no active transfer request - return early with helpful message
        $stmt = $pdo->prepare("SELECT u.id, u.name FROM users u WHERE u.id = ?");
        $stmt->execute([$userId]);
        $userBasic = $stmt->fetch(PDO::FETCH_ASSOC);
        
        jsonResponse(true, 'User has no active transfer request', [
            'user' => [
                'id' => $userBasic['id'] ?? $userId,
                'name' => $userBasic['name'] ?? 'Unknown',
                'has_active_transfer' => false
            ],
            'matches' => [],
            'stats' => [
                'total_matches' => 0,
                'mutual_matches' => 0,
                'high_compatibility' => 0,
                'excellent_matches' => 0
            ],
            'total_found' => 0,
            'message' => 'This user needs to create a transfer request first before matches can be found.'
        ]);
    }
    
    $engine = new UnifiedMatchingEngine($pdo);
    
    if ($recalculate) {
        set_time_limit(60); // Allow 60 seconds for recalculation
        
        $engine->calculateMatchesForUser($userId);
        error_log("[User Matches API] Recalculated matches for user $userId using UnifiedMatchingEngine");
    }
    
    // Get user's profile for matching context
    $stmt = $pdo->prepare("
        SELECT 
            u.id, u.name, u.status,
            p.teaching_phases, p.primary_teaching_phase,
            tr.current_region, tr.current_circuit, tr.current_school,
            tr.desired_region, tr.desired_circuit, tr.desired_school,
            tr.status as transfer_status
        FROM users u
        LEFT JOIN profiles p ON u.id = p.user_id
        LEFT JOIN transfer_requests tr ON u.id = tr.user_id AND tr.status = 'active'
        WHERE u.id = ?
    ");
    $stmt->execute([$userId]);
    $userProfile = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$userProfile) {
        jsonResponse(false, 'User not found', [], 404);
    }
    
    $stmt = $pdo->prepare("
        SELECT 
            ms.user_a_id,
            ms.user_b_id,
            ms.total_score,
            COALESCE(ms.phase_score, 0) as phase_score,
            COALESCE(ms.subject_score, 0) as subject_score,
            COALESCE(ms.location_score, 0) as location_score,
            COALESCE(ms.grade_score, 0) as grade_score,
            ms.is_mutual_match,
            ms.match_quality,
            ms.last_calculated,
            u.id as match_user_id, 
            u.name as match_name, 
            u.email as match_email,
            u.profile_picture_url,
            u.gender,
            u.role,
            u.status as user_status,
            p.teaching_phases as match_teaching_phases,
            p.primary_teaching_phase as match_primary_phase,
            tr.current_region as match_current_region,
            tr.current_circuit as match_current_circuit,
            tr.current_school as match_current_school,
            tr.desired_region as match_desired_region,
            tr.desired_circuit as match_desired_circuit,
            tr.desired_school as match_desired_school,
            tr.status as match_transfer_status
        FROM match_scores ms
        JOIN users u ON (
            (ms.user_a_id = ? AND ms.user_b_id = u.id) OR
            (ms.user_b_id = ? AND ms.user_a_id = u.id)
        )
        LEFT JOIN profiles p ON u.id = p.user_id
        LEFT JOIN transfer_requests tr ON u.id = tr.user_id AND tr.status = 'active'
        WHERE (ms.user_a_id = ? OR ms.user_b_id = ?)
        AND u.id != ?
        AND u.status = 'active'
        ORDER BY ms.is_mutual_match DESC, ms.total_score DESC
        LIMIT ?
    ");
    $stmt->execute([$userId, $userId, $userId, $userId, $userId, $limit]);
    $matches = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Process matches for display
    $processedMatches = [];
    foreach ($matches as $match) {
        // Parse teaching phases
        $phases = [];
        if (!empty($match['match_teaching_phases'])) {
            $teachingPhases = json_decode($match['match_teaching_phases'], true);
            if (is_array($teachingPhases)) {
                foreach ($teachingPhases as $phaseName => $phaseData) {
                    $phases[] = [
                        'name' => ucfirst(str_replace('-', ' ', $phaseName)),
                        'grades' => $phaseData['grades'] ?? [],
                        'subjects' => array_map(function($s) {
                            return $s['name'] ?? $s['subject_name'] ?? 'Unknown';
                        }, $phaseData['subjects'] ?? [])
                    ];
                }
            }
        }
        
        $processedMatches[] = [
            'user_id' => $match['match_user_id'],
            'name' => $match['match_name'],
            'email' => $match['match_email'],
            'avatar' => $match['profile_picture_url'],
            'gender' => $match['gender'],
            'role' => $match['role'],
            'scores' => [
                'total' => round($match['total_score'], 1),
                'phase' => round($match['phase_score'], 1),
                'subject' => round($match['subject_score'], 1),
                'location' => round($match['location_score'], 1),
                'grade' => round($match['grade_score'], 1)
            ],
            'is_mutual' => (bool)$match['is_mutual_match'],
            'match_quality' => $match['match_quality'],
            'phases' => $phases,
            'primary_phase' => $match['match_primary_phase'] ? ucfirst(str_replace('-', ' ', $match['match_primary_phase'])) : null,
            'location' => [
                'current_region' => $match['match_current_region'],
                'current_circuit' => $match['match_current_circuit'],
                'current_school' => $match['match_current_school'],
                'desired_region' => $match['match_desired_region'],
                'desired_circuit' => $match['match_desired_circuit'],
                'desired_school' => $match['match_desired_school']
            ],
            'has_active_transfer' => $match['match_transfer_status'] === 'active',
            'last_calculated' => $match['last_calculated'] ?? null
        ];
    }
    
    $stats = [
        'total_matches' => count($processedMatches),
        'mutual_matches' => count(array_filter($processedMatches, fn($m) => $m['is_mutual'])),
        'high_compatibility' => count(array_filter($processedMatches, fn($m) => $m['scores']['total'] >= 70)),
        'excellent_matches' => count(array_filter($processedMatches, fn($m) => $m['scores']['total'] >= 85))
    ];
    
    jsonResponse(true, 'Matches retrieved successfully', [
        'formula_version' => UnifiedMatchingEngine::FORMULA_VERSION,
        'user' => [
            'id' => $userProfile['id'],
            'name' => $userProfile['name'],
            'has_active_transfer' => $userProfile['transfer_status'] === 'active'
        ],
        'matches' => $processedMatches,
        'stats' => $stats,
        'total_found' => count($processedMatches)
    ]);
    
} catch (PDOException $e) {
    error_log("[User Matches API] Database Error: " . $e->getMessage());
    jsonResponse(false, 'Database error while loading matches. Please try again.', [
        'error_code' => 'DB_ERROR',
        'hint' => 'The match_scores table may need updating. Try recalculating matches.'
    ], 500);
} catch (Exception $e) {
    error_log("[User Matches API] Error: " . $e->getMessage());
    jsonResponse(false, $e->getMessage(), [], 500);
}
