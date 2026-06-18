<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/CSRF.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';
require_once __DIR__ . '/../../includes/EnterpriseEmptyState.php';


ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


requireLogin();
$adminUser = requireAdminAccess();



$layout = new AdminLayout($pdo, 'Advertisement Management', 'adverts', $adminUser);

$layout->setPageDescription('Manage platform advertisements and sponsored content')
       ->addBreadcrumb('Adverts');

// Pagination
$page = (int)($_GET['page'] ?? 1);
$limit = 25;
$offset = ($page - 1) * $limit;

// Filters
$statusFilter = $_GET['status'] ?? '';
$placementFilter = $_GET['placement'] ?? '';
$search = $_GET['search'] ?? '';

// Build WHERE clause
$whereConditions = [];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(title LIKE ? OR company_name LIKE ?)";
    $search_param = "%{$search}%";
    $params = array_merge($params, [$search_param, $search_param]);
}

if (!empty($statusFilter)) {
    $whereConditions[] = "status = ?";
    $params[] = $statusFilter;
}

if (!empty($placementFilter)) {
    $whereConditions[] = "placement = ?";
    $params[] = $placementFilter;
}

$whereSQL = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

$totalAdverts = 0;
try {
    $countStmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM adverts $whereSQL");
    $countStmt->execute($params);
    $totalAdverts = $countStmt->fetch()['cnt'] ?? 0;
} catch (Exception $e) {
    error_log("Adverts count error: " . $e->getMessage());
    $totalAdverts = 0;
}

$totalPages = ceil($totalAdverts / $limit);

// Get adverts
$adverts = [];
try {
    $stmt = $pdo->prepare("
        SELECT a.*, u.name as advertiser_name
        FROM adverts a
        LEFT JOIN users u ON a.user_id = u.id
        $whereSQL
        ORDER BY a.created_at DESC
        LIMIT ? OFFSET ?
    ");
    
    $allParams = array_merge($params, [$limit, $offset]);
    $stmt->execute($allParams);
    $adverts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Adverts list error: " . $e->getMessage());
    $adverts = [];
}

// Get stats
$stats = ['total' => 0, 'active' => 0, 'pending' => 0, 'impressions' => 0, 'clicks' => 0];
try {
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total,
            COUNT(CASE WHEN status = 'active' THEN 1 END) as active,
            COUNT(CASE WHEN status = 'pending_payment' OR moderation_status = 'pending' THEN 1 END) as pending,
            COALESCE(SUM(impressions), 0) as impressions,
            COALESCE(SUM(clicks), 0) as clicks
        FROM adverts
    ");
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Adverts stats error: " . $e->getMessage());
}

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
// --- FORCE SCRIPT LOADING (DEBUG SAFETY) ---
error_reporting(E_ALL);
ini_set('display_errors', 1);



// Get paid pricing from database
$paidPricingTable = [];
try {
    $stmt = $pdo->query("
        SELECT duration_days, price, label, description 
        FROM advert_pricing 
        WHERE advert_type = 'paid' AND is_active = 1 
        ORDER BY display_order ASC
    ");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $paidPricingTable[(int)$row['duration_days']] = [
            'price' => (float)$row['price'],
            'label' => $row['label'],
            'description' => $row['description'] ?? ''
        ];
    }
} catch (Exception $e) {
    error_log("Pricing fetch error: " . $e->getMessage());
    // Fallback to defaults if database not yet migrated
    $paidPricingTable = [
        7 => ['price' => 1200, 'label' => '1 Week', 'description' => ''],
        14 => ['price' => 2000, 'label' => '2 Weeks', 'description' => ''],
        30 => ['price' => 3500, 'label' => '1 Month', 'description' => ''],
        90 => ['price' => 9000, 'label' => '3 Months', 'description' => ''],
        180 => ['price' => 18000, 'label' => '6 Months', 'description' => ''],
        365 => ['price' => 30000, 'label' => '1 Year', 'description' => '']
    ];
}

// Get sponsored pricing from database
$sponsoredDurations = [];
try {
    $stmt = $pdo->query("
        SELECT duration_days, price, label, description 
        FROM advert_pricing 
        WHERE advert_type = 'sponsored' AND is_active = 1 
        ORDER BY display_order ASC
    ");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $sponsoredDurations[(int)$row['duration_days']] = [
            'price' => (float)$row['price'],
            'label' => $row['label'],
            'description' => $row['description'] ?? ''
        ];
    }
} catch (Exception $e) {
    error_log("Sponsored pricing fetch error: " . $e->getMessage());
    // Fallback to defaults if database not yet migrated
    $sponsoredDurations = [
        1 => ['price' => 0, 'label' => '1 Day', 'description' => ''],
        7 => ['price' => 0, 'label' => '1 Week', 'description' => ''],
        30 => ['price' => 0, 'label' => '1 Month', 'description' => ''],
        365 => ['price' => 0, 'label' => '1 Year', 'description' => '']
    ];
}

// SAFETY: ensure pricing variables always exist
$paidPricingTable = $paidPricingTable ?? [];
$sponsoredDurations = $sponsoredDurations ?? [];

$placements = [
    'hero' => 'Hero Banner',
    'sidebar' => 'Sidebar',
    'footer' => 'Footer',
    'popup' => 'Popup',
    'dashboard_top' => 'Dashboard Top',
    'feed' => 'In-Feed',
    'browse' => 'Browse Page',
    'all' => 'All Placements'
];
?>

<div class="space-y-6">

   <!-- Stats Overview -->
<div class="grid grid-cols-1 md:grid-cols-5 gap-4">
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="flex items-center justify-between mb-4">
            <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                <i data-lucide="megaphone" class="w-6 h-6 text-blue-600"></i>
            </div>
        </div>
        <p class="text-sm text-gray-600 font-medium mb-1">Total Adverts</p>
        <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['total'] ?? 0) ?></p>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="flex items-center justify-between mb-4">
            <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                <i data-lucide="play-circle" class="w-6 h-6 text-green-600"></i>
            </div>
        </div>
        <p class="text-sm text-gray-600 font-medium mb-1">Active</p>
        <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['active'] ?? 0) ?></p>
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
            <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                <i data-lucide="eye" class="w-6 h-6 text-purple-600"></i>
            </div>
        </div>
        <p class="text-sm text-gray-600 font-medium mb-1">Total Impressions</p>
        <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['impressions'] ?? 0) ?></p>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="flex items-center justify-between mb-4">
            <div class="w-12 h-12 bg-orange-100 rounded-xl flex items-center justify-center">
                <i data-lucide="mouse-pointer-click" class="w-6 h-6 text-orange-600"></i>
            </div>
        </div>
        <p class="text-sm text-gray-600 font-medium mb-1">Total Clicks</p>
        <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['clicks'] ?? 0) ?></p>
    </div>
