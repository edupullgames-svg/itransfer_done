<?php
/**
 * Match Calculation Script
 * 
 * This script calculates matches between all active users with transfer requests.
 * UPDATED: Now uses UnifiedMatchingEngine for consistent scoring across the entire system.
 * 
 * Can be run via:
 * - Admin dashboard (match-calculator.php)
 * - Cron job
 * - Direct CLI execution
 * 
 * @package iTransfer
 * @version 2.0 - UnifiedMatchingEngine
 */

// Prevent timeout for large calculations
set_time_limit(0);
ini_set('memory_limit', '512M');

// Suppress PHP warnings/notices from corrupting JSON output
error_reporting(E_ERROR);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/UnifiedMatchingEngine.php';

// Lock file to prevent concurrent executions
$lockFile = __DIR__ . '/calculate-matches.lock';

// Check for stale lock (older than 1 hour)
if (file_exists($lockFile)) {
    $lockAge = time() - filemtime($lockFile);
    if ($lockAge > 3600) {
        // Remove stale lock
        unlink($lockFile);
        echo "Removed stale lock file (age: {$lockAge} seconds)\n";
    } else {
        echo "ERROR: Match calculation already in progress (lock age: {$lockAge} seconds)\n";
        echo "If this is incorrect, delete: {$lockFile}\n";
        exit(1);
    }
}

// Create lock file
// v3.2.1 FIX: getmypid() is disabled on some hosts; degrade gracefully so this never fatals.
$processId = function_exists('getmypid') ? (@getmypid() ?: 'unknown') : 'unknown';
file_put_contents($lockFile, date('Y-m-d H:i:s') . " - PID: " . $processId);

try {
    global $pdo;
    
    echo "===========================================\n";
    echo "iTransfer Match Calculation Script\n";
    echo "Using: UnifiedMatchingEngine v" . UnifiedMatchingEngine::FORMULA_VERSION . "\n";
    echo "Started: " . date('Y-m-d H:i:s') . "\n";
    echo "===========================================\n\n";
    
    $startTime = microtime(true);
    
    $engine = new UnifiedMatchingEngine($pdo);
    
    // Get statistics before calculation
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM match_scores");
    $beforeCount = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    echo "Existing matches before calculation: {$beforeCount}\n\n";
    
    // Run batch calculation
    echo "Starting batch match calculation with UnifiedMatchingEngine...\n";
    echo "Formula: Location (50) + Phase (20) + Grade (15) + Subject (15) = 100\n\n";
    
    $result = $engine->batchRecalculateAllMatches();
    
    echo "\nBatch calculation completed!\n";
    echo "Users processed: " . ($result['processed'] ?? 0) . "\n";
    echo "Matches created: " . ($result['created'] ?? 0) . "\n";
    echo "Matches updated: " . ($result['updated'] ?? 0) . "\n";
    echo "Matches skipped (role mismatch): " . ($result['skipped'] ?? 0) . "\n";
    
    // Get statistics after calculation
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM match_scores");
    $afterCount = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    
    // Calculate stats
    $newMatches = max(0, $afterCount - $beforeCount);
    $updatedMatches = ($beforeCount > 0 && $afterCount > 0) ? min($beforeCount, $afterCount) : 0;
    $deletedMatches = max(0, $beforeCount - $afterCount);
    
    $endTime = microtime(true);
    $duration = round($endTime - $startTime, 2);
    
    echo "\n===========================================\n";
    echo "Match Calculation Complete!\n";
    echo "===========================================\n";
    echo "Formula Version: " . UnifiedMatchingEngine::FORMULA_VERSION . "\n";
    echo "Total matches processed: {$afterCount}\n";
    echo "New matches created: {$newMatches}\n";
    echo "Existing matches updated: {$updatedMatches}\n";
    echo "Obsolete matches deleted: {$deletedMatches}\n";
    echo "Duration: {$duration} seconds\n";
    echo "Completed: " . date('Y-m-d H:i:s') . "\n";
    echo "===========================================\n";
    
} catch (Exception $e) {
    echo "\n===========================================\n";
    echo "FATAL ERROR!\n";
    echo "===========================================\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "===========================================\n";
    
    error_log("calculate-matches.php FATAL: " . $e->getMessage());
    
} finally {
    // Always remove lock file
    if (file_exists($lockFile)) {
        unlink($lockFile);
    }
}
