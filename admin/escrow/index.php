<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Escrow Management')
       ->setPageDescription('Monitor and manage all escrow transactions')
       ->setSidebarActive('escrow')
       ->addBreadcrumb('Escrow');

// Pagination
$page = (int)($_GET['page'] ?? 1);
$limit = 25;
$offset = ($page - 1) * $limit;

// Filters
$statusFilter = $_GET['status'] ?? '';
$searchTerm = $_GET['search'] ?? '';

// Build WHERE clause
$whereConditions = [];
$params = [];

if (!empty($statusFilter)) {
    $whereConditions[] = "eo.status = ?";
    $params[] = $statusFilter;
}

if (!empty($searchTerm)) {
    $whereConditions[] = "(eo.offer_reference LIKE ? OR payer.name LIKE ? OR payee.name LIKE ?)";
    $search_param = "%{$searchTerm}%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
}

$whereSQL = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Get total count
$countStmt = $pdo->prepare("
    SELECT COUNT(*) as cnt FROM escrow_offers eo 
    LEFT JOIN users payer ON eo.payer_id = payer.id 
    LEFT JOIN users payee ON eo.payee_id = payee.id 
    $whereSQL
");
$countStmt->execute($params);
$totalEscrows = $countStmt->fetch()['cnt'] ?? 0;
$totalPages = ceil($totalEscrows / $limit);

// Get escrows
$escrows = [];
try {
    $stmt = $pdo->prepare("
        SELECT eo.id, eo.offer_reference, eo.amount, eo.status, eo.created_at,
               payer.name as payer_name, payer.email as payer_email,
               payee.name as payee_name, payee.email as payee_email
        FROM escrow_offers eo
        LEFT JOIN users payer ON eo.payer_id = payer.id
        LEFT JOIN users payee ON eo.payee_id = payee.id
        $whereSQL
        ORDER BY eo.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute(array_merge($params, [$limit, $offset]));
    $escrows = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Escrow list error: " . $e->getMessage());
}

// Get stats
$stats = [];
try {
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
            COUNT(CASE WHEN status = 'payment_confirmed' THEN 1 END) as confirmed,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed,
            COALESCE(SUM(CASE WHEN status IN ('payment_confirmed', 'documents_pending') THEN amount ELSE 0 END), 0) as held_amount
        FROM escrow_offers
    ");
    $stats = $stmt->fetch();
} catch (Exception $e) {
    error_log("Escrow stats error: " . $e->getMessage());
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
                <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="shield" class="w-6 h-6 text-purple-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Total Escrows</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['total'] ?? 0) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="clock" class="w-6 h-6 text-yellow-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Pending</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['pending'] ?? 0) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-orange-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="check-square" class="w-6 h-6 text-orange-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Confirmed</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['confirmed'] ?? 0) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="check-circle" class="w-6 h-6 text-green-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Completed</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['completed'] ?? 0) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="wallet" class="w-6 h-6 text-blue-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Held Amount</p>
            <p class="text-2xl font-bold text-gray-900">N$ <?= number_format($stats['held_amount'] ?? 0, 0) ?></p>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <form method="GET" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Search</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($searchTerm) ?>" 
                           placeholder="Reference or user..." 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="">All Status</option>
                        <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="payment_confirmed" <?= $statusFilter === 'payment_confirmed' ? 'selected' : '' ?>>Payment Confirmed</option>
                        <option value="documents_pending" <?= $statusFilter === 'documents_pending' ? 'selected' : '' ?>>Documents Pending</option>
                        <option value="documents_verified" <?= $statusFilter === 'documents_verified' ? 'selected' : '' ?>>Documents Verified</option>
                        <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="disputed" <?= $statusFilter === 'disputed' ? 'selected' : '' ?>>Disputed</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="search" class="w-4 h-4"></i> Filter
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Escrows Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-bold text-gray-900">Escrow Transactions</h2>
            <p class="text-sm text-gray-500 mt-1">Showing <?= count($escrows) ?> of <?= number_format($totalEscrows) ?> escrows</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Reference</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Payer</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Payee</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Amount</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Status</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Created</th>
                        <th class="px-6 py-4 text-right font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($escrows)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center">
                            <i data-lucide="inbox" class="w-12 h-12 text-gray-400 mx-auto mb-4"></i>
                            <p class="text-gray-500 font-medium">No escrows found</p>
                        </td>
                    </tr>
                    <?php else: foreach ($escrows as $escrow): ?>
                    <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($escrow['offer_reference'] ?? 'N/A') ?></div>
                            <div class="text-xs text-gray-500">ID: <?= $escrow['id'] ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($escrow['payer_name'] ?? 'Unknown') ?></div>
                            <div class="text-xs text-gray-500"><?= htmlspecialchars($escrow['payer_email'] ?? '') ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($escrow['payee_name'] ?? 'Unknown') ?></div>
                            <div class="text-xs text-gray-500"><?= htmlspecialchars($escrow['payee_email'] ?? '') ?></div>
                        </td>
                        <td class="px-6 py-4 font-bold text-gray-900">N$ <?= number_format($escrow['amount'], 2) ?></td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold 
                                <?= $escrow['status'] === 'completed' ? 'bg-green-100 text-green-800' : ($escrow['status'] === 'disputed' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800') ?>">
                                <?= ucfirst(str_replace('_', ' ', $escrow['status'])) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-600"><?= date('M j, Y', strtotime($escrow['created_at'])) ?></td>
                        <td class="px-6 py-4 text-right">
                            <a href="<?= BASE_PATH ?>/admin/escrow/detail.php?id=<?= $escrow['id'] ?>" class="text-red-600 hover:text-red-700 font-semibold">
                                View
                            </a>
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
