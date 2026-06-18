<?php
/**
 * Server-Sent Events Stream for Real-Time Transfer Updates
 * New file - implements real-time notifications
 */

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no'); // Disable nginx buffering

require_once __DIR__ . '/../../config.php';

set_time_limit(0);
ini_set('max_execution_time', 0);

// Get last check timestamp from query
$lastCheck = $_GET['since'] ?? date('Y-m-d H:i:s', strtotime('-5 minutes'));

// Keep connection alive and check for new transfers every 5 seconds
$iterations = 0;
$maxIterations = 60; // Run for 5 minutes max (60 * 5 seconds)

while ($iterations < $maxIterations) {
    try {
        // Check for new transfers since last check
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as new_count
            FROM transfer_requests 
            WHERE status = 'active' 
            AND created_at > ?
        ");
        $stmt->execute([$lastCheck]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['new_count'] > 0) {
            // Send update notification
            $data = json_encode([
                'type' => 'new_transfers',
                'count' => $result['new_count'],
                'timestamp' => time()
            ]);
            
            echo "data: $data\n\n";
            flush();
            
            // Update last check time
            $lastCheck = date('Y-m-d H:i:s');
        } else {
            // Send heartbeat to keep connection alive
            echo ": heartbeat\n\n";
            flush();
        }
        
    } catch (Exception $e) {
        error_log("Stream error: " . $e->getMessage());
        echo "event: error\ndata: {\"message\": \"Stream error\"}\n\n";
        flush();
        break;
    }
    
    sleep(5); // Check every 5 seconds
    $iterations++;
}

// Close connection gracefully
echo "event: close\ndata: {\"message\": \"Stream ended\"}\n\n";
flush();
