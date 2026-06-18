<?php
/**
 * Debug endpoint to diagnose matches API issues
 * Visit this URL directly to see detailed error info
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../../config.php';
    require_once __DIR__ . '/../../includes/Auth.php';
    
    if (!isset($pdo)) {
        throw new Exception('PDO not available from config.php');
    }
    
    $debug = [
        'status' => 'running',
        'timestamp' => date('Y-m-d H:i:s'),
        'php_version' => PHP_VERSION,
        'tests' => []
    ];
    
    // Test 1: Basic DB connection
    $debug['tests']['db_connection'] = 'PASS';
    
    // Test 2: Check tables exist
    $tables = ['match_scores', 'profiles', 'users', 'transfer_requests', 'schools', 'circuits', 'regions'];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '{$table}'");
        $debug['tests']["table_{$table}"] = $stmt->rowCount() > 0 ? 'PASS' : 'FAIL - Table missing';
    }
    
    // Test 3: Get column lists using SHOW COLUMNS (more reliable than information_schema)
    $debug['columns'] = [];
    
    $stmt = $pdo->query("SHOW COLUMNS FROM match_scores");
    $debug['columns']['match_scores'] = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
    
    $stmt = $pdo->query("SHOW COLUMNS FROM profiles");
    $debug['columns']['profiles'] = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
    
    $stmt = $pdo->query("SHOW COLUMNS FROM transfer_requests");
    $debug['columns']['transfer_requests'] = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
    
    $stmt = $pdo->query("SHOW COLUMNS FROM users");
    $debug['columns']['users'] = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
    
    // Test 4: Check required columns
    $required = [
        'match_scores' => ['id', 'user_a_id', 'user_b_id', 'total_score', 'region_score', 'circuit_score', 'subject_score', 'grade_score'],
        'profiles' => ['user_id'],
        'users' => ['id', 'name', 'email'],
        'transfer_requests' => ['id', 'user_id', 'status']
    ];
    
    foreach ($required as $table => $cols) {
        foreach ($cols as $col) {
            $exists = in_array($col, $debug['columns'][$table]);
            $debug['tests']["col_{$table}_{$col}"] = $exists ? 'PASS' : "FAIL - Missing column {$col}";
        }
    }
    
    // Test 5: Simple count queries
    $stmt = $pdo->query("SELECT COUNT(*) FROM match_scores");
    $debug['counts']['match_scores'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $debug['counts']['users'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM profiles");
    $debug['counts']['profiles'] = $stmt->fetchColumn();
    
    // Test 6: Simple JOIN query (no optional columns)
    try {
        $sql = "
            SELECT 
                ms.id,
                ms.user_a_id,
                ms.user_b_id,
                ms.total_score,
                ua.name as user_a_name,
                ub.name as user_b_name
            FROM match_scores ms
            INNER JOIN users ua ON ms.user_a_id = ua.id
            INNER JOIN users ub ON ms.user_b_id = ub.id
            LIMIT 5
        ";
        $stmt = $pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $debug['tests']['simple_join'] = 'PASS - ' . count($rows) . ' rows';
        $debug['sample_data'] = $rows;
    } catch (PDOException $e) {
        $debug['tests']['simple_join'] = 'FAIL - ' . $e->getMessage();
    }
    
    // Test 7: Full JOIN with profiles (core query pattern)
    try {
        $sql = "
            SELECT 
                ms.id,
                ms.total_score,
                ua.name as user_a_name,
                ub.name as user_b_name,
                pa.user_id as pa_user_id,
                pb.user_id as pb_user_id
            FROM match_scores ms
            INNER JOIN users ua ON ms.user_a_id = ua.id
            INNER JOIN users ub ON ms.user_b_id = ub.id
            LEFT JOIN profiles pa ON ua.id = pa.user_id
            LEFT JOIN profiles pb ON ub.id = pb.user_id
            LIMIT 5
        ";
        $stmt = $pdo->query($sql);
        $debug['tests']['profiles_join'] = 'PASS - ' . $stmt->rowCount() . ' rows';
    } catch (PDOException $e) {
        $debug['tests']['profiles_join'] = 'FAIL - ' . $e->getMessage();
    }
    
    // Test 8: Full JOIN with schools/circuits/regions
    try {
        $sql = "
            SELECT 
                ms.id,
                ua.name as user_a_name,
                sa.name as school_a,
                ca.name as circuit_a,
                ra.name as region_a
            FROM match_scores ms
            INNER JOIN users ua ON ms.user_a_id = ua.id
            LEFT JOIN schools sa ON ua.current_school_id = sa.id
            LEFT JOIN circuits ca ON COALESCE(ua.current_circuit_id, sa.circuit_id) = ca.id
            LEFT JOIN regions ra ON COALESCE(ua.current_region_id, ca.region_id) = ra.id
            LIMIT 5
        ";
        $stmt = $pdo->query($sql);
        $debug['tests']['location_join'] = 'PASS - ' . $stmt->rowCount() . ' rows';
    } catch (PDOException $e) {
        $debug['tests']['location_join'] = 'FAIL - ' . $e->getMessage();
    }
    
    // Test 9: Check if schools table has circuit_id column
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM schools LIKE 'circuit_id'");
        $debug['tests']['schools_circuit_id'] = $stmt->rowCount() > 0 ? 'PASS' : 'FAIL - schools.circuit_id missing';
    } catch (PDOException $e) {
        $debug['tests']['schools_circuit_id'] = 'FAIL - ' . $e->getMessage();
    }
    
    // Test 10: Check circuits table has region_id column
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM circuits LIKE 'region_id'");
        $debug['tests']['circuits_region_id'] = $stmt->rowCount() > 0 ? 'PASS' : 'FAIL - circuits.region_id missing';
    } catch (PDOException $e) {
        $debug['tests']['circuits_region_id'] = 'FAIL - ' . $e->getMessage();
    }
    
    // Test 11: Full JOIN with transfer_requests
    try {
        $sql = "
            SELECT 
                ms.id,
                tra.id as tra_id,
                tra.status as tra_status
            FROM match_scores ms
            INNER JOIN users ua ON ms.user_a_id = ua.id
            LEFT JOIN transfer_requests tra ON ua.id = tra.user_id AND tra.status IN ('active', 'open', 'pending')
            LIMIT 5
        ";
        $stmt = $pdo->query($sql);
        $debug['tests']['transfer_join'] = 'PASS - ' . $stmt->rowCount() . ' rows';
    } catch (PDOException $e) {
        $debug['tests']['transfer_join'] = 'FAIL - ' . $e->getMessage();
    }
    
    // Test 12: Check AUTH
    try {
        if (Auth::check()) {
            $user = Auth::user();
            $debug['tests']['auth'] = 'PASS - Logged in as ' . ($user['name'] ?? 'Unknown') . ' (role: ' . ($user['role'] ?? 'Unknown') . ')';
            $debug['auth_user'] = [
                'id' => $user['id'] ?? null,
                'role' => $user['role'] ?? null,
                'name' => $user['name'] ?? null
            ];
        } else {
            $debug['tests']['auth'] = 'FAIL - Not logged in';
        }
    } catch (Exception $e) {
        $debug['tests']['auth'] = 'FAIL - ' . $e->getMessage();
    }
    
    // Test 13: Run the EXACT query from the matches API (minimal version)
    try {
        $sql = "
            SELECT STRAIGHT_JOIN
                ms.id,
                ms.user_a_id,
                ms.user_b_id,
                ms.region_score,
                ms.circuit_score,
                ms.subject_score,
                ms.grade_score,
                ms.total_score,
                ua.name as user_a_name,
                ua.email as user_a_email,
                ub.name as user_b_name,
                ub.email as user_b_email,
                sa.name as user_a_school,
                ca.name as user_a_circuit,
                ra.name as user_a_region,
                sb.name as user_b_school,
                cb.name as user_b_circuit,
                rb.name as user_b_region
            FROM match_scores ms
            INNER JOIN users ua ON ms.user_a_id = ua.id
            INNER JOIN users ub ON ms.user_b_id = ub.id
            LEFT JOIN profiles pa ON ua.id = pa.user_id
            LEFT JOIN profiles pb ON ub.id = pb.user_id
            LEFT JOIN schools sa ON ua.current_school_id = sa.id
            LEFT JOIN circuits ca ON COALESCE(ua.current_circuit_id, sa.circuit_id) = ca.id
            LEFT JOIN regions ra ON COALESCE(ua.current_region_id, ca.region_id) = ra.id
            LEFT JOIN schools sb ON ub.current_school_id = sb.id
            LEFT JOIN circuits cb ON COALESCE(ub.current_circuit_id, sb.circuit_id) = cb.id
            LEFT JOIN regions rb ON COALESCE(ub.current_region_id, cb.region_id) = rb.id
            LEFT JOIN transfer_requests tra ON ua.id = tra.user_id AND tra.status IN ('active', 'open', 'pending')
            LEFT JOIN transfer_requests trb ON ub.id = trb.user_id AND trb.status IN ('active', 'open', 'pending')
            WHERE 1=1
            ORDER BY ms.id DESC
            LIMIT 5
        ";
        $startTime = microtime(true);
        $stmt = $pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $queryTime = round((microtime(true) - $startTime) * 1000, 2);
        $debug['tests']['full_query'] = "PASS - {$queryTime}ms, " . count($rows) . ' rows';
        $debug['full_query_sample'] = $rows;
    } catch (PDOException $e) {
        $debug['tests']['full_query'] = 'FAIL - ' . $e->getMessage();
        $debug['full_query_error'] = [
            'message' => $e->getMessage(),
            'code' => $e->getCode(),
            'sql_state' => $e->errorInfo[0] ?? null,
            'driver_code' => $e->errorInfo[1] ?? null,
            'driver_message' => $e->errorInfo[2] ?? null
        ];
    }
    
    // Summary
    $failures = array_filter($debug['tests'], function($v) {
        return strpos($v, 'FAIL') === 0;
    });
    
    $debug['summary'] = [
        'total_tests' => count($debug['tests']),
        'passed' => count($debug['tests']) - count($failures),
        'failed' => count($failures),
        'failures' => array_keys($failures)
    ];
    
    $debug['status'] = count($failures) === 0 ? 'ALL TESTS PASSED' : 'SOME TESTS FAILED';
    
    echo json_encode($debug, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'ERROR',
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
    ], JSON_PRETTY_PRINT);
}
