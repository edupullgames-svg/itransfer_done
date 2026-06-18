<?php
/**
 * Admin Audit Logs - Professional Dashboard
 * Uses new AdminLayout system
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Audit Logs')
       ->setPageDescription('Track system activity and user actions')
       ->setSidebarActive('activity')
       ->addBreadcrumb('Audit Logs');

// Filter parameters
$actionFilter = $_GET['action'] ?? '';
$userFilter = $_GET['user'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 25;
$offset = ($page - 1) * $limit;

// Build query
$query = "
    SELECT l.*, u.name as user_name, u.email as user_email 
    FROM audit_logs l 
    LEFT JOIN users u ON l.user_id = u.id 
    WHERE 1=1
";
$params = [];

if ($actionFilter) {
    $query .= " AND l.action LIKE ?";
    $params[] = "%$actionFilter%";
}
if ($userFilter) {
    $query .= " AND (u.name LIKE ? OR u.email LIKE ?)";
    $params[] = "%$userFilter%";
    $params[] = "%$userFilter%";
}
if ($dateFrom) {
    $query .= " AND l.created_at >= ?";
    $params[] = $dateFrom . ' 00:00:00';
}
if ($dateTo) {
    $query .= " AND l.created_at <= ?";
    $params[] = $dateTo . ' 23:59:59';
}

// Count total for pagination
$countQuery = str_replace("l.*, u.name as user_name, u.email as user_email", "COUNT(*)", $query);
$countStmt = $pdo->prepare($countQuery);
$countStmt->execute($params);
$totalLogs = $countStmt->fetchColumn();
$totalPages = ceil($totalLogs / $limit);

// Fetch logs
$query .= " ORDER BY l.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $pdo->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->execute();
$logs = $stmt->fetchAll();

// Handle Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="audit_logs_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Time', 'User ID', 'User Name', 'Action', 'Entity Type', 'Entity ID', 'Details', 'IP Address']);
    
    foreach ($logs as $row) {
        fputcsv($output, [
            $row['id'],
            $row['created_at'],
            $row['user_id'],
            $row['user_name'],
            $row['action'],
            $row['entity_type'] ?? '',
            $row['entity_id'] ?? '',
            $row['details'] ?? '',
            $row['ip_address'] ?? ''
        ]);
    }
    fclose($output);
    exit;
}

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Header Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-sm text-gray-500">Showing <?= number_format(count($logs)) ?> of <?= number_format($totalLogs) ?> total entries</p>
        </div>
        <button onclick="exportLogs()" class="px-4 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
            <i data-lucide="download" class="w-4 h-4"></i> Export CSV
        </button>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Action</label>
                <input type="text" name="action" value="<?= htmlspecialchars($actionFilter) ?>" placeholder="e.g. login, update" 
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">User</label>
                <input type="text" name="user" value="<?= htmlspecialchars($userFilter) ?>" placeholder="Name or Email" 
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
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
                <a href="<?= BASE_PATH ?>/admin/audit_logs" class="px-4 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Logs Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Time</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">User</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Action</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Entity</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Details</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center">
                            <i data-lucide="file-text" class="w-12 h-12 text-gray-400 mx-auto mb-4"></i>
                            <p class="text-gray-500 font-medium">No audit logs found</p>
                        </td>
                    </tr>
                    <?php else: foreach ($logs as $log): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4 text-gray-500 whitespace-nowrap">
                            <?= date('M j, Y H:i:s', strtotime($log['created_at'])) ?>
                        </td>
                        <td class="px-6 py-4">
                            <?php if ($log['user_name']): ?>
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($log['user_name']) ?></div>
                            <div class="text-xs text-gray-500"><?= htmlspecialchars($log['user_email']) ?></div>
                            <?php else: ?>
                            <span class="text-gray-400 italic">System</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">
                                <?= htmlspecialchars($log['action']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-600">
                            <?php if (!empty($log['entity_type'])): ?>
                            <span class="px-2 py-1 bg-gray-100 rounded text-xs font-medium">
                                <?= htmlspecialchars($log['entity_type']) ?> #<?= htmlspecialchars($log['entity_id'] ?? '') ?>
                            </span>
                            <?php else: ?>
                            <span class="text-gray-300">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 text-gray-500 max-w-xs truncate" title="<?= htmlspecialchars($log['details'] ?? '') ?>">
                            <?= htmlspecialchars($log['details'] ?? '-') ?>
                        </td>
                        <td class="px-6 py-4 text-gray-500 font-mono text-xs">
                            <?= htmlspecialchars($log['ip_address'] ?? '-') ?>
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
                <?php
                $queryParams = $_GET;
                $queryParams['page'] = max(1, $page - 1);
                $prevUrl = '?' . http_build_query($queryParams);
                $queryParams['page'] = min($totalPages, $page + 1);
                $nextUrl = '?' . http_build_query($queryParams);
                ?>
                <a href="<?= $prevUrl ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors <?= $page <= 1 ? 'opacity-50 pointer-events-none' : '' ?>">Previous</a>
                <a href="<?= $nextUrl ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors <?= $page >= $totalPages ? 'opacity-50 pointer-events-none' : '' ?>">Next</a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function exportLogs() {
    const params = new URLSearchParams(window.location.search);
    params.set('export', 'csv');
    window.location.href = '?' + params.toString();
}
</script>

<?php $layout->renderFooter(); ?>
