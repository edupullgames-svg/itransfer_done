<?php
require_once __DIR__ . '/../../config.php';
requireAdmin();

$pageTitle = 'Notifications & Broadcast';
$pageSubtitle = 'Manage system notifications, send broadcasts, and view history';

ob_start();
?>

<div class="space-y-6">
    <!-- Added tabs for different sections -->
    <div class="border-b border-gray-200">
        <nav class="flex -mb-px gap-4">
            <button onclick="switchNotifTab('broadcast')" id="tab-broadcast" class="notif-tab px-4 py-3 text-sm font-bold border-b-2 border-blue-600 text-blue-600">
                <i data-lucide="megaphone" class="w-4 h-4 inline mr-2"></i>Send Broadcast
            </button>
            <button onclick="switchNotifTab('scheduled')" id="tab-scheduled" class="notif-tab px-4 py-3 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700">
                <i data-lucide="calendar" class="w-4 h-4 inline mr-2"></i>Scheduled
            </button>
            <button onclick="switchNotifTab('history')" id="tab-history" class="notif-tab px-4 py-3 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700">
                <i data-lucide="history" class="w-4 h-4 inline mr-2"></i>History
            </button>
            <button onclick="switchNotifTab('notifications')" id="tab-notifications" class="notif-tab px-4 py-3 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700">
                <i data-lucide="bell" class="w-4 h-4 inline mr-2"></i>System Notifications
            </button>
        </nav>
    </div>

    <!-- Broadcast Tab -->
    <div id="content-broadcast" class="tab-content">
        <div class="bg-gradient-to-r from-indigo-600 to-purple-600 rounded-2xl p-6 text-white shadow-xl">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                    <i data-lucide="megaphone" class="w-6 h-6"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold">Broadcast Message</h2>
                    <p class="text-white/80 text-sm">Send notifications and emails to users in real-time</p>
                </div>
            </div>
            
            <form id="broadcast-form" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-white/90 mb-2">Target Audience</label>
                        <select name="target_role" id="target_role" onchange="updateRecipientCount()" class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-xl text-white focus:ring-2 focus:ring-white/50 focus:border-transparent outline-none">
                            <option value="all">All Users</option>
                            <option value="teacher">Teachers Only</option>
                            <option value="hod">HODs Only</option>
                            <option value="principal">Principals Only</option>
                            <option value="secretary">Secretaries Only</option>
                            <option value="premium">Premium Users</option>
                            <option value="standard">Standard Users</option>
                            <option value="free">Free Users</option>
                            <option value="pending">Pending Approval</option>
                        </select>
                        <!-- Added recipient count preview -->
                        <p class="text-white/60 text-xs mt-1">
                            <span id="recipientCount">Loading...</span> recipients
                        </p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-white/90 mb-2">Notification Title *</label>
                        <input type="text" name="title" required placeholder="Important Announcement" 
                            class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-xl text-white placeholder-white/50 focus:ring-2 focus:ring-white/50 focus:border-transparent outline-none">
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-white/90 mb-2">Message Content *</label>
                    <textarea name="message" rows="4" required placeholder="Enter your broadcast message here..."
                        class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-xl text-white placeholder-white/50 focus:ring-2 focus:ring-white/50 focus:border-transparent outline-none resize-none"></textarea>
                </div>
                
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pt-2">
                    <div class="flex flex-col sm:flex-row gap-4">
                        <label class="flex items-center gap-3 cursor-pointer group">
                            <div class="relative">
                                <input type="checkbox" name="send_email" id="send_email" class="peer sr-only">
                                <div class="w-12 h-6 bg-white/20 rounded-full peer-checked:bg-green-400 transition-colors"></div>
                                <div class="absolute left-1 top-1 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-6"></div>
                            </div>
                            <div>
                                <span class="text-white font-medium">Also send Email</span>
                                <p class="text-white/60 text-xs">Send email notification</p>
                            </div>
                        </label>
                        
                        <!-- Added schedule option -->
                        <label class="flex items-center gap-3 cursor-pointer group">
                            <div class="relative">
                                <input type="checkbox" name="schedule_broadcast" id="schedule_broadcast" onchange="toggleScheduleOptions()" class="peer sr-only">
                                <div class="w-12 h-6 bg-white/20 rounded-full peer-checked:bg-amber-400 transition-colors"></div>
                                <div class="absolute left-1 top-1 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-6"></div>
                            </div>
                            <div>
                                <span class="text-white font-medium">Schedule for later</span>
                                <p class="text-white/60 text-xs">Send at specific time</p>
                            </div>
                        </label>
                    </div>
                    
                    <button type="submit" id="broadcast-btn" class="px-6 py-3 bg-white text-indigo-600 rounded-xl font-bold hover:bg-gray-100 transition-all flex items-center gap-2 shadow-lg">
                        <i data-lucide="send" class="w-5 h-5"></i>
                        Send Broadcast
                    </button>
                </div>
                
                <!-- Schedule options (hidden by default) -->
                <div id="scheduleOptions" class="hidden bg-white/10 rounded-xl p-4 mt-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-white/90 mb-2">Schedule Date</label>
                            <input type="date" name="schedule_date" id="schedule_date" min="<?= date('Y-m-d') ?>" 
                                class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-xl text-white focus:ring-2 focus:ring-white/50 outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-white/90 mb-2">Schedule Time</label>
                            <input type="time" name="schedule_time" id="schedule_time" 
                                class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-xl text-white focus:ring-2 focus:ring-white/50 outline-none">
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Scheduled Broadcasts Tab -->
    <div id="content-scheduled" class="tab-content hidden">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Scheduled Broadcasts</h3>
                    <p class="text-sm text-gray-500">Broadcasts waiting to be sent</p>
                </div>
                <button onclick="refreshScheduled()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors text-sm">
                    <i data-lucide="refresh-cw" class="w-4 h-4 inline mr-1"></i> Refresh
                </button>
            </div>
            <div id="scheduledList" class="divide-y divide-gray-100">
                <div class="p-8 text-center text-gray-500">
                    <i data-lucide="loader-2" class="w-8 h-8 mx-auto mb-2 animate-spin text-gray-300"></i>
                    Loading scheduled broadcasts...
                </div>
            </div>
        </div>
    </div>

    <!-- Broadcast History Tab -->
    <div id="content-history" class="tab-content hidden">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Broadcast History</h3>
                    <p class="text-sm text-gray-500">Previously sent broadcasts</p>
                </div>
                <button onclick="exportBroadcastHistory()" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors text-sm">
                    <i data-lucide="download" class="w-4 h-4 inline mr-1"></i> Export
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Title</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Target</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Notifications</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Emails</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Sent At</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Sent By</th>
                        </tr>
                    </thead>
                    <tbody id="historyList" class="divide-y divide-gray-100">
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-gray-500">Loading history...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- System Notifications Tab -->
    <div id="content-notifications" class="tab-content hidden">
        <div class="flex justify-between items-center mb-4">
            <div class="flex gap-3">
                <button onclick="markAllAsRead()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                    <i data-lucide="check-check" class="w-4 h-4 inline mr-2"></i>
                    Mark All as Read
                </button>
            </div>
            <div class="text-sm text-gray-500">
                <span id="unread-count">0</span> unread notifications
            </div>
        </div>

        <div id="notifications-container" class="space-y-3">
            <div class="text-center py-12">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600 mx-auto"></div>
                <p class="text-gray-500 mt-2">Loading notifications...</p>
            </div>
        </div>
    </div>