</div>

    <!-- Filter Section -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <form method="GET" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Search</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                           placeholder="Title or company..." 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="">All Status</option>
                        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="pending_payment" <?= $statusFilter === 'pending_payment' ? 'selected' : '' ?>>Pending Payment</option>
                        <option value="paused" <?= $statusFilter === 'paused' ? 'selected' : '' ?>>Paused</option>
                        <option value="expired" <?= $statusFilter === 'expired' ? 'selected' : '' ?>>Expired</option>
                        <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Placement</label>
                    <select name="placement" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="">All Placements</option>
                        <option value="hero" <?= $placementFilter === 'hero' ? 'selected' : '' ?>>Hero</option>
                        <option value="sidebar" <?= $placementFilter === 'sidebar' ? 'selected' : '' ?>>Sidebar</option>
                        <option value="footer" <?= $placementFilter === 'footer' ? 'selected' : '' ?>>Footer</option>
                        <option value="popup" <?= $placementFilter === 'popup' ? 'selected' : '' ?>>Popup</option>
                        <option value="dashboard_top" <?= $placementFilter === 'dashboard_top' ? 'selected' : '' ?>>Dashboard Top</option>
                        <option value="feed" <?= $placementFilter === 'feed' ? 'selected' : '' ?>>Feed</option>
                        <option value="browse" <?= $placementFilter === 'browse' ? 'selected' : '' ?>>Browse</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="search" class="w-4 h-4"></i> Filter
                    </button>
                    <a href="<?= BASE_PATH ?>/admin/adverts" class="px-4 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors">
                        Reset
                    </a>
                </div>
            </div>
            
            <!-- Added bulk actions bar -->
            <div id="bulkActionsBar" class="hidden bg-blue-50 border-2 border-blue-200 rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-semibold text-blue-900">
                            <span id="selectedCount">0</span> selected
                        </span>
                        <button type="button" onclick="deselectAll()" class="text-sm text-blue-600 hover:text-blue-800 font-medium">
                            Deselect all
                        </button>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="bulkApprove()" class="px-3 py-2 bg-green-600 text-white text-sm font-semibold rounded-lg hover:bg-green-700 transition-colors flex items-center gap-1">
                            <i data-lucide="check-circle" class="w-4 h-4"></i> Approve
                        </button>
                        <button type="button" onclick="bulkReject()" class="px-3 py-2 bg-red-600 text-white text-sm font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center gap-1">
                            <i data-lucide="x-circle" class="w-4 h-4"></i> Reject
                        </button>
                        <button type="button" onclick="bulkPause()" class="px-3 py-2 bg-yellow-600 text-white text-sm font-semibold rounded-lg hover:bg-yellow-700 transition-colors flex items-center gap-1">
                            <i data-lucide="pause-circle" class="w-4 h-4"></i> Pause
                        </button>
                        <button type="button" onclick="bulkDelete()" class="px-3 py-2 bg-gray-700 text-white text-sm font-semibold rounded-lg hover:bg-gray-800 transition-colors flex items-center gap-1">
                            <i data-lucide="trash-2" class="w-4 h-4"></i> Delete
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Adverts Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Advertisements</h2>
                    <p class="text-sm text-gray-500 mt-1">Showing <?= count($adverts) ?> of <?= number_format($totalAdverts) ?> adverts</p>
                </div>
                <!-- Added export and create buttons -->
                <div class="flex items-center gap-2">
                    <button onclick="exportToCSV()" class="px-4 py-2 bg-gray-600 text-white font-semibold rounded-lg hover:bg-gray-700 transition-colors flex items-center gap-2 shadow-sm hover:shadow-md">
                        <i data-lucide="download" class="w-4 h-4"></i> Export CSV
                    </button>
                    <button onclick="openCreateModal()" class="px-4 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2 shadow-sm hover:shadow-md">
                        <i data-lucide="plus" class="w-4 h-4"></i> Create Advert
                    </button>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <!-- Added bulk selection checkbox -->
                        <th class="px-6 py-4">
                            <input type="checkbox" id="selectAll" onclick="toggleSelectAll()" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-2 focus:ring-blue-500">
                        </th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Preview</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Title / Company</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Placement</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Status</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Duration</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">
    Performance <i data-lucide="chevron-down" class="w-3 h-3 inline"></i>
