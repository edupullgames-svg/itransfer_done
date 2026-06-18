<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/AdvertService.php';

// Ensure user is logged in and has permission (admin or sales_admin)
requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin'])) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$advertService = new AdvertService($pdo);
$currentPrices = $advertService->getPricingTable(); // Fetch current prices for the modal

// Initialize default values to prevent undefined variable errors
$stats = [
    'total' => 0,
    'active' => 0,
    'pending_payment' => 0
];
$totalRevenue = 0;
$recentAdverts = [];
$recentInvoices = [];
$pendingCampaigns = [];
$error = null;

// Fetch Stats
try {
    // Check if tables exist first to avoid fatal errors on query
    $checkTable = $pdo->query("SHOW TABLES LIKE 'adverts'");
    if ($checkTable->rowCount() > 0) {
        $stmt = $pdo->query("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN status = 'pending_payment' THEN 1 ELSE 0 END) as pending_payment
            FROM adverts");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($result) {
            $stats = $result;
        }

        $stmt = $pdo->query("SELECT SUM(amount) FROM invoices WHERE status = 'paid'");
        $totalRevenue = $stmt->fetchColumn() ?: 0;

        // Fetch Recent Adverts
        $stmt = $pdo->query("SELECT * FROM adverts ORDER BY created_at DESC LIMIT 10");
        $recentAdverts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch Recent Invoices
        $stmt = $pdo->query("SELECT i.*, a.company_name, a.contact_email FROM invoices i JOIN adverts a ON i.advert_id = a.id ORDER BY i.created_at DESC LIMIT 5");
        $recentInvoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch pending campaigns
        $stmt = $pdo->prepare("
            SELECT a.*, i.invoice_number, i.amount, u.name as user_name 
            FROM adverts a 
            LEFT JOIN invoices i ON a.id = i.advert_id 
            LEFT JOIN users u ON a.created_by = u.id 
            WHERE a.status IN ('pending_payment', 'pending_approval') 
            ORDER BY a.created_at DESC
        ");
        $stmt->execute();
        $pendingCampaigns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $error = "Sales tables not found. Please run database migration.";
    }

} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    // Log error for debugging
    error_log("Sales Dashboard Error: " . $e->getMessage());
}

$pageTitle = "Corporate Sales & Adverts";
$pageSubtitle = "Manage banner ads, invoices, and campaigns";
$pageActions = '
    <div class="flex gap-3">
        <button onclick="openPricingModal()" class="flex items-center gap-2 px-4 py-2 bg-white text-gray-700 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors shadow-sm">
            <i data-lucide="tag" class="w-4 h-4"></i>
            <span>Manage Prices</span>
        </button>
        <button onclick="openQuoteModal()" class="flex items-center gap-2 px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors shadow-sm">
            <i data-lucide="send" class="w-4 h-4"></i>
            <span>Send Quote</span>
        </button>
        <button onclick="openCreateAdvertModal()" class="flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors shadow-sm">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>New Campaign</span>
        </button>
    </div>
';

ob_start();
?>

<!-- Stats Overview -->
<?php if ($error): ?>
    <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded-r-lg">
        <div class="flex">
            <div class="flex-shrink-0">
                <i data-lucide="alert-circle" class="h-5 w-5 text-red-400"></i>
            </div>
            <div class="ml-3">
                <p class="text-sm text-red-700"><?= htmlspecialchars($error) ?></p>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="w-12 h-12 bg-blue-50 rounded-lg flex items-center justify-center text-blue-600">
                <i data-lucide="megaphone" class="w-6 h-6"></i>
            </div>
            <span class="text-xs font-medium text-blue-600 bg-blue-50 px-2 py-1 rounded-full">Total</span>
        </div>
        <h3 class="text-3xl font-bold text-gray-900 mb-1"><?= number_format($stats['total'] ?? 0) ?></h3>
        <p class="text-sm text-gray-500">Total Campaigns</p>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="w-12 h-12 bg-green-50 rounded-lg flex items-center justify-center text-green-600">
                <i data-lucide="activity" class="w-6 h-6"></i>
            </div>
            <span class="text-xs font-medium text-green-600 bg-green-50 px-2 py-1 rounded-full">Live</span>
        </div>
        <h3 class="text-3xl font-bold text-gray-900 mb-1"><?= number_format($stats['active'] ?? 0) ?></h3>
        <p class="text-sm text-gray-500">Active Adverts</p>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="w-12 h-12 bg-yellow-50 rounded-lg flex items-center justify-center text-yellow-600">
                <i data-lucide="clock" class="w-6 h-6"></i>
            </div>
            <span class="text-xs font-medium text-yellow-600 bg-yellow-50 px-2 py-1 rounded-full">Pending</span>
        </div>
        <h3 class="text-3xl font-bold text-gray-900 mb-1"><?= number_format($stats['pending_payment'] ?? 0) ?></h3>
        <p class="text-sm text-gray-500">Awaiting Payment</p>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="w-12 h-12 bg-purple-50 rounded-lg flex items-center justify-center text-purple-600">
                <i data-lucide="dollar-sign" class="w-6 h-6"></i>
            </div>
            <span class="text-xs font-medium text-purple-600 bg-purple-50 px-2 py-1 rounded-full">Revenue</span>
        </div>
        <h3 class="text-3xl font-bold text-gray-900 mb-1">N$ <?= number_format($totalRevenue, 2) ?></h3>
        <p class="text-sm text-gray-500">Total Collected</p>
    </div>
