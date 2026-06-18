<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

Auth::requireFinancialAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Payment Management')
       ->setPageDescription('Review, approve, and manage all platform payments')
       ->setSidebarActive('payments')
       ->addBreadcrumb('Payments');

$debugInfo = [];
$debugInfo['php_errors'] = [];

// Pagination
$page = (int)($_GET['page'] ?? 1);
$limit = (int)($_GET['limit'] ?? 25);
$offset = ($page - 1) * $limit;

// Filters
$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$methodFilter = $_GET['method'] ?? '';
$planFilter = $_GET['plan'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$staleDays = isset($_GET['stale']) ? (int)$_GET['stale'] : 0;

// Build WHERE clause
$whereConditions = [];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(
        COALESCE(u.name, 'Unknown') LIKE ? OR 
        COALESCE(u.email, '') LIKE ? OR 
        COALESCE(p.reference, p.transaction_reference, '') LIKE ? OR 
        COALESCE(p.transaction_id, '') LIKE ?
    )";
    $search_param = "%{$search}%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
}

if (!empty($statusFilter)) {
    if ($statusFilter === 'pending') {
        // Combine pending and pending_verification for the default pending filter
        $whereConditions[] = "(p.status = 'pending' OR p.status = 'pending_verification')";
        if ($staleDays > 0) {
            $whereConditions[] = "p.created_at < DATE_SUB(NOW(), INTERVAL ? DAY)";
            $params[] = $staleDays;
        }
    } else {
        $whereConditions[] = "p.status = ?";
        $params[] = $statusFilter;
    }
} elseif ($staleDays > 0) {
    // If no status is filtered but stale is requested, assume we want stale pending items
    $whereConditions[] = "(p.status = 'pending' OR p.status = 'pending_verification')";
    $whereConditions[] = "p.created_at < DATE_SUB(NOW(), INTERVAL ? DAY)";
    $params[] = $staleDays;
}

if (!empty($methodFilter)) {
    $whereConditions[] = "p.payment_method = ?";
    $params[] = $methodFilter;
}

if (!empty($planFilter)) {
    $whereConditions[] = "(p.plan_type = ? OR u.selected_package = ?)";
    $params[] = $planFilter;
    $params[] = $planFilter;
}

if (!empty($dateFrom)) {
    $whereConditions[] = "DATE(p.created_at) >= ?";
    $params[] = $dateFrom;
}

if (!empty($dateTo)) {
    $whereConditions[] = "DATE(p.created_at) <= ?";
    $params[] = $dateTo;
}

$whereSQL = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

$debugInfo['where_sql'] = $whereSQL;
$debugInfo['params'] = $params;

// Get total count
$countQuery = "SELECT COUNT(*) as cnt FROM payments p LEFT JOIN users u ON p.user_id = u.id $whereSQL";
$debugInfo['count_query'] = $countQuery;

try {
    $countStmt = $pdo->prepare($countQuery);
    $countStmt->execute($params);
    $totalPayments = $countStmt->fetch()['cnt'] ?? 0;
    $debugInfo['total_payments'] = $totalPayments;
} catch (Exception $e) {
    $debugInfo['count_error'] = $e->getMessage();
    $totalPayments = 0;
}
$totalPages = ceil($totalPayments / $limit);

$payments = [];

$mainQuery = "
    SELECT 
        p.*,
        COALESCE(u.name, 'Deleted User') as user_name, 
        COALESCE(u.email, 'N/A') as user_email, 
        u.selected_package,
        u.subscription_plan,
        u.payment_status as user_payment_status,
        u.account_status,
        admin.name as approved_by_name
    FROM payments p 
    LEFT JOIN users u ON p.user_id = u.id 
    LEFT JOIN users admin ON p.approved_by = admin.id
    $whereSQL
    ORDER BY 
        CASE WHEN p.status IN ('pending', 'pending_verification') THEN 0 ELSE 1 END,
        p.created_at DESC 
    LIMIT ? OFFSET ?
";
$debugInfo['main_query'] = $mainQuery;

try {
    $stmt = $pdo->prepare($mainQuery);
    $executeParams = array_merge($params, [$limit, $offset]);
    $debugInfo['execute_params'] = $executeParams;
    $stmt->execute($executeParams);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $debugInfo['payments_count'] = count($payments);
    $debugInfo['query_success'] = true;
} catch (Exception $e) {
    $debugInfo['query_error'] = $e->getMessage();
    $debugInfo['query_success'] = false;
    error_log("Payment list error: " . $e->getMessage());
}

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="payments_export_' . date('Y-m-d_H-i-s') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // CSV Headers
    fputcsv($output, [
        'Payment ID',
        'Reference',
        'User Name',
        'User Email',
        'Amount',
        'Plan Type',
        'Payment Method',
        'Status',
        'Transaction ID',
        'Created At',
        'Approved At',
        'Approved By'
    ]);
    
    // Write payment data
    foreach ($payments as $payment) {
        fputcsv($output, [
            $payment['id'],
            $payment['reference'] ?: $payment['transaction_reference'],
            $payment['user_name'],
            $payment['user_email'],
            $payment['amount'],
            $payment['plan_type'] ?: $payment['selected_package'],
            $payment['payment_method'],
            $payment['status'],
            $payment['transaction_id'] ?: 'N/A',
            $payment['created_at'],
            $payment['approved_at'] ?: 'N/A',
            $payment['approved_by_name'] ?: 'N/A'
        ]);
    }
    
    fclose($output);
    exit;
}


$stats = [
    'pending_count' => 0, 'pending_total' => 0,
    'approved_count' => 0, 'approved_total' => 0,
    'rejected_count' => 0, 'rejected_total' => 0,
    'refunded_count' => 0, 'refunded_total' => 0,
    'cancelled_count' => 0, 'cancelled_total' => 0,
    'today_count' => 0, 'today_total' => 0,
    'month_count' => 0, 'month_total' => 0,
    'week_count' => 0, 'week_total' => 0,
    'year_total' => 0, 'year_count' => 0,
    'conversion_rate' => 0, 'avg_transaction' => 0,
    'total_count' => 0,
    'stale_pending_count' => 0 // Added for stale pending payments
];
try {
    // Updated query to include stale pending count
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_count,
            COUNT(CASE WHEN status IN ('pending', 'pending_verification') THEN 1 END) as pending_count,
            COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_count,
            COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_count,
            COUNT(CASE WHEN status = 'refunded' THEN 1 END) as refunded_count,
            COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_count,
            COALESCE(SUM(CASE WHEN status IN ('pending', 'pending_verification') THEN amount ELSE 0 END), 0) as pending_total,
            COALESCE(SUM(CASE WHEN status = 'approved' THEN amount ELSE 0 END), 0) as approved_total,
            COALESCE(SUM(CASE WHEN status = 'rejected' THEN amount ELSE 0 END), 0) as rejected_total,
            COALESCE(SUM(CASE WHEN status = 'refunded' THEN amount ELSE 0 END), 0) as refunded_total,
            COALESCE(SUM(CASE WHEN status = 'cancelled' THEN amount ELSE 0 END), 0) as cancelled_total,
            COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END) as today_count,
            COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() AND status = 'approved' THEN amount ELSE 0 END), 0) as today_total,
            COUNT(CASE WHEN created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 END) as week_count,
            COALESCE(SUM(CASE WHEN created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND status = 'approved' THEN amount ELSE 0 END), 0) as week_total,
            COUNT(CASE WHEN MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) THEN 1 END) as month_count,
            COALESCE(SUM(CASE WHEN MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) AND status = 'approved' THEN amount ELSE 0 END), 0) as month_total,
            COUNT(CASE WHEN YEAR(created_at) = YEAR(CURDATE()) THEN 1 END) as year_count,
            COALESCE(SUM(CASE WHEN YEAR(created_at) = YEAR(CURDATE()) AND status = 'approved' THEN amount ELSE 0 END), 0) as year_total,
            COALESCE(AVG(CASE WHEN status = 'approved' THEN amount END), 0) as avg_transaction,
            COUNT(CASE WHEN (status = 'pending' OR status = 'pending_verification') AND created_at < DATE_SUB(NOW(), INTERVAL 48 HOUR) THEN 1 END) as stale_pending_count
        FROM payments
    ");
    $result = $stmt->fetch();
    if ($result) {
        $stats = array_merge($stats, $result);
        // Calculate conversion rate
        $totalProcessed = $stats['approved_count'] + $stats['rejected_count'];
        $stats['conversion_rate'] = $totalProcessed > 0 ? round(($stats['approved_count'] / $totalProcessed) * 100, 1) : 0;
    }
    $debugInfo['stats_success'] = true;
} catch (Exception $e) {
    $debugInfo['stats_error'] = $e->getMessage();
    error_log("Payment stats error: " . $e->getMessage());
}

