<?php
/**
 * Cron Job & Email System Monitor Dashboard
 * Real-time monitoring and diagnostics for all automated systems
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';

requireLogin();
$user = Auth::user();
if (!in_array($user['role'], ['admin', 'super_admin'])) {
    header('Location: ' . BASE_PATH . '/admin/dashboard.php');
    exit;
}

$layout = new AdminLayout($pdo, $user);
$layout->setPageTitle('System Monitor')
       ->setPageDescription('Monitor cron jobs and email system')
       ->setSidebarActive('cron-monitor')
       ->addBreadcrumb('System Monitor');

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<!-- Dashboard Content -->
<div class="space-y-8">
    <div class="flex justify-between items-center">
        <h1 class="text-3xl font-bold text-gray-900">System Health Monitor</h1>
        <button onclick="refreshAll()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-2">
            <i data-lucide="refresh-cw" class="icon-sm"></i>
            <span>Refresh All</span>
        </button>
    </div>

    <!-- Quick Actions -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <button onclick="testEmail()" class="bg-green-600 text-white p-4 rounded-lg hover:bg-green-700 transition-colors flex items-center justify-center gap-2">
            <i data-lucide="mail" class="icon-md"></i>
            <span>Send Test Email</span>
        </button>
        <button onclick="processQueueNow()" class="bg-purple-600 text-white p-4 rounded-lg hover:bg-purple-700 transition-colors flex items-center justify-center gap-2">
            <i data-lucide="zap" class="icon-md"></i>
            <span>Process Queue Now</span>
        </button>
        <button onclick="checkCronJobs()" class="bg-orange-600 text-white p-4 rounded-lg hover:bg-orange-700 transition-colors flex items-center justify-center gap-2">
            <i data-lucide="clock" class="icon-md"></i>
            <span>Check Cron Jobs</span>
        </button>
        <button onclick="viewLogs()" class="bg-gray-600 text-white p-4 rounded-lg hover:bg-gray-700 transition-colors flex items-center justify-center gap-2">
            <i data-lucide="file-text" class="icon-md"></i>
            <span>View Logs</span>
        </button>
    </div>

    <!-- System Status Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div id="smtp-status" class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                <i data-lucide="mail" class="icon-lg text-blue-600"></i>
                <span>SMTP Connection</span>
            </h3>
            <div class="text-center">
                <div class="text-4xl mb-2">⏳</div>
                <p class="text-gray-600">Checking...</p>
            </div>
        </div>
        
        <div id="queue-status" class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                <i data-lucide="inbox" class="icon-lg text-purple-600"></i>
                <span>Email Queue</span>
            </h3>
            <div class="text-center">
                <div class="text-4xl mb-2">⏳</div>
                <p class="text-gray-600">Loading...</p>
            </div>
        </div>
        
        <div id="cron-status" class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                <i data-lucide="clock" class="icon-lg text-orange-600"></i>
                <span>Cron Jobs</span>
            </h3>
            <div class="text-center">
                <div class="text-4xl mb-2">⏳</div>
                <p class="text-gray-600">Checking...</p>
            </div>
        </div>
    </div>

    <!-- Detailed Status Panels -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Email Delivery Log -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                <i data-lucide="activity" class="icon-lg text-green-600"></i>
                <span>Recent Email Deliveries</span>
            </h3>
            <div id="delivery-log" class="space-y-2 max-h-96 overflow-y-auto">
                <p class="text-gray-600">Loading...</p>
            </div>
        </div>
        
        <!-- Cron Job Execution Log -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                <i data-lucide="timer" class="icon-lg text-indigo-600"></i>
                <span>Cron Job Executions</span>
            </h3>
            <div id="cron-log" class="space-y-2 max-h-96 overflow-y-auto">
                <p class="text-gray-600">Loading...</p>
            </div>
        </div>
    </div>

    <!-- Database Tables Status -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
            <i data-lucide="database" class="icon-lg text-cyan-600"></i>
            <span>Database Tables Status</span>
        </h3>
        <div id="tables-status" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <p class="text-gray-600">Checking...</p>
        </div>
    </div>

    <!-- System Configuration -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
            <i data-lucide="settings" class="icon-lg text-gray-600"></i>
            <span>Email Configuration</span>
        </h3>
        <div id="email-config" class="space-y-2">
            <p class="text-gray-600">Loading...</p>
        </div>
    </div>
</div>

<script>
    const BASE_PATH = '<?= BASE_PATH ?>';
    let autoRefreshInterval = null;
    
    // Auto-refresh every 30 seconds
    function setupAutoRefresh() {
        if (autoRefreshInterval) clearInterval(autoRefreshInterval);
        autoRefreshInterval = setInterval(refreshAll, 30000);
    }
    
    // Load data on page load
    document.addEventListener('DOMContentLoaded', function() {
        refreshAll();
        setupAutoRefresh();
    });
    
    // Stop refresh when page is hidden
    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'hidden') {
            if (autoRefreshInterval) {
                clearInterval(autoRefreshInterval);
                autoRefreshInterval = null;
            }
        } else {
            setupAutoRefresh();
        }
    });

    function refreshAll() {
        checkSmtpStatus();
        checkQueueStatus();
        checkCronStatus();
        loadDeliveryLog();
        loadCronLog();
        checkTablesStatus();
        loadEmailConfig();
    }

    async function checkSmtpStatus() {
        try {
            const response = await fetch(BASE_PATH + '/api/admin/monitor-smtp.php');
            const data = await response.json();
            
            const statusDiv = document.getElementById('smtp-status');
            if (data.success && data.smtp_working) {
                statusDiv.innerHTML = `
                    <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i data-lucide="mail" class="icon-lg text-blue-600"></i>
                        <span>SMTP Connection</span>
                    </h3>
                    <div class="text-center">
                        <div class="flex justify-center mb-3">
                            <div class="w-16 h-16 rounded-full bg-green-100 flex items-center justify-center">
                                <i data-lucide="check-circle" class="icon-2xl text-green-600"></i>
                            </div>
                        </div>
                        <p class="font-semibold text-green-600 text-lg mb-2">Connected</p>
                        <p class="text-sm text-gray-600">${data.smtp_host}:${data.smtp_port}</p>
                        <p class="text-xs text-gray-500 mt-1">${data.smtp_user}</p>
                    </div>
                `;
                lucide.createIcons();
            } else {
                statusDiv.innerHTML = `
                    <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i data-lucide="mail" class="icon-lg text-blue-600"></i>
                        <span>SMTP Connection</span>
                    </h3>
                    <div class="text-center">
                        <div class="flex justify-center mb-3">
                            <div class="w-16 h-16 rounded-full bg-red-100 flex items-center justify-center">
                                <i data-lucide="x-circle" class="icon-2xl text-red-600"></i>
                            </div>
                        </div>
                        <p class="font-semibold text-red-600 text-lg mb-2">Failed</p>
                        <p class="text-sm text-red-600">${data.error || 'Connection failed'}</p>
                    </div>
                `;
                lucide.createIcons();
            }
        } catch (error) {
            console.error('[v0] SMTP check error:', error);
        }
    }

    async function checkQueueStatus() {
        try {
            const response = await fetch(BASE_PATH + '/api/admin/monitor-queue.php');
            const data = await response.json();
            
            const statusDiv = document.getElementById('queue-status');
            const pending = data.pending || 0;
            const failed = data.failed || 0;
            const sent = data.sent || 0;
            
            let statusIcon = 'check-circle';
            let statusColorClass = 'bg-green-100';
            let statusColorText = 'text-green-600';
            let statusText = 'Healthy';
            
            if (failed > 10) {
                statusIcon = 'alert-circle';
                statusColorClass = 'bg-red-100';
                statusColorText = 'text-red-600';
                statusText = 'Issues Detected';
            } else if (pending > 50) {
                statusIcon = 'clock';
                statusColorClass = 'bg-yellow-100';
                statusColorText = 'text-yellow-600';
                statusText = 'Queue Building';
            }
            
            statusDiv.innerHTML = `
                <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <i data-lucide="inbox" class="icon-lg text-purple-600"></i>
                    <span>Email Queue</span>
                </h3>
                <div class="text-center">
                    <div class="flex justify-center mb-3">
                        <div class="w-16 h-16 rounded-full ${statusColorClass} flex items-center justify-center">
                            <i data-lucide="${statusIcon}" class="icon-2xl ${statusColorText}"></i>
                        </div>
                    </div>
                    <p class="font-semibold ${statusColorText} text-lg mb-4">${statusText}</p>
                    <div class="grid grid-cols-3 gap-3 text-sm">
                        <div class="p-3 bg-gray-50 rounded-lg">
                            <p class="text-gray-600 mb-1">Pending</p>
                            <p class="font-bold text-xl text-gray-900">${pending}</p>
                        </div>
                        <div class="p-3 bg-gray-50 rounded-lg">
                            <p class="text-gray-600 mb-1">Sent</p>
                            <p class="font-bold text-xl text-green-600">${sent}</p>
                        </div>
                        <div class="p-3 bg-gray-50 rounded-lg">
                            <p class="text-gray-600 mb-1">Failed</p>
                            <p class="font-bold text-xl text-red-600">${failed}</p>
                        </div>
                    </div>
                </div>
            `;
            lucide.createIcons();
        } catch (error) {
            console.error('[v0] Queue check error:', error);
        }
    }

    async function checkCronStatus() {
        try {
            const response = await fetch(BASE_PATH + '/api/admin/monitor-cron.php');
            const data = await response.json();
            
            const statusDiv = document.getElementById('cron-status');
            const recentRuns = data.cron_jobs || [];
            const allHealthy = recentRuns.length === 0 || recentRuns.every(job => job.minutes_since < 60);
            
            let statusIcon = allHealthy ? 'check-circle' : 'alert-triangle';
            let statusColorClass = allHealthy ? 'bg-green-100' : 'bg-yellow-100';
            let statusColorText = allHealthy ? 'text-green-600' : 'text-yellow-600';
            let statusText = allHealthy ? 'All Running' : 'Some Delayed';
            
            if (recentRuns.some(job => job.minutes_since > 120)) {
                statusIcon = 'x-circle';
                statusColorClass = 'bg-red-100';
                statusColorText = 'text-red-600';
                statusText = 'Jobs Failing';
            }
            
            statusDiv.innerHTML = `
                <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <i data-lucide="clock" class="icon-lg text-orange-600"></i>
                    <span>Cron Jobs</span>
                </h3>
                <div class="text-center">
                    <div class="flex justify-center mb-3">
                        <div class="w-16 h-16 rounded-full ${statusColorClass} flex items-center justify-center">
                            <i data-lucide="${statusIcon}" class="icon-2xl ${statusColorText}"></i>
                        </div>
                    </div>
                    <p class="font-semibold ${statusColorText} text-lg mb-2">${statusText}</p>
                    <p class="text-sm text-gray-600">${recentRuns.length} jobs monitored</p>
                </div>
            `;
            lucide.createIcons();
        } catch (error) {
            console.error('[v0] Cron check error:', error);
        }
    }

    async function loadDeliveryLog() {
        try {
            const response = await fetch(BASE_PATH + '/api/admin/monitor-deliveries.php');
            const data = await response.json();
            
            const logDiv = document.getElementById('delivery-log');
            if (data.deliveries && data.deliveries.length > 0) {
                logDiv.innerHTML = data.deliveries.map(delivery => `
                    <div class="border-l-4 ${delivery.status === 'sent' ? 'border-green-500' : 'border-red-500'} pl-4 py-3 bg-gray-50 rounded-r-lg hover:bg-gray-100 transition-colors">
                        <div class="flex items-start gap-2">
                            <i data-lucide="${delivery.status === 'sent' ? 'check' : 'x'}" class="icon-sm ${delivery.status === 'sent' ? 'text-green-600' : 'text-red-600'} mt-0.5 flex-shrink-0"></i>
                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-gray-900 truncate">${delivery.to_email}</p>
                                <p class="text-sm text-gray-600 truncate">${delivery.subject}</p>
                                <p class="text-xs text-gray-500 mt-1">${delivery.transport} • ${delivery.created_at}</p>
                            </div>
                        </div>
                    </div>
                `).join('');
                lucide.createIcons();
            } else {
                logDiv.innerHTML = '<p class="text-gray-500 text-center py-8">No recent deliveries</p>';
            }
        } catch (error) {
            console.error('[v0] Delivery log error:', error);
        }
    }

    async function loadCronLog() {
        try {
            const response = await fetch(BASE_PATH + '/api/admin/monitor-cron.php');
            const data = await response.json();
            
            const logDiv = document.getElementById('cron-log');
            if (data.cron_jobs && data.cron_jobs.length > 0) {
                logDiv.innerHTML = data.cron_jobs.map(job => {
                    const isHealthy = job.minutes_since < 60;
                    return `
                    <div class="border-l-4 ${isHealthy ? 'border-green-500' : 'border-yellow-500'} pl-4 py-3 bg-gray-50 rounded-r-lg hover:bg-gray-100 transition-colors">
                        <div class="flex items-start gap-2">
                            <i data-lucide="${isHealthy ? 'check-circle' : 'clock'}" class="icon-sm ${isHealthy ? 'text-green-600' : 'text-yellow-600'} mt-0.5 flex-shrink-0"></i>
                            <div class="flex-1">
                                <p class="font-semibold text-gray-900">${job.name}</p>
                                <p class="text-sm text-gray-600">Last run: ${job.last_run || 'Never'}</p>
                                <p class="text-xs ${isHealthy ? 'text-green-600' : 'text-yellow-600'} mt-1">${job.minutes_since} minutes ago</p>
                            </div>
                        </div>
                    </div>
                `}).join('');
                lucide.createIcons();
            } else {
                logDiv.innerHTML = '<p class="text-gray-500 text-center py-8">No cron jobs found</p>';
            }
        } catch (error) {
            console.error('[v0] Cron log error:', error);
        }
    }

    async function checkTablesStatus() {
        try {
            const response = await fetch(BASE_PATH + '/api/admin/monitor-tables.php');
            const data = await response.json();
            
            const tablesDiv = document.getElementById('tables-status');
            const tables = data.tables || {};
            
            if (Object.keys(tables).length > 0) {
                tablesDiv.innerHTML = Object.entries(tables).map(([table, exists]) => `
                    <div class="flex items-center justify-between p-4 border border-gray-200 rounded-lg bg-gray-50 hover:bg-gray-100 transition-colors">
                        <span class="font-medium text-gray-900 flex items-center gap-2">
                            <i data-lucide="database" class="icon-sm text-gray-600"></i>
                            ${table}
                        </span>
                        <i data-lucide="${exists ? 'check-circle' : 'x-circle'}" class="icon-md ${exists ? 'text-green-600' : 'text-red-600'}"></i>
                    </div>
                `).join('');
                lucide.createIcons();
            } else {
                tablesDiv.innerHTML = '<p class="text-gray-500">No table data available</p>';
            }
        } catch (error) {
            console.error('[v0] Tables check error:', error);
        }
    }

    async function loadEmailConfig() {
        try {
            const response = await fetch(BASE_PATH + '/api/admin/monitor-config.php');
            const data = await response.json();
            
            const configDiv = document.getElementById('email-config');
            configDiv.innerHTML = `
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                        <i data-lucide="server" class="icon-md text-gray-600 flex-shrink-0"></i>
                        <div>
                            <p class="text-xs text-gray-600">SMTP Host</p>
                            <p class="font-semibold text-gray-900">${data.smtp_host || 'Not set'}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                        <i data-lucide="hash" class="icon-md text-gray-600 flex-shrink-0"></i>
                        <div>
                            <p class="text-xs text-gray-600">SMTP Port</p>
                            <p class="font-semibold text-gray-900">${data.smtp_port || 'Not set'}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                        <i data-lucide="user" class="icon-md text-gray-600 flex-shrink-0"></i>
                        <div>
                            <p class="text-xs text-gray-600">SMTP User</p>
                            <p class="font-semibold text-gray-900 truncate">${data.smtp_user || 'Not set'}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                        <i data-lucide="shield" class="icon-md text-gray-600 flex-shrink-0"></i>
                        <div>
                            <p class="text-xs text-gray-600">Encryption</p>
                            <p class="font-semibold text-gray-900">${data.smtp_secure || 'Not set'}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                        <i data-lucide="mail" class="icon-md text-gray-600 flex-shrink-0"></i>
                        <div>
                            <p class="text-xs text-gray-600">From Email</p>
                            <p class="font-semibold text-gray-900 truncate">${data.from_email || 'Not set'}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                        <i data-lucide="tag" class="icon-md text-gray-600 flex-shrink-0"></i>
                        <div>
                            <p class="text-xs text-gray-600">From Name</p>
                            <p class="font-semibold text-gray-900">${data.from_name || 'Not set'}</p>
                        </div>
                    </div>
                </div>
            `;
            lucide.createIcons();
        } catch (error) {
            console.error('[v0] Config load error:', error);
        }
    }

    async function testEmail() {
        const email = prompt('Enter email address to send test email:');
        if (!email) return;
        
        try {
            const response = await fetch(BASE_PATH + '/api/admin/test-email.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({email})
            });
            const data = await response.json();
            alert(data.success ? 'Test email sent successfully!' : 'Failed: ' + data.error);
        } catch (error) {
            alert('Error sending test email: ' + error.message);
        }
    }

    async function processQueueNow() {
        if (!confirm('Process email queue now?')) return;
        
        try {
            const response = await fetch(BASE_PATH + '/cron/email_realtime_trigger.php');
            const text = await response.text();
            alert('Queue processing initiated');
            refreshAll();
        } catch (error) {
            alert('Error processing queue: ' + error.message);
        }
    }

    function viewLogs() {
        window.open('<?= BASE_PATH ?>/admin/error-tracker.php', '_blank');
    }

    function checkCronJobs() {
        const instructions = `
=== CRON JOB SETUP INSTRUCTIONS ===

Add these cron jobs to your server (crontab -e):

1. Email Queue Processor (every minute):
* * * * * php <?= __DIR__ ?>/../cron/email_realtime_trigger.php

2. Notification Processor (every 5 minutes):
*/5 * * * * php <?= __DIR__ ?>/../cron/notification_processor.php

