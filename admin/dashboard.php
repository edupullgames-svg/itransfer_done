<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';
require_once __DIR__ . '/../includes/ActivityLogger.php';

requireLogin();
$adminUser = requireAdminAccess();

$isAccountManager = Auth::isAccountManager();
$canAccessFinancials = Auth::canAccessFinancials();
$isSuperAdmin = ($adminUser['role'] === 'super_admin');

if ($isAccountManager) {
    header('Location: /admin/account-manager.php');
    exit;
}
// </CHANGE>

if ($isAccountManager) {
    error_log("[ACCOUNT_MANAGER_DEBUG] User ID: " . $adminUser['id'] . " | Role: " . $adminUser['role'] . " | Financial Access: " . ($canAccessFinancials ? 'YES' : 'NO'));
}
?>

<?php $layout = new AdminLayout($pdo, $adminUser); ?>
<?php $layout->setPageTitle('Dashboard')
       ->setPageDescription('Overview of platform activity and statistics')
       ->setSidebarActive('dashboard')
       ->addBreadcrumb('Dashboard');

$stats = [
    'total_users' => 0,
    'pending_users' => 0,
    'active_transfers' => 0,
    'pending_payments' => 0,
    'escrow_balance' => 0,
    'active_escrows' => 0,
    'users_growth' => 0,
    'transfers_growth' => 0,
    'payments_growth' => 0,
    'revenue' => 0,
    'premium_users' => 0,
    'standard_users' => 0,
    'free_users' => 0,
    'completed_transfers' => 0,
    'active_matches' => 0
];

try {
    $pdo->setAttribute(PDO::ATTR_TIMEOUT, 5);
    
    $stmt = $pdo->query("
        SELECT 
            (SELECT COUNT(*) FROM users WHERE role NOT IN ('admin', 'super_admin')) as total_users,
            (SELECT COUNT(*) FROM users WHERE approval_status = 'pending') as pending_users,
            (SELECT COUNT(*) FROM transfer_requests WHERE status IN ('open', 'active', 'pending')) as active_transfers,
            (SELECT COUNT(*) FROM transfer_requests WHERE status = 'completed') as completed_transfers,
            (SELECT COUNT(*) FROM payments WHERE status = 'pending') as pending_payments,
            (SELECT COALESCE(SUM(amount), 0) FROM escrow_offers WHERE status IN ('payment_confirmed', 'payment_verified', 'documents_pending')) as escrow_balance,
            (SELECT COUNT(*) FROM escrow_offers WHERE status IN ('pending', 'awaiting_payment', 'payment_confirmed')) as active_escrows,
            (SELECT COUNT(*) FROM match_scores WHERE match_status IN ('potential', 'connected')) as active_matches,
            (SELECT COUNT(*) FROM users WHERE role NOT IN ('admin', 'super_admin') AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as users_this_week,
            (SELECT COUNT(*) FROM users WHERE role NOT IN ('admin', 'super_admin') AND created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY) AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)) as users_last_week,
            (SELECT COUNT(*) FROM transfer_requests WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as transfers_this_week,
            (SELECT COUNT(*) FROM transfer_requests WHERE created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY) AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)) as transfers_last_week,
            (SELECT COUNT(*) FROM payments WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as payments_this_week,
            (SELECT COUNT(*) FROM payments WHERE created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY) AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)) as payments_last_week,
            (SELECT COUNT(*) FROM users WHERE subscription_plan = 'premium' AND role NOT IN ('admin', 'super_admin')) as premium_users,
            (SELECT COUNT(*) FROM users WHERE subscription_plan = 'standard' AND role NOT IN ('admin', 'super_admin')) as standard_users,
            (SELECT COUNT(*) FROM users WHERE (subscription_plan = 'free' OR subscription_plan IS NULL) AND role NOT IN ('admin', 'super_admin')) as free_users,
            (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'approved') as total_revenue
    ");
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($result) {
        $stats = array_merge($stats, [
            'total_users' => (int)$result['total_users'],
            'pending_users' => (int)$result['pending_users'],
            'active_transfers' => (int)$result['active_transfers'],
            'completed_transfers' => (int)$result['completed_transfers'],
            'pending_payments' => (int)$result['pending_payments'],
            'escrow_balance' => (float)$result['escrow_balance'],
            'active_escrows' => (int)$result['active_escrows'],
            'active_matches' => (int)$result['active_matches'],
            'premium_users' => (int)$result['premium_users'],
            'standard_users' => (int)$result['standard_users'],
            'free_users' => (int)$result['free_users'],
            'revenue' => (float)$result['total_revenue']
        ]);
        
        // Calculate growth percentages
        $usersThisWeek = (int)$result['users_this_week'];
        $usersLastWeek = (int)$result['users_last_week'];
        $stats['users_growth'] = $usersLastWeek > 0 ? round((($usersThisWeek - $usersLastWeek) / $usersLastWeek) * 100, 1) : ($usersThisWeek > 0 ? 100 : 0);
        
        $transfersThisWeek = (int)$result['transfers_this_week'];
        $transfersLastWeek = (int)$result['transfers_last_week'];
        $stats['transfers_growth'] = $transfersLastWeek > 0 ? round((($transfersThisWeek - $transfersLastWeek) / $transfersLastWeek) * 100, 1) : ($transfersThisWeek > 0 ? 100 : 0);
        
        $paymentsThisWeek = (int)$result['payments_this_week'];
        $paymentsLastWeek = (int)$result['payments_last_week'];
        $stats['payments_growth'] = $paymentsLastWeek > 0 ? round((($paymentsThisWeek - $paymentsLastWeek) / $paymentsLastWeek) * 100, 1) : ($paymentsThisWeek > 0 ? 100 : 0);
    }