</th>

                        <th class="px-6 py-4 text-right font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($adverts)): ?>
                        <?php
                        $hasFilters = !empty($_GET['search']) || !empty($_GET['status']) || !empty($_GET['placement']);
                        echo EnterpriseEmptyState::noAdverts($hasFilters);
                        ?>
                    <?php else: foreach ($adverts as $ad): 
                        $advertJson = htmlspecialchars(json_encode($ad), ENT_QUOTES, 'UTF-8');
                    ?>
                    <!-- Hidden data storage for this advert -->
                    <script type="application/json" id="advert-data-<?= $ad['id'] ?>" class="advert-json-data">
                    <?= json_encode($ad, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                    </script>
                    
                    <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                        <!-- Added row selection checkbox -->
                        <td class="px-6 py-4">
                            <input type="checkbox" class="advert-checkbox w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-2 focus:ring-blue-500" data-advert-id="<?= $ad['id'] ?>" onchange="updateBulkActionsBar()">
                        </td>
                        <td class="px-6 py-4">
                            <!-- Fixed onclick - now uses advert ID to fetch from hidden script tag -->
                            <button onclick="openQuickActionsModalById(<?= $ad['id'] ?>)" class="w-16 h-16 bg-gray-100 rounded-lg overflow-hidden hover:ring-2 hover:ring-blue-500 transition-all cursor-pointer">
                                <?php if ($ad['image_url']): ?>
                                <img src="<?= htmlspecialchars($ad['image_url']) ?>" alt="" class="w-full h-full object-cover">
                                <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-gray-400">
                                    <i data-lucide="image" class="w-8 h-8"></i>
                                </div>
                                <?php endif; ?>
                            </button>
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($ad['title']) ?></div>
                            <div class="text-xs text-gray-500"><?= htmlspecialchars($ad['company_name'] ?? 'N/A') ?></div>
                            <!-- Added type badge -->
                            <?php if ($ad['is_sponsored']): ?>
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">SPONSORED</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                <?= ucfirst(str_replace('_', ' ', $ad['placement'])) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold 
                               <?= $ad['status'] === 'active' ? 'bg-green-100 text-green-800' : ($ad['status'] === 'expired' || $ad['status'] === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') ?>">
                                <?= ucfirst(str_replace('_', ' ', $ad['status'])) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-600">
                            <div><?= date('M j', strtotime($ad['start_date'])) ?> - <?= date('M j, Y', strtotime($ad['end_date'])) ?></div>
                            <div class="text-xs text-gray-500"><?= $ad['duration_days'] ?> days</div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-gray-900"><?= number_format($ad['impressions']) ?> views</div>
                            <div class="text-xs text-gray-500"><?= number_format($ad['clicks']) ?> clicks (<?= $ad['impressions'] > 0 ? round(($ad['clicks'] / $ad['impressions']) * 100, 2) : 0 ?>% CTR)</div>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <!-- Added analytics button -->
                                <button onclick="showDetailedAnalytics(<?= $ad['id'] ?>)" 
                                   class="px-3 py-2 text-purple-600 hover:bg-purple-50 rounded-lg transition-colors" title="Analytics">
                                    <i data-lucide="bar-chart-2" class="w-4 h-4"></i>
                                </button>
                                <!-- Fixed all action buttons to use advert ID -->
                                <button onclick="openEditModal(<?= $ad['id'] ?>)" 
                                   class="px-3 py-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Edit">
                                    <i data-lucide="pencil" class="w-4 h-4"></i>
                                </button>
                                <button onclick="openQuickActionsModalById(<?= $ad['id'] ?>)" 
                                   class="px-3 py-2 text-purple-600 hover:bg-purple-50 rounded-lg transition-colors" title="Quick Actions">
                                    <i data-lucide="zap" class="w-4 h-4"></i>
                                </button>
                                <button onclick="deleteAdvertQuick(<?= $ad['id'] ?>)" class="px-3 py-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Delete">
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
        <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-between">
            <div class="text-sm text-gray-600">Page <?= $page ?> of <?= $totalPages ?></div>
            <div class="flex gap-2">
                <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?><?= !empty($statusFilter) ? '&status=' . $statusFilter : '' ?><?= !empty($placementFilter) ? '&placement=' . $placementFilter : '' ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">Previous</a>
                <?php endif; ?>
                
                <?php 
                $maxPagesToShow = 5;
                $startPage = max(1, $page - floor($maxPagesToShow / 2));
                $endPage = min($totalPages, $page + floor($maxPagesToShow / 2));

                if ($endPage - $startPage + 1 < $maxPagesToShow) {
                    if ($startPage > 1) {
                        $startPage = max(1, $startPage - ($maxPagesToShow - ($endPage - $startPage + 1)));
                    } else {
                        $endPage = min($totalPages, $endPage + ($maxPagesToShow - ($endPage - $startPage + 1)));
                    }
                }

                for ($i = $startPage; $i <= $endPage; $i++): ?>
                <a href="?page=<?= $i ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?><?= !empty($statusFilter) ? '&status=' . $statusFilter : '' ?><?= !empty($placementFilter) ? '&placement=' . $placementFilter : '' ?>" class="px-4 py-2 rounded-lg transition-colors <?= $page === $i ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
                    <?= $i ?>
                </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                <a href="?page=<?= $page + 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?><?= !empty($statusFilter) ? '&status=' . $statusFilter : '' ?><?= !empty($placementFilter) ? '&placement=' . $placementFilter : '' ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">Next</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Enterprise Create/Edit Modal -->
<div id="advertModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4 animate-fade-in">
    <div class="bg-white rounded-2xl w-full max-w-4xl max-h-[90vh] overflow-hidden shadow-2xl transform transition-all animate-slide-up">
        <!-- Modal Header -->
        <div class="sticky top-0 bg-gradient-to-r from-blue-600 to-blue-700 text-white px-6 py-4 flex items-center justify-between z-10">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center">
                    <i data-lucide="megaphone" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="text-xl font-bold" id="modalTitle">Create Advertisement</h3>
                    <p class="text-xs text-blue-100" id="modalSubtitle">Fill in the details below</p>
                </div>
            </div>
            <button onclick="closeAdvertModal()" class="text-white/80 hover:text-white hover:bg-white/10 p-2 rounded-lg transition-colors">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>

        <!-- Modal Body -->
        <div class="overflow-y-auto max-h-[calc(90vh-140px)] px-6 py-6">
            <form id="advertForm" class="space-y-6">
                <input type="hidden" id="advertId" name="advert_id">
                <?= CSRF::input() ?>


                <!-- Advert Type Selection -->
                <div class="bg-gradient-to-br from-gray-50 to-gray-100 rounded-xl p-5 border border-gray-200">
                    <label class="block text-sm font-bold text-gray-700 mb-3">Advert Type</label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="relative cursor-pointer group">
                            <input type="radio" name="is_sponsored" value="0" class="peer sr-only" checked>
                            <div class="p-4 border-2 border-gray-200 rounded-xl peer-checked:border-red-500 peer-checked:bg-red-50 peer-checked:shadow-lg transition-all group-hover:border-red-300">
                                <div class="flex items-center gap-2 mb-2">
                                    <div class="w-8 h-8 bg-red-100 rounded-lg flex items-center justify-center">
                                        <i data-lucide="credit-card" class="w-4 h-4 text-red-600"></i>
                                    </div>
                                    <p class="font-bold text-gray-900">Paid Advert</p>
                                </div>
                                <p class="text-xs text-gray-600">Client pays for advertising</p>
                            </div>
                        </label>
                        <label class="relative cursor-pointer group">
                            <input type="radio" name="is_sponsored" value="1" class="peer sr-only">
                            <div class="p-4 border-2 border-gray-200 rounded-xl peer-checked:border-emerald-500 peer-checked:bg-emerald-50 peer-checked:shadow-lg transition-all group-hover:border-emerald-300">
                                <div class="flex items-center gap-2 mb-2">
                                    <div class="w-8 h-8 bg-emerald-100 rounded-lg flex items-center justify-center">
                                        <i data-lucide="gift" class="w-4 h-4 text-emerald-600"></i>
                                    </div>
                                    <p class="font-bold text-gray-900">Sponsored</p>
                                </div>
                                <p class="text-xs text-gray-600">Free promotional placement</p>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Company Information -->
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Company Name <span class="text-red-500">*</span></label>
                        <input type="text" name="company_name" id="companyName" required
                               placeholder="e.g., Acme Corporation"
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Contact Email <span class="text-red-500">*</span></label>
                        <input type="email" name="contact_email" id="contactEmail" required
                               placeholder="ads@company.com"
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                    </div>
                </div>

                <!-- Advertisement Details -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Ad Title <span class="text-red-500">*</span></label>
                    <input type="text" name="title" id="adTitle" required
                           placeholder="e.g., Summer Sale - 50% Off"
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Target URL</label>
                    <input type="url" name="target_url" id="targetUrl"
                           placeholder="https://www.example.com/landing-page"
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Placement <span class="text-red-500">*</span></label>
                        <select name="placement" id="placement" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                            <?php foreach ($placements as $value => $label): ?>
                            <option value="<?= $value ?>"><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Duration <span class="text-red-500">*</span></label>
                        <select name="duration_days" id="durationDays" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                            <!-- Populated dynamically based on advert type -->
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Start Date <span class="text-red-500">*</span></label>
                        <input type="date" name="start_date" id="startDate" required
                               value="<?= date('Y-m-d') ?>"
                               min="<?= date('Y-m-d') ?>"
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">End Date</label>
                        <input type="date" name="end_date" id="endDate" readonly
                               class="w-full px-4 py-2.5 border border-gray-200 rounded-lg bg-gray-50 text-gray-600 cursor-not-allowed">
                        <p class="text-xs text-gray-500 mt-1">Auto-calculated based on duration</p>
                    </div>
                </div>

                <!-- Image Upload -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Advertisement Image</label>
                    <div id="dropZone" class="border-2 border-dashed border-gray-300 rounded-xl p-8 text-center hover:border-blue-400 hover:bg-blue-50/30 transition-all cursor-pointer relative group">
                        <input type="file" name="image_file" id="imageFile" accept="image/*" class="hidden">
                        
                        <div id="uploadPlaceholder" class="space-y-2">
                            <i data-lucide="upload-cloud" class="w-12 h-12 text-gray-400 mx-auto group-hover:text-blue-500 transition-colors"></i>
                            <p class="text-gray-700 font-medium">Drop image here or click to browse</p>
                            <p class="text-xs text-gray-500">Supports JPG, PNG, WEBP (max 5MB)</p>
                        </div>
                        
                        <div id="uploadPreview" class="hidden">
                            <div class="relative inline-block">
                                <img id="previewImage" src="/placeholder.svg" alt="Preview" class="max-w-full max-h-48 rounded-lg border-2 border-green-500 shadow-lg mx-auto">
                                <button type="button" onclick="clearImagePreview()" class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-7 h-7 flex items-center justify-center hover:bg-red-600 transition-colors shadow-lg">
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                </button>
                            </div>
                            <p class="text-sm text-green-600 mt-2 font-medium" id="fileName"></p>
                        </div>
                    </div>
                    <div id="currentImagePreview" class="hidden mt-3">
                        <p class="text-xs font-medium text-gray-600 mb-2">Current Image:</p>
                        <img id="currentImage" src="/placeholder.svg" alt="Current" class="max-w-xs rounded-lg border-2 border-gray-200 shadow-sm">
                    </div>
                </div>

                <!-- Status (Edit Mode Only) -->
                <div id="statusField" class="hidden">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Status</label>
                    <select name="status" id="status" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                        <option value="pending_payment">Pending Payment</option>
                        <option value="active">Active</option>
                        <option value="paused">Paused</option>
                        <option value="expired">Expired</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
            </form>
        </div>

        <!-- Modal Footer -->
        <div class="sticky bottom-0 bg-gray-50 px-6 py-4 border-t border-gray-200 flex items-center justify-between">
            <button type="button" onclick="closeAdvertModal()" class="px-5 py-2.5 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors">
                Cancel
            </button>
            <button type="button" onclick="submitAdvertForm()" id="submitBtn" class="px-5 py-2.5 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-2 shadow-sm hover:shadow-md">
                <i data-lucide="check" class="w-4 h-4"></i>
                <span id="submitBtnText">Create Advert</span>
            </button>
        </div>
    </div>
</div>

<!-- Enterprise Quick Actions Modal -->
<div id="quickActionsModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4 animate-fade-in">
    <div class="bg-white rounded-2xl w-full max-w-5xl max-h-[90vh] overflow-hidden shadow-2xl transform transition-all animate-slide-up">
        <!-- Header -->
        <div class="sticky top-0 bg-gradient-to-r from-purple-600 to-purple-700 text-white px-6 py-4 flex items-center justify-between z-10">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center">
                    <i data-lucide="zap" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="text-xl font-bold">Quick Actions</h3>
                    <p class="text-xs text-purple-100">Manage advert operations</p>
                </div>
            </div>
            <button onclick="closeQuickActionsModal()" class="text-white/80 hover:text-white hover:bg-white/10 p-2 rounded-lg transition-colors">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>

        <!-- Body -->
        <div class="overflow-y-auto max-h-[calc(90vh-140px)] p-6">
            <div class="grid md:grid-cols-2 gap-6">
                <!-- Left: Image Preview -->
                <div class="space-y-4">
                    <div class="bg-gray-100 rounded-xl overflow-hidden border-2 border-gray-200">
                        <img id="qaImage" src="/placeholder.svg" alt="Advert" class="w-full h-auto max-h-96 object-contain cursor-pointer" onclick="openImageInNewTab()">
                    </div>
                    <button onclick="openImageInNewTab()" class="w-full px-4 py-2.5 bg-gray-600 text-white font-medium rounded-lg hover:bg-gray-700 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="external-link" class="w-4 h-4"></i>
                        View Full Size
                    </button>
                </div>

                <!-- Right: Details & Actions -->
                <div class="space-y-4">
                    <!-- Details Card -->
                    <div class="bg-gradient-to-br from-gray-50 to-gray-100 rounded-xl p-5 border border-gray-200">
                        <h4 class="font-bold text-gray-900 mb-3 flex items-center gap-2">
                            <i data-lucide="info" class="w-4 h-4 text-blue-600"></i>
                            Advertisement Details
                        </h4>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Title:</span>
                                <span class="font-semibold text-gray-900" id="qaTitle"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Company:</span>
                                <span class="font-semibold text-gray-900" id="qaCompany"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Placement:</span>
                                <span id="qaPlacement" class="px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs font-semibold"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Status:</span>
                                <span id="qaStatus" class="px-2 py-1 rounded text-xs font-semibold"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Duration:</span>
                                <span class="font-semibold text-gray-900" id="qaDuration"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Impressions:</span>
                                <span class="font-semibold text-gray-900" id="qaImpressions"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Clicks:</span>
                                <span class="font-semibold text-gray-900" id="qaClicks"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">CTR:</span>
                                <span class="font-semibold text-gray-900" id="qaCTR"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Moderation Actions (Pending Only) -->
                    <div id="qaModerationActions" class="hidden bg-gradient-to-br from-yellow-50 to-orange-50 rounded-xl p-5 border-2 border-yellow-300">
                        <h4 class="font-bold text-gray-900 mb-3 flex items-center gap-2">
                            <i data-lucide="shield-check" class="w-4 h-4 text-yellow-600"></i>
                            Moderation Required
                        </h4>
                        <div class="space-y-2">
                            <button onclick="approveAdvertQuick()" class="w-full px-4 py-2.5 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition-all hover:shadow-lg flex items-center justify-center gap-2">
                                <i data-lucide="check-circle" class="w-4 h-4"></i>
                                Approve & Activate
                            </button>
                            <button onclick="rejectAdvertQuick()" class="w-full px-4 py-2.5 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-all hover:shadow-lg flex items-center justify-center gap-2">
                                <i data-lucide="x-circle" class="w-4 h-4"></i>
                                Reject Advert
                            </button>
                        </div>
                    </div>

                    <!-- Status Control Actions -->
                    <div id="qaStatusActions" class="hidden bg-gradient-to-br from-blue-50 to-indigo-50 rounded-xl p-5 border-2 border-blue-300">
                        <h4 class="font-bold text-gray-900 mb-3 flex items-center gap-2">
                            <i data-lucide="toggle-left" class="w-4 h-4 text-blue-600"></i>
                            Status Control
                        </h4>
                        <div class="space-y-2">
                            <button id="pauseBtn" onclick="pauseAdvertQuick()" class="hidden w-full px-4 py-2.5 bg-yellow-600 text-white font-semibold rounded-lg hover:bg-yellow-700 transition-all hover:shadow-lg flex items-center justify-center gap-2">
                                <i data-lucide="pause-circle" class="w-4 h-4"></i>
                                Pause Advert
                            </button>
                            <button id="resumeBtn" onclick="resumeAdvertQuick()" class="hidden w-full px-4 py-2.5 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition-all hover:shadow-lg flex items-center justify-center gap-2">
                                <i data-lucide="play-circle" class="w-4 h-4"></i>
                                Resume Advert
                            </button>
                        </div>
                    </div>

                    <!-- Renew Action -->
                    <div class="bg-gradient-to-br from-emerald-50 to-teal-50 rounded-xl p-5 border-2 border-emerald-300">
                        <h4 class="font-bold text-gray-900 mb-3 flex items-center gap-2">
                            <i data-lucide="refresh-cw" class="w-4 h-4 text-emerald-600"></i>
                            Renew Advertisement
                        </h4>
                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Extend Duration (Days)</label>
                                <input type="number" id="renewDays" value="30" min="1" max="365" 
                                       class="w-full px-3 py-2 border-2 border-emerald-200 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                            </div>
                            <button onclick="renewAdvertQuick()" class="w-full px-4 py-2.5 bg-emerald-600 text-white font-semibold rounded-lg hover:bg-emerald-700 transition-all hover:shadow-lg flex items-center justify-center gap-2">
                                <i data-lucide="calendar-plus" class="w-4 h-4"></i>
                                Renew Advert
                            </button>
                        </div>
                    </div>

                    <!-- Quick Edit & Delete -->
                    <div class="flex gap-2">
                        <button onclick="openEditModalFromQuick()" class="flex-1 px-4 py-2.5 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 transition-colors flex items-center justify-center gap-2">
                            <i data-lucide="pencil" class="w-4 h-4"></i>
                            Edit
                        </button>
                        <button onclick="deleteAdvertQuick()" class="flex-1 px-4 py-2.5 bg-red-600 text-white font-medium rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center gap-2">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                            Delete
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- New Analytics Modal -->
<div id="analyticsModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl w-full max-w-6xl max-h-[90vh] overflow-hidden shadow-2xl">
        <div class="sticky top-0 bg-gradient-to-r from-purple-600 to-indigo-700 text-white px-6 py-4 flex items-center justify-between z-10">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center">
                    <i data-lucide="bar-chart-2" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="text-xl font-bold">Detailed Analytics</h3>
                    <p class="text-xs text-purple-100">Performance insights and trends</p>
                </div>
            </div>
            <button onclick="closeAnalyticsModal()" class="text-white/80 hover:text-white hover:bg-white/10 p-2 rounded-lg transition-colors">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <div class="overflow-y-auto max-h-[calc(90vh-100px)] p-6" id="analyticsContent">
            <div class="flex items-center justify-center py-12">
                <div class="w-12 h-12 border-4 border-gray-200 border-t-purple-600 rounded-full animate-spin"></div>
            </div>
        </div>
    </div>
</div>

<!-- Toast Container -->
<div id="toast-container" class="fixed top-4 right-4 z-[60] space-y-2"></div>

<!-- Loading Overlay -->
<div id="loading-overlay" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[70] hidden flex items-center justify-center">
    <div class="bg-white rounded-xl p-6 flex flex-col items-center gap-4">
        <div class="w-12 h-12 border-4 border-gray-200 border-t-red-600 rounded-full animate-spin"></div>
        <p class="text-gray-700 font-semibold">Processing...</p>
    </div>
</div>

<style>
@keyframes fade-in {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes slide-up {
    from { transform: translateY(20px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

.animate-fade-in {
    animation: fade-in 0.2s ease-out;
}

.animate-slide-up {
    animation: slide-up 0.3s ease-out;
}
</style>


<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
<script>
const BASE_PATH = '';

async function safeJson(response) {
    const raw = await response.text();

    try {
        return JSON.parse(raw);
    } catch (e) {
        console.error("Non-JSON response:", raw);

        // show a better error message
        const isHtml = raw.trim().startsWith("<!DOCTYPE") || raw.trim().startsWith("<html");
        throw new Error(
            isHtml
                ? "Server returned HTML instead of JSON (login redirect / PHP error / 403 / 404). Check Network → Response."
                : "Invalid JSON response from server. Check Network → Response."
        );
    }
}

let currentAdvertData = null;
let currentImageUrl = null;
let selectedAdverts = new Set();

const paidPricing = <?= json_encode($paidPricingTable) ?>;
const sponsoredPricing = <?= json_encode($sponsoredDurations) ?>;

// Toast notification
function showToast(message, type = 'success') {
    const toastContainer = document.getElementById('toast-container');
    if (!toastContainer) {
        alert(message);
        return;
    }

    const toastId = `toast-${Date.now()}`;
    const toast = document.createElement('div');
    toast.id = toastId;
    toast.className = 'bg-white rounded-lg shadow-2xl border border-gray-200 p-4 flex items-center gap-3 min-w-[300px] transform translate-x-full opacity-0 transition-all duration-300 ease-in-out';

    const toastIcon = document.createElement('i');
    toastIcon.setAttribute('data-lucide', type === 'success' ? 'check-circle' : 'alert-circle');
    toastIcon.className = `w-5 h-5 ${type === 'success' ? 'text-green-400' : 'text-red-400'}`;
    
    const toastMessage = document.createElement('p');
    toastMessage.className = 'text-sm font-medium text-gray-800';
    toastMessage.textContent = message;

    toast.appendChild(toastIcon);
    toast.appendChild(toastMessage);
    toastContainer.appendChild(toast);

    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    // Trigger fade-in and slide-in
    requestAnimationFrame(() => {
        setTimeout(() => {
            toast.classList.remove('translate-x-full', 'opacity-0');
        }, 10); // Short delay for transition to apply
    });

    // Remove toast after a delay
    setTimeout(() => {
        toast.classList.add('translate-x-full', 'opacity-0');
        toast.addEventListener('transitionend', () => toast.remove(), { once: true });
    }, 3000);
}

function showLoading() {
    const overlay = document.getElementById('loading-overlay');
    if (overlay) {
        overlay.classList.remove('hidden');
        overlay.classList.add('flex');
    }
}

function hideLoading() {
    const overlay = document.getElementById('loading-overlay');
    if (overlay) {
        overlay.classList.add('hidden');
        overlay.classList.remove('flex');
    }
}

// Create Modal
function openCreateModal() {
    const modal = document.getElementById('advertModal');
    if (!modal) {
        alert('Modal not found. Please refresh the page.');
        return;
    }
    
    document.getElementById('modalTitle').textContent = 'Create Advertisement';
    document.getElementById('modalSubtitle').textContent = 'Fill in the details below';
    document.getElementById('submitBtnText').textContent = 'Create Advert';
    document.getElementById('advertId').value = '';
    document.getElementById('advertForm').reset();
    document.getElementById('uploadPreview').classList.add('hidden');
    document.getElementById('uploadPlaceholder').classList.remove('hidden');
    document.getElementById('currentImagePreview').classList.add('hidden');
    document.getElementById('statusField').classList.add('hidden');
    
    updateDurationOptions();
    calculateEndDate();
    
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

// Edit Modal
async function openEditModal(advertId) {
    showLoading();
    try {
        const response = await fetch(`/api/admin/adverts/list.php?id=${advertId}`);

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        const raw = await response.text();

let data;
try {
    data = JSON.parse(raw);
} catch (e) {
    console.error("Non-JSON response:", raw);
    throw new Error("Server returned HTML instead of JSON (login redirect / PHP error / 404). Check Network → Response.");
}

        
        if (!data.success || !data.advert) {
            throw new Error(data.message || 'Failed to load advert');
        }
        
        const advert = data.advert;
        currentAdvertData = advert;
        currentImageUrl = advert.image_url;
        
        document.getElementById('modalTitle').textContent = 'Edit Advertisement';
        document.getElementById('modalSubtitle').textContent = `Editing: ${advert.title}`;
        document.getElementById('submitBtnText').textContent = 'Update Advert';
        document.getElementById('advertId').value = advert.id;
        
        // Populate form fields
        // Corrected field names and added some missing ones
        document.querySelector('input[name="is_sponsored"][value="' + (advert.is_sponsored ? '1' : '0') + '"]').checked = true;
        document.getElementById('companyName').value = advert.company_name || '';
        document.getElementById('contactEmail').value = advert.contact_email || '';
        document.getElementById('adTitle').value = advert.title || '';
        // document.getElementById('adDescription').value = advert.description || ''; // Description field not present in original form
        document.getElementById('placement').value = advert.placement || '';
        document.getElementById('targetUrl').value = advert.target_url || ''; // Changed from advert.url
        document.getElementById('startDate').value = advert.start_date || '';
        // document.getElementById('durationDays').value = advert.duration_days || ''; // Set after updateDurationOptions
        
        // Show status field in edit mode
        document.getElementById('statusField').classList.remove('hidden');
        document.getElementById('status').value = advert.status || 'pending_payment';

        // Update duration options based on ad type
        updateDurationOptions();
        
        // Set duration value after options are populated
        setTimeout(() => {
            document.getElementById('durationDays').value = advert.duration_days || '';
            calculateEndDate();
        }, 50);
        
        // Show current image if exists
        if (advert.image_url) {
            document.getElementById('currentImagePreview').classList.remove('hidden');
            document.getElementById('currentImage').src = advert.image_url;
            document.getElementById('uploadPlaceholder').classList.add('hidden');
        } else {
            document.getElementById('currentImagePreview').classList.add('hidden');
            document.getElementById('uploadPlaceholder').classList.remove('hidden');
        }
        
        document.getElementById('uploadPreview').classList.add('hidden');
        
        const modal = document.getElementById('advertModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    } catch (error) {
        showToast(error.message, 'error');
    } finally {
        hideLoading();
    }
}

function closeAdvertModal() {
    const modal = document.getElementById('advertModal');
    if (!modal) return;

    modal.classList.add('hidden');
    modal.classList.remove('flex');

    clearImagePreview();

    const form = document.getElementById('advertForm');
    if (form) form.reset();

    const statusField = document.getElementById('statusField');
    if (statusField) statusField.classList.add('hidden');

    const currentImagePreview = document.getElementById('currentImagePreview');
    if (currentImagePreview) currentImagePreview.classList.add('hidden');
}

// Duration options based on advert type
function updateDurationOptions() {
    const isSponsored = document.querySelector('input[name="is_sponsored"]:checked').value === '1';
    const durationSelect = document.getElementById('durationDays');
    const pricing = isSponsored ? sponsoredPricing : paidPricing;
    
    durationSelect.innerHTML = ''; // Clear existing options
    Object.entries(pricing).forEach(([days, info]) => {
        const option = document.createElement('option');
        option.value = days;
        option.textContent = `${info.label}${isSponsored ? ' - FREE' : ' - N$' + info.price.toLocaleString()}`;
        durationSelect.appendChild(option);
    });
}

// Calculate end date
function calculateEndDate() {
    const startDateInput = document.getElementById('startDate');
    const durationSelect = document.getElementById('durationDays');
    const endDateInput = document.getElementById('endDate');
    
    if (!startDateInput || !durationSelect || !endDateInput) {
        return;
    }

    const startDate = startDateInput.value;
    const duration = parseInt(durationSelect.value);
    
    if (startDate && !isNaN(duration)) {
        try {
            const start = new Date(startDate);
            const end = new Date(start);
            end.setDate(end.getDate() + duration);
            endDateInput.value = end.toISOString().split('T')[0];
        } catch (e) {
            endDateInput.value = '';
        }
    } else {
        endDateInput.value = '';
    }
}

// Image handling
// Image handling (SAFE – prevents JS crash)
const dropZone = document.getElementById('dropZone');
const imageFile = document.getElementById('imageFile');

if (dropZone && imageFile) {

    dropZone.addEventListener('click', () => imageFile.click());

    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.classList.add('border-blue-500', 'bg-blue-50');
    });

    dropZone.addEventListener('dragleave', () => {
        dropZone.classList.remove('border-blue-500', 'bg-blue-50');
    });

    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('border-blue-500', 'bg-blue-50');
        const files = e.dataTransfer.files;
        if (files.length) {
            imageFile.files = files;
            handleFileSelect({ target: { files } });
        }
    });

    imageFile.addEventListener('change', handleFileSelect);
}

function handleFileSelect(event) {
    const file = event.target.files[0];
    if (!file) return;

    const uploadPlaceholder = document.getElementById('uploadPlaceholder');
    const uploadPreview = document.getElementById('uploadPreview');
    const previewImage = document.getElementById('previewImage');
    const fileNameEl = document.getElementById('fileName');

    // Safety check
    if (!uploadPlaceholder || !uploadPreview || !previewImage || !fileNameEl) {
        console.warn('Upload preview elements missing');
        return;
    }

    // Max size 5MB
    if (file.size > 5 * 1024 * 1024) {
        showToast('Image must be less than 5MB', 'error');
        imageFile.value = '';
        return;
    }

    const reader = new FileReader();
    reader.onload = (e) => {
        previewImage.src = e.target.result;
        fileNameEl.textContent = file.name;
        uploadPlaceholder.classList.add('hidden');
        uploadPreview.classList.remove('hidden');
    };
    reader.onerror = () => {
        showToast('Error reading image file', 'error');
        imageFile.value = '';
    };
    reader.readAsDataURL(file);
}


function clearImagePreview() {
    const imageFileInput = document.getElementById('imageFile');
    if (imageFileInput) imageFileInput.value = '';

    const uploadPlaceholder = document.getElementById('uploadPlaceholder');
    if (uploadPlaceholder) uploadPlaceholder.classList.remove('hidden');

    const uploadPreview = document.getElementById('uploadPreview');
    if (uploadPreview) uploadPreview.classList.add('hidden');

    const previewImage = document.getElementById('previewImage');
    if (previewImage) previewImage.src = '';

    const fileName = document.getElementById('fileName');
    if (fileName) fileName.textContent = '';
}


// Submit form
async function submitAdvertForm() {
    showLoading();

    try {
        const advertId = document.getElementById('advertId').value;
        const isEdit = advertId && advertId !== '';
        const endpoint = isEdit ? 'edit' : 'create';

        const form = document.getElementById('advertForm');
        const formData = new FormData(form);

        if (isEdit) {
            formData.append('advert_id', advertId);
        }

        const response = await fetch(`/api/admin/adverts/${endpoint}.php`, {
    method: 'POST',
    credentials: 'same-origin',
    body: formData
});


        const raw = await response.text();

        let data;
        try {
            data = JSON.parse(raw);
        } catch (e) {
            console.error('Non-JSON response:', raw);
            throw new Error('Server returned HTML instead of JSON. Check API path or login redirect.');
        }

        if (!response.ok || !data.success) {
            throw new Error(data.message || `HTTP error ${response.status}`);
        }

        showToast(data.message || 'Advert saved successfully', 'success');
        closeAdvertModal();
        setTimeout(() => location.reload(), 1000);

    } catch (error) {
        showToast(error.message, 'error');
    } finally {
        hideLoading();
    }
}


// Quick Actions Modal
function openQuickActionsModal(advert) {
    currentAdvertData = advert;
    currentImageUrl = advert.image_url;
    
    const qaImage = document.getElementById('qaImage');
    qaImage.src = advert.image_url || '/placeholder.svg?height=400&width=600';
    if (!advert.image_url) {
      qaImage.style.backgroundColor = '#f0f0f0';
    } else {
      qaImage.style.backgroundColor = 'transparent';
    }
    
    document.getElementById('qaTitle').textContent = advert.title || 'N/A';
    document.getElementById('qaCompany').textContent = advert.company_name || 'N/A';
    
    const qaPlacement = document.getElementById('qaPlacement');
    qaPlacement.textContent = advert.placement.replace('_', ' ').toUpperCase();
    qaPlacement.className = 'px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs font-semibold';
    
    const statusEl = document.getElementById('qaStatus');
    statusEl.textContent = advert.status.replace('_', ' ').toUpperCase();
    
    switch(advert.status) {
        case 'active':
            statusEl.className = 'px-2 py-1 rounded text-xs font-semibold bg-green-100 text-green-700';
            break;
        case 'paused':
            statusEl.className = 'px-2 py-1 rounded text-xs font-semibold bg-yellow-100 text-yellow-700';
            break;
        case 'pending_payment':
        case 'expired':
        case 'rejected':
            statusEl.className = 'px-2 py-1 rounded text-xs font-semibold bg-red-100 text-red-700';
            break;
        default:
            statusEl.className = 'px-2 py-1 rounded text-xs font-semibold bg-gray-100 text-gray-700';
    }
    
    document.getElementById('qaDuration').textContent = `${advert.duration_days || 'N/A'} days`;
    document.getElementById('qaImpressions').textContent = parseInt(advert.impressions || 0).toLocaleString();
    document.getElementById('qaClicks').textContent = parseInt(advert.clicks || 0).toLocaleString();
    
    const ctr = advert.impressions > 0 ? ((advert.clicks / advert.impressions) * 100).toFixed(2) : 0;
    document.getElementById('qaCTR').textContent = `${ctr}%`;
    
    const qaModerationActions = document.getElementById('qaModerationActions');
    const qaStatusActions = document.getElementById('qaStatusActions');
    
    if (advert.moderation_status === 'pending') {
        qaModerationActions.classList.remove('hidden');
        qaStatusActions.classList.add('hidden');
    } else {
        qaModerationActions.classList.add('hidden');
        qaStatusActions.classList.remove('hidden');
        
        const pauseBtn = document.getElementById('pauseBtn');
        const resumeBtn = document.getElementById('resumeBtn');
        
        if (advert.status === 'active') {
            pauseBtn.classList.remove('hidden');
            resumeBtn.classList.add('hidden');
        } else if (advert.status === 'paused') {
            pauseBtn.classList.add('hidden');
            resumeBtn.classList.remove('hidden');
        } else {
            qaStatusActions.classList.add('hidden');
        }
    }
    
    document.getElementById('quickActionsModal').classList.remove('hidden');
    document.getElementById('quickActionsModal').classList.add('flex');
    
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

function openQuickActionsModalById(advertId) {
    const scriptTag = document.getElementById(`advert-data-${advertId}`);
    if (!scriptTag) {
        showToast('Advert data not found', 'error');
        return;
    }
    
    try {
        const advertData = JSON.parse(scriptTag.textContent);
        openQuickActionsModal(advertData);
    } catch (error) {
        showToast('Failed to load advert data', 'error');
    }
}

function closeQuickActionsModal() {
    const modal = document.getElementById('quickActionsModal');

    // SAFETY: modal might not exist on some pages or not open
    if (!modal) return;

    modal.classList.add('hidden');
    modal.classList.remove('flex');

    currentAdvertData = null;
    currentImageUrl = null;
}


function openImageInNewTab() {
    if (currentImageUrl) {
        window.open(currentImageUrl, '_blank');
    } else {
        showToast('No image URL available', 'warning');
    }
}

function openEditModalFromQuick() {
    if (!currentAdvertData || !currentAdvertData.id) {
        showToast('Advert data missing', 'error');
        return;
    }
    closeQuickActionsModal();
    openEditModal(currentAdvertData.id);
}

async function approveAdvertQuick() {
    if (!confirm('Approve and activate this advert?')) return;
    
    showLoading();
    try {
        const response = await fetch(`/api/admin/adverts/approve.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ advert_id: currentAdvertData.id })
        });
        if (!response.ok) {
            throw new Error(`HTTP error ${response.status}`);
        }
        const raw = await response.text();

let data;
try {
    data = JSON.parse(raw);
} catch (e) {
    console.error("Non-JSON response:", raw);
    throw new Error("Server returned HTML instead of JSON (login redirect / PHP error / 404). Check Network → Response.");
}

        
        if (!data.success) throw new Error(data.message || 'Approval failed');
        
        showToast(data.message, 'success');
        closeQuickActionsModal();
        setTimeout(() => location.reload(), 1000);
    } catch (error) {
        showToast(error.message, 'error');
    } finally {
        hideLoading();
    }
}

async function rejectAdvertQuick() {
    const reason = prompt('Reason for rejection:');
    if (!reason) {
        return;
    }
    
    showLoading();
    try {
        const response = await fetch(`/api/admin/adverts/reject.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ advert_id: currentAdvertData.id, reason })
        });
        if (!response.ok) {
            throw new Error(`HTTP error ${response.status}`);
        }
        const raw = await response.text();

let data;
try {
    data = JSON.parse(raw);
} catch (e) {
    console.error("Non-JSON response:", raw);
    throw new Error("Server returned HTML instead of JSON (login redirect / PHP error / 404). Check Network → Response.");
}

        
        if (!data.success) throw new Error(data.message || 'Rejection failed');
        
        showToast(data.message, 'success');
        closeQuickActionsModal();
        setTimeout(() => location.reload(), 1000);
    } catch (error) {
        showToast(error.message, 'error');
    } finally {
        hideLoading();
    }
}

async function pauseAdvertQuick() {
    if (!confirm('Pause this advert?')) return;
    
    showLoading();
    try {
        const response = await fetch(`/api/admin/adverts/pause.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ advert_id: currentAdvertData.id })
        });
        if (!response.ok) {
            throw new Error(`HTTP error ${response.status}`);
        }
        const raw = await response.text();

let data;
try {
    data = JSON.parse(raw);
} catch (e) {
    console.error("Non-JSON response:", raw);
    throw new Error("Server returned HTML instead of JSON (login redirect / PHP error / 404). Check Network → Response.");
}

        
        if (!data.success) throw new Error(data.message || 'Pause failed');
        
        showToast(data.message, 'success');
        closeQuickActionsModal();
        setTimeout(() => location.reload(), 1000);
    } catch (error) {
        showToast(error.message, 'error');
    } finally {
        hideLoading();
    }
}

async function resumeAdvertQuick() {
    if (!confirm('Resume this advert?')) return;
    
    showLoading();
    try {
        const response = await fetch(`/api/admin/adverts/resume.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ advert_id: currentAdvertData.id })
        });
        if (!response.ok) {
            throw new Error(`HTTP error ${response.status}`);
        }
        const raw = await response.text();

let data;
try {
    data = JSON.parse(raw);
} catch (e) {
    console.error("Non-JSON response:", raw);
    throw new Error("Server returned HTML instead of JSON (login redirect / PHP error / 404). Check Network → Response.");
}

        
        if (!data.success) throw new Error(data.message || 'Resume failed');
        
        showToast(data.message, 'success');
        closeQuickActionsModal();
        setTimeout(() => location.reload(), 1000);
    } catch (error) {
        showToast(error.message, 'error');
    } finally {
        hideLoading();
    }
}

