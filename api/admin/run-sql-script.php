<?php
session_start();
require_once '../../config.php';

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$script = $input['script'] ?? '';

if (!in_array($script, ['diagnostic', 'fix', 'verify'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid script type']);
    exit;
}

global $pdo;

try {
    // Map script names to file paths
    $scriptFiles = [
        'diagnostic' => '../../sql/01_DIAGNOSTIC_ALL_USERS.sql',
        'fix' => '../../sql/02_GLOBAL_FIX_ALL_USERS.sql',
        'verify' => '../../sql/03_VERIFICATION_ALL_USERS.sql'
    ];
    
    $sqlFile = $scriptFiles[$script];
    
    if (!file_exists($sqlFile)) {
        throw new Exception("SQL file not found: $sqlFile");
    }
    
    $sql = file_get_contents($sqlFile);
    
    // Split into individual queries (skip comments and empty lines)
    $queries = array_filter(
        array_map('trim', preg_split('/;[\r\n]+/', $sql)),
        function($q) {
            $q = trim($q);
            return !empty($q) && 
                   !preg_match('/^--/', $q) && 
                   !preg_match('/^\/\*/', $q) &&
                   !preg_match('/^\*\//i', $q) &&
                   strlen($q) > 5;
        }
    );
    
    $results = [];
    $affectedRows = 0;
    $currentSection = '';
    
    foreach ($queries as $query) {
        $query = trim($query);
        if (empty($query)) continue;
        
        try {
            $stmt = $pdo->query($query);
            
            // Check if this is a section header query
            if (preg_match('/SELECT\s+\'(.+?)\'\s+as\s+section/i', $query, $matches)) {
                $currentSection = $matches[1];
                $results[] = [
                    'section' => $currentSection, 
                    'type' => 'header',
                    'data' => []
                ];
                continue;
            }
            
            // Collect results for SELECT queries
            if (stripos($query, 'SELECT') === 0) {
                $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($data)) {
                    $results[] = [
                        'section' => $currentSection ?: 'Results',
                        'type' => 'data',
                        'data' => $data
                    ];
                }
            } else {
                // Track affected rows for INSERT/UPDATE/DELETE
                $affected = $stmt->rowCount();
                if ($affected > 0) {
                    $affectedRows += $affected;
                    $results[] = [
                        'section' => $currentSection ?: 'Modifications',
                        'type' => 'modification',
                        'affected_rows' => $affected
                    ];
                }
            }
        } catch (PDOException $e) {
            $results[] = [
                'section' => $currentSection ?: 'Error',
                'type' => 'error',
                'message' => $e->getMessage(),
                'query' => substr($query, 0, 200)
            ];
            error_log("SQL Query failed: " . $e->getMessage() . " | Query: " . substr($query, 0, 200));
        }
    }
    
    echo json_encode([
        'success' => true,
        'results' => $results,
        'affected_rows' => $affectedRows,
        'total_queries' => count($queries)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}
