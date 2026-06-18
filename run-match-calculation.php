<?php
// TEMPORARY FILE - DELETE AFTER USE
// Access via: https://itransfernamibia.com/run-match-calculation.php

// Security check - remove this file after running
if (!isset($_GET['confirm']) || $_GET['confirm'] !== 'yes') {
    die('Add ?confirm=yes to the URL to run this script');
}

// Set execution time limit
set_time_limit(300); // 5 minutes
ini_set('memory_limit', '512M');

echo "<pre>";
echo "Starting match calculation...\n";
echo str_repeat("=", 50) . "\n\n";

// Include the calculation script
require_once __DIR__ . '/scripts/calculate-matches.php';

echo "\n" . str_repeat("=", 50) . "\n";
echo "Match calculation complete!\n";
echo "</pre>";

// Self-destruct reminder
echo "<p style='color: red; font-weight: bold;'>IMPORTANT: Delete this file (run-match-calculation.php) immediately for security!</p>";
?>
