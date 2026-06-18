<?php
/**
 * Dashboard Diagnostic Tool
 * Access directly: https://www.itransfernamibia.com/views/dashboard-diagnostic.php
 * This will help identify what's breaking the dashboard
 */

// Force error display
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

$diagnosticResults = [];
$errorCount = 0;
$warningCount = 0;

// Helper function to test file loads
function testFileLoad($filepath, $label) {
    global $diagnosticResults, $errorCount, $warningCount;
    
    if (!file_exists($filepath)) {
        $diagnosticResults[] = [
            'type' => 'error',
            'label' => $label,
            'message' => "File not found: $filepath",
            'status' => 'missing'
        ];
        $errorCount++;
        return false;
    }
    
    try {
        ob_start();
        $result = include_once $filepath;
        $output = ob_get_clean();
        
        if ($result === false) {
            $diagnosticResults[] = [
                'type' => 'error',
                'label' => $label,
                'message' => "File failed to load: $filepath",
                'status' => 'failed'
            ];
            $errorCount++;
            return false;
        }
        
        $diagnosticResults[] = [
            'type' => 'success',
            'label' => $label,
            'message' => "Loaded successfully",
            'status' => 'ok',
            'output' => $output ? substr($output, 0, 200) : null
        ];
        return true;
        
    } catch (Exception $e) {
        $diagnosticResults[] = [
            'type' => 'error',
            'label' => $label,
            'message' => "Exception: " . $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'status' => 'exception'
        ];
        $errorCount++;
        return false;
    }
}

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Dashboard Diagnostic</title>";
echo "<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #0f172a; color: #e2e8f0; padding: 20px; }
    .container { max-width: 1200px; margin: 0 auto; }
    .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 12px; margin-bottom: 30px; box-shadow: 0 10px 40px rgba(102, 126, 234, 0.3); }
    .header h1 { color: white; font-size: 32px; margin-bottom: 10px; }
    .header p { color: rgba(255,255,255,0.9); font-size: 16px; }
    .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
    .stat-card { background: #1e293b; padding: 20px; border-radius: 8px; border-left: 4px solid; }
    .stat-card.success { border-color: #10b981; }
    .stat-card.error { border-color: #ef4444; }
    .stat-card.warning { border-color: #f59e0b; }
    .stat-label { font-size: 14px; color: #94a3b8; margin-bottom: 8px; }
    .stat-value { font-size: 32px; font-weight: bold; }
    .results { background: #1e293b; border-radius: 12px; padding: 30px; margin-bottom: 20px; }
    .result-item { background: #334155; padding: 20px; border-radius: 8px; margin-bottom: 15px; border-left: 4px solid; }
    .result-item.success { border-color: #10b981; }
    .result-item.error { border-color: #ef4444; }
    .result-item.warning { border-color: #f59e0b; }
    .result-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
    .result-label { font-weight: 600; font-size: 16px; color: #f1f5f9; }
    .result-status { padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
    .status-ok { background: #10b981; color: white; }
    .status-failed { background: #ef4444; color: white; }
    .status-missing { background: #f59e0b; color: white; }
    .result-message { color: #cbd5e1; margin-top: 8px; line-height: 1.6; }
    .result-details { background: #0f172a; padding: 12px; border-radius: 6px; margin-top: 10px; font-family: 'Courier New', monospace; font-size: 13px; color: #94a3b8; }
    .system-info { background: #1e293b; border-radius: 12px; padding: 30px; margin-top: 20px; }
    .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; }
    .info-item { background: #334155; padding: 15px; border-radius: 6px; }
    .info-label { color: #94a3b8; font-size: 13px; margin-bottom: 5px; }
    .info-value { color: #f1f5f9; font-weight: 600; word-break: break-all; }
</style></head><body>";

echo "<div class='container'>";
echo "<div class='header'>";
echo "<h1>Dashboard Diagnostic Tool</h1>";
echo "<p>Comprehensive error tracking and system analysis for /dashboard</p>";
echo "</div>";

// Step 1: Test config.php
echo "<h2 style='color: #f1f5f9; margin-bottom: 20px;'>Step 1: Testing Core Files</h2>";
testFileLoad(__DIR__ . '/../config.php', 'Configuration File (config.php)');

// Step 2: Test Auth.php
testFileLoad(__DIR__ . '/../includes/Auth.php', 'Authentication Class (Auth.php)');

// Step 3: Test PlanHelper.php
testFileLoad(__DIR__ . '/../includes/PlanHelper.php', 'Plan Helper Class (PlanHelper.php)');

// Step 4: Test Database Connection
try {
    if (defined('DB_HOST')) {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        $diagnosticResults[] = [
            'type' => 'success',
            'label' => 'Database Connection',
            'message' => 'Successfully connected to database: ' . DB_NAME,
            'status' => 'ok'
        ];
    }
} catch (Exception $e) {
    $diagnosticResults[] = [
        'type' => 'error',
        'label' => 'Database Connection',
        'message' => 'Failed: ' . $e->getMessage(),
        'status' => 'failed'
    ];
    $errorCount++;
}

// Step 5: Test Auth Check
try {
    if (class_exists('Auth')) {
        $isAuthenticated = Auth::check();
        $user = $isAuthenticated ? Auth::user() : null;
        
        if ($isAuthenticated && $user) {
            $diagnosticResults[] = [
                'type' => 'success',
                'label' => 'Authentication Status',
                'message' => "Logged in as: {$user['name']} (ID: {$user['id']}, Role: {$user['role']})",
                'status' => 'ok'
            ];
        } else {
            $diagnosticResults[] = [
                'type' => 'warning',
                'label' => 'Authentication Status',
                'message' => 'Not logged in - dashboard will redirect to login',
                'status' => 'warning'
            ];
            $warningCount++;
        }
    }
} catch (Exception $e) {
    $diagnosticResults[] = [
        'type' => 'error',
        'label' => 'Authentication Check',
        'message' => 'Error: ' . $e->getMessage(),
        'status' => 'failed'
    ];
    $errorCount++;
}

// Step 6: Test dashboard index.php
testFileLoad(__DIR__ . '/dashboard/index.php', 'Dashboard Index Page');

// Display Statistics
echo "<div class='stats'>";
echo "<div class='stat-card success'>";
echo "<div class='stat-label'>Successful Tests</div>";
echo "<div class='stat-value' style='color: #10b981;'>" . (count($diagnosticResults) - $errorCount - $warningCount) . "</div>";
echo "</div>";
echo "<div class='stat-card error'>";
echo "<div class='stat-label'>Errors Found</div>";
echo "<div class='stat-value' style='color: #ef4444;'>" . $errorCount . "</div>";
echo "</div>";
echo "<div class='stat-card warning'>";
echo "<div class='stat-label'>Warnings</div>";
echo "<div class='stat-value' style='color: #f59e0b;'>" . $warningCount . "</div>";
echo "</div>";
echo "</div>";

// Display Results
echo "<div class='results'>";
echo "<h2 style='color: #f1f5f9; margin-bottom: 20px;'>Diagnostic Results</h2>";

foreach ($diagnosticResults as $result) {
    $statusClass = '';
    switch($result['status']) {
        case 'ok': $statusClass = 'status-ok'; $statusText = 'OK'; break;
        case 'failed': $statusClass = 'status-failed'; $statusText = 'FAILED'; break;
        case 'missing': $statusClass = 'status-missing'; $statusText = 'MISSING'; break;
        case 'exception': $statusClass = 'status-failed'; $statusText = 'EXCEPTION'; break;
        case 'warning': $statusClass = 'status-missing'; $statusText = 'WARNING'; break;
        default: $statusClass = 'status-ok'; $statusText = $result['status'];
    }
    
    echo "<div class='result-item {$result['type']}'>";
    echo "<div class='result-header'>";
    echo "<div class='result-label'>{$result['label']}</div>";
    echo "<span class='result-status $statusClass'>$statusText</span>";
    echo "</div>";
    echo "<div class='result-message'>{$result['message']}</div>";
    
    if (isset($result['file'])) {
        echo "<div class='result-details'><strong>File:</strong> {$result['file']}<br><strong>Line:</strong> {$result['line']}</div>";
    }
    
    if (isset($result['output']) && $result['output']) {
        echo "<div class='result-details'><strong>Output:</strong> " . htmlspecialchars($result['output']) . "</div>";
    }
    
    echo "</div>";
}

echo "</div>";

// System Information
echo "<div class='system-info'>";
echo "<h2 style='color: #f1f5f9; margin-bottom: 20px;'>System Information</h2>";
echo "<div class='info-grid'>";

$systemInfo = [
    'PHP Version' => PHP_VERSION,
    'Server Software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
    'Document Root' => $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown',
    'Current Script' => __FILE__,
    'Memory Limit' => ini_get('memory_limit'),
    'Max Execution Time' => ini_get('max_execution_time') . 's',
    'Error Reporting' => error_reporting(),
    'Display Errors' => ini_get('display_errors') ? 'ON' : 'OFF',
    'Log Errors' => ini_get('log_errors') ? 'ON' : 'OFF',
    'Error Log Location' => ini_get('error_log') ?: 'Default',
    'Session Status' => session_status() === PHP_SESSION_ACTIVE ? 'Active' : 'Inactive',
    'Request URI' => $_SERVER['REQUEST_URI'] ?? 'Unknown'
];

foreach ($systemInfo as $label => $value) {
    echo "<div class='info-item'>";
    echo "<div class='info-label'>$label</div>";
    echo "<div class='info-value'>$value</div>";
    echo "</div>";
}

echo "</div>";
echo "</div>";

// Final Recommendations
echo "<div class='results' style='margin-top: 20px;'>";
echo "<h2 style='color: #f1f5f9; margin-bottom: 15px;'>Recommendations</h2>";

if ($errorCount > 0) {
    echo "<div class='result-item error'>";
    echo "<div class='result-label'>Critical Issues Found</div>";
    echo "<div class='result-message'>There are $errorCount error(s) preventing the dashboard from loading. Review the errors above and fix them in order.</div>";
    echo "</div>";
} else {
    echo "<div class='result-item success'>";
    echo "<div class='result-label'>All Systems Operational</div>";
    echo "<div class='result-message'>No critical errors found. If the dashboard is still blank, check your browser console for JavaScript errors or network issues.</div>";
    echo "</div>";
}

echo "</div>";

echo "<div style='text-align: center; margin-top: 30px; padding: 20px; color: #64748b;'>";
echo "<p>Dashboard Diagnostic Tool | iTransfer Namibia</p>";
echo "<p style='margin-top: 10px;'>Generated: " . date('Y-m-d H:i:s') . "</p>";
echo "</div>";

echo "</div></body></html>";
?>