3. Match Notifications (every 15 minutes):
*/15 * * * * php <?= __DIR__ ?>/../cron/match_notifications.php

4. Expired Requests Cleanup (daily at 2am):
0 2 * * * php <?= __DIR__ ?>/../cron/cleanup_expired_requests.php

After adding, verify with: crontab -l
        `;
        
        const modal = document.createElement('div');
        modal.style.cssText = 'position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.8);display:flex;align-items:center;justify-center;z-index:9999;padding:20px;';
        modal.innerHTML = `
            <div style="background:white;padding:30px;border-radius:12px;max-width:800px;max-height:90vh;overflow-y:auto;position:relative;">
                <button onclick="this.closest('div[style*=fixed]').remove()" style="position:absolute;top:15px;right:15px;background:none;border:none;font-size:24px;cursor:pointer;color:#666;">&times;</button>
                <h2 style="font-size:24px;font-weight:bold;margin-bottom:20px;color:#111;">Cron Job Setup Instructions</h2>
                <pre style="background:#f5f5f5;padding:20px;border-radius:8px;font-size:13px;line-height:1.6;overflow-x:auto;white-space:pre-wrap;">${instructions}</pre>
                <button onclick="navigator.clipboard.writeText(this.previousElementSibling.textContent).then(() => alert('Copied to clipboard!'))" style="margin-top:15px;background:#3b82f6;color:white;padding:10px 20px;border:none;border-radius:6px;cursor:pointer;font-weight:500;">
                    Copy All Commands
                </button>
            </div>
        `;
        document.body.appendChild(modal);
    }
</script>

<?php $layout->renderFooter(); ?>
