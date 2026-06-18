<?php
/**
 * System Diagnostics API
 * Backend for comprehensive system testing
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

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

$test = $_GET['test'] ?? 'all';

try {
    switch ($test) {
        case 'db_connection':
            testDatabaseConnection();
            break;
        
        case 'check_tables':
            checkRequiredTables();
            break;
        
        case 'data_integrity':
            checkDataIntegrity();
            break;
        
        case 'match_system':
            checkMatchSystem();
            break;
        
        default:
            echo json_encode([
                'success' => false,
                'error_code' => 'INVALID_TEST',
                'message' => 'Invalid test specified'
            ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error_code' => 'TEST_EXCEPTION',
        'message' => 'Test failed with exception',
        'details' => $e->getMessage()
    ]);
}

function testDatabaseConnection() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("SELECT 1");
        $result = $stmt->fetch();
        
        echo json_encode([
            'success' => true,
            'message' => 'Database connection successful',
            'details' => [
                'connected' => true,
                'database' => $pdo->query("SELECT DATABASE()")->fetchColumn()
            ]
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'error_code' => 'DB_CONNECTION_FAILED',
            'message' => 'Database connection failed',
            'details' => $e->getMessage()
        ]);
    }
}

function checkRequiredTables() {
    global $pdo;
    
    $requiredTables = [
        'users',
        'profiles',
        'transfer_requests',
        'match_scores',
        'messages',
        'notifications',
        'transfer_request_views',
        'match_view_tracking',
        'regions',
        'circuits',
        'schools'
    ];
    
    $existingTables = [];
    $missingTables = [];
    
    foreach ($requiredTables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            $existingTables[] = $table;
        } else {
            $missingTables[] = $table;
        }
    }
    
    $success = empty($missingTables);
    
    echo json_encode([
        'success' => $success,
        'error_code' => $success ? null : 'MISSING_TABLES',
        'message' => $success ? 'All required tables exist' : 'Some tables are missing',
        'details' => [
            'existing' => $existingTables,
            'missing' => $missingTables,
            'total_required' => count($requiredTables),
            'total_existing' => count($existingTables)
        ]
    ]);
}

function checkDataIntegrity() {
    global $pdo;
    
    $issues = [];
    $warnings = [];
    $stats = [];
    
    // Check users
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
        $userStats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Check if approval_status column exists
        $columnsStmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'approval_status'");
        $hasApprovalStatus = $columnsStmt->rowCount() > 0;
        
        if ($hasApprovalStatus) {
            $stmt = $pdo->query("SELECT COUNT(*) as total, 
                                 SUM(CASE WHEN approval_status = 'approved' THEN 1 ELSE 0 END) as approved
                                 FROM users");
            $userStats = $stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        $stats['users'] = $userStats;
        
        if ($userStats['total'] == 0) {
            $warnings[] = 'No users in database';
        }
        
        if (!$hasApprovalStatus) {
            $warnings[] = 'Users table missing approval_status column - database migration needed';
        }
    } catch (PDOException $e) {
        $issues[] = 'Failed to check users table: ' . $e->getMessage();
    }
    
    // Check transfer requests
    $stmt = $pdo->query("SELECT COUNT(*) as total,
                         SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active
                         FROM transfer_requests");
    $requestStats = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['transfer_requests'] = $requestStats;
    
    if ($requestStats['active'] == 0) {
        $warnings[] = 'No active transfer requests';
    }
    
    // Check match_scores
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM match_scores");
    $matchStats = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['match_scores'] = $matchStats;
    
    if ($matchStats['total'] == 0) {
        $warnings[] = 'No matches calculated - run match calculation script';
    }
    
    // Check for orphaned records
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM transfer_requests tr 
                         LEFT JOIN users u ON tr.user_id = u.id 
                         WHERE u.id IS NULL");
    $orphaned = $stmt->fetchColumn();
    if ($orphaned > 0) {
        $issues[] = "$orphaned transfer requests with missing users";
    }
    
    echo json_encode([
        'success' => empty($issues),
        'warnings' => !empty($warnings),
        'error_code' => !empty($issues) ? 'DATA_INTEGRITY_ISSUES' : null,
        'message' => empty($issues) ? 'Data integrity check passed' : 'Data integrity issues found',
        'details' => [
            'stats' => $stats,
            'issues' => $issues,
            'warnings' => $warnings
        ]
    ]);
}

function checkMatchSystem() {
    global $pdo;
    
    // Check match_scores table structure
    $stmt = $pdo->query("SHOW COLUMNS FROM match_scores");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $requiredColumns = ['id', 'user_a_id', 'user_b_id', 'total_score', 'region_score', 'circuit_score', 
                        'subject_score', 'grade_score', 'phase_score', 'role_score'];
    $missingColumns = [];
    
    $missingColumnDetails = [];
    foreach ($requiredColumns as $index => $col) {
        if (!in_array($col, $columns)) {
            $missingColumns[] = $col;
            $missingColumnDetails[$index] = $col;
        }
    }
    
    // Get match statistics
    $stmt = $pdo->query("SELECT COUNT(*) as total_matches,
                         AVG(total_score) as avg_score,
                         MAX(total_score) as max_score,
                         MIN(total_score) as min_score,
                         STDDEV(total_score) as score_stddev,
                         COUNT(CASE WHEN total_score >= 90 THEN 1 END) as perfect_matches
                         FROM match_scores");
    $matchStats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $algorithmIssues = [];
    
    if ($matchStats['total_matches'] > 0) {
        // All matches have identical scores = broken algorithm
        if ($matchStats['score_stddev'] < 0.1) {
            $algorithmIssues[] = "All matches have identical scores ({$matchStats['avg_score']}) - calculation algorithm is broken";
        }
        
        // No perfect matches in large dataset = suspicious
        if ($matchStats['total_matches'] > 100 && $matchStats['perfect_matches'] == 0) {
            $algorithmIssues[] = "Zero perfect matches in {$matchStats['total_matches']} matches - algorithm may not be calculating correctly";
        }
        
        // Scores outside valid range
        if ($matchStats['max_score'] > 100) {
            $algorithmIssues[] = "Maximum score exceeds 100 - normalization error";
        }
    }
    
    $success = empty($missingColumns) && $matchStats['total_matches'] > 0 && empty($algorithmIssues);
    
    // Build recommendations
    $recommendations = [];
    if (!empty($missingColumns)) {
        $recommendations[] = "Run migration 003_add_match_score_columns.sql to add missing columns";
    }
    if ($matchStats['total_matches'] == 0) {
        $recommendations[] = "Run /scripts/calculate-matches.php to populate matches";
    }
    if (!empty($algorithmIssues)) {
        $recommendations[] = "Review and fix match calculation algorithm";
        $recommendations[] = "Recalculate all matches after fixing algorithm";
    }
    
    echo json_encode([
        'success' => $success,
        'error_code' => !$success ? 'MATCH_SYSTEM_ISSUES' : null,
        'message' => $success ? 'Match system is functional' : 'Match system has issues',
        'details' => [
            'table_structure' => [
                'columns' => $columns,
                'missing_columns' => $missingColumnDetails
            ],
            'statistics' => $matchStats,
            'algorithm_issues' => $algorithmIssues,
            'recommendations' => $recommendations
        ]
    ]);
}
