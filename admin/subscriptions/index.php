<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Subscription Management')
       ->setPageDescription('Manage user subscriptions and plans')
       ->setSidebarActive('subscriptions')
       ->addBreadcrumb('Subscriptions');

// Pagination
$page = (int)($_GET['page'] ?? 1);
$limit = 25;
$offset = ($page - 1) * $limit;

// Filters
$planFilter = $_GET['plan'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Build WHERE clause
$whereConditions = [];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(u.name LIKE ? OR u.email LIKE ?)";
    $search_param = "%{$search}%";
    $params = array_merge($params, [$search_param, $search_param]);
}

if (!empty($planFilter)) {
    $whereConditions[] = "s.plan = ?";
    $params[] = $planFilter;
}

if (!empty($statusFilter)) {
    $whereConditions[] = "s.status = ?";
    $params[] = $statusFilter;
}

$whereSQL = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Get total count
$countStmt = $pdo->prepare("
    SELECT COUNT(*) as cnt 
    FROM subscriptions s 
    LEFT JOIN users u ON s.user_id = u.id 
    $whereSQL
");
$countStmt->execute($params);
$totalSubs = $countStmt->fetch()['cnt'] ?? 0;
$totalPages = ceil($totalSubs / $limit);

// Get subscriptions
$subscriptions = [];
try {
    $stmt = $pdo->prepare("
        SELECT s.*, u.name, u.email, u.phone
        FROM subscriptions s
        LEFT JOIN users u ON s.user_id = u.id
        $whereSQL
        ORDER BY s.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute(array_merge($params, [$limit, $offset]));
    $subscriptions = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Subscription list error: " . $e->getMessage());
}

// Get stats
$stats = ['total' => 0, 'free' => 0, 'standard' => 0, 'premium' => 0, 'revenue' => 0];
try {
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total,
            COUNT(CASE WHEN plan = 'free' THEN 1 END) as free,
            COUNT(CASE WHEN plan = 'standard' THEN 1 END) as standard,
            COUNT(CASE WHEN plan = 'premium' THEN 1 END) as premium,
            COALESCE(SUM(CASE WHEN status = 'active' THEN amount_paid ELSE 0 END), 0) as revenue
        FROM subscriptions
    ");
    $stats = $stmt->fetch();
} catch (Exception $e) {
    error_log("Subscription stats error: " . $e->getMessage());
}

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Stats Overview -->
    <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="crown" class="w-6 h-6 text-blue-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Total Subscriptions</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['total'] ?? 0) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-gray-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="user" class="w-6 h-6 text-gray-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Free Plan</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['free'] ?? 0) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-orange-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="star" class="w-6 h-6 text-orange-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Standard Plan</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['standard'] ?? 0) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="gem" class="w-6 h-6 text-purple-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Premium Plan</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['premium'] ?? 0) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="wallet" class="w-6 h-6 text-green-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Total Revenue</p>
            <p class="text-2xl font-bold text-gray-900">N$ <?= number_format($stats['revenue'] ?? 0, 0) ?></p>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <form method="GET" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Search User</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                           placeholder="Name or email..." 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Plan</label>
                    <select name="plan" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="">All Plans</option>
                        <option value="free" <?= $planFilter === 'free' ? 'selected' : '' ?>>Free</option>
                        <option value="standard" <?= $planFilter === 'standard' ? 'selected' : '' ?>>Standard</option>
                        <option value="premium" <?= $planFilter === 'premium' ? 'selected' : '' ?>>Premium</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="">All Status</option>
                        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="expired" <?= $statusFilter === 'expired' ? 'selected' : '' ?>>Expired</option>
                        <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="search" class="w-4 h-4"></i> Filter
                    </button>
                    <a href="<?= BASE_PATH ?>/admin/subscriptions/index.php" class="px-4 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors">
                        Reset
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Subscriptions Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-bold text-gray-900">Subscriptions</h2>
            <p class="text-sm text-gray-500 mt-1">Showing <?= count($subscriptions) ?> of <?= number_format($totalSubs) ?> subscriptions</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">User</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Plan</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Amount Paid</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Status</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Start Date</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">End Date</th>
                        <th class="px-6 py-4 text-right font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($subscriptions)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center">
                            <i data-lucide="inbox" class="w-12 h-12 text-gray-400 mx-auto mb-4"></i>
                            <p class="text-gray-500 font-medium">No subscriptions found</p>
                        </td>
                    </tr>
                    <?php else: foreach ($subscriptions as $sub): ?>
                    <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($sub['name'] ?? 'Unknown') ?></div>
                            <div class="text-xs text-gray-500"><?= htmlspecialchars($sub['email'] ?? '') ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold 
                                <?= $sub['plan'] === 'premium' ? 'bg-purple-100 text-purple-800' : ($sub['plan'] === 'standard' ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-800') ?>">
                                <?= ucfirst($sub['plan']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 font-bold text-gray-900">N$ <?= number_format($sub['amount_paid'], 2) ?></td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold 
                                <?= $sub['status'] === 'active' ? 'bg-green-100 text-green-800' : ($sub['status'] === 'expired' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') ?>">
                                <?= ucfirst($sub['status']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-600"><?= date('M j, Y', strtotime($sub['start_date'])) ?></td>
                        <td class="px-6 py-4 text-gray-600"><?= $sub['end_date'] ? date('M j, Y', strtotime($sub['end_date'])) : 'Never' ?></td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <button onclick="upgradePlan(<?= $sub['id'] ?>, '<?= $sub['plan'] ?>')" 
                                        class="px-3 py-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Change Plan">
                                    <i data-lucide="arrow-up-circle" class="w-4 h-4"></i>
                                </button>
                                <?php if ($sub['status'] === 'active'): ?>
                                <button onclick="cancelSubscription(<?= $sub['id'] ?>)" 
                                        class="px-3 py-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Cancel">
                                    <i data-lucide="x-circle" class="w-4 h-4"></i>
                                </button>
                                <?php endif; ?>
                                <?php if ($sub['status'] === 'expired' || $sub['status'] === 'cancelled'): ?>
                                <button onclick="reactivateSubscription(<?= $sub['id'] ?>)" 
                                        class="px-3 py-2 text-green-600 hover:bg-green-50 rounded-lg transition-colors" title="Reactivate">
                                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-between">
            <div class="text-sm text-gray-600">Page <?= $page ?> of <?= $totalPages ?></div>
            <div class="flex gap-2">
                <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">Previous</a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= min($totalPages, 5); $i++): ?>
                <a href="?page=<?= $i ?>" class="px-4 py-2 rounded-lg transition-colors <?= $page === $i ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
                    <?= $i ?>
                </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                <a href="?page=<?= $page + 1 ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">Next</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function upgradePlan(subId, currentPlan) {
        const plans = ['free', 'standard', 'premium'];
        const newPlan = prompt(`Current plan: ${currentPlan}. Enter new plan (free/standard/premium):`);
        if (newPlan && plans.includes(newPlan.toLowerCase())) {
            fetch(`<?= BASE_PATH ?>/api/admin/subscriptions/update.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ subscription_id: subId, plan: newPlan.toLowerCase() })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) setTimeout(() => location.reload(), 1500);
            })
            .catch(e => showError('Error updating subscription'));
        }
    }

    function cancelSubscription(subId) {
        const reason = prompt('Reason for cancellation:');
        if (reason !== null) {
            fetch(`<?= BASE_PATH ?>/api/admin/subscriptions/cancel.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ subscription_id: subId, reason })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) setTimeout(() => location.reload(), 1500);
            })
            .catch(e => showError('Error cancelling subscription'));
        }
    }

    function reactivateSubscription(subId) {
        if (confirm('Reactivate this subscription?')) {
            fetch(`<?= BASE_PATH ?>/api/admin/subscriptions/reactivate.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ subscription_id: subId })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) setTimeout(() => location.reload(), 1500);
            })
            .catch(e => showError('Error reactivating subscription'));
        }
    }
</script>

<?php $layout->renderFooter(); ?>
