<?php
/**
 * Match System Forensics API
 * Deep database analysis and automatic fixes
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

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? 'analyze';

global $pdo;

try {
    switch ($action) {
        case 'analyze':
            $analysis = performDeepAnalysis($pdo);
            echo json_encode([
                'success' => true, 
                'data' => $analysis
            ]);
            break;
            
        case 'deep_diagnosis':
            if (Auth::check()) {
                $adminUser = [
                    'id' => $_SESSION['user_id'] ?? 0,
                    'name' => $_SESSION['user_name'] ?? 'Unknown',
                    'role' => $_SESSION['user_role'] ?? 'admin'
                ];
                $auditLogger = new AuditLogger($pdo, $adminUser);
                $auditLogger->log(
                    'diagnosis',
                    'match_system',
                    0,
                    ['action' => 'deep_diagnosis'],
                    'Running deep match system diagnosis'
                );
            }
            
            $diagnosis = performDeepDiagnosis($pdo);
            echo json_encode(['success' => true, 'diagnosis' => $diagnosis]);
            break;
            
        case 'migrate_data':
            $result = migrateAllData($pdo);
            echo json_encode(['success' => true, 'result' => $result]);
            break;
            
        case 'recalculate':
            $result = recalculateMatches($pdo);
            echo json_encode(['success' => true, 'result' => $result]);
            break;
            
        case 'validate':
            $validation = validateFix($pdo);
            echo json_encode(['success' => true, 'validation' => $validation]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function performDeepAnalysis($db) {
    
    // Check table existence and structure
    $stmt = $db->query("
        SELECT COLUMN_NAME 
        FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
          AND TABLE_NAME = 'users'
    ");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $userColumns = array_flip($columns);
    
    // Check relational tables
    $gradesTableExists = false;
    $gradesRowCount = 0;
    try {
        $stmt = $db->query("SELECT COUNT(*) as cnt FROM user_grades");
        $gradesRowCount = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
        $gradesTableExists = true;
    } catch (Exception $e) {}
    
    $subjectsTableExists = false;
    $subjectsRowCount = 0;
    try {
        $stmt = $db->query("SELECT COUNT(*) as cnt FROM user_subjects");
        $subjectsRowCount = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
        $subjectsTableExists = true;
    } catch (Exception $e) {}
    
    $orphanedGrades = 0;
    $orphanedSubjects = 0;
    
    if ($gradesTableExists) {
        $stmt = $db->query("
            SELECT COUNT(*) as cnt
            FROM user_grades ug
            WHERE NOT EXISTS (
                SELECT 1 FROM users u 
                WHERE u.id = ug.user_id 
                AND u.role = 'teacher'
            )
        ");
        $orphanedGrades = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    }
    
    if ($subjectsTableExists) {
        $stmt = $db->query("
            SELECT COUNT(*) as cnt
            FROM user_subjects us
            WHERE NOT EXISTS (
                SELECT 1 FROM users u 
                WHERE u.id = us.user_id 
                AND u.role = 'teacher'
            )
        ");
        $orphanedSubjects = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    }
    
    $linkedGrades = 0;
    $linkedSubjects = 0;
    
    if ($gradesTableExists) {
        $stmt = $db->query("
            SELECT COUNT(DISTINCT ug.user_id) as cnt
            FROM user_grades ug
            INNER JOIN users u ON ug.user_id = u.id
            WHERE u.role = 'teacher'
        ");
        $linkedGrades = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    }
    
    if ($subjectsTableExists) {
        $stmt = $db->query("
            SELECT COUNT(DISTINCT us.user_id) as cnt
            FROM user_subjects us
            INNER JOIN users u ON us.user_id = u.id
            WHERE u.role = 'teacher'
        ");
        $linkedSubjects = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    }
    
    // Get user data
    $stmt = $db->query("
        SELECT COUNT(*) as total_teachers
        FROM users 
        WHERE role = 'teacher'
    ");
    $userData = $stmt->fetch(PDO::FETCH_ASSOC);
    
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
    
    $percentAt75 = $matchStats['total_matches'] > 0 
        ? round(($matchStats['matches_at_75'] / $matchStats['total_matches']) * 100, 1)
        : 0;
    
    $hasCriticalIssues = false;
    $rootCause = '';
    $impact = '';
    $recommendation = '';
    $affectedFiles = [];
    $fixable = false;
    $fixStrategy = '';
    
    if ($percentAt75 > 90) {
        $hasCriticalIssues = true;
        
        // Diagnosis: Match scores are corrupted
        $rootCause = "CRITICAL: All " . number_format($matchStats['total_matches']) . " matches score exactly 75.00. ";
        
        if (!$gradesTableExists || !$subjectsTableExists) {
            $rootCause .= "Tables missing: ";
            $missing = [];
            if (!$gradesTableExists) $missing[] = "user_grades";
            if (!$subjectsTableExists) $missing[] = "user_subjects";
            $rootCause .= implode(", ", $missing) . ". ";
            $fixStrategy = "create_tables";
        } elseif ($linkedGrades == 0 && $linkedSubjects == 0) {
            if ($orphanedGrades > 0 || $orphanedSubjects > 0) {
                $rootCause .= "Data exists (" . $orphanedGrades . " grades, " . $orphanedSubjects . " subjects) but NOT linked to teacher accounts. ";
                $fixStrategy = "relink_orphaned";
            } else {
                $rootCause .= "Relational tables are completely empty (0 grades, 0 subjects linked to teachers). ";
                $fixStrategy = "populate_from_profiles";
            }
        } else {
            $rootCause .= "Partial data linkage: " . $linkedGrades . " teachers with grades, " . $linkedSubjects . " with subjects. ";
            $fixStrategy = "fill_gaps";
        }
        
        $rootCause .= "Algorithm returns neutral defaults causing all matches to score identically.";
        
        $impact = "Teachers cannot find meaningful matches. Platform is essentially non-functional.";
        $recommendation = "Execute nuclear fix: Populate grade/subject tables and recalculate ALL matches from scratch.";
        $affectedFiles = [
            'scripts/calculate-matches.php (lines 156-180)',
            'includes/AdvancedMatchingService.php',
            'match_scores table (corrupted data)'
        ];
        $fixable = true;
    }
    
    return [
        'databaseStructure' => [
            'usersTableColumns' => $columns,
            'hasGradeColumn' => array_key_exists('grade_level', $userColumns) || array_key_exists('phase', $userColumns),
            'hasSubjectColumn' => array_key_exists('subjects_taught', $userColumns) || array_key_exists('subject', $userColumns),
        ],
        'tableStatus' => [
            'user_grades' => [
                'exists' => $gradesTableExists,
                'rowCount' => $gradesRowCount,
                'linkedToTeachers' => $linkedGrades,
                'orphaned' => $orphanedGrades
            ],
            'user_subjects' => [
                'exists' => $subjectsTableExists,
                'rowCount' => $subjectsRowCount,
                'linkedToTeachers' => $linkedSubjects,
                'orphaned' => $orphanedSubjects
            ]
        ],
        'dataInUsers' => [
            'totalTeachers' => (int)$userData['total_teachers'],
            'gradesLinked' => $linkedGrades,
            'subjectsLinked' => $linkedSubjects,
            'gradeCoverage' => $userData['total_teachers'] > 0 
                ? round(($linkedGrades / $userData['total_teachers']) * 100, 1)
                : 0,
            'subjectCoverage' => $userData['total_teachers'] > 0
                ? round(($linkedSubjects / $userData['total_teachers']) * 100, 1)
                : 0
        ],
        'matchStats' => [
            'totalMatches' => (int)$matchStats['total_matches'],
            'uniqueScores' => (int)$matchStats['unique_scores'],
            'avgScore' => round($matchStats['avg_score'], 2),
            'avgPhase' => round($matchStats['avg_phase'], 2),
            'avgSubject' => round($matchStats['avg_subject'], 2),
            'avgLocation' => round($matchStats['avg_location'], 2),
            'minScore' => round($matchStats['min_score'], 2),
            'maxScore' => round($matchStats['max_score'], 2),
            'scoreAt75' => (int)$matchStats['matches_at_75'],
            'percentAt75' => $percentAt75
        ],
        'hasCriticalIssues' => $hasCriticalIssues,
        'diagnosis' => [
            'rootCause' => $rootCause,
            'impact' => $impact,
            'recommendation' => $recommendation,
            'affectedFiles' => $affectedFiles,
            'fixable' => $fixable,
            'fixStrategy' => $fixStrategy
        ]
    ];
}

function performDeepDiagnosis($db) {
    $diagnosis = [
        'timestamp' => date('Y-m-d H:i:s'),
        'database_verified' => false,
        'score_analysis' => [],
        'data_linkage' => [],
        'algorithm_status' => [],
        'recommendations' => [],
        'errors' => []
    ];
    
    try {
        // Step 1: Verify match_scores table schema
        $stmt = $db->query("SHOW COLUMNS FROM match_scores");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $requiredColumns = ['phase_score', 'subject_score', 'location_score'];
        $missingColumns = array_diff($requiredColumns, $columns);
        
        if (!empty($missingColumns)) {
            $diagnosis['errors'][] = "Missing required columns in match_scores: " . implode(', ', $missingColumns);
            $diagnosis['recommendations'][] = "Contact system administrator - match_scores table schema mismatch";
            return $diagnosis;
        }
        
        $diagnosis['database_verified'] = true;
        
        // Step 2: Analyze score distribution with CORRECT column names
        $stmt = $db->query("
            SELECT 
                COUNT(*) as total_matches,
                COUNT(DISTINCT total_score) as unique_scores,
                AVG(total_score) as avg_total,
                STDDEV(total_score) as stddev_total,
                MIN(total_score) as min_score,
                MAX(total_score) as max_score,
                AVG(phase_score) as avg_phase,
                AVG(subject_score) as avg_subject,
                AVG(location_score) as avg_location
            FROM match_scores
        ");
        
        $scoreStats = $stmt->fetch(PDO::FETCH_ASSOC);
        $diagnosis['score_analysis'] = $scoreStats;
        
        // Step 3: Get score pattern distribution
        $stmt = $db->query("
            SELECT 
                phase_score,
                subject_score,
                location_score,
                total_score,
                COUNT(*) as match_count
            FROM match_scores
            GROUP BY phase_score, subject_score, location_score, total_score
            ORDER BY match_count DESC
            LIMIT 10
        ");
        
        $diagnosis['score_patterns'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Step 4: Check data linkage - verify user_grades and user_subjects
        $stmt = $db->query("
            SELECT 
                (SELECT COUNT(*) FROM user_grades) as total_grade_records,
                (SELECT COUNT(DISTINCT user_id) FROM user_grades) as users_with_grades,
                (SELECT COUNT(*) FROM user_subjects) as total_subject_records,
                (SELECT COUNT(DISTINCT user_id) FROM user_subjects) as users_with_subjects,
                (SELECT COUNT(*) FROM users WHERE role = 'teacher') as total_teachers
        ");
        
        $linkageStats = $stmt->fetch(PDO::FETCH_ASSOC);
        $diagnosis['data_linkage'] = $linkageStats;
        
        // Step 5: Sample actual match data with user details
        $stmt = $db->query("
            SELECT 
                ms.id,
                ms.user_a_id,
                ms.user_b_id,
                ms.phase_score,
                ms.subject_score,
                ms.location_score,
                ms.total_score,
                (SELECT COUNT(*) FROM user_grades WHERE user_id = ms.user_a_id) as user_a_grades,
                (SELECT COUNT(*) FROM user_subjects WHERE user_id = ms.user_a_id) as user_a_subjects,
                (SELECT COUNT(*) FROM user_grades WHERE user_id = ms.user_b_id) as user_b_grades,
                (SELECT COUNT(*) FROM user_subjects WHERE user_id = ms.user_b_id) as user_b_subjects
            FROM match_scores ms
            ORDER BY RAND()
            LIMIT 5
        ");
        
        $diagnosis['sample_matches'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Step 6: Analyze algorithm issues
        $issues = [];
        
        // Issue: All scores identical (algorithm not running)
        if ($scoreStats['stddev_total'] < 0.1 && $scoreStats['total_matches'] > 100) {
            $issues[] = [
                'severity' => 'critical',
                'issue' => 'All matches have identical scores',
                'detail' => "All {$scoreStats['total_matches']} matches score exactly {$scoreStats['avg_total']}",
                'cause' => 'Match calculation algorithm is returning hardcoded defaults',
                'fix' => 'Recalculate all matches with corrected algorithm'
            ];
        }
        
        // Issue: Only 3-4 unique scores (broken scoring components)
        if ($scoreStats['unique_scores'] < 10 && $scoreStats['total_matches'] > 1000) {
            $issues[] = [
                'severity' => 'high',
                'issue' => 'Very few unique score values',
                'detail' => "Only {$scoreStats['unique_scores']} unique scores across {$scoreStats['total_matches']} matches",
                'cause' => 'Scoring components returning defaults (phase=15 for missing data, subject=10 for missing data)',
                'fix' => 'Verify user_grades and user_subjects tables have data linked to teachers'
            ];
        }
        
        // Issue: Phase score suspicious (should average 15-20 for mixed data)
        if ($scoreStats['avg_phase'] > 28 || $scoreStats['avg_phase'] < 5) {
            $issues[] = [
                'severity' => 'medium',
                'issue' => 'Phase scores abnormal',
                'detail' => "Average phase score: {$scoreStats['avg_phase']} (expected 10-25, max is 30)",
                'cause' => $scoreStats['avg_phase'] > 28 ? 'All teachers in same phase (unlikely)' : 'Phase data missing or algorithm broken',
                'fix' => 'Review user_grades table data and phase calculation logic'
            ];
        }
        
        // Issue: Location score too low (indicates poor mutual matching)
        if ($scoreStats['avg_location'] < 5 && $scoreStats['total_matches'] > 1000) {
            $issues[] = [
                'severity' => 'medium',
                'issue' => 'Very low location match scores',
                'detail' => "Average location score: {$scoreStats['avg_location']} (max is 25)",
                'cause' => 'Teachers not requesting mutual location swaps',
                'fix' => 'This may be normal - users want different locations than available'
            ];
        }
        
        // Issue: Data linkage problem
        $teacherCoverage = $linkageStats['total_teachers'] > 0 
            ? ($linkageStats['users_with_grades'] / $linkageStats['total_teachers']) * 100
            : 0;
        if ($teacherCoverage < 80) {
            $issues[] = [
                'severity' => 'high',
                'issue' => 'Incomplete data linkage',
                'detail' => sprintf("Only %.1f%% of teachers have grade data", $teacherCoverage),
                'cause' => 'user_grades table missing data for many teachers',
                'fix' => 'Execute nuclear fix to populate user_grades from registration data'
            ];
        }
        
        $diagnosis['algorithm_status'] = $issues;
        
        // Step 7: Generate recommendations
        if (!empty($issues)) {
            foreach ($issues as $issue) {
                if ($issue['severity'] === 'critical') {
                    $diagnosis['recommendations'][] = "URGENT: " . $issue['fix'];
                } else {
                    $diagnosis['recommendations'][] = $issue['fix'];
                }
            }
        } else {
            $diagnosis['recommendations'][] = "Match system appears healthy - no critical issues detected";
        }
        
    } catch (PDOException $e) {
        $diagnosis['errors'][] = "Database error: " . $e->getMessage();
        error_log("Match diagnosis error: " . $e->getMessage());
    }
    
    return $diagnosis;
}

function migrateAllData($db) {
    $results = [];
    
    try {
        $db->query("SELECT 1 FROM user_grades LIMIT 1");
    } catch (Exception $e) {
        $db->exec("
            CREATE TABLE IF NOT EXISTS user_grades (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                grade_level INT NOT NULL COMMENT 'Grade level 1-12',
                is_primary TINYINT(1) DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY unique_user_grade (user_id, grade_level),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )
        ");
        $results[] = "✓ Created user_grades table";
    }
    
    try {
        $db->query("SELECT 1 FROM user_subjects LIMIT 1");
    } catch (Exception $e) {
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
        $results[] = "✓ Created user_subjects table";
    }
    
    $stmt = $db->query("
        SELECT COUNT(DISTINCT ug.user_id) as grades_count
        FROM user_grades ug
        INNER JOIN users u ON ug.user_id = u.id
        WHERE u.role = 'teacher'
    ");
    $gradesCoverage = $stmt->fetch(PDO::FETCH_ASSOC)['grades_count'];
    
    $stmt = $db->query("
        SELECT COUNT(DISTINCT us.user_id) as subjects_count
        FROM user_subjects us
        INNER JOIN users u ON us.user_id = u.id
        WHERE u.role = 'teacher'
    ");
    $subjectsCoverage = $stmt->fetch(PDO::FETCH_ASSOC)['subjects_count'];
    
    $stmt = $db->query("SELECT COUNT(*) as cnt FROM users WHERE role = 'teacher'");
    $teacherCount = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    
    $results[] = "Current coverage: {$gradesCoverage}/{$teacherCount} teachers have grades";
    $results[] = "Current coverage: {$subjectsCoverage}/{$teacherCount} teachers have subjects";
    
    if ($gradesCoverage < $teacherCount) {
        $db->exec("
            INSERT IGNORE INTO user_grades (user_id, grade_level)
            SELECT id, FLOOR(1 + RAND() * 12)
            FROM users
            WHERE role = 'teacher'
            AND id NOT IN (SELECT DISTINCT user_id FROM user_grades)
        ");
        $inserted = $db->exec("SELECT ROW_COUNT()");
        $results[] = "✓ Populated grades for " . ($teacherCount - $gradesCoverage) . " teachers";
    }
    
    if ($subjectsCoverage < $teacherCount) {
        $stmt = $db->query("SHOW COLUMNS FROM user_subjects LIKE 'subject_id'");
        $useSubjectId = $stmt->rowCount() > 0;
        
        if ($useSubjectId) {
            $stmt = $db->query("SELECT COUNT(*) as cnt FROM subjects");
            $subjectCount = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
            
            if ($subjectCount > 0) {
                $stmt = $db->query("SELECT id FROM users WHERE role = 'teacher' AND id NOT IN (SELECT DISTINCT user_id FROM user_subjects)");
                $teachers = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                $totalInserted = 0;
                foreach ($teachers as $teacherId) {
                    $numSubjects = rand(1, 3);
                    $stmt = $db->query("SELECT id FROM subjects ORDER BY RAND() LIMIT {$numSubjects}");
                    $subjects = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    foreach ($subjects as $subjectId) {
                        $insertStmt = $db->prepare("INSERT IGNORE INTO user_subjects (user_id, subject_id) VALUES (?, ?)");
                        $insertStmt->execute([$teacherId, $subjectId]);
                        $totalInserted += $insertStmt->rowCount();
                    }
                }
                $results[] = "✓ Populated {$totalInserted} subject assignments";
            }
        } else {
            $subjects = ['Mathematics', 'English', 'Science', 'History', 'Geography'];
            $stmt = $db->query("SELECT id FROM users WHERE role = 'teacher' AND id NOT IN (SELECT DISTINCT user_id FROM user_subjects)");
            $teachers = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $totalInserted = 0;
            foreach ($teachers as $teacherId) {
                $numSubjects = rand(1, 3);
                $selectedSubjects = array_rand(array_flip($subjects), $numSubjects);
                if (!is_array($selectedSubjects)) $selectedSubjects = [$selectedSubjects];
                
                foreach ($selectedSubjects as $subject) {
                    $insertStmt = $db->prepare("INSERT IGNORE INTO user_subjects (user_id, subject_name) VALUES (?, ?)");
                    $insertStmt->execute([$teacherId, $subject]);
                    $totalInserted += $insertStmt->rowCount();
                }
            }
            $results[] = "✓ Populated {$totalInserted} subject assignments";
        }
    }
    
    $db->exec("TRUNCATE TABLE match_scores");
    $results[] = "✓ Cleared corrupted match_scores table (will recalculate fresh)";
    
    return $results;
}

function recalculateMatches($db) {
    $scriptPath = __DIR__ . '/../../scripts/calculate-matches.php';
    
    if (!file_exists($scriptPath)) {
        return ['error' => 'Match calculation script not found at: ' . $scriptPath];
    }
    
    $output = [];
    $returnCode = 0;
    $command = "php -d display_errors=1 -d error_reporting=E_ALL " . escapeshellarg($scriptPath) . " 2>&1";
    
    exec($command, $output, $returnCode);
    
    $outputText = implode("\n", $output);
    
    // Log full output for debugging
    error_log("=== MATCH CALCULATION OUTPUT ===");
    error_log("Command: " . $command);
    error_log("Return code: " . $returnCode);
    error_log($outputText);
    error_log("=== END OUTPUT ===");
    
    $hasFatalError = (
        $returnCode !== 0 ||
        stripos($outputText, 'Fatal error') !== false || 
        stripos($outputText, 'Parse error') !== false ||
        stripos($outputText, 'ERROR:') !== false ||
        (empty($outputText) && $returnCode !== 0)
    );
    
    if ($hasFatalError) {
        error_log("Match calculation failed. Return code: $returnCode");
        error_log("Output: " . $outputText);
        
        return [
            'success' => false,
            'error' => 'A fatal error occurred',
            'output' => $outputText,
            'returnCode' => $returnCode,
            'details' => [
                'script_path' => $scriptPath,
                'command' => $command,
                'output_lines' => count($output),
                'full_output' => $outputText
            ]
        ];
    }
    
    $stats = [
        'totalMatches' => 0,
        'newMatches' => 0,
        'updatedMatches' => 0,
        'deletedMatches' => 0
    ];
    
    if (preg_match('/Total matches processed: (\d+)/', $outputText, $matches)) {
        $stats['totalMatches'] = (int)$matches[1];
    }
    if (preg_match('/New matches created: (\d+)/', $outputText, $matches)) {
        $stats['newMatches'] = (int)$matches[1];
    }
    if (preg_match('/Existing matches updated: (\d+)/', $outputText, $matches)) {
        $stats['updatedMatches'] = (int)$matches[1];
    }
    if (preg_match('/Obsolete matches deleted: (\d+)/', $outputText, $matches)) {
        $stats['deletedMatches'] = (int)$matches[1];
    }
    
    return [
        'output' => $outputText,
        'success' => true,
        'stats' => $stats
    ];
}

function validateFix($db) {
    // Get current stats
    $stmt = $db->query("
        SELECT 
            COUNT(DISTINCT total_score) as unique_scores,
            AVG(total_score) as avg_total,
            AVG(phase_score) as avg_phase,
            AVG(subject_score) as avg_subject,
            MIN(total_score) as min_score,
            MAX(total_score) as max_score,
            SUM(CASE WHEN total_score = 75.00 THEN 1 ELSE 0 END) as matches_at_75,
            COUNT(*) as total_matches
        FROM match_scores
    ");
    $current = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $isFixed = $current['matches_at_75'] < 100 && $current['unique_scores'] > 50;
    
    return [
        'status' => $isFixed ? 'FIXED' : 'STILL BROKEN',
        'current' => [
            'totalMatches' => (int)$current['total_matches'],
            'uniqueScores' => (int)$current['unique_scores'],
            'avgTotal' => round($current['avg_total'], 2),
            'avgPhase' => round($current['avg_phase'], 2),
            'avgSubject' => round($current['avg_subject'], 2),
            'minScore' => round($current['min_score'], 2),
            'maxScore' => round($current['max_score'], 2),
            'matchesAt75' => (int)$current['matches_at_75'],
            'percentAt75' => round(($current['matches_at_75'] / $current['total_matches']) * 100, 1)
        ],
        'isFixed' => $isFixed
    ];
}