async function renewAdvertQuick() {
    const daysInput = document.getElementById('renewDays');
    const days = parseInt(daysInput.value);
    
    if (!days || isNaN(days) || days < 1) {
        showToast('Please enter a valid number of days (1-365)', 'warning');
        return;
    }
    
    if (!confirm(`Extend advert by ${days} days?`)) return;
    
    showLoading();
    try {
        const response = await fetch(`/api/admin/adverts/update-status.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                advert_id: currentAdvertData.id,
                action: 'renew',
                days: days
            })
        });
        if (!response.ok) {
            throw new Error(`HTTP error ${response.status}`);
        }
        const raw = await response.text();

let data;
try {
    data = JSON.parse(raw);
} catch (e) {
    console.error("Non-JSON response:", raw);
    throw new Error("Server returned HTML instead of JSON (login redirect / PHP error / 404). Check Network → Response.");
}

        
        if (!data.success) throw new Error(data.message || 'Renewal failed');
        
        showToast(data.message, 'success');
        closeQuickActionsModal();
        setTimeout(() => location.reload(), 1000);
    } catch (error) {
        showToast(error.message, 'error');
    } finally {
        hideLoading();
    }
}

async function deleteAdvertQuick(advertId = null) {
    const id = advertId ?? currentAdvertData?.id;

    if (!id) {
        showToast('Advert ID missing', 'error');
        return;
    }

    if (!confirm('Delete this advert? This action cannot be undone.')) return;

    showLoading();

    try {
        // ✅ ALWAYS use absolute path from domain root
        const response = await fetch(`/api/admin/adverts/delete.php`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ advert_id: id })
        });

        const raw = await response.text();

        // ✅ Debug if server returns HTML
        if (raw.trim().startsWith('<')) {
            console.error("Delete error response:", raw);
            throw new Error(`Delete failed (Server returned HTML). Check URL path and Auth redirect.`);
        }

        let data;
        try {
            data = JSON.parse(raw);
        } catch (e) {
            console.error("Delete JSON parse error:", raw);
            throw new Error("Delete failed (Invalid JSON response).");
        }

        if (!response.ok) {
            throw new Error(data.message || `Delete failed (HTTP ${response.status})`);
        }

        if (!data.success) {
            throw new Error(data.message || 'Deletion failed');
        }

        showToast(data.message || 'Advert deleted successfully', 'success');
        closeQuickActionsModal();
        setTimeout(() => location.reload(), 1000);

    } catch (error) {
        showToast(error.message || 'Network error during deletion', 'error');
    } finally {
        hideLoading();
    }
}



// Listen to advert type radio changes
document.querySelectorAll('input[name="is_sponsored"]').forEach(radio => {
    radio.addEventListener('change', () => {
        updateDurationOptions();
        calculateEndDate();
    });
});

// Listen to date and duration changes
document.getElementById('startDate')?.addEventListener('change', calculateEndDate);
document.getElementById('durationDays')?.addEventListener('change', calculateEndDate);


// Close modals on Escape key
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const advertModal = document.getElementById('advertModal');
        const quickActionsModal = document.getElementById('quickActionsModal');
        
        if (advertModal && !advertModal.classList.contains('hidden')) {
            closeAdvertModal();
        }
        if (quickActionsModal && !quickActionsModal.classList.contains('hidden')) {
            closeQuickActionsModal();
        }
        if (document.getElementById('analyticsModal') && !document.getElementById('analyticsModal').classList.contains('hidden')) {
            closeAnalyticsModal();
        }
    }
});

// Close modals on background click
document.getElementById('advertModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeAdvertModal();
    }
});

document.getElementById('quickActionsModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeQuickActionsModal();
    }
});

function toggleSelectAll() {
    const selectAllCheckbox = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.advert-checkbox');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAllCheckbox.checked;
        if (selectAllCheckbox.checked) {
            selectedAdverts.add(parseInt(checkbox.dataset.advertId));
        } else {
            selectedAdverts.delete(parseInt(checkbox.dataset.advertId));
        }
    });
    
    updateBulkActionsBar();
}

function updateBulkActionsBar() {
    const checkboxes = document.querySelectorAll('.advert-checkbox:checked');
    selectedAdverts.clear();
    
    checkboxes.forEach(checkbox => {
        selectedAdverts.add(parseInt(checkbox.dataset.advertId));
    });
    
    const count = selectedAdverts.size;
    const bulkActionsBar = document.getElementById('bulkActionsBar');
    const selectedCountSpan = document.getElementById('selectedCount');
    const selectAllCheckbox = document.getElementById('selectAll');
    
    if (count > 0) {
        bulkActionsBar.classList.remove('hidden');
        selectedCountSpan.textContent = count;
        
        const totalCheckboxes = document.querySelectorAll('.advert-checkbox').length;
        selectAllCheckbox.checked = count === totalCheckboxes;
        selectAllCheckbox.indeterminate = count > 0 && count < totalCheckboxes;
    } else {
        bulkActionsBar.classList.add('hidden');
        selectAllCheckbox.checked = false;
        selectAllCheckbox.indeterminate = false;
    }
}

function deselectAll() {
    document.querySelectorAll('.advert-checkbox').forEach(cb => cb.checked = false);
    document.getElementById('selectAll').checked = false;
    selectedAdverts.clear();
    updateBulkActionsBar();
}

async function bulkAction(action, confirmMsg) {
    if (selectedAdverts.size === 0) {
        showToast('No adverts selected', 'error');
        return;
    }
    
    if (!confirm(`${confirmMsg} ${selectedAdverts.size} advert(s)?`)) {
        return;
    }
    
    showLoading();
    
    try {
        const response = await fetch(`/api/admin/adverts/bulk-action.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                advert_ids: Array.from(selectedAdverts),
                action: action
            })
        });
        
        // Ensure response is parsed as JSON, handle potential non-JSON errors
        let data;
        try {
            data = await response.json();
        } catch (e) {
            throw new Error(`Invalid JSON response: ${await response.text()}`);
        }
        
        if (data.success) {
            showToast(data.message, 'success');
            setTimeout(() => location.reload(), 1500);
        } else {
            throw new Error(data.message || 'Action failed');
        }
    } catch (error) {
        showToast(error.message, 'error');
    } finally {
        hideLoading();
    }
}

