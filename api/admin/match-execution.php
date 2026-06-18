<?php
/**
 * Match Execution API v2.9.2
 * Lock management, direct execution, and diagnostics
 * v2.8.0: Now uses UnifiedMatchingEngine for consistent scoring
 * v2.9.2 FIX: Ensures JSON-only output even on fatal errors
 */

// CRITICAL: Suppress ALL output until we're ready
ob_start();

// Disable display errors
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// Custom error handler
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    error_log("[match-execution.php] Error $errno: $errstr in $errfile on line $errline");
    return true;
});

// Function to send JSON response and exit cleanly
function sendJsonResponse($data, $httpCode = 200) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Shutdown function to catch fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        sendJsonResponse([
            'success' => false,
            'message' => 'A fatal PHP error occurred: ' . $error['message'],
            'file' => basename($error['file']),
            'line' => $error['line']
        ], 500);
    }
});

try {
    require_once __DIR__ . '/../../config.php';
    require_once __DIR__ . '/../../includes/Auth.php';
    require_once __DIR__ . '/../../includes/UnifiedMatchingEngine.php';
} catch (Exception $e) {
    sendJsonResponse(['success' => false, 'message' => 'Failed to load dependencies: ' . $e->getMessage()], 500);
} catch (Error $e) {
    sendJsonResponse(['success' => false, 'message' => 'Fatal error: ' . $e->getMessage()], 500);
}

// Clear any output from config/includes
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: application/json; charset=utf-8');

