<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('X-Accel-Buffering: no');

// Check authentication
if (!Auth::check()) {
    echo "event: error\n";
    echo "data: " . json_encode(['error' => 'Unauthorized']) . "\n\n";
    flush();
    exit;
}

$user = Auth::user();
$lastId = $_GET['last_id'] ?? 0;

// Function to send SSE message
function sendSSE($event, $data) {
    echo "event: $event\n";
    echo "data: " . json_encode($data) . "\n\n";
    flush();
}

// Keep connection alive and send updates
set_time_limit(0);
$startTime = time();
$timeout = 300; // 5 minutes

while (true) {
    // Check if connection is still alive
    if (connection_aborted() || (time() - $startTime) > $timeout) {
        break;
    }
    
    try {
        // Get new notifications
        $stmt = $pdo->prepare("
            SELECT * FROM notifications
            WHERE user_id = ? AND id > ?
            ORDER BY created_at DESC
            LIMIT 10
        ");
        $stmt->execute([$user['id'], $lastId]);
        $notifications = $stmt->fetchAll();
        
        if (!empty($notifications)) {
            foreach ($notifications as $notification) {
                sendSSE('notification', $notification);
                $lastId = max($lastId, $notification['id']);
            }
        }
        
        // Send heartbeat
        sendSSE('heartbeat', ['timestamp' => time()]);
        
    } catch (PDOException $e) {
        sendSSE('error', ['message' => 'Database error']);
        break;
    }
    
    // Wait before next check
    sleep(2);
}