$paymentMethods = [];
try {
    $stmt = $pdo->query("SELECT DISTINCT payment_method FROM payments WHERE payment_method IS NOT NULL AND payment_method != '' ORDER BY payment_method");
    $paymentMethods = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    // Fallback to default methods
    $paymentMethods = ['Bank Transfer', 'FNB eWallet', 'Bank Windhoek EasyWallet', 'Standard Bank BlueVoucher', 'Nedbank Money'];
}

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Debug Panel - Remove after fixing -->
    <?php if (isset($_GET['debug']) || $debugInfo['query_success'] === false || count($payments) === 0): ?>
    <div class="bg-yellow-50 border border-yellow-300 rounded-xl p-5">
        <h3 class="font-bold text-yellow-800 mb-3 flex items-center gap-2">
            <i data-lucide="bug" class="w-5 h-5"></i> Debug Information
        </h3>
        <div class="text-sm text-yellow-900 space-y-2">
            <p><strong>Total Payments Found:</strong> <?= $debugInfo['total_payments'] ?? 'N/A' ?></p>
            <p><strong>Payments Returned:</strong> <?= $debugInfo['payments_count'] ?? 'N/A' ?></p>
            <p><strong>Query Success:</strong> <?= ($debugInfo['query_success'] ?? false) ? 'Yes' : 'No' ?></p>
            <?php if (isset($debugInfo['query_error'])): ?>
            <p class="text-red-700"><strong>Query Error:</strong> <?= htmlspecialchars($debugInfo['query_error']) ?></p>
            <?php endif; ?>
            <?php if (isset($debugInfo['count_error'])): ?>
            <p class="text-red-700"><strong>Count Error:</strong> <?= htmlspecialchars($debugInfo['count_error']) ?></p>
            <?php endif; ?>
            <details class="mt-3">
                <summary class="cursor-pointer font-semibold">Show Full Debug Data</summary>
                <pre class="mt-2 p-3 bg-yellow-100 rounded text-xs overflow-x-auto"><?= htmlspecialchars(json_encode($debugInfo, JSON_PRETTY_PRINT)) ?></pre>
            </details>
            <?php if (count($payments) > 0): ?>
            <details class="mt-3">
                <summary class="cursor-pointer font-semibold">Show First Payment Data</summary>
                <pre class="mt-2 p-3 bg-yellow-100 rounded text-xs overflow-x-auto"><?= htmlspecialchars(json_encode($payments[0], JSON_PRETTY_PRINT)) ?></pre>
            </details>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Quick Status Filter Tabs -->
    <div class="flex flex-wrap gap-2">
        <a href="<?= BASE_PATH ?>/admin/payments" 
           class="px-4 py-2 rounded-lg font-semibold text-sm transition-colors <?= empty($statusFilter) && $staleDays == 0 ? 'bg-gray-900 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' ?>">
            All (<?= $stats['total_count'] ?>)
        </a>
        <a href="<?= BASE_PATH ?>/admin/payments?status=pending" 
           class="px-4 py-2 rounded-lg font-semibold text-sm transition-colors flex items-center gap-2 <?= ($statusFilter === 'pending' && $staleDays == 0) ? 'bg-amber-500 text-white' : 'bg-white text-amber-700 border border-amber-300 hover:bg-amber-50' ?>">
            <?php if ($stats['pending_count'] > 0): ?>
            <span class="relative flex h-2 w-2">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-amber-500"></span>
            </span>
            <?php endif; ?>
            Pending (<?= $stats['pending_count'] ?>)
        </a>
        <a href="<?= BASE_PATH ?>/admin/payments?status=approved" 
           class="px-4 py-2 rounded-lg font-semibold text-sm transition-colors <?= $statusFilter === 'approved' ? 'bg-emerald-500 text-white' : 'bg-white text-emerald-700 border border-emerald-300 hover:bg-emerald-50' ?>">
            Approved (<?= $stats['approved_count'] ?>)
        </a>
        <a href="<?= BASE_PATH ?>/admin/payments?status=rejected" 
           class="px-4 py-2 rounded-lg font-semibold text-sm transition-colors <?= $statusFilter === 'rejected' ? 'bg-red-500 text-white' : 'bg-white text-red-700 border border-red-300 hover:bg-red-50' ?>">
            Rejected (<?= $stats['rejected_count'] ?>)
        </a>
        <a href="<?= BASE_PATH ?>/admin/payments?status=cancelled" 
           class="px-4 py-2 rounded-lg font-semibold text-sm transition-colors <?= $statusFilter === 'cancelled' ? 'bg-gray-500 text-white' : 'bg-white text-gray-600 border border-gray-300 hover:bg-gray-50' ?>">
            Cancelled (<?= $stats['cancelled_count'] ?>)
        </a>
        <!-- Needs Attention filter -->
        <a href="<?= BASE_PATH ?>/admin/payments?status=pending&stale=48" 
           class="px-4 py-2 rounded-lg font-semibold text-sm transition-colors flex items-center gap-2 <?= ($statusFilter === 'pending' && $staleDays == 48) ? 'bg-red-600 text-white' : 'bg-white text-red-700 border border-red-300 hover:bg-red-50' ?>">
            <i data-lucide="alert-triangle" class="w-4 h-4"></i>
            Needs Attention (<?= $stats['stale_pending_count'] ?>)
        </a>
    </div>

    <!-- Stats Overview -->
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
        <!-- Pending -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 <?= $stats['pending_count'] > 0 ? 'ring-2 ring-amber-400 ring-offset-2' : '' ?>">
            <div class="flex items-center justify-between mb-3">
                <div class="w-10 h-10 bg-amber-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="clock" class="w-5 h-5 text-amber-600"></i>
                </div>
                <?php if ($stats['pending_count'] > 0): ?>
                <span class="relative flex h-3 w-3">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3 w-3 bg-amber-500"></span>
                </span>
                <?php endif; ?>
            </div>
            <p class="text-xs text-gray-500 font-medium uppercase tracking-wide">Pending</p>
            <p class="text-2xl font-bold text-gray-900"><?= number_format($stats['pending_count']) ?></p>
            <p class="text-sm text-amber-600 font-semibold">N$ <?= number_format($stats['pending_total'], 2) ?></p>
        </div>

        <!-- Approved -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <div class="flex items-center justify-between mb-3">
                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="check-circle" class="w-5 h-5 text-green-600"></i>
                </div>
            </div>
            <p class="text-xs text-gray-500 font-medium uppercase tracking-wide">Approved</p>
            <p class="text-2xl font-bold text-gray-900"><?= number_format($stats['approved_count']) ?></p>
            <p class="text-sm text-green-600 font-semibold">N$ <?= number_format($stats['approved_total'], 2) ?></p>
        </div>

        <!-- This Week -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <div class="flex items-center justify-between mb-3">
                <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="calendar-days" class="w-5 h-5 text-purple-600"></i>
                </div>
            </div>
            <p class="text-xs text-gray-500 font-medium uppercase tracking-wide">This Week</p>
            <p class="text-2xl font-bold text-gray-900"><?= number_format($stats['week_count']) ?></p>
            <p class="text-sm text-purple-600 font-semibold">N$ <?= number_format($stats['week_total'], 2) ?></p>
        </div>

        <!-- This Month -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <div class="flex items-center justify-between mb-3">
                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="calendar" class="w-5 h-5 text-blue-600"></i>
                </div>
            </div>
            <p class="text-xs text-gray-500 font-medium uppercase tracking-wide">This Month</p>
            <p class="text-2xl font-bold text-gray-900"><?= number_format($stats['month_count']) ?></p>
            <p class="text-sm text-blue-600 font-semibold">N$ <?= number_format($stats['month_total'], 2) ?></p>
        </div>

        <!-- Year to Date -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <div class="flex items-center justify-between mb-3">
                <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="trending-up" class="w-5 h-5 text-indigo-600"></i>
                </div>
            </div>
            <p class="text-xs text-gray-500 font-medium uppercase tracking-wide">Year to Date</p>
            <p class="text-2xl font-bold text-gray-900"><?= number_format($stats['year_count']) ?></p>
            <p class="text-sm text-indigo-600 font-semibold">N$ <?= number_format($stats['year_total'], 2) ?></p>
        </div>

        <!-- Conversion Rate & Avg Transaction -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <div class="flex items-center justify-between mb-3">
                <div class="w-10 h-10 bg-emerald-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="percent" class="w-5 h-5 text-emerald-600"></i>
                </div>
            </div>
            <p class="text-xs text-gray-500 font-medium uppercase tracking-wide">Conversion</p>
            <p class="text-2xl font-bold text-gray-900"><?= $stats['conversion_rate'] ?>%</p>
            <p class="text-sm text-emerald-600 font-semibold">Avg: N$ <?= number_format($stats['avg_transaction'], 2) ?></p>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-semibold text-gray-900">Advanced Filters</h3>
            <div class="flex gap-2">
                <button onclick="showSavedFilters()" class="px-3 py-1.5 text-sm bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 flex items-center gap-1.5">
                    <i data-lucide="bookmark" class="w-3.5 h-3.5"></i> Saved Filters
                </button>
                <button onclick="saveCurrentFilter()" class="px-3 py-1.5 text-sm bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 flex items-center gap-1.5">
                    <i data-lucide="save" class="w-3.5 h-3.5"></i> Save Current
                </button>
            </div>
        </div>
        
        <form method="GET" class="space-y-4">
            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5">Search</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                           placeholder="User name, email, ref..." 
                           class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5">Status</label>
                    <select name="status" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="">All Status</option>
                        <option value="pending" <?= ($statusFilter === 'pending' && $staleDays == 0) ? 'selected' : '' ?>>Pending</option>
                        <option value="pending_verification" <?= $statusFilter === 'pending_verification' ? 'selected' : '' ?>>Pending Verification</option>
                        <option value="clarification_requested" <?= $statusFilter === 'clarification_requested' ? 'selected' : '' ?>>Clarification Requested</option>
                        <option value="flagged" <?= $statusFilter === 'flagged' ? 'selected' : '' ?>>Flagged for Review</option>
                        <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>Approved</option>
                        <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                        <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5">Plan</label>
                    <select name="plan" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="">All Plans</option>
                        <option value="standard" <?= $planFilter === 'standard' ? 'selected' : '' ?>>Standard</option>
                        <option value="premium" <?= $planFilter === 'premium' ? 'selected' : '' ?>>Premium</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5">Method</label>
                    <select name="method" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="">All Methods</option>
                        <?php foreach ($paymentMethods as $method): ?>
                        <option value="<?= htmlspecialchars($method) ?>" <?= $methodFilter === $method ? 'selected' : '' ?>><?= htmlspecialchars($method) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5">Date Range</label>
                    <select id="date-range-preset" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent" onchange="applyDatePreset(this.value)">
                        <option value="">Custom Range</option>
                        <option value="today">Today</option>
                        <option value="yesterday">Yesterday</option>
                        <option value="last7">Last 7 Days</option>
                        <option value="last30">Last 30 Days</option>
                        <option value="thisMonth">This Month</option>
                        <option value="lastMonth">Last Month</option>
                        <option value="thisYear">This Year</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5">From</label>
                    <input type="date" id="date-from" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>" 
                           class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5">To</label>
                    <input type="date" id="date-to" name="date_to" value="<?= htmlspecialchars($dateTo) ?>" 
                           class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>
            </div>
            
            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2 bg-red-600 text-white text-sm font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center gap-1.5">
                    <i data-lucide="search" class="w-4 h-4"></i> Apply Filters
                </button>
                <a href="<?= BASE_PATH ?>/admin/payments/index.php" class="px-4 py-2 bg-gray-200 text-gray-600 text-sm font-semibold rounded-lg hover:bg-gray-300 transition-colors flex items-center gap-1.5">
                    <i data-lucide="x" class="w-4 h-4"></i> Clear All
                </a>
                <button type="button" onclick="exportToExcel()" class="ml-auto px-4 py-2 bg-green-600 text-white text-sm font-semibold rounded-lg hover:bg-green-700 transition-colors flex items-center gap-1.5">
                    <i data-lucide="download" class="w-4 h-4"></i> Export to Excel
                </button>
            </div>
        </form>
    </div>

    <!-- Payments Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-5 border-b border-gray-200">
            <div class="flex items-center justify-between flex-wrap gap-4">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Payments</h2>
                    <p class="text-sm text-gray-500">Showing <?= count($payments) ?> of <?= number_format($totalPayments) ?> payments</p>
                    <p id="bulk-selection-text" class="text-sm font-semibold text-blue-600 mt-1 hidden"></p>
                </div>
                <div class="flex gap-2 flex-wrap">
                    <!-- Professional bulk actions dropdown -->
                    <div class="relative" id="bulk-actions-container" style="display: none;">
                        <button id="bulk-actions-btn" class="px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-2">
                            <i data-lucide="layers" class="w-4 h-4"></i>
                            <span id="bulk-count">0</span> Selected
                            <i data-lucide="chevron-down" class="w-4 h-4"></i>
                        </button>
                        <div id="bulk-actions-menu" class="hidden absolute right-0 mt-2 w-56 bg-white rounded-lg shadow-xl border border-gray-200 z-10">
                            <div class="py-2">
                                <button onclick="bulkApprove()" class="w-full px-4 py-2 text-left text-sm hover:bg-emerald-50 flex items-center gap-2 text-emerald-700 font-semibold">
                                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                                    Approve Selected
                                </button>
                                <button onclick="bulkReject()" class="w-full px-4 py-2 text-left text-sm hover:bg-red-50 flex items-center gap-2 text-red-700 font-semibold">
                                    <i data-lucide="x-circle" class="w-4 h-4"></i>
                                    Reject Selected
                                </button>
                                <hr class="my-2">
                                <button onclick="bulkExport()" class="w-full px-4 py-2 text-left text-sm hover:bg-gray-50 flex items-center gap-2 text-gray-700 font-semibold">
                                    <i data-lucide="download" class="w-4 h-4"></i>
                                    Export Selected
                                </button>
                                <hr class="my-2">
                                <button onclick="clearSelection()" class="w-full px-4 py-2 text-left text-sm hover:bg-gray-50 flex items-center gap-2 text-gray-600">
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                    Clear Selection
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <button onclick="exportPayments()" class="px-4 py-2 bg-gray-600 text-white text-sm font-semibold rounded-lg hover:bg-gray-700 transition-colors flex items-center gap-2">
                        <i data-lucide="download" class="w-4 h-4"></i> Export All
                    </button>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-3 text-left w-10">
                            <input type="checkbox" id="select-all" class="w-4 h-4 rounded border-gray-300 text-red-600 focus:ring-red-500">
                        </th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">Reference</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">User</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">Amount</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">Plan</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">Method</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">Status</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">POP</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">Date</th>
                        <th class="px-4 py-3 text-right font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($payments)): ?>
                    <tr>
                        <td colspan="10" class="px-6 py-16 text-center">
                            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i data-lucide="inbox" class="w-8 h-8 text-gray-400"></i>
                            </div>
                            <p class="text-gray-500 font-medium mb-1">No payments found</p>
                            <p class="text-gray-400 text-sm">Payments will appear here once users submit proof of payment</p>
                        </td>
                    </tr>
                    <?php else: foreach ($payments as $payment): 
                        $proofUrl = $payment['proof_url'] ?? $payment['proof_filepath'] ?? $payment['proof_file'] ?? $payment['proof_filename'] ?? null;
                        if ($proofUrl && !str_starts_with($proofUrl, 'http') && !str_starts_with($proofUrl, '/')) {
                            $proofUrl = '/uploads/payments/' . $proofUrl;
                        }
                        // Clean up full server paths
                        if ($proofUrl && strpos($proofUrl, '/home/') !== false) {
                            $proofUrl = preg_replace('#^.*/uploads/#', '/uploads/', $proofUrl);
                        }
                        
                        $reference = $payment['reference'] ?? $payment['transaction_reference'] ?? ('PAY-' . $payment['id']);
                    ?>
                    <tr class="hover:bg-gray-50 transition-colors <?= in_array($payment['status'], ['pending', 'pending_verification']) ? 'bg-amber-50/50' : '' ?>" data-payment-id="<?= $payment['id'] ?>">
                        <td class="px-4 py-3">
                            <?php if (in_array($payment['status'], ['pending', 'pending_verification'])): ?>
                            <input type="checkbox" class="payment-checkbox w-4 h-4 rounded border-gray-300 text-red-600 focus:ring-red-500" 
                                   value="<?= $payment['id'] ?>">
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($reference) ?></div>
                            <div class="text-xs text-gray-500">#<?= $payment['id'] ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <?php if (($payment['user_id'] ?? 0) > 0): ?>
                            <a href="<?= BASE_PATH ?>/admin/users/edit?id=<?= $payment['user_id'] ?>" class="hover:text-red-600 group">
                                <div class="font-semibold text-gray-900 group-hover:text-red-600"><?= htmlspecialchars($payment['user_name'] ?? 'Unknown') ?></div>
                                <div class="text-xs text-gray-500"><?= htmlspecialchars($payment['user_email'] ?? '') ?></div>
                            </a>
                            <?php else: ?>
                            <div class="font-semibold text-gray-400"><?= htmlspecialchars($payment['user_name'] ?? 'Unknown') ?></div>
                            <div class="text-xs text-gray-400"><?= htmlspecialchars($payment['user_email'] ?? 'N/A') ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <span class="font-bold text-gray-900">N$ <?= number_format($payment['amount'] ?? 0, 2) ?></span>
                        </td>
                        <td class="px-4 py-3">
                            <?php 
                            $planType = $payment['plan_type'] ?? $payment['selected_package'] ?? 'unknown';
                            $planColors = [
                                'standard' => 'bg-blue-100 text-blue-800',
                                'premium' => 'bg-purple-100 text-purple-800',
                                'subscription' => 'bg-indigo-100 text-indigo-800',
                            ];
                            $planColor = $planColors[$planType] ?? 'bg-gray-100 text-gray-800';
                            ?>
                            <span class="px-2 py-1 rounded-full text-xs font-semibold <?= $planColor ?>">
                                <?= ucfirst(htmlspecialchars($planType)) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-gray-700 text-xs"><?= htmlspecialchars($payment['payment_method'] ?? 'N/A') ?></span>
                        </td>
                        <td class="px-4 py-3">
                            <?php 
                            $status = $payment['status'] ?? 'pending';
                            $statusConfig = [
                                'pending' => ['bg-amber-100 text-amber-800', 'clock'],
                                'pending_verification' => ['bg-orange-100 text-orange-800', 'eye'],
                                'approved' => ['bg-emerald-100 text-emerald-800', 'check-circle'],
                                'rejected' => ['bg-red-100 text-red-800', 'x-circle'],
                                'cancelled' => ['bg-gray-100 text-gray-800', 'ban'],
                                'refunded' => ['bg-purple-100 text-purple-800', 'rotate-ccw'],
                                'clarification_requested' => ['bg-yellow-100 text-yellow-800', 'message-circle-question'],
                                'flagged' => ['bg-pink-100 text-pink-800', 'flag'],
                            ];
                            $config = $statusConfig[$status] ?? ['bg-gray-100 text-gray-800', 'help-circle'];
                            ?>
                            <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-semibold <?= $config[0] ?>">
                                <i data-lucide="<?= $config[1] ?>" class="w-3 h-3"></i>
                                <?= ucfirst(str_replace('_', ' ', $status)) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <?php if ($proofUrl): ?>
                            <a href="#" onclick="event.preventDefault(); viewPOP('<?= htmlspecialchars($proofUrl) ?>', <?= $payment['id'] ?>, '<?= $status ?>', '<?= htmlspecialchars($reference) ?>');" 
                               class="inline-flex items-center gap-1 px-2 py-1 bg-blue-100 text-blue-700 rounded-lg text-xs font-semibold hover:bg-blue-200 transition-colors">
                                <i data-lucide="image" class="w-3 h-3"></i> View
                            </a>
                            <?php else: ?>
                            <span class="text-gray-400 text-xs">No proof</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <div class="text-gray-900 text-xs"><?= date('M j, Y', strtotime($payment['created_at'])) ?></div>
                            <div class="text-gray-500 text-xs"><?= date('g:i A', strtotime($payment['created_at'])) ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <?php if (in_array($status, ['pending', 'pending_verification'])): ?>
                                <button onclick="approvePayment(<?= $payment['id'] ?>)" title="Approve"
                                        class="p-1.5 text-emerald-600 hover:bg-emerald-100 rounded-lg transition-colors">
                                    <i data-lucide="check" class="w-4 h-4"></i>
                                </button>
                                <button onclick="rejectPayment(<?= $payment['id'] ?>)" title="Reject"
                                        class="p-1.5 text-red-600 hover:bg-red-100 rounded-lg transition-colors">
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                </button>
                                <!-- Added follow-up button for pending payments -->
                                <button onclick="markFollowedUp(<?= $payment['id'] ?>)" title="Mark as Followed Up"
                                        class="p-1.5 text-blue-600 hover:bg-blue-100 rounded-lg transition-colors">
                                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                                </button>
                                <?php endif; ?>
                                <?php if ($status === 'approved'): ?>
                                <button onclick="refundPayment(<?= $payment['id'] ?>, <?= $payment['amount'] ?>)" title="Refund"
                                        class="p-1.5 text-purple-600 hover:bg-purple-100 rounded-lg transition-colors">
                                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                                </button>
                                <?php endif; ?>
                                <?php if (in_array($status, ['pending', 'pending_verification', 'clarification_requested'])): ?>
                                <button onclick="requestClarification(<?= $payment['id'] ?>)" title="Request Clarification"
                                        class="p-1.5 text-yellow-600 hover:bg-yellow-100 rounded-lg transition-colors">
                                    <i data-lucide="message-circle-question" class="w-4 h-4"></i>
                                </button>
                                <?php endif; ?>
                                <?php if (!in_array($status, ['approved', 'cancelled', 'refunded'])): ?>
                                <button onclick="flagForReview(<?= $payment['id'] ?>)" title="Flag for Review"
                                        class="p-1.5 text-pink-600 hover:bg-pink-100 rounded-lg transition-colors">
                                    <i data-lucide="flag" class="w-4 h-4"></i>
                                </button>
                                <?php endif; ?>

                                <button onclick="viewPaymentDetails(<?= $payment['id'] ?>)" title="View Details"
                                        class="p-1.5 text-blue-600 hover:bg-blue-100 rounded-lg transition-colors">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </button>
                                <button onclick="editPayment(<?= $payment['id'] ?>)" title="Edit"
                                        class="p-1.5 text-gray-600 hover:bg-gray-100 rounded-lg transition-colors">
                                    <i data-lucide="pencil" class="w-4 h-4"></i>
                                </button>
                                <button onclick="deletePayment(<?= $payment['id'] ?>)" title="Delete"
                                        class="p-1.5 text-red-600 hover:bg-red-100 rounded-lg transition-colors">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="px-5 py-4 border-t border-gray-200 flex items-center justify-between">
            <div class="text-sm text-gray-600">
                Page <?= $page ?> of <?= $totalPages ?>
            </div>
            <div class="flex gap-1">
                <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>&<?= http_build_query(array_filter(['search' => $search, 'status' => $statusFilter, 'method' => $methodFilter, 'plan' => $planFilter, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'stale' => $staleDays > 0 ? $staleDays : ''])) ?>" 
                   class="px-3 py-1.5 bg-gray-200 text-gray-700 text-sm rounded-lg hover:bg-gray-300 transition-colors">Prev</a>
                <?php endif; ?>
                
                <?php 
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $page + 2);
                for ($i = $startPage; $i <= $endPage; $i++): 
                ?>
                <a href="?page=<?= $i ?>&<?= http_build_query(array_filter(['search' => $search, 'status' => $statusFilter, 'method' => $methodFilter, 'plan' => $planFilter, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'stale' => $staleDays > 0 ? $staleDays : ''])) ?>" 
                   class="px-3 py-1.5 rounded-lg text-sm transition-colors <?= $page === $i ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
                    <?= $i ?>
                </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                <a href="?page=<?= $page + 1 ?>&<?= http_build_query(array_filter(['search' => $search, 'status' => $statusFilter, 'method' => $methodFilter, 'plan' => $planFilter, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'stale' => $staleDays > 0 ? $staleDays : ''])) ?>" 
                   class="px-3 py-1.5 bg-gray-200 text-gray-700 text-sm rounded-lg hover:bg-gray-300 transition-colors">Next</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Create/Edit Payment Modal -->
