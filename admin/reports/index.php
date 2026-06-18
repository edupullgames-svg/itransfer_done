<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Reports & Analytics')
       ->setPageDescription('Comprehensive platform analytics and business intelligence')
       ->setSidebarActive('reports')
       ->addBreadcrumb('Reports');

// Date range filter
$dateFrom = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$reportType = $_GET['type'] ?? 'overview';

// Get dashboard statistics
$stats = [
    'total_users' => 0,
    'active_users' => 0,
    'total_payments' => 0,
    'total_payment_amount' => 0,
    'total_escrows' => 0,
    'total_escrow_amount' => 0,
    'total_transfers' => 0,
];

try {
    // Users
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role NOT IN ('admin', 'super_admin')");
    $stats['total_users'] = $stmt->fetch()['cnt'] ?? 0;

    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE status = 'active' AND role NOT IN ('admin', 'super_admin')");
    $stats['active_users'] = $stmt->fetch()['cnt'] ?? 0;

    // Payments
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM payments");
    $stats['total_payments'] = $stmt->fetch()['cnt'] ?? 0;

    $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE status = 'approved'");
    $stats['total_payment_amount'] = $stmt->fetch()['total'] ?? 0;

    // Escrows
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM escrow_offers");
    $stats['total_escrows'] = $stmt->fetch()['cnt'] ?? 0;

    $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total FROM escrow_offers WHERE status = 'completed'");
    $stats['total_escrow_amount'] = $stmt->fetch()['total'] ?? 0;

    // Transfers
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM transfer_requests");
    $stats['total_transfers'] = $stmt->fetch()['cnt'] ?? 0;
} catch (Exception $e) {
    error_log("Report stats error: " . $e->getMessage());
}

