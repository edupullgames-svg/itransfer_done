<?php
/**
 * User Match Diagnostic API
 * Provides comprehensive user profile and match analysis data
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

// Check admin authentication
if (!Auth::check() || !Auth::isAdminLevel()) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Admin access required'
    ]);
    exit;
}

global $pdo;
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

try {
    switch ($action) {
        case 'get_user_profile':
            $search = $input['search'] ?? '';
            $result = getUserProfile($pdo, $search);
            echo json_encode($result);
            break;

        case 'get_comparison_test':
            $result = get4UserComparison($pdo);
            echo json_encode($result);
            break;

        default:
            echo json_encode([
                'success' => false,
                'message' => 'Invalid action'
            ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

/**
 * Get complete user profile with grades, subjects, phases, and matches
 */
function getUserProfile($pdo, $search) {
    $stmt = $pdo->prepare("
        SELECT u.*, 
               u.phone as phone,
               p.grades_taught,
               p.subjects_taught,
               s.name as school_name, 
               c.name as circuit, 
               r.name as region
        FROM users u
        LEFT JOIN profiles p ON u.id = p.user_id
        LEFT JOIN schools s ON p.current_school_id = s.id
        LEFT JOIN circuits c ON s.circuit_id = c.id
        LEFT JOIN regions r ON c.region_id = r.id
        WHERE (u.name LIKE ? OR u.email LIKE ?)
          AND u.role != 'admin'
        LIMIT 1
    ");
    $searchTerm = "%$search%";
    $stmt->execute([$searchTerm, $searchTerm]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        return [
            'success' => false,
            'message' => 'User not found'
        ];
    }

    $grades = [];
    if (!empty($user['grades_taught'])) {
        $gradesRaw = explode(',', $user['grades_taught']);
        foreach ($gradesRaw as $grade) {
            $grade = trim($grade);
            // Remove "Grade" prefix if present
            $grade = str_ireplace('grade', '', $grade);
            $grade = trim($grade);
            
            // Convert to integer
            $gradeInt = intval($grade);
            
            // Only include valid grades (1-12)
            if ($gradeInt >= 1 && $gradeInt <= 12) {
                $grades[] = $gradeInt;
            }
        }
        sort($grades);
    }

    // Get user phases (with fallback to calculation from grades)
    $phasesStmt = $pdo->prepare("
        SELECT DISTINCT phase FROM user_phases 
        WHERE user_id = ? 
        ORDER BY FIELD(phase, 'Junior Primary', 'Upper Primary', 'Junior Secondary', 'Senior Secondary')
    ");
    $phasesStmt->execute([$user['id']]);
    $phases = $phasesStmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($phases) && !empty($grades)) {
        $phases = calculatePhasesFromGrades($grades);
    }

    $subjects = [];
    if (!empty($user['subjects_taught'])) {
        $subjectsRaw = explode(',', $user['subjects_taught']);
        foreach ($subjectsRaw as $subject) {
            $subject = trim($subject);
            if (!empty($subject)) {
                $subjects[] = $subject;
            }
        }
    }

    $transferStmt = $pdo->prepare("
        SELECT tr.*, 
               r.name as desired_region,
               c.name as desired_circuit,
               s.name as desired_school,
               DATE_FORMAT(tr.created_at, '%Y-%m-%d %H:%i') as formatted_date
        FROM transfer_requests tr
        LEFT JOIN transfer_request_destinations trd ON tr.id = trd.request_id
        LEFT JOIN regions r ON trd.region_id = r.id
        LEFT JOIN circuits c ON trd.circuit_id = c.id
        LEFT JOIN schools s ON trd.school_id = s.id
        WHERE tr.user_id = ?
        ORDER BY tr.created_at DESC
    ");
    $transferStmt->execute([$user['id']]);
    $transferRequests = $transferStmt->fetchAll(PDO::FETCH_ASSOC);

    // Get top 10 matches with live calculation
    $matches = calculateTopMatches($pdo, $user['id']);

    return [
        'success' => true,
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'] ?: 'Not provided', // Check both sources
            'role' => ucfirst($user['role']), // Capitalize role
            'school_name' => $user['school_name'] ?: 'Not assigned',
            'circuit' => $user['circuit'] ?: 'Unknown',
            'region' => $user['region'] ?: 'Unknown',
            'created_at' => $user['created_at'],
            'approval_status' => $user['status'],
            'grades' => $grades,
            'phases' => $phases,
            'subjects' => $subjects
        ],
        'transfer_requests' => $transferRequests,
        'matches' => $matches
    ];
}

/**
 * Calculate phases from grade array
 */
function calculatePhasesFromGrades($grades) {
    $grades = array_map('intval', $grades);
    
    $phases = [];
    
    if (!empty(array_intersect($grades, [1, 2, 3]))) {
        $phases[] = 'Junior Primary';
    }
    if (!empty(array_intersect($grades, [4, 5, 6, 7]))) {
        $phases[] = 'Upper Primary';
    }
    if (!empty(array_intersect($grades, [8, 9]))) {
        $phases[] = 'Junior Secondary';
    }
    if (!empty(array_intersect($grades, [10, 11, 12]))) {
        $phases[] = 'Senior Secondary';
    }
    
    return $phases;
}

/**
 * Calculate top 10 matches for a user with detailed explanations
 */
function calculateTopMatches($pdo, $userId) {
    // Get user's transfer request data
    $userStmt = $pdo->prepare("
        SELECT tr.*, u.role,
               r.name as current_region,
               c.name as current_circuit,
               s.name as current_school,
               dr.name as desired_region,
               dc.name as desired_circuit,
               ds.name as desired_school
        FROM users u
        LEFT JOIN transfer_requests tr ON u.id = tr.user_id AND tr.status = 'active'
        LEFT JOIN profiles p ON u.id = p.user_id
        LEFT JOIN schools s ON p.current_school_id = s.id
        LEFT JOIN circuits c ON s.circuit_id = c.id
        LEFT JOIN regions r ON c.region_id = r.id
        LEFT JOIN transfer_request_destinations trd ON tr.id = trd.request_id
        LEFT JOIN regions dr ON trd.region_id = dr.id
        LEFT JOIN circuits dc ON trd.circuit_id = dc.id
        LEFT JOIN schools ds ON trd.school_id = ds.id
        WHERE u.id = ?
        LIMIT 1
    ");
    $userStmt->execute([$userId]);
    $userA = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$userA || !$userA['id']) {
        return [];
    }

    // Get other users with same role and active requests
    $potentialMatchesStmt = $pdo->prepare("
        SELECT u.id, u.name, u.role,
               tr.id as request_id,
               r.name as current_region,
               c.name as current_circuit,
               s.name as current_school,
               dr.name as desired_region,
               dc.name as desired_circuit,
               ds.name as desired_school
        FROM users u
        INNER JOIN transfer_requests tr ON u.id = tr.user_id AND tr.status = 'active'
        LEFT JOIN profiles p ON u.id = p.user_id
        LEFT JOIN schools s ON p.current_school_id = s.id
        LEFT JOIN circuits c ON s.circuit_id = c.id
        LEFT JOIN regions r ON c.region_id = r.id
        LEFT JOIN transfer_request_destinations trd ON tr.id = trd.request_id
        LEFT JOIN regions dr ON trd.region_id = dr.id
        LEFT JOIN circuits dc ON trd.circuit_id = dc.id
        LEFT JOIN schools ds ON trd.school_id = ds.id
        WHERE u.id != ?
          AND u.role = ?
          AND u.status = 'active'
        LIMIT 50
    ");
    $potentialMatchesStmt->execute([$userId, $userA['role']]);
    $potentialMatches = $potentialMatchesStmt->fetchAll(PDO::FETCH_ASSOC);

    $matches = [];
    foreach ($potentialMatches as $userB) {
        $phaseResult = calculatePhaseScoreDetailed($pdo, $userId, $userB['id']);
        $subjectResult = calculateSubjectScoreDetailed($pdo, $userId, $userB['id']);
        $locationResult = calculateLocationScoreDetailed($userA, $userB);

        $totalScore = $phaseResult['score'] + $subjectResult['score'] + $locationResult['score'];

        // Only include matches with score >= 45
        if ($totalScore >= 45) {
            $matchQuality = 'poor';
            if ($totalScore >= 85) $matchQuality = 'excellent';
            elseif ($totalScore >= 70) $matchQuality = 'good';
            elseif ($totalScore >= 55) $matchQuality = 'fair';

            $matches[] = [
                'partner_id' => $userB['id'],
                'partner_name' => $userB['name'],
                'partner_role' => $userB['role'],
                'partner_school' => $userB['current_school'] ?: 'Unknown',
                'partner_region' => $userB['current_region'] ?: 'Unknown',
                'total_score' => $totalScore,
                'match_quality' => $matchQuality,
                'phase_score' => $phaseResult['score'],
                'phase_explanation' => $phaseResult['explanation'],
                'subject_score' => $subjectResult['score'],
                'subject_explanation' => $subjectResult['explanation'],
                'location_score' => $locationResult['score'],
                'location_explanation' => $locationResult['explanation']
            ];
        }
    }

    // Sort by total score descending
    usort($matches, function($a, $b) {
        return $b['total_score'] - $a['total_score'];
    });

    return array_slice($matches, 0, 10);
}

/**
 * Calculate phase score with detailed explanation
 */
function calculatePhaseScoreDetailed($pdo, $userAId, $userBId) {
    // Get phases for both users
    $stmt = $pdo->prepare("
        SELECT 
            (SELECT GROUP_CONCAT(DISTINCT phase ORDER BY phase) FROM user_phases WHERE user_id = ?) as phases_a,
            (SELECT GROUP_CONCAT(DISTINCT phase ORDER BY phase) FROM user_phases WHERE user_id = ?) as phases_b
    ");
    $stmt->execute([$userAId, $userBId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    // Fallback: calculate from grades if phases not migrated
    if (!$result['phases_a'] || !$result['phases_b']) {
        return calculatePhaseScoreFromGradesDetailed($pdo, $userAId, $userBId);
    }

    $phasesA = explode(',', $result['phases_a']);
    $phasesB = explode(',', $result['phases_b']);

    $commonPhases = array_intersect($phasesA, $phasesB);
    $commonCount = count($commonPhases);

    if ($commonCount > 0) {
        if (count($phasesA) === count($phasesB) && $commonCount === count($phasesA)) {
            return [
                'score' => 40,
                'explanation' => 'Perfect match: All phases identical (' . implode(', ', $commonPhases) . ')'
            ];
        }
        return [
            'score' => 30,
            'explanation' => 'Partial overlap: Common phases: ' . implode(', ', $commonPhases)
        ];
    }

    // Check adjacent phases
    $adjacentPairs = [
        ['Junior Primary', 'Upper Primary'],
        ['Upper Primary', 'Junior Secondary'],
        ['Junior Secondary', 'Senior Secondary']
    ];

    foreach ($phasesA as $phaseA) {
        foreach ($phasesB as $phaseB) {
            foreach ($adjacentPairs as $pair) {
                if (($phaseA === $pair[0] && $phaseB === $pair[1]) ||
                    ($phaseA === $pair[1] && $phaseB === $pair[0])) {
                    return [
                        'score' => 20,
                        'explanation' => "Adjacent phases: $phaseA and $phaseB"
                    ];
                }
            }
        }
    }

    return [
        'score' => 0,
        'explanation' => 'No common or adjacent phases'
    ];
}

/**
 * Fallback: Calculate phase score from grades with explanation
 */
function calculatePhaseScoreFromGradesDetailed($pdo, $userAId, $userBId) {
    $stmt = $pdo->prepare("
        SELECT 
            (SELECT p.grades_taught FROM profiles p WHERE p.user_id = ?) as grades_a,
            (SELECT p.grades_taught FROM profiles p WHERE p.user_id = ?) as grades_b
    ");
    $stmt->execute([$userAId, $userBId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$result['grades_a'] || !$result['grades_b']) {
        return [
            'score' => 0,
            'explanation' => 'Missing grade data'
        ];
    }

    $gradesA = [];
    foreach (explode(',', $result['grades_a']) as $g) {
        $g = intval(str_ireplace('grade', '', trim($g)));
        if ($g >= 1 && $g <= 12) $gradesA[] = $g;
    }
    
    $gradesB = [];
    foreach (explode(',', $result['grades_b']) as $g) {
        $g = intval(str_ireplace('grade', '', trim($g)));
        if ($g >= 1 && $g <= 12) $gradesB[] = $g;
    }

    if (empty($gradesA) || empty($gradesB)) {
        return [
            'score' => 0,
            'explanation' => 'No valid grades found'
        ];
    }

    $phasesA = calculatePhasesFromGrades($gradesA);
    $phasesB = calculatePhasesFromGrades($gradesB);

    $commonPhases = array_intersect($phasesA, $phasesB);
    $commonCount = count($commonPhases);

    if ($commonCount > 0) {
        if (count($phasesA) === count($phasesB) && $commonCount === count($phasesA)) {
            return [
                'score' => 40,
                'explanation' => 'Perfect match: ' . implode(', ', $commonPhases) . ' (calculated from grades: ' . implode(',', $gradesA) . ')'
            ];
        }
        return [
            'score' => 30,
            'explanation' => 'Common phases: ' . implode(', ', $commonPhases) . ' (User A grades: ' . implode(',', $gradesA) . ' | User B grades: ' . implode(',', $gradesB) . ')'
        ];
    }

    $adjacentPairs = [
        ['Junior Primary', 'Upper Primary'],
        ['Upper Primary', 'Junior Secondary'],
        ['Junior Secondary', 'Senior Secondary']
    ];

    foreach ($phasesA as $phaseA) {
        foreach ($phasesB as $phaseB) {
            foreach ($adjacentPairs as $pair) {
                if (($phaseA === $pair[0] && $phaseB === $pair[1]) ||
                    ($phaseA === $pair[1] && $phaseB === $pair[0])) {
                    return [
                        'score' => 20,
                        'explanation' => "Adjacent phases: User A ($phaseA from grades " . implode(',', $gradesA) . ") and User B ($phaseB from grades " . implode(',', $gradesB) . ")"
                    ];
                }
            }
        }
    }

    return [
        'score' => 0,
        'explanation' => 'No common phases (User A: ' . implode(',', $phasesA) . ' | User B: ' . implode(',', $phasesB) . ')'
    ];
}

/**
 * Calculate subject score with detailed explanation
 */
function calculateSubjectScoreDetailed($pdo, $userAId, $userBId) {
    $stmt = $pdo->prepare("
        SELECT 
            (SELECT p.subjects_taught FROM profiles p WHERE p.user_id = ?) as subjects_a,
            (SELECT p.subjects_taught FROM profiles p WHERE p.user_id = ?) as subjects_b
    ");
    $stmt->execute([$userAId, $userBId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$result['subjects_a'] || !$result['subjects_b']) {
        return [
            'score' => 0,
            'explanation' => 'No subject data available'
        ];
    }

    $subjectsA = array_map('trim', explode(',', $result['subjects_a']));
    $subjectsB = array_map('trim', explode(',', $result['subjects_b']));
    
    // Remove empty values
    $subjectsA = array_filter($subjectsA);
    $subjectsB = array_filter($subjectsB);

    if (empty($subjectsA) || empty($subjectsB)) {
        return [
            'score' => 0,
            'explanation' => 'No valid subjects found'
        ];
    }

    $commonSubjects = array_intersect($subjectsA, $subjectsB);
    $commonCount = count($commonSubjects);
    $avgTotal = (count($subjectsA) + count($subjectsB)) / 2;
    $overlapPercent = ($commonCount / $avgTotal) * 100;

    $commonSubjectNames = !empty($commonSubjects) ? implode(', ', $commonSubjects) : 'None';

    if ($overlapPercent >= 80) {
        return ['score' => 30, 'explanation' => "80%+ overlap: $commonSubjectNames"];
    }
    if ($overlapPercent >= 60) {
        return ['score' => 24, 'explanation' => "60%+ overlap: $commonSubjectNames"];
    }
    if ($overlapPercent >= 40) {
        return ['score' => 18, 'explanation' => "40%+ overlap: $commonSubjectNames"];
    }
    if ($overlapPercent >= 20) {
        return ['score' => 12, 'explanation' => "20%+ overlap: $commonSubjectNames"];
    }
    return ['score' => 6, 'explanation' => "<20% overlap: $commonSubjectNames"];
}

/**
 * Calculate location score with detailed explanation
 */
function calculateLocationScoreDetailed($userA, $userB) {
    $score = 0;
    $explanation = '';

    // Perfect mutual swap
    if ($userA['desired_region'] === $userB['current_region'] &&
        $userB['desired_region'] === $userA['current_region']) {
        $score += 18;
        $explanation = "Mutual region swap: {$userA['current_region']} ↔ {$userB['current_region']}";

        if ($userA['desired_circuit'] === $userB['current_circuit'] &&
            $userB['desired_circuit'] === $userA['current_circuit']) {
            $score += 6;
            $explanation .= " + circuits";
        }

        if ($userA['desired_school'] === $userB['current_school'] &&
            $userB['desired_school'] === $userA['current_school']) {
            $score += 6;
            $explanation .= " + schools";
        }
    }
    // One-way match
    elseif ($userA['desired_region'] === $userB['current_region'] ||
            $userB['desired_region'] === $userA['current_region']) {
        $score += 12;
        $explanation = "One-way region match";
    } else {
        $explanation = "No location match";
    }

    return [
        'score' => min($score, 30),
        'explanation' => $explanation
    ];
}

/**
 * Get 4 random users and compare User A with Users B, C, D
 */
function get4UserComparison($pdo) {
    // Get 4 random active users with transfer requests
    $stmt = $pdo->prepare("
        SELECT DISTINCT u.id, u.name, u.role,
               s.name as school_name,
               r.name as region,
               p.grades_taught,
               p.subjects_taught,
               tr.id as request_id,
               r.name as current_region,
               c.name as current_circuit,
               sc.name as current_school,
               dr.name as desired_region,
               dc.name as desired_circuit,
               ds.name as desired_school
        FROM users u
        INNER JOIN transfer_requests tr ON u.id = tr.user_id AND tr.status = 'active'
        LEFT JOIN profiles p ON u.id = p.user_id
        LEFT JOIN schools s ON p.current_school_id = s.id
        LEFT JOIN circuits c ON s.circuit_id = c.id
        LEFT JOIN regions r ON c.region_id = r.id
        LEFT JOIN transfer_request_destinations trd ON tr.id = trd.request_id
        LEFT JOIN regions dr ON trd.region_id = dr.id
        LEFT JOIN circuits dc ON trd.circuit_id = dc.id
        LEFT JOIN schools ds ON trd.school_id = ds.id
        WHERE u.role != 'admin'
          AND u.status = 'active'
        ORDER BY RAND()
        LIMIT 4
    ");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($users) < 4) {
        return [
            'success' => false,
            'message' => 'Not enough users for comparison test'
        ];
    }

    foreach ($users as &$user) {
        $grades = [];
        if (!empty($user['grades_taught'])) {
            foreach (explode(',', $user['grades_taught']) as $g) {
                $g = intval(str_ireplace('grade', '', trim($g)));
                if ($g >= 1 && $g <= 12) $grades[] = $g;
            }
            sort($grades);
        }
        $user['grades'] = $grades;

        $phasesStmt = $pdo->prepare("SELECT DISTINCT phase FROM user_phases WHERE user_id = ? ORDER BY phase");
        $phasesStmt->execute([$user['id']]);
        $user['phases'] = $phasesStmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($user['phases']) && !empty($user['grades'])) {
            $user['phases'] = calculatePhasesFromGrades($user['grades']);
        }

        $subjects = [];
        if (!empty($user['subjects_taught'])) {
            $subjects = array_filter(array_map('trim', explode(',', $user['subjects_taught'])));
        }
        $user['subjects'] = $subjects;
    }

    // Calculate matches between User A and Users B, C, D
    $userA = $users[0];
    $comparisons = [];

    for ($i = 1; $i < 4; $i++) {
        $userB = $users[$i];
        $phaseResult = calculatePhaseScoreDetailed($pdo, $userA['id'], $userB['id']);
        $subjectResult = calculateSubjectScoreDetailed($pdo, $userA['id'], $userB['id']);
        $locationResult = calculateLocationScoreDetailed($userA, $userB);

        $totalScore = $phaseResult['score'] + $subjectResult['score'] + $locationResult['score'];

        $comparisons[] = [
            'user_letter' => chr(65 + $i), // B, C, D
            'total_score' => $totalScore,
            'phase_score' => $phaseResult['score'],
            'phase_explanation' => $phaseResult['explanation'],
            'subject_score' => $subjectResult['score'],
            'subject_explanation' => $subjectResult['explanation'],
            'location_score' => $locationResult['score'],
            'location_explanation' => $locationResult['explanation']
        ];
    }

    return [
        'success' => true,
        'users' => $users,
        'comparisons' => $comparisons
    ];
}
