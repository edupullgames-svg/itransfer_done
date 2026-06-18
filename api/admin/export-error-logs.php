<?php
require_once __DIR__ . '/../../config.php';

// Require admin access
if (!Auth::check()) {
    die('Unauthorized');
}

$user = Auth::user();
if (!in_array($user['role'], ['admin', 'super_admin'])) {
    die('Forbidden');
}

$logFile = __DIR__ . '/../../logs/error_display.log';

if (file_exists($logFile)) {
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="error_log_' . date('Y-m-d_H-i-s') . '.json"');
    header('Content-Length: ' . filesize($logFile));
    readfile($logFile);
} else {
    echo json_encode(['message' => 'No error log found']);
}
?>