</div>

<!-- Pending Approvals Section -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-yellow-50/50">
        <div>
            <h3 class="font-bold text-gray-900 flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-5 h-5 text-yellow-600"></i>
                Pending Approvals
            </h3>
            <p class="text-sm text-gray-500 mt-1">Campaigns waiting for payment confirmation</p>
        </div>
        <span class="bg-yellow-100 text-yellow-800 text-xs font-bold px-3 py-1 rounded-full">
            <?= count($pendingCampaigns) ?> Pending
        </span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-gray-600">
            <thead class="bg-gray-50 text-gray-900 font-medium">
                <tr>
                    <th class="px-6 py-3">Campaign</th>
                    <th class="px-6 py-3">Client</th>
                    <th class="px-6 py-3">Duration</th>
                    <th class="px-6 py-3">Invoice</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($pendingCampaigns)): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-gray-400 italic">
                            No pending campaigns found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pendingCampaigns as $campaign): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded bg-gray-100 flex items-center justify-center overflow-hidden border border-gray-200 relative group cursor-pointer" onclick="viewImage('<?= htmlspecialchars($campaign['image_url']) ?>')">
                                    <?php if ($campaign['image_url']): ?>
                                        <img src="<?= htmlspecialchars($campaign['image_url']) ?>" class="w-full h-full object-cover group-hover:opacity-75 transition-opacity">
                                        <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity bg-black/10">
                                            <i data-lucide="zoom-in" class="w-4 h-4 text-white drop-shadow-md"></i>
                                        </div>
                                    <?php else: ?>
                                        <i data-lucide="image" class="w-5 h-5 text-gray-400"></i>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <div class="font-medium text-gray-900"><?= htmlspecialchars($campaign['title']) ?></div>
                                    <div class="text-xs text-gray-500"><?= htmlspecialchars($campaign['company_name']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-gray-900"><?= htmlspecialchars($campaign['user_name']) ?></div>
                            <div class="text-xs text-gray-500">ID: #<?= $campaign['created_by'] ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-gray-900"><?= $campaign['duration_days'] ?> Days</div>
                            <div class="text-xs text-gray-500">From <?= date('M d', strtotime($campaign['start_date'])) ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-medium text-gray-900">N$ <?= number_format($campaign['amount'], 2) ?></div>
                            <div class="text-xs text-gray-500">#<?= htmlspecialchars($campaign['invoice_number']) ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 capitalize">
                                <?= str_replace('_', ' ', $campaign['status']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <button onclick="approveCampaign(<?= $campaign['id'] ?>)" class="inline-flex items-center gap-1 bg-green-600 text-white px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-green-700 shadow-sm transition-colors">
                                <i data-lucide="check-circle" class="w-3 h-3"></i>
                                Approve & Activate
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Adverts List -->
    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center">
            <h3 class="font-bold text-gray-900">Campaigns</h3>
            <button class="text-sm text-blue-600 hover:text-blue-800 font-medium">View All</button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600">
                <thead class="bg-gray-50 text-gray-900 font-medium">
                    <tr>
                        <th class="px-6 py-3">Company</th>
                        <th class="px-6 py-3">Placement</th>
                        <th class="px-6 py-3">Duration</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3">Performance</th>
                        <th class="px-6 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($recentAdverts as $ad): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded bg-gray-100 flex items-center justify-center overflow-hidden border border-gray-200 group relative cursor-pointer" onclick="viewImage('<?= htmlspecialchars($ad['image_url']) ?>')">
                                    <?php if ($ad['image_url']): ?>
                                        <img src="<?= htmlspecialchars($ad['image_url']) ?>" class="w-full h-full object-cover group-hover:opacity-75 transition-opacity">
                                        <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity bg-black/10">
                                            <i data-lucide="zoom-in" class="w-4 h-4 text-white drop-shadow-md"></i>
                                        </div>
                                    <?php else: ?>
                                        <i data-lucide="image" class="w-5 h-5 text-gray-400"></i>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <div class="font-medium text-gray-900"><?= htmlspecialchars($ad['company_name']) ?></div>
                                    <div class="text-xs text-gray-500"><?= htmlspecialchars($ad['contact_email']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 capitalize"><?= str_replace('_', ' ', $ad['placement']) ?></td>
                        <td class="px-6 py-4">
                            <div class="text-gray-900"><?= $ad['duration_days'] ?> Days</div>
                            <div class="text-xs text-gray-500">Ends <?= date('M d', strtotime($ad['end_date'])) ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <?php
                            $statusColors = [
                                'active' => 'bg-green-100 text-green-800',
                                'pending_payment' => 'bg-yellow-100 text-yellow-800',
                                'expired' => 'bg-gray-100 text-gray-800',
                                'paused' => 'bg-red-100 text-red-800'
                            ];
                            $colorClass = $statusColors[$ad['status']] ?? 'bg-gray-100 text-gray-800';
                            ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $colorClass ?> capitalize">
                                <?= str_replace('_', ' ', $ad['status']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-4 text-xs">
                                <span title="Impressions"><i data-lucide="eye" class="w-3 h-3 inline mr-1"></i> <?= number_format($ad['impressions']) ?></span>
                                <span title="Clicks"><i data-lucide="mouse-pointer-2" class="w-3 h-3 inline mr-1"></i> <?= number_format($ad['clicks']) ?></span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <?php if ($ad['status'] === 'pending_payment'): ?>
                                <button onclick="markPaid(<?= $ad['id'] ?>)" class="text-green-600 hover:text-green-900 text-xs font-medium mr-2">Approve</button>
                            <?php endif; ?>
                            <div class="inline-flex items-center gap-2">
                                <button onclick='editAdvert(<?= json_encode($ad) ?>)' class="text-blue-600 hover:text-blue-800 p-1 rounded hover:bg-blue-50" title="Edit">
                                    <i data-lucide="edit-2" class="w-4 h-4"></i>
                                </button>
                                <button onclick="deleteAdvert(<?= $ad['id'] ?>)" class="text-red-600 hover:text-red-800 p-1 rounded hover:bg-red-50" title="Delete">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Invoices -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6 border-b border-gray-100">
            <h3 class="font-bold text-gray-900">Recent Invoices</h3>
        </div>
        <div class="divide-y divide-gray-100">
            <?php foreach ($recentInvoices as $invoice): ?>
            <div class="p-4 hover:bg-gray-50 transition-colors">
                <div class="flex justify-between items-start mb-1">
                    <span class="text-xs font-mono text-gray-500">#<?= $invoice['invoice_number'] ?></span>
                    <span class="text-sm font-bold text-gray-900">N$ <?= number_format($invoice['amount'], 2) ?></span>
                </div>
                <div class="text-sm font-medium text-gray-900 mb-2"><?= htmlspecialchars($invoice['company_name']) ?></div>
                <div class="flex items-center justify-between">
                    <span class="text-xs text-gray-500"><?= date('M d, Y', strtotime($invoice['created_at'])) ?></span>
                    <?php if ($invoice['status'] === 'paid'): ?>
                        <span class="text-xs font-bold text-green-600">PAID</span>
                    <?php else: ?>
                        <span class="text-xs font-bold text-yellow-600">PENDING</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Image View Modal -->
<div id="viewImageModal" class="fixed inset-0 bg-black/90 hidden items-center justify-center z-[100] backdrop-blur-sm" onclick="closeViewImageModal()">
    <div class="relative max-w-5xl w-full p-4 flex flex-col items-center justify-center h-full" onclick="event.stopPropagation()">
        <button onclick="closeViewImageModal()" class="absolute top-4 right-4 bg-white/10 hover:bg-white/20 text-white rounded-full p-2 transition-colors z-10">
            <i data-lucide="x" class="w-6 h-6"></i>
        </button>
        <img id="viewModalImage" src="/placeholder.svg" class="max-w-full max-h-[85vh] object-contain rounded-lg shadow-2xl ring-1 ring-white/10">
        <div class="mt-6 flex gap-3">
            <a id="viewModalDownload" href="" download class="flex items-center gap-2 px-6 py-2.5 bg-white text-gray-900 rounded-xl font-bold hover:bg-gray-100 transition-colors shadow-lg">
                <i data-lucide="download" class="w-4 h-4"></i> Download Image
            </a>
            <button onclick="closeViewImageModal()" class="px-6 py-2.5 bg-white/10 text-white rounded-xl font-bold hover:bg-white/20 transition-colors border border-white/10">
                Close Preview
            </button>
        </div>
    </div>
</div>

<!-- Create Advert Modal -->
<div id="createAdvertModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 backdrop-blur-sm">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-lg mx-4 max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
            <h3 class="text-lg font-bold text-gray-900">New Advertising Campaign</h3>
            <button onclick="closeCreateAdvertModal()" class="text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded-full p-1 transition-colors">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form id="createAdvertForm" onsubmit="handleCreateAdvert(event)" class="p-6 space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Company Name *</label>
                    <input type="text" name="company_name" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Contact Email *</label>
                    <input type="email" name="contact_email" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                </div>
            </div>
            
            <div>
                <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Campaign Title *</label>
                <input type="text" name="title" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" placeholder="e.g. Summer Promotion 2025">
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Placement</label>
                <select name="placement" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none bg-white">
                    <option value="dashboard_top">Dashboard Top Banner (Premium)</option>
                    <option value="sidebar_bottom">Sidebar Bottom</option>
                    <option value="feed_interstitial">Feed Interstitial</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Start Date</label>
                    <input type="date" name="start_date" required value="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Duration</label>
                    <select name="duration_days" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none bg-white">
                        <option value="7">1 Week (N$ <?= number_format($currentPrices['7_days'] ?? 1200) ?>)</option>
                        <option value="14">2 Weeks (N$ <?= number_format($currentPrices['14_days'] ?? 2000) ?>)</option>
                        <option value="30" selected>1 Month (N$ <?= number_format($currentPrices['30_days'] ?? 3500) ?>)</option>
                        <option value="180">6 Months (N$ <?= number_format($currentPrices['180_days'] ?? 18000) ?>)</option>
                        <option value="365">1 Year (N$ <?= number_format($currentPrices['365_days'] ?? 30000) ?>)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Target URL (Click destination)</label>
                <input type="url" name="target_url" placeholder="https://" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Banner Image *</label>
                <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg hover:bg-gray-50 transition-colors cursor-pointer" onclick="document.getElementById('fileInput').click()">
                    <div class="space-y-1 text-center">
                        <i data-lucide="image" class="mx-auto h-12 w-12 text-gray-400"></i>
                        <div class="flex text-sm text-gray-600">
                            <label for="fileInput" class="relative cursor-pointer bg-white rounded-md font-medium text-blue-600 hover:text-blue-500 focus-within:outline-none">
                                <span>Upload a file</span>
                                <input id="fileInput" name="image_file" type="file" class="sr-only" accept="image/*" onchange="previewFile(this)">
                            </label>
                            <p class="pl-1">or drag and drop</p>
                        </div>
                        <p class="text-xs text-gray-500">PNG, JPG, GIF up to 5MB</p>
                    </div>
                </div>
                <div id="imagePreview" class="hidden mt-2 relative rounded-lg overflow-hidden border border-gray-200">
                    <img src="/placeholder.svg" class="w-full h-32 object-cover">
                    <button type="button" onclick="clearFile()" class="absolute top-1 right-1 bg-red-500 text-white p-1 rounded-full shadow hover:bg-red-600">
                        <i data-lucide="x" class="w-3 h-3"></i>
                    </button>
                </div>
            </div>

            <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-100 bg-gray-50 -mx-6 -mb-6 px-6 py-4 rounded-b-xl">
                <button type="button" onclick="closeCreateAdvertModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg font-medium transition-colors">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 shadow-sm font-medium transition-colors flex items-center gap-2">
                    <span>Create Campaign</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Pricing Modal -->
<div id="pricingModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 backdrop-blur-sm">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md mx-4">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50/50 rounded-t-xl">
            <h3 class="text-lg font-bold text-gray-900">Manage Pricing</h3>
            <button onclick="closePricingModal()" class="text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded-full p-1 transition-colors">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form id="pricingForm" onsubmit="handleUpdatePricing(event)" class="p-6 space-y-4">
            <div class="space-y-3">
                <?php
                $tiers = [
                    '7_days' => '1 Week',
                    '14_days' => '2 Weeks',
                    '30_days' => '1 Month',
                    '180_days' => '6 Months',
                    '240_days' => '8 Months',
                    '365_days' => '1 Year'
                ];
                foreach ($tiers as $key => $label):
                ?>
                <div class="flex items-center justify-between">
                    <label class="text-sm font-medium text-gray-700"><?= $label ?></label>
                    <div class="relative rounded-md shadow-sm w-32">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                            <span class="text-gray-500 sm:text-sm">N$</span>
                        </div>
                        <input type="number" name="ad_price_<?= $key ?>" value="<?= $currentPrices[$key] ?? 0 ?>" class="block w-full rounded-md border-gray-300 pl-10 focus:border-blue-500 focus:ring-blue-500 sm:text-sm py-2" placeholder="0.00">
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-100">
                <button type="button" onclick="closePricingModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg font-medium">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 shadow-sm font-medium">Save Prices</button>
            </div>
        </form>
    </div>
</div>

<!-- Quote Modal -->
<div id="quoteModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 backdrop-blur-sm">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md mx-4">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50/50 rounded-t-xl">
            <h3 class="text-lg font-bold text-gray-900">Send Quotation</h3>
            <button onclick="closeQuoteModal()" class="text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded-full p-1 transition-colors">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form action="<?= BASE_PATH ?>/api/sales/send_quote.php" method="POST" class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Client Name</label>
                <input type="text" name="name" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Email Address</label>
                <input type="email" name="email" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Duration</label>
                    <select name="duration" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                        <option value="7">1 Week</option>
                        <option value="14">2 Weeks</option>
                        <option value="30">1 Month</option>
                        <option value="180">6 Months</option>
                        <option value="365">1 Year</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Placement</label>
                    <select name="placement" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                        <option value="home_top">Home Top</option>
                        <option value="dashboard_sidebar">Sidebar</option>
                        <option value="feed_inline">Feed Inline</option>
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-100">
                <button type="button" onclick="closeQuoteModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg font-medium">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 shadow-sm font-medium">Send Quote</button>
            </div>
        </form>
    </div>
</div>

<script>
function openCreateAdvertModal() {
    const modal = document.getElementById('createAdvertModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeCreateAdvertModal() {
    const modal = document.getElementById('createAdvertModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function previewFile(input) {
    const preview = document.getElementById('imagePreview');
    const img = preview.querySelector('img');
    const file = input.files[0];

    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            preview.classList.remove('hidden');
        }
        reader.readAsDataURL(file);
    }
}

function clearFile() {
    document.getElementById('fileInput').value = '';
    document.getElementById('imagePreview').classList.add('hidden');
}

async function handleCreateAdvert(e) {
    e.preventDefault();
    
    const btn = e.target.querySelector('button[type="submit"]');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<span class="animate-spin mr-2">⏳</span> Creating...';
    btn.disabled = true;

    const formData = new FormData(e.target);
    // Note: FormData automatically handles file uploads
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/sales/create_advert.php', {
            method: 'POST',
            // Do NOT set Content-Type header for FormData, browser does it automatically with boundary
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('Campaign created successfully! An invoice has been emailed to the client.');
            window.location.reload();
        } else {
            throw new Error(result.error || 'Failed to create campaign');
        }
        
    } catch (error) {
        console.error('Error:', error);
        alert(error.message);
    } finally {
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
}

// Pricing Modal Functions
function openPricingModal() {
    const modal = document.getElementById('pricingModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closePricingModal() {
    const modal = document.getElementById('pricingModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

async function handleUpdatePricing(e) {
    e.preventDefault();
    const btn = e.target.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML = 'Saving...';

    const formData = new FormData(e.target);
    const data = Object.fromEntries(formData.entries());

    try {
        const response = await fetch('<?= BASE_PATH ?>/api/sales/update_pricing.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        if(result.success) {
            alert('Prices updated successfully');
            window.location.reload();
        } else {
            throw new Error(result.error || 'Failed to update prices');
        }
    } catch(err) {
        alert(err.message);
    } finally {
        btn.disabled = false;
        btn.innerHTML = 'Save Prices';
    }
}

// Quote Modal Functions
function openQuoteModal() {
    const modal = document.getElementById('quoteModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeQuoteModal() {
    const modal = document.getElementById('quoteModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function deleteAdvert(id) {
    if(!confirm('Are you sure you want to delete this campaign? This cannot be undone.')) return;
    
    fetch('<?= BASE_PATH ?>/api/sales/delete_advert.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id: id})
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) window.location.reload();
        else alert(data.error || 'Failed to delete');
    })
    .catch(err => alert('Network error'));
}

function editAdvert(ad) {
    const modal = document.getElementById('createAdvertModal');
    const form = document.getElementById('createAdvertForm');
    const title = modal.querySelector('h3');
    const btn = form.querySelector('button[type="submit"]');
    
    // Update Modal Title
    title.textContent = 'Edit Campaign: ' + ad.title;
    btn.innerHTML = '<span>Update Campaign</span> <i data-lucide="save" class="w-4 h-4"></i>';
    
    // Populate Fields
    form.querySelector('[name="company_name"]').value = ad.company_name;
    form.querySelector('[name="contact_email"]').value = ad.contact_email;
    form.querySelector('[name="title"]').value = ad.title;
    form.querySelector('[name="placement"]').value = ad.placement;
    form.querySelector('[name="start_date"]').value = ad.start_date;
    form.querySelector('[name="duration_days"]').value = ad.duration_days;
    form.querySelector('[name="target_url"]').value = ad.target_url;
    
    // Add ID hidden field if not exists
    let idInput = form.querySelector('input[name="id"]');
    if (!idInput) {
        idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'id';
        form.appendChild(idInput);
    }
    idInput.value = ad.id;

    // Change form action to update
    form.onsubmit = handleUpdateAdvert;
    
    // Show preview if image exists
    if (ad.image_url) {
        const preview = document.getElementById('imagePreview');
        preview.querySelector('img').src = ad.image_url;
        preview.classList.remove('hidden');
        
        // Add hidden input for existing image URL
        let imgInput = form.querySelector('input[name="image_url"]');
        if (!imgInput) {
            imgInput = document.createElement('input');
            imgInput.type = 'hidden';
            imgInput.name = 'image_url';
            form.appendChild(imgInput);
        }
        imgInput.value = ad.image_url;
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

async function handleUpdateAdvert(e) {
    e.preventDefault();
    const btn = e.target.querySelector('button[type="submit"]');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<span class="animate-spin mr-2">⏳</span> Updating...';
    btn.disabled = true;

    const formData = new FormData(e.target);
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/sales/update_advert.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('Campaign updated successfully!');
            window.location.reload();
        } else {
            throw new Error(result.error || 'Failed to update campaign');
        }
    } catch (error) {
        console.error('Error:', error);
        alert(error.message);
    } finally {
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
}

function markPaid(id) {
    if(confirm('Mark this campaign as PAID? This will activate the ads immediately.')) {
        fetch('<?= BASE_PATH ?>/api/sales/update_status.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({id: id, status: 'active'})
        })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                alert('Payment marked as received. Ads are live.');
                window.location.reload();
            } else {
                alert(data.error || 'Failed to update status');
            }
        })
        .catch(err => alert('Network error'));
    }
}

async function approveCampaign(id) {
    if (!confirm('Are you sure you want to approve this campaign? This will mark the invoice as paid and activate the ad immediately.')) return;

    try {
        const res = await fetch('<?= BASE_PATH ?>/api/admin/campaigns/approve.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id })
        });
        const data = await res.json();
        
        if (data.success) {
            // Show success toast/alert
            const toast = document.createElement('div');
            toast.className = 'fixed top-4 right-4 bg-green-600 text-white px-6 py-4 rounded-xl shadow-2xl flex items-center gap-3 z-50 animate-bounce';
            toast.innerHTML = '<i data-lucide="check-circle" class="w-5 h-5"></i> <span class="font-bold">Campaign Approved!</span>';
            document.body.appendChild(toast);
            setTimeout(() => window.location.reload(), 1000);
        } else {
            alert('Error: ' + (data.error || 'Unknown error occurred'));
        }
    } catch (e) {
        console.error(e);
        alert('Failed to process request');
    }
}

function viewImage(url) {
    if (!url) return;
    const modal = document.getElementById('viewImageModal');
    const img = document.getElementById('viewModalImage');
    const download = document.getElementById('viewModalDownload');
    
    img.src = url;
    download.href = url;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
}

function closeViewImageModal() {
    const modal = document.getElementById('viewImageModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.getElementById('viewModalImage').src = '';
    document.body.style.overflow = '';
}

// Close on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeViewImageModal();
    }
});
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/admin_new.php';
?>
