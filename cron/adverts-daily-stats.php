<?php
/**
 * Adverts Daily Stats Aggregation
 * Run this daily to ensure daily stats are properly calculated
 * 
 * Setup in crontab:
 * 30 23 * * * /usr/bin/php /path/to/cron/adverts-daily-stats.php >> /var/log/adverts-stats.log 2>&1
 */

require_once __DIR__ . '/../config.php';

// Ensure this runs only from CLI
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('This script can only be run from the command line.');
}

echo "[" . date('Y-m-d H:i:s') . "] Starting daily stats aggregation...\n";

try {
    // Get yesterday's date
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    
    // Aggregate stats for yesterday if not already done
    $stmt = $pdo->prepare("
        INSERT INTO advert_daily_stats (advert_id, stat_date, impressions, clicks, ctr)
        SELECT 
            id as advert_id,
            ? as stat_date,
            impressions,
            clicks,
            CASE 
                WHEN impressions > 0 THEN ROUND((clicks / impressions) * 100, 2)
                ELSE 0 
            END as ctr
        FROM adverts
        WHERE (impressions > 0 OR clicks > 0)
        AND NOT EXISTS (
            SELECT 1 FROM advert_daily_stats 
            WHERE advert_id = adverts.id 
            AND stat_date = ?
        )
    ");
    $stmt->execute([$yesterday, $yesterday]);
    $aggregated_count = $stmt->rowCount();
    
    if ($aggregated_count > 0) {
        echo "  - Aggregated stats for {$aggregated_count} adverts for {$yesterday}\n";
    } else {
        echo "  - No new stats to aggregate for {$yesterday}\n";
    }

    // Update CTR for existing daily stats
    $stmt = $pdo->prepare("
        UPDATE advert_daily_stats
        SET ctr = CASE 
            WHEN impressions > 0 THEN ROUND((clicks / impressions) * 100, 2)
            ELSE 0 
        END
        WHERE stat_date = ?
        AND (ctr IS NULL OR ctr != ROUND((clicks / NULLIF(impressions, 0)) * 100, 2))
    ");
    $stmt->execute([$yesterday]);
    $updated_count = $stmt->rowCount();
    
    if ($updated_count > 0) {
        echo "  - Updated CTR for {$updated_count} stats records\n";
    }

    // Clean up old stats (keep last 365 days only)
    $stmt = $pdo->prepare("
        DELETE FROM advert_daily_stats
        WHERE stat_date < DATE_SUB(CURDATE(), INTERVAL 365 DAY)
    ");
    $stmt->execute();
    $deleted_count = $stmt->rowCount();
    
    if ($deleted_count > 0) {
        echo "  - Cleaned up {$deleted_count} old stats records (>365 days)\n";
    }

    echo "[" . date('Y-m-d H:i:s') . "] Stats aggregation completed\n";
    echo "-------------------------------------------\n";

} catch (Exception $e) {
    echo "[ERROR] " . $e->getMessage() . "\n";
    error_log("Adverts stats aggregation error: " . $e->getMessage());
    exit(1);
}
?>
