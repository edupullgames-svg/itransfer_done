<?php
session_start();
require_once '../../config.php';

// Check if user is admin
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: ../login.php');
    exit;
}

$validation_results = [];
$all_passed = true;

try {
    // Test 1: Check if match_scores table exists and has correct structure
    $validation_results['match_scores_table'] = [
        'name' => 'Match Scores Table',
        'status' => 'checking',
        'details' => []
    ];
    
    $query = "SHOW TABLES LIKE 'match_scores'";
    $stmt = $pdo->query($query);
    if ($stmt->rowCount() > 0) {
        $validation_results['match_scores_table']['status'] = 'passed';
        
        // Check columns
        $columns_query = "SHOW COLUMNS FROM match_scores";
        $columns_stmt = $pdo->query($columns_query);
        $columns = $columns_stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $required_columns = ['id', 'user_a_id', 'user_b_id', 'request_a_id', 'request_b_id', 
                           'phase_score', 'role_score', 'subject_score', 'grade_score', 
                           'region_score', 'circuit_score', 'location_score', 'total_score', 
                           'match_quality', 'is_mutual', 'is_mutual_match', 'match_status', 
                           'notified_at', 'last_calculated', 'created_at', 'updated_at'];
        
        $missing_columns = array_diff($required_columns, $columns);
        if (count($missing_columns) > 0) {
            $validation_results['match_scores_table']['status'] = 'warning';
            $validation_results['match_scores_table']['details'][] = 'Missing columns: ' . implode(', ', $missing_columns);
            $all_passed = false;
        } else {
            $validation_results['match_scores_table']['details'][] = 'All required columns present';
        }
    } else {
        $validation_results['match_scores_table']['status'] = 'failed';
        $validation_results['match_scores_table']['details'][] = 'Table does not exist';
        $all_passed = false;
    }
    
    // Test 2: Check users table structure
    $validation_results['users_table'] = [
        'name' => 'Users Table',
        'status' => 'checking',
        'details' => []
    ];
    
    $query = "SHOW COLUMNS FROM users";
    $stmt = $pdo->query($query);
    $user_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $required_user_columns = ['id', 'name', 'email', 'role', 'primary_teaching_phase', 
                              'current_region_id', 'current_circuit_id', 'approval_status'];
    
    $missing_user_columns = array_diff($required_user_columns, $user_columns);
    if (count($missing_user_columns) > 0) {
        $validation_results['users_table']['status'] = 'failed';
        $validation_results['users_table']['details'][] = 'Missing columns: ' . implode(', ', $missing_user_columns);
        $all_passed = false;
    } else {
        $validation_results['users_table']['status'] = 'passed';
        $validation_results['users_table']['details'][] = 'All required columns present';
    }
    
    // Test 3: Check user_subjects table
    $validation_results['user_subjects_table'] = [
        'name' => 'User Subjects Table',
        'status' => 'checking',
        'details' => []
    ];
    
    $query = "SHOW TABLES LIKE 'user_subjects'";
    $stmt = $pdo->query($query);
    if ($stmt->rowCount() > 0) {
        $validation_results['user_subjects_table']['status'] = 'passed';
        $count_query = "SELECT COUNT(*) FROM user_subjects";
        $count = $pdo->query($count_query)->fetchColumn();
        $validation_results['user_subjects_table']['details'][] = "$count subject associations found";
    } else {
        $validation_results['user_subjects_table']['status'] = 'failed';
        $validation_results['user_subjects_table']['details'][] = 'Table does not exist';
        $all_passed = false;
    }
    
    // Test 4: Check user_grades table
    $validation_results['user_grades_table'] = [
        'name' => 'User Grades Table',
        'status' => 'checking',
        'details' => []
    ];
    
    $query = "SHOW TABLES LIKE 'user_grades'";
    $stmt = $pdo->query($query);
    if ($stmt->rowCount() > 0) {
        $validation_results['user_grades_table']['status'] = 'passed';
        $count_query = "SELECT COUNT(*) FROM user_grades";
        $count = $pdo->query($count_query)->fetchColumn();
        $validation_results['user_grades_table']['details'][] = "$count grade associations found";
    } else {
        $validation_results['user_grades_table']['status'] = 'failed';
        $validation_results['user_grades_table']['details'][] = 'Table does not exist';
        $all_passed = false;
    }
    
    // Test 5: Check transfer_requests table
    $validation_results['transfer_requests_table'] = [
        'name' => 'Transfer Requests Table',
        'status' => 'checking',
        'details' => []
    ];
    
    $query = "SHOW COLUMNS FROM transfer_requests";
    $stmt = $pdo->query($query);
    $tr_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $required_tr_columns = ['id', 'user_id', 'current_region_id', 'desired_region_id', 
                           'current_circuit_id', 'desired_circuit_id', 'status'];
    
    $missing_tr_columns = array_diff($required_tr_columns, $tr_columns);
    if (count($missing_tr_columns) > 0) {
        $validation_results['transfer_requests_table']['status'] = 'failed';
        $validation_results['transfer_requests_table']['details'][] = 'Missing columns: ' . implode(', ', $missing_tr_columns);
        $all_passed = false;
    } else {
        $validation_results['transfer_requests_table']['status'] = 'passed';
        $validation_results['transfer_requests_table']['details'][] = 'All required columns present';
        
        // Count active requests
        $count_query = "SELECT COUNT(*) FROM transfer_requests WHERE status = 'active'";
        $count = $pdo->query($count_query)->fetchColumn();
        $validation_results['transfer_requests_table']['details'][] = "$count active transfer requests";
    }
    
    // Test 6: Check data availability
    $validation_results['data_availability'] = [
        'name' => 'Data Availability',
        'status' => 'checking',
        'details' => []
    ];
    
    $approved_users_query = "SELECT COUNT(*) FROM users WHERE approval_status = 'approved'";
    $approved_users = $pdo->query($approved_users_query)->fetchColumn();
    
    $active_requests_query = "SELECT COUNT(*) FROM transfer_requests WHERE status = 'active'";
    $active_requests = $pdo->query($active_requests_query)->fetchColumn();
    
    if ($approved_users >= 2 && $active_requests >= 1) {
        $validation_results['data_availability']['status'] = 'passed';
        $validation_results['data_availability']['details'][] = "$approved_users approved users available";
        $validation_results['data_availability']['details'][] = "$active_requests active transfer requests";
    } else {
        $validation_results['data_availability']['status'] = 'warning';
        if ($approved_users < 2) {
            $validation_results['data_availability']['details'][] = "Only $approved_users approved user(s) - need at least 2";
        }
        if ($active_requests < 1) {
            $validation_results['data_availability']['details'][] = "No active transfer requests found";
        }
    }
    
    // Test 7: Test a sample query
    $validation_results['query_test'] = [
        'name' => 'Sample Query Test',
        'status' => 'checking',
        'details' => []
    ];
    
    try {
        $test_query = "
            SELECT 
                u.id,
                u.name,
                u.role,
                u.primary_teaching_phase,
                GROUP_CONCAT(DISTINCT s.name) as subjects,
                GROUP_CONCAT(DISTINCT ug.grade_level) as grades
            FROM users u
            LEFT JOIN user_subjects us ON u.id = us.user_id
            LEFT JOIN subjects s ON us.subject_id = s.id
            LEFT JOIN user_grades ug ON u.id = ug.user_id
            WHERE u.approval_status = 'approved'
            GROUP BY u.id
            LIMIT 1
        ";
        $test_stmt = $pdo->query($test_query);
        $test_result = $test_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($test_result) {
            $validation_results['query_test']['status'] = 'passed';
            $validation_results['query_test']['details'][] = 'Sample query executed successfully';
            $validation_results['query_test']['details'][] = 'Sample user: ' . $test_result['name'];
        } else {
            $validation_results['query_test']['status'] = 'warning';
            $validation_results['query_test']['details'][] = 'Query executed but returned no data';
        }
    } catch (Exception $e) {
        $validation_results['query_test']['status'] = 'failed';
        $validation_results['query_test']['details'][] = 'Query failed: ' . $e->getMessage();
        $all_passed = false;
    }
    
} catch (Exception $e) {
    $validation_results['error'] = [
        'name' => 'System Error',
        'status' => 'failed',
        'details' => [$e->getMessage()]
    ];
    $all_passed = false;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Match System Validator</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        
        .header {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            margin-bottom: 30px;
        }
        
        .header h1 {
            font-size: 28px;
            color: #2d3748;
            margin-bottom: 10px;
        }
        
        .header p {
            color: #718096;
            font-size: 15px;
        }
        
        .overall-status {
            background: white;
            padding: 20px 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .overall-status.passed {
            border-left: 5px solid #48bb78;
        }
        
        .overall-status.failed {
            border-left: 5px solid #f56565;
        }
        
        .test-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            margin-bottom: 15px;
            border-left: 5px solid transparent;
        }
        
        .test-card.passed {
            border-left-color: #48bb78;
        }
        
        .test-card.failed {
            border-left-color: #f56565;
        }
        
        .test-card.warning {
            border-left-color: #ed8936;
        }
        
        .test-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 15px;
        }
        
        .test-name {
            font-size: 18px;
            font-weight: 600;
            color: #2d3748;
        }
        
        .status-badge {
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-badge.passed {
            background: #c6f6d5;
            color: #22543d;
        }
        
        .status-badge.failed {
            background: #fed7d7;
            color: #742a2a;
        }
        
        .status-badge.warning {
            background: #feebc8;
            color: #7c2d12;
        }
        
        .test-details {
            color: #4a5568;
            font-size: 14px;
            line-height: 1.6;
        }
        
        .test-details li {
            margin-bottom: 8px;
            list-style: none;
            padding-left: 20px;
            position: relative;
        }
        
        .test-details li:before {
            content: "•";
            position: absolute;
            left: 0;
            color: #a0aec0;
        }
        
        .action-button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-top: 20px;
            transition: transform 0.2s;
        }
        
        .action-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Match System Validation</h1>
            <p>Comprehensive check of database structure and data availability for the matching system</p>
        </div>
        
        <div class="overall-status <?php echo $all_passed ? 'passed' : 'failed'; ?>">
            <div>
                <h2 style="font-size: 20px; margin-bottom: 5px;">
                    <?php echo $all_passed ? 'System Ready' : 'Issues Detected'; ?>
                </h2>
                <p style="color: #718096; font-size: 14px;">
                    <?php echo $all_passed ? 'All systems operational and ready for match calculation' : 'Please review and fix the issues below'; ?>
                </p>
            </div>
            <div class="status-badge <?php echo $all_passed ? 'passed' : 'failed'; ?>">
                <?php echo $all_passed ? 'PASSED' : 'FAILED'; ?>
            </div>
        </div>
        
        <?php foreach ($validation_results as $key => $test): ?>
            <div class="test-card <?php echo $test['status']; ?>">
                <div class="test-header">
                    <div class="test-name"><?php echo htmlspecialchars($test['name']); ?></div>
                    <div class="status-badge <?php echo $test['status']; ?>">
                        <?php echo strtoupper($test['status']); ?>
                    </div>
                </div>
                <?php if (count($test['details']) > 0): ?>
                    <ul class="test-details">
                        <?php foreach ($test['details'] as $detail): ?>
                            <li><?php echo htmlspecialchars($detail); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        
        <?php if ($all_passed): ?>
            <a href="run-match-calculation.php" class="action-button">
                Proceed to Match Calculation →
            </a>
        <?php else: ?>
            <div style="background: white; padding: 25px; border-radius: 12px; margin-top: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                <h3 style="color: #2d3748; margin-bottom: 15px;">Recommended Actions</h3>
                <ol style="color: #4a5568; font-size: 14px; line-height: 1.8; padding-left: 20px;">
                    <li>Review the failed tests above</li>
                    <li>Run the database migration: <code>fix_match_scores_schema_safe.sql</code></li>
                    <li>Ensure users have subjects and grades assigned</li>
                    <li>Verify at least 2 approved users exist</li>
                    <li>Check that active transfer requests exist</li>
                    <li>Re-run this validator after fixes</li>
                </ol>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
