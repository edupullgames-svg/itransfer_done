<?php
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json');

try {
    $cron_jobs = [];
    
    try {
        $stmt = $pdo->query("
            SELECT 
                job_name as name,
                last_run,
                status,
                last_error,
                execution_time_ms,
                TIMESTAMPDIFF(MINUTE, last_run, NOW()) as minutes_since
            FROM cron_monitor
            ORDER BY last_run DESC
        ");
        $cron_jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Fallback to log file checking if table doesn't exist
        $log_dir = __DIR__ . '/../../logs';
        
        $jobs = [
            'cron_email_queue' => 'Email Queue Processor',
            'cron_expire_requests' => 'Expire Requests',
            'cron_daily' => 'Daily Cleanup',
            'cron_send_scheduled_broadcasts' => 'Scheduled Broadcasts'
        ];
        
        foreach ($jobs as $file => $name) {
            $log_file = $log_dir . '/' . $file . '.log';
            $last_run = null;
            $minutes_since = 9999;
            
            if (file_exists($log_file)) {
                $lines = file($log_file);
                $last_line = end($lines);
                
                if (preg_match('/^(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})/', $last_line, $matches)) {
                    $last_run = $matches[1];
                    $last_time = strtotime($last_run);
                    $minutes_since = round((time() - $last_time) / 60);
                }
            }
            
            $cron_jobs[] = [
                'name' => $name,
                'file' => $file,
                'last_run' => $last_run,
                'minutes_since' => $minutes_since,
                'status' => 'unknown'
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'cron_jobs' => $cron_jobs
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'cron_jobs' => []
    ]);
}