<div id="payment-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden items-center justify-center z-50">
    <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full mx-4 max-h-[90vh] overflow-hidden">
        <div class="p-5 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-lg font-bold text-gray-900" id="modal-title">Add Payment</h3>
            <button onclick="closePaymentModal()" class="p-2 hover:bg-gray-200 rounded-lg transition-colors">
                <i data-lucide="x" class="w-5 h-5 text-gray-600"></i>
            </button>
        </div>
        <form id="payment-form" class="p-5 space-y-4 overflow-y-auto max-h-[60vh]">
            <input type="hidden" id="form-payment-id" name="payment_id">
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">User Email</label>
                <input type="email" id="form-user-email" name="user_email" required
                       class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent"
                       placeholder="user@example.com">
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Amount (N$)</label>
                    <input type="number" id="form-amount" name="amount" required step="0.01" min="0"
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent"
                           placeholder="100.00">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Plan Type</label>
                    <select id="form-plan-type" name="plan_type" 
                            class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="standard">Standard</option>
                        <option value="premium">Premium</option>
                    </select>
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Payment Method</label>
                    <select id="form-payment-method" name="payment_method" 
                            class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="FNB eWallet">FNB eWallet</option>
                        <option value="Bank Windhoek EasyWallet">Bank Windhoek EasyWallet</option>
                        <option value="Standard Bank BlueVoucher">Standard Bank BlueVoucher</option>
                        <option value="Nedbank Money">Nedbank Money</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Status</label>
                    <select id="form-status" name="status" 
                            class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="pending">Pending</option>
                        <option value="pending_verification">Pending Verification</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="clarification_requested">Clarification Requested</option>
                        <option value="flagged">Flagged for Review</option>
                    </select>
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Transaction Reference</label>
                    <input type="text" id="form-reference" name="transaction_reference"
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent"
                           placeholder="e.g., FNB-12345678">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Admin Notes</label>
                    <textarea id="form-admin-notes" name="admin_notes" rows="2"
                              class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent resize-none"
                              placeholder="Internal notes..."></textarea>
                </div>
            </div>
        </form>
        <div class="p-5 border-t border-gray-200 flex justify-end gap-3">
            <button onclick="closePaymentModal()" class="px-5 py-2.5 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors">
                Cancel
            </button>
            <button onclick="savePayment()" class="px-5 py-2.5 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors">
                Save Payment
            </button>
        </div>
    </div>
