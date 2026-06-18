<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

// Require admin access
requireLogin();
requireAdminAccess();

// Test if we can run the script
$scriptPath = __DIR__ . '/../../scripts/calculate-matches.php';

if (!file_exists($scriptPath)) {
    echo json_encode([
        'error' => 'Script not found',
        'path' => $scriptPath,
        'checked' => __DIR__ . '/../../scripts/'
    ]);
    exit;
}

// Run the script with full error output
$command = "php -d display_errors=1 -d error_reporting=E_ALL " . escapeshellarg($scriptPath) . " 2>&1";
$output = shell_exec($command);

// Also check if script is executable
$perms = substr(sprintf('%o', fileperms($scriptPath)), -4);

echo json_encode([
    'success' => true,
    'script_path' => $scriptPath,
    'permissions' => $perms,
    'command' => $command,
    'output' => $output,
    'output_length' => strlen($output),
    'contains_error' => (stripos($output, 'error') !== false),
    'contains_fatal' => (stripos($output, 'fatal') !== false),
    'php_version' => PHP_VERSION,
    'can_exec' => function_exists('exec'),
    'can_shell_exec' => function_exists('shell_exec')
], JSON_PRETTY_PRINT);
