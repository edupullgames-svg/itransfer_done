<?php
// BRUTAL SIMPLE DIAGNOSTIC - NO DEPENDENCIES
// This file will show us EXACTLY what's breaking

// Force ALL errors to display
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<!DOCTYPE html><html><head><title>Simple Dashboard Test</title></head><body style='font-family: monospace; padding: 20px; background: #1a1a1a; color: #0f0;'>";
echo "<h1 style='color: #ff0;'>DASHBOARD DIAGNOSTIC - STEP BY STEP</h1>";

// Step 1: Load config
echo "<p>Step 1: Loading config.php...</p>";
try {
    require_once __DIR__ . '/config.php';
    echo "<p style='color: #0f0;'>✓ config.php loaded</p>";
} catch (Exception $e) {
    echo "<p style='color: #f00;'>✗ FAILED: " . htmlspecialchars($e->getMessage()) . "</p>";
    die();
}

// Step 2: Check session
echo "<p>Step 2: Checking session...</p>";
echo "<p>Session status: " . (session_status() === PHP_SESSION_ACTIVE ? 'ACTIVE' : 'INACTIVE') . "</p>";
echo "<p>User ID in session: " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'NOT SET') . "</p>";

// Step 3: Load Auth
echo "<p>Step 3: Loading Auth.php...</p>";
try {
    require_once __DIR__ . '/includes/Auth.php';
    echo "<p style='color: #0f0;'>✓ Auth.php loaded</p>";
} catch (Exception $e) {
    echo "<p style='color: #f00;'>✗ FAILED: " . htmlspecialchars($e->getMessage()) . "</p>";
    die();
}

// Step 4: Check auth
echo "<p>Step 4: Checking Auth::check()...</p>";
$authResult = Auth::check();
echo "<p>Auth::check() returns: " . ($authResult ? 'TRUE' : 'FALSE') . "</p>";

// Step 5: Load PlanHelper
echo "<p>Step 5: Loading PlanHelper.php...</p>";
try {
    require_once __DIR__ . '/includes/PlanHelper.php';
    echo "<p style='color: #0f0;'>✓ PlanHelper.php loaded</p>";
} catch (Exception $e) {
    echo "<p style='color: #f00;'>✗ FAILED: " . htmlspecialchars($e->getMessage()) . "</p>";
    die();
}

// Step 6: Load DashboardTheme
echo "<p>Step 6: Loading DashboardTheme.php...</p>";
try {
    require_once __DIR__ . '/includes/DashboardTheme.php';
    echo "<p style='color: #0f0;'>✓ DashboardTheme.php loaded</p>";
} catch (Exception $e) {
    echo "<p style='color: #f00;'>✗ FAILED: " . htmlspecialchars($e->getMessage()) . "</p>";
    die();
}

// Step 7: Load AvatarHelper
echo "<p>Step 7: Loading AvatarHelper.php...</p>";
try {
    require_once __DIR__ . '/includes/AvatarHelper.php';
    echo "<p style='color: #0f0;'>✓ AvatarHelper.php loaded</p>";
} catch (Exception $e) {
    echo "<p style='color: #f00;'>✗ FAILED: " . htmlspecialchars($e->getMessage()) . "</p>";
    die();
}

// Step 8: Try to load actual dashboard
echo "<p>Step 8: Loading actual dashboard file...</p>";
echo "<p style='color: #ff0;'>Attempting to include views/dashboard/index.php...</p>";
flush(); // Force output before loading dashboard

try {
    require_once __DIR__ . '/views/dashboard/index.php';
    echo "<p style='color: #0f0;'>✓ Dashboard loaded successfully!</p>";
} catch (Throwable $e) {
    echo "<p style='color: #f00;'>✗ DASHBOARD CRASHED!</p>";
    echo "<p style='color: #f00;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p style='color: #f00;'>File: " . htmlspecialchars($e->getFile()) . "</p>";
    echo "<p style='color: #f00;'>Line: " . $e->getLine() . "</p>";
    echo "<pre style='color: #f00; background: #300; padding: 10px; overflow-x: auto;'>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

echo "</body></html>";
?>
