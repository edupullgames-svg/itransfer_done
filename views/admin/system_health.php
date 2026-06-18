<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

// Ensure admin access
if (!Auth::check() || Auth::user()['role'] !== 'admin') {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$pageTitle = "System Health";
$pageSubtitle = "Monitor server performance and error logs";

// Get DB Size
try {
    $stmt = $pdo->query("SELECT table_schema AS 'Database', SUM(data_length + index_length) / 1024 / 1024 AS 'Size (MB)' FROM information_schema.TABLES WHERE table_schema = '" . DB_NAME . "' GROUP BY table_schema");
    $dbSize = round($stmt->fetchColumn(1), 2);
} catch (Exception $e) {
    $dbSize = "Unknown";
}

// Get Error Log
$logFile = __DIR__ . '/../../debug_errors.log';
$errors = [];
if (file_exists($logFile)) {
    $lines = array_slice(file($logFile), -50); // Last 50 lines
    $errors = array_reverse($lines);
}

ob_start();
?>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <div class="flex items-center gap-4">
            <div class="p-3 bg-green-50 text-green-600 rounded-lg">
                <i data-lucide="database" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500">Database Size</p>
                <h3 class="text-2xl font-bold text-gray-900"><?= $dbSize ?> MB</h3>
            </div>
        </div>
    </div>
    
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <div class="flex items-center gap-4">
            <div class="p-3 bg-blue-50 text-blue-600 rounded-lg">
                <i data-lucide="server" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500">PHP Version</p>
                <h3 class="text-2xl font-bold text-gray-900"><?= phpversion() ?></h3>
            </div>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <div class="flex items-center gap-4">
            <div class="p-3 bg-purple-50 text-purple-600 rounded-lg">
                <i data-lucide="cpu" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500">Server OS</p>
                <h3 class="text-lg font-bold text-gray-900 truncate"><?= php_uname('s') ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-6 border-b border-gray-100 flex justify-between items-center">
        <h3 class="font-bold text-gray-900">Recent Error Logs</h3>
        <form method="post" action="<?= BASE_PATH ?>/api/admin/clear_logs.php">
            <button type="submit" class="text-sm text-red-600 hover:text-red-800 font-medium">Clear Logs</button>
        </form>
    </div>
    <div class="bg-gray-900 text-gray-300 p-4 font-mono text-xs h-96 overflow-y-auto">
        <?php if (empty($errors)): ?>
            <div class="text-gray-500 italic">No errors logged.</div>
        <?php else: ?>
            <?php foreach ($errors as $error): ?>
                <div class="mb-1 border-b border-gray-800 pb-1"><?= htmlspecialchars($error) ?></div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_new.php';
?>