</div>

<!-- Broadcast Result Modal -->
<div id="broadcast-result-modal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6">
        <div id="broadcast-result-content" class="text-center">
        </div>
    </div>
</div>

<script>
let notifications = [];
let currentNotifTab = 'broadcast';

function switchNotifTab(tab) {
    currentNotifTab = tab;
    
    // Update tab styles
    document.querySelectorAll('.notif-tab').forEach(t => {
        t.classList.remove('border-blue-600', 'text-blue-600', 'font-bold');
        t.classList.add('border-transparent', 'text-gray-500', 'font-medium');
    });
    document.getElementById(`tab-${tab}`).classList.remove('border-transparent', 'text-gray-500', 'font-medium');
    document.getElementById(`tab-${tab}`).classList.add('border-blue-600', 'text-blue-600', 'font-bold');
    
    // Show/hide content
    document.querySelectorAll('.tab-content').forEach(c => c.classList.add('hidden'));
    document.getElementById(`content-${tab}`).classList.remove('hidden');
    
    // Load tab-specific data
    if (tab === 'scheduled') loadScheduledBroadcasts();
    if (tab === 'history') loadBroadcastHistory();
    if (tab === 'notifications') loadNotifications();
}

function toggleScheduleOptions() {
    const checked = document.getElementById('schedule_broadcast').checked;
    const options = document.getElementById('scheduleOptions');
    const btn = document.getElementById('broadcast-btn');
    
    if (checked) {
        options.classList.remove('hidden');
        btn.innerHTML = '<i data-lucide="calendar" class="w-5 h-5"></i> Schedule Broadcast';
    } else {
        options.classList.add('hidden');
        btn.innerHTML = '<i data-lucide="send" class="w-5 h-5"></i> Send Broadcast';
    }
    lucide.createIcons();
}

