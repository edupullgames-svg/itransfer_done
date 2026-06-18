<?php
/**
 * Phase Assignment API
 * Handles analysis, preview, and assignment of education phases to users
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AuditLogger.php';

header('Content-Type: application/json');

if (!Auth::check() || !Auth::isAdminLevel()) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Admin access required'
    ]);
    exit;
}

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

global $pdo;

// Initialize audit logger
$adminUser = [
    'id' => $_SESSION['user_id'],
    'name' => $_SESSION['user_name'] ?? 'Admin',
    'role' => $_SESSION['user_role'] ?? 'admin'
];
$auditLogger = new AuditLogger($pdo, $adminUser);

try {
    switch ($action) {
        case 'analyze':
            $result = analyzeUsers($pdo);
            echo json_encode(['success' => true, 'data' => $result]);
            break;
            
        case 'preview':
            $result = previewPhaseAssignment($pdo);
            echo json_encode(['success' => true, 'data' => $result]);
            break;
            
        case 'assign':
            $result = assignPhases($pdo, $auditLogger);
            echo json_encode(['success' => true, 'data' => $result]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    error_log("Phase Assignment Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}

/**
 * Analyze current user data and grade distribution
 */
function analyzeUsers($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'admin'");
    $totalUsers = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT user_id) FROM user_grades");
    $usersWithGrades = $stmt->fetchColumn();
    
    $missingGrades = $totalUsers - $usersWithGrades;
    
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT user_id) 
        FROM (
            SELECT user_id,
                   SUM(CASE WHEN grade_level BETWEEN 1 AND 3 THEN 1 ELSE 0 END) as jp,
                   SUM(CASE WHEN grade_level BETWEEN 4 AND 7 THEN 1 ELSE 0 END) as up,
                   SUM(CASE WHEN grade_level BETWEEN 8 AND 9 THEN 1 ELSE 0 END) as js,
                   SUM(CASE WHEN grade_level BETWEEN 10 AND 12 THEN 1 ELSE 0 END) as ss
            FROM user_grades
            GROUP BY user_id
            HAVING (jp > 0) + (up > 0) + (js > 0) + (ss > 0) > 1
        ) as multi_phase
    ");
    $multiPhaseUsers = $stmt->fetchColumn();
    
    return [
        'totalUsers' => (int)$totalUsers,
        'usersWithGrades' => (int)$usersWithGrades,
        'missingGrades' => (int)$missingGrades,
        'multiPhaseUsers' => (int)$multiPhaseUsers
    ];
}

/**
 * Preview phase assignment without writing to database
 */
function previewPhaseAssignment($pdo) {
    $stmt = $pdo->query("
        SELECT u.id, u.name, u.role, GROUP_CONCAT(DISTINCT ug.grade_level ORDER BY ug.grade_level) as grades
        FROM users u
        LEFT JOIN user_grades ug ON u.id = ug.user_id
        WHERE u.role != 'admin'
        GROUP BY u.id, u.name, u.role
        ORDER BY u.name
    ");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $singlePhaseCount = 0;
    $multiPhaseCount = 0;
    $missingGradesCount = 0;
    
    foreach ($users as &$user) {
        $grades = $user['grades'] ? array_map('intval', explode(',', $user['grades'])) : [];
        $user['grades'] = $grades;
        $user['phases'] = calculatePhasesFromGrades($grades);
        
        $phaseCount = count($user['phases']);
        if ($phaseCount === 0) {
            $missingGradesCount++;
        } elseif ($phaseCount === 1) {
            $singlePhaseCount++;
        } else {
            $multiPhaseCount++;
        }
    }
    
    return [
        'users' => $users,
        'singlePhaseCount' => $singlePhaseCount,
        'multiPhaseCount' => $multiPhaseCount,
        'missingGradesCount' => $missingGradesCount
    ];
}

/**
 * Assign phases to all users and write to database
 */
function assignPhases($pdo, $auditLogger) {
    $pdo->beginTransaction();
    
    try {
        $stmt = $pdo->prepare("DELETE FROM user_phases");
        $stmt->execute();
        
        $stmt = $pdo->query("
            SELECT u.id, u.name, u.role, GROUP_CONCAT(DISTINCT ug.grade_level ORDER BY ug.grade_level) as grades
            FROM users u
            LEFT JOIN user_grades ug ON u.id = ug.user_id
            WHERE u.role != 'admin'
            GROUP BY u.id, u.name, u.role
        ");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $totalAssigned = 0;
        $phasesCreated = 0;
        $multiPhaseUsers = 0;
        $skipped = 0;
        
        $insertStmt = $pdo->prepare("
            INSERT INTO user_phases (user_id, phase, is_primary, grade_range)
            VALUES (?, ?, ?, ?)
        ");
        
        foreach ($users as $user) {
            $grades = $user['grades'] ? array_map('intval', explode(',', $user['grades'])) : [];
            
            if (empty($grades)) {
                $skipped++;
                continue;
            }
            
            $phases = calculatePhasesFromGrades($grades);
            
            if (empty($phases)) {
                $skipped++;
                continue;
            }
            
            $isPrimary = true;
            foreach ($phases as $phase) {
                $gradeRange = getGradeRangeForPhase($phase, $grades);
                $insertStmt->execute([
                    $user['id'],
                    $phase,
                    $isPrimary ? 1 : 0,
                    $gradeRange
                ]);
                $phasesCreated++;
                $isPrimary = false; // Only first phase is primary
            }
            
            $totalAssigned++;
            
            if (count($phases) > 1) {
                $multiPhaseUsers++;
            }
            
            $auditLogger->log(
                'phase_assignment',
                'user',
                $user['id'],
                [
                    'grades' => $grades,
                    'phases' => $phases,
                    'phase_count' => count($phases)
                ],
                "Assigned " . count($phases) . " phase(s) to user: " . $user['name']
            );
        }
        
        $pdo->commit();
        
        return [
            'totalAssigned' => $totalAssigned,
            'phasesCreated' => $phasesCreated,
            'multiPhaseUsers' => $multiPhaseUsers,
            'skipped' => $skipped
        ];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Calculate education phases from grade array
 * Supports multi-phase teaching
 */
function calculatePhasesFromGrades($grades) {
    if (empty($grades)) {
        return [];
    }
    
    $grades = array_map('intval', $grades);
    
    $phases = [];
    
    // Define phase ranges
    $phaseRanges = [
        'Junior Primary' => [1, 2, 3],
        'Upper Primary' => [4, 5, 6, 7],
        'Junior Secondary' => [8, 9],
        'Senior Secondary' => [10, 11, 12]
    ];
    
    foreach ($phaseRanges as $phase => $range) {
        $intersection = array_intersect($grades, $range);
        if (!empty($intersection)) {
            $phases[] = $phase;
        }
    }
    
    return $phases;
}

/**
 * Get the specific grade range for a phase based on user's grades
 */
function getGradeRangeForPhase($phase, $grades) {
    $phaseRanges = [
        'Junior Primary' => [1, 2, 3],
        'Upper Primary' => [4, 5, 6, 7],
        'Junior Secondary' => [8, 9],
        'Senior Secondary' => [10, 11, 12]
    ];
    
    $phaseGrades = $phaseRanges[$phase] ?? [];
    $userPhaseGrades = array_intersect($grades, $phaseGrades);
    sort($userPhaseGrades);
    
    if (empty($userPhaseGrades)) {
        return null;
    }
    
    return min($userPhaseGrades) . '-' . max($userPhaseGrades);
}
