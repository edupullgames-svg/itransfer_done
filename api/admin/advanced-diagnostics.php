<?php
/**
 * Advanced Diagnostics API
 * Backend for comprehensive system testing with auto-fix capabilities
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/Database.php';

// Admin check
if (!Auth::check() || !Auth::isAdminLevel()) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'error_code' => 'ADMIN_REQUIRED',
        'message' => 'Admin access required'
    ]);
    exit;
}

$test = $_GET['test'] ?? null;
$action = $_GET['action'] ?? null;

try {
    if ($action) {
        handleAction($action);
    } elseif ($test) {
        runTest($test);
    } else {
        echo json_encode([
            'success' => false,
            'error_code' => 'INVALID_REQUEST',
            'message' => 'Test or action parameter required'
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error_code' => 'EXCEPTION',
        'message' => $e->getMessage(),
        'trace' => DEBUG_MODE ? $e->getTraceAsString() : null
    ]);
}

function runTest($test) {
    switch ($test) {
        case 'db_connection':
            testDatabaseConnection();
            break;
        case 'match_system_deep':
            testMatchSystemDeep();
            break;
        case 'data_integrity_deep':
            testDataIntegrityDeep();
            break;
        default:
            echo json_encode([
                'success' => false,
                'error_code' => 'INVALID_TEST',
                'message' => 'Unknown test: ' . $test
            ]);
    }
}

function handleAction($action) {
    switch ($action) {
        case 'auto_fix_all':
            autoFixAll();
            break;
        case 'apply_fix':
            applySpecificFix();
            break;
        default:
            echo json_encode([
                'success' => false,
                'error_code' => 'INVALID_ACTION',
                'message' => 'Unknown action: ' . $action
            ]);
    }
}

function testDatabaseConnection() {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("SELECT DATABASE() as db_name, VERSION() as version");
        $info = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'message' => 'Database connection successful',
            'details' => $info
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'error_code' => 'DB_CONNECTION_FAILED',
            'message' => 'Database connection failed: ' . $e->getMessage()
        ]);
    }
}

function testMatchSystemDeep() {
    try {
        $db = Database::getInstance()->getConnection();
        
        // Check table structure
        $stmt = $db->query("SHOW COLUMNS FROM match_scores");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Check if user_grades and user_subjects exist and have data
        $stmt = $db->query("SHOW TABLES LIKE 'user_grades'");
        $gradesTableExists = $stmt->rowCount() > 0;
        
        $stmt = $db->query("SHOW TABLES LIKE 'user_subjects'");
        $subjectsTableExists = $stmt->rowCount() > 0;
        
        $gradesCount = 0;
        $subjectsCount = 0;
        
        if ($gradesTableExists) {
            $stmt = $db->query("SELECT COUNT(*) FROM user_grades");
            $gradesCount = $stmt->fetchColumn();
        }
        
        if ($subjectsTableExists) {
            $stmt = $db->query("SELECT COUNT(*) FROM user_subjects");
            $subjectsCount = $stmt->fetchColumn();
        }
        
        // Get match statistics
        $stmt = $db->query("
            SELECT 
                COUNT(*) as total_matches,
                COUNT(DISTINCT total_score) as unique_scores,
                MIN(total_score) as min_score,
                MAX(total_score) as max_score,
                AVG(total_score) as avg_score,
                STDDEV(total_score) as score_stddev
            FROM match_scores
        ");
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Analyze the problem
        $issues = [];
        $fixable = false;
        $fix = null;
        $affectedFiles = [];
        
        // CRITICAL ISSUE: All scores identical
        if ($stats['total_matches'] > 0 && $stats['unique_scores'] == 1) {
            $issues[] = "CRITICAL: All {$stats['total_matches']} matches have identical score ({$stats['avg_score']})";
            
            // ROOT CAUSE ANALYSIS
            if ($gradesCount == 0 && $subjectsCount == 0) {
                $issues[] = "ROOT CAUSE: user_grades and user_subjects tables are EMPTY";
                $issues[] = "The match algorithm returns neutral default scores (15 for phase, 10 for subjects) when these tables have no data";
                $issues[] = "Combined with other defaults, this totals exactly {$stats['avg_score']} for ALL matches";
                
                $fixable = true;
                $fix = [
                    'type' => 'populate_user_data',
                    'description' => "Fix: Populate user_grades and user_subjects tables from existing user profiles.\n\nThis will:\n1. Extract grades_taught and subjects_taught from profiles table\n2. Insert proper relational data into user_grades and user_subjects\n3. Recalculate all matches with real algorithm scores",
                    'params' => ['recalculate' => true]
                ];
                $affectedFiles = [
                    'scripts/calculate-matches.php (calculatePhaseScore function)',
                    'scripts/calculate-matches.php (calculateSubjectScore function)',
                    'includes/AdvancedMatchingService.php'
                ];
            } elseif ($gradesCount == 0) {
                $issues[] = "ROOT CAUSE: user_grades table is EMPTY (but user_subjects has data)";
                $fixable = true;
                $fix = [
                    'type' => 'populate_user_grades',
                    'description' => "Fix: Populate user_grades table from existing profiles data",
                    'params' => ['recalculate' => true]
                ];
                $affectedFiles = ['scripts/calculate-matches.php (calculatePhaseScore function)'];
            } elseif ($subjectsCount == 0) {
                $issues[] = "ROOT CAUSE: user_subjects table is EMPTY (but user_grades has data)";
                $fixable = true;
                $fix = [
                    'type' => 'populate_user_subjects',
                    'description' => "Fix: Populate user_subjects table from existing profiles data",
                    'params' => ['recalculate' => true]
                ];
                $affectedFiles = ['scripts/calculate-matches.php (calculateSubjectScore function)'];
            } else {
                $issues[] = "ROOT CAUSE: Match calculation algorithm has a bug - tables have data but scores are still identical";
                $affectedFiles = [
                    'scripts/calculate-matches.php',
                    'includes/AdvancedMatchingService.php'
                ];
            }
        }
        
        $success = empty($issues);
        
        echo json_encode([
            'success' => $success,
            'error_code' => $success ? null : 'MATCH_CALCULATION_BROKEN',
            'message' => $success ? 'Match system is functioning correctly' : 'Match calculation has critical issues',
            'details' => [
                'table_structure' => ['columns' => $columns],
                'data_tables' => [
                    'user_grades' => ['exists' => $gradesTableExists, 'count' => $gradesCount],
                    'user_subjects' => ['exists' => $subjectsTableExists, 'count' => $subjectsCount]
                ],
                'statistics' => $stats,
                'issues' => $issues
            ],
            'fixable' => $fixable,
            'fix' => $fix,
            'affected_files' => $affectedFiles
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'error_code' => 'MATCH_TEST_FAILED',
            'message' => 'Match system test failed: ' . $e->getMessage()
        ]);
    }
}

function testDataIntegrityDeep() {
    try {
        $db = Database::getInstance()->getConnection();
        
        $issues = [];
        $warnings = [];
        $stats = [];
        
        // Check users
        $stmt = $db->query("SELECT COUNT(*) as total FROM users");
        $userCount = $stmt->fetchColumn();
        $stats['users'] = ['total' => $userCount];
        
        // Check profiles - this is where grades_taught and subjects_taught are stored
        $stmt = $db->query("
            SELECT COUNT(*) as total,
                   SUM(CASE WHEN grades_taught IS NOT NULL AND grades_taught != '' THEN 1 ELSE 0 END) as with_grades,
                   SUM(CASE WHEN subjects_taught IS NOT NULL AND subjects_taught != '' THEN 1 ELSE 0 END) as with_subjects
            FROM profiles
        ");
        $profileStats = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['profiles'] = $profileStats;
        
        // Check user_grades and user_subjects
        $stmt = $db->query("SELECT COUNT(*) FROM user_grades");
        $gradesCount = $stmt->fetchColumn();
        $stats['user_grades'] = ['count' => $gradesCount];
        
        $stmt = $db->query("SELECT COUNT(*) FROM user_subjects");
        $subjectsCount = $stmt->fetchColumn();
        $stats['user_subjects'] = ['count' => $subjectsCount];
        
        // DATA INTEGRITY CHECK: profiles has data but user_grades/user_subjects are empty
        if ($profileStats['with_grades'] > 0 && $gradesCount == 0) {
            $issues[] = "Data mismatch: {$profileStats['with_grades']} profiles have grades_taught but user_grades table is EMPTY";
            $issues[] = "This causes match algorithm to return default scores instead of calculating real compatibility";
        }
        
        if ($profileStats['with_subjects'] > 0 && $subjectsCount == 0) {
            $issues[] = "Data mismatch: {$profileStats['with_subjects']} profiles have subjects_taught but user_subjects table is EMPTY";
        }
        
        // Check transfer requests
        $stmt = $db->query("SELECT COUNT(*) as total FROM transfer_requests WHERE status = 'active'");
        $activeRequests = $stmt->fetchColumn();
        $stats['transfer_requests'] = ['active' => $activeRequests];
        
        if ($activeRequests == 0) {
            $warnings[] = 'No active transfer requests';
        }
        
        $fixable = !empty($issues);
        $fix = null;
        
        if ($fixable) {
            $fix = [
                'type' => 'sync_user_data',
                'description' => "Fix: Synchronize data from profiles table to user_grades and user_subjects tables.\n\nThis will parse grades_taught and subjects_taught from profiles and create proper relational records.",
                'params' => []
            ];
        }
        
        echo json_encode([
            'success' => empty($issues),
            'warnings' => !empty($warnings),
            'error_code' => !empty($issues) ? 'DATA_INTEGRITY_ISSUES' : null,
            'message' => empty($issues) ? 'Data integrity check passed' : 'Data synchronization issues detected',
            'details' => [
                'stats' => $stats,
                'issues' => $issues,
                'warnings' => $warnings
            ],
            'fixable' => $fixable,
            'fix' => $fix
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'error_code' => 'DATA_CHECK_FAILED',
            'message' => 'Data integrity check failed: ' . $e->getMessage()
        ]);
    }
}

function autoFixAll() {
    try {
        $db = Database::getInstance()->getConnection();
        $fixesApplied = [];
        
        // Fix 1: Populate user_grades and user_subjects from profiles
        $result = populateUserDataTables($db);
        if ($result['success']) {
            $fixesApplied[] = "Populated user_grades: {$result['grades_inserted']} records";
            $fixesApplied[] = "Populated user_subjects: {$result['subjects_inserted']} records";
        }
        
        // Fix 2: Recalculate all matches
        $result = recalculateMatches();
        if ($result['success']) {
            $fixesApplied[] = "Recalculated matches: {$result['matches_processed']} processed";
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'All fixes applied successfully',
            'fixes_applied' => $fixesApplied
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'error_code' => 'AUTO_FIX_FAILED',
            'message' => 'Auto-fix failed: ' . $e->getMessage()
        ]);
    }
}

function applySpecificFix() {
    $fixType = $_GET['fix_type'] ?? null;
    $input = json_decode(file_get_contents('php://input'), true);
    
    try {
        $db = Database::getInstance()->getConnection();
        
        switch ($fixType) {
            case 'populate_user_data':
            case 'populate_user_grades':
            case 'populate_user_subjects':
            case 'sync_user_data':
                $result = populateUserDataTables($db);
                if ($input['recalculate'] ?? false) {
                    recalculateMatches();
                }
                echo json_encode([
                    'success' => true,
                    'message' => 'User data populated successfully',
                    'details' => $result
                ]);
                break;
                
            default:
                echo json_encode([
                    'success' => false,
                    'error_code' => 'UNKNOWN_FIX',
                    'message' => 'Unknown fix type: ' . $fixType
                ]);
        }
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'error_code' => 'FIX_FAILED',
            'message' => 'Fix failed: ' . $e->getMessage()
        ]);
    }
}

function populateUserDataTables($db) {
    $gradesInserted = 0;
    $subjectsInserted = 0;
    
    // Get all profiles with grades and subjects data
    $stmt = $db->query("
        SELECT user_id, grades_taught, subjects_taught 
        FROM profiles 
        WHERE (grades_taught IS NOT NULL AND grades_taught != '') 
           OR (subjects_taught IS NOT NULL AND subjects_taught != '')
    ");
    $profiles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($profiles as $profile) {
        $userId = $profile['user_id'];
        
        // Parse and insert grades
        if (!empty($profile['grades_taught'])) {
            $grades = parseGrades($profile['grades_taught']);
            foreach ($grades as $grade) {
                try {
                    $stmt = $db->prepare("
                        INSERT IGNORE INTO user_grades (user_id, grade_level) 
                        VALUES (?, ?)
                    ");
                    if ($stmt->execute([$userId, $grade])) {
                        $gradesInserted++;
                    }
                } catch (Exception $e) {
                    error_log("Failed to insert grade for user $userId: " . $e->getMessage());
                }
            }
        }
        
        // Parse and insert subjects
        if (!empty($profile['subjects_taught'])) {
            $subjects = parseSubjects($profile['subjects_taught']);
            foreach ($subjects as $subject) {
                try {
                    // Get or create subject ID
                    $stmt = $db->prepare("SELECT id FROM subjects WHERE name = ?");
                    $stmt->execute([$subject]);
                    $subjectId = $stmt->fetchColumn();
                    
                    if (!$subjectId) {
                        $stmt = $db->prepare("INSERT INTO subjects (name) VALUES (?)");
                        $stmt->execute([$subject]);
                        $subjectId = $db->lastInsertId();
                    }
                    
                    $stmt = $db->prepare("
                        INSERT IGNORE INTO user_subjects (user_id, subject_id) 
                        VALUES (?, ?)
                    ");
                    if ($stmt->execute([$userId, $subjectId])) {
                        $subjectsInserted++;
                    }
                } catch (Exception $e) {
                    error_log("Failed to insert subject for user $userId: " . $e->getMessage());
                }
            }
        }
    }
    
    return [
        'success' => true,
        'grades_inserted' => $gradesInserted,
        'subjects_inserted' => $subjectsInserted
    ];
}

function parseGrades($gradesString) {
    // Handle formats like: "1-7", "8,9,10", "Grade 8-10", etc.
    $grades = [];
    $gradesString = preg_replace('/[^0-9,-]/', '', $gradesString);
    
    if (preg_match('/(\d+)-(\d+)/', $gradesString, $matches)) {
        for ($i = $matches[1]; $i <= $matches[2]; $i++) {
            $grades[] = $i;
        }
    } else {
        $parts = explode(',', $gradesString);
        foreach ($parts as $part) {
            $part = trim($part);
            if (is_numeric($part) && $part >= 1 && $part <= 12) {
                $grades[] = (int)$part;
            }
        }
    }
    
    return array_unique($grades);
}

function parseSubjects($subjectsString) {
    // Handle JSON array or comma-separated string
    if (strpos($subjectsString, '[') === 0) {
        $subjects = json_decode($subjectsString, true);
    } else {
        $subjects = array_map('trim', explode(',', $subjectsString));
    }
    
    return array_filter(array_unique($subjects));
}

function recalculateMatches() {
    // Execute the match calculation script
    $scriptPath = __DIR__ . '/../../scripts/calculate-matches.php';
    $output = [];
    $returnCode = 0;
    
    exec("php $scriptPath 2>&1", $output, $returnCode);
    
    // Parse output for statistics
    $outputText = implode("\n", $output);
    preg_match('/Total matches processed: (\d+)/', $outputText, $matches);
    $matchesProcessed = $matches[1] ?? 0;
    
    return [
        'success' => $returnCode === 0,
        'matches_processed' => $matchesProcessed,
        'output' => $outputText
    ];
}
