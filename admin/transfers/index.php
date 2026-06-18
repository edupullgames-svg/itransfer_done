<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Transfer Management')
       ->setPageDescription('Track and manage all transfer requests')
       ->setSidebarActive('transfers')
       ->addBreadcrumb('Transfers');

// Pagination
$page = (int)($_GET['page'] ?? 1);
$limit = 25;
$offset = ($page - 1) * $limit;

// Filters
$statusFilter = $_GET['status'] ?? '';
$searchTerm = $_GET['search'] ?? '';
$regionFilter = $_GET['region'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

// Build WHERE clause
$whereConditions = [];
$params = [];

if (!empty($statusFilter)) {
    $whereConditions[] = "tr.status = ?";
    $params[] = $statusFilter;
}

if (!empty($searchTerm)) {
    $whereConditions[] = "(u.name LIKE ? OR u.email LIKE ? OR tr.id LIKE ?)";
    $search_param = "%{$searchTerm}%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
}

if (!empty($regionFilter)) {
    $whereConditions[] = "(tr.current_region_id = ? OR tr.desired_region_id = ?)";
    $params[] = $regionFilter;
    $params[] = $regionFilter;
}

if (!empty($dateFrom)) {
    $whereConditions[] = "DATE(tr.created_at) >= ?";
    $params[] = $dateFrom;
}

if (!empty($dateTo)) {
    $whereConditions[] = "DATE(tr.created_at) <= ?";
    $params[] = $dateTo;
}

$whereSQL = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Get total count
$countStmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM transfer_requests tr LEFT JOIN users u ON tr.user_id = u.id $whereSQL");
$countStmt->execute($params);
$totalTransfers = $countStmt->fetch()['cnt'] ?? 0;
$totalPages = ceil($totalTransfers / $limit);

// Get transfers with full data
$transfers = [];
try {
    $stmt = $pdo->prepare("
        SELECT tr.id, tr.status, tr.created_at, tr.is_featured, tr.view_count,
               tr.current_school, tr.current_region, tr.current_circuit,
               tr.desired_school, tr.desired_region, tr.desired_circuit,
               tr.subjects, tr.grades, tr.notes,
               u.id as user_id, u.name, u.email, u.phone, u.selected_package,
               cr.name as current_region_name,
               dr.name as desired_region_name
        FROM transfer_requests tr
        LEFT JOIN users u ON tr.user_id = u.id
        LEFT JOIN regions cr ON tr.current_region_id = cr.id
        LEFT JOIN regions dr ON tr.desired_region_id = dr.id
        $whereSQL
        ORDER BY tr.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute(array_merge($params, [$limit, $offset]));
    $transfers = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Transfer list error: " . $e->getMessage());
}

// Get stats
$stats = [];
try {
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total,
            COUNT(CASE WHEN status = 'active' THEN 1 END) as active,
            COUNT(CASE WHEN status = 'matched' THEN 1 END) as matched,
            COUNT(CASE WHEN status = 'completed' OR status = 'successful' THEN 1 END) as completed,
            COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled,
            COUNT(CASE WHEN status = 'expired' THEN 1 END) as expired,
            COUNT(CASE WHEN is_featured = 1 THEN 1 END) as featured
        FROM transfer_requests
    ");
    $stats = $stmt->fetch();
} catch (Exception $e) {
    error_log("Transfer stats error: " . $e->getMessage());
}

// Get regions for filter dropdown
$regions = [];
try {
    $stmt = $pdo->query("SELECT id, name FROM regions ORDER BY name");
    $regions = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Regions error: " . $e->getMessage());
}

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Stats Overview -->
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-4">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="flex items-center justify-between mb-2">
                <div class="w-10 h-10 bg-emerald-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="repeat" class="w-5 h-5 text-emerald-600"></i>
                </div>
            </div>
            <p class="text-xs text-gray-600 font-medium mb-1">Total</p>
            <p class="text-2xl font-bold text-gray-900"><?= number_format($stats['total'] ?? 0) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="flex items-center justify-between mb-2">
                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="activity" class="w-5 h-5 text-blue-600"></i>
                </div>
            </div>
            <p class="text-xs text-gray-600 font-medium mb-1">Active</p>
            <p class="text-2xl font-bold text-gray-900"><?= number_format($stats['active'] ?? 0) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="flex items-center justify-between mb-2">
                <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="git-merge" class="w-5 h-5 text-purple-600"></i>
                </div>
            </div>
            <p class="text-xs text-gray-600 font-medium mb-1">Matched</p>
            <p class="text-2xl font-bold text-gray-900"><?= number_format($stats['matched'] ?? 0) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="flex items-center justify-between mb-2">
                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="check-circle" class="w-5 h-5 text-green-600"></i>
                </div>
            </div>
            <p class="text-xs text-gray-600 font-medium mb-1">Completed</p>
            <p class="text-2xl font-bold text-gray-900"><?= number_format($stats['completed'] ?? 0) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="flex items-center justify-between mb-2">
                <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="x-circle" class="w-5 h-5 text-red-600"></i>
                </div>
            </div>
            <p class="text-xs text-gray-600 font-medium mb-1">Cancelled</p>
            <p class="text-2xl font-bold text-gray-900"><?= number_format($stats['cancelled'] ?? 0) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="flex items-center justify-between mb-2">
                <div class="w-10 h-10 bg-gray-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="clock" class="w-5 h-5 text-gray-600"></i>
                </div>
            </div>
            <p class="text-xs text-gray-600 font-medium mb-1">Expired</p>
            <p class="text-2xl font-bold text-gray-900"><?= number_format($stats['expired'] ?? 0) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="flex items-center justify-between mb-2">
                <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="star" class="w-5 h-5 text-yellow-600"></i>
                </div>
            </div>
            <p class="text-xs text-gray-600 font-medium mb-1">Featured</p>
            <p class="text-2xl font-bold text-gray-900"><?= number_format($stats['featured'] ?? 0) ?></p>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <form method="GET" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-6 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Search</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($searchTerm) ?>" 
                           placeholder="ID or user name..." 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="">All Status</option>
                        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="matched" <?= $statusFilter === 'matched' ? 'selected' : '' ?>>Matched</option>
                        <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        <option value="expired" <?= $statusFilter === 'expired' ? 'selected' : '' ?>>Expired</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Region</label>
                    <select name="region" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="">All Regions</option>
                        <?php foreach ($regions as $region): ?>
                        <option value="<?= $region['id'] ?>" <?= $regionFilter == $region['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($region['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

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

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="search" class="w-4 h-4"></i> Filter
                    </button>
                    <a href="<?= BASE_PATH ?>/admin/transfers/index.php" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                        Reset
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Transfers Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 border-b border-gray-200 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Transfer Requests</h2>
                <p class="text-sm text-gray-500 mt-1">Showing <?= count($transfers) ?> of <?= number_format($totalTransfers) ?> transfers</p>
            </div>
            <button onclick="exportTransfers()" class="px-4 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                <i data-lucide="download" class="w-4 h-4"></i> Export
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">ID</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">User</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">From</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">To</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Subjects</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Status</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Views</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Created</th>
                        <th class="px-6 py-4 text-right font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transfers)): ?>
                    <tr>
                        <td colspan="9" class="px-6 py-12 text-center">
                            <i data-lucide="inbox" class="w-12 h-12 text-gray-400 mx-auto mb-4"></i>
                            <p class="text-gray-500 font-medium">No transfers found</p>
                            <p class="text-sm text-gray-400 mt-1">Try adjusting your filters</p>
                        </td>
                    </tr>
                    <?php else: foreach ($transfers as $transfer): ?>
                    <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-gray-900">#<?= $transfer['id'] ?></span>
                                <?php if ($transfer['is_featured']): ?>
                                <span class="px-2 py-0.5 bg-yellow-100 text-yellow-800 text-xs font-semibold rounded">Featured</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($transfer['name'] ?? 'Unknown') ?></div>
                            <div class="text-xs text-gray-500"><?= htmlspecialchars($transfer['email'] ?? '') ?></div>
                            <span class="inline-block mt-1 px-2 py-0.5 bg-gray-100 text-gray-600 text-xs rounded">
                                <?= ucfirst($transfer['selected_package'] ?? 'free') ?>
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-gray-900"><?= htmlspecialchars($transfer['current_region_name'] ?? $transfer['current_region'] ?? 'N/A') ?></div>
                            <div class="text-xs text-gray-500"><?= htmlspecialchars($transfer['current_circuit'] ?? '') ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-gray-900"><?= htmlspecialchars($transfer['desired_region_name'] ?? $transfer['desired_region'] ?? 'N/A') ?></div>
                            <div class="text-xs text-gray-500"><?= htmlspecialchars($transfer['desired_circuit'] ?? '') ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <?php 
                            $subjects = $transfer['subjects'] ? json_decode($transfer['subjects'], true) : [];
                            if (is_array($subjects) && !empty($subjects)):
                            ?>
                            <div class="flex flex-wrap gap-1">
                                <?php foreach (array_slice($subjects, 0, 2) as $subject): ?>
                                <span class="px-2 py-0.5 bg-blue-50 text-blue-700 text-xs rounded"><?= htmlspecialchars($subject) ?></span>
                                <?php endforeach; ?>
                                <?php if (count($subjects) > 2): ?>
                                <span class="px-2 py-0.5 bg-gray-100 text-gray-600 text-xs rounded">+<?= count($subjects) - 2 ?></span>
                                <?php endif; ?>
                            </div>
                            <?php else: ?>
                            <span class="text-gray-400">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold
                                <?php
                                switch($transfer['status']) {
                                    case 'active': echo 'bg-blue-100 text-blue-800'; break;
                                    case 'matched': echo 'bg-purple-100 text-purple-800'; break;
                                    case 'completed': 
                                    case 'successful': echo 'bg-green-100 text-green-800'; break;
                                    case 'cancelled': echo 'bg-red-100 text-red-800'; break;
                                    case 'expired': echo 'bg-gray-100 text-gray-800'; break;
                                    default: echo 'bg-yellow-100 text-yellow-800';
                                }
                                ?>">
                                <?= ucfirst($transfer['status']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-600">
                            <div class="flex items-center gap-1">
                                <i data-lucide="eye" class="w-3 h-3"></i>
                                <?= number_format($transfer['view_count'] ?? 0) ?>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-gray-600"><?= date('M j, Y', strtotime($transfer['created_at'])) ?></td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="<?= BASE_PATH ?>/admin/transfers/detail.php?id=<?= $transfer['id'] ?>" 
                                   class="px-3 py-2 text-gray-600 hover:bg-gray-100 rounded-lg transition-colors" title="View">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </a>
                                <a href="<?= BASE_PATH ?>/admin/users/edit.php?id=<?= $transfer['user_id'] ?>" 
                                   class="px-3 py-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Edit User">
                                    <i data-lucide="user" class="w-4 h-4"></i>
                                </a>
                                <?php if ($transfer['status'] === 'active'): ?>
                                <button onclick="cancelTransfer(<?= $transfer['id'] ?>)" 
                                        class="px-3 py-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Cancel">
                                    <i data-lucide="x" class="w-4 h-4"></i>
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
            <div class="text-sm text-gray-600">
                Page <?= $page ?> of <?= $totalPages ?>
            </div>
            <div class="flex gap-2">
                <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($searchTerm) ?>&status=<?= $statusFilter ?>&region=<?= $regionFilter ?>" 
                   class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">Previous</a>
                <?php endif; ?>
                
                <?php 
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $page + 2);
                for ($i = $startPage; $i <= $endPage; $i++): 
                ?>
                <a href="?page=<?= $i ?>&search=<?= urlencode($searchTerm) ?>&status=<?= $statusFilter ?>&region=<?= $regionFilter ?>" 
                   class="px-4 py-2 rounded-lg transition-colors <?= $page === $i ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
                    <?= $i ?>
                </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($searchTerm) ?>&status=<?= $statusFilter ?>&region=<?= $regionFilter ?>" 
                   class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">Next</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function cancelTransfer(transferId) {
    const reason = prompt('Reason for cancellation:');
    if (reason !== null) {
        fetch(`<?= BASE_PATH ?>/api/admin/transfers/cancel.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ transfer_id: transferId, reason: reason })
        })
        .then(r => r.json())
        .then(d => {
            showToast(d.message, d.success ? 'success' : 'error');
            if (d.success) location.reload();
        })
        .catch(e => showToast('Error cancelling transfer', 'error'));
    }
}

function exportTransfers() {
    const params = new URLSearchParams(window.location.search);
    params.set('export', 'csv');
    window.location.href = `<?= BASE_PATH ?>/api/admin/transfers/export.php?${params.toString()}`;
}
</script>

<?php $layout->renderFooter(); ?>