</div>

<!-- POP Modal -->
<div id="pop-modal" class="fixed inset-0 bg-black/80 backdrop-blur-sm hidden items-center justify-center z-50" onclick="if(event.target === this) closePOPModal()">
    <div class="bg-white rounded-2xl shadow-2xl max-w-3xl w-full mx-4 overflow-hidden">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-gray-900">Proof of Payment</h3>
                <p class="text-sm text-gray-500" id="pop-payment-ref"></p>
            </div>
            <div class="flex items-center gap-2">
                <a id="pop-download-link" href="#" download class="px-3 py-1.5 bg-gray-100 text-gray-700 font-semibold rounded-lg hover:bg-gray-200 transition-colors flex items-center gap-1.5 text-sm">
                    <i data-lucide="download" class="w-4 h-4"></i> Download
                </a>
                <button onclick="closePOPModal()" class="p-2 hover:bg-gray-200 rounded-lg transition-colors">
                    <i data-lucide="x" class="w-5 h-5 text-gray-600"></i>
                </button>
            </div>
        </div>
        <div class="p-6 bg-gray-100 flex items-center justify-center min-h-[300px]" id="pop-content">
            <div class="text-center">
                <i data-lucide="loader-2" class="w-8 h-8 text-gray-400 animate-spin mx-auto"></i>
                <p class="text-gray-500 mt-2">Loading...</p>
            </div>
        </div>
        <div class="p-4 border-t border-gray-200 bg-gray-50 flex justify-end gap-2" id="pop-actions"></div>
    </div>
