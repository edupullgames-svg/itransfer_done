<?php
/**
 * SQL Diagnostics API Endpoint
 * Runs comprehensive SQL-based validation of match calculation system
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

// Verify authentication
$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

global $pdo;
$db = $pdo;

$action = $_GET['action'] ?? 'full_diagnostic';

try {
    switch ($action) {
        case 'full_diagnostic':
            $results = runFullDiagnostic($db);
            echo json_encode(['success' => true, 'data' => $results]);
            break;
            
        case 'test_calculation':
            $userAId = $_GET['user_a'] ?? null;
            $userBId = $_GET['user_b'] ?? null;
            
            if (!$userAId || !$userBId) {
                throw new Exception('Missing user IDs');
            }
            
            $results = testCalculation($db, $userAId, $userBId);
            echo json_encode(['success' => true, 'data' => $results]);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}

function runFullDiagnostic($db) {
    $results = [];
    
    // Schema validation
    $results['schema'] = validateSchema($db);
    
    // Data validation
    $results['data'] = validateData($db);
    
    // Score analysis
    $results['scores'] = analyzeScores($db);
    
    // Recommendations
    $results['recommendations'] = generateRecommendations($results);
    
    return $results;
}

function validateSchema($db) {
    $requiredTables = [
        'users' => ['id', 'role', 'approval_status'],
        'transfer_requests' => ['id', 'user_id', 'status', 'current_region', 'desired_region'],
        'user_grades' => ['id', 'user_id', 'grade_level'],
        'user_subjects' => ['id', 'user_id', 'subject_id'],
        'match_scores' => ['id', 'user_a_id', 'user_b_id', 'phase_score', 'subject_score', 'location_score', 'total_score']
    ];
    
    $validation = [];
    
    foreach ($requiredTables as $table => $columns) {
        // Check table exists
        $stmt = $db->query("SHOW TABLES LIKE '$table'");
        $exists = $stmt->rowCount() > 0;
        
        if (!$exists) {
            $validation[$table] = [
                'exists' => false,
                'status' => 'critical',
                'message' => "Table does not exist"
            ];
            continue;
        }
        
        // Check columns
        $stmt = $db->query("SHOW COLUMNS FROM $table");
        $existingColumns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $missingColumns = array_diff($columns, $existingColumns);
        
        $validation[$table] = [
            'exists' => true,
            'columns_valid' => empty($missingColumns),
            'missing_columns' => $missingColumns,
            'status' => empty($missingColumns) ? 'ok' : 'warning',
            'message' => empty($missingColumns) ? 'All columns present' : 'Missing columns: ' . implode(', ', $missingColumns)
        ];
    }
    
    return $validation;
}

function validateData($db) {
    // Active users count
    $stmt = $db->query("
        SELECT COUNT(DISTINCT u.id) as count
        FROM users u
        INNER JOIN transfer_requests tr ON u.id = tr.user_id
        WHERE tr.status = 'active'
          AND u.approval_status = 'approved'
    ");
    $activeUsers = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Users with grades
    $stmt = $db->query("
        SELECT COUNT(DISTINCT user_id) as count 
        FROM user_grades
        WHERE user_id IN (
            SELECT DISTINCT u.id
            FROM users u
            INNER JOIN transfer_requests tr ON u.id = tr.user_id
            WHERE tr.status = 'active' AND u.approval_status = 'approved'
        )
    ");
    $usersWithGrades = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Users with subjects
    $stmt = $db->query("
        SELECT COUNT(DISTINCT user_id) as count 
        FROM user_subjects
        WHERE user_id IN (
            SELECT DISTINCT u.id
            FROM users u
            INNER JOIN transfer_requests tr ON u.id = tr.user_id
            WHERE tr.status = 'active' AND u.approval_status = 'approved'
        )
    ");
    $usersWithSubjects = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    return [
        'active_users' => $activeUsers,
        'users_with_grades' => $usersWithGrades,
        'users_with_subjects' => $usersWithSubjects,
        'grade_coverage_percent' => $activeUsers > 0 ? round(($usersWithGrades / $activeUsers) * 100, 1) : 0,
        'subject_coverage_percent' => $activeUsers > 0 ? round(($usersWithSubjects / $activeUsers) * 100, 1) : 0
    ];
}

function analyzeScores($db) {
    $stmt = $db->query("SELECT COUNT(*) as count FROM match_scores");
    $totalMatches = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($totalMatches == 0) {
        return [
            'total_matches' => 0,
            'message' => 'No matches in database'
        ];
    }
    
    $stmt = $db->query("
        SELECT 
            COUNT(*) as total,
            MIN(total_score) as min_score,
            MAX(total_score) as max_score,
            AVG(total_score) as avg_score,
            AVG(phase_score) as avg_phase,
            AVG(subject_score) as avg_subject,
            AVG(location_score) as avg_location,
            COUNT(DISTINCT total_score) as unique_scores
        FROM match_scores
    ");
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Detect if using neutral defaults
    $usingPhaseDefault = abs($stats['avg_phase'] - 20) < 1;
    $usingSubjectDefault = abs($stats['avg_subject'] - 12) < 1;
    
    return [
        'total_matches' => $totalMatches,
        'min_score' => $stats['min_score'],
        'max_score' => $stats['max_score'],
        'avg_score' => round($stats['avg_score'], 2),
        'avg_phase' => round($stats['avg_phase'], 2),
        'avg_subject' => round($stats['avg_subject'], 2),
        'avg_location' => round($stats['avg_location'], 2),
        'unique_scores' => $stats['unique_scores'],
        'using_phase_default' => $usingPhaseDefault,
        'using_subject_default' => $usingSubjectDefault,
        'algorithm_working' => !$usingPhaseDefault && !$usingSubjectDefault && $stats['unique_scores'] > 10
    ];
}

function generateRecommendations($results) {
    $recommendations = [];
    
    // Schema issues
    foreach ($results['schema'] as $table => $validation) {
        if ($validation['status'] == 'critical') {
            $recommendations[] = [
                'severity' => 'critical',
                'issue' => "Table '$table' does not exist",
                'fix' => "Run database migration to create table",
                'sql' => "-- Check migration files in database/migrations/"
            ];
        } elseif ($validation['status'] == 'warning') {
            $recommendations[] = [
                'severity' => 'warning',
                'issue' => "Table '$table' missing columns",
                'fix' => "Add missing columns: " . implode(', ', $validation['missing_columns'])
            ];
        }
    }
    
    // Data coverage issues
    if ($results['data']['grade_coverage_percent'] < 100) {
        $missing = $results['data']['active_users'] - $results['data']['users_with_grades'];
        $recommendations[] = [
            'severity' => 'warning',
            'issue' => "$missing active users have no grade data",
            'fix' => "Populate user_grades table",
            'sql' => "INSERT INTO user_grades (user_id, grade_level) SELECT id, 8 FROM users WHERE role='teacher' AND NOT EXISTS (SELECT 1 FROM user_grades WHERE user_id=users.id);"
        ];
    }
    
    if ($results['data']['subject_coverage_percent'] < 100) {
        $missing = $results['data']['active_users'] - $results['data']['users_with_subjects'];
        $recommendations[] = [
            'severity' => 'warning',
            'issue' => "$missing active users have no subject data",
            'fix' => "Populate user_subjects table",
            'sql' => "INSERT INTO user_subjects (user_id, subject_id) SELECT id, 1 FROM users WHERE role='teacher' AND NOT EXISTS (SELECT 1 FROM user_subjects WHERE user_id=users.id);"
        ];
    }
    
    // Algorithm issues
    if (isset($results['scores']['algorithm_working']) && !$results['scores']['algorithm_working']) {
        $recommendations[] = [
            'severity' => 'critical',
            'issue' => "Match algorithm returning default scores",
            'fix' => "Fix data population and recalculate all matches",
            'action' => "Run Nuclear Fix to populate data and recalculate"
        ];
    }
    
    return $recommendations;
}

function testCalculation($db, $userAId, $userBId) {
    // Get user details
    $stmt = $db->prepare("
        SELECT id, name, role 
        FROM users 
        WHERE id IN (?, ?)
    ");
    $stmt->execute([$userAId, $userBId]);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Test phase score
    $stmt = $db->prepare("
        SELECT 
            (SELECT GROUP_CONCAT(DISTINCT grade_level ORDER BY grade_level) 
             FROM user_grades WHERE user_id = ?) as grades_a,
            (SELECT GROUP_CONCAT(DISTINCT grade_level ORDER BY grade_level)
             FROM user_grades WHERE user_id = ?) as grades_b
    ");
    $stmt->execute([$userAId, $userBId]);
    $gradeData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Test subject score
    $stmt = $db->prepare("
        SELECT COUNT(DISTINCT sa.subject_id) as common_subjects,
               (SELECT COUNT(DISTINCT subject_id) FROM user_subjects WHERE user_id = ?) as total_a,
               (SELECT COUNT(DISTINCT subject_id) FROM user_subjects WHERE user_id = ?) as total_b
        FROM user_subjects sa
        INNER JOIN user_subjects sb ON sa.subject_id = sb.subject_id
        WHERE sa.user_id = ? AND sb.user_id = ?
    ");
    $stmt->execute([$userAId, $userBId, $userAId, $userBId]);
    $subjectData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return [
        'users' => $users,
        'grade_data' => $gradeData,
        'subject_data' => $subjectData
    ];
}
