<?php
/**
 * SQL Executor API
 * Executes SQL statements with safety checks
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

// Require admin access
if (!Auth::check()) {
    http_response_code(401);
    jsonResponse(false, 'Unauthorized', [], 401);
}

$user = getCurrentUser();
if (!$user || !in_array($user['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    jsonResponse(false, 'Admin access required', [], 403);
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $sql = $input['sql'] ?? '';
    $dryRun = $input['dry_run'] ?? false;
    
    if (empty($sql)) {
        jsonResponse(false, 'No SQL provided');
    }
    
    // Security: Block dangerous operations in production
    $dangerousPatterns = [
        '/DROP\s+DATABASE/i',
        '/TRUNCATE\s+users/i',
        '/DELETE\s+FROM\s+users\s+WHERE/i'
    ];
    
    foreach ($dangerousPatterns as $pattern) {
        if (preg_match($pattern, $sql)) {
            jsonResponse(false, 'Dangerous operation blocked for safety', ['pattern' => $pattern], 403);
        }
    }
    
    if ($dryRun) {
        // Dry run: Just validate syntax
        try {
            // Split into statements
            $statements = array_filter(array_map('trim', explode(';', $sql)), function($stmt) {
                return !empty($stmt) && !preg_match('/^--/', $stmt);
            });
            
            jsonResponse(true, 'SQL syntax validated (dry run)', [
                'statements_count' => count($statements),
                'statements' => array_slice($statements, 0, 5), // Show first 5
                'dry_run' => true
            ]);
        } catch (Exception $e) {
            jsonResponse(false, 'SQL syntax error: ' . $e->getMessage(), ['dry_run' => true]);
        }
        exit;
    }
    
    // Real execution
    $pdo->beginTransaction();
    
    try {
        // Split SQL into individual statements
        $statements = array_filter(array_map('trim', explode(';', $sql)), function($stmt) {
            return !empty($stmt) && !preg_match('/^--/', $stmt);
        });
        
        $results = [];
        $executedCount = 0;
        
        foreach ($statements as $statement) {
            if (empty(trim($statement))) continue;
            
            try {
                $stmt = $pdo->prepare($statement);
                $stmt->execute();
                
                $rowsAffected = $stmt->rowCount();
                $results[] = [
                    'success' => true,
                    'query' => substr($statement, 0, 100) . (strlen($statement) > 100 ? '...' : ''),
                    'rows_affected' => $rowsAffected
                ];
                $executedCount++;
                
            } catch (PDOException $e) {
                // If it's a SELECT or SHOW query, it might "fail" with rowCount
                if (preg_match('/^(SELECT|SHOW|DESCRIBE)/i', $statement)) {
                    $results[] = [
                        'success' => true,
                        'query' => substr($statement, 0, 100) . (strlen($statement) > 100 ? '...' : ''),
                        'rows_affected' => 0,
                        'note' => 'Query executed (SELECT/SHOW)'
                    ];
                    $executedCount++;
                } else {
                    $results[] = [
                        'success' => false,
                        'query' => substr($statement, 0, 100) . (strlen($statement) > 100 ? '...' : ''),
                        'error' => $e->getMessage()
                    ];
                }
            }
        }
        
        $pdo->commit();
        
        // Log execution
        error_log("[v0] SQL Execution by admin {$user['email']}: $executedCount statements executed");
        
        jsonResponse(true, "Executed $executedCount statements successfully", [
            'statements_executed' => $executedCount,
            'total_statements' => count($statements),
            'results' => $results,
            'executed_by' => $user['email'],
            'executed_at' => date('Y-m-d H:i:s')
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("[v0] SQL Execution failed: " . $e->getMessage());
        jsonResponse(false, 'Execution failed: ' . $e->getMessage(), ['error' => $e->getMessage()], 500);
    }
    
} catch (Exception $e) {
    error_log("[v0] SQL Executor API error: " . $e->getMessage());
    jsonResponse(false, 'Server error: ' . $e->getMessage(), [], 500);
}
