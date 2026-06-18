<?php
/**
 * Match Details API
 * Returns comprehensive match information including score breakdown
 */

require_once '../config.php';
require_once '../includes/Auth.php';
require_once '../includes/Database.php';

header('Content-Type: application/json');

// Check authentication
$auth = new Auth();
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error_code' => 'AUTH_001',
        'message' => 'Authentication required'
    ]);
    exit;
}

$userId = $auth->getUserId();
$matchId = $_GET['match_id'] ?? null;

if (!$matchId) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error_code' => 'MATCH_DTL_001',
        'message' => 'Match ID is required'
    ]);
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Get match details with full user information
    $stmt = $db->prepare("
        SELECT 
            ms.*,
            ua.id as user_a_id,
            ua.name as user_a_name,
            ua.email as user_a_email,
            ua.phone as user_a_phone,
            ua.role as user_a_role,
            ua.current_school as user_a_school,
            ua.years_experience as user_a_experience,
            ub.id as user_b_id,
            ub.name as user_b_name,
            ub.email as user_b_email,
            ub.phone as user_b_phone,
            ub.role as user_b_role,
            ub.current_school as user_b_school,
            ub.years_experience as user_b_experience,
            tra.current_region as tra_current_region,
            tra.current_circuit as tra_current_circuit,
            tra.desired_region as tra_desired_region,
            tra.desired_circuit as tra_desired_circuit,
            trb.current_region as trb_current_region,
            trb.current_circuit as trb_current_circuit,
            trb.desired_region as trb_desired_region,
            trb.desired_circuit as trb_desired_circuit
        FROM match_scores ms
        INNER JOIN users ua ON ms.user_a_id = ua.id
        INNER JOIN users ub ON ms.user_b_id = ub.id
        LEFT JOIN transfer_requests tra ON ms.request_a_id = tra.id
        LEFT JOIN transfer_requests trb ON ms.request_b_id = trb.id
        WHERE ms.id = ?
          AND (ms.user_a_id = ? OR ms.user_b_id = ?)
          AND ua.approval_status = 'approved'
          AND ub.approval_status = 'approved'
    ");
    
    $stmt->execute([$matchId, $userId, $userId]);
    $match = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$match) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'error_code' => 'MATCH_DTL_002',
            'message' => 'Match not found or access denied'
        ]);
        exit;
    }
    
    // Determine which user is "me" and which is "them"
    $isUserA = ($match['user_a_id'] == $userId);
    $me = [
        'id' => $isUserA ? $match['user_a_id'] : $match['user_b_id'],
        'name' => $isUserA ? $match['user_a_name'] : $match['user_b_name'],
        'role' => $isUserA ? $match['user_a_role'] : $match['user_b_role'],
        'school' => $isUserA ? $match['user_a_school'] : $match['user_b_school'],
        'experience' => $isUserA ? $match['user_a_experience'] : $match['user_b_experience'],
        'current_region' => $isUserA ? $match['tra_current_region'] : $match['trb_current_region'],
        'current_circuit' => $isUserA ? $match['tra_current_circuit'] : $match['trb_current_circuit'],
        'desired_region' => $isUserA ? $match['tra_desired_region'] : $match['trb_desired_region'],
        'desired_circuit' => $isUserA ? $match['tra_desired_circuit'] : $match['trb_desired_circuit'],
    ];
    
    $them = [
        'id' => $isUserA ? $match['user_b_id'] : $match['user_a_id'],
        'name' => $isUserA ? $match['user_b_name'] : $match['user_a_name'],
        'email' => $isUserA ? $match['user_b_email'] : $match['user_a_email'],
        'phone' => $isUserA ? $match['user_b_phone'] : $match['user_a_phone'],
        'role' => $isUserA ? $match['user_b_role'] : $match['user_a_role'],
        'school' => $isUserA ? $match['user_b_school'] : $match['user_a_school'],
        'experience' => $isUserA ? $match['user_b_experience'] : $match['user_a_experience'],
        'current_region' => $isUserA ? $match['trb_current_region'] : $match['tra_current_region'],
        'current_circuit' => $isUserA ? $match['trb_current_circuit'] : $match['tra_current_circuit'],
        'desired_region' => $isUserA ? $match['trb_desired_region'] : $match['tra_desired_region'],
        'desired_circuit' => $isUserA ? $match['trb_desired_circuit'] : $match['tra_desired_circuit'],
    ];
    
    // Get subjects for both users
    $subjectStmt = $db->prepare("
        SELECT us.user_id, s.name as subject_name
        FROM user_subjects us
        INNER JOIN subjects s ON us.subject_id = s.id
        WHERE us.user_id IN (?, ?)
    ");
    $subjectStmt->execute([$match['user_a_id'], $match['user_b_id']]);
    $subjects = $subjectStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $mySubjects = [];
    $theirSubjects = [];
    foreach ($subjects as $subject) {
        if ($subject['user_id'] == $me['id']) {
            $mySubjects[] = $subject['subject_name'];
        } else {
            $theirSubjects[] = $subject['subject_name'];
        }
    }
    
    // Get grades for both users
    $gradeStmt = $db->prepare("
        SELECT user_id, GROUP_CONCAT(grade_level ORDER BY grade_level) as grades
        FROM user_grades
        WHERE user_id IN (?, ?)
        GROUP BY user_id
    ");
    $gradeStmt->execute([$match['user_a_id'], $match['user_b_id']]);
    $grades = $gradeStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $myGrades = '';
    $theirGrades = '';
    foreach ($grades as $grade) {
        if ($grade['user_id'] == $me['id']) {
            $myGrades = $grade['grades'];
        } else {
            $theirGrades = $grade['grades'];
        }
    }
    
    $me['subjects'] = $mySubjects;
    $me['grades'] = $myGrades;
    $them['subjects'] = $theirSubjects;
    $them['grades'] = $theirGrades;
    
    // Build match breakdown explanation
    $breakdown = [
        'phase' => [
            'score' => floatval($match['phase_score']),
            'max' => 40, // Updated from 30 to 40 points
            'explanation' => getPhaseExplanation($match['phase_score'])
        ],
        'subjects' => [
            'score' => floatval($match['subject_score']),
            'max' => 30, // Updated from 25 to 30 points
            'explanation' => getSubjectExplanation($match['subject_score'], $mySubjects, $theirSubjects)
        ],
        'location' => [
            'score' => floatval($match['location_score']),
            'max' => 30, // Updated from 25 to 30 points
            'explanation' => getLocationExplanation($match['location_score'], $me, $them)
        ]
    ];

    echo json_encode([
        'success' => true,
        'data' => [
            'match_id' => $match['id'],
            'total_score' => floatval($match['total_score']),
            'match_quality' => $match['match_quality'],
            'is_mutual' => (bool)$match['is_mutual'],
            'created_at' => $match['created_at'],
            'me' => $me,
            'them' => $them,
            'score_breakdown' => $breakdown
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Match Details API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error_code' => 'MATCH_DTL_003',
        'message' => 'Failed to retrieve match details',
        'debug' => $e->getMessage()
    ]);
}

// Helper functions for explanations
function getPhaseExplanation($score) {
    if ($score >= 30) return "You both teach the same phase - perfect compatibility!";
    if ($score >= 15) return "You teach adjacent phases - good compatibility.";
    return "Different teaching phases - may have limited compatibility.";
}

function getSubjectExplanation($score, $mySubjects, $theirSubjects) {
    $common = array_intersect($mySubjects, $theirSubjects);
    $count = count($common);
    
    if ($count === 0) return "No common subjects.";
    if ($count === 1) return "You share 1 common subject: " . implode(', ', $common);
    return "You share $count common subjects: " . implode(', ', $common);
}

function getLocationExplanation($score, $me, $them) {
    if ($score >= 20) {
        return "Perfect mutual swap! You want {$them['current_region']} and they want {$me['current_region']}.";
    }
    if ($score >= 10) {
        return "One-way location match - beneficial for one party.";
    }
    return "No direct location match.";
}