/* Enhanced error handling with user-friendly message */
} catch (PDOException $e) {
    error_log("Dashboard stats error: " . $e->getMessage());
    $stats['error'] = "Unable to load some dashboard statistics. Data shown may be incomplete.";
}
/* </CHANGE> */

$chartData = [
    'users_30days' => [],
    'transfers_30days' => [],
    'revenue_30days' => [],
    'status_distribution' => [],
    'subscription_distribution' => []
];

try {
    // Last 30 days user signups
    $stmt = $pdo->query("
        SELECT DATE(created_at) as date, COUNT(*) as count 
        FROM users 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
        AND role NOT IN ('admin', 'super_admin')
        GROUP BY DATE(created_at) 
        ORDER BY date ASC
    ");
    $chartData['users_30days'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Last 30 days transfers
    $stmt = $pdo->query("
        SELECT DATE(created_at) as date, COUNT(*) as count 
        FROM transfer_requests 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at) 
        ORDER BY date ASC
    ");
    $chartData['transfers_30days'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Last 30 days revenue
    $stmt = $pdo->query("
        SELECT DATE(created_at) as date, COALESCE(SUM(amount), 0) as total 
        FROM payments 
        WHERE status = 'approved' 
        AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at) 
        ORDER BY date ASC
    ");
    $chartData['revenue_30days'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Transfer status distribution
    $stmt = $pdo->query("
        SELECT status, COUNT(*) as count 
        FROM transfer_requests 
        GROUP BY status
    ");
    $chartData['status_distribution'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Subscription distribution
    $chartData['subscription_distribution'] = [
        ['plan' => 'Free', 'count' => $stats['free_users']],
        ['plan' => 'Standard', 'count' => $stats['standard_users']],
        ['plan' => 'Premium', 'count' => $stats['premium_users']]
    ];
} catch (Exception $e) {
    error_log("Chart data error: " . $e->getMessage());
}

$recentActivity = [];
try {
    $stmt = $pdo->query("
        (SELECT 'user' as type, u.id, u.name, u.created_at, u.approval_status as status, u.email as details FROM users u WHERE role NOT IN ('admin', 'super_admin') ORDER BY created_at DESC LIMIT 4)
        UNION ALL
        (SELECT 'transfer' as type, tr.id, CONCAT('Transfer Request #', tr.id) as name, tr.created_at, tr.status, u.name as details FROM transfer_requests tr JOIN users u ON tr.user_id = u.id ORDER BY tr.created_at DESC LIMIT 4)
        UNION ALL
        (SELECT 'payment' as type, p.id, CONCAT('Payment #', p.id) as name, p.created_at, p.status, CONCAT('N$ ', FORMAT(p.amount, 2)) as details FROM payments p ORDER BY p.created_at DESC LIMIT 4)
        ORDER BY created_at DESC LIMIT 10
    ");
    $recentActivity = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Activity feed error: " . $e->getMessage());
}

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<!-- Enterprise-Level Dashboard with Advanced Analytics and Modern Design -->
<div class="space-y-6">
    <!-- Welcome Hero Banner -->
    <div class="relative bg-gradient-to-br from-red-600 via-red-700 to-red-800 rounded-2xl shadow-xl overflow-hidden">
        <div class="absolute inset-0 bg-black/10"></div>
        <div class="absolute top-0 right-0 w-96 h-96 bg-white/5 rounded-full blur-3xl -mr-48 -mt-48"></div>
        <div class="absolute bottom-0 left-0 w-72 h-72 bg-white/5 rounded-full blur-3xl -ml-36 -mb-36"></div>
        
        <div class="relative z-10 p-8">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                <div>
                    <h1 class="text-3xl lg:text-4xl font-bold text-white mb-2">Welcome back, <?= htmlspecialchars($adminUser['name']) ?></h1>
                    <p class="text-red-100 text-lg">Here's your platform performance at a glance</p>
                    <div class="mt-4 flex flex-wrap items-center gap-4">
                        <button onclick="refreshDashboard()" class="px-4 py-2 bg-white/20 hover:bg-white/30 backdrop-blur-sm text-white rounded-lg font-semibold transition-all flex items-center gap-2 border border-white/30">
                            <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                            Refresh Data
                        </button>
                        <span class="text-red-100 text-sm">
                            <i data-lucide="clock" class="w-4 h-4 inline"></i> 
                            Last updated: <span id="last-update-time"><?= date('H:i') ?></span>
                        </span>
                    </div>
                </div>
                
                <div class="hidden xl:grid grid-cols-3 gap-6 bg-white/10 backdrop-blur-sm rounded-xl p-6 border border-white/20">
                    <div class="text-center">
                        <div class="text-3xl font-bold text-white"><?= number_format($stats['total_users']) ?></div>
                        <div class="text-sm text-red-100 font-medium mt-1">Total Users</div>
                    </div>
                    <div class="border-l border-white/20 pl-6 text-center">
                        <div class="text-3xl font-bold text-white">N$ <?= number_format($stats['revenue'], 0) ?></div>
                        <div class="text-sm text-red-100 font-medium mt-1">Revenue</div>
                    </div>
                    <div class="border-l border-white/20 pl-6 text-center">
                        <div class="text-3xl font-bold text-white"><?= number_format($stats['active_transfers']) ?></div>
                        <div class="text-sm text-red-100 font-medium mt-1">Active Transfers</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modern KPI Cards Grid with Animations -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
        <!-- Total Users Card -->
        <div class="group bg-white rounded-xl shadow-sm hover:shadow-xl border border-gray-100 p-6 transition-all duration-300 cursor-pointer" onclick="window.location.href='<?= BASE_PATH ?>/admin/users.php'">
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform duration-300">
                    <i data-lucide="users" class="w-7 h-7 text-white"></i>
                </div>
                <?php if ($stats['users_growth'] != 0): ?>
                <div class="flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold <?= $stats['users_growth'] > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-red-50 text-red-700 border border-red-200' ?>">
                    <i data-lucide="<?= $stats['users_growth'] > 0 ? 'trending-up' : 'trending-down' ?>" class="w-3 h-3"></i>
                    <?= abs($stats['users_growth']) ?>%
                </div>
                <?php endif; ?>
            </div>
            <p class="text-sm text-gray-500 font-semibold mb-1.5">Total Users</p>
            <p class="text-4xl font-bold text-gray-900 mb-3" data-stat="total_users"><?= number_format($stats['total_users']) ?></p>
            <div class="flex items-center gap-2 text-xs text-gray-500">
                <div class="flex-1 h-1.5 bg-gray-100 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-blue-500 to-blue-600 rounded-full transition-all duration-500" style="width: <?= min(100, ($stats['total_users'] / max($stats['total_users'], 100)) * 100) ?>%"></div>
                </div>
                <span class="font-medium">WoW</span>
            </div>
        </div>

        <!-- Pending Approvals Card -->
        <div class="group bg-white rounded-xl shadow-sm hover:shadow-xl border border-gray-100 p-6 transition-all duration-300 cursor-pointer" onclick="window.location.href='<?= BASE_PATH ?>/admin/users/pending.php'">
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 bg-gradient-to-br from-amber-500 to-amber-600 rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform duration-300">
                    <i data-lucide="user-check" class="w-7 h-7 text-white"></i>
                </div>
                <?php if ($stats['pending_users'] > 0): ?>
                <div class="relative">
                    <span class="flex h-10 w-10">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-10 w-10 bg-red-500 items-center justify-center text-white text-sm font-bold shadow-lg">
                            <?= min($stats['pending_users'], 99) ?>
                        </span>
                    </span>
                </div>
                <?php endif; ?>
            </div>
            <p class="text-sm text-gray-500 font-semibold mb-1.5">Pending Approval</p>
            <p class="text-4xl font-bold text-gray-900 mb-3" data-stat="pending_users"><?= number_format($stats['pending_users']) ?></p>
            <div class="text-xs font-bold text-amber-600 flex items-center gap-1.5">
                <i data-lucide="clock" class="w-3.5 h-3.5"></i> 
                <span>Requires attention</span>
            </div>
        </div>

        <!-- Active Transfers Card -->
        <div class="group bg-white rounded-xl shadow-sm hover:shadow-xl border border-gray-100 p-6 transition-all duration-300 cursor-pointer" onclick="window.location.href='<?= BASE_PATH ?>/admin/transfers.php'">
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform duration-300">
                    <i data-lucide="repeat" class="w-7 h-7 text-white"></i>
                </div>
                <?php if ($stats['transfers_growth'] != 0): ?>
                <div class="flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold <?= $stats['transfers_growth'] > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-red-50 text-red-700 border border-red-200' ?>">
                    <i data-lucide="<?= $stats['transfers_growth'] > 0 ? 'trending-up' : 'trending-down' ?>" class="w-3 h-3"></i>
                    <?= abs($stats['transfers_growth']) ?>%
                </div>
                <?php endif; ?>
            </div>
            <p class="text-sm text-gray-500 font-semibold mb-1.5">Active Transfers</p>
            <p class="text-4xl font-bold text-gray-900 mb-3"><?= number_format($stats['active_transfers']) ?></p>
            <div class="text-xs font-bold text-emerald-600 flex items-center gap-1.5">
                <i data-lucide="activity" class="w-3.5 h-3.5"></i>
                <span>In progress</span>
            </div>
        </div>

        <!-- Pending Payments Card -->
        <?php if ($canAccessFinancials): ?>
        <div class="group bg-white rounded-xl shadow-sm hover:shadow-xl border border-gray-100 p-6 transition-all duration-300 cursor-pointer" onclick="window.location.href='<?= BASE_PATH ?>/admin/payments.php'">
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 bg-gradient-to-br from-orange-500 to-orange-600 rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform duration-300">
                    <i data-lucide="credit-card" class="w-7 h-7 text-white"></i>
                </div>
                <?php if ($stats['payments_growth'] != 0): ?>
                <div class="flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold <?= $stats['payments_growth'] > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-red-50 text-red-700 border border-red-200' ?>">
                    <i data-lucide="<?= $stats['payments_growth'] > 0 ? 'trending-up' : 'trending-down' ?>" class="w-3 h-3"></i>
                    <?= abs($stats['payments_growth']) ?>%
                </div>
                <?php endif; ?>
            </div>
            <p class="text-sm text-gray-500 font-semibold mb-1.5">Pending Payments</p>
            <p class="text-4xl font-bold text-gray-900 mb-3" data-stat="pending_payments"><?= number_format($stats['pending_payments']) ?></p>
            <div class="text-xs font-bold text-orange-600 flex items-center gap-1.5">
                <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                <span>Needs review</span>
            </div>
        </div>
        <?php endif; ?>

        <!-- Active Escrows Card -->
        <?php if ($canAccessFinancials): ?>
        <div class="group bg-white rounded-xl shadow-sm hover:shadow-xl border border-gray-100 p-6 transition-all duration-300 cursor-pointer" onclick="window.location.href='<?= BASE_PATH ?>/admin/escrow/index.php'">
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform duration-300">
                    <i data-lucide="shield" class="w-7 h-7 text-white"></i>
                </div>
            </div>
            <p class="text-sm text-gray-500 font-semibold mb-1.5">Active Escrows</p>
            <p class="text-4xl font-bold text-gray-900 mb-3"><?= number_format($stats['active_escrows']) ?></p>
            <div class="text-xs font-bold text-indigo-600 flex items-center gap-1.5">
                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                <span>Secure transactions</span>
            </div>
        </div>
        <?php endif; ?>

        <!-- Escrow Balance Card -->
        <?php if ($canAccessFinancials): ?>
        <div class="group bg-white rounded-xl shadow-sm hover:shadow-xl border border-gray-100 p-6 transition-all duration-300 cursor-pointer" onclick="window.location.href='<?= BASE_PATH ?>/admin/escrow/index.php'">
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 bg-gradient-to-br from-green-500 to-green-600 rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform duration-300">
                    <i data-lucide="wallet" class="w-7 h-7 text-white"></i>
                </div>
            </div>
            <p class="text-sm text-gray-500 font-semibold mb-1.5">Escrow Balance</p>
            <p class="text-4xl font-bold text-gray-900 mb-3">N$ <?= number_format($stats['escrow_balance'], 0) ?></p>
            <div class="text-xs font-bold text-green-600 flex items-center gap-1.5">
                <i data-lucide="trending-up" class="w-3.5 h-3.5"></i>
                <span>Total holdings</span>
            </div>
        </div>
        <?php endif; ?>

        <!-- Active Matches Card -->
        <div class="group bg-white rounded-xl shadow-sm hover:shadow-xl border border-gray-100 p-6 transition-all duration-300 cursor-pointer" onclick="window.location.href='<?= BASE_PATH ?>/admin/matches.php'">
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 bg-gradient-to-br from-pink-500 to-pink-600 rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform duration-300">
                    <i data-lucide="heart" class="w-7 h-7 text-white"></i>
                </div>
            </div>
            <p class="text-sm text-gray-500 font-semibold mb-1.5">Active Matches</p>
            <p class="text-4xl font-bold text-gray-900 mb-3"><?= number_format($stats['active_matches']) ?></p>
            <div class="text-xs font-bold text-pink-600 flex items-center gap-1.5">
                <i data-lucide="users" class="w-3.5 h-3.5"></i>
                <span>Connected users</span>
            </div>
        </div>

        <!-- Completed Transfers Card -->
        <div class="group bg-white rounded-xl shadow-sm hover:shadow-xl border border-gray-100 p-6 transition-all duration-300">
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 bg-gradient-to-br from-teal-500 to-teal-600 rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform duration-300">
                    <i data-lucide="check-circle" class="w-7 h-7 text-white"></i>
                </div>
            </div>
            <p class="text-sm text-gray-500 font-semibold mb-1.5">Completed</p>
            <p class="text-4xl font-bold text-gray-900 mb-3"><?= number_format($stats['completed_transfers']) ?></p>
            <div class="text-xs font-bold text-teal-600 flex items-center gap-1.5">
                <i data-lucide="check" class="w-3.5 h-3.5"></i>
                <span>Successful</span>
            </div>
        </div>
    </div>

    <!-- Advanced Analytics Charts Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-6">
        <!-- User Growth Trend -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 xl:col-span-2">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">User Growth Trend</h3>
                    <p class="text-sm text-gray-500 mt-0.5">Last 30 days registration activity</p>
                </div>
                <div class="flex items-center gap-2">
                    <select id="userChartPeriod" onchange="updateUserChart()" class="px-3 py-1.5 text-xs font-semibold border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="30">30 Days</option>
                        <option value="7">7 Days</option>
                    </select>
                    <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center">
                        <i data-lucide="users" class="w-5 h-5 text-blue-600"></i>
                    </div>
                </div>
            </div>
            <div class="relative">
                <canvas id="usersChart" class="w-full" style="height: 250px;"></canvas>
            </div>
        </div>

        <!-- Subscription Distribution -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Subscriptions</h3>
                    <p class="text-sm text-gray-500 mt-0.5">Plan distribution</p>
                </div>
                <div class="w-10 h-10 bg-orange-50 rounded-lg flex items-center justify-center">
                    <i data-lucide="pie-chart" class="w-5 h-5 text-orange-600"></i>
                </div>
            </div>
            <div class="relative">
                <canvas id="subscriptionChart" style="height: 250px;"></canvas>
            </div>
            <div class="mt-6 space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-3 h-3 rounded-full bg-gray-400"></div>
                        <span class="text-sm font-medium text-gray-700">Free</span>
                    </div>
                    <span class="text-sm font-bold text-gray-900"><?= number_format($stats['free_users']) ?></span>
                </div>
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-3 h-3 rounded-full bg-blue-500"></div>
                        <span class="text-sm font-medium text-gray-700">Standard</span>
                    </div>
                    <span class="text-sm font-bold text-gray-900"><?= number_format($stats['standard_users']) ?></span>
                </div>
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-3 h-3 rounded-full bg-amber-500"></div>
                        <span class="text-sm font-medium text-gray-700">Premium</span>
                    </div>
                    <span class="text-sm font-bold text-gray-900"><?= number_format($stats['premium_users']) ?></span>
                </div>
            </div>
        </div>

        <!-- Transfer Activity Chart -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Transfer Activity</h3>
                    <p class="text-sm text-gray-500 mt-0.5">Daily transfer requests</p>
                </div>
                <div class="w-10 h-10 bg-emerald-50 rounded-lg flex items-center justify-center">
                    <i data-lucide="repeat" class="w-5 h-5 text-emerald-600"></i>
                </div>
            </div>
            <div class="relative">
                <canvas id="transfersChart" style="height: 250px;"></canvas>
            </div>
        </div>

        <!-- Revenue Trend -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 lg:col-span-2">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Revenue Trend</h3>
                    <p class="text-sm text-gray-500 mt-0.5">Payment processing over time</p>
                </div>
                <div class="w-10 h-10 bg-green-50 rounded-lg flex items-center justify-center">
                    <i data-lucide="dollar-sign" class="w-5 h-5 text-green-600"></i>
                </div>
            </div>
            <div class="relative">
                <canvas id="revenueChart" style="height: 250px;"></canvas>
            </div>
        </div>
    </div>

    <!-- Activity Feed and Quick Actions -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Recent Activity Feed -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Recent Activity</h3>
                    <p class="text-sm text-gray-500 mt-0.5">Latest platform events</p>
                </div>
                <button onclick="refreshActivity()" class="p-2 hover:bg-gray-100 rounded-lg transition-colors">
                    <i data-lucide="refresh-cw" class="w-4 h-4 text-gray-600"></i>
                </button>
            </div>
            <div class="p-6">
                <div class="space-y-4" id="activity-feed">
                    <?php if (empty($recentActivity)): ?>
                    <div class="text-center py-8 text-gray-500">
                        <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-2 text-gray-400"></i>
                        <p class="font-medium">No recent activity</p>
                    </div>
                    <?php else: foreach ($recentActivity as $activity): 
                        $activityIcons = [
                            'user' => 'user-plus',
                            'transfer' => 'repeat',
                            'payment' => 'credit-card'
                        ];
                        $activityColors = [
                            'user' => 'bg-blue-100 text-blue-600',
                            'transfer' => 'bg-emerald-100 text-emerald-600',
                            'payment' => 'bg-orange-100 text-orange-600'
                        ];
                        $statusColors = [
                            'pending' => 'bg-yellow-100 text-yellow-700',
                            'approved' => 'bg-green-100 text-green-700',
                            'active' => 'bg-blue-100 text-blue-700',
                            'completed' => 'bg-gray-100 text-gray-700',
                            'rejected' => 'bg-red-100 text-red-700',
                            'open' => 'bg-indigo-100 text-indigo-700'
                        ];
                    ?>
                    <div class="flex items-start gap-4 p-4 hover:bg-gray-50 rounded-lg transition-colors">
                        <div class="w-10 h-10 rounded-lg <?= $activityColors[$activity['type']] ?? 'bg-gray-100 text-gray-600' ?> flex items-center justify-center flex-shrink-0">
                            <i data-lucide="<?= $activityIcons[$activity['type']] ?? 'activity' ?>" class="w-5 h-5"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-gray-900 truncate"><?= htmlspecialchars($activity['name']) ?></p>
                            <p class="text-sm text-gray-600 truncate"><?= htmlspecialchars($activity['details']) ?></p>
                            <div class="flex items-center gap-2 mt-1.5">
                                <span class="px-2 py-0.5 text-xs font-semibold rounded-full <?= $statusColors[$activity['status']] ?? 'bg-gray-100 text-gray-700' ?>">
                                    <?= ucfirst($activity['status']) ?>
                                </span>
                                <span class="text-xs text-gray-500">
                                    <?php
                                    $time = strtotime($activity['created_at']);
                                    $diff = time() - $time;
                                    if ($diff < 60) echo 'Just now';
                                    elseif ($diff < 3600) echo floor($diff / 60) . 'm ago';
                                    elseif ($diff < 86400) echo floor($diff / 3600) . 'h ago';
                                    else echo date('M j', $time);
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Actions Panel -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100">
            <div class="px-6 py-4 border-b border-gray-100">
                <h3 class="text-lg font-bold text-gray-900">Quick Actions</h3>
                <p class="text-sm text-gray-500 mt-0.5">Common tasks</p>
            </div>
            <div class="p-6 space-y-3">
                <a href="<?= BASE_PATH ?>/admin/users/pending.php" class="flex items-center gap-3 p-4 bg-gradient-to-r from-amber-50 to-amber-100 hover:from-amber-100 hover:to-amber-200 rounded-xl transition-all group border border-amber-200">
                    <div class="w-10 h-10 bg-amber-500 rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform">
                        <i data-lucide="user-check" class="w-5 h-5 text-white"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-bold text-gray-900">Approve Users</p>
                        <p class="text-xs text-gray-600"><?= $stats['pending_users'] ?> pending</p>
                    </div>
                    <i data-lucide="chevron-right" class="w-5 h-5 text-gray-400"></i>
                </a>

                <?php if ($canAccessFinancials): ?>
                <a href="<?= BASE_PATH ?>/admin/payments.php" class="flex items-center gap-3 p-4 bg-gradient-to-r from-orange-50 to-orange-100 hover:from-orange-100 hover:to-orange-200 rounded-xl transition-all group border border-orange-200">
                    <div class="w-10 h-10 bg-orange-500 rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform">
                        <i data-lucide="credit-card" class="w-5 h-5 text-white"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-bold text-gray-900">Review Payments</p>
                        <p class="text-xs text-gray-600"><?= $stats['pending_payments'] ?> pending</p>
                    </div>
                    <i data-lucide="chevron-right" class="w-5 h-5 text-gray-400"></i>
                </a>
                <?php endif; ?>

                <a href="<?= BASE_PATH ?>/admin/transfers.php" class="flex items-center gap-3 p-4 bg-gradient-to-r from-emerald-50 to-emerald-100 hover:from-emerald-100 hover:to-emerald-200 rounded-xl transition-all group border border-emerald-200">
                    <div class="w-10 h-10 bg-emerald-500 rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform">
                        <i data-lucide="repeat" class="w-5 h-5 text-white"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-bold text-gray-900">Manage Transfers</p>
                        <p class="text-xs text-gray-600"><?= $stats['active_transfers'] ?> active</p>
                    </div>
                    <i data-lucide="chevron-right" class="w-5 h-5 text-gray-400"></i>
                </a>

                <?php if ($canAccessFinancials): ?>
                <a href="<?= BASE_PATH ?>/admin/escrow/index.php" class="flex items-center gap-3 p-4 bg-gradient-to-r from-indigo-50 to-indigo-100 hover:from-indigo-100 hover:to-indigo-200 rounded-xl transition-all group border border-indigo-200">
                    <div class="w-10 h-10 bg-indigo-500 rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform">
                        <i data-lucide="shield" class="w-5 h-5 text-white"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-bold text-gray-900">Escrow Status</p>
                        <p class="text-xs text-gray-600"><?= $stats['active_escrows'] ?> active</p>
                    </div>
                    <i data-lucide="chevron-right" class="w-5 h-5 text-gray-400"></i>
                </a>
                <?php endif; ?>

                <a href="<?= BASE_PATH ?>/admin/recalculate-matches.php" class="flex items-center gap-3 p-4 bg-gradient-to-r from-cyan-50 to-cyan-100 hover:from-cyan-100 hover:to-cyan-200 rounded-xl transition-all group border border-cyan-200">
                    <div class="w-10 h-10 bg-cyan-500 rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform">
                        <i data-lucide="calculator" class="w-5 h-5 text-white"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-bold text-gray-900">Recalculate Matches</p>
                        <p class="text-xs text-gray-600">Run matching algorithm</p>
                    </div>
                    <i data-lucide="chevron-right" class="w-5 h-5 text-gray-400"></i>
                </a>

                <a href="<?= BASE_PATH ?>/admin/matches.php" class="flex items-center gap-3 p-4 bg-gradient-to-r from-pink-50 to-pink-100 hover:from-pink-100 hover:to-pink-200 rounded-xl transition-all group border border-pink-200">
                    <div class="w-10 h-10 bg-pink-500 rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform">
                        <i data-lucide="heart" class="w-5 h-5 text-white"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-bold text-gray-900">View Matches</p>
                        <p class="text-xs text-gray-600"><?= $stats['active_matches'] ?> active</p>
                    </div>
                    <i data-lucide="chevron-right" class="w-5 h-5 text-gray-400"></i>
                </a>

                <a href="<?= BASE_PATH ?>/admin/settings" class="flex items-center gap-3 p-4 bg-gradient-to-r from-gray-50 to-gray-100 hover:from-gray-100 hover:to-gray-200 rounded-xl transition-all group border border-gray-200">
                    <div class="w-10 h-10 bg-gray-700 rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform">
                        <i data-lucide="settings" class="w-5 h-5 text-white"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-bold text-gray-900">Settings</p>
                        <p class="text-xs text-gray-600">System config</p>
                    </div>
                    <i data-lucide="chevron-right" class="w-5 h-5 text-gray-400"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Advanced Chart.js Integration -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const BASE_PATH = '<?= BASE_PATH ?>';
let userChart, transferChart, revenueChart, subscriptionChart;

// Prepare chart data from PHP
const usersData = <?= json_encode($chartData['users_30days']) ?>;
const transfersData = <?= json_encode($chartData['transfers_30days']) ?>;
const revenueData = <?= json_encode($chartData['revenue_30days']) ?>;
const subscriptionData = <?= json_encode($chartData['subscription_distribution']) ?>;

// Chart.js default configuration
Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.color = '#6b7280';

// Initialize User Growth Chart
function initUserChart() {
    const ctx = document.getElementById('usersChart');
    if (!ctx) return;
    
    const labels = usersData.map(d => {
        const date = new Date(d.date);
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    });
    const data = usersData.map(d => d.count);
    
    userChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'New Users',
                data: data,
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 4,
                pointHoverRadius: 6,
                pointBackgroundColor: '#3b82f6',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#1f2937',
                    padding: 12,
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: '#374151',
                    borderWidth: 1,
                    displayColors: false,
                    callbacks: {
                        label: function(context) {
                            return 'Users: ' + context.parsed.y;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                        color: '#9ca3af'
                    },
                    grid: {
                        color: '#f3f4f6',
                        drawBorder: false
                    }
                },
                x: {
                    ticks: {
                        color: '#9ca3af',
                        maxRotation: 0
                    },
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
}

// Initialize Transfer Chart
function initTransferChart() {
    const ctx = document.getElementById('transfersChart');
    if (!ctx) return;
    
    const labels = transfersData.map(d => {
        const date = new Date(d.date);
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    });
    const data = transfersData.map(d => d.count);
    
    transferChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Transfers',
                data: data,
                backgroundColor: 'rgba(16, 185, 129, 0.8)',
                borderColor: '#10b981',
                borderWidth: 2,
                borderRadius: 6,
                hoverBackgroundColor: '#10b981'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#1f2937',
                    padding: 12,
                    displayColors: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                        color: '#9ca3af'
                    },
                    grid: {
                        color: '#f3f4f6',
                        drawBorder: false
                    }
                },
                x: {
                    ticks: {
                        color: '#9ca3af',
                        maxRotation: 0
                    },
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
}

// Initialize Revenue Chart
function initRevenueChart() {
    const ctx = document.getElementById('revenueChart');
    if (!ctx) return;
    
    const labels = revenueData.map(d => {
        const date = new Date(d.date);
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    });
    const data = revenueData.map(d => parseFloat(d.total));
    
    revenueChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Revenue (N$)',
                data: data,
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 4,
                pointHoverRadius: 6,
                pointBackgroundColor: '#10b981',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#1f2937',
                    padding: 12,
                    displayColors: false,
                    callbacks: {
                        label: function(context) {
                            return 'Revenue: N$ ' + context.parsed.y.toFixed(2);
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: '#9ca3af',
                        callback: function(value) {
                            return 'N$ ' + value.toLocaleString();
                        }
                    },
                    grid: {
                        color: '#f3f4f6',
                        drawBorder: false
                    }
                },
                x: {
                    ticks: {
                        color: '#9ca3af',
                        maxRotation: 0
                    },
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
}

// Initialize Subscription Donut Chart
function initSubscriptionChart() {
    const ctx = document.getElementById('subscriptionChart');
    if (!ctx) return;
    
    const labels = subscriptionData.map(d => d.plan);
    const data = subscriptionData.map(d => parseInt(d.count));
    
    subscriptionChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: [
                    'rgba(156, 163, 175, 0.8)',
                    'rgba(59, 130, 246, 0.8)',
                    'rgba(251, 191, 36, 0.8)'
                ],
                borderColor: [
                    '#9ca3af',
                    '#3b82f6',
                    '#fbbf24'
                ],
                borderWidth: 2,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: '#1f2937',
                    padding: 12,
                    displayColors: true,
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.parsed || 0;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = ((value / total) * 100).toFixed(1);
                            return label + ': ' + value + ' (' + percentage + '%)';
                        }
                    }
                }
            },
            cutout: '65%'
        }
    });
}

// Initialize all charts
document.addEventListener('DOMContentLoaded', function() {
    initUserChart();
    initTransferChart();
    initRevenueChart();
    initSubscriptionChart();
});

// Refresh dashboard data
function refreshDashboard() {
    const btn = event.currentTarget;
    const icon = btn.querySelector('i');
    icon.classList.add('animate-spin');
    
    fetch(`${BASE_PATH}/api/admin/stats.php`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update stat numbers
                Object.keys(data.stats).forEach(key => {
                    const el = document.querySelector(`[data-stat="${key}"]`);
                    if (el) {
                        el.textContent = new Intl.NumberFormat().format(data.stats[key]);
                    }
                });
                
                // Update timestamp
                document.getElementById('last-update-time').textContent = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
                
                // Show success notification
                showNotification('Dashboard refreshed successfully', 'success');
            } else if (data.error) {
                showNotification(`Error refreshing dashboard: ${data.error}`, 'error');
            }
        })
        .catch(error => {
            console.error('Refresh error:', error);
            showNotification('Failed to refresh dashboard', 'error');
        })
        .finally(() => {
            icon.classList.remove('animate-spin');
        });
}