function bulkApprove() { bulkAction('approve', 'Approve'); }
function bulkReject() { bulkAction('reject', 'Reject'); }
function bulkPause() { bulkAction('pause', 'Pause'); }
function bulkDelete() { bulkAction('delete', 'Delete'); }

function exportToCSV() {
    const rows = [['ID', 'Title', 'Company', 'Placement', 'Status', 'Start Date', 'End Date', 'Duration', 'Impressions', 'Clicks', 'CTR', 'Amount', 'Type']];
    
    document.querySelectorAll('.advert-json-data').forEach(script => {
        try {
            const advert = JSON.parse(script.textContent);
            const ctr = advert.impressions > 0 ? ((advert.clicks / advert.impressions) * 100).toFixed(2) : '0.00';
            rows.push([
                advert.id,
                advert.title,
                advert.company_name || '',
                advert.placement,
                advert.status,
                advert.start_date,
                advert.end_date,
                advert.duration_days,
                advert.impressions || 0,
                advert.clicks || 0,
                ctr + '%',
                advert.amount || 0,
                advert.is_sponsored ? 'Sponsored' : 'Paid'
            ]);
        } catch (e) {
            console.error('Failed to parse advert:', e);
        }
    });
    
    const csvContent = rows.map(row => row.map(cell => `"${String(cell).replace(/"/g, '""')}"`).join(',')).join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `adverts_export_${new Date().toISOString().split('T')[0]}.csv`;
    link.click();
    
    showToast('CSV exported successfully', 'success');
}

