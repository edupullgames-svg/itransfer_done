<?php
/**
 * Match Calculation Cron Job
 * v2.8.0: Now uses UnifiedMatchingEngine for consistent scoring
 * 
 * CRITICAL FIX: This cron was using a completely outdated matching algorithm
 * that didn't use UnifiedMatchingEngine, causing inconsistent scoring.
 * 
 * Run every 6 hours: 0 */6 * * *
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/UnifiedMatchingEngine.php';

$startTime = microtime(true);
$logFile = __DIR__ . '/../logs/match_calculation_' . date('Y-m-d') . '.log';

function logMessage($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    @file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
    echo "[$timestamp] $message\n";
}

try {
    logMessage("=== Match Calculation Started (v2.8.0 - UnifiedMatchingEngine) ===");
    
    // Initialize the UnifiedMatchingEngine
    $engine = new UnifiedMatchingEngine($pdo);
    
    // Use the batchRecalculateAllMatches method which handles everything properly
    // including multi-request users and proper scoring
    logMessage("Starting batch recalculation using UnifiedMatchingEngine...");
    
    $stats = $engine->batchRecalculateAllMatches();
    
    $duration = round(microtime(true) - $startTime, 2);
    
    logMessage("Results:");
    logMessage("  - Total pairs evaluated: " . ($stats['total_pairs'] ?? 0));
    logMessage("  - Matches created: " . ($stats['created'] ?? 0));
    logMessage("  - Matches skipped (low score/disqualified): " . ($stats['skipped'] ?? 0));
    logMessage("  - Errors: " . ($stats['errors'] ?? 0));
    logMessage("  - Execution time: {$duration}s");
    logMessage("=== Match Calculation Completed ===");
    
    // Optionally clean up very old matches (older than 90 days with no activity)
    try {
        $cleanupStmt = $pdo->query("
            DELETE FROM match_scores 
            WHERE last_calculated < DATE_SUB(NOW(), INTERVAL 90 DAY)
            AND NOT EXISTS (
                SELECT 1 FROM transfer_requests tr 
                WHERE (tr.user_id = match_scores.user_a_id OR tr.user_id = match_scores.user_b_id)
                AND tr.status = 'active'
            )
        ");
        $cleanedUp = $cleanupStmt->rowCount();
        if ($cleanedUp > 0) {
            logMessage("Cleaned up $cleanedUp stale match records");
        }
    } catch (Exception $e) {
        logMessage("Note: Cleanup query failed (non-critical): " . $e->getMessage());
    }
    
} catch (Exception $e) {
    logMessage("ERROR: " . $e->getMessage());
    logMessage("Stack trace: " . $e->getTraceAsString());
}
