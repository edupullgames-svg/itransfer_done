<?php
/**
 * System Health Check Endpoint
 * Verifies database connectivity, table existence, and data integrity
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

// Check if admin
if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$checks = [];
$allPassed = true;

// Check 1: Database Connection
try {
    $pdo->query("SELECT 1");
    $checks['database'] = ['status' => 'OK', 'message' => 'Database connected'];
} catch (PDOException $e) {
    $checks['database'] = ['status' => 'FAIL', 'message' => $e->getMessage()];
    $allPassed = false;
}

// Check 2: Required Tables
$requiredTables = ['users', 'profiles', 'user_phase_assignments', 'subjects', 'user_subjects', 'user_grades'];
$missingTables = [];
foreach ($requiredTables as $table) {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() === 0) {
            $missingTables[] = $table;
            $allPassed = false;
        }
    } catch (Exception $e) {
        $missingTables[] = $table . ' (error checking)';
        $allPassed = false;
    }
}
$checks['tables'] = empty($missingTables) 
    ? ['status' => 'OK', 'message' => 'All required tables exist']
    : ['status' => 'FAIL', 'message' => 'Missing tables: ' . implode(', ', $missingTables)];

// Check 3: PHP Configuration
$memoryLimit = ini_get('memory_limit');
$maxExecution = ini_get('max_execution_time');
$checks['php_memory'] = ['status' => 'OK', 'value' => $memoryLimit];
$checks['php_max_execution'] = ['status' => 'OK', 'value' => $maxExecution . 's'];
$checks['php_version'] = ['status' => 'OK', 'value' => PHP_VERSION];

// Check 4: Users with Broken Phase Assignments
try {
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT p.user_id) as broken_count
        FROM profiles p 
        LEFT JOIN user_phase_assignments upa ON p.user_id = upa.user_id 
        WHERE p.grades_taught IS NOT NULL 
        AND p.subjects_taught IS NOT NULL
        AND p.teaching_phase IS NOT NULL
        AND upa.id IS NULL
    ");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $brokenCount = $result['broken_count'];
    
    $checks['phase_assignments'] = $brokenCount == 0
        ? ['status' => 'OK', 'message' => 'All users have phase assignments']
        : ['status' => 'WARNING', 'message' => "$brokenCount users missing phase assignments", 'count' => $brokenCount];
        
    if ($brokenCount > 0) {
        $allPassed = false;
    }
} catch (Exception $e) {
    $checks['phase_assignments'] = ['status' => 'ERROR', 'message' => $e->getMessage()];
    $allPassed = false;
}

// Check 5: Grade Format Issues
try {
    $stmt = $pdo->query("
        SELECT COUNT(*) as old_format_count
        FROM profiles
        WHERE grades_taught LIKE '%Grade%' OR grades_taught LIKE '%grade%'
    ");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $oldFormatCount = $result['old_format_count'];
    
    $checks['grade_format'] = $oldFormatCount == 0
        ? ['status' => 'OK', 'message' => 'All grades in correct format']
        : ['status' => 'WARNING', 'message' => "$oldFormatCount profiles need grade format migration", 'count' => $oldFormatCount];
        
    if ($oldFormatCount > 0) {
        $allPassed = false;
    }
} catch (Exception $e) {
    $checks['grade_format'] = ['status' => 'ERROR', 'message' => $e->getMessage()];
}

// Check 6: Log Directory Writable
$logDir = __DIR__ . '/../../logs';
$logFile = $logDir . '/user-update-errors.log';
$checks['log_directory'] = is_writable($logDir) || is_writable(dirname($logDir))
    ? ['status' => 'OK', 'path' => $logDir]
    : ['status' => 'WARNING', 'message' => 'Log directory not writable', 'path' => $logDir];

echo json_encode([
    'success' => $allPassed,
    'status' => $allPassed ? 'HEALTHY' : 'ISSUES_DETECTED',
    'checks' => $checks,
    'timestamp' => date('Y-m-d H:i:s'),
    'recommendation' => !$allPassed ? 'Run fix-grade-format-migration.sql and fix-broken-phase-assignments.sql' : 'System is healthy'
], JSON_PRETTY_PRINT);
