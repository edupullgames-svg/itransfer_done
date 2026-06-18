<?php
/**
 * Email Recovery System - Fix Failed Emails
 * Advanced diagnostics and bulk retry functionality
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/EmailService.php';
require_once __DIR__ . '/../includes/AdminLayout.php';

$user = requireAdminAccess();
global $pdo;

$layout = new AdminLayout($pdo, 'Email Recovery System', 'email-recovery', $user);
$layout->renderHeader();

// Get failed email statistics
$failedStats = $pdo->query("
    SELECT 
        COUNT(*) as total_failed,
        COUNT(CASE WHEN error_message LIKE '%SMTP%' THEN 1 END) as smtp_errors,
        COUNT(CASE WHEN error_message LIKE '%timeout%' THEN 1 END) as timeout_errors,
        COUNT(CASE WHEN error_message LIKE '%Connection%' THEN 1 END) as connection_errors,
        COUNT(CASE WHEN attempts >= 3 THEN 1 END) as max_attempts_reached,
        MIN(created_at) as oldest_failed,
        MAX(created_at) as newest_failed
    FROM email_queue
    WHERE status = 'failed'
")->fetch(PDO::FETCH_ASSOC);

// Get error breakdown
$errorBreakdown = $pdo->query("
    SELECT 
        SUBSTRING(error_message, 1, 100) as error_type,
        COUNT(*) as count,
        MAX(created_at) as last_occurred
    FROM email_queue
    WHERE status = 'failed' AND error_message IS NOT NULL
    GROUP BY SUBSTRING(error_message, 1, 100)
    ORDER BY count DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Get sample failed emails
$sampleFailed = $pdo->query("
    SELECT 
        id,
        recipient,
        subject,
        status,
        attempts,
        error_message,
        created_at,
        processed_at
    FROM email_queue
    WHERE status = 'failed'
    ORDER BY created_at DESC
    LIMIT 20
")->fetchAll(PDO::FETCH_ASSOC);

?>

<div class="p-6">
    <div class="mb-6">
        <h1 class="text-3xl font-bold mb-2">Email Recovery System</h1>
        <p class="text-gray-600">Diagnose and fix failed emails</p>
    </div>

    <!-- Critical Statistics -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-red-50 border border-red-200 rounded-lg p-4">
            <div class="text-sm text-red-600 font-medium">Total Failed</div>
            <div class="text-3xl font-bold text-red-700"><?= number_format($failedStats['total_failed']) ?></div>
        </div>
        <div class="bg-orange-50 border border-orange-200 rounded-lg p-4">
            <div class="text-sm text-orange-600 font-medium">SMTP Errors</div>
            <div class="text-3xl font-bold text-orange-700"><?= number_format($failedStats['smtp_errors']) ?></div>
        </div>
        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
            <div class="text-sm text-yellow-600 font-medium">Timeout Errors</div>
            <div class="text-3xl font-bold text-yellow-700"><?= number_format($failedStats['timeout_errors']) ?></div>
        </div>
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
            <div class="text-sm text-blue-600 font-medium">Max Retries</div>
            <div class="text-3xl font-bold text-blue-700"><?= number_format($failedStats['max_attempts_reached']) ?></div>
        </div>
    </div>

    <!-- Recovery Actions -->
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-xl font-bold mb-4">Recovery Actions</h2>
        <div class="space-y-3">
            <button onclick="retryAllFailed()" class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 w-full md:w-auto">
                Retry All Failed Emails (<?= number_format($failedStats['total_failed']) ?>)
            </button>
            <button onclick="retryTimeouts()" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 w-full md:w-auto ml-0 md:ml-2">
                Retry Timeout Errors Only (<?= number_format($failedStats['timeout_errors']) ?>)
            </button>
            <button onclick="resetAttempts()" class="bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700 w-full md:w-auto ml-0 md:ml-2">
                Reset Attempt Counters
            </button>
            <button onclick="clearOldFailed()" class="bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 w-full md:w-auto ml-0 md:ml-2">
                Clear Failed Emails >30 Days
            </button>
        </div>
        <div id="recovery-status" class="mt-4 p-4 bg-gray-50 rounded hidden">
            <div class="text-sm font-medium mb-2">Recovery Progress:</div>
            <div id="recovery-message" class="text-sm text-gray-700"></div>
            <div class="mt-2">
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div id="recovery-progress" class="bg-green-600 h-2 rounded-full transition-all" style="width: 0%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Error Breakdown -->
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-xl font-bold mb-4">Top Error Types</h2>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b">
                        <th class="text-left p-2">Error Message</th>
                        <th class="text-right p-2">Count</th>
                        <th class="text-right p-2">Last Occurred</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($errorBreakdown as $error): ?>
                    <tr class="border-b hover:bg-gray-50">
                        <td class="p-2 font-mono text-sm"><?= htmlspecialchars(substr($error['error_type'], 0, 80)) ?></td>
                        <td class="text-right p-2 font-bold"><?= number_format($error['count']) ?></td>
                        <td class="text-right p-2 text-sm text-gray-600"><?= date('Y-m-d H:i', strtotime($error['last_occurred'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Sample Failed Emails -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-bold mb-4">Recent Failed Emails (Last 20)</h2>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b">
                        <th class="text-left p-2">ID</th>
                        <th class="text-left p-2">Recipient</th>
                        <th class="text-left p-2">Subject</th>
                        <th class="text-center p-2">Attempts</th>
                        <th class="text-left p-2">Error</th>
                        <th class="text-right p-2">Created</th>
                        <th class="text-center p-2">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sampleFailed as $email): ?>
                    <tr class="border-b hover:bg-gray-50">
                        <td class="p-2 font-mono text-sm"><?= $email['id'] ?></td>
                        <td class="p-2"><?= htmlspecialchars($email['recipient']) ?></td>
                        <td class="p-2"><?= htmlspecialchars(substr($email['subject'], 0, 40)) ?></td>
                        <td class="text-center p-2">
                            <span class="bg-red-100 text-red-800 px-2 py-1 rounded text-xs"><?= $email['attempts'] ?? 0 ?></span>
                        </td>
                        <td class="p-2 text-sm text-gray-600"><?= htmlspecialchars(substr($email['error_message'] ?? 'Unknown', 0, 50)) ?></td>
                        <td class="text-right p-2 text-sm"><?= date('Y-m-d H:i', strtotime($email['created_at'])) ?></td>
                        <td class="text-center p-2">
                            <button onclick="retrySingle(<?= $email['id'] ?>)" class="bg-blue-500 text-white px-3 py-1 rounded text-sm hover:bg-blue-600">
                                Retry
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function showRecoveryStatus(message, progress = 0) {
    document.getElementById('recovery-status').classList.remove('hidden');
    document.getElementById('recovery-message').textContent = message;
    document.getElementById('recovery-progress').style.width = progress + '%';
}

async function retryAllFailed() {
    if (!confirm('Retry all <?= $failedStats['total_failed'] ?> failed emails? This may take several minutes.')) return;
    
    showRecoveryStatus('Starting bulk retry...', 10);
    
    try {
        const response = await fetch('/api/admin/retry-failed-emails.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'retry_all'})
        });
        const data = await response.json();
        
        if (data.success) {
            showRecoveryStatus(`Successfully retried ${data.retried} emails`, 100);
            setTimeout(() => location.reload(), 2000);
        } else {
            showRecoveryStatus('Error: ' + data.error, 0);
        }
    } catch (error) {
        showRecoveryStatus('Error: ' + error.message, 0);
    }
}

async function retryTimeouts() {
    if (!confirm('Retry all timeout errors? This may take a few minutes.')) return;
    
    showRecoveryStatus('Retrying timeout errors...', 10);
    
    try {
        const response = await fetch('/api/admin/retry-failed-emails.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'retry_timeouts'})
        });
        const data = await response.json();
        
        if (data.success) {
            showRecoveryStatus(`Successfully retried ${data.retried} emails`, 100);
            setTimeout(() => location.reload(), 2000);
        } else {
            showRecoveryStatus('Error: ' + data.error, 0);
        }
    } catch (error) {
        showRecoveryStatus('Error: ' + error.message, 0);
    }
}

async function resetAttempts() {
    if (!confirm('Reset attempt counters for all failed emails?')) return;
    
    showRecoveryStatus('Resetting attempt counters...', 50);
    
    try {
        const response = await fetch('/api/admin/retry-failed-emails.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'reset_attempts'})
        });
        const data = await response.json();
        
        if (data.success) {
            showRecoveryStatus(`Reset ${data.updated} email attempt counters`, 100);
            setTimeout(() => location.reload(), 2000);
        } else {
            showRecoveryStatus('Error: ' + data.error, 0);
        }
    } catch (error) {
        showRecoveryStatus('Error: ' + error.message, 0);
    }
}

async function clearOldFailed() {
    if (!confirm('Permanently delete failed emails older than 30 days? This cannot be undone.')) return;
    
    showRecoveryStatus('Clearing old failed emails...', 50);
    
    try {
        const response = await fetch('/api/admin/retry-failed-emails.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'clear_old'})
        });
        const data = await response.json();
        
        if (data.success) {
            showRecoveryStatus(`Deleted ${data.deleted} old failed emails`, 100);
            setTimeout(() => location.reload(), 2000);
        } else {
            showRecoveryStatus('Error: ' + data.error, 0);
        }
    } catch (error) {
        showRecoveryStatus('Error: ' + error.message, 0);
    }
}

async function retrySingle(emailId) {
    showRecoveryStatus('Retrying email ' + emailId + '...', 50);
    
    try {
        const response = await fetch('/api/admin/retry-failed-emails.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'retry_single', email_id: emailId})
        });
        const data = await response.json();
        
        if (data.success) {
            showRecoveryStatus('Email retried successfully', 100);
            setTimeout(() => location.reload(), 1000);
        } else {
            showRecoveryStatus('Error: ' + data.error, 0);
        }
    } catch (error) {
        showRecoveryStatus('Error: ' + error.message, 0);
    }
}
</script>

<?php $layout->renderFooter(); ?>