</div>

<!-- Reject Modal -->
<div id="reject-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden items-center justify-center z-50">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4">
        <div class="p-5 border-b border-gray-200">
            <h3 class="text-lg font-bold text-gray-900">Reject Payment</h3>
            <p class="text-sm text-gray-500">The user will be notified via email</p>
        </div>
        <div class="p-5">
            <input type="hidden" id="reject-payment-id">
            <label class="block text-sm font-semibold text-gray-700 mb-2">Rejection Reason</label>
            <textarea id="reject-reason" rows="3" 
                      class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent resize-none"
                      placeholder="e.g., Proof of payment is unclear, amount doesn't match..."></textarea>
            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" onclick="setRejectReason('Proof of payment image is unclear or unreadable')" 
                        class="px-3 py-1.5 bg-gray-100 text-gray-700 text-xs rounded-lg hover:bg-gray-200">Unclear POP</button>
                <button type="button" onclick="setRejectReason('Payment amount does not match the selected plan')" 
                        class="px-3 py-1.5 bg-gray-100 text-gray-700 text-xs rounded-lg hover:bg-gray-200">Wrong Amount</button>
                <button type="button" onclick="setRejectReason('Payment reference could not be verified')" 
                        class="px-3 py-1.5 bg-gray-100 text-gray-700 text-xs rounded-lg hover:bg-gray-200">Invalid Reference</button>
                <button type="button" onclick="setRejectReason('Payment was made to incorrect account')" 
                        class="px-3 py-1.5 bg-gray-100 text-gray-700 text-xs rounded-lg hover:bg-gray-200">Wrong Account</button>
            </div>
        </div>
        <div class="p-5 border-t border-gray-200 flex justify-end gap-3">
            <button onclick="closeRejectModal()" class="px-5 py-2.5 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors">
                Cancel
            </button>
            <button onclick="confirmReject()" class="px-5 py-2.5 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors">
                Reject & Notify User
            </button>
        </div>
    </div>
