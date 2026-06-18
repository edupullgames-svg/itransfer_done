<?php
require_once __DIR__ . '/../config.php';
requireAdminAccess();

$logFile = __DIR__ . '/../logs/email-monitor-debug.log';
$logContent = file_exists($logFile) ? file_get_contents($logFile) : 'No log file found';
$lines = explode("\n", $logContent);
$lines = array_reverse(array_filter($lines)); // Most recent first
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Monitor Error Log</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="container mx-auto px-4 py-8">
        <div class="bg-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between mb-6">
                <h1 class="text-2xl font-bold text-gray-900">Email Monitor Debug Log</h1>
                <div class="flex gap-3">
                    <button onclick="location.reload()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        Refresh
                    </button>
                    <a href="<?= BASE_PATH ?>/admin/email-monitor.php" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">
                        Back to Email Monitor
                    </a>
                </div>
            </div>
            
            <div class="bg-gray-900 text-green-400 rounded-lg p-4 font-mono text-sm overflow-auto" style="max-height: 600px;">
                <?php foreach ($lines as $line): ?>
                    <div class="mb-1 <?= strpos($line, 'ERROR') !== false ? 'text-red-400 font-bold' : '' ?><?= strpos($line, 'SUCCESS') !== false ? 'text-green-400 font-bold' : '' ?>">
                        <?= htmlspecialchars($line) ?>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="mt-4 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                <h3 class="font-semibold text-blue-900 mb-2">Log File Location:</h3>
                <code class="text-sm text-blue-700"><?= htmlspecialchars($logFile) ?></code>
                <p class="text-sm text-blue-600 mt-2">Total lines: <?= count($lines) ?></p>
            </div>
        </div>
    </div>
</body>
</html>
