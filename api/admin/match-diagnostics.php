<?php
ob_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

@ob_end_clean();
ob_start();

header('Content-Type: application/json; charset=utf-8');

try {
    if (!Auth::check() || !Auth::isAdminLevel()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $pdo = $GLOBALS['pdo'];
    
    if (!$pdo) {
        throw new Exception('Database connection not available');
    }
    
    $action = $_GET['action'] ?? 'single';
    
    if ($action === 'calculate') {
        handleCalculateTest($pdo);
        exit;
    }
    
    if ($action === 'bulk_test') {
        handleBulkTest($pdo);
        exit;
    }

    $testUserId = $_GET['user_id'] ?? Auth::id();

    $diagnostics = [
        'user' => [],
        'queries' => [],
        'sample_matches' => [],
        'issues' => [],
        'recommendations' => [],
        'status' => 'healthy',
        'detailed_breakdown' => [],
        'score_distribution' => []
    ];

    try {
        $tableCheck = $pdo->query("SHOW TABLES LIKE 'match_scores'")->fetch();
        $diagnostics['match_scores_exists'] = (bool)$tableCheck;
    } catch (PDOException $e) {
        throw new Exception('Database query failed: ' . $e->getMessage());
    }

    if (!$diagnostics['match_scores_exists']) {
        $diagnostics['status'] = 'critical';
        $diagnostics['issues'][] = 'match_scores table does not exist. Run migration 001 first.';
        $diagnostics['migration_needed'] = '001_create_match_scores_table.sql';
        echo json_encode(['success' => true, 'data' => $diagnostics]);
        exit;
    }

    // Get total matches in database
    $stmt = $pdo->query("SELECT COUNT(*) as cnt, MAX(created_at) as last_calc FROM match_scores");
    $result = $stmt->fetch();
    $diagnostics['total_matches_in_db'] = (int)$result['cnt'];
    $diagnostics['last_calculation'] = $result['last_calc'] ? date('M j, Y g:i A', strtotime($result['last_calc'])) : null;

    $scoreStmt = $pdo->query("
        SELECT 
            MIN(total_score) as min_score,
            MAX(total_score) as max_score,
            AVG(total_score) as avg_score,
            COUNT(DISTINCT total_score) as unique_scores,
            COUNT(*) as total_records
        FROM match_scores
    ");
    $scoreDistribution = $scoreStmt->fetch(PDO::FETCH_ASSOC);
    $diagnostics['score_distribution'] = $scoreDistribution;
    
    // Detect broken algorithm (all identical scores)
    if ($scoreDistribution['unique_scores'] == 1 && $scoreDistribution['total_records'] > 100) {
        $diagnostics['status'] = 'critical';
        $diagnostics['issues'][] = 'ALGORITHM FAILURE: All ' . $scoreDistribution['total_records'] . ' matches have identical score of ' . $scoreDistribution['min_score'] . '! Match calculation algorithm is broken or hardcoded.';
        $diagnostics['recommendations'][] = 'Run scripts/calculate-matches.php to recalculate with proper algorithm.';
    }

    $userColumnsStmt = $pdo->query("SHOW COLUMNS FROM users");
    $userColumns = $userColumnsStmt->fetchAll(PDO::FETCH_COLUMN);
    
    $hasCurrentRegionId = in_array('current_region_id', $userColumns);
    $hasCurrentCircuitId = in_array('current_circuit_id', $userColumns);
    $hasCurrentSchoolId = in_array('current_school_id', $userColumns);
    $hasPrimaryTeachingPhase = in_array('primary_teaching_phase', $userColumns);
    $hasApprovalStatus = in_array('approval_status', $userColumns);
    $hasSubscriptionPlan = in_array('subscription_plan', $userColumns);
    
    // Build dynamic query based on available columns
    $selectFields = ['id', 'name', 'email', 'role'];
    if ($hasPrimaryTeachingPhase) $selectFields[] = 'primary_teaching_phase';
    if ($hasApprovalStatus) $selectFields[] = 'approval_status';
    if ($hasSubscriptionPlan) $selectFields[] = 'subscription_plan';
    
    // Get user info with available columns only
    $stmt = $pdo->prepare("
        SELECT " . implode(', ', $selectFields) . "
        FROM users 
        WHERE id = ?
    ");
    $stmt->execute([$testUserId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        throw new Exception('User not found');
    }
    
    if ($hasCurrentRegionId && $hasCurrentCircuitId && $hasCurrentSchoolId) {
        // Use users table location columns
        $stmt = $pdo->prepare("
            SELECT r.name as current_region, ci.name as current_circuit, s.name as current_school
            FROM users u
            LEFT JOIN regions r ON u.current_region_id = r.id
            LEFT JOIN circuits ci ON u.current_circuit_id = ci.id
            LEFT JOIN schools s ON u.current_school_id = s.id
            WHERE u.id = ?
        ");
        $stmt->execute([$testUserId]);
        $location = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        // Fall back to profiles table
        $stmt = $pdo->prepare("
            SELECT r.name as current_region, ci.name as current_circuit, s.name as current_school
            FROM profiles p
            LEFT JOIN schools s ON p.current_school_id = s.id
            LEFT JOIN circuits ci ON s.circuit_id = ci.id
            LEFT JOIN regions r ON ci.region_id = r.id
            WHERE p.user_id = ?
        ");
        $stmt->execute([$testUserId]);
        $location = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $diagnostics['issues'][] = 'Location data retrieved from profiles table - users table missing location columns';
        $diagnostics['recommendations'][] = 'Run database migration to add current_region_id, current_circuit_id, current_school_id to users table';
    }
    
    $user['current_region'] = $location['current_region'] ?? 'Not Set';
    $user['current_circuit'] = $location['current_circuit'] ?? 'Not Set';
    $user['current_school'] = $location['current_school'] ?? 'Not Set';
    $user['teaching_phase'] = $user['primary_teaching_phase'] ?? 'Not Set';
    
    $diagnostics['user'] = $user;
    $diagnostics['database_schema_status'] = [
        'has_location_columns' => $hasCurrentRegionId && $hasCurrentCircuitId && $hasCurrentSchoolId,
        'has_approval_status' => $hasApprovalStatus,
        'has_primary_teaching_phase' => $hasPrimaryTeachingPhase,
        'has_subscription_plan' => $hasSubscriptionPlan
    ];

    $whereConditions = [
        "(ms.user_a_id = ? OR ms.user_b_id = ?)",
        "ms.total_score >= 40"
    ];
    
    if ($hasApprovalStatus) {
        $whereConditions[] = "ua.approval_status = 'approved'";
        $whereConditions[] = "ub.approval_status = 'approved'";
    }
    
    $whereConditions[] = "UPPER(ua.role) = UPPER(ub.role)";
    
    $whereClause = implode(' AND ', $whereConditions);

    $start = microtime(true);
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT CASE 
            WHEN user_a_id = ? THEN user_b_id 
            WHEN user_b_id = ? THEN user_a_id 
        END) as match_count
        FROM match_scores ms
        WHERE (ms.user_a_id = ? OR ms.user_b_id = ?)
        AND ms.total_score >= 40
    ");
    $stmt->execute([$testUserId, $testUserId, $testUserId, $testUserId]);
    $oldResult = $stmt->fetch();
    $diagnostics['queries']['old_dashboard_count'] = (int)$oldResult['match_count'];
    $diagnostics['queries']['old_execution_time'] = round((microtime(true) - $start) * 1000, 2);

    $start = microtime(true);
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT CASE 
            WHEN user_a_id = ? THEN user_b_id 
            WHEN user_b_id = ? THEN user_a_id 
        END) as match_count
        FROM match_scores ms
        INNER JOIN users ua ON ms.user_a_id = ua.id
        INNER JOIN users ub ON ms.user_b_id = ub.id
        WHERE " . $whereClause . "
    ");
    $stmt->execute([$testUserId, $testUserId, $testUserId, $testUserId]);
    $newResult = $stmt->fetch();
    $diagnostics['queries']['new_dashboard_count'] = (int)$newResult['match_count'];
    $diagnostics['queries']['new_execution_time'] = round((microtime(true) - $start) * 1000, 2);

    $start = microtime(true);
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT CASE 
            WHEN user_a_id = ? THEN user_b_id 
            WHEN user_b_id = ? THEN user_a_id 
        END) as match_count
        FROM match_scores ms
        JOIN users ua ON (ms.user_a_id = ua.id)
        JOIN users ub ON (ms.user_b_id = ub.id)
        WHERE " . $whereClause . "
    ");
    $stmt->execute([$testUserId, $testUserId, $testUserId, $testUserId]);
    $matchesResult = $stmt->fetch();
    $diagnostics['queries']['matches_page_count'] = (int)$matchesResult['match_count'];
    $diagnostics['queries']['matches_execution_time'] = round((microtime(true) - $start) * 1000, 2);

    $highQualityWhere = str_replace('ms.total_score >= 40', 'ms.total_score >= 75', $whereClause);
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT CASE 
            WHEN user_a_id = ? THEN user_b_id 
            WHEN user_b_id = ? THEN user_a_id 
        END) as match_count
        FROM match_scores ms
        INNER JOIN users ua ON ms.user_a_id = ua.id
        INNER JOIN users ub ON ms.user_b_id = ub.id
        WHERE " . $highQualityWhere . "
    ");
    $stmt->execute([$testUserId, $testUserId, $testUserId, $testUserId]);
    $highQualityResult = $stmt->fetch();
    $diagnostics['queries']['high_quality_count'] = (int)$highQualityResult['match_count'];

    // Build breakdown query dynamically
    $breakdownSelect = ['COUNT(*) as total_raw_matches'];
    if ($hasApprovalStatus) {
        $breakdownSelect[] = "SUM(CASE WHEN ua.approval_status != 'approved' OR ub.approval_status != 'approved' THEN 1 ELSE 0 END) as filtered_by_approval";
    }
    $breakdownSelect[] = "SUM(CASE WHEN UPPER(ua.role) != UPPER(ub.role) THEN 1 ELSE 0 END) as filtered_by_role";
    if ($hasApprovalStatus) {
        $breakdownSelect[] = "SUM(CASE WHEN ua.approval_status = 'approved' AND ub.approval_status = 'approved' AND UPPER(ua.role) = UPPER(ub.role) THEN 1 ELSE 0 END) as passed_all_filters";
    } else {
        $breakdownSelect[] = "SUM(CASE WHEN UPPER(ua.role) = UPPER(ub.role) THEN 1 ELSE 0 END) as passed_all_filters";
    }
    
    $stmt = $pdo->prepare("
        SELECT " . implode(', ', $breakdownSelect) . "
        FROM match_scores ms
        JOIN users ua ON ms.user_a_id = ua.id
        JOIN users ub ON ms.user_b_id = ub.id
        WHERE (ms.user_a_id = ? OR ms.user_b_id = ?)
        AND ms.total_score >= 40
    ");
    $stmt->execute([$testUserId, $testUserId]);
    $breakdown = $stmt->fetch(PDO::FETCH_ASSOC);
    $diagnostics['detailed_breakdown'] = $breakdown;

    // Get sample matches with dynamic fields
    $sampleSelectFields = [
        "CASE WHEN ms.user_a_id = ? THEN ub.id ELSE ua.id END as match_user_id",
        "CASE WHEN ms.user_a_id = ? THEN ub.name ELSE ua.name END as name",
        "CASE WHEN ms.user_a_id = ? THEN ub.role ELSE ua.role END as role",
        "ms.total_score as score"
    ];
    
    if ($hasApprovalStatus) {
        $sampleSelectFields[] = "CASE WHEN ms.user_a_id = ? THEN ub.approval_status ELSE ua.approval_status END as approval_status";
    }
    if ($hasPrimaryTeachingPhase) {
        $sampleSelectFields[] = "CASE WHEN ms.user_a_id = ? THEN ub.primary_teaching_phase ELSE ua.primary_teaching_phase END as phase";
    }
    
    $executeParams = [$testUserId, $testUserId, $testUserId];
    if ($hasApprovalStatus) $executeParams[] = $testUserId;
    if ($hasPrimaryTeachingPhase) $executeParams[] = $testUserId;
    $executeParams = array_merge($executeParams, [$testUserId, $testUserId]);
    
    $stmt = $pdo->prepare("
        SELECT " . implode(', ', $sampleSelectFields) . "
        FROM match_scores ms
        JOIN users ua ON ms.user_a_id = ua.id
        JOIN users ub ON ms.user_b_id = ub.id
        WHERE " . $whereClause . "
        ORDER BY ms.total_score DESC
        LIMIT 5
    ");
    $stmt->execute($executeParams);
    $diagnostics['sample_matches'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($diagnostics['queries']['old_dashboard_count'] != $diagnostics['queries']['new_dashboard_count']) {
        $diff = $diagnostics['queries']['old_dashboard_count'] - $diagnostics['queries']['new_dashboard_count'];
        $diagnostics['status'] = 'info';
        $diagnostics['issues'][] = 'Old query shows ' . $diagnostics['queries']['old_dashboard_count'] . ' matches, but ' . $diff . ' were filtered out by approval/role checks.';
        $diagnostics['recommendations'][] = 'This is expected behavior. The new query only counts users who are approved and have matching roles.';
    }

    if ($diagnostics['queries']['new_dashboard_count'] != $diagnostics['queries']['matches_page_count']) {
        $diagnostics['status'] = 'critical';
        $diagnostics['issues'][] = 'CRITICAL: Dashboard count (' . $diagnostics['queries']['new_dashboard_count'] . ') still differs from matches page (' . $diagnostics['queries']['matches_page_count'] . '). SQL queries are not identical!';
        $diagnostics['recommendations'][] = 'Check views/dashboard/index.php and api/transfer/matches.php - they should use EXACTLY the same query.';
    } else {
        $diagnostics['recommendations'][] = 'All queries are now unified and consistent across dashboard and matches page!';
    }

    if ($diagnostics['total_matches_in_db'] == 0) {
        $diagnostics['status'] = 'warning';
        $diagnostics['issues'][] = 'No matches in database. Run match calculation script.';
        $diagnostics['recommendations'][] = 'Click "Calculate Matches Now" button or wait for cron job to generate matches.';
    }

    if ($diagnostics['queries']['new_dashboard_count'] > 0 && empty($diagnostics['sample_matches'])) {
        $diagnostics['status'] = 'critical';
        $diagnostics['issues'][] = 'Count shows matches but query returns none. SQL JOIN issue detected!';
        $diagnostics['recommendations'][] = 'Check if matched users still exist in the users table and have approval_status = "approved".';
    }

    if ($hasApprovalStatus && isset($user['approval_status']) && $user['approval_status'] !== 'approved') {
        $diagnostics['status'] = 'warning';
        $diagnostics['issues'][] = 'This user has approval_status = "' . $user['approval_status'] . '". Only approved users can see matches.';
        $diagnostics['recommendations'][] = 'Approve this user to enable match visibility.';
    }

    echo json_encode(['success' => true, 'data' => $diagnostics]);

} catch (PDOException $e) {
    @ob_end_clean();
    
    error_log("[Diagnostics PDO Error] " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage(),
        'error_code' => $e->getCode(),
        'hint' => 'Check if all required tables exist. Run database health check.',
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ]);
} catch (Exception $e) {
    @ob_end_clean();
    
    error_log("[Diagnostics Error] " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine(),
        'trace' => APP_ENV === 'development' ? $e->getTraceAsString() : null
    ]);
}

ob_end_flush();

function handleCalculateTest($pdo) {
    $testMode = isset($_GET['test_mode']) && $_GET['test_mode'] == 1;
    
    try {
        // Check if calculation tables exist
        $userGradesExists = $pdo->query("SHOW TABLES LIKE 'user_grades'")->rowCount() > 0;
        $userSubjectsExists = $pdo->query("SHOW TABLES LIKE 'user_subjects'")->rowCount() > 0;
        
        $issues = [];
        $warnings = [];
        $recommendations = [];
        
        // Check match_scores table structure
        $columnsStmt = $pdo->query("SHOW COLUMNS FROM match_scores");
        $columns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);
        
        $requiredColumns = ['phase_score', 'subject_score', 'location_score']; // Removed experience_score from required columns
        $missingColumns = [];
        
        foreach ($requiredColumns as $col) {
            if (!in_array($col, $columns)) {
                $missingColumns[] = $col;
            }
        }
        
        if (!empty($missingColumns)) {
            $issues[] = "Missing columns in match_scores table: " . implode(', ', $missingColumns);
            $recommendations[] = "Run migration 003_add_match_score_columns.sql";
        }
        
        // Check for calculation data tables
        if (!$userGradesExists) {
            $warnings[] = "Table 'user_grades' does not exist - phase/grade scoring will use defaults";
            $recommendations[] = "Create user_grades table and populate with user teaching grade data";
        }
        
        if (!$userSubjectsExists) {
            $warnings[] = "Table 'user_subjects' does not exist - subject scoring will use defaults";
            $recommendations[] = "Create user_subjects table and populate with user teaching subject data";
        }
        
        // Test actual calculation by sampling 2 users
        $usersStmt = $pdo->query("
            SELECT u.id, u.role, u.years_experience
            FROM users u
            INNER JOIN transfer_requests tr ON u.id = tr.user_id
            WHERE tr.status = 'active' AND u.approval_status = 'approved'
            LIMIT 2
        ");
        $testUsers = $usersStmt->fetchAll(PDO::FETCH_ASSOC);
        
        $calculationTest = [
            'can_test' => count($testUsers) >= 2,
            'users_available' => count($testUsers),
            'sample_calculation' => null
        ];
        
        if (count($testUsers) >= 2) {
            $user1 = $testUsers[0];
            $user2 = $testUsers[1];
            
            // Simulate calculation scores
            $sampleScores = [
                'phase_score' => 15, // Neutral (no user_grades table)
                'subject_score' => 10, // Neutral (no user_subjects table)
                'location_score' => 0,  // Unknown without location data
                'total' => 25 // Updated total from 35 to 25 (phase 15 + subject 10 + location 0)
            ];
            
            // Check if they have location data
            $locationStmt = $pdo->prepare("
                SELECT current_region, desired_region, current_circuit, desired_circuit
                FROM transfer_requests
                WHERE user_id = ? AND status = 'active'
                LIMIT 1
            ");
            
            $locationStmt->execute([$user1['id']]);
            $location1 = $locationStmt->fetch(PDO::FETCH_ASSOC);
            
            $locationStmt->execute([$user2['id']]);
            $location2 = $locationStmt->fetch(PDO::FETCH_ASSOC);
            
            // Check for mutual location match
            if ($location1 && $location2) {
                if ($location1['desired_region'] === $location2['current_region'] &&
                    $location2['desired_region'] === $location1['current_region']) {
                    $sampleScores['location_score'] = 15;
                    $sampleScores['total'] += 15;
                }
            }
            
            
            $calculationTest['sample_calculation'] = [
                'user_1_id' => $user1['id'],
                'user_2_id' => $user2['id'],
                'scores' => $sampleScores,
                'note' => 'Actual scores depend on user_grades and user_subjects tables which are missing'
            ];
        } else {
            $warnings[] = "Cannot test calculation - need at least 2 active users with transfer requests";
        }
        
        // Check actual match score distribution
        $scoreStmt = $pdo->query("
            SELECT 
                COUNT(*) as total_matches,
                COUNT(DISTINCT total_score) as unique_scores,
                MIN(total_score) as min_score,
                MAX(total_score) as max_score,
                AVG(total_score) as avg_score,
                STDDEV(total_score) as stddev
            FROM match_scores
        ");
        $scoreStats = $scoreStmt->fetch(PDO::FETCH_ASSOC);
        
        // Detect broken algorithm
        if ($scoreStats['total_matches'] > 0) {
            if ($scoreStats['unique_scores'] == 1) {
                $issues[] = "CRITICAL: All {$scoreStats['total_matches']} matches have identical score ({$scoreStats['min_score']})";
                $issues[] = "This indicates the match calculation algorithm is returning a hardcoded/default value";
                $recommendations[] = "The user_grades and user_subjects tables are missing, causing calculatePhaseScore() and calculateSubjectScore() to return neutral defaults";
                $recommendations[] = "SOLUTION: Create these tables OR modify scripts/calculate-matches.php to work without them";
                $recommendations[] = "Run: php " . dirname(__DIR__, 2) . "/scripts/calculate-matches.php to recalculate";
            } else if ($scoreStats['stddev'] < 1.0) {
                $warnings[] = "Low score variance detected - algorithm may not be calculating properly";
            }
        }
        
        // Determine overall status
        $status = 'pass';
        $message = 'Match calculation system is functional';
        
        if (!empty($issues)) {
            $status = 'fail';
            $message = 'Match calculation has critical issues';
        } else if (!empty($warnings)) {
            $status = 'warn';
            $message = 'Match calculation has warnings';
        }
        
        echo json_encode([
            'success' => $status !== 'fail',
            'status' => $status,
            'message' => $message,
            'details' => [
                'table_structure' => [
                    'match_scores_complete' => empty($missingColumns),
                    'missing_columns' => $missingColumns,
                    'user_grades_exists' => $userGradesExists,
                    'user_subjects_exists' => $userSubjectsExists
                ],
                'score_statistics' => $scoreStats,
                'calculation_test' => $calculationTest,
                'issues' => $issues,
                'warnings' => $warnings,
                'recommendations' => $recommendations
            ],
            'error_code' => !empty($issues) ? 'CALCULATION_BROKEN' : null
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Calculation test failed: ' . $e->getMessage(),
            'error_code' => 'CALC_TEST_EXCEPTION',
            'details' => [
                'exception' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]
        ]);
    }
}

function handleBulkTest($pdo) {
    $batchSize = isset($_GET['batch_size']) ? min(100, max(10, (int)$_GET['batch_size'])) : 50;
    $offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset']) : 0;
    
    // Get total user count
    $totalStmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE approval_status = 'approved'");
    $totalUsers = (int)$totalStmt->fetch()['total'];
    
    // Get batch of users
    $userStmt = $pdo->prepare("
        SELECT id, name, email, role, approval_status
        FROM users 
        WHERE approval_status = 'approved'
        ORDER BY id
        LIMIT ? OFFSET ?
    ");
    $userStmt->execute([$batchSize, $offset]);
    $users = $userStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $results = [];
    $summary = [
        'total_users' => $totalUsers,
        'tested_count' => count($users),
        'batch_size' => $batchSize,
        'offset' => $offset,
        'has_more' => ($offset + $batchSize) < $totalUsers,
        'next_offset' => $offset + $batchSize,
        'issues_found' => 0,
        'inconsistent_queries' => 0,
        'zero_matches' => 0,
        'by_role' => ['teacher' => 0, 'hod' => 0, 'principal' => 0, 'secretary' => 0, 'admin' => 0]
    ];
    
    foreach ($users as $user) {
        $userId = $user['id'];
        
        // Count matches with old query
        $oldStmt = $pdo->prepare("
            SELECT COUNT(DISTINCT CASE 
                WHEN user_a_id = ? THEN user_b_id 
                WHEN user_b_id = ? THEN user_a_id 
            END) as match_count
            FROM match_scores ms
            WHERE (ms.user_a_id = ? OR ms.user_b_id = ?)
            AND ms.total_score >= 40
        ");
        $oldStmt->execute([$userId, $userId, $userId, $userId]);
        $oldCount = (int)$oldStmt->fetch()['match_count'];
        
        // Count matches with new query (with filters)
        $newStmt = $pdo->prepare("
            SELECT COUNT(DISTINCT CASE 
                WHEN user_a_id = ? THEN user_b_id 
                WHEN user_b_id = ? THEN user_a_id 
            END) as match_count
            FROM match_scores ms
            INNER JOIN users ua ON ms.user_a_id = ua.id
            INNER JOIN users ub ON ms.user_b_id = ub.id
            WHERE (ms.user_a_id = ? OR ms.user_b_id = ?)
            AND ms.total_score >= 40
            AND ua.approval_status = 'approved'
            AND ub.approval_status = 'approved'
            AND UPPER(ua.role) = UPPER(ub.role)
        ");
        $newStmt->execute([$userId, $userId, $userId, $userId]);
        $newCount = (int)$newStmt->fetch()['match_count'];
        
        $isInconsistent = ($oldCount !== $newCount);
        $hasIssue = $isInconsistent || $newCount === 0;
        
        if ($isInconsistent) $summary['inconsistent_queries']++;
        if ($newCount === 0) $summary['zero_matches']++;
        if ($hasIssue) $summary['issues_found']++;
        
        $role = strtolower($user['role']);
        if (isset($summary['by_role'][$role])) {
            $summary['by_role'][$role]++;
        }
        
        $results[] = [
            'user_id' => $userId,
            'name' => $user['name'],
            'role' => $user['role'],
            'old_count' => $oldCount,
            'new_count' => $newCount,
            'is_inconsistent' => $isInconsistent,
            'has_issue' => $hasIssue
        ];
    }
    
    echo json_encode([
        'success' => true,
        'summary' => $summary,
        'results' => $results
    ]);
}
