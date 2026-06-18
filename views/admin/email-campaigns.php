<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'super_admin', 'sales_admin'])) {
    header("Location: " . BASE_PATH . "/dashboard");
    exit;
}

// Fetch email campaigns
$stmt = $pdo->query("
    SELECT ec.*, 
        COUNT(DISTINCT er.id) as recipient_count,
        SUM(CASE WHEN er.sent_at IS NOT NULL THEN 1 ELSE 0 END) as sent_count,
        SUM(CASE WHEN er.opened_at IS NOT NULL THEN 1 ELSE 0 END) as opened_count,
        SUM(CASE WHEN er.clicked_at IS NOT NULL THEN 1 ELSE 0 END) as clicked_count
    FROM email_campaigns ec
    LEFT JOIN email_recipients er ON ec.id = er.campaign_id
    GROUP BY ec.id
    ORDER BY ec.created_at DESC
");
$campaigns = $stmt->fetchAll();

$pageTitle = "Email Campaigns";
require_once __DIR__ . '/partials/header.php';
?>

<div class="flex">
    <?php require_once __DIR__ . '/partials/sidebar.php'; ?>
    
    <div class="flex-1 ml-64 min-h-screen bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <!-- Header -->
            <div class="flex flex-col md:flex-row md:justify-between md:items-center gap-4 mb-8">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Email Campaigns</h1>
                    <p class="text-gray-500 mt-1">Create and manage email marketing campaigns</p>
                </div>
                <button onclick="openCreateCampaignModal()" class="inline-flex items-center px-5 py-2.5 bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-bold rounded-xl hover:from-blue-700 hover:to-indigo-700 transition-all shadow-lg">
                    <i data-lucide="plus" class="w-5 h-5 mr-2"></i>
                    Create Campaign
                </button>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <?php
                $totalCampaigns = count($campaigns);
                $totalSent = array_sum(array_column($campaigns, 'sent_count'));
                $totalOpened = array_sum(array_column($campaigns, 'opened_count'));
                $openRate = $totalSent > 0 ? round(($totalOpened / $totalSent) * 100, 1) : 0;
                ?>
                <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                            <i data-lucide="mail" class="w-5 h-5 text-blue-600"></i>
                        </div>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900"><?= $totalCampaigns ?></h3>
                    <p class="text-sm text-gray-500">Total Campaigns</p>
                </div>
                
                <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                            <i data-lucide="send" class="w-5 h-5 text-green-600"></i>
                        </div>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900"><?= number_format($totalSent) ?></h3>
                    <p class="text-sm text-gray-500">Emails Sent</p>
                </div>
                
                <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                            <i data-lucide="eye" class="w-5 h-5 text-purple-600"></i>
                        </div>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900"><?= number_format($totalOpened) ?></h3>
                    <p class="text-sm text-gray-500">Emails Opened</p>
                </div>
                
                <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-10 h-10 bg-amber-100 rounded-lg flex items-center justify-center">
                            <i data-lucide="percent" class="w-5 h-5 text-amber-600"></i>
                        </div>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900"><?= $openRate ?>%</h3>
                    <p class="text-sm text-gray-500">Open Rate</p>
                </div>
            </div>

            <!-- Campaigns Table -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-100">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase">Campaign</th>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase">Recipients</th>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase">Sent</th>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase">Opened</th>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase">Clicked</th>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase">Date</th>
                                <th class="px-6 py-4 text-right text-xs font-bold text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (empty($campaigns)): ?>
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                    <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-3 text-gray-300"></i>
                                    <p class="text-lg font-medium">No email campaigns yet</p>
                                    <p class="text-sm mt-1">Create your first campaign to get started</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($campaigns as $campaign): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="font-medium text-gray-900"><?= htmlspecialchars($campaign['name']) ?></div>
                                    <div class="text-sm text-gray-500"><?= htmlspecialchars($campaign['subject']) ?></div>
                                </td>
                                <td class="px-6 py-4">
                                    <?php
                                    $statusColors = [
                                        'draft' => 'bg-gray-100 text-gray-800',
                                        'scheduled' => 'bg-blue-100 text-blue-800',
                                        'sending' => 'bg-yellow-100 text-yellow-800',
                                        'sent' => 'bg-green-100 text-green-800'
                                    ];
                                    $statusClass = $statusColors[$campaign['status']] ?? 'bg-gray-100 text-gray-800';
                                    ?>
                                    <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $statusClass ?>">
                                        <?= ucfirst($campaign['status']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900"><?= number_format($campaign['recipient_count']) ?></td>
                                <td class="px-6 py-4 text-sm text-gray-900"><?= number_format($campaign['sent_count']) ?></td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-900"><?= number_format($campaign['opened_count']) ?></div>
                                    <div class="text-xs text-gray-500">
                                        <?= $campaign['sent_count'] > 0 ? round(($campaign['opened_count'] / $campaign['sent_count']) * 100, 1) : 0 ?>%
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-900"><?= number_format($campaign['clicked_count']) ?></div>
                                    <div class="text-xs text-gray-500">
                                        <?= $campaign['sent_count'] > 0 ? round(($campaign['clicked_count'] / $campaign['sent_count']) * 100, 1) : 0 ?>%
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500"><?= date('M j, Y', strtotime($campaign['created_at'])) ?></td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex justify-end gap-2">
                                        <?php if ($campaign['status'] === 'draft'): ?>
                                        <button onclick="sendCampaign(<?= $campaign['id'] ?>)" class="text-green-600 hover:text-green-900 font-medium">
                                            <i data-lucide="send" class="w-4 h-4"></i>
                                        </button>
                                        <?php endif; ?>
                                        <button onclick="viewCampaign(<?= $campaign['id'] ?>)" class="text-blue-600 hover:text-blue-900 font-medium">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                        </button>
                                        <?php if ($campaign['status'] === 'draft'): ?>
                                        <button onclick="deleteCampaign(<?= $campaign['id'] ?>)" class="text-red-600 hover:text-red-900 font-medium">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Create Campaign Modal -->
<div id="createCampaignModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 backdrop-blur-sm">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl mx-4 max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b border-gray-100">
            <h3 class="text-xl font-bold text-gray-900">Create Email Campaign</h3>
            <p class="text-sm text-gray-500 mt-1">Design and send email to your users</p>
        </div>
        <form id="createCampaignForm" class="p-6 space-y-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Campaign Name</label>
                <input type="text" name="name" required class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Email Subject</label>
                <input type="text" name="subject" required class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Email Content</label>
                <textarea name="content" rows="8" required class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none resize-none"></textarea>
                <p class="text-xs text-gray-500 mt-1">Use {{name}} for user's name and {{email}} for email address</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Target Audience</label>
                <select name="target_audience" class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                    <option value="all">All Users</option>
                    <option value="premium">Premium Users Only</option>
                    <option value="standard">Standard Users Only</option>
                    <option value="free">Free Users Only</option>
                    <option value="active_transfers">Users with Active Transfers</option>
                </select>
            </div>
            <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
                <button type="button" onclick="closeCreateCampaignModal()" class="px-5 py-2.5 text-gray-700 hover:bg-gray-100 rounded-xl transition-colors font-medium">Cancel</button>
                <button type="submit" class="px-5 py-2.5 bg-blue-600 text-white rounded-xl hover:bg-blue-700 transition-colors shadow-sm font-medium">Create & Send</button>
            </div>
        </form>
    </div>
</div>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>
lucide.createIcons();

const BASE_PATH = '<?= BASE_PATH ?>';

function openCreateCampaignModal() {
    document.getElementById('createCampaignModal').classList.remove('hidden');
    document.getElementById('createCampaignModal').classList.add('flex');
}

function closeCreateCampaignModal() {
    document.getElementById('createCampaignModal').classList.add('hidden');
    document.getElementById('createCampaignModal').classList.remove('flex');
    document.getElementById('createCampaignForm').reset();
}

document.getElementById('createCampaignForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    const data = Object.fromEntries(formData);
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/email-campaigns/create.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await response.json();
        
        if (result.success) {
            alert('Email campaign created and sent successfully!');
            location.reload();
        } else {
            alert(result.message || 'Failed to create campaign');
        }
    } catch (error) {
        alert('Error creating campaign: ' + error.message);
    }
});

async function sendCampaign(id) {
    if (!confirm('Send this campaign now?')) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/email-campaigns/send.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ campaign_id: id })
        });
        const result = await response.json();
        
        if (result.success) {
            alert('Campaign sent successfully!');
            location.reload();
        } else {
            alert(result.message || 'Failed to send campaign');
        }
    } catch (error) {
        alert('Error sending campaign: ' + error.message);
    }
}

async function deleteCampaign(id) {
    if (!confirm('Delete this campaign?')) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/email-campaigns/delete.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ campaign_id: id })
        });
        const result = await response.json();
        
        if (result.success) {
            alert('Campaign deleted successfully!');
            location.reload();
        } else {
            alert(result.message || 'Failed to delete campaign');
        }
    } catch (error) {
        alert('Error deleting campaign: ' + error.message);
    }
}

function viewCampaign(id) {
    window.location.href = `${BASE_PATH}/admin/email-campaign-detail?id=${id}`;
}
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
