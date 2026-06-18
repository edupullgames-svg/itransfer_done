<?php
/**
 * Real-Time Error Monitor Dashboard
 * Admin-only page to view recent errors and system health
 */

// Initialize error display FIRST
require_once __DIR__ . '/includes/EnterpriseErrorDisplay.php';
EnterpriseErrorDisplay::init();

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/AdminLayout.php';

// Require admin access
$adminUser = requireAdminAccess();

// Read recent errors from log
$logFile = __DIR__ . '/logs/error_display.log';
$errors = [];

if (file_exists($logFile)) {
    $lines = array_slice(file($logFile), -100); // Last 100 errors
    foreach ($lines as $line) {
        $decoded = json_decode(trim($line), true);
        if ($decoded) {
            $errors[] = $decoded;
        }
    }
    $errors = array_reverse($errors);
}

// Get PHP error log
$phpErrorLog = __DIR__ . '/logs/php_errors.log';
$phpErrors = [];
if (file_exists($phpErrorLog)) {
    $phpErrors = array_slice(file($phpErrorLog), -50);
    $phpErrors = array_reverse($phpErrors);
}

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Error Monitor')
       ->setPageDescription('Real-time error tracking and diagnostics')
       ->setSidebarActive('system-health')
       ->addBreadcrumb('System Health', BASE_PATH . '/admin/system-health.php')
       ->addBreadcrumb('Error Monitor');

$layout->renderHeader();
$layout->renderNavigation();
?>

<div class="space-y-6">
    <!-- Stats -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="bg-white p-6 rounded-lg shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Total Errors (24h)</p>
                    <p class="text-2xl font-bold text-red-600"><?= count($errors) ?></p>
                </div>
                <i data-lucide="alert-triangle" class="w-10 h-10 text-red-600"></i>
            </div>
        </div>
        
        <div class="bg-white p-6 rounded-lg shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Fatal Errors</p>
                    <p class="text-2xl font-bold text-red-700">
                        <?= count(array_filter($errors, fn($e) => strpos($e['data']['type'] ?? '', 'FATAL') !== false)) ?>
                    </p>
                </div>
                <i data-lucide="x-circle" class="w-10 h-10 text-red-700"></i>
            </div>
        </div>
        
        <div class="bg-white p-6 rounded-lg shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Warnings</p>
                    <p class="text-2xl font-bold text-yellow-600">
                        <?= count(array_filter($errors, fn($e) => strpos($e['data']['type'] ?? '', 'WARNING') !== false)) ?>
                    </p>
                </div>
                <i data-lucide="alert-circle" class="w-10 h-10 text-yellow-600"></i>
            </div>
        </div>
        
        <div class="bg-white p-6 rounded-lg shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Log File Size</p>
                    <p class="text-2xl font-bold text-blue-600">
                        <?= file_exists($logFile) ? round(filesize($logFile) / 1024, 1) . ' KB' : '0 KB' ?>
                    </p>
                </div>
                <i data-lucide="hard-drive" class="w-10 h-10 text-blue-600"></i>
            </div>
        </div>
    </div>
    
    <!-- Actions -->
    <div class="bg-white p-6 rounded-lg shadow">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">Quick Actions</h2>
            <div class="flex gap-3">
                <button onclick="clearLogs()" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 flex items-center gap-2">
                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                    Clear Logs
                </button>
                <button onclick="downloadLogs()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center gap-2">
                    <i data-lucide="download" class="w-4 h-4"></i>
                    Download Logs
                </button>
                <button onclick="location.reload()" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 flex items-center gap-2">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    Refresh
                </button>
            </div>
        </div>
    </div>
    
    <!-- Recent Errors -->
    <div class="bg-white rounded-lg shadow">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">Recent Errors</h2>
            <p class="text-sm text-gray-500 mt-1">Last 100 errors from error_display.log</p>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Message</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Location</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">URL</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($errors)): ?>
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                            <i data-lucide="check-circle" class="w-12 h-12 mx-auto text-green-500 mb-2"></i>
                            <p class="font-semibold">No errors found!</p>
                            <p class="text-sm">Your system is running smoothly.</p>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($errors as $error): 
                            $data = $error['data'] ?? [];
                            $type = $data['type'] ?? 'UNKNOWN';
                            $isFatal = strpos($type, 'FATAL') !== false || strpos($type, 'ERROR') !== false;
                            $isWarning = strpos($type, 'WARNING') !== false;
                            $colorClass = $isFatal ? 'text-red-600' : ($isWarning ? 'text-yellow-600' : 'text-blue-600');
                        ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?= htmlspecialchars($error['timestamp'] ?? 'N/A') ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 py-1 text-xs font-semibold rounded-full <?= $isFatal ? 'bg-red-100 text-red-800' : ($isWarning ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800') ?>">
                                    <?= htmlspecialchars($type) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900 font-mono max-w-md truncate">
                                <?= htmlspecialchars($data['message'] ?? 'No message') ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500 font-mono">
                                <?= htmlspecialchars(basename($data['file'] ?? '')) ?>:<?= $data['line'] ?? '?' ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500 font-mono max-w-xs truncate">
                                <?= htmlspecialchars($data['url'] ?? 'N/A') ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- PHP Error Log -->
    <div class="bg-white rounded-lg shadow">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">PHP Error Log</h2>
            <p class="text-sm text-gray-500 mt-1">Last 50 entries from php_errors.log</p>
        </div>
        
        <div class="p-6">
            <div class="bg-gray-900 text-green-400 p-4 rounded-lg font-mono text-sm overflow-x-auto max-h-96 overflow-y-auto">
                <?php if (empty($phpErrors)): ?>
                    <p class="text-gray-500">No PHP errors logged</p>
                <?php else: ?>
                    <?php foreach ($phpErrors as $line): ?>
                        <div class="mb-1"><?= htmlspecialchars($line) ?></div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function clearLogs() {
    if (!confirm('Are you sure you want to clear all error logs?')) return;
    
    fetch('<?= BASE_PATH ?>/api/admin/clear-error-logs.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content
        }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('Logs cleared successfully!');
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    });
}

function downloadLogs() {
    window.location.href = '<?= BASE_PATH ?>/api/admin/export-error-logs.php';
}
</script>

<?php
$layout->renderFooter();
?>
