<?php
/**
 * Run Match Calculation API v2.9.2
 * 
 * FIXED: Runs calculation directly in PHP instead of exec()
 * Many shared hosts disable exec() for security
 * 
 * v2.9.2 FIX: Ensures JSON-only output even on fatal errors
 * - Output buffering captures any stray output
 * - Custom error handler prevents HTML error pages
 * - All exceptions caught and returned as JSON
 */

// CRITICAL: Suppress ALL output until we're ready
// This prevents "Unexpected token '<'" JSON parse errors
ob_start();

// Prevent timeout for large calculations
set_time_limit(300); // 5 minutes max
ini_set('memory_limit', '512M');

// Disable display errors - we'll handle them ourselves
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);

// Custom error handler to prevent any HTML output
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    // Log the error but don't output anything
    error_log("[run-match-calculation.php] Error $errno: $errstr in $errfile on line $errline");
    
    // Don't execute PHP's internal error handler
    return true;
});

// Function to send JSON response and exit cleanly
function sendJsonResponse($data, $httpCode = 200) {
    // Discard any buffered output (prevents HTML from being included)
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Shutdown function to catch fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        error_log("[run-match-calculation.php] FATAL: {$error['message']} in {$error['file']} on line {$error['line']}");
        sendJsonResponse([
            'success' => false,
            'message' => 'A fatal PHP error occurred: ' . $error['message'],
            'file' => basename($error['file']),
            'line' => $error['line'],
            'timestamp' => date('Y-m-d H:i:s')
        ], 500);
    }
});

