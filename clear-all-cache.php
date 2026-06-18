<?php
/**
 * EMERGENCY CACHE CLEAR
 * Upload this to /home/itransfe/public_html/ and visit it once
 * It will clear ALL caches and force fresh file loading
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo '<!DOCTYPE html><html><head><title>Cache Clear</title>';
echo '<script src="https://cdn.tailwindcss.com"></script></head>';
echo '<body class="bg-gray-900 text-white p-8">';
echo '<div class="max-w-4xl mx-auto bg-gray-800 rounded-xl p-8">';
echo '<h1 class="text-3xl font-bold mb-6">🧹 Cache Clearing Tool</h1>';

$results = [];

// 1. Clear PHP OpCache
if (function_exists('opcache_reset')) {
    if (opcache_reset()) {
        $results[] = '<p class="text-green-400">✓ PHP OpCache cleared successfully</p>';
    } else {
        $results[] = '<p class="text-red-400">✗ Failed to clear PHP OpCache</p>';
    }
} else {
    $results[] = '<p class="text-yellow-400">⚠ PHP OpCache not enabled (this is OK)</p>';
}

// 2. Start session and clear
session_start();
$oldSessionData = $_SESSION;
$_SESSION = [];
session_destroy();
session_start();
$results[] = '<p class="text-green-400">✓ PHP Session cleared and restarted</p>';

// 3. Clear realpath cache
clearstatcache(true);
$results[] = '<p class="text-green-400">✓ File stat cache cleared</p>';

// 4. Check dashboard file
$dashboardFile = __DIR__ . '/views/dashboard/index.php';
if (file_exists($dashboardFile)) {
    $size = filesize($dashboardFile);
    $modified = date('Y-m-d H:i:s', filemtime($dashboardFile));
    $lines = count(file($dashboardFile));
    
    $results[] = '<div class="bg-gray-700 p-4 rounded mt-4 mb-4">';
    $results[] = '<h2 class="text-xl font-bold mb-2">Dashboard File Status:</h2>';
    $results[] = '<p><strong>Path:</strong> ' . $dashboardFile . '</p>';
    $results[] = '<p><strong>Size:</strong> ' . number_format($size) . ' bytes (' . round($size/1024, 2) . ' KB)</p>';
    $results[] = '<p><strong>Lines:</strong> ' . $lines . '</p>';
    $results[] = '<p><strong>Last Modified:</strong> ' . $modified . '</p>';
    
    if ($lines >= 530 && $lines <= 550) {
        $results[] = '<p class="text-green-400 font-bold mt-2">✓ FILE IS CORRECT (Expected ~535 lines)</p>';
    } else {
        $results[] = '<p class="text-red-400 font-bold mt-2">✗ FILE MAY BE WRONG (Should be ~535 lines, found ' . $lines . ')</p>';
    }
    $results[] = '</div>';
} else {
    $results[] = '<p class="text-red-400">✗ Dashboard file not found!</p>';
}

// 5. Instructions
$results[] = '<div class="bg-blue-900 p-6 rounded-lg mt-6">';
$results[] = '<h2 class="text-2xl font-bold mb-4">Next Steps:</h2>';
$results[] = '<ol class="list-decimal list-inside space-y-2">';
$results[] = '<li><strong>Clear your browser cache:</strong> Press Ctrl+Shift+Delete (or Cmd+Shift+Delete on Mac)</li>';
$results[] = '<li><strong>Or use Incognito/Private mode</strong></li>';
$results[] = '<li><strong>Visit dashboard:</strong> <a href="/dashboard" class="text-blue-300 underline">https://www.itransfernamibia.com/dashboard</a></li>';
$results[] = '<li><strong>If still broken:</strong> Contact your hosting provider to clear server cache/CDN</li>';
$results[] = '</ol>';
$results[] = '</div>';

// Display all results
foreach ($results as $result) {
    echo $result;
}

echo '<div class="mt-8 space-x-4">';
echo '<a href="/dashboard" class="bg-green-600 px-6 py-3 rounded-lg font-bold inline-block">Test Dashboard Now</a>';
echo '<a href="/login" class="bg-blue-600 px-6 py-3 rounded-lg font-bold inline-block">Go to Login</a>';
echo '</div>';

echo '<div class="mt-6 text-sm text-gray-400">';
echo '<p>After confirming dashboard works, delete this file for security:</p>';
echo '<code class="bg-gray-700 px-2 py-1 rounded">rm /home/itransfe/public_html/clear-all-cache.php</code>';
echo '</div>';

echo '</div></body></html>';
?>