</div>

<!-- Saved Filters Modal -->
<div id="saved-filters-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden items-center justify-center z-50">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4">
        <div class="p-5 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-lg font-bold text-gray-900">Saved Filters</h3>
            <button onclick="closeSavedFilters()" class="p-2 hover:bg-gray-200 rounded-lg transition-colors">
                <i data-lucide="x" class="w-5 h-5 text-gray-600"></i>
            </button>
        </div>
        <div class="p-5 max-h-96 overflow-y-auto" id="saved-filters-list">
            <div class="text-center text-gray-500 py-8">
                <i data-lucide="bookmark" class="w-12 h-12 mx-auto mb-3 text-gray-300"></i>
                <p class="text-sm">No saved filters yet</p>
                <p class="text-xs text-gray-400 mt-1">Apply filters and click "Save Current" to create one</p>
            </div>
        </div>
    </div>
</div>

<!-- Save Filter Modal -->
<div id="save-filter-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden items-center justify-center z-50">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4">
        <div class="p-5 border-b border-gray-200">
            <h3 class="text-lg font-bold text-gray-900">Save Filter Preset</h3>
        </div>
        <div class="p-5">
            <label class="block text-sm font-semibold text-gray-700 mb-2">Filter Name</label>
            <input type="text" id="filter-name" placeholder="e.g., Pending Standard Payments" 
                   class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
            <p class="text-xs text-gray-500 mt-2">Give this filter preset a descriptive name</p>
        </div>
        <div class="p-5 border-t border-gray-200 flex justify-end gap-3">
            <button onclick="closeSaveFilter()" class="px-5 py-2.5 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors">
                Cancel
            </button>
            <button onclick="confirmSaveFilter()" class="px-5 py-2.5 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors">
                Save Filter
            </button>
        </div>
    </div>
</div>

<!-- Toast -->
<div id="toast" class="fixed bottom-4 right-4 transform translate-y-full opacity-0 transition-all duration-300 z-50">
    <div class="bg-gray-900 text-white px-5 py-3 rounded-xl shadow-2xl flex items-center gap-3">
        <i data-lucide="check-circle" class="w-5 h-5 text-green-400" id="toast-icon"></i>
        <span id="toast-message">Success</span>
    </div>
</div>

