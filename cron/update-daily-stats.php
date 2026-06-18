<?php
/**
 * Update Daily Advert Statistics
 * Run this script via CRON daily at midnight: 0 0 * * *
 * 
 * Usage: php cron/update-daily-stats.php
 */

require_once __DIR__ . '/../config.php';

$logFile = __DIR__ . '/../logs/daily-stats.log';

function logMessage($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    file_put_contents($logFile, "[{$timestamp}] {$message}\n", FILE_APPEND);
    echo "[{$timestamp}] {$message}\n";
}

try {
    logMessage("Starting daily statistics update...");
    
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $processedCount = 0;
    
    // Get all active adverts from yesterday
    $stmt = $pdo->query("
        SELECT id, impressions, clicks
        FROM adverts
        WHERE status = 'active'
        AND start_date <= '{$yesterday}'
        AND end_date >= '{$yesterday}'
    ");
    
    $adverts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    logMessage("Processing " . count($adverts) . " active adverts from {$yesterday}");
    
    foreach ($adverts as $advert) {
        // Check if stats already exist for this date
        $checkStmt = $pdo->prepare("
            SELECT id FROM advert_daily_stats 
            WHERE advert_id = ? AND stat_date = ?
        ");
        $checkStmt->execute([$advert['id'], $yesterday]);
        
        if ($checkStmt->rowCount() > 0) {
            logMessage("Stats already exist for advert #{$advert['id']} on {$yesterday}, skipping");
            continue;
        }
        
        // Get previous day's stats to calculate daily increment
        $prevStmt = $pdo->prepare("
            SELECT impressions, clicks 
            FROM advert_daily_stats 
            WHERE advert_id = ? 
            ORDER BY stat_date DESC 
            LIMIT 1
        ");
        $prevStmt->execute([$advert['id']]);
        $prevStats = $prevStmt->fetch(PDO::FETCH_ASSOC);
        
        $dailyImpressions = $advert['impressions'];
        $dailyClicks = $advert['clicks'];
        
        if ($prevStats) {
            $dailyImpressions = max(0, $advert['impressions'] - $prevStats['impressions']);
            $dailyClicks = max(0, $advert['clicks'] - $prevStats['clicks']);
        }
        
        $ctr = $dailyImpressions > 0 ? round(($dailyClicks / $dailyImpressions) * 100, 2) : 0;
        
        // Insert daily stats
        $insertStmt = $pdo->prepare("
            INSERT INTO advert_daily_stats (advert_id, stat_date, impressions, clicks, ctr, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $insertStmt->execute([$advert['id'], $yesterday, $dailyImpressions, $dailyClicks, $ctr]);
        
        logMessage("Recorded stats for advert #{$advert['id']}: {$dailyImpressions} impressions, {$dailyClicks} clicks ({$ctr}% CTR)");
        $processedCount++;
    }
    
    logMessage("Daily statistics update complete. Processed {$processedCount} adverts");
    
    // Cleanup old stats (keep last 90 days)
    $cleanupStmt = $pdo->query("
        DELETE FROM advert_daily_stats 
        WHERE stat_date < DATE_SUB(CURDATE(), INTERVAL 90 DAY)
    ");
    $deletedRows = $cleanupStmt->rowCount();
    
    if ($deletedRows > 0) {
        logMessage("Cleaned up {$deletedRows} old stat records (>90 days)");
    }
    
} catch (Exception $e) {
    logMessage("FATAL ERROR: " . $e->getMessage());
    exit(1);
}
