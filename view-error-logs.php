<?php
/**
 * Error Log Viewer - Shows last 50 lines of error logs
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html><html><head><title>Error Log Viewer</title>
<script src='https://cdn.tailwindcss.com'></script>
</head><body class='bg-gray-50 p-8'>";

echo "<div class='max-w-6xl mx-auto'>";
echo "<h1 class='text-3xl font-bold mb-6'>Error Log Viewer</h1>";

$logFiles = [
    'app_errors.log' => __DIR__ . '/logs/app_errors.log',
    'debug_trace.log' => __DIR__ . '/logs/debug_trace.log',
    'db_connection_error.log' => __DIR__ . '/logs/db_connection_error.log',
];

foreach ($logFiles as $name => $path) {
    echo "<div class='bg-white rounded-xl shadow-lg p-6 mb-6'>";
    echo "<h2 class='text-xl font-bold mb-4'>$name</h2>";
    
    if (file_exists($path)) {
        $content = file_get_contents($path);
        if (empty($content)) {
            echo "<p class='text-gray-500'>Log file is empty</p>";
        } else {
            $lines = explode("\n", $content);
            $lastLines = array_slice($lines, -50);
            echo "<pre class='bg-gray-900 text-green-400 p-4 rounded-lg overflow-x-auto text-sm'>";
            echo htmlspecialchars(implode("\n", $lastLines));
            echo "</pre>";
        }
        echo "<p class='text-sm text-gray-500 mt-2'>File size: " . filesize($path) . " bytes | Last modified: " . date('Y-m-d H:i:s', filemtime($path)) . "</p>";
    } else {
        echo "<p class='text-red-600'>Log file does not exist: $path</p>";
    }
    
    echo "</div>";
}

// Also check PHP error log location
$phpErrorLog = ini_get('error_log');
echo "<div class='bg-white rounded-xl shadow-lg p-6 mb-6'>";
echo "<h2 class='text-xl font-bold mb-4'>PHP Error Log Location</h2>";
echo "<p class='font-mono bg-gray-100 p-3 rounded'>$phpErrorLog</p>";

if ($phpErrorLog && file_exists($phpErrorLog)) {
    $content = file_get_contents($phpErrorLog);
    if (!empty($content)) {
        $lines = explode("\n", $content);
        $lastLines = array_slice($lines, -50);
        echo "<pre class='bg-gray-900 text-green-400 p-4 rounded-lg overflow-x-auto text-sm mt-4'>";
        echo htmlspecialchars(implode("\n", $lastLines));
        echo "</pre>";
    }
}
echo "</div>";

echo "</div></body></html>";
?>
