<?php
/**
 * System Diagnostics API
 * Provides detailed error information for troubleshooting
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/../../config.php';

try {
    $checks = [];
    
    // Check 1: Database Connection
    try {
        $checks['database'] = [
            'status' => 'OK',
            'message' => 'Database connected successfully',
            'mysql_version' => $pdo->query('SELECT VERSION()')->fetchColumn()
        ];
    } catch (Exception $e) {
        $checks['database'] = [
            'status' => 'ERROR',
            'message' => $e->getMessage()
        ];
    }
    
    // Check 2: Subject Catalog
    try {
        $stmt = $pdo->query("SELECT phase, COUNT(*) as count FROM subject_catalog WHERE is_active = 1 GROUP BY phase");
        $subjects = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $checks['subjects'] = [
            'status' => count($subjects) > 0 ? 'OK' : 'WARNING',
            'message' => 'Subject catalog loaded',
            'breakdown' => $subjects,
            'total' => array_sum($subjects)
        ];
    } catch (Exception $e) {
        $checks['subjects'] = [
            'status' => 'ERROR',
            'message' => $e->getMessage()
        ];
    }
    
    // Check 3: Match Scores
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM match_scores");
        $matchCount = $stmt->fetchColumn();
        $checks['matches'] = [
            'status' => $matchCount > 0 ? 'OK' : 'WARNING',
            'message' => 'Match scores table accessible',
            'total_matches' => (int)$matchCount
        ];
    } catch (Exception $e) {
        $checks['matches'] = [
            'status' => 'ERROR',
            'message' => $e->getMessage()
        ];
    }
    
    // Check 4: Users and Subscriptions
    try {
        $stmt = $pdo->query("
            SELECT subscription_plan, COUNT(*) as count 
            FROM users 
            WHERE approval_status = 'approved'
            GROUP BY subscription_plan
        ");
        $plans = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $checks['users'] = [
            'status' => 'OK',
            'message' => 'User plans loaded',
            'plans' => $plans,
            'total_active' => array_sum($plans)
        ];
    } catch (Exception $e) {
        $checks['users'] = [
            'status' => 'ERROR',
            'message' => $e->getMessage()
        ];
    }
    
    // Check 5: Transfer Requests
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM transfer_requests WHERE status IN ('active', 'open', 'pending')");
        $transferCount = $stmt->fetchColumn();
        $checks['transfers'] = [
            'status' => 'OK',
            'message' => 'Transfer requests accessible',
            'active_requests' => (int)$transferCount
        ];
    } catch (Exception $e) {
        $checks['transfers'] = [
            'status' => 'ERROR',
            'message' => $e->getMessage()
        ];
    }
    
    // Overall Status
    $errors = array_filter($checks, function($check) { return $check['status'] === 'ERROR'; });
    $warnings = array_filter($checks, function($check) { return $check['status'] === 'WARNING'; });
    
    echo json_encode([
        'success' => count($errors) === 0,
        'overall_status' => count($errors) > 0 ? 'ERROR' : (count($warnings) > 0 ? 'WARNING' : 'OK'),
        'timestamp' => date('Y-m-d H:i:s'),
        'checks' => $checks,
        'summary' => [
            'total_checks' => count($checks),
            'passed' => count(array_filter($checks, function($c) { return $c['status'] === 'OK'; })),
            'warnings' => count($warnings),
            'errors' => count($errors)
        ]
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'System check failed',
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ], JSON_PRETTY_PRINT);
}