async function updateRecipientCount() {
    const target = document.getElementById('target_role').value;
    try {
        const response = await fetch(`<?= BASE_PATH ?>/api/admin/broadcasts/recipient-count.php?target=${target}`);
        const data = await response.json();
        document.getElementById('recipientCount').textContent = data.count || 0;
    } catch (e) {
        document.getElementById('recipientCount').textContent = 'Unknown';
    }
}

document.getElementById('broadcast-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const btn = document.getElementById('broadcast-btn');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i data-lucide="loader-2" class="w-5 h-5 animate-spin"></i> Sending...';
    btn.disabled = true;
    
    const formData = new FormData(this);
    const isScheduled = formData.get('schedule_broadcast') === 'on';
    
    const jsonData = {
        title: formData.get('title'),
        message: formData.get('message'),
        target_role: formData.get('target_role'),
        send_email: formData.get('send_email') === 'on'
    };
    
    if (isScheduled) {
        jsonData.scheduled_at = `${formData.get('schedule_date')} ${formData.get('schedule_time')}:00`;
    }
    
    const endpoint = isScheduled 
        ? '<?= BASE_PATH ?>/api/admin/broadcasts/schedule.php'
        : '<?= BASE_PATH ?>/api/admin/notifications/send.php';
    
    try {
        const response = await fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(jsonData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showBroadcastResult(true, result);
            this.reset();
            document.getElementById('scheduleOptions').classList.add('hidden');
        } else {
            showBroadcastResult(false, { message: result.message || 'Failed to send broadcast' });
        }
    } catch (error) {
        console.error('Broadcast error:', error);
        showBroadcastResult(false, { message: 'Network error. Please try again.' });
    }
    
    btn.innerHTML = originalText;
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
            <h3 class="text-2xl font-bold text-gray-900 mb-2">${data.scheduled_at ? 'Broadcast Scheduled!' : 'Broadcast Sent!'}</h3>
            <p class="text-gray-600 mb-4">${data.message || 'Your message has been delivered.'}</p>
            ${!data.scheduled_at ? `
            <div class="grid grid-cols-2 gap-4 bg-gray-50 rounded-xl p-4 mb-6">
                <div class="text-center">
                    <p class="text-3xl font-bold text-blue-600">${data.notifications_sent || 0}</p>
                    <p class="text-xs text-gray-500">Notifications</p>
                </div>
                <div class="text-center">
                    <p class="text-3xl font-bold text-green-600">${data.emails_sent || 0}</p>
                    <p class="text-xs text-gray-500">Emails</p>
                </div>
            </div>
            ` : ''}
            ${data.warning ? `<p class="text-amber-600 text-sm mb-4"><i data-lucide="alert-triangle" class="w-4 h-4 inline mr-1"></i>${data.warning}</p>` : ''}
            <button onclick="closeBroadcastModal()" class="w-full py-3 bg-blue-600 text-white rounded-xl font-bold hover:bg-blue-700 transition">Done</button>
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
    const modal = document.getElementById('broadcast-result-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    loadNotifications();
}

async function loadScheduledBroadcasts() {
    const container = document.getElementById('scheduledList');
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/broadcasts/scheduled.php');
        const data = await response.json();
        
        if (data.success && data.broadcasts && data.broadcasts.length > 0) {
            container.innerHTML = data.broadcasts.map(b => `
                <div class="p-4 hover:bg-gray-50 flex items-center justify-between">
                    <div class="flex-1">
                        <h4 class="font-semibold text-gray-900">${escapeHtml(b.title)}</h4>
                        <p class="text-sm text-gray-500 line-clamp-1">${escapeHtml(b.message)}</p>
                        <p class="text-xs text-gray-400 mt-1">
                            Target: ${b.target_role} | 
                            Scheduled: ${new Date(b.scheduled_at).toLocaleString()}
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <button onclick="cancelScheduled(${b.id})" class="px-3 py-1.5 text-red-600 hover:bg-red-50 rounded-lg text-sm">Cancel</button>
                        <button onclick="sendNow(${b.id})" class="px-3 py-1.5 bg-blue-600 text-white rounded-lg text-sm hover:bg-blue-700">Send Now</button>
                    </div>
                </div>
            `).join('');
        } else {
            container.innerHTML = `
                <div class="p-8 text-center text-gray-500">
                    <i data-lucide="calendar" class="w-12 h-12 mx-auto mb-3 text-gray-300"></i>
                    <p>No scheduled broadcasts</p>
                </div>
            `;
        }
        lucide.createIcons();
    } catch (e) {
        container.innerHTML = '<div class="p-4 text-red-500 text-center">Failed to load</div>';
    }
}