// Try to load dependencies with error handling
try {
    require_once __DIR__ . '/../../config.php';
    require_once __DIR__ . '/../../includes/Auth.php';
    require_once __DIR__ . '/../../includes/UnifiedMatchingEngine.php';
} catch (Exception $e) {
    error_log("[run-match-calculation.php] Failed to load dependencies: " . $e->getMessage());
    sendJsonResponse([
        'success' => false,
        'message' => 'Failed to load required files: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ], 500);
} catch (Error $e) {
    error_log("[run-match-calculation.php] Fatal error loading dependencies: " . $e->getMessage());
    sendJsonResponse([
        'success' => false,
        'message' => 'Fatal error loading required files: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ], 500);
}

// Clear any output from config/includes and ensure JSON header
while (ob_get_level() > 0) {
    ob_end_clean();
}
ob_start(); // Start fresh buffer

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

// Check authentication
if (!Auth::check() || !Auth::isAdminLevel()) {
    sendJsonResponse([
        'success' => false,
        'message' => 'Unauthorized. Admin access required.'
    ], 403);
}

// Parse request body for force_full_recalculation option
$input = json_decode(file_get_contents('php://input'), true);
$forceFullRecalculation = isset($input['force_full_recalculation']) && $input['force_full_recalculation'] === true;

// Lock file to prevent concurrent executions
$lockFile = __DIR__ . '/../../scripts/calculate-matches.lock';

// Check for stale lock (older than 10 minutes)
if (file_exists($lockFile)) {
    $lockAge = time() - filemtime($lockFile);
    if ($lockAge > 600) {
        // Remove stale lock
        @unlink($lockFile);
    } else {
        sendJsonResponse([
            'success' => false,
            'message' => "Match calculation already in progress (started {$lockAge} seconds ago). Please wait for it to complete.",
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }
}

// Create lock file
@file_put_contents($lockFile, date('Y-m-d H:i:s') . " - API request");

try {
    global $pdo;
    
    $startTime = microtime(true);
    $logMessages = [];
    $logMessages[] = "Match Calculation Started: " . date('Y-m-d H:i:s');
    $logMessages[] = "Using: UnifiedMatchingEngine v" . UnifiedMatchingEngine::FORMULA_VERSION;
    
    // Get statistics before calculation
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM match_scores");
    $beforeCount = (int)$stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    $logMessages[] = "Existing matches before calculation: {$beforeCount}";
    
    $clearedCount = 0;
    
    // If force_full_recalculation, clear all existing matches first
    if ($forceFullRecalculation) {
        $stmt = $pdo->prepare("DELETE FROM match_scores");
        $stmt->execute();
        $clearedCount = $stmt->rowCount();
        $logMessages[] = "Force recalculation: Cleared {$clearedCount} existing matches";
        $beforeCount = 0; // Reset since we cleared
    }
    
    // Initialize the matching engine and run calculation
    $engine = new UnifiedMatchingEngine($pdo);
    
    $logMessages[] = "Starting batch match calculation...";
    $logMessages[] = "Formula: Location (50) + Phase (20) + Grade (15) + Subject (15) = 100";
    
    // Run the batch calculation
    $result = $engine->batchRecalculateAllMatches();
    
    // Get statistics after calculation
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM match_scores");
    $afterCount = (int)$stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    
    // Calculate stats
    $newMatches = max(0, $afterCount - $beforeCount);
    $updatedMatches = ($beforeCount > 0 && $afterCount > 0) ? min($beforeCount, $afterCount) : 0;
    $deletedMatches = max(0, $beforeCount - $afterCount);
    
    $duration = round(microtime(true) - $startTime, 2);
    
    $logMessages[] = "Batch calculation completed!";
    $logMessages[] = "Users processed: " . ($result['processed'] ?? 0);
    $logMessages[] = "Matches created: " . ($result['created'] ?? 0);
    $logMessages[] = "Matches updated: " . ($result['updated'] ?? 0);
    $logMessages[] = "Matches skipped (role mismatch): " . ($result['skipped'] ?? 0);
    $logMessages[] = "Total matches processed: {$afterCount}";
    $logMessages[] = "New matches created: {$newMatches}";
    $logMessages[] = "Duration: {$duration} seconds";
    $logMessages[] = "Completed: " . date('Y-m-d H:i:s');
    
    // Remove lock file
    @unlink($lockFile);
    
    // Get quality breakdown
    $qualityBreakdown = [];
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM match_scores WHERE total_score >= 85");
        $qualityBreakdown['excellent'] = (int)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM match_scores WHERE total_score >= 70 AND total_score < 85");
        $qualityBreakdown['good'] = (int)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM match_scores WHERE total_score >= 55 AND total_score < 70");
        $qualityBreakdown['fair'] = (int)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM match_scores WHERE total_score >= 40 AND total_score < 55");
        $qualityBreakdown['potential'] = (int)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT AVG(total_score), MIN(total_score), MAX(total_score) FROM match_scores");
        $scoreStats = $stmt->fetch(PDO::FETCH_NUM);
        $qualityBreakdown['avg_score'] = round($scoreStats[0] ?? 0, 1);
        $qualityBreakdown['min_score'] = round($scoreStats[1] ?? 0, 1);
        $qualityBreakdown['max_score'] = round($scoreStats[2] ?? 0, 1);
    } catch (Exception $e) {
        // Non-critical
    }
    
    sendJsonResponse([
        'success' => true,
        'message' => $forceFullRecalculation ? 'Force recalculation completed successfully' : 'Match calculation completed successfully',
        'total_matches' => $afterCount,
        'new_matches' => $newMatches,
        'updated_matches' => $updatedMatches,
        'deleted_matches' => $deletedMatches,
        'force_recalculation' => $forceFullRecalculation,
        'cleared_before_calc' => $clearedCount,
        'users_processed' => $result['processed'] ?? 0,
        'matches_created' => $result['created'] ?? 0,
        'matches_updated_engine' => $result['updated'] ?? 0,
        'matches_skipped' => $result['skipped'] ?? 0,
        'quality_breakdown' => $qualityBreakdown,
        'duration' => $duration,
        'output' => implode("\n", $logMessages),
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    // Remove lock file on error
    @unlink($lockFile);
    
    error_log("[Match Calculation] Error: " . $e->getMessage());
    sendJsonResponse([
        'success' => false,
        'message' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine(),
        'timestamp' => date('Y-m-d H:i:s')
    ], 500);
} catch (Error $e) {
    // Catch fatal errors too
    @unlink($lockFile);
    
    error_log("[Match Calculation] Fatal Error: " . $e->getMessage());
    sendJsonResponse([
        'success' => false,
        'message' => 'Fatal error: ' . $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine(),
        'timestamp' => date('Y-m-d H:i:s')
    ], 500);
}
