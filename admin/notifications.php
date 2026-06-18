<?php
/**
 * Admin Notifications & Broadcast - Professional Dashboard
 * Uses new AdminLayout system
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Notifications & Broadcast')
       ->setPageDescription('Manage system notifications and send broadcasts')
       ->setSidebarActive('notifications')
       ->addBreadcrumb('Notifications');

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Tabs -->
    <div class="border-b border-gray-200">
        <nav class="flex gap-4">
            <button onclick="switchTab('broadcast')" id="tab-broadcast" class="notif-tab px-4 py-3 text-sm font-bold border-b-2 border-red-600 text-red-600">
                <i data-lucide="megaphone" class="w-4 h-4 inline mr-2"></i>Send Broadcast
            </button>
            <button onclick="switchTab('history')" id="tab-history" class="notif-tab px-4 py-3 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700">
                <i data-lucide="history" class="w-4 h-4 inline mr-2"></i>History
            </button>
        </nav>
    </div>

    <!-- Broadcast Tab -->
    <div id="content-broadcast" class="tab-content">
        <div class="bg-gradient-to-r from-red-600 to-red-700 rounded-2xl p-6 text-white shadow-xl">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                    <i data-lucide="megaphone" class="w-6 h-6"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold">Broadcast Message</h2>
                    <p class="text-white/80 text-sm">Send notifications and emails to users</p>
                </div>
            </div>
            
            <form id="broadcast-form" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-white/90 mb-2">Target Audience</label>
                        <select name="target_role" id="target_role" onchange="updateRecipientCount()" class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-xl text-white focus:ring-2 focus:ring-white/50">
                            <option value="all">All Users</option>
                            <option value="teacher">Teachers Only</option>
                            <option value="hod">HODs Only</option>
                            <option value="principal">Principals Only</option>
                            <option value="premium">Premium Users</option>
                            <option value="standard">Standard Users</option>
                            <option value="pending">Pending Approval</option>
                        </select>
                        <p class="text-white/60 text-xs mt-1"><span id="recipientCount">Loading...</span> recipients</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-white/90 mb-2">Notification Title *</label>
                        <input type="text" name="title" required placeholder="Important Announcement" 
                            class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-xl text-white placeholder-white/50 focus:ring-2 focus:ring-white/50">
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white/90 mb-2">Message Content *</label>
                    <textarea name="message" rows="4" required placeholder="Enter your broadcast message here..."
                        class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-xl text-white placeholder-white/50 focus:ring-2 focus:ring-white/50 resize-none"></textarea>
                </div>
                
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pt-2">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="send_email" id="send_email" class="w-5 h-5 rounded">
                        <span class="text-white font-medium">Also send Email</span>
                    </label>
                    
                    <button type="submit" id="broadcast-btn" class="px-6 py-3 bg-white text-red-600 rounded-xl font-bold hover:bg-gray-100 transition-all flex items-center gap-2 shadow-lg">
                        <i data-lucide="send" class="w-5 h-5"></i> Send Broadcast
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- History Tab -->
    <div id="content-history" class="tab-content hidden">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="p-6 border-b border-gray-200 flex justify-between items-center">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Broadcast History</h3>
                    <p class="text-sm text-gray-500">Previously sent broadcasts</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-4 text-left font-semibold text-gray-700">Title</th>
                            <th class="px-6 py-4 text-left font-semibold text-gray-700">Target</th>
                            <th class="px-6 py-4 text-left font-semibold text-gray-700">Notifications</th>
                            <th class="px-6 py-4 text-left font-semibold text-gray-700">Emails</th>
                            <th class="px-6 py-4 text-left font-semibold text-gray-700">Sent At</th>
                        </tr>
                    </thead>
                    <tbody id="historyList" class="divide-y divide-gray-100">
                        <tr><td colspan="5" class="px-6 py-12 text-center text-gray-500">Loading history...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Result Modal -->
<div id="broadcast-result-modal" class="fixed inset-0 bg-black/50 z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6">
        <div id="broadcast-result-content" class="text-center"></div>
    </div>
</div>

<script>
let currentTab = 'broadcast';

function switchTab(tab) {
    currentTab = tab;
    document.querySelectorAll('.notif-tab').forEach(t => {
        t.classList.remove('border-red-600', 'text-red-600', 'font-bold');
        t.classList.add('border-transparent', 'text-gray-500', 'font-medium');
    });
    document.getElementById(`tab-${tab}`).classList.remove('border-transparent', 'text-gray-500', 'font-medium');
    document.getElementById(`tab-${tab}`).classList.add('border-red-600', 'text-red-600', 'font-bold');
    
    document.querySelectorAll('.tab-content').forEach(c => c.classList.add('hidden'));
    document.getElementById(`content-${tab}`).classList.remove('hidden');
    
    if (tab === 'history') loadBroadcastHistory();
}

async function updateRecipientCount() {
    const target = document.getElementById('target_role').value;
    try {
        const response = await fetch(`<?= BASE_PATH ?>/api/admin/broadcasts/recipient-count.php?target=${target}`);
        const data = await response.json();
        document.getElementById('recipientCount').textContent = data.count || 0;
    } catch (e) { document.getElementById('recipientCount').textContent = 'Unknown'; }
}

document.getElementById('broadcast-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const btn = document.getElementById('broadcast-btn');
    btn.innerHTML = '<i data-lucide="loader-2" class="w-5 h-5 animate-spin"></i> Sending...';
    btn.disabled = true;
    lucide.createIcons();
    
    const formData = new FormData(this);
    const jsonData = {
        title: formData.get('title'),
        message: formData.get('message'),
        target_role: formData.get('target_role'),
        send_email: formData.get('send_email') === 'on'
    };
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/notifications/send.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(jsonData)
        });
        
        const result = await response.json();
        showBroadcastResult(result.success, result);
        if (result.success) this.reset();
    } catch (error) {
        showBroadcastResult(false, { message: 'Network error. Please try again.' });
    }
    
    btn.innerHTML = '<i data-lucide="send" class="w-5 h-5"></i> Send Broadcast';
    btn.disabled = false;
    lucide.createIcons();
});

function showBroadcastResult(success, data) {
    const modal = document.getElementById('broadcast-result-modal');
    const content = document.getElementById('broadcast-result-content');
    
    if (success) {
        content.innerHTML = `
            <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i data-lucide="check-circle" class="w-10 h-10 text-green-600"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-900 mb-2">Broadcast Sent!</h3>
            <p class="text-gray-600 mb-4">${data.message || 'Your message has been delivered.'}</p>
            <div class="grid grid-cols-2 gap-4 bg-gray-50 rounded-xl p-4 mb-6">
                <div class="text-center"><p class="text-3xl font-bold text-blue-600">${data.notifications_sent || 0}</p><p class="text-xs text-gray-500">Notifications</p></div>
                <div class="text-center"><p class="text-3xl font-bold text-green-600">${data.emails_sent || 0}</p><p class="text-xs text-gray-500">Emails</p></div>
            </div>
            <button onclick="closeBroadcastModal()" class="w-full py-3 bg-red-600 text-white rounded-xl font-bold hover:bg-red-700 transition">Done</button>
        `;
    } else {
        content.innerHTML = `
            <div class="w-20 h-20 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i data-lucide="x-circle" class="w-10 h-10 text-red-600"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-900 mb-2">Failed to Send</h3>
            <p class="text-gray-600 mb-6">${data.message || 'Something went wrong. Please try again.'}</p>
            <button onclick="closeBroadcastModal()" class="w-full py-3 bg-gray-200 text-gray-700 rounded-xl font-bold hover:bg-gray-300 transition">Close</button>
        `;
    }
    
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    lucide.createIcons();
}

function closeBroadcastModal() {
    document.getElementById('broadcast-result-modal').classList.add('hidden');
    document.getElementById('broadcast-result-modal').classList.remove('flex');
}

async function loadBroadcastHistory() {
    const tbody = document.getElementById('historyList');
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/broadcasts/history.php');
        const data = await response.json();
        
        if (data.success && data.broadcasts && data.broadcasts.length > 0) {
            tbody.innerHTML = data.broadcasts.map(b => `
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 font-semibold text-gray-900">${b.title}</td>
                    <td class="px-6 py-4"><span class="px-3 py-1 bg-gray-100 rounded-full text-xs font-semibold">${b.target_role || 'All'}</span></td>
                    <td class="px-6 py-4 text-blue-600 font-semibold">${b.notification_count || 0}</td>
                    <td class="px-6 py-4 text-green-600 font-semibold">${b.email_count || 0}</td>
                    <td class="px-6 py-4 text-gray-500">${new Date(b.created_at).toLocaleString()}</td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="5" class="px-6 py-12 text-center text-gray-500">No broadcasts yet</td></tr>';
        }
    } catch (error) {
        tbody.innerHTML = '<tr><td colspan="5" class="px-6 py-4 text-center text-red-500">Error loading history</td></tr>';
    }
}

updateRecipientCount();
</script>

<?php $layout->renderFooter(); ?>