async function loadBroadcastHistory() {
    const container = document.getElementById('historyList');
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/broadcasts/history.php');
        const data = await response.json();
        
        if (data.success && data.broadcasts && data.broadcasts.length > 0) {
            container.innerHTML = data.broadcasts.map(b => `
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4">
                        <span class="font-medium text-gray-900">${escapeHtml(b.title)}</span>
                    </td>
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-700">${b.target_role || 'all'}</span>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-600">${b.notifications_sent || 0}</td>
                    <td class="px-6 py-4 text-sm text-gray-600">${b.emails_sent || 0}</td>
                    <td class="px-6 py-4 text-sm text-gray-600">${b.sent_at ? new Date(b.sent_at).toLocaleString() : '-'}</td>
                    <td class="px-6 py-4 text-sm text-gray-600">${escapeHtml(b.admin_name || 'System')}</td>
                </tr>
            `).join('');
        } else {
            container.innerHTML = '<tr><td colspan="6" class="px-6 py-8 text-center text-gray-500">No broadcast history</td></tr>';
        }
    } catch (e) {
        container.innerHTML = '<tr><td colspan="6" class="px-6 py-4 text-red-500 text-center">Failed to load</td></tr>';
    }
}

function exportBroadcastHistory() {
    window.location.href = '<?= BASE_PATH ?>/api/admin/broadcasts/export.php';
}