<script>
    const BASE_PATH = '<?= BASE_PATH ?>';
    let currentPaymentId = null;
    const selectedPayments = new Set();

    // Bulk selection
    document.getElementById('select-all')?.addEventListener('change', function() {
        const checkboxes = document.querySelectorAll('.payment-checkbox');
        checkboxes.forEach(cb => {
            cb.checked = this.checked;
            if (this.checked) {
                selectedPayments.add(parseInt(cb.value));
            } else {
                selectedPayments.delete(parseInt(cb.value));
            }
        });
        updateBulkUI();
    });

    document.addEventListener('change', function(e) {
        if (e.target.classList.contains('payment-checkbox')) {
            const paymentId = parseInt(e.target.value);
            if (e.target.checked) {
                selectedPayments.add(paymentId);
            } else {
                selectedPayments.delete(paymentId);
            }
            updateBulkUI();
        }
    });

    function updateBulkUI() {
        const count = selectedPayments.size;
        const container = document.getElementById('bulk-actions-container');
        const countSpan = document.getElementById('bulk-count');
        const selectionText = document.getElementById('bulk-selection-text');
        
        if (count > 0) {
            container.style.display = 'block';
            countSpan.textContent = count;
            selectionText.textContent = `${count} payment${count > 1 ? 's' : ''} selected`;
            selectionText.classList.remove('hidden');
        } else {
            container.style.display = 'none';
            selectionText.classList.add('hidden');
            document.getElementById('select-all').checked = false;
        }
    }

    // Bulk actions dropdown toggle
    document.getElementById('bulk-actions-btn')?.addEventListener('click', function(e) {
        e.stopPropagation();
        const menu = document.getElementById('bulk-actions-menu');
        menu.classList.toggle('hidden');
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', function() {
        document.getElementById('bulk-actions-menu')?.classList.add('hidden');
    });

    const FETCH_TIMEOUT = 30000; // 30 seconds

    async function fetchWithTimeout(url, options = {}) {
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), FETCH_TIMEOUT);
        
        try {
            const response = await fetch(url, {
                ...options,
                signal: controller.signal
            });
            clearTimeout(timeoutId);
            return response;
        } catch (error) {
            clearTimeout(timeoutId);
            if (error.name === 'AbortError') {
                throw new Error('Request timeout - server took too long to respond');
            }
            throw error;
        }
    }

    function bulkApprove() {
        if (selectedPayments.size === 0) return;
        
        if (confirm(`Approve ${selectedPayments.size} payment(s)? This will activate their subscriptions.`)) {
            const paymentIds = Array.from(selectedPayments);
            
            fetchWithTimeout(`${BASE_PATH}/api/admin/payments/bulk-approve.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ payment_ids: paymentIds })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message || `${d.approved || 0} payments approved successfully`, 'success');
                setTimeout(() => location.reload(), 1500);
            })
            .catch(e => {
                showToast('Error processing bulk approval: ' + e.message, 'error');
            });
        }
    }

    function bulkReject() {
        if (selectedPayments.size === 0) return;
        
        const reason = prompt(`Reject ${selectedPayments.size} payment(s)?\n\nEnter rejection reason:`);
        if (reason !== null && reason.trim()) {
            const paymentIds = Array.from(selectedPayments);
            
            fetchWithTimeout(`${BASE_PATH}/api/admin/payments/bulk-reject.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ payment_ids: paymentIds, reason: reason })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message || `${d.rejected || 0} payments rejected`, 'success');
                setTimeout(() => location.reload(), 1500);
            })
            .catch(e => {
                showToast('Error processing bulk rejection: ' + e.message, 'error');
            });
        }
    }

    function bulkExport() {
        if (selectedPayments.size === 0) return;
        
        const paymentIds = Array.from(selectedPayments);
        const url = `${BASE_PATH}/api/admin/payments/export.php?ids=${paymentIds.join(',')}`;
        window.open(url, '_blank');
    }

    function clearSelection() {
        selectedPayments.clear();
        document.querySelectorAll('.payment-checkbox').forEach(cb => cb.checked = false);
        document.getElementById('select-all').checked = false;
        updateBulkUI();
    }

    // Create/Edit Modal
    function openCreateModal() {
        document.getElementById('modal-title').textContent = 'Add Payment';
        document.getElementById('payment-form').reset();
        document.getElementById('form-payment-id').value = '';
        document.getElementById('payment-modal').classList.remove('hidden');
        document.getElementById('payment-modal').classList.add('flex');
        lucide.createIcons();
    }

    function editPayment(paymentId) {
        fetchWithTimeout(`${BASE_PATH}/api/admin/payments/get.php?id=${paymentId}`)
            .then(r => r.json())
            .then(d => {
                if (d.success && d.payment) {
                    const p = d.payment;
                    document.getElementById('modal-title').textContent = 'Edit Payment';
                    document.getElementById('form-payment-id').value = p.id;
                    document.getElementById('form-user-email').value = p.user_email || '';
                    document.getElementById('form-amount').value = p.amount || '';
                    document.getElementById('form-plan-type').value = p.plan_type || 'standard';
                    document.getElementById('form-payment-method').value = p.payment_method || 'Bank Transfer';
                    document.getElementById('form-status').value = p.status || 'pending';
                    document.getElementById('form-reference').value = p.transaction_reference || p.reference || '';
                    document.getElementById('form-admin-notes').value = p.admin_notes || '';
                    document.getElementById('payment-modal').classList.remove('hidden');
                    document.getElementById('payment-modal').classList.add('flex');
                } else {
                    showToast('Failed to load payment details', 'error');
                }
            })
            .catch((e) => showToast('Error loading payment: ' + e.message, 'error'));
    }

    function closePaymentModal() {
        document.getElementById('payment-modal').classList.add('hidden');
        document.getElementById('payment-modal').classList.remove('flex');
    }

    function savePayment() {
        const form = document.getElementById('payment-form');
        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());
        
        const isEdit = !!data.payment_id;
        const endpoint = isEdit 
            ? `${BASE_PATH}/api/admin/payments/update.php`
            : `${BASE_PATH}/api/admin/payments/create.php`;
        
        fetchWithTimeout(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(r => r.json())
        .then(d => {
            showToast(d.message, d.success ? 'success' : 'error');
            if (d.success) {
                closePaymentModal();
                setTimeout(() => location.reload(), 1500);
            }
        })
        .catch((e) => showToast('Error saving payment: ' + e.message, 'error'));
    }

    function deletePayment(paymentId) {
        if (confirm('Delete this payment record? This action cannot be undone.')) {
            fetchWithTimeout(`${BASE_PATH}/api/admin/payments/delete.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ payment_id: paymentId })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) setTimeout(() => location.reload(), 1500);
            })
            .catch((e) => showToast('Error deleting payment: ' + e.message, 'error'));
        }
    }

    // POP Modal
    function viewPOP(url, paymentId, status, reference) {
        currentPaymentId = paymentId;
        const modal = document.getElementById('pop-modal');
        const content = document.getElementById('pop-content');
        const downloadLink = document.getElementById('pop-download-link');
        const paymentRef = document.getElementById('pop-payment-ref');
        const actionsDiv = document.getElementById('pop-actions');
        
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        paymentRef.textContent = `Reference: ${reference || 'N/A'}`;
        downloadLink.href = url;
        
        const ext = url.split('.').pop().toLowerCase().split('?')[0];
        
        if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {
            content.innerHTML = `<img src="${url}" alt="Proof of Payment" class="max-w-full max-h-[55vh] rounded-lg shadow-lg" onerror="this.parentElement.innerHTML='<div class=\\'p-8 text-center\\'><p class=\\'text-red-500\\'>Failed to load image</p></div>'">`;
        } else if (ext === 'pdf') {
            content.innerHTML = `<iframe src="${url}" class="w-full h-[55vh] rounded-lg" frameborder="0"></iframe>`;
        } else {
            content.innerHTML = `<div class="p-8 text-center"><p class="text-gray-600 mb-4">Preview not available</p><a href="${url}" download class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">Download File</a></div>`;
        }
        
        if (['pending', 'pending_verification'].includes(status)) {
            actionsDiv.innerHTML = `
                <button onclick="rejectPayment(${paymentId}); closePOPModal();" class="px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2">
                    <i data-lucide="x" class="w-4 h-4"></i> Reject
                </button>
                <button onclick="approvePayment(${paymentId}); closePOPModal();" class="px-4 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                    <i data-lucide="check" class="w-4 h-4"></i> Approve
                </button>
            `;
        } else {
            actionsDiv.innerHTML = `<span class="text-sm text-gray-500 px-4 py-2">Payment already ${status}</span>`;
        }
        
        lucide.createIcons();
    }

    function closePOPModal() {
        const modal = document.getElementById('pop-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        currentPaymentId = null;
    }

    document.getElementById('pop-modal')?.addEventListener('click', function(e) {
        if (e.target === this) closePOPModal();
    });

    function approvePayment(paymentId) {
        if (confirm('Approve this payment? The user subscription will be activated and they will receive an email notification.')) {
            fetchWithTimeout(`${BASE_PATH}/api/admin/payments/approve.php`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ payment_id: paymentId })
            })
            .then(r => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) setTimeout(() => location.reload(), 1500);
            })
            .catch((e) => {
                showToast('Error approving payment: ' + e.message, 'error');
            });
        }
    }

    function rejectPayment(paymentId) {
        document.getElementById('reject-payment-id').value = paymentId;
        document.getElementById('reject-reason').value = '';
        document.getElementById('reject-modal').classList.remove('hidden');
        document.getElementById('reject-modal').classList.add('flex');
    }

    function closeRejectModal() {
        document.getElementById('reject-modal').classList.add('hidden');
        document.getElementById('reject-modal').classList.remove('flex');
    }

    function setRejectReason(reason) {
        document.getElementById('reject-reason').value = reason;
    }

    function confirmReject() {
        const paymentId = document.getElementById('reject-payment-id').value;
        const reason = document.getElementById('reject-reason').value.trim();
        
        if (!reason) {
            showToast('Please provide a rejection reason', 'error');
            return;
        }
        
        fetchWithTimeout(`${BASE_PATH}/api/admin/payments/reject.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ payment_id: paymentId, reason })
        })
        .then(r => r.json())
        .then(d => {
            showToast(d.message, d.success ? 'success' : 'error');
            if (d.success) {
                closeRejectModal();
                setTimeout(() => location.reload(), 1500);
            }
        })
        .catch((e) => showToast('Error rejecting payment: ' + e.message, 'error'));
    }

    function refundPayment(paymentId, maxAmount) {
        const amount = prompt(`Refund amount (max N$${maxAmount}):`);
        if (amount !== null && parseFloat(amount) > 0 && parseFloat(amount) <= maxAmount) {
            const reason = prompt('Refund reason:');
            if (reason !== null) {
                fetchWithTimeout(`${BASE_PATH}/api/admin/payments/refund.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ payment_id: paymentId, refund_amount: parseFloat(amount), reason })
                })
                .then(r => r.json())
                .then(d => {
                    showToast(d.message, d.success ? 'success' : 'error');
                    if (d.success) setTimeout(() => location.reload(), 1500);
                })
                .catch((e) => showToast('Error processing refund: ' + e.message, 'error'));
            }
        } else if (amount !== null && parseFloat(amount) > maxAmount) {
            showToast(`Refund amount cannot exceed N$${maxAmount}`, 'error');
        } else if (amount !== null && parseFloat(amount) <= 0) {
            showToast('Refund amount must be greater than zero', 'error');
        }
    }

    function viewPaymentDetails(paymentId) {
        window.location.href = `${BASE_PATH}/admin/payments/detail?id=${paymentId}`;
    }

    function exportPayments() {
        const params = new URLSearchParams(window.location.search);
        window.location.href = `${BASE_PATH}/api/admin/payments/export.php?${params.toString()}`;
    }

    function showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `fixed bottom-4 right-4 transform translate-y-full opacity-0 transition-all duration-300 z-50`;
        toast.innerHTML = `
            <div class="bg-gray-900 text-white px-5 py-3 rounded-xl shadow-2xl flex items-center gap-3">
                <i data-lucide="${type === 'success' ? 'check-circle' : type === 'error' ? 'x-circle' : 'info'}" class="w-5 h-5 ${type === 'success' ? 'text-green-400' : type === 'error' ? 'text-red-400' : 'text-blue-400'}"></i>
                <span id="toast-message">${message}</span>
            </div>
        `;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.style.transform = 'translateY(0)';
            toast.style.opacity = '1';
        }, 50);
        setTimeout(() => {
            toast.style.transform = 'translateY(100%)';
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    }

    document.addEventListener('keydown', e => { 
        if (e.key === 'Escape') { 
            closePOPModal(); 
            closePaymentModal(); 
            closeRejectModal();
            closeSaveFilter();
            closeSavedFilters();
        } 
    });

    // Date range presets
    function applyDatePreset(preset) {
        const dateFrom = document.getElementById('date-from');
        const dateTo = document.getElementById('date-to');
        const today = new Date();
        
        // Resetting values before applying new ones
        dateFrom.value = '';
        dateTo.value = '';

        switch(preset) {
            case 'today':
                dateFrom.value = dateTo.value = today.toISOString().split('T')[0];
                break;
            case 'yesterday':
                const yesterday = new Date(today);
                yesterday.setDate(yesterday.getDate() - 1);
                dateFrom.value = dateTo.value = yesterday.toISOString().split('T')[0];
                break;
            case 'last7':
                const last7 = new Date(today);
                last7.setDate(last7.getDate() - 7);
                dateFrom.value = last7.toISOString().split('T')[0];
                dateTo.value = today.toISOString().split('T')[0];
                break;
            case 'last30':
                const last30 = new Date(today);
                last30.setDate(last30.getDate() - 30);
                dateFrom.value = last30.toISOString().split('T')[0];
                dateTo.value = today.toISOString().split('T')[0];
                break;
            case 'thisMonth':
                const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
                dateFrom.value = firstDay.toISOString().split('T')[0];
                dateTo.value = today.toISOString().split('T')[0];
                break;
            case 'lastMonth':
                const lastMonthFirst = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                const lastMonthLast = new Date(today.getFullYear(), today.getMonth(), 0);
                dateFrom.value = lastMonthFirst.toISOString().split('T')[0];
                dateTo.value = lastMonthLast.toISOString().split('T')[0];
                break;
            case 'thisYear':
                const yearFirst = new Date(today.getFullYear(), 0, 1);
                dateFrom.value = yearFirst.toISOString().split('T')[0];
                dateTo.value = today.toISOString().split('T')[0];
                break;
            case '': // Custom range, do nothing to date inputs
                break;
        }
    }

    // Saved filters
    function showSavedFilters() {
        const savedFilters = JSON.parse(localStorage.getItem('paymentFilters') || '[]');
        const modal = document.getElementById('saved-filters-modal');
        const list = document.getElementById('saved-filters-list');
        
        if (savedFilters.length === 0) {
            list.innerHTML = `
                <div class="text-center text-gray-500 py-8">
                    <i data-lucide="bookmark" class="w-12 h-12 mx-auto mb-3 text-gray-300"></i>
                    <p class="text-sm">No saved filters yet</p>
                    <p class="text-xs text-gray-400 mt-1">Apply filters and click "Save Current" to create one</p>
                </div>
            `;
        } else {
            list.innerHTML = savedFilters.map((filter, index) => `
                <div class="p-4 border border-gray-200 rounded-lg hover:border-red-300 transition-colors mb-3 group">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <h4 class="font-semibold text-gray-900">${filter.name}</h4>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                ${filter.params.status ? `<span class="px-2 py-0.5 bg-blue-100 text-blue-700 text-xs rounded-full">${filter.params.status}</span>` : ''}
                                ${filter.params.plan ? `<span class="px-2 py-0.5 bg-purple-100 text-purple-700 text-xs rounded-full">${filter.params.plan}</span>` : ''}
                                ${filter.params.method ? `<span class="px-2 py-0.5 bg-green-100 text-green-700 text-xs rounded-full">${filter.params.method}</span>` : ''}
                                ${filter.params.date_from ? `<span class="px-2 py-0.5 bg-gray-100 text-gray-700 text-xs rounded-full">${filter.params.date_from} to ${filter.params.date_to || 'now'}</span>` : ''}
                            </div>
                        </div>
                        <div class="flex gap-1">
                            <button onclick="applyFilter(${index})" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg opacity-0 group-hover:opacity-100 transition-opacity" title="Apply">
                                <i data-lucide="play" class="w-4 h-4"></i>
                            </button>
                            <button onclick="deleteFilter(${index})" class="p-2 text-red-600 hover:bg-red-50 rounded-lg opacity-0 group-hover:opacity-100 transition-opacity" title="Delete">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `).join('');
        }
        
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        lucide.createIcons();
    }

    function closeSavedFilters() {
        document.getElementById('saved-filters-modal').classList.add('hidden');
        document.getElementById('saved-filters-modal').classList.remove('flex');
    }

    function applyFilter(index) {
        const savedFilters = JSON.parse(localStorage.getItem('paymentFilters') || '[]');
        const filter = savedFilters[index];
        
        const params = new URLSearchParams(filter.params);
        window.location.href = `${BASE_PATH}/admin/payments/index.php?${params.toString()}`;
    }

    function deleteFilter(index) {
        if (confirm('Delete this filter preset?')) {
            const savedFilters = JSON.parse(localStorage.getItem('paymentFilters') || '[]');
            savedFilters.splice(index, 1);
            localStorage.setItem('paymentFilters', JSON.stringify(savedFilters));
            showSavedFilters();
        }
    }

    function saveCurrentFilter() {
        document.getElementById('save-filter-modal').classList.remove('hidden');
        document.getElementById('save-filter-modal').classList.add('flex');
        document.getElementById('filter-name').value = '';
    }

    function closeSaveFilter() {
        document.getElementById('save-filter-modal').classList.add('hidden');
        document.getElementById('save-filter-modal').classList.remove('flex');
    }

    function confirmSaveFilter() {
        const name = document.getElementById('filter-name').value.trim();
        if (!name) {
            showToast('Please enter a filter name', 'error');
            return;
        }
        
        const params = new URLSearchParams(window.location.search);
        const filterData = {
            name: name,
            params: Object.fromEntries(params.entries()),
            created: new Date().toISOString()
        };
        
        const savedFilters = JSON.parse(localStorage.getItem('paymentFilters') || '[]');
        savedFilters.push(filterData);
        localStorage.setItem('paymentFilters', JSON.stringify(savedFilters));
        
        closeSaveFilter();
        showToast('Filter preset saved successfully', 'success');
    }

    // Advanced workflow functions
    function requestClarification(paymentId) {
        const message = prompt('What clarification do you need from the user?');
        if (message !== null && message.trim()) {
            fetchWithTimeout(`${BASE_PATH}/api/admin/payments/request-clarification.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ payment_id: paymentId, message: message })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) setTimeout(() => location.reload(), 1500);
            })
            .catch((e) => showToast('Error sending clarification request: ' + e.message, 'error'));
        }
    }

    function flagForReview(paymentId) {
        const reason = prompt('Why are you flagging this payment for senior review?');
        if (reason !== null && reason.trim()) {
            fetchWithTimeout(`${BASE_PATH}/api/admin/payments/flag-review.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ payment_id: paymentId, reason: reason })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) setTimeout(() => location.reload(), 1500);
            })
            .catch((e) => showToast('Error flagging payment: ' + e.message, 'error'));
        }
    }

    // Added mark followed up function
    function markFollowedUp(paymentId) {
        const notes = prompt('Add any follow-up notes (optional):');
        if (notes !== null) {
            fetchWithTimeout(`${BASE_PATH}/api/admin/mark-payment-followed-up.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ payment_id: paymentId, notes: notes })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) {
                    // Update UI without full reload
                    const row = document.querySelector(`tr[data-payment-id="${paymentId}"]`);
                    if (row) {
                        const timeCell = row.querySelector('.text-xs.text-gray-500');
                        if (timeCell) {
                            timeCell.innerHTML += '<br><span class="text-blue-600 font-semibold">✓ Followed up</span>';
                        }
                    }
                }
            })
            .catch((e) => showToast('Error marking as followed up: ' + e.message, 'error'));
        }
    }

    // Reset date range preset when custom values are entered
    document.getElementById('date-from').addEventListener('input', function() {
        document.getElementById('date-range-preset').value = '';
    });
    document.getElementById('date-to').addEventListener('input', function() {
        document.getElementById('date-range-preset').value = '';
    });

</script>

<?php $layout->renderFooter(); ?>
