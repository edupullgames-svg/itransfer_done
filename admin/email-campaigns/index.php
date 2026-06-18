<?php
/**
 * Email Campaigns Management - Complete Feature
 * Admin page for creating and managing email marketing campaigns
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Email Campaigns')
       ->setPageDescription('Create and manage email marketing campaigns')
       ->setSidebarActive('email-campaigns')
       ->addBreadcrumb('Email Campaigns');

// Fetch email campaigns with stats
$campaigns = [];
try {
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
} catch (Exception $e) {
    error_log("Email campaigns fetch error: " . $e->getMessage());
}

// Calculate stats
$totalCampaigns = count($campaigns);
$totalSent = array_sum(array_column($campaigns, 'sent_count'));
$totalOpened = array_sum(array_column($campaigns, 'opened_count'));
$openRate = $totalSent > 0 ? round(($totalOpened / $totalSent) * 100, 1) : 0;

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
<style>
    :root {
        --brand-blue: #005596;
        --brand-orange: #F39C12;
        --brand-dark: #003D6B;
    }
</style>

<div class="space-y-6">
    <!-- Header with Action Button -->
    <div class="flex flex-col md:flex-row md:justify-between md:items-center gap-4">
        <div>
            <h2 class="text-xl font-bold text-gray-900">Email Campaign Manager</h2>
            <p class="text-sm text-gray-500 mt-1">Send targeted email campaigns to your users</p>
        </div>
        <button onclick="openCreateCampaignModal()" class="inline-flex items-center px-5 py-2.5 text-white font-semibold rounded-lg transition-all shadow-md" style="background: linear-gradient(135deg, var(--brand-blue) 0%, var(--brand-dark) 100%);">
            <i data-lucide="plus" class="w-5 h-5 mr-2"></i>
            Create Campaign
        </button>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
            <div class="flex items-center justify-between mb-2">
                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="mail" class="w-5 h-5 text-blue-600"></i>
                </div>
            </div>
            <h3 class="text-2xl font-bold text-gray-900"><?= $totalCampaigns ?></h3>
            <p class="text-sm text-gray-500">Total Campaigns</p>
        </div>
        
        <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
            <div class="flex items-center justify-between mb-2">
                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="send" class="w-5 h-5 text-green-600"></i>
                </div>
            </div>
            <h3 class="text-2xl font-bold text-gray-900"><?= number_format($totalSent) ?></h3>
            <p class="text-sm text-gray-500">Emails Sent</p>
        </div>
        
        <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
            <div class="flex items-center justify-between mb-2">
                <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="eye" class="w-5 h-5 text-purple-600"></i>
                </div>
            </div>
            <h3 class="text-2xl font-bold text-gray-900"><?= number_format($totalOpened) ?></h3>
            <p class="text-sm text-gray-500">Emails Opened</p>
        </div>
        
        <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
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
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-bold text-gray-900">Campaign List</h2>
            <p class="text-sm text-gray-500 mt-1">Manage all your email campaigns</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Campaign</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Status</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Recipients</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Sent</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Opened</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Date</th>
                        <th class="px-6 py-4 text-right font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($campaigns)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center">
                            <i data-lucide="inbox" class="w-12 h-12 text-gray-400 mx-auto mb-4"></i>
                            <p class="text-gray-500 font-medium">No email campaigns yet</p>
                            <p class="text-sm text-gray-400 mt-1">Create your first campaign to get started</p>
                        </td>
                    </tr>
                    <?php else: foreach ($campaigns as $campaign): ?>
                    <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($campaign['name']) ?></div>
                            <div class="text-xs text-gray-500"><?= htmlspecialchars($campaign['subject']) ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <?php
                            $statusColors = [
                                'draft' => 'bg-gray-100 text-gray-800',
                                'sending' => 'bg-yellow-100 text-yellow-800',
                                'sent' => 'bg-green-100 text-green-800'
                            ];
                            $statusClass = $statusColors[$campaign['status']] ?? 'bg-gray-100 text-gray-800';
                            ?>
                            <span class="px-2.5 py-1 inline-flex text-xs font-semibold rounded-full <?= $statusClass ?>">
                                <?= ucfirst($campaign['status']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-900"><?= number_format($campaign['recipient_count']) ?></td>
                        <td class="px-6 py-4 text-gray-900"><?= number_format($campaign['sent_count']) ?></td>
                        <td class="px-6 py-4">
                            <div class="text-gray-900"><?= number_format($campaign['opened_count']) ?></div>
                            <div class="text-xs text-gray-500">
                                <?= $campaign['sent_count'] > 0 ? round(($campaign['opened_count'] / $campaign['sent_count']) * 100, 1) : 0 ?>%
                            </div>
                        </td>
                        <td class="px-6 py-4 text-gray-500"><?= date('M j, Y', strtotime($campaign['created_at'])) ?></td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex justify-end gap-2">
                                <button onclick="viewCampaign(<?= $campaign['id'] ?>)" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="View Details">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </button>
                                <?php if ($campaign['status'] === 'draft'): ?>
                                <button onclick="deleteCampaign(<?= $campaign['id'] ?>)" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Delete">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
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
                <label class="block text-sm font-semibold text-gray-700 mb-2">Campaign Name</label>
                <input type="text" name="name" required class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none" placeholder="e.g., Welcome New Teachers">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Email Subject</label>
                <input type="text" name="subject" required class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none" placeholder="e.g., Welcome to iTransfer Namibia!">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Email Content *</label>
                <div id="modal-toolbar" class="border border-gray-300 rounded-t-lg bg-gray-50 p-2">
                    <span class="ql-formats">
                        <select class="ql-header"><option selected>Normal</option><option value="1">Heading 1</option><option value="2">Heading 2</option></select>
                    </span>
                    <span class="ql-formats">
                        <button class="ql-bold"></button>
                        <button class="ql-italic"></button>
                        <button class="ql-underline"></button>
                    </span>
                    <span class="ql-formats">
                        <button class="ql-list" value="ordered"></button>
                        <button class="ql-list" value="bullet"></button>
                    </span>
                    <span class="ql-formats">
                        <button class="ql-link"></button>
                    </span>
                    <span class="ql-formats">
                        <button type="button" onclick="insertModalEmoji()" title="Insert Emoji">😊</button>
                    </span>
                </div>
                <div id="modal-editor" class="border-x border-b border-gray-300 rounded-b-lg bg-white" style="min-height: 250px;"></div>
                <textarea name="content" id="modal-content" style="display:none;" required></textarea>
                <p class="text-xs text-gray-500 mt-1">Use {{name}} for user's name and {{email}} for email address</p>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Target Audience</label>
                <select name="target_audience" class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                    <option value="all">All Users</option>
                    <option value="premium">Premium Users Only</option>
                    <option value="standard">Standard Users Only</option>
                    <option value="free">Free Users Only</option>
                    <option value="active_transfers">Users with Active Transfers</option>
                </select>
            </div>
            <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
                <button type="button" onclick="closeCreateCampaignModal()" class="px-5 py-2.5 text-gray-700 hover:bg-gray-100 rounded-xl transition-colors font-semibold">Cancel</button>
                <button type="submit" class="px-5 py-2.5 text-white rounded-xl transition-colors shadow-sm font-semibold" style="background: linear-gradient(135deg, var(--brand-blue) 0%, var(--brand-dark) 100%);">Create & Send</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
<script>
const BASE_PATH = '<?= BASE_PATH ?>';

let modalQuill = new Quill('#modal-editor', {
    theme: 'snow',
    modules: {
        toolbar: '#modal-toolbar'
    },
    placeholder: 'Write your email content here...'
});

function openCreateCampaignModal() {
    document.getElementById('createCampaignModal').classList.remove('hidden');
    document.getElementById('createCampaignModal').classList.add('flex');
    modalQuill.setText('');
}

function closeCreateCampaignModal() {
    document.getElementById('createCampaignModal').classList.add('hidden');
    document.getElementById('createCampaignModal').classList.remove('flex');
    document.getElementById('createCampaignForm').reset();
}

function insertModalEmoji() {
    const emojis = ['😊', '👍', '🎉', '📧', '🚀', '💼', '📚', '✅', '❤️', '🌟', '💡', '🎓', '👨‍🏫', '👩‍🏫', '📝', '🏫'];
    
    const menu = document.createElement('div');
    menu.className = 'absolute bg-white border border-gray-300 rounded-lg shadow-lg p-2 grid grid-cols-8 gap-1 z-50';
    menu.style.top = '50%';
    menu.style.left = '50%';
    menu.style.transform = 'translate(-50%, -50%)';
    
    emojis.forEach(emoji => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.textContent = emoji;
        btn.className = 'text-2xl hover:bg-gray-100 rounded p-1';
        btn.onclick = () => {
            const range = modalQuill.getSelection(true);
            modalQuill.insertText(range.index, emoji);
            document.body.removeChild(menu);
            document.body.removeChild(overlay);
        };
        menu.appendChild(btn);
    });
    
    const overlay = document.createElement('div');
    overlay.className = 'fixed inset-0 z-40';
    overlay.onclick = () => {
        document.body.removeChild(menu);
        document.body.removeChild(overlay);
    };
    
    document.body.appendChild(overlay);
    document.body.appendChild(menu);
}

document.getElementById('createCampaignForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const html = modalQuill.root.innerHTML;
    document.getElementById('modal-content').value = html;
    
    const formData = new FormData(e.target);
    const data = Object.fromEntries(formData);
    
    const button = e.target.querySelector('button[type="submit"]');
    button.disabled = true;
    button.textContent = 'Sending...';
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/email-campaigns/create.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await response.json();
        
        if (result.success) {
            showToast(`Campaign sent to ${result.sent_count} users successfully!`, 'success');
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast(result.message || 'Failed to create campaign', 'error');
            button.disabled = false;
            button.textContent = 'Create & Send';
        }
    } catch (error) {
        showToast('Error creating campaign: ' + error.message, 'error');
        button.disabled = false;
        button.textContent = 'Create & Send';
    }
});

async function deleteCampaign(id) {
    if (!confirm('Delete this campaign? This action cannot be undone.')) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/campaigns/delete.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ campaign_id: id })
        });
        const result = await response.json();
        
        if (result.success) {
            showToast('Campaign deleted successfully!', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast(result.message || 'Failed to delete campaign', 'error');
        }
    } catch (error) {
        showToast('Error deleting campaign', 'error');
    }
}

function viewCampaign(id) {
    window.location.href = `${BASE_PATH}/admin/email-campaigns/view.php?id=${id}`;
}
</script>

<?php $layout->renderFooter(); ?>
