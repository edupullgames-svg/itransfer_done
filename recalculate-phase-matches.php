<?php
// TEMPORARY FILE - Recalculate Match Scores with New Algorithm
// Access via: https://itransfernamibia.com/recalculate-phase-matches.php
// DELETE AFTER USE

// Security check
if (!isset($_GET['confirm']) || $_GET['confirm'] !== 'yes') {
    die('<h1>Match Score Recalculation</h1><p>Add <strong>?confirm=yes</strong> to the URL to run this script</p><p><a href="?confirm=yes">Click here to proceed</a></p>');
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/ImprovedMatchingEngine.php';

// Set execution limits
set_time_limit(600); // 10 minutes
ini_set('memory_limit', '1G');

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Match Score Recalculation</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #2c3e50; border-bottom: 3px solid #3498db; padding-bottom: 10px; }
        .progress { background: #ecf0f1; height: 30px; border-radius: 5px; overflow: hidden; margin: 20px 0; }
        .progress-bar { background: #3498db; height: 100%; transition: width 0.3s; text-align: center; line-height: 30px; color: white; font-weight: bold; }
        .log { background: #2c3e50; color: #ecf0f1; padding: 15px; border-radius: 5px; max-height: 400px; overflow-y: auto; font-family: monospace; font-size: 12px; margin: 20px 0; }
        .success { color: #27ae60; }
        .warning { color: #f39c12; }
        .error { color: #e74c3c; }
        .stat-box { display: inline-block; padding: 15px 25px; margin: 10px; background: #ecf0f1; border-radius: 5px; }
        .stat-number { font-size: 28px; font-weight: bold; color: #3498db; }
        .stat-label { font-size: 14px; color: #7f8c8d; }
        .delete-warning { background: #e74c3c; color: white; padding: 15px; margin: 20px 0; border-radius: 5px; font-weight: bold; text-align: center; }
    </style>
</head>
<body>
<div class="container">
    <h1>Match Score Recalculation</h1>
    <p>Recalculating all match scores using the improved phase-aware algorithm...</p>

<?php
try {
    $startTime = microtime(true);
    
    echo "<div class='log' id='log'>";
    
    function logMessage($message, $type = 'info') {
        $colors = [
            'info' => '#ecf0f1',
            'success' => '#27ae60',
            'warning' => '#f39c12',
            'error' => '#e74c3c'
        ];
        $color = $colors[$type] ?? $colors['info'];
        echo "<div style='color: $color;'>[" . date('H:i:s') . "] $message</div>";
        flush();
        ob_flush();
    }
    
    // Initialize matching engine
    logMessage("Initializing ImprovedMatchingEngine...", 'info');
    $matchingEngine = new ImprovedMatchingEngine($pdo);
    
    // Get all active users
    logMessage("Fetching active users...", 'info');
    $stmt = $pdo->query("
        SELECT u.id, u.name, u.role
        FROM users u
        WHERE u.role IN ('teacher', 'principal')
        AND u.status = 'active'
        ORDER BY u.id
    ");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalUsers = count($users);
    
    logMessage("Found $totalUsers active users to process", 'success');
    
    // Clear existing match scores
    logMessage("Clearing old match scores...", 'info');
    $pdo->exec("TRUNCATE TABLE match_scores");
    logMessage("Old scores cleared", 'success');
    
    // Process in batches
    $batchSize = 50;
    $processed = 0;
    $totalMatches = 0;
    $multiPhaseBonus = 0;
    
    logMessage("Starting batch processing (batch size: $batchSize)...", 'info');
    
    for ($i = 0; $i < $totalUsers; $i += $batchSize) {
        $batch = array_slice($users, $i, $batchSize);
        
        foreach ($batch as $user) {
            $processed++;
            $progress = round(($processed / $totalUsers) * 100, 1);
            
            logMessage("[$processed/$totalUsers] Processing: {$user['name']} (ID: {$user['id']})", 'info');
            
            // Calculate matches for this user
            try {
                $result = $matchingEngine->calculateMatchesForUser($user['id']);
                
                if ($result['success']) {
                    $totalMatches += $result['matches_found'];
                    $multiPhaseBonus += $result['multi_phase_bonuses'] ?? 0;
                    logMessage("  ✓ Found {$result['matches_found']} matches", 'success');
                } else {
                    logMessage("  ⚠ No matches found", 'warning');
                }
            } catch (Exception $e) {
                logMessage("  ✗ Error: " . $e->getMessage(), 'error');
            }
        }
        
        // Update progress
        echo "<script>
            if (window.parent.document.getElementById('progress-bar')) {
                window.parent.document.getElementById('progress-bar').style.width = '{$progress}%';
                window.parent.document.getElementById('progress-bar').textContent = '{$progress}%';
            }
        </script>";
        flush();
        ob_flush();
        
        // Small delay to prevent database overload
        usleep(100000); // 0.1 seconds
    }
    
    $endTime = microtime(true);
    $duration = round($endTime - $startTime, 2);
    
    logMessage("", 'info');
    logMessage("=".str_repeat("=", 50), 'info');
    logMessage("RECALCULATION COMPLETE", 'success');
    logMessage("=".str_repeat("=", 50), 'info');
    logMessage("Total users processed: $processed", 'success');
    logMessage("Total matches calculated: $totalMatches", 'success');
    logMessage("Multi-phase bonuses applied: $multiPhaseBonus", 'success');
    logMessage("Duration: {$duration} seconds", 'success');
    logMessage("Average: " . round($duration / $processed, 3) . " seconds per user", 'success');
    
    echo "</div>"; // Close log
    
    // Statistics
    echo "<h2>Recalculation Statistics</h2>";
    echo "<div style='text-align: center;'>";
    echo "<div class='stat-box'>";
    echo "<div class='stat-number'>$processed</div>";
    echo "<div class='stat-label'>Users Processed</div>";
    echo "</div>";
    echo "<div class='stat-box'>";
    echo "<div class='stat-number'>$totalMatches</div>";
    echo "<div class='stat-label'>Matches Calculated</div>";
    echo "</div>";
    echo "<div class='stat-box'>";
    echo "<div class='stat-number'>$multiPhaseBonus</div>";
    echo "<div class='stat-label'>Multi-Phase Bonuses</div>";
    echo "</div>";
    echo "<div class='stat-box'>";
    echo "<div class='stat-number'>{$duration}s</div>";
    echo "<div class='stat-label'>Duration</div>";
    echo "</div>";
    echo "</div>";
    
    // Sample high-scoring matches
    echo "<h2>Top 10 Highest Scoring Matches</h2>";
    $stmt = $pdo->query("
        SELECT 
            u1.name as user1_name,
            u2.name as user2_name,
            ms.total_score,
            ms.phase_score,
            ms.subject_score,
            ms.location_score,
            ms.multi_phase_bonus
        FROM match_scores ms
        JOIN users u1 ON ms.user1_id = u1.id
        JOIN users u2 ON ms.user2_id = u2.id
        ORDER BY ms.total_score DESC
        LIMIT 10
    ");
    
    echo "<table style='width: 100%; border-collapse: collapse; margin: 20px 0;'>";
    echo "<tr style='background: #3498db; color: white;'>";
    echo "<th style='padding: 10px; text-align: left;'>User 1</th>";
    echo "<th style='padding: 10px; text-align: left;'>User 2</th>";
    echo "<th style='padding: 10px;'>Total</th>";
    echo "<th style='padding: 10px;'>Phase</th>";
    echo "<th style='padding: 10px;'>Subject</th>";
    echo "<th style='padding: 10px;'>Location</th>";
    echo "<th style='padding: 10px;'>Multi-Phase</th>";
    echo "</tr>";
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr style='border-bottom: 1px solid #ddd;'>";
        echo "<td style='padding: 10px;'>{$row['user1_name']}</td>";
        echo "<td style='padding: 10px;'>{$row['user2_name']}</td>";
        echo "<td style='padding: 10px; text-align: center; font-weight: bold;'>{$row['total_score']}</td>";
        echo "<td style='padding: 10px; text-align: center;'>{$row['phase_score']}</td>";
        echo "<td style='padding: 10px; text-align: center;'>{$row['subject_score']}</td>";
        echo "<td style='padding: 10px; text-align: center;'>{$row['location_score']}</td>";
        echo "<td style='padding: 10px; text-align: center;'>" . ($row['multi_phase_bonus'] ?? 0) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<div style='background: #d4edda; padding: 20px; border-radius: 5px; margin: 20px 0; border-left: 5px solid #28a745;'>";
    echo "<h3 style='margin: 0 0 10px 0; color: #155724;'>Success!</h3>";
    echo "<p style='margin: 0;'>All match scores have been recalculated using the improved phase-aware algorithm with multi-phase bonuses.</p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 20px; border-radius: 5px; margin: 20px 0; border-left: 5px solid #dc3545;'>";
    echo "<h3 style='margin: 0 0 10px 0; color: #721c24;'>Error</h3>";
    echo "<pre style='background: #fff; padding: 15px; border-radius: 5px; overflow-x: auto;'>";
    echo htmlspecialchars($e->getMessage() . "\n\n" . $e->getTraceAsString());
    echo "</pre>";
    echo "</div>";
}
?>

<div class="delete-warning">
    ⚠ IMPORTANT: Delete this file (recalculate-phase-matches.php) immediately for security!
</div>

</div>
</body>
</html>
