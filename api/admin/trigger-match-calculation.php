<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Start output buffering to catch any unwanted output
ob_start();

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

// Clear any buffered output and start fresh
ob_end_clean();

header('Content-Type: application/json');

try {
    if (!Auth::check() || !Auth::isAdmin()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $startTime = microtime(true);

    // Execute the match calculation script
    $scriptPath = __DIR__ . '/../../scripts/calculate-matches.php';
    
    if (!file_exists($scriptPath)) {
        throw new Exception('Match calculation script not found at: ' . $scriptPath);
    }

    $phpPath = PHP_BINARY ?: 'php';
    
    // Execute script and capture output
    $output = [];
    $returnCode = 0;
    $command = escapeshellarg($phpPath) . " " . escapeshellarg($scriptPath) . " 2>&1";
    exec($command, $output, $returnCode);

    if ($returnCode !== 0) {
        throw new Exception('Script execution failed with code ' . $returnCode . ': ' . implode("\n", $output));
    }

    // Parse the output for statistics
    $logOutput = implode("\n", $output);
    
    $totalMatches = 0;
    $newMatches = 0;
    $updatedMatches = 0;
    $deletedMatches = 0;
    
    // Parse output for numbers
    if (preg_match('/Total matches processed: (\d+)/', $logOutput, $matches)) {
        $totalMatches = (int)$matches[1];
    }
    if (preg_match('/New matches created: (\d+)/', $logOutput, $matches)) {
        $newMatches = (int)$matches[1];
    }
    if (preg_match('/Existing matches updated: (\d+)/', $logOutput, $matches)) {
        $updatedMatches = (int)$matches[1];
    }
    if (preg_match('/Obsolete matches deleted: (\d+)/', $logOutput, $matches)) {
        $deletedMatches = (int)$matches[1];
    }
    
    $duration = microtime(true) - $startTime;
    
    echo json_encode([
        'success' => true,
        'message' => 'Match calculation completed successfully',
        'total_matches' => $totalMatches,
        'new_matches' => $newMatches,
        'updated_matches' => $updatedMatches,
        'deleted_matches' => $deletedMatches,
        'duration' => round($duration, 2),
        'output' => $logOutput,
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    error_log("[Match Calculation Trigger] Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error_code' => 'CALC_EXEC_ERROR',
        'file' => basename($e->getFile()),
        'line' => $e->getLine(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
