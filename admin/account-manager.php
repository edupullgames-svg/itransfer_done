<?php
/**
 * Account Manager Dashboard - Dedicated Route
 * Full admin functionality except financial access
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';

requireLogin();

if (!Auth::isAccountManager()) {
    header('Location: /admin/dashboard.php');
    exit;
}

$adminUser = Auth::user();
$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Account Manager Dashboard')
       ->setPageDescription('Your administrative control center')
       ->setSidebarActive('dashboard')
       ->addBreadcrumb('Dashboard');

// Fetch all non-financial stats
$stats = [
    'total_users' => 0,
    'pending_users' => 0,
    'active_transfers' => 0,
    'completed_transfers' => 0,
    'active_matches' => 0,
    'users_growth' => 0,
    'transfers_growth' => 0
];

try {
    $stmt = $pdo->query("
        SELECT 
            (SELECT COUNT(*) FROM users WHERE role NOT IN ('admin', 'super_admin', 'account_manager')) as total_users,
            (SELECT COUNT(*) FROM users WHERE approval_status = 'pending') as pending_users,
            (SELECT COUNT(*) FROM transfer_requests WHERE status IN ('open', 'active', 'pending')) as active_transfers,
            (SELECT COUNT(*) FROM transfer_requests WHERE status = 'completed') as completed_transfers,
            (SELECT COUNT(*) FROM match_scores WHERE match_status IN ('potential', 'connected')) as active_matches,
            (SELECT COUNT(*) FROM users WHERE role NOT IN ('admin', 'super_admin', 'account_manager') AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as users_this_week,
            (SELECT COUNT(*) FROM users WHERE role NOT IN ('admin', 'super_admin', 'account_manager') AND created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY) AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)) as users_last_week,
            (SELECT COUNT(*) FROM transfer_requests WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as transfers_this_week,
            (SELECT COUNT(*) FROM transfer_requests WHERE created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY) AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)) as transfers_last_week
    ");
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($result) {
        $stats = array_merge($stats, [
            'total_users' => (int)$result['total_users'],
            'pending_users' => (int)$result['pending_users'],
            'active_transfers' => (int)$result['active_transfers'],
            'completed_transfers' => (int)$result['completed_transfers'],
            'active_matches' => (int)$result['active_matches']
        ]);
        
        $usersThisWeek = (int)$result['users_this_week'];
        $usersLastWeek = (int)$result['users_last_week'];
        $stats['users_growth'] = $usersLastWeek > 0 ? round((($usersThisWeek - $usersLastWeek) / $usersLastWeek) * 100, 1) : ($usersThisWeek > 0 ? 100 : 0);
        
        $transfersThisWeek = (int)$result['transfers_this_week'];
        $transfersLastWeek = (int)$result['transfers_last_week'];
        $stats['transfers_growth'] = $transfersLastWeek > 0 ? round((($transfersThisWeek - $transfersLastWeek) / $transfersLastWeek) * 100, 1) : ($transfersThisWeek > 0 ? 100 : 0);
    }
} catch (PDOException $e) {
    error_log("[ACCOUNT_MANAGER_DASHBOARD_ERROR] " . $e->getMessage());
    $stats['error'] = "Unable to load dashboard statistics: " . $e->getMessage();
}

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<!-- Account Manager Dashboard -->
<div class="space-y-6">
    <!-- Welcome Banner -->
    <div class="relative bg-gradient-to-br from-indigo-600 via-purple-600 to-pink-600 rounded-2xl shadow-xl overflow-hidden">
        <div class="absolute inset-0 bg-black/10"></div>
        <div class="relative z-10 p-8">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                <div>
                    <div class="inline-flex items-center gap-2 bg-white/20 backdrop-blur-sm px-4 py-2 rounded-full mb-4 border border-white/30">
                        <i data-lucide="shield-check" class="w-4 h-4 text-white"></i>
                        <span class="text-white text-sm font-bold uppercase tracking-wide">Account Manager</span>
                    </div>
                    <h1 class="text-3xl lg:text-4xl font-bold text-white mb-2">Welcome, <?= htmlspecialchars($adminUser['name']) ?></h1>
                    <p class="text-purple-100 text-lg">Your administrative control center for user and transfer management</p>
                </div>
            </div>
        </div>
    </div>

    <?php if (isset($stats['error'])): ?>
    <!-- Error Display -->
    <div class="bg-red-50 border-l-4 border-red-500 rounded-lg p-6">
        <div class="flex items-start gap-4">
            <div class="flex-shrink-0">
                <i data-lucide="alert-circle" class="w-6 h-6 text-red-500"></i>
            </div>
            <div class="flex-1">
                <h3 class="text-lg font-bold text-red-900 mb-2">Dashboard Error Detected</h3>
                <p class="text-red-800 mb-3"><?= htmlspecialchars($stats['error']) ?></p>
                <div class="bg-red-100 rounded-lg p-4 font-mono text-xs text-red-900 whitespace-pre-wrap">
Error: <?= htmlspecialchars($stats['error']) ?>
Timestamp: <?= date('Y-m-d H:i:s') ?>
User Role: <?= htmlspecialchars($adminUser['role']) ?>
                </div>
                <button onclick="location.reload()" class="mt-4 px-4 py-2 bg-red-600 text-white rounded-lg font-semibold hover:bg-red-700 transition-colors">
                    Retry Loading Dashboard
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <!-- Total Users -->
        <div class="bg-white rounded-xl shadow-sm hover:shadow-xl border border-gray-100 p-6 transition-all duration-300 cursor-pointer" onclick="window.location.href='<?= BASE_PATH ?>/admin/users.php'">
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i data-lucide="users" class="w-7 h-7 text-white"></i>
                </div>
                <?php if ($stats['users_growth'] != 0): ?>
                <div class="flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold <?= $stats['users_growth'] > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' ?>">
                    <i data-lucide="<?= $stats['users_growth'] > 0 ? 'trending-up' : 'trending-down' ?>" class="w-3 h-3"></i>
                    <?= abs($stats['users_growth']) ?>%
                </div>
                <?php endif; ?>
            </div>
            <p class="text-sm text-gray-500 font-semibold mb-1.5">Total Users</p>
            <p class="text-4xl font-bold text-gray-900"><?= number_format($stats['total_users']) ?></p>
        </div>

        <!-- Pending Approvals -->
        <div class="bg-white rounded-xl shadow-sm hover:shadow-xl border border-gray-100 p-6 transition-all duration-300 cursor-pointer" onclick="window.location.href='<?= BASE_PATH ?>/admin/users/pending.php'">
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 bg-gradient-to-br from-amber-500 to-amber-600 rounded-xl flex items-center justify-center shadow-lg">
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
            <p class="text-4xl font-bold text-gray-900"><?= number_format($stats['pending_users']) ?></p>
        </div>

        <!-- Active Transfers -->
        <div class="bg-white rounded-xl shadow-sm hover:shadow-xl border border-gray-100 p-6 transition-all duration-300 cursor-pointer" onclick="window.location.href='<?= BASE_PATH ?>/admin/transfers.php'">
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i data-lucide="repeat" class="w-7 h-7 text-white"></i>
                </div>
                <?php if ($stats['transfers_growth'] != 0): ?>
                <div class="flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold <?= $stats['transfers_growth'] > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' ?>">
                    <i data-lucide="<?= $stats['transfers_growth'] > 0 ? 'trending-up' : 'trending-down' ?>" class="w-3 h-3"></i>
                    <?= abs($stats['transfers_growth']) ?>%
                </div>
                <?php endif; ?>
            </div>
            <p class="text-sm text-gray-500 font-semibold mb-1.5">Active Transfers</p>
            <p class="text-4xl font-bold text-gray-900"><?= number_format($stats['active_transfers']) ?></p>
        </div>

        <!-- Completed Transfers -->
        <div class="bg-white rounded-xl shadow-sm hover:shadow-xl border border-gray-100 p-6 transition-all duration-300">
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 bg-gradient-to-br from-green-500 to-green-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i data-lucide="check-circle" class="w-7 h-7 text-white"></i>
                </div>
            </div>
            <p class="text-sm text-gray-500 font-semibold mb-1.5">Completed Transfers</p>
            <p class="text-4xl font-bold text-gray-900"><?= number_format($stats['completed_transfers']) ?></p>
        </div>

        <!-- Active Matches -->
        <div class="bg-white rounded-xl shadow-sm hover:shadow-xl border border-gray-100 p-6 transition-all duration-300 cursor-pointer" onclick="window.location.href='<?= BASE_PATH ?>/admin/matches.php'">
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i data-lucide="heart-handshake" class="w-7 h-7 text-white"></i>
                </div>
            </div>
            <p class="text-sm text-gray-500 font-semibold mb-1.5">Active Matches</p>
            <p class="text-4xl font-bold text-gray-900"><?= number_format($stats['active_matches']) ?></p>
        </div>

        <!-- Quick Access Card -->
        <div class="bg-gradient-to-br from-indigo-50 to-purple-50 rounded-xl shadow-sm border-2 border-indigo-200 p-6">
            <div class="mb-4">
                <i data-lucide="zap" class="w-7 h-7 text-indigo-600"></i>
            </div>
            <p class="text-sm text-indigo-900 font-semibold mb-3">Quick Actions</p>
            <div class="space-y-2">
                <button onclick="window.location.href='<?= BASE_PATH ?>/admin/users.php'" class="w-full px-4 py-2 bg-white text-indigo-700 rounded-lg font-semibold hover:bg-indigo-100 transition-colors text-sm">
                    Manage Users
                </button>
                <button onclick="window.location.href='<?= BASE_PATH ?>/admin/matches.php'" class="w-full px-4 py-2 bg-white text-indigo-700 rounded-lg font-semibold hover:bg-indigo-100 transition-colors text-sm">
                    View Matches
                </button>
            </div>
        </div>
    </div>

    <!-- Financial Restrictions Notice -->
    <div class="bg-blue-50 border-l-4 border-blue-500 rounded-lg p-6">
        <div class="flex items-start gap-4">
            <div class="flex-shrink-0">
                <i data-lucide="info" class="w-6 h-6 text-blue-500"></i>
            </div>
            <div>
                <h3 class="text-lg font-bold text-blue-900 mb-2">Account Manager Role</h3>
                <p class="text-blue-800">You have full administrative access except for financial operations (payments, escrow, revenue reports). For financial matters, please contact the Super Admin.</p>
            </div>
        </div>
    </div>
</div>

<script>
lucide.createIcons();
</script>

<?php $layout->renderFooter(); ?>