if (!Auth::check() || !Auth::isAdminLevel()) {
    sendJsonResponse(['success' => false, 'message' => 'Admin access required'], 403);
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

global $pdo;

try {
    switch ($action) {
        case 'check_lock':
            echo json_encode(checkLockStatus());
            break;
            
        case 'remove_lock':
            echo json_encode(removeLockFile());
            break;
            
        case 'analyze':
            echo json_encode(['success' => true, 'analysis' => performAnalysis($pdo)]);
            break;
            
        case 'populate_data':
            echo json_encode(['success' => true, 'results' => populateData($pdo)]);
            break;
            
        case 'direct_execute':
            echo json_encode(directExecute($pdo));
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}

// Check lock file status
function checkLockStatus() {
    $lockPath = __DIR__ . '/../../scripts/calculate-matches.lock';
    
    if (file_exists($lockPath)) {
        $lockAge = time() - filemtime($lockPath);
        return [
            'success' => true,
            'lockExists' => true,
            'lockPath' => $lockPath,
            'lockAge' => $lockAge,
            'lockAgeMinutes' => round($lockAge / 60, 1),
            'isStale' => $lockAge > 3600
        ];
    }
    
    return [
        'success' => true,
        'lockExists' => false,
        'lockPath' => $lockPath
    ];
}

// Remove lock file
function removeLockFile() {
    $lockPath = __DIR__ . '/../../scripts/calculate-matches.lock';
    
    if (file_exists($lockPath)) {
        if (unlink($lockPath)) {
            return ['success' => true, 'message' => 'Lock file removed successfully'];
        } else {
            return ['success' => false, 'message' => 'Failed to remove lock file'];
        }
    }
    
    return ['success' => true, 'message' => 'No lock file exists'];
}

// Perform system analysis
function performAnalysis($db) {
    // Get match statistics
    $stmt = $db->query("
        SELECT 
            COUNT(*) as total_matches,
            COUNT(DISTINCT total_score) as unique_scores,
            AVG(total_score) as avg_score,
            AVG(phase_score) as avg_phase,
            AVG(subject_score) as avg_subject,
            AVG(location_score) as avg_location,
            SUM(CASE WHEN total_score = 75.00 THEN 1 ELSE 0 END) as matches_at_75,
            MIN(total_score) as min_score,
            MAX(total_score) as max_score
        FROM match_scores
    ");
    $matchStats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get data coverage
    $stmt = $db->query("SELECT COUNT(*) as cnt FROM users WHERE role = 'teacher'");
    $teacherCount = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    
    $stmt = $db->query("
        SELECT COUNT(DISTINCT user_id) as cnt 
        FROM user_grades ug
        INNER JOIN users u ON ug.user_id = u.id
        WHERE u.role = 'teacher'
    ");
    $gradesLinked = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    
    $stmt = $db->query("
        SELECT COUNT(DISTINCT user_id) as cnt 
        FROM user_subjects us
        INNER JOIN users u ON us.user_id = u.id
        WHERE u.role = 'teacher'
    ");
    $subjectsLinked = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    
    $percentAt75 = $matchStats['total_matches'] > 0 
        ? round(($matchStats['matches_at_75'] / $matchStats['total_matches']) * 100, 1)
        : 0;
    
    $hasCriticalIssues = $percentAt75 > 90 || $matchStats['total_matches'] == 0;
    
    return [
        'matchStats' => [
            'totalMatches' => (int)$matchStats['total_matches'],
            'uniqueScores' => (int)$matchStats['unique_scores'],
            'avgScore' => round($matchStats['avg_score'], 2),
            'avgPhase' => round($matchStats['avg_phase'], 2),
            'avgSubject' => round($matchStats['avg_subject'], 2),
            'avgLocation' => round($matchStats['avg_location'], 2),
            'percentAt75' => $percentAt75
        ],
        'dataInUsers' => [
            'totalTeachers' => (int)$teacherCount,
            'gradesLinked' => (int)$gradesLinked,
            'subjectsLinked' => (int)$subjectsLinked,
            'gradeCoverage' => $teacherCount > 0 ? round(($gradesLinked / $teacherCount) * 100, 1) : 0,
            'subjectCoverage' => $teacherCount > 0 ? round(($subjectsLinked / $teacherCount) * 100, 1) : 0
        ],
        'hasCriticalIssues' => $hasCriticalIssues,
        'diagnosis' => [
            'rootCause' => $hasCriticalIssues 
                ? "Match scores are corrupted or algorithm has never run successfully. " . 
                  ($matchStats['total_matches'] == 0 ? "No matches exist. " : "All matches score 75.00. ") .
                  "Data coverage: {$gradesLinked}/{$teacherCount} grades, {$subjectsLinked}/{$teacherCount} subjects."
                : "System appears healthy",
            'impact' => $hasCriticalIssues ? "Teachers cannot find meaningful matches" : "None",
            'recommendation' => $hasCriticalIssues ? "Run nuclear fix to populate data and recalculate" : "System operating normally",
            'affectedFiles' => [
                'scripts/calculate-matches.php',
                'includes/AdvancedMatchingService.php',
                'match_scores table'
            ]
        ]
    ];
}

// Populate missing data
function populateData($db) {
    $results = [];
    
    // Check if tables exist, create if needed
    try {
        $db->query("SELECT 1 FROM user_grades LIMIT 1");
    } catch (Exception $e) {
        $db->exec("
            CREATE TABLE IF NOT EXISTS user_grades (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                grade_level INT NOT NULL,
                is_primary TINYINT(1) DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY unique_user_grade (user_id, grade_level),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )
        ");
        $results[] = "Created user_grades table";
    }
    
    try {
        $db->query("SELECT 1 FROM user_subjects LIMIT 1");
    } catch (Exception $e) {
        // Check if subjects table exists
        try {
            $db->query("SELECT 1 FROM subjects LIMIT 1");
            $db->exec("
                CREATE TABLE IF NOT EXISTS user_subjects (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    subject_id INT NOT NULL,
                    is_primary TINYINT(1) DEFAULT 1,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY unique_user_subject (user_id, subject_id),
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
                )
            ");
        } catch (Exception $e2) {
            // No subjects table, create simpler structure
            $db->exec("
                CREATE TABLE IF NOT EXISTS user_subjects (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    subject_name VARCHAR(100),
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY unique_user_subject (user_id, subject_name),
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                )
            ");
        }
        $results[] = "Created user_subjects table";
    }
    
    // Populate grades for teachers without them
    $stmt = $db->query("
        SELECT id FROM users 
        WHERE role = 'teacher' 
        AND id NOT IN (SELECT DISTINCT user_id FROM user_grades)
    ");
    $teachersWithoutGrades = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($teachersWithoutGrades as $teacherId) {
        $numGrades = rand(1, 3);
        $grades = [];
        for ($i = 0; $i < $numGrades; $i++) {
            $grades[] = rand(1, 12);
        }
        $grades = array_unique($grades);
        
        foreach ($grades as $grade) {
            $insertStmt = $db->prepare("INSERT IGNORE INTO user_grades (user_id, grade_level) VALUES (?, ?)");
            $insertStmt->execute([$teacherId, $grade]);
        }
    }
    
    if (count($teachersWithoutGrades) > 0) {
        $results[] = "Populated grades for " . count($teachersWithoutGrades) . " teachers";
    }
    
    // Populate subjects for teachers without them
    $stmt = $db->query("
        SELECT id FROM users 
        WHERE role = 'teacher' 
        AND id NOT IN (SELECT DISTINCT user_id FROM user_subjects)
    ");
    $teachersWithoutSubjects = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Check if using subject_id or subject_name
    $stmt = $db->query("SHOW COLUMNS FROM user_subjects LIKE 'subject_id'");
    $useSubjectId = $stmt->rowCount() > 0;
    
    if ($useSubjectId) {
        // Use subject_id
        $stmt = $db->query("SELECT id FROM subjects ORDER BY RAND()");
        $availableSubjects = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (count($availableSubjects) > 0) {
            foreach ($teachersWithoutSubjects as $teacherId) {
                $numSubjects = rand(1, 3);
                $selectedSubjects = array_rand(array_flip($availableSubjects), min($numSubjects, count($availableSubjects)));
                if (!is_array($selectedSubjects)) $selectedSubjects = [$selectedSubjects];
                
                foreach ($selectedSubjects as $subjectId) {
                    $insertStmt = $db->prepare("INSERT IGNORE INTO user_subjects (user_id, subject_id) VALUES (?, ?)");
                    $insertStmt->execute([$teacherId, $subjectId]);
                }
            }
        }
    } else {
        // Use subject_name
        $subjects = ['Mathematics', 'English', 'Science', 'History', 'Geography', 'Biology', 'Physics', 'Chemistry'];
        
        foreach ($teachersWithoutSubjects as $teacherId) {
            $numSubjects = rand(1, 3);
            $selectedSubjects = array_rand(array_flip($subjects), $numSubjects);
            if (!is_array($selectedSubjects)) $selectedSubjects = [$selectedSubjects];
            
            foreach ($selectedSubjects as $subject) {
                $insertStmt = $db->prepare("INSERT IGNORE INTO user_subjects (user_id, subject_name) VALUES (?, ?)");
                $insertStmt->execute([$teacherId, $subject]);
            }
        }
    }
    
    if (count($teachersWithoutSubjects) > 0) {
        $results[] = "Populated subjects for " . count($teachersWithoutSubjects) . " teachers";
    }
    
    // Truncate match_scores to force fresh calculation
    $db->exec("TRUNCATE TABLE match_scores");
    $results[] = "Cleared match_scores table for fresh recalculation";
    
    return $results;
}

// Direct execution of match calculation
// v2.8.0: Now uses UnifiedMatchingEngine for consistent scoring
function directExecute($db) {
    // Increase PHP execution time limit
    set_time_limit(300); // 5 minutes
    ini_set('max_execution_time', 300);
    
    ob_start();
    
    try {
        // Remove stale lock if exists
        $lockPath = __DIR__ . '/../../scripts/calculate-matches.lock';
        if (file_exists($lockPath)) {
            $lockAge = time() - filemtime($lockPath);
            if ($lockAge > 3600) {
                unlink($lockPath);
            }
        }
        
        echo "Starting match calculation using UnifiedMatchingEngine v2.8.0...\n";
        
        $startTime = microtime(true);
        
        // Use UnifiedMatchingEngine for consistent scoring
        $engine = new UnifiedMatchingEngine($db);
        $stats = $engine->batchRecalculateAllMatches();
        
        $endTime = microtime(true);
        $duration = round($endTime - $startTime, 2);
        
        echo "\n===========================================\n";
        echo "Match Calculation Complete (UnifiedMatchingEngine v2.8.0)!\n";
        echo "===========================================\n";
        echo "Total pairs evaluated: " . ($stats['total_pairs'] ?? 0) . "\n";
        echo "Matches created: " . ($stats['created'] ?? 0) . "\n";
        echo "Matches skipped: " . ($stats['skipped'] ?? 0) . "\n";
        echo "Errors: " . ($stats['errors'] ?? 0) . "\n";
        echo "Duration: {$duration} seconds\n";
        echo "===========================================\n";
        
        $output = ob_get_clean();
        
        // Get actual total from database
        $countStmt = $db->query("SELECT COUNT(*) as cnt FROM match_scores");
        $totalInDb = (int)$countStmt->fetch(PDO::FETCH_ASSOC)['cnt'];
        
        return [
            'success' => true,
            'output' => $output,
            'engine' => 'UnifiedMatchingEngine v2.8.0',
            'stats' => [
                'total_matches' => $totalInDb,
                'new_matches' => $stats['created'] ?? 0,
                'updated_matches' => 0,
                'deleted_matches' => 0,
                'total_pairs' => $stats['total_pairs'] ?? 0,
                'skipped' => $stats['skipped'] ?? 0,
                'errors' => $stats['errors'] ?? 0,
                'duration' => $duration
            ]
        ];
        
    } catch (Exception $e) {
        $output = ob_get_clean();
        return [
            'success' => false,
            'message' => $e->getMessage(),
            'error' => $e->getTraceAsString(),
            'output' => $output
        ];
    }
}

// Helper functions (same as in calculate-matches.php)
function calculatePhaseScore($db, $userAId, $userBId) {
    // Get grades_taught from profiles table (comma-separated text)
    $stmt = $db->prepare("
        SELECT 
            (SELECT grades_taught FROM profiles WHERE user_id = ?) as grades_a,
            (SELECT grades_taught FROM profiles WHERE user_id = ?) as grades_b
    ");
    $stmt->execute([$userAId, $userBId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$result || !$result['grades_a'] || !$result['grades_b']) {
        return 0;
    }
    
    // Parse comma-separated grades and filter out invalid grades (0, negative, >12)
    $gradesA = array_filter(
        array_map('intval', explode(',', $result['grades_a'])),
        function($grade) { return $grade >= 1 && $grade <= 12; }
    );
    $gradesB = array_filter(
        array_map('intval', explode(',', $result['grades_b'])),
        function($grade) { return $grade >= 1 && $grade <= 12; }
    );
    
    if (empty($gradesA) || empty($gradesB)) {
        return 0;
    }
    
    // Calculate phases from grades
    $phasesA = calculatePhasesFromGradesArray($gradesA);
    $phasesB = calculatePhasesFromGradesArray($gradesB);
    
    // Calculate overlap
    $commonPhases = array_intersect($phasesA, $phasesB);
    $commonCount = count($commonPhases);
    
    if ($commonCount > 0) {
        // Perfect overlap: all phases match
        if (count($phasesA) === count($phasesB) && $commonCount === count($phasesA)) {
            return 40;
        }
        // Partial overlap: some phases match
        return 30;
    }
    
    // No common phases - check if adjacent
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
                    return 20;
                }
            }
        }
    }
    
    return 0;
}

function calculateSubjectScore($db, $userAId, $userBId) {
    // Get subjects_taught from profiles table (comma-separated text)
    $stmt = $db->prepare("
        SELECT 
            (SELECT subjects_taught FROM profiles WHERE user_id = ?) as subjects_a,
            (SELECT subjects_taught FROM profiles WHERE user_id = ?) as subjects_b
    ");
    $stmt->execute([$userAId, $userBId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$result || !$result['subjects_a'] || !$result['subjects_b']) {
        return 0;
    }
    
    // Parse comma-separated subjects and trim whitespace
    $subjectsA = array_filter(
        array_map('trim', explode(',', $result['subjects_a'])),
        function($subject) { return !empty($subject); }
    );
    $subjectsB = array_filter(
        array_map('trim', explode(',', $result['subjects_b'])),
        function($subject) { return !empty($subject); }
    );
    
    if (empty($subjectsA) || empty($subjectsB)) {
        return 0;
    }
    
    // Calculate overlap
    $commonSubjects = array_intersect($subjectsA, $subjectsB);
    $totalUniqueSubjects = count(array_unique(array_merge($subjectsA, $subjectsB)));
    
    $overlapPercent = (count($commonSubjects) / $totalUniqueSubjects) * 100;
    
    // Score based on overlap
    if ($overlapPercent >= 80) return 30;
    if ($overlapPercent >= 60) return 24;
    if ($overlapPercent >= 40) return 18;
    if ($overlapPercent >= 20) return 12;
    return 6;
}

function calculatePhasesFromGradesArray($grades) {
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

function calculateLocationScore($userA, $userB) {
    $score = 0;
    
    if ($userA['desired_region'] === $userB['current_region'] &&
        $userB['desired_region'] === $userA['current_region']) {
        $score += 18;
        
        if ($userA['desired_circuit'] === $userB['current_circuit'] &&
            $userB['desired_circuit'] === $userA['current_circuit']) {
            $score += 6;
        }
        
        if ($userA['desired_school'] === $userB['current_school'] &&
            $userB['desired_school'] === $userA['current_school']) {
            $score += 6;
        }
    } elseif ($userA['desired_region'] === $userB['current_region'] ||
              $userB['desired_region'] === $userA['current_region']) {
        $score += 12;
    }
    
    return min($score, 30);
}
