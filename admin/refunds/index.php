<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Refund Management')
       ->setPageDescription('Manage and track all payment refunds')
       ->setSidebarActive('refunds')
       ->addBreadcrumb('Refunds');

// Get all refunds with pagination
$page = (int)($_GET['page'] ?? 1);
$limit = 25;
$offset = ($page - 1) * $limit;

$refunds = [];
$totalRefunds = 0;

try {
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM payment_refunds");
    $totalRefunds = $stmt->fetch()['cnt'] ?? 0;

    $stmt = $pdo->prepare("
        SELECT pr.*, p.reference, p.amount as payment_amount, u.name, u.email
        FROM payment_refunds pr
        LEFT JOIN payments p ON pr.payment_id = p.id
        LEFT JOIN users u ON p.user_id = u.id
        ORDER BY pr.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$limit, $offset]);
    $refunds = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Refunds list error: " . $e->getMessage());
}

$totalPages = ceil($totalRefunds / $limit);

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Stats -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="undo-2" class="w-6 h-6 text-blue-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Total Refunds</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($totalRefunds) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="check-circle" class="w-6 h-6 text-green-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Processed</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($totalRefunds) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="wallet" class="w-6 h-6 text-purple-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Total Amount</p>
            <p class="text-3xl font-bold text-gray-900">N$ <?= number_format(array_sum(array_column($refunds, 'refund_amount')), 0) ?></p>
        </div>
    </div>

    <!-- Refunds Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-bold text-gray-900">Refund History</h2>
            <p class="text-sm text-gray-500 mt-1">Showing <?= count($refunds) ?> of <?= number_format($totalRefunds) ?> refunds</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Payment Ref</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">User</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Original Amount</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Refund Amount</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Reason</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($refunds)): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center">
                            <i data-lucide="inbox" class="w-12 h-12 text-gray-400 mx-auto mb-4"></i>
                            <p class="text-gray-500 font-medium">No refunds processed yet</p>
                        </td>
                    </tr>
                    <?php else: foreach ($refunds as $refund): ?>
                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                        <td class="px-6 py-4 font-semibold"><?= htmlspecialchars($refund['reference'] ?? 'N/A') ?></td>
                        <td class="px-6 py-4">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($refund['name'] ?? 'Unknown') ?></div>
                            <div class="text-xs text-gray-500"><?= htmlspecialchars($refund['email'] ?? '') ?></div>
                        </td>
                        <td class="px-6 py-4 font-bold">N$ <?= number_format($refund['payment_amount'], 2) ?></td>
                        <td class="px-6 py-4 font-bold text-green-600">-N$ <?= number_format($refund['refund_amount'], 2) ?></td>
                        <td class="px-6 py-4"><?= htmlspecialchars($refund['reason'] ?? 'N/A') ?></td>
                        <td class="px-6 py-4"><?= date('M j, Y', strtotime($refund['created_at'])) ?></td>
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