function loadNotifications() {
    fetch('<?= BASE_PATH ?>/api/admin/notifications.php?limit=50')
        .then(res => {
            if (!res.ok) throw new Error('Network response was not ok');
            return res.json();
        })
        .then(data => {
            if (data.success) {
                notifications = data.notifications || [];
                document.getElementById('unread-count').textContent = data.unread_count || 0;
                renderNotifications();
            } else {
                showError(data.message || 'Failed to load notifications');
            }
        })
        .catch(err => {
            console.error('Failed to load notifications:', err);
            showError('Failed to connect to server');
        });
}

function showError(message) {
    const container = document.getElementById('notifications-container');
    container.innerHTML = `
        <div class="text-center py-12 bg-white rounded-lg border border-red-200">
            <i data-lucide="alert-circle" class="w-12 h-12 mx-auto text-red-400 mb-3"></i>
            <p class="text-red-500">${message}</p>
            <button onclick="loadNotifications()" class="mt-4 px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Retry</button>
        </div>
    `;
    lucide.createIcons();
}

function renderNotifications() {
    const container = document.getElementById('notifications-container');
    
    if (!notifications || notifications.length === 0) {
        container.innerHTML = `
            <div class="text-center py-12 bg-white rounded-lg border border-gray-200">
                <i data-lucide="bell-off" class="w-12 h-12 mx-auto text-gray-400 mb-3"></i>
                <p class="text-gray-500">No notifications yet</p>
            </div>
        `;
        lucide.createIcons();
        return;
    }
    
    container.innerHTML = notifications.map(notif => {
        const isUnread = notif.is_read == 0;
        const typeColors = {
            'new_user': 'blue',
            'payment_proof': 'green',
            'transfer_request': 'purple',
            'urgent': 'red',
            'system': 'gray',
            'escrow': 'amber',
            'broadcast': 'indigo'
        };
        const color = typeColors[notif.type] || 'gray';
        
        return `
            <div class="bg-white rounded-lg border ${isUnread ? 'border-blue-500 border-l-4' : 'border-gray-200'} p-4 hover:shadow-md transition-shadow">
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-2">
                            ${isUnread ? '<span class="w-2 h-2 bg-red-500 rounded-full"></span>' : ''}
                            <h3 class="font-semibold text-gray-900">${escapeHtml(notif.title || 'Notification')}</h3>
                            <span class="px-2 py-1 text-xs rounded-full bg-${color}-100 text-${color}-700">${escapeHtml(notif.type || 'system')}</span>
                        </div>
                        <p class="text-gray-600 text-sm mb-2">${escapeHtml(notif.message || '').replace(/\n/g, '<br>')}</p>
                        <p class="text-xs text-gray-400">${notif.created_at ? new Date(notif.created_at).toLocaleString() : ''}</p>
                    </div>
                    <div class="flex gap-2 ml-4">
                        ${notif.action_url ? `<a href="${escapeHtml(notif.action_url)}" class="px-3 py-1 text-sm bg-blue-600 text-white rounded hover:bg-blue-700">View</a>` : ''}
                        ${isUnread ? `<button onclick="markAsRead(${notif.id})" class="px-3 py-1 text-sm bg-gray-200 text-gray-700 rounded hover:bg-gray-300">Mark Read</button>` : ''}
                    </div>
                </div>
            </div>
        `;
    }).join('');
    
    lucide.createIcons();
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function markAsRead(notificationId) {
    fetch('<?= BASE_PATH ?>/api/admin/notifications.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'mark_read', notification_id: notificationId })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            loadNotifications();
        }
    })
    .catch(err => console.error('Error:', err));
}

function markAllAsRead() {
    fetch('<?= BASE_PATH ?>/api/admin/notifications.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'mark_all_read' })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            loadNotifications();
        }
    })
    .catch(err => console.error('Error:', err));
}

// Initialize
updateRecipientCount();
loadNotifications();
setInterval(loadNotifications, 15000);
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/admin_new.php';
?>