async function showDetailedAnalytics(advertId) {
    const modal = document.getElementById('analyticsModal');
    const content = document.getElementById('analyticsContent');
    
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    
    content.innerHTML = '<div class="flex items-center justify-center py-12"><div class="w-12 h-12 border-4 border-gray-200 border-t-purple-600 rounded-full animate-spin"></div></div>';
    
    try {
        const response = await fetch(`/api/admin/adverts/analytics-detailed.php?advert_id=${advertId}`);
        if (!response.ok) {
             throw new Error(`HTTP error ${response.status}: ${await response.text()}`);
        }
        const raw = await response.text();

let data;
try {
    data = JSON.parse(raw);
} catch (e) {
    console.error("Non-JSON response:", raw);
    throw new Error("Server returned HTML instead of JSON (login redirect / PHP error / 404). Check Network → Response.");
}

        
        if (!data.success) {
            throw new Error(data.message || 'Failed to load analytics');
        }
        
        const advert = data.advert;
        const perf = data.performance;
        
        content.innerHTML = `
            <div class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-xl p-5 border border-blue-200">
                        <p class="text-sm font-medium text-blue-700 mb-1">Total Impressions</p>
                        <p class="text-3xl font-bold text-blue-900">${perf.impressions.toLocaleString()}</p>
                        <p class="text-xs text-blue-600 mt-1">${perf.avg_daily_impressions.toLocaleString()} / day</p>
                    </div>
                    <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-xl p-5 border border-green-200">
                        <p class="text-sm font-medium text-green-700 mb-1">Total Clicks</p>
                        <p class="text-3xl font-bold text-green-900">${perf.clicks.toLocaleString()}</p>
                        <p class="text-xs text-green-600 mt-1">${perf.avg_daily_clicks.toLocaleString()} / day</p>
                    </div>
                    <div class="bg-gradient-to-br from-purple-50 to-purple-100 rounded-xl p-5 border border-purple-200">
                        <p class="text-sm font-medium text-purple-700 mb-1">Click-Through Rate</p>
                        <p class="text-3xl font-bold text-purple-900">${perf.ctr}%</p>
                        <p class="text-xs text-purple-600 mt-1">Industry avg: 2-3%</p>
                    </div>
                    <div class="bg-gradient-to-br from-orange-50 to-orange-100 rounded-xl p-5 border border-orange-200">
                        <p class="text-sm font-medium text-orange-700 mb-1">Days Remaining</p>
                        <p class="text-3xl font-bold text-orange-900">${perf.days_remaining}</p>
                        <p class="text-xs text-orange-600 mt-1">of ${advert.duration_days} days</p>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-gray-50 rounded-xl p-5 border border-gray-200">
                        <h4 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                            <i data-lucide="trending-up" class="w-5 h-5 text-blue-600"></i>
                            Projections
                        </h4>
                        <div class="space-y-3">
                            <div class="flex justify-between">
                                <span class="text-sm text-gray-600">Projected Total Impressions:</span>
                                <span class="font-semibold text-gray-900">${perf.projected_total_impressions.toLocaleString()}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm text-gray-600">Projected Total Clicks:</span>
                                <span class="font-semibold text-gray-900">${perf.projected_total_clicks.toLocaleString()}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm text-gray-600">Days Running:</span>
                                <span class="font-semibold text-gray-900">${perf.days_running} days</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-gray-50 rounded-xl p-5 border border-gray-200">
                        <h4 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                            <i data-lucide="info" class="w-5 h-5 text-purple-600"></i>
                            Campaign Details
                        </h4>
                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Company:</span>
                                <span class="font-semibold text-gray-900">${advert.company_name || 'N/A'}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Placement:</span>
                                <span class="font-semibold text-gray-900">${advert.placement}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Type:</span>
                                <span class="font-semibold text-gray-900">${advert.is_sponsored ? 'Sponsored' : 'Paid'}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Amount:</span>
                                <span class="font-semibold text-gray-900">N$${parseFloat(advert.amount || 0).toLocaleString()}</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                ${data.status_history && data.status_history.length > 0 ? `
                <div class="bg-gray-50 rounded-xl p-5 border border-gray-200">
                    <h4 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i data-lucide="history" class="w-5 h-5 text-gray-600"></i>
                        Status History
                    </h4>
                    <div class="space-y-2">
                        ${data.status_history.map(h => `
                            <div class="flex items-center justify-between text-sm py-2 border-b border-gray-200 last:border-0">
                                <div>
                                    <span class="font-medium text-gray-900">${h.old_status || 'N/A'}</span>
                                    <i data-lucide="arrow-right" class="w-3 h-3 inline mx-2 text-gray-400"></i>
                                    <span class="font-semibold text-blue-600">${h.new_status}</span>
                                    ${h.notes ? `<span class="text-xs text-gray-500 ml-2">(${h.notes})</span>` : ''}
                                </div>
                                <div class="text-xs text-gray-500">
                                    ${new Date(h.created_at).toLocaleDateString()} 
                                    ${h.changed_by_name ? `by ${h.changed_by_name}` : ''}
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </div>
                ` : ''}
            </div>
        `;
        
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    } catch (error) {
        content.innerHTML = `
            <div class="text-center py-12">
                <i data-lucide="alert-circle" class="w-12 h-12 text-red-500 mx-auto mb-4"></i>
                <p class="text-gray-700 font-medium">${error.message}</p>
            </div>
        `;
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }
}

function closeAnalyticsModal() {
    const modal = document.getElementById('analyticsModal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}


document.addEventListener('DOMContentLoaded', function() {
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
});

if (typeof lucide !== 'undefined') {
    lucide.createIcons();
}
</script>
<?php
$layout->renderFooter();
?>
