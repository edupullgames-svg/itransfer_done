<?php
/**
 * Emergency Error Display for Dashboard
 * This temporarily enables error display to see what's breaking
 */

// Force error display
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "<!DOCTYPE html><html><head><title>Dashboard Error Display</title>
<script src='https://cdn.tailwindcss.com'></script>
<style>body { font-family: monospace; }</style>
</head>
<body class='bg-gray-900 text-green-400 p-8'>";

echo "<div class='max-w-6xl mx-auto'>";
echo "<div class='bg-gray-800 rounded-lg p-6 mb-4'>";
echo "<h1 class='text-2xl font-bold text-white mb-4'>🔍 Dashboard Error Debugging</h1>";
echo "<p class='text-yellow-400 mb-2'>Error reporting enabled. Loading dashboard...</p>";
echo "<hr class='border-gray-700 my-4'>";
echo "</div>";

echo "<div class='bg-gray-800 rounded-lg p-6'>";
echo "<h2 class='text-xl text-white mb-4'>Dashboard Output:</h2>";
echo "<div class='bg-black p-4 rounded border border-gray-700'>";

// Try to load the dashboard and catch any errors
try {
    ob_start();
    include __DIR__ . '/views/dashboard/index.php';
    $output = ob_get_clean();
    
    if (empty(trim($output))) {
        echo "<p class='text-red-400 font-bold'>⚠️ Dashboard produced NO OUTPUT (blank page)</p>";
        echo "<p class='text-yellow-400 mt-2'>This means a redirect happened or fatal error before any output.</p>";
    } else {
        echo "<p class='text-green-400 font-bold'>✅ Dashboard produced output (" . strlen($output) . " bytes)</p>";
        echo "<div class='mt-4 bg-white text-black'>";
        echo $output;
        echo "</div>";
    }
} catch (Exception $e) {
    echo "<p class='text-red-400 font-bold'>❌ EXCEPTION CAUGHT:</p>";
    echo "<pre class='text-red-300 mt-2'>" . htmlspecialchars($e->getMessage()) . "</pre>";
    echo "<pre class='text-gray-500 text-xs mt-2'>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
} catch (Error $e) {
    echo "<p class='text-red-400 font-bold'>❌ FATAL ERROR CAUGHT:</p>";
    echo "<pre class='text-red-300 mt-2'>" . htmlspecialchars($e->getMessage()) . "</pre>";
    echo "<pre class='text-gray-500 text-xs mt-2'>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

echo "</div>";
echo "</div>";

echo "<div class='bg-gray-800 rounded-lg p-6 mt-4'>";
echo "<h3 class='text-white font-bold mb-2'>Next Steps:</h3>";
echo "<ul class='list-disc ml-6 text-gray-300 space-y-1'>";
echo "<li>If you see 'NO OUTPUT', check if Auth::check() is redirecting</li>";
echo "<li>If you see an error above, that's your culprit!</li>";
echo "<li>If it works here but not at /dashboard, check .htaccess rewrite rules</li>";
echo "<li>Check browser console (F12) for JavaScript errors</li>";
echo "</ul>";
echo "</div>";

echo "</div>";
echo "</body></html>";
?>
