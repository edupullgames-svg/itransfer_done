<?php
/**
 * Execute the PHP diagnostic script and return output
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

// Verify authentication
$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    $scriptPath = __DIR__ . '/../../scripts/sql-match-diagnostic.php';
    
    if (!file_exists($scriptPath)) {
        throw new Exception('Diagnostic script not found');
    }
    
    // Execute script and capture output
    $output = shell_exec("php $scriptPath 2>&1");
    
    if ($output === null) {
        throw new Exception('Failed to execute script. Check PHP CLI availability.');
    }
    
    echo json_encode([
        'success' => true,
        'output' => $output
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
