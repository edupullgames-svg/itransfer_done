<?php
/**
 * Admin Analytics - Professional Dashboard
 * Uses new AdminLayout system
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Analytics Dashboard')
       ->setPageDescription('Real-time platform performance and user insights')
       ->setSidebarActive('analytics')
       ->addBreadcrumb('Analytics');

// Fetch analytics data
$stats = [
    'total_users' => 0,
    'new_users_today' => 0,
    'new_users_week' => 0,
    'new_users_month' => 0,
    'active_users' => 0,
    'total_transfers' => 0,
    'completed_transfers' => 0,
    'total_revenue' => 0
];

try {
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role NOT IN ('admin', 'super_admin')");
    $stats['total_users'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE DATE(created_at) = CURDATE() AND role NOT IN ('admin', 'super_admin')");
    $stats['new_users_today'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND role NOT IN ('admin', 'super_admin')");
    $stats['new_users_week'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND role NOT IN ('admin', 'super_admin')");
    $stats['new_users_month'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM transfer_requests");
    $stats['total_transfers'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM transfer_requests WHERE status = 'completed'");
    $stats['completed_transfers'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE status = 'approved'");
    $stats['total_revenue'] = $stmt->fetch()['total'] ?? 0;
} catch (Exception $e) {
    error_log("Analytics error: " . $e->getMessage());
}

// Get monthly user registrations for chart
$monthlyRegistrations = [];
try {
    $stmt = $pdo->query("
        SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count 
        FROM users 
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) 
        AND role NOT IN ('admin', 'super_admin')
        GROUP BY DATE_FORMAT(created_at, '%Y-%m') 
        ORDER BY month ASC
    ");
    $monthlyRegistrations = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Monthly registrations error: " . $e->getMessage());
}

// Get monthly revenue for chart
$monthlyRevenue = [];
try {
    $stmt = $pdo->query("
        SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COALESCE(SUM(amount), 0) as total 
        FROM payments 
        WHERE status = 'approved' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m') 
        ORDER BY month ASC
    ");
    $monthlyRevenue = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Monthly revenue error: " . $e->getMessage());
}

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-8">
    <!-- Key Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="users" class="w-6 h-6 text-blue-600"></i>
                </div>
                <span class="text-xs font-semibold text-green-600 bg-green-100 px-2 py-1 rounded-full">
                    +<?= number_format($stats['new_users_today']) ?> today
                </span>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Total Users</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['total_users']) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-emerald-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="trending-up" class="w-6 h-6 text-emerald-600"></i>
                </div>
                <span class="text-xs font-semibold text-blue-600 bg-blue-100 px-2 py-1 rounded-full">
                    This Week
                </span>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">New Registrations</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['new_users_week']) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="repeat" class="w-6 h-6 text-purple-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Total Transfers</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['total_transfers']) ?></p>
            <p class="text-xs text-gray-500 mt-2"><?= number_format($stats['completed_transfers']) ?> completed</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="wallet" class="w-6 h-6 text-green-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Total Revenue</p>
            <p class="text-3xl font-bold text-gray-900">N$ <?= number_format($stats['total_revenue'], 0) ?></p>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- User Registrations Chart -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">User Growth</h2>
                    <p class="text-sm text-gray-500">Monthly registrations</p>
                </div>
                <span class="text-xs text-gray-500 bg-gray-100 px-3 py-1 rounded-full">Last 6 Months</span>
            </div>
            <div class="h-64">
                <canvas id="userGrowthChart"></canvas>
            </div>
        </div>

        <!-- Revenue Chart -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Revenue Overview</h2>
                    <p class="text-sm text-gray-500">Monthly revenue trends</p>
                </div>
                <span class="text-xs text-gray-500 bg-gray-100 px-3 py-1 rounded-full">Last 6 Months</span>
            </div>
            <div class="h-64">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Date Range Analytics -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Custom Analytics</h2>
                <p class="text-sm text-gray-500">Filter by date range</p>
            </div>
        </div>
        
        <div class="flex flex-wrap gap-4 items-end mb-6">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Start Date</label>
                <input type="date" id="startDate" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent" value="<?= date('Y-m-d', strtotime('-30 days')) ?>">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">End Date</label>
                <input type="date" id="endDate" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent" value="<?= date('Y-m-d') ?>">
            </div>
            <button onclick="loadCustomAnalytics()" class="px-6 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2">
                <i data-lucide="refresh-cw" class="w-4 h-4"></i> Load Data
            </button>
        </div>

        <div id="customAnalyticsResults" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-gray-50 rounded-lg p-4 text-center">
                <p class="text-sm text-gray-600 mb-1">Users in Range</p>
                <p class="text-2xl font-bold text-gray-900" id="rangeUsers">-</p>
            </div>
            <div class="bg-gray-50 rounded-lg p-4 text-center">
                <p class="text-sm text-gray-600 mb-1">Transfers in Range</p>
                <p class="text-2xl font-bold text-gray-900" id="rangeTransfers">-</p>
            </div>
            <div class="bg-gray-50 rounded-lg p-4 text-center">
                <p class="text-sm text-gray-600 mb-1">Revenue in Range</p>
                <p class="text-2xl font-bold text-gray-900" id="rangeRevenue">-</p>
            </div>
            <div class="bg-gray-50 rounded-lg p-4 text-center">
                <p class="text-sm text-gray-600 mb-1">Payments in Range</p>
                <p class="text-2xl font-bold text-gray-900" id="rangePayments">-</p>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    // User Growth Chart
    const userGrowthCtx = document.getElementById('userGrowthChart').getContext('2d');
    new Chart(userGrowthCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode(array_column($monthlyRegistrations, 'month')) ?>,
            datasets: [{
                label: 'New Users',
                data: <?= json_encode(array_column($monthlyRegistrations, 'count')) ?>,
                borderColor: '#dc2626',
                backgroundColor: 'rgba(220, 38, 38, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    // Revenue Chart
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    new Chart(revenueCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($monthlyRevenue, 'month')) ?>,
            datasets: [{
                label: 'Revenue (N$)',
                data: <?= json_encode(array_column($monthlyRevenue, 'total')) ?>,
                backgroundColor: '#10b981',
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    async function loadCustomAnalytics(event) {
        const startDate = document.getElementById('startDate').value;
        const endDate = document.getElementById('endDate').value;
        
        const button = event.target;
        button.disabled = true;
        button.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Loading...';
        
        try {
            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), 30000);
            
            const response = await fetch(`<?= BASE_PATH ?>/api/analytics/dashboard.php?start_date=${startDate}&end_date=${endDate}`, {
                signal: controller.signal
            });
            
            clearTimeout(timeoutId);
            const result = await response.json();
            
            if (result.success && result.data) {
                document.getElementById('rangeUsers').textContent = result.data.users_in_range || 0;
                document.getElementById('rangeTransfers').textContent = result.data.transfers_in_range || 0;
                document.getElementById('rangeRevenue').textContent = 'N$ ' + (result.data.revenue_in_range || 0).toLocaleString();
                document.getElementById('rangePayments').textContent = result.data.payments_in_range || 0;
            } else {
                showToast('Failed to load analytics data', 'error');
            }
        } catch (error) {
            console.error('Failed to load analytics:', error);
            if (error.name === 'AbortError') {
                showToast('Request timeout - please try again', 'error');
            } else {
                showToast('Failed to load analytics data', 'error');
            }
        } finally {
            button.disabled = false;
            button.innerHTML = '<i data-lucide="refresh-cw" class="w-4 h-4"></i> Load Data';
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }
    }
</script>

<?php $layout->renderFooter(); ?>