// Refresh activity feed
function refreshActivity() {
    const btn = event.currentTarget;
    const icon = btn.querySelector('i');
    icon.classList.add('animate-spin');
    
    fetch(`${BASE_PATH}/api/admin/activity.php`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.activities) {
                const feed = document.getElementById('activity-feed');
                // Update feed content
                feed.innerHTML = ''; // Clear existing feed
                
                if (data.activities.length === 0) {
                    feed.innerHTML = `
                        <div class="text-center py-8 text-gray-500">
                            <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-2 text-gray-400"></i>
                            <p class="font-medium">No recent activity</p>
                        </div>
                    `;
                } else {
                    const activityIcons = {
                        'user': 'user-plus',
                        'transfer': 'repeat',
                        'payment': 'credit-card'
                    };
                    const activityColors = {
                        'user': 'bg-blue-100 text-blue-600',
                        'transfer': 'bg-emerald-100 text-emerald-600',
                        'payment': 'bg-orange-100 text-orange-600'
                    };
                    const statusColors = {
                        'pending': 'bg-yellow-100 text-yellow-700',
                        'approved': 'bg-green-100 text-green-700',
                        'active': 'bg-blue-100 text-blue-700',
                        'completed': 'bg-gray-100 text-gray-700',
                        'rejected': 'bg-red-100 text-red-700',
                        'open': 'bg-indigo-100 text-indigo-700'
                    };

                    data.activities.forEach(activity => {
                        const time = new Date(activity.created_at);
                        const diff = (new Date() - time) / 1000; // Difference in seconds
                        let timeAgo;
                        if (diff < 60) timeAgo = 'Just now';
                        else if (diff < 3600) timeAgo = Math.floor(diff / 60) + 'm ago';
                        else if (diff < 86400) timeAgo = Math.floor(diff / 3600) + 'h ago';
                        else timeAgo = time.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });

                        feed.innerHTML += `
                            <div class="flex items-start gap-4 p-4 hover:bg-gray-50 rounded-lg transition-colors">
                                <div class="w-10 h-10 rounded-lg ${activityColors[activity.type] ?? 'bg-gray-100 text-gray-600'} flex items-center justify-center flex-shrink-0">
                                    <i data-lucide="${activityIcons[activity.type] ?? 'activity'}" class="w-5 h-5"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="font-semibold text-gray-900 truncate">${activity.name}</p>
                                    <p class="text-sm text-gray-600 truncate">${activity.details}</p>
                                    <div class="flex items-center gap-2 mt-1.5">
                                        <span class="px-2 py-0.5 text-xs font-semibold rounded-full ${statusColors[activity.status] ?? 'bg-gray-100 text-gray-700'}">
                                            ${activity.status.charAt(0).toUpperCase() + activity.status.slice(1)}
                                        </span>
                                        <span class="text-xs text-gray-500">${timeAgo}</span>
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                }
                showNotification('Activity feed refreshed', 'success');
            } else if (data.error) {
                showNotification(`Error refreshing activity feed: ${data.error}`, 'error');
            }
        })
        .catch(error => {
            console.error('Activity refresh error:', error);
            showNotification('Failed to refresh activity feed', 'error');
        })
        .finally(() => {
            icon.classList.remove('animate-spin');
        });
}

// Show notification toast
function showNotification(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `fixed bottom-4 right-4 px-6 py-4 rounded-lg shadow-2xl transform transition-all duration-300 translate-y-0 opacity-100 z-50 ${
        type === 'success' ? 'bg-green-600 text-white' :
        type === 'error' ? 'bg-red-600 text-white' :
        'bg-blue-600 text-white'
    }`;
    toast.innerHTML = `
        <div class="flex items-center gap-3">
            <i data-lucide="${type === 'success' ? 'check-circle' : type === 'error' ? 'alert-circle' : 'info'}" class="w-5 h-5"></i>
            <span class="font-semibold">${message}</span>
        </div>
    `;
    document.body.appendChild(toast);
    lucide.createIcons();
    
    setTimeout(() => {
        toast.style.transform = 'translateY(100%)';
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Auto-refresh interval and tab activity handling
let refreshInterval;
let isTabActive = true;

function startAutoRefresh() {
    if (refreshInterval) clearInterval(refreshInterval);
    
    refreshInterval = setInterval(function() {
        if (!isTabActive) {
            console.log('[v0] Tab inactive, skipping auto-refresh');
            return;
        }
        
        fetch(`${BASE_PATH}/api/admin/stats.php`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Object.keys(data.stats).forEach(key => {
                        const el = document.querySelector(`[data-stat="${key}"]`);
                        if (el) {
                            el.textContent = new Intl.NumberFormat().format(data.stats[key]);
                        }
                    });
                    document.getElementById('last-update-time').textContent = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
                }
            })
            .catch(error => console.error('[v0] Auto-refresh error:', error));
    }, 600000); // 10 minutes instead of 5 minutes
}

document.addEventListener('visibilitychange', function() {
    isTabActive = !document.hidden;
    if (isTabActive) {
        console.log('[v0] Tab active again, resuming auto-refresh');
    }
});

startAutoRefresh();

// Update user chart period
function updateUserChart() {
    const period = document.getElementById('userChartPeriod').value;
    // Implementation for dynamic period update would fetch new data from API
    console.log('[v0] Chart period changed to:', period);
}

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    if (userChart) userChart.destroy();
    if (transferChart) transferChart.destroy();
    if (revenueChart) revenueChart.destroy();
    if (subscriptionChart) subscriptionChart.destroy();
    if (refreshInterval) clearInterval(refreshInterval); // Clear interval on unload
});
</script>

<?php $layout->renderFooter(); ?>
