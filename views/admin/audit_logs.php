<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

// Ensure admin access
if (!Auth::check() || Auth::user()['role'] !== 'admin') {
    header('Location: ' . BASE_PATH . '/admin');
    exit;
}

// Filter parameters
$actionFilter = $_GET['action'] ?? '';
$userFilter = $_GET['user'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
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
$countStmt = $pdo->prepare(str_replace("l.*, u.name as user_name, u.email as user_email", "COUNT(*)", $query));
$countStmt->execute($params);
$totalLogs = $countStmt->fetchColumn();
$totalPages = ceil($totalLogs / $limit);

// Fetch logs
$query .= " ORDER BY l.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $pdo->prepare($query);
// Bind params manually because LIMIT/OFFSET need integers
foreach ($params as $key => $value) {
    $stmt->bindValue($key + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->execute();
$logs = $stmt->fetchAll();

$pageTitle = 'Audit Logs';
ob_start();
?>

<div class="mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Audit Logs</h1>
        <p class="text-gray-600">Track system activity and user actions.</p>
    </div>
    <div class="flex gap-2">
        <button onclick="exportLogs()" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition flex items-center gap-2">
            <i data-lucide="download" class="w-4 h-4"></i>
            Export CSV
        </button>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 mb-6">
    <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Action</label>
            <input type="text" name="action" value="<?= htmlspecialchars($actionFilter) ?>" placeholder="e.g. login" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">User</label>
            <input type="text" name="user" value="<?= htmlspecialchars($userFilter) ?>" placeholder="Name or Email" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">From Date</label>
            <input type="date" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">To Date</label>
            <input type="date" name="date_to" value="<?= htmlspecialchars($dateTo) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
        </div>
        <div class="flex items-end">
            <button type="submit" class="w-full px-4 py-2 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 transition">
                Filter Logs
            </button>
        </div>
    </form>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="px-6 py-4 font-semibold text-gray-900">Time</th>
                    <th class="px-6 py-4 font-semibold text-gray-900">User</th>
                    <th class="px-6 py-4 font-semibold text-gray-900">Action</th>
                    <th class="px-6 py-4 font-semibold text-gray-900">Entity</th>
                    <th class="px-6 py-4 font-semibold text-gray-900">Details</th>
                    <th class="px-6 py-4 font-semibold text-gray-900">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-gray-500">No audit logs found matching your criteria.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 text-gray-500 whitespace-nowrap">
                                <?= date('M j, Y H:i:s', strtotime($log['created_at'])) ?>
                            </td>
                            <td class="px-6 py-4">
                                <?php if ($log['user_name']): ?>
                                    <div class="font-medium text-gray-900"><?= htmlspecialchars($log['user_name']) ?></div>
                                    <div class="text-xs text-gray-500"><?= htmlspecialchars($log['user_email']) ?></div>
                                <?php else: ?>
                                    <span class="text-gray-400 italic">System / Guest</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 bg-blue-50 text-blue-700 rounded text-xs font-semibold border border-blue-100">
                                    <?= htmlspecialchars($log['action']) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-gray-600">
                                <?php if ($log['entity_type']): ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-1 bg-gray-100 rounded text-xs font-medium">
                                        <?= htmlspecialchars($log['entity_type']) ?>
                                        <span class="text-gray-400">#<?= htmlspecialchars($log['entity_id']) ?></span>
                                    </span>
                                <?php else: ?>
                                    <span class="text-gray-300">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-gray-500 max-w-xs truncate" title="<?= htmlspecialchars($log['details']) ?>">
                                <?= htmlspecialchars($log['details']) ?>
                            </td>
                            <td class="px-6 py-4 text-gray-500 font-mono text-xs">
                                <?= htmlspecialchars($log['ip_address']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <div class="px-6 py-4 border-t border-gray-200 flex flex-col sm:flex-row justify-between items-center gap-4">
        <p class="text-sm text-gray-600">
            Showing <span class="font-medium"><?= count($logs) ?></span> of <span class="font-medium"><?= $totalLogs ?></span> logs
        </p>
        <div class="flex gap-2">
            <?php
            $queryParams = $_GET;
            $queryParams['page'] = max(1, $page - 1);
            $prevUrl = '?' . http_build_query($queryParams);
            
            $queryParams['page'] = min($totalPages, $page + 1);
            $nextUrl = '?' . http_build_query($queryParams);
            ?>
            <a href="<?= $prevUrl ?>" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 <?= $page <= 1 ? 'opacity-50 pointer-events-none' : '' ?>">
                Previous
            </a>
            <a href="<?= $nextUrl ?>" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 <?= $page >= $totalPages ? 'opacity-50 pointer-events-none' : '' ?>">
                Next
            </a>
        </div>
    </div>
</div>

<script>
function exportLogs() {
    const params = new URLSearchParams(window.location.search);
    params.set('export', 'csv');
    window.location.href = '?' + params.toString();
}
</script>

<?php
// Handle Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    ob_end_clean(); // Clear buffer
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="audit_logs_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Time', 'User ID', 'User Name', 'Action', 'Entity Type', 'Entity ID', 'Details', 'IP Address']);
    
    // Re-run query without limit for export
    // Note: In production, you might want to limit export size or stream it
    $exportStmt = $pdo->prepare(str_replace("LIMIT ? OFFSET ?", "", $query));
    // Bind params again (excluding limit/offset)
    $exportParams = array_slice($params, 0, -2);
    $exportStmt->execute($exportParams);
    
    while ($row = $exportStmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            $row['id'],
            $row['created_at'],
            $row['user_id'],
            $row['user_name'],
            $row['action'],
            $row['entity_type'],
            $row['entity_id'],
            $row['details'],
            $row['ip_address']
        ]);
    }
    fclose($output);
    exit;
}

$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_new.php';
?>
