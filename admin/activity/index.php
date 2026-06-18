<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Activity Log')
       ->setPageDescription('Monitor all admin actions and system activity')
       ->setSidebarActive('activity')
       ->addBreadcrumb('Activity Log');

// Pagination
$page = (int)($_GET['page'] ?? 1);
$limit = 50;
$offset = ($page - 1) * $limit;

// Filters
$adminFilter = $_GET['admin'] ?? '';
$actionFilter = $_GET['action'] ?? '';
$dateFrom = $_GET['date_from'] ?? date('Y-m-d', strtotime('-7 days'));
$dateTo = $_GET['date_to'] ?? date('Y-m-d');

// Get activity logs
$activities = [];
$totalActivities = 0;

try {
    $whereConditions = ["DATE(created_at) BETWEEN ? AND ?"];
    $params = [$dateFrom, $dateTo];

    if (!empty($adminFilter)) {
        $whereConditions[] = "admin_id = ?";
        $params[] = $adminFilter;
    }

    if (!empty($actionFilter)) {
        $whereConditions[] = "action_type LIKE ?";
        $params[] = "%{$actionFilter}%";
    }

    $whereSQL = implode(' AND ', $whereConditions);

    // Count
    $countStmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM admin_activity_logs WHERE $whereSQL");
    $countStmt->execute($params);
    $totalActivities = $countStmt->fetch()['cnt'] ?? 0;

    // Get activities
    $stmt = $pdo->prepare("
        SELECT al.*, u.name as admin_name, u.email as admin_email
        FROM admin_activity_logs al
        LEFT JOIN users u ON al.admin_id = u.id
        WHERE $whereSQL
        ORDER BY al.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute(array_merge($params, [$limit, $offset]));
    $activities = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Activity log error: " . $e->getMessage());
}

$totalPages = ceil($totalActivities / $limit);

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Filter Section -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <form method="GET" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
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
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Action Type</label>
                    <input type="text" name="action" value="<?= htmlspecialchars($actionFilter) ?>" 
                           placeholder="e.g., APPROVE_USER" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="search" class="w-4 h-4"></i> Filter
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Activity Log Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-bold text-gray-900">Admin Activity Log</h2>
            <p class="text-sm text-gray-500 mt-1">Showing <?= count($activities) ?> of <?= number_format($totalActivities) ?> activities</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Admin</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Action</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Description</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Timestamp</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($activities)): ?>
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center">
                            <i data-lucide="inbox" class="w-12 h-12 text-gray-400 mx-auto mb-4"></i>
                            <p class="text-gray-500 font-medium">No activities found</p>
                        </td>
                    </tr>
                    <?php else: foreach ($activities as $activity): ?>
                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($activity['admin_name'] ?? 'System') ?></div>
                            <div class="text-xs text-gray-500"><?= htmlspecialchars($activity['admin_email'] ?? '') ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                <?= htmlspecialchars($activity['action_type']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($activity['description'] ?? 'N/A') ?></td>
                        <td class="px-6 py-4 text-gray-600"><?= date('M j, Y g:i A', strtotime($activity['created_at'])) ?></td>
                        <td class="px-6 py-4 font-mono text-xs text-gray-600"><?= htmlspecialchars($activity['ip_address'] ?? 'N/A') ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-between">
            <div class="text-sm text-gray-600">
                Page <?= $page ?> of <?= $totalPages ?>
            </div>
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

<?php $layout->renderFooter(); ?>
