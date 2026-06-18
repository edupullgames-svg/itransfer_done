<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Email Campaigns')
       ->setPageDescription('Create and manage email marketing campaigns')
       ->setSidebarActive('campaigns')
       ->addBreadcrumb('Email Campaigns');

// Pagination
$page = (int)($_GET['page'] ?? 1);
$limit = 25;
$offset = ($page - 1) * $limit;

// Get campaigns
$campaigns = [];
$totalCampaigns = 0;

try {
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM email_campaigns");
    $totalCampaigns = $stmt->fetch()['cnt'] ?? 0;

    $stmt = $pdo->prepare("
        SELECT * FROM email_campaigns
        ORDER BY created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$limit, $offset]);
    $campaigns = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Campaigns list error: " . $e->getMessage());
}

$totalPages = ceil($totalCampaigns / $limit);

// Get email queue stats
$queueStats = ['pending' => 0, 'sent' => 0, 'failed' => 0];
try {
    $stmt = $pdo->query("
        SELECT 
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
            COUNT(CASE WHEN status = 'sent' THEN 1 END) as sent,
            COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed
        FROM email_queue
    ");
    $queueStats = $stmt->fetch();
} catch (Exception $e) {
    error_log("Queue stats error: " . $e->getMessage());
}

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Stats Overview -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="mail" class="w-6 h-6 text-blue-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Total Campaigns</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($totalCampaigns) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="clock" class="w-6 h-6 text-yellow-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Pending Emails</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($queueStats['pending'] ?? 0) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="check-circle" class="w-6 h-6 text-green-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Sent Emails</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($queueStats['sent'] ?? 0) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-red-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="x-circle" class="w-6 h-6 text-red-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Failed Emails</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($queueStats['failed'] ?? 0) ?></p>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-bold text-gray-900 mb-4">Quick Actions</h3>
        <div class="flex flex-wrap gap-4">
            <button onclick="openCreateModal()" class="px-4 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                <i data-lucide="plus" class="w-4 h-4"></i> New Campaign
            </button>
            <button onclick="processQueue()" class="px-4 py-2 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-2">
                <i data-lucide="send" class="w-4 h-4"></i> Process Queue
            </button>
            <a href="<?= BASE_PATH ?>/admin/campaigns/templates.php" class="px-4 py-2 bg-purple-600 text-white font-semibold rounded-lg hover:bg-purple-700 transition-colors flex items-center gap-2">
                <i data-lucide="file-text" class="w-4 h-4"></i> Manage Templates
            </a>
        </div>
    </div>

    <!-- Campaigns Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-bold text-gray-900">Email Campaigns</h2>
            <p class="text-sm text-gray-500 mt-1">Showing <?= count($campaigns) ?> of <?= number_format($totalCampaigns) ?> campaigns</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Campaign</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Subject</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Type</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Target</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Status</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Created</th>
                        <th class="px-6 py-4 text-right font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($campaigns)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center">
                            <i data-lucide="inbox" class="w-12 h-12 text-gray-400 mx-auto mb-4"></i>
                            <p class="text-gray-500 font-medium">No campaigns created yet</p>
                            <button onclick="openCreateModal()" class="mt-4 px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors">
                                Create Your First Campaign
                            </button>
                        </td>
                    </tr>
                    <?php else: foreach ($campaigns as $campaign): ?>
                    <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($campaign['name']) ?></div>
                            <div class="text-xs text-gray-500">ID: <?= $campaign['id'] ?></div>
                        </td>
                        <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($campaign['subject']) ?></td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">
                                <?= ucfirst(str_replace('_', ' ', $campaign['campaign_type'])) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                <?= ucfirst(str_replace('_', ' ', $campaign['target_segment'])) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $campaign['is_active'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' ?>">
                                <?= $campaign['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-600"><?= date('M j, Y', strtotime($campaign['created_at'])) ?></td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <button onclick="sendCampaign(<?= $campaign['id'] ?>)" class="px-3 py-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Send Now">
                                    <i data-lucide="send" class="w-4 h-4"></i>
                                </button>
                                <button onclick="toggleCampaign(<?= $campaign['id'] ?>, <?= $campaign['is_active'] ?>)" 
                                        class="px-3 py-2 <?= $campaign['is_active'] ? 'text-yellow-600 hover:bg-yellow-50' : 'text-green-600 hover:bg-green-50' ?> rounded-lg transition-colors" 
                                        title="<?= $campaign['is_active'] ? 'Deactivate' : 'Activate' ?>">
                                    <i data-lucide="<?= $campaign['is_active'] ? 'pause' : 'play' ?>" class="w-4 h-4"></i>
                                </button>
                                <button onclick="deleteCampaign(<?= $campaign['id'] ?>)" class="px-3 py-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Delete">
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
    function openCreateModal() {
        window.location.href = '<?= BASE_PATH ?>/admin/campaigns/create.php';
    }

    function sendCampaign(campaignId) {
        if (confirm('Send this campaign to all targeted users?')) {
            fetch(`<?= BASE_PATH ?>/api/admin/campaigns/send.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ campaign_id: campaignId })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
            })
            .catch(e => showError('Error sending campaign'));
        }
    }

    function toggleCampaign(campaignId, isActive) {
        const action = isActive ? 'deactivate' : 'activate';
        if (confirm(`${action.charAt(0).toUpperCase() + action.slice(1)} this campaign?`)) {
            fetch(`<?= BASE_PATH ?>/api/admin/campaigns/toggle.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ campaign_id: campaignId, action })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) setTimeout(() => location.reload(), 1500);
            })
            .catch(e => showError('Error updating campaign'));
        }
    }

    function deleteCampaign(campaignId) {
        if (confirm('Delete this campaign? This action cannot be undone.')) {
            fetch(`<?= BASE_PATH ?>/api/admin/campaigns/delete.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ campaign_id: campaignId })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) setTimeout(() => location.reload(), 1500);
            })
            .catch(e => showError('Error deleting campaign'));
        }
    }

    function processQueue() {
        if (confirm('Process the email queue now?')) {
            fetch(`<?= BASE_PATH ?>/api/admin/campaigns/process-queue.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' }
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) setTimeout(() => location.reload(), 2000);
            })
            .catch(e => showError('Error processing queue'));
        }
    }
</script>

<?php $layout->renderFooter(); ?>