// Get trend data
$paymentTrend = [];
try {
    $stmt = $pdo->prepare("
        SELECT DATE(created_at) as date, COUNT(*) as count, SUM(amount) as amount
        FROM payments
        WHERE DATE(created_at) BETWEEN ? AND ?
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ");
    $stmt->execute([$dateFrom, $dateTo]);
    $paymentTrend = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Payment trend error: " . $e->getMessage());
}

// Get user registration trend
$userTrend = [];
try {
    $stmt = $pdo->prepare("
        SELECT DATE(created_at) as date, COUNT(*) as count
        FROM users
        WHERE DATE(created_at) BETWEEN ? AND ? AND role NOT IN ('admin', 'super_admin')
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ");
    $stmt->execute([$dateFrom, $dateTo]);
    $userTrend = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("User trend error: " . $e->getMessage());
}

// Get status breakdown
$paymentStatus = [];
try {
    $stmt = $pdo->query("
        SELECT status, COUNT(*) as count, SUM(amount) as total
        FROM payments
        GROUP BY status
    ");
    $paymentStatus = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Payment status error: " . $e->getMessage());
}

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Filter Section -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <form method="GET" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">From Date</label>
                    <input type="date" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">To Date</label>
                    <input type="date" name="date_to" value="<?= htmlspecialchars($dateTo) ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Report Type</label>
                    <select name="type" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="overview" <?= $reportType === 'overview' ? 'selected' : '' ?>>Overview</option>
                        <option value="payments" <?= $reportType === 'payments' ? 'selected' : '' ?>>Payments</option>
                        <option value="users" <?= $reportType === 'users' ? 'selected' : '' ?>>Users</option>
                        <option value="escrow" <?= $reportType === 'escrow' ? 'selected' : '' ?>>Escrow</option>
                        <option value="transfers" <?= $reportType === 'transfers' ? 'selected' : '' ?>>Transfers</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="search" class="w-4 h-4"></i> Generate
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Key Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="users" class="w-6 h-6 text-blue-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Total Users</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['total_users']) ?></p>
            <p class="text-xs text-green-600 mt-2"><?= number_format($stats['active_users']) ?> active</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-orange-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="credit-card" class="w-6 h-6 text-orange-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Total Payments Processed</p>
            <p class="text-3xl font-bold text-gray-900">N$ <?= number_format($stats['total_payment_amount'], 0) ?></p>
            <p class="text-xs text-gray-500 mt-2"><?= number_format($stats['total_payments']) ?> transactions</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="shield" class="w-6 h-6 text-purple-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Total Escrow Released</p>
            <p class="text-3xl font-bold text-gray-900">N$ <?= number_format($stats['total_escrow_amount'], 0) ?></p>
            <p class="text-xs text-gray-500 mt-2"><?= number_format($stats['total_escrows']) ?> completed</p>
        </div>
    </div>

    <!-- Charts Section -->
    <?php if ($reportType === 'overview' || $reportType === 'payments'): ?>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Payment Trend Chart -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Payment Processing Trend</h3>
            <div class="h-64 bg-gray-50 rounded-lg flex items-center justify-center">
                <div class="text-center">
                    <i data-lucide="bar-chart-3" class="w-12 h-12 text-gray-400 mx-auto mb-2"></i>
                    <p class="text-gray-500">Chart visualization coming soon</p>
                    <p class="text-xs text-gray-400 mt-1">Data points: <?= count($paymentTrend) ?></p>
                </div>
            </div>
            <div class="mt-4 space-y-2 max-h-40 overflow-y-auto">
                <?php foreach (array_slice($paymentTrend, -7) as $trend): ?>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-600"><?= date('M j', strtotime($trend['date'])) ?></span>
                    <span class="font-semibold text-gray-900">N$ <?= number_format($trend['amount'], 0) ?></span>
                    <span class="text-xs text-gray-500"><?= $trend['count'] ?> tx</span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Payment Status Breakdown -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Payment Status Breakdown</h3>
            <div class="space-y-4">
                <?php foreach ($paymentStatus as $status): ?>
                <div class="flex items-center justify-between">
                    <div class="flex-1">
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-semibold text-gray-900"><?= ucfirst($status['status']) ?></span>
                            <span class="text-sm text-gray-600"><?= $status['count'] ?> (N$ <?= number_format($status['total'], 0) ?>)</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div class="bg-red-600 h-2 rounded-full" style="width: <?= ($status['count'] / array_sum(array_column($paymentStatus, 'count'))) * 100 ?>%"></div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($reportType === 'overview' || $reportType === 'users'): ?>
    <!-- User Registration Trend -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-bold text-gray-900 mb-4">User Registration Trend</h3>
        <div class="h-64 bg-gray-50 rounded-lg flex items-center justify-center">
            <div class="text-center">
                <i data-lucide="trending-up" class="w-12 h-12 text-gray-400 mx-auto mb-2"></i>
                <p class="text-gray-500">Chart visualization coming soon</p>
                <p class="text-xs text-gray-400 mt-1">Data points: <?= count($userTrend) ?></p>
            </div>
        </div>
        <div class="mt-4 grid grid-cols-7 gap-2">
            <?php foreach (array_slice($userTrend, -7) as $trend): ?>
            <div class="text-center">
                <div class="bg-blue-100 rounded-lg p-3 mb-2">
                    <p class="font-bold text-blue-600"><?= $trend['count'] ?></p>
                </div>
                <p class="text-xs text-gray-500"><?= date('M j', strtotime($trend['date'])) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Export Section -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-bold text-gray-900 mb-4">Export Report</h3>
        <div class="flex gap-4">
            <button onclick="exportReport('pdf')" class="flex items-center gap-2 px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors">
                <i data-lucide="file-pdf" class="w-4 h-4"></i> Export as PDF
            </button>
            <button onclick="exportReport('csv')" class="flex items-center gap-2 px-4 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition-colors">
                <i data-lucide="file-spreadsheet" class="w-4 h-4"></i> Export as CSV
            </button>
            <button onclick="printReport()" class="flex items-center gap-2 px-4 py-2 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition-colors">
                <i data-lucide="printer" class="w-4 h-4"></i> Print Report
            </button>
        </div>
    </div>
</div>

<script>
    function exportReport(format) {
        const dateFrom = '<?= $dateFrom ?>';
        const dateTo = '<?= $dateTo ?>';
        const type = '<?= $reportType ?>';
        
        if (format === 'pdf') {
            window.open(`<?= BASE_PATH ?>/api/admin/reports/export.php?type=${type}&format=pdf&date_from=${dateFrom}&date_to=${dateTo}`, '_blank');
        } else if (format === 'csv') {
            window.open(`<?= BASE_PATH ?>/api/admin/reports/export.php?type=${type}&format=csv&date_from=${dateFrom}&date_to=${dateTo}`, '_blank');
        }
        showToast('Report generated successfully', 'success');
    }

    function printReport() {
        window.print();
    }
</script>

<?php $layout->renderFooter(); ?>
