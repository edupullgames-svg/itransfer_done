<?php
require_once '../../config.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin_auth.php';

header('Content-Type: application/json');

$diagnostics = [
    'timestamp' => date('Y-m-d H:i:s'),
    'status' => 'checking',
    'errors' => [],
    'warnings' => [],
    'info' => [],
    'fixes' => []
];

try {
    // 1. Check if match_scores table exists
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'match_scores'")->fetch();
    if (!$tableCheck) {
        $diagnostics['errors'][] = [
            'type' => 'CRITICAL',
            'code' => 'TABLE_MISSING',
            'message' => 'match_scores table does not exist',
            'solution' => 'Run database/migrations/006_multi_phase_teaching.sql to create required tables',
            'priority' => 1
        ];
    } else {
        // Check match_scores structure
        $columns = $pdo->query("DESCRIBE match_scores")->fetchAll(PDO::FETCH_COLUMN);
        $requiredColumns = ['id', 'user_a_id', 'user_b_id', 'total_score', 'phase_match_score', 'subject_match_score', 'region_match_score', 'is_mutual_match', 'match_status', 'created_at'];
        
        $missingColumns = array_diff($requiredColumns, $columns);
        if (!empty($missingColumns)) {
            $diagnostics['errors'][] = [
                'type' => 'SCHEMA_ERROR',
                'code' => 'MISSING_COLUMNS',
                'message' => 'match_scores table missing columns: ' . implode(', ', $missingColumns),
                'solution' => 'Run ALTER TABLE commands to add missing columns',
                'priority' => 1
            ];
        } else {
            $diagnostics['info'][] = 'match_scores table structure is correct ✓';
        }
        
        // Check if match_scores has data
        $matchCount = $pdo->query("SELECT COUNT(*) FROM match_scores")->fetchColumn();
        if ($matchCount == 0) {
            $diagnostics['warnings'][] = [
                'type' => 'NO_DATA',
                'code' => 'EMPTY_MATCHES',
                'message' => 'match_scores table is empty - no matches have been generated',
                'solution' => 'Run the match generation algorithm to populate matches',
                'action' => 'generate_matches',
                'priority' => 2
            ];
        } else {
            $diagnostics['info'][] = "Found $matchCount matches in database ✓";
        }
    }
    
    // 2. Check required columns in profiles table
    $profileColumns = $pdo->query("DESCRIBE profiles")->fetchAll(PDO::FETCH_COLUMN);
    $requiredProfileColumns = ['teaching_phase', 'primary_teaching_phase', 'teaching_phases', 'subjects_taught', 'grades_taught'];
    $missingProfileColumns = array_diff($requiredProfileColumns, $profileColumns);
    
    if (!empty($missingProfileColumns)) {
        $diagnostics['errors'][] = [
            'type' => 'SCHEMA_ERROR',
            'code' => 'PROFILE_COLUMNS_MISSING',
            'message' => 'profiles table missing columns: ' . implode(', ', $missingProfileColumns),
            'solution' => 'Run database/migrations/008_ensure_multi_phase_columns.sql',
            'priority' => 1
        ];
    } else {
        $diagnostics['info'][] = 'profiles table has all required columns ✓';
    }
    
    // 3. Check if users have teaching phase data
    $usersWithPhase = $pdo->query("SELECT COUNT(*) FROM profiles WHERE teaching_phase IS NOT NULL OR primary_teaching_phase IS NOT NULL")->fetchColumn();
    $totalUsers = $pdo->query("SELECT COUNT(*) FROM profiles")->fetchColumn();
    
    if ($usersWithPhase == 0) {
        $diagnostics['errors'][] = [
            'type' => 'DATA_ERROR',
            'code' => 'NO_PHASE_DATA',
            'message' => 'No users have teaching phase assigned',
            'solution' => 'Run admin/tools/assign-legacy-phases.php to assign phases to existing users',
            'action' => 'assign_phases',
            'priority' => 1
        ];
    } else {
        $diagnostics['info'][] = "$usersWithPhase out of $totalUsers users have teaching phase data ✓";
        
        if ($usersWithPhase < $totalUsers) {
            $diagnostics['warnings'][] = [
                'type' => 'DATA_WARNING',
                'code' => 'INCOMPLETE_PHASE_DATA',
                'message' => ($totalUsers - $usersWithPhase) . ' users are missing teaching phase data',
                'solution' => 'These users need to complete their onboarding or run legacy phase assignment tool',
                'priority' => 3
            ];
        }
    }
    
    // 4. Check if transfer_requests exist
    $activeRequests = $pdo->query("SELECT COUNT(*) FROM transfer_requests WHERE status = 'active'")->fetchColumn();
    if ($activeRequests == 0) {
        $diagnostics['warnings'][] = [
            'type' => 'NO_REQUESTS',
            'code' => 'NO_ACTIVE_TRANSFERS',
            'message' => 'No active transfer requests in system',
            'solution' => 'Users need to create transfer requests to generate matches',
            'priority' => 2
        ];
    } else {
        $diagnostics['info'][] = "$activeRequests active transfer requests ✓";
    }
    
    // 5. Check API endpoint accessibility
    $apiEndpoints = [
        '/api/admin/matches.php' => 'Main matches API',
        '/api/admin/matches/detail.php' => 'Match detail API',
        '/api/admin/matches/stats.php' => 'Match statistics API'
    ];
    
    foreach ($apiEndpoints as $endpoint => $description) {
        $filePath = $_SERVER['DOCUMENT_ROOT'] . $endpoint;
        if (!file_exists($filePath)) {
            $diagnostics['errors'][] = [
                'type' => 'FILE_MISSING',
                'code' => 'API_ENDPOINT_MISSING',
                'message' => "$description file not found at $endpoint",
                'solution' => 'Verify all API files are uploaded correctly',
                'priority' => 1
            ];
        }
    }
    
    // 6. Test matching algorithm
    if ($tableCheck && $usersWithPhase > 0) {
        try {
            $testQuery = "SELECT COUNT(*) FROM profiles p 
                         WHERE p.teaching_phase IS NOT NULL 
                         AND p.subjects_taught IS NOT NULL";
            $matchableUsers = $pdo->query($testQuery)->fetchColumn();
            
            if ($matchableUsers < 2) {
                $diagnostics['warnings'][] = [
                    'type' => 'INSUFFICIENT_DATA',
                    'code' => 'NOT_ENOUGH_USERS',
                    'message' => "Only $matchableUsers users have complete data (need at least 2)",
                    'solution' => 'Wait for more users to complete their profiles',
                    'priority' => 2
                ];
            } else {
                $diagnostics['info'][] = "$matchableUsers users ready for matching ✓";
            }
        } catch (Exception $e) {
            $diagnostics['errors'][] = [
                'type' => 'QUERY_ERROR',
                'code' => 'TEST_QUERY_FAILED',
                'message' => 'Test matching query failed: ' . $e->getMessage(),
                'solution' => 'Check database schema and column names',
                'priority' => 1
            ];
        }
    }
    
    // 7. Check phase_compatibility table
    $phaseTableCheck = $pdo->query("SHOW TABLES LIKE 'phase_compatibility'")->fetch();
    if (!$phaseTableCheck) {
        $diagnostics['warnings'][] = [
            'type' => 'TABLE_MISSING',
            'code' => 'PHASE_COMPATIBILITY_MISSING',
            'message' => 'phase_compatibility table missing - cross-phase matching will not work',
            'solution' => 'Run database/migrations/006_multi_phase_teaching.sql',
            'priority' => 2
        ];
    } else {
        $compatibilityCount = $pdo->query("SELECT COUNT(*) FROM phase_compatibility")->fetchColumn();
        if ($compatibilityCount == 0) {
            $diagnostics['warnings'][] = [
                'type' => 'NO_DATA',
                'code' => 'NO_COMPATIBILITY_DATA',
                'message' => 'phase_compatibility table is empty',
                'solution' => 'Run migration script to populate phase compatibility data',
                'priority' => 2
            ];
        } else {
            $diagnostics['info'][] = "$compatibilityCount phase compatibility rules configured ✓";
        }
    }
    
    // Generate summary
    $errorCount = count($diagnostics['errors']);
    $warningCount = count($diagnostics['warnings']);
    
    if ($errorCount == 0 && $warningCount == 0) {
        $diagnostics['status'] = 'healthy';
        $diagnostics['message'] = 'Match system is healthy and ready to use';
    } elseif ($errorCount > 0) {
        $diagnostics['status'] = 'critical';
        $diagnostics['message'] = "$errorCount critical errors found - matches cannot be generated";
    } else {
        $diagnostics['status'] = 'warning';
        $diagnostics['message'] = "$warningCount warnings found - system functional but needs attention";
    }
    
    // Sort errors by priority
    usort($diagnostics['errors'], function($a, $b) {
        return $a['priority'] - $b['priority'];
    });
    
    usort($diagnostics['warnings'], function($a, $b) {
        return $a['priority'] - $b['priority'];
    });
    
} catch (Exception $e) {
    $diagnostics['status'] = 'error';
    $diagnostics['message'] = 'Diagnostic check failed: ' . $e->getMessage();
    $diagnostics['errors'][] = [
        'type' => 'SYSTEM_ERROR',
        'code' => 'DIAGNOSTIC_FAILED',
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
        'priority' => 1
    ];
}

echo json_encode($diagnostics, JSON_PRETTY_PRINT);
