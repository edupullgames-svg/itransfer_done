<?php
/**
 * Match System Comprehensive Diagnostic Tool
 * Checks every component of the matching system
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

// Check admin access
if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    die('Forbidden');
}

$diagnostics = [];
$overallHealth = 'HEALTHY';

// Test 1: Database Connection
try {
    $pdo->query("SELECT 1");
    $diagnostics['database_connection'] = [
        'status' => 'PASS',
        'message' => 'Database connected successfully'
    ];
} catch (PDOException $e) {
    $diagnostics['database_connection'] = [
        'status' => 'FAIL',
        'message' => 'Database connection failed: ' . $e->getMessage()
    ];
    $overallHealth = 'CRITICAL';
}

// Test 2: Check match_scores table exists and structure
try {
    $result = $pdo->query("SHOW TABLES LIKE 'match_scores'")->fetch();
    if ($result) {
        $diagnostics['match_scores_table'] = [
            'status' => 'PASS',
            'message' => 'match_scores table exists'
        ];
        
        // Check columns
        $columns = $pdo->query("SHOW COLUMNS FROM match_scores")->fetchAll(PDO::FETCH_COLUMN);
        $requiredColumns = ['user_a_id', 'user_b_id', 'total_score', 'region_score', 'circuit_score', 'subject_score', 'grade_score'];
        $missingColumns = array_diff($requiredColumns, $columns);
        
        if (empty($missingColumns)) {
            $diagnostics['match_scores_columns'] = [
                'status' => 'PASS',
                'message' => 'All required columns present',
                'columns' => $columns
            ];
        } else {
            $diagnostics['match_scores_columns'] = [
                'status' => 'WARNING',
                'message' => 'Missing columns: ' . implode(', ', $missingColumns),
                'fix' => 'Run database migration to add missing columns'
            ];
            $overallHealth = 'WARNING';
        }
    } else {
        $diagnostics['match_scores_table'] = [
            'status' => 'FAIL',
            'message' => 'match_scores table does not exist',
            'fix' => 'Create match_scores table using database migration script'
        ];
        $overallHealth = 'CRITICAL';
    }
} catch (PDOException $e) {
    $diagnostics['match_scores_table'] = [
        'status' => 'FAIL',
        'message' => 'Error checking match_scores: ' . $e->getMessage()
    ];
    $overallHealth = 'CRITICAL';
}

// Test 3: Count matches in database
try {
    $matchCount = $pdo->query("SELECT COUNT(*) FROM match_scores")->fetchColumn();
    $diagnostics['match_count'] = [
        'status' => $matchCount > 0 ? 'PASS' : 'WARNING',
        'message' => "Found {$matchCount} matches in database",
        'count' => $matchCount,
        'fix' => $matchCount == 0 ? 'Click "Generate Matches" button to create matches' : null
    ];
    
    if ($matchCount == 0) {
        $overallHealth = $overallHealth === 'HEALTHY' ? 'WARNING' : $overallHealth;
    }
} catch (PDOException $e) {
    $diagnostics['match_count'] = [
        'status' => 'FAIL',
        'message' => 'Error counting matches: ' . $e->getMessage()
    ];
}

// Test 4: Check active users with teaching phases
try {
    $teacherCount = $pdo->query("
        SELECT COUNT(*) FROM users u 
        JOIN profiles p ON u.id = p.user_id 
        WHERE u.role = 'teacher' 
        AND u.status = 'active'
        AND (p.teaching_phase IS NOT NULL OR p.primary_teaching_phase IS NOT NULL)
    ")->fetchColumn();
    
    $diagnostics['active_teachers'] = [
        'status' => $teacherCount >= 2 ? 'PASS' : 'WARNING',
        'message' => "Found {$teacherCount} active teachers with teaching phases",
        'count' => $teacherCount,
        'note' => $teacherCount < 2 ? 'Need at least 2 teachers to create matches' : null
    ];
    
    if ($teacherCount < 2 && $overallHealth === 'HEALTHY') {
        $overallHealth = 'WARNING';
    }
} catch (PDOException $e) {
    $diagnostics['active_teachers'] = [
        'status' => 'FAIL',
        'message' => 'Error checking teachers: ' . $e->getMessage()
    ];
}

// Test 5: Check active transfer requests
try {
    $requestCount = $pdo->query("
        SELECT COUNT(*) FROM transfer_requests 
        WHERE status = 'active' 
        AND (expires_at IS NULL OR expires_at > NOW())
    ")->fetchColumn();
    
    $diagnostics['transfer_requests'] = [
        'status' => $requestCount > 0 ? 'PASS' : 'WARNING',
        'message' => "Found {$requestCount} active transfer requests",
        'count' => $requestCount,
        'note' => $requestCount == 0 ? 'Teachers need to create transfer requests to be matched' : null
    ];
} catch (PDOException $e) {
    $diagnostics['transfer_requests'] = [
        'status' => 'FAIL',
        'message' => 'Error checking transfer requests: ' . $e->getMessage()
    ];
}

// Test 6: Check phase_compatibility table
try {
    $result = $pdo->query("SHOW TABLES LIKE 'phase_compatibility'")->fetch();
    if ($result) {
        $compatCount = $pdo->query("SELECT COUNT(*) FROM phase_compatibility")->fetchColumn();
        $diagnostics['phase_compatibility'] = [
            'status' => $compatCount > 0 ? 'PASS' : 'WARNING',
            'message' => "phase_compatibility table exists with {$compatCount} rules",
            'count' => $compatCount
        ];
    } else {
        $diagnostics['phase_compatibility'] = [
            'status' => 'WARNING',
            'message' => 'phase_compatibility table does not exist',
            'fix' => 'Run migration 006 to create phase compatibility rules'
        ];
    }
} catch (PDOException $e) {
    $diagnostics['phase_compatibility'] = [
        'status' => 'FAIL',
        'message' => 'Error checking phase_compatibility: ' . $e->getMessage()
    ];
}

// Test 7: Check profiles have required fields
try {
    $noPhaseCount = $pdo->query("
        SELECT COUNT(*) FROM users u 
        JOIN profiles p ON u.id = p.user_id 
        WHERE u.role = 'teacher' 
        AND u.status = 'active'
        AND p.teaching_phase IS NULL 
        AND p.primary_teaching_phase IS NULL
    ")->fetchColumn();
    
    $diagnostics['missing_phases'] = [
        'status' => $noPhaseCount == 0 ? 'PASS' : 'WARNING',
        'message' => "{$noPhaseCount} teachers missing teaching phase data",
        'count' => $noPhaseCount,
        'fix' => $noPhaseCount > 0 ? 'Run /admin/tools/assign-legacy-phases.php to auto-assign phases' : null
    ];
} catch (PDOException $e) {
    $diagnostics['missing_phases'] = [
        'status' => 'FAIL',
        'message' => 'Error checking phases: ' . $e->getMessage()
    ];
}

// Test 8: API Endpoint Test
try {
    $apiTestUrl = (defined('BASE_URL') ? BASE_URL : '') . '/api/admin/matches.php?page=1&per_page=10';
    $diagnostics['api_endpoint'] = [
        'status' => 'INFO',
        'message' => 'API endpoint path',
        'url' => $apiTestUrl,
        'note' => 'Check browser console for actual API response'
    ];
} catch (Exception $e) {
    $diagnostics['api_endpoint'] = [
        'status' => 'INFO',
        'message' => 'Cannot test API endpoint from server side'
    ];
}

// Test 9: Check profiles table has all required columns for matching
try {
    $profileColumns = $pdo->query("SHOW COLUMNS FROM profiles")->fetchAll(PDO::FETCH_COLUMN);
    $requiredProfileColumns = [
        'teaching_phase', 
        'primary_teaching_phase', 
        'teaching_phases', 
        'subjects_taught', 
        'grades_taught',
        'current_region',
        'current_circuit',
        'current_school'
    ];
    $missingProfileColumns = array_diff($requiredProfileColumns, $profileColumns);
    
    if (empty($missingProfileColumns)) {
        $diagnostics['profile_columns'] = [
            'status' => 'PASS',
            'message' => 'All required profile columns present',
            'columns' => implode(', ', $requiredProfileColumns)
        ];
    } else {
        $diagnostics['profile_columns'] = [
            'status' => 'FAIL',
            'message' => 'Missing profile columns: ' . implode(', ', $missingProfileColumns),
            'fix' => 'Run database migration 008 to add missing columns',
            'missing' => $missingProfileColumns
        ];
        $overallHealth = 'CRITICAL';
    }
} catch (PDOException $e) {
    $diagnostics['profile_columns'] = [
        'status' => 'FAIL',
        'message' => 'Error checking profile columns: ' . $e->getMessage()
    ];
    $overallHealth = 'CRITICAL';
}

// Test 10: Try executing a sample match query to catch SQL errors
try {
    $sampleQuery = "
        SELECT 
            ua.id as user_a_id,
            ub.id as user_b_id,
            ua.role as role_a,
            ub.role as role_b,
            pa.teaching_phase as phase_a,
            pb.teaching_phase as phase_b
        FROM users ua
        JOIN profiles pa ON ua.id = pa.user_id
        JOIN users ub ON ua.id != ub.id
        JOIN profiles pb ON ub.id = pb.user_id
        WHERE ua.role = 'teacher'
        AND ub.role = 'teacher'
        AND ua.status = 'active'
        AND ub.status = 'active'
        AND ua.role = ub.role
        LIMIT 1
    ";
    
    $testResult = $pdo->query($sampleQuery)->fetch();
    
    if ($testResult) {
        $diagnostics['sample_match_query'] = [
            'status' => 'PASS',
            'message' => 'Sample match query executed successfully',
            'sample' => "Found potential match: Teacher {$testResult['user_a_id']} with Teacher {$testResult['user_b_id']}"
        ];
    } else {
        $diagnostics['sample_match_query'] = [
            'status' => 'WARNING',
            'message' => 'Sample match query returned no results',
            'note' => 'This could mean no compatible teachers exist in the system'
        ];
    }
} catch (PDOException $e) {
    $diagnostics['sample_match_query'] = [
        'status' => 'FAIL',
        'message' => 'Sample match query failed: ' . $e->getMessage(),
        'fix' => 'Check database schema and ensure all required columns exist',
        'sql_state' => $e->getCode()
    ];
    $overallHealth = 'CRITICAL';
}

// Test 11: Check if matches API file exists and is accessible
$apiFilePath = __DIR__ . '/../../api/admin/matches.php';
if (file_exists($apiFilePath)) {
    $diagnostics['api_file'] = [
        'status' => 'PASS',
        'message' => 'API file exists at: ' . $apiFilePath,
        'readable' => is_readable($apiFilePath) ? 'Yes' : 'No',
        'writable' => is_writable($apiFilePath) ? 'Yes' : 'No'
    ];
} else {
    $diagnostics['api_file'] = [
        'status' => 'FAIL',
        'message' => 'API file not found at: ' . $apiFilePath,
        'fix' => 'Ensure api/admin/matches.php exists in the correct location'
    ];
    $overallHealth = 'CRITICAL';
}

// Test 12: Check if TransferService class exists
$transferServicePath = __DIR__ . '/../../includes/TransferService.php';
if (file_exists($transferServicePath)) {
    require_once $transferServicePath;
    if (class_exists('TransferService')) {
        $diagnostics['transfer_service'] = [
            'status' => 'PASS',
            'message' => 'TransferService class loaded successfully',
            'methods' => get_class_methods('TransferService')
        ];
    } else {
        $diagnostics['transfer_service'] = [
            'status' => 'FAIL',
            'message' => 'TransferService class not found in file',
            'fix' => 'Check TransferService.php for syntax errors'
        ];
        $overallHealth = 'CRITICAL';
    }
} else {
    $diagnostics['transfer_service'] = [
        'status' => 'FAIL',
        'message' => 'TransferService.php file not found',
        'fix' => 'Ensure includes/TransferService.php exists'
    ];
    $overallHealth = 'CRITICAL';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Match System Diagnostics</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px 20px;
            min-height: 100vh;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            background: white;
            border-radius: 16px;
            padding: 32px;
            margin-bottom: 24px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
        }
        .header h1 {
            font-size: 32px;
            color: #1a202c;
            margin-bottom: 8px;
        }
        .header p {
            color: #718096;
            font-size: 16px;
        }
        .health-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 24px;
            font-weight: 600;
            font-size: 14px;
            margin-top: 16px;
        }
        .health-HEALTHY { background: #10b981; color: white; }
        .health-WARNING { background: #f59e0b; color: white; }
        .health-CRITICAL { background: #ef4444; color: white; }
        
        .diagnostic-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }
        .diagnostic-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.15);
        }
        .diagnostic-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }
        .status-badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .status-PASS { background: #d1fae5; color: #065f46; }
        .status-WARNING { background: #fef3c7; color: #92400e; }
        .status-FAIL { background: #fee2e2; color: #991b1b; }
        .status-INFO { background: #dbeafe; color: #1e40af; }
        
        .diagnostic-title {
            font-size: 18px;
            font-weight: 600;
            color: #1a202c;
            flex: 1;
        }
        .diagnostic-message {
            color: #4b5563;
            line-height: 1.6;
            margin-bottom: 8px;
        }
        .diagnostic-fix {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 12px 16px;
            border-radius: 6px;
            margin-top: 12px;
            font-size: 14px;
            color: #92400e;
        }
        .diagnostic-note {
            background: #dbeafe;
            border-left: 4px solid #3b82f6;
            padding: 12px 16px;
            border-radius: 6px;
            margin-top: 12px;
            font-size: 14px;
            color: #1e40af;
        }
        .action-buttons {
            display: flex;
            gap: 12px;
            margin-top: 24px;
        }
        .btn {
            padding: 14px 28px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 16px;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }
        .btn-secondary {
            background: #f3f4f6;
            color: #1a202c;
        }
        .btn-secondary:hover {
            background: #e5e7eb;
        }
        .code-block {
            background: #1f2937;
            color: #10b981;
            padding: 16px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 14px;
            margin-top: 12px;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔍 Match System Diagnostics</h1>
            <p>Comprehensive health check of the matching system</p>
            <span class="health-badge health-<?php echo $overallHealth; ?>">
                System Health: <?php echo $overallHealth; ?>
            </span>
        </div>

        <?php foreach ($diagnostics as $key => $diagnostic): ?>
        <div class="diagnostic-card">
            <div class="diagnostic-header">
                <span class="status-badge status-<?php echo $diagnostic['status']; ?>">
                    <?php echo $diagnostic['status']; ?>
                </span>
                <div class="diagnostic-title">
                    <?php echo ucwords(str_replace('_', ' ', $key)); ?>
                </div>
            </div>
            <div class="diagnostic-message">
                <?php echo $diagnostic['message']; ?>
            </div>
            
            <?php if (isset($diagnostic['count'])): ?>
                <div class="code-block">
                    Count: <?php echo $diagnostic['count']; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($diagnostic['fix'])): ?>
                <div class="diagnostic-fix">
                    <strong>Fix:</strong> <?php echo $diagnostic['fix']; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($diagnostic['note'])): ?>
                <div class="diagnostic-note">
                    <strong>Note:</strong> <?php echo $diagnostic['note']; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($diagnostic['url'])): ?>
                <div class="code-block">
                    <?php echo $diagnostic['url']; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($diagnostic['columns'])): ?>
                <div class="code-block">
                    <?php 
                    if (is_array($diagnostic['columns'])) {
                        echo implode(', ', $diagnostic['columns']); 
                    } else {
                        echo $diagnostic['columns'];
                    }
                    ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($diagnostic['sample'])): ?>
                <div class="diagnostic-note">
                    <?php echo $diagnostic['sample']; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($diagnostic['methods']) && is_array($diagnostic['methods'])): ?>
                <div class="code-block">
                    Available methods: <?php echo implode(', ', array_slice($diagnostic['methods'], 0, 5)); ?>...
                </div>
            <?php endif; ?>
            
            <?php if (isset($diagnostic['sql_state'])): ?>
                <div class="code-block">
                    SQL State: <?php echo $diagnostic['sql_state']; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($diagnostic['missing']) && is_array($diagnostic['missing'])): ?>
                <div class="diagnostic-fix">
                    <strong>Missing:</strong> <?php echo implode(', ', $diagnostic['missing']); ?>
                </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>

        <div class="action-buttons">
            <a href="/admin/matches.php" class="btn btn-primary">
                View Matches Page
            </a>
            <a href="/api/admin/matches/regenerate-all.php" class="btn btn-primary" onclick="return confirm('This will regenerate all matches. Continue?')">
                🔄 Generate Matches Now
            </a>
            <a href="/admin/tools/assign-legacy-phases.php" class="btn btn-secondary">
                Fix Missing Phases
            </a>
            <a href="/admin/dashboard.php" class="btn btn-secondary">
                Back to Admin
            </a>
        </div>
    </div>
</body>
</html>
