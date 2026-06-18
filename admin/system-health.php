<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('System Health Monitor')
       ->setPageDescription('Monitor system performance and health metrics')
       ->setSidebarActive('settings')
       ->addBreadcrumb('System Health');

$health = [];

// Database health
try {
    $start = microtime(true);
    $pdo->query("SELECT 1");
    $health['database'] = [
        'status' => 'healthy',
        'response_time' => round((microtime(true) - $start) * 1000, 2) . 'ms'
    ];
} catch (Exception $e) {
    $health['database'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// Database size and stats
$stmt = $pdo->query("
    SELECT 
        table_name,
        table_rows,
        ROUND(((data_length + index_length) / 1024 / 1024), 2) AS size_mb
    FROM information_schema.TABLES 
    WHERE table_schema = DATABASE()
    ORDER BY (data_length + index_length) DESC
    LIMIT 10
");
$health['tables'] = $stmt->fetchAll();

// Recent errors
$stmt = $pdo->query("
    SELECT error_code, message, COUNT(*) as count 
    FROM error_logs 
    WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
    GROUP BY error_code, message
    ORDER BY count DESC
    LIMIT 5
");
$health['recent_errors'] = $stmt->fetchAll();

// User activity (last 7 days)
$stmt = $pdo->query("
    SELECT 
        DATE(created_at) as date,
        COUNT(*) as activity_count
    FROM activity_logs
    WHERE created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date ASC
");
$health['activity'] = $stmt->fetchAll();

// System metrics
$health['metrics'] = [
    'total_users' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'active_users_24h' => $pdo->query("SELECT COUNT(DISTINCT user_id) FROM activity_logs WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)")->fetchColumn(),
    'pending_approvals' => $pdo->query("SELECT COUNT(*) FROM users WHERE approval_status = 'pending'")->fetchColumn(),
    'pending_payments' => $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn(),
    'total_transfers' => $pdo->query("SELECT COUNT(*) FROM transfer_requests")->fetchColumn(),
];

// Server info
$health['server'] = [
    'php_version' => PHP_VERSION,
    'memory_limit' => ini_get('memory_limit'),
    'upload_max' => ini_get('upload_max_filesize'),
    'post_max' => ini_get('post_max_size'),
    'max_execution' => ini_get('max_execution_time'),
];

// Disk space (if accessible)
$health['disk'] = [];
if (function_exists('disk_free_space') && function_exists('disk_total_space')) {
    $free = disk_free_space('/');
    $total = disk_total_space('/');
    $used = $total - $free;
    $health['disk'] = [
        'total' => round($total / 1024 / 1024 / 1024, 2) . ' GB',
        'used' => round($used / 1024 / 1024 / 1024, 2) . ' GB',
        'free' => round($free / 1024 / 1024 / 1024, 2) . ' GB',
        'percent' => round(($used / $total) * 100, 1)
    ];
}

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Status Overview -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Database Status -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-semibold text-gray-600">Database</h3>
                <div class="w-3 h-3 rounded-full <?= $health['database']['status'] === 'healthy' ? 'bg-green-500' : 'bg-red-500' ?>"></div>
            </div>
            <p class="text-2xl font-bold text-gray-900"><?= ucfirst($health['database']['status']) ?></p>
            <p class="text-sm text-gray-500 mt-1"><?= $health['database']['response_time'] ?? '' ?> response</p>
        </div>

        <!-- Total Users -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-semibold text-gray-600">Total Users</h3>
                <i data-lucide="users" class="w-5 h-5 text-blue-500"></i>
            </div>
            <p class="text-2xl font-bold text-gray-900"><?= number_format($health['metrics']['total_users']) ?></p>
            <p class="text-sm text-gray-500 mt-1"><?= number_format($health['metrics']['active_users_24h']) ?> active today</p>
        </div>

        <!-- Pending Items -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-semibold text-gray-600">Pending Reviews</h3>
                <i data-lucide="clock" class="w-5 h-5 text-yellow-500"></i>
            </div>
            <p class="text-2xl font-bold text-gray-900"><?= number_format($health['metrics']['pending_approvals'] + $health['metrics']['pending_payments']) ?></p>
            <p class="text-sm text-gray-500 mt-1"><?= $health['metrics']['pending_approvals'] ?> users, <?= $health['metrics']['pending_payments'] ?> payments</p>
        </div>

        <!-- Total Transfers -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-semibold text-gray-600">Transfers</h3>
                <i data-lucide="arrow-right-left" class="w-5 h-5 text-purple-500"></i>
            </div>
            <p class="text-2xl font-bold text-gray-900"><?= number_format($health['metrics']['total_transfers']) ?></p>
            <p class="text-sm text-gray-500 mt-1">All time</p>
        </div>
    </div>

    <!-- Activity Chart -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-6">User Activity (Last 7 Days)</h3>
        <div class="h-64">
            <canvas id="activityChart"></canvas>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Database Tables -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Largest Database Tables</h3>
            <div class="space-y-3">
                <?php foreach ($health['tables'] as $table): ?>
                <div class="flex items-center justify-between py-2 border-b border-gray-100 last:border-0">
                    <span class="text-sm font-medium text-gray-700"><?= htmlspecialchars($table['table_name']) ?></span>
                    <div class="text-right">
                        <span class="text-sm font-semibold text-gray-900"><?= number_format($table['table_rows']) ?> rows</span>
                        <span class="text-xs text-gray-500 ml-2"><?= $table['size_mb'] ?> MB</span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Recent Errors -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Recent Errors (24h)</h3>
            <?php if (empty($health['recent_errors'])): ?>
            <div class="text-center py-8">
                <i data-lucide="check-circle" class="w-12 h-12 text-green-500 mx-auto mb-2"></i>
                <p class="text-gray-500">No errors in the last 24 hours</p>
            </div>
            <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($health['recent_errors'] as $error): ?>
                <div class="p-3 bg-red-50 rounded-lg">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <span class="inline-block px-2 py-1 bg-red-100 text-red-800 text-xs font-semibold rounded mb-1">
                                <?= htmlspecialchars($error['error_code']) ?>
                            </span>
                            <p class="text-sm text-gray-700"><?= htmlspecialchars($error['message']) ?></p>
                        </div>
                        <span class="text-sm font-bold text-red-600 ml-2"><?= $error['count'] ?>x</span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Server Information -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Server Information</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <h4 class="text-sm font-semibold text-gray-600 mb-3">PHP Configuration</h4>
                <dl class="space-y-2">
                    <div class="flex justify-between text-sm">
                        <dt class="text-gray-600">PHP Version:</dt>
                        <dd class="font-semibold text-gray-900"><?= $health['server']['php_version'] ?></dd>
                    </div>
                    <div class="flex justify-between text-sm">
                        <dt class="text-gray-600">Memory Limit:</dt>
                        <dd class="font-semibold text-gray-900"><?= $health['server']['memory_limit'] ?></dd>
                    </div>
                    <div class="flex justify-between text-sm">
                        <dt class="text-gray-600">Max Execution:</dt>
                        <dd class="font-semibold text-gray-900"><?= $health['server']['max_execution'] ?>s</dd>
                    </div>
                </dl>
            </div>
            
            <div>
                <h4 class="text-sm font-semibold text-gray-600 mb-3">Upload Limits</h4>
                <dl class="space-y-2">
                    <div class="flex justify-between text-sm">
                        <dt class="text-gray-600">Upload Max:</dt>
                        <dd class="font-semibold text-gray-900"><?= $health['server']['upload_max'] ?></dd>
                    </div>
                    <div class="flex justify-between text-sm">
                        <dt class="text-gray-600">Post Max:</dt>
                        <dd class="font-semibold text-gray-900"><?= $health['server']['post_max'] ?></dd>
                    </div>
                </dl>
            </div>

            <?php if (!empty($health['disk'])): ?>
            <div>
                <h4 class="text-sm font-semibold text-gray-600 mb-3">Disk Usage</h4>
                <dl class="space-y-2">
                    <div class="flex justify-between text-sm">
                        <dt class="text-gray-600">Total:</dt>
                        <dd class="font-semibold text-gray-900"><?= $health['disk']['total'] ?></dd>
                    </div>
                    <div class="flex justify-between text-sm">
                        <dt class="text-gray-600">Used:</dt>
                        <dd class="font-semibold text-gray-900"><?= $health['disk']['used'] ?></dd>
                    </div>
                    <div class="flex justify-between text-sm">
                        <dt class="text-gray-600">Usage:</dt>
                        <dd class="font-semibold <?= $health['disk']['percent'] > 80 ? 'text-red-600' : 'text-gray-900' ?>">
                            <?= $health['disk']['percent'] ?>%
                        </dd>
                    </div>
                </dl>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const activityData = <?= json_encode($health['activity']) ?>;
const labels = activityData.map(d => d.date);
const data = activityData.map(d => parseInt(d.activity_count));

const ctx = document.getElementById('activityChart');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: labels,
        datasets: [{
            label: 'User Activity',
            data: data,
            borderColor: 'rgb(59, 130, 246)',
            backgroundColor: 'rgba(59, 130, 246, 0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }
        }
    }
});
</script>

<?php $layout->renderFooter(); ?>
