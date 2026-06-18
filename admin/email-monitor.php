<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/email-monitor-errors.log');

// Custom error handler to capture all errors
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    $error = [
        'time' => date('Y-m-d H:i:s'),
        'type' => 'PHP_ERROR',
        'code' => $errno,
        'message' => $errstr,
        'file' => $errfile,
        'line' => $errline,
        'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
    ];
    
    $logFile = __DIR__ . '/../logs/email-monitor-errors.log';
    @file_put_contents($logFile, json_encode($error, JSON_PRETTY_PRINT) . "\n\n", FILE_APPEND);
    
    return false; // Let PHP handle it too
});

// Exception handler
set_exception_handler(function($exception) {
    $error = [
        'time' => date('Y-m-d H:i:s'),
        'type' => 'EXCEPTION',
        'class' => get_class($exception),
        'message' => $exception->getMessage(),
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
        'trace' => $exception->getTraceAsString()
    ];
    
    $logFile = __DIR__ . '/../logs/email-monitor-errors.log';
    @file_put_contents($logFile, json_encode($error, JSON_PRETTY_PRINT) . "\n\n", FILE_APPEND);
    
    // Display error
    header('HTTP/1.1 500 Internal Server Error');
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Error - Email Monitor</title>
        <script src="https://cdn.tailwindcss.com"></script>
    </head>
    <body class="bg-gray-100">
        <div class="container mx-auto px-4 py-8">
            <div class="bg-red-50 border-l-4 border-red-500 p-6 rounded-lg shadow-lg">
                <div class="flex items-center mb-4">
                    <svg class="w-8 h-8 text-red-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                    <h1 class="text-2xl font-bold text-red-700">Fatal Error Detected</h1>
                </div>
                
                <div class="mb-4">
                    <div class="text-sm text-red-600 font-semibold mb-1">Error Type:</div>
                    <div class="bg-white p-3 rounded border border-red-200 font-mono text-sm"><?= htmlspecialchars(get_class($exception)) ?></div>
                </div>
                
                <div class="mb-4">
                    <div class="text-sm text-red-600 font-semibold mb-1">Error Message:</div>
                    <div class="bg-white p-3 rounded border border-red-200"><?= htmlspecialchars($exception->getMessage()) ?></div>
                </div>
                
                <div class="mb-4">
                    <div class="text-sm text-red-600 font-semibold mb-1">Location:</div>
                    <div class="bg-white p-3 rounded border border-red-200 font-mono text-xs">
                        File: <?= htmlspecialchars($exception->getFile()) ?><br>
                        Line: <?= $exception->getLine() ?>
                    </div>
                </div>
                
                <div class="mb-4">
                    <div class="text-sm text-red-600 font-semibold mb-1">Stack Trace:</div>
                    <div class="bg-white p-3 rounded border border-red-200 font-mono text-xs overflow-auto max-h-64">
                        <pre><?= htmlspecialchars($exception->getTraceAsString()) ?></pre>
                    </div>
                </div>
                
                <div class="text-sm text-gray-600 mt-4">
                    Timestamp: <?= date('Y-m-d H:i:s') ?>
                </div>
                
                <div class="mt-6 pt-4 border-t border-red-200">
                    <a href="<?= BASE_PATH ?? '' ?>/admin/view-error-log.php" class="text-blue-600 hover:underline">View Full Error Log</a>
                    <span class="mx-2">|</span>
                    <a href="<?= BASE_PATH ?? '' ?>/admin/dashboard.php" class="text-blue-600 hover:underline">Return to Dashboard</a>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
});

// Log diagnostic checkpoint
function logCheckpoint($message, $data = null) {
    $logFile = __DIR__ . '/../logs/email-monitor-debug.log';
    $entry = [
        'time' => date('Y-m-d H:i:s'),
        'message' => $message,
        'data' => $data
    ];
    @file_put_contents($logFile, json_encode($entry) . "\n", FILE_APPEND);
}

logCheckpoint('Starting email-monitor.php');

try {
    logCheckpoint('Including config.php');
    require_once __DIR__ . '/../config.php';
    logCheckpoint('Config loaded successfully');
    
    logCheckpoint('Including Auth.php');
    require_once __DIR__ . '/../includes/Auth.php';
    logCheckpoint('Auth loaded successfully');
    
    logCheckpoint('Including AdminLayout.php');
    require_once __DIR__ . '/../includes/AdminLayout.php';
    logCheckpoint('AdminLayout loaded successfully');
    
    logCheckpoint('Checking login');
    requireLogin();
    $user = getCurrentUser();
    logCheckpoint('User retrieved', ['user_id' => $user['id'], 'role' => $user['role']]);
    
    if (!in_array($user['role'], ['admin', 'super_admin'])) {
        logCheckpoint('Access denied - insufficient permissions', ['role' => $user['role']]);
        header('Location: ' . BASE_PATH . '/admin/dashboard.php');
        exit;
    }
    
    logCheckpoint('Accessing global $pdo');
    global $pdo;
    
    if (!$pdo) {
        throw new Exception('Database connection ($pdo) is not available');
    }
    logCheckpoint('PDO connection verified');
    
    logCheckpoint('Creating AdminLayout instance');
    $layout = new AdminLayout($pdo, 'Email Monitoring System', 'email-monitor', $user);
    logCheckpoint('AdminLayout created successfully');
    
    $layout->setPageTitle('Email Monitoring System')
           ->setPageDescription('Monitor email delivery, test SMTP connection, and view email queue status');
    
    logCheckpoint('Rendering header');
    $layout->renderHeader();
    $layout->renderNavigation();
    $layout->renderBreadcrumbs();
    logCheckpoint('Header rendered successfully');
    
} catch (Exception $e) {
    logCheckpoint('FATAL ERROR', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
    throw $e; // Re-throw to trigger exception handler
}
?>

<div class="container mx-auto px-4 py-8">
    <!-- Page Header -->
    <div class="mb-8">
        <!-- Added header icon with standard sizing -->
        <div class="flex items-center gap-3 mb-2">
            <div class="w-12 h-12 rounded-lg bg-blue-100 flex items-center justify-center">
                <i data-lucide="mail" class="icon-lg text-blue-600"></i>
            </div>
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Email Monitoring System</h1>
            </div>
        </div>
        <!-- </CHANGE> -->
        <p class="text-gray-600 dark:text-gray-400 ml-15">Monitor email delivery, test SMTP connection, and view email queue status</p>
    </div>

    <!-- SMTP Connection Test Card -->
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 mb-6">
        <div class="flex items-center justify-between mb-4">
            <!-- Standardized header icons -->
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                <i data-lucide="mail-check" class="icon-md text-blue-600"></i>
                <span>SMTP Connection Test</span>
            </h2>
            <button onclick="testSMTPConnection()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i data-lucide="zap" class="icon-sm"></i>
                <span>Test Now</span>
            </button>
            <!-- </CHANGE> -->
        </div>
        
        <div id="smtp-test-result" class="hidden">
            <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 bg-gray-50 dark:bg-gray-900">
                <pre id="smtp-test-output" class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-wrap"></pre>
            </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
            <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4">
                <!-- Added icons to config cards -->
                <div class="flex items-center gap-2 mb-2">
                    <i data-lucide="server" class="icon-sm text-gray-500"></i>
                    <div class="text-sm text-gray-600 dark:text-gray-400">SMTP Host</div>
                </div>
                <!-- </CHANGE> -->
                <div class="text-lg font-semibold text-gray-900 dark:text-white"><?= SMTP_HOST ?></div>
            </div>
            <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4">
                <div class="flex items-center gap-2 mb-2">
                    <i data-lucide="hash" class="icon-sm text-gray-500"></i>
                    <div class="text-sm text-gray-600 dark:text-gray-400">SMTP Port</div>
                </div>
                <div class="text-lg font-semibold text-gray-900 dark:text-white"><?= SMTP_PORT ?> (<?= SMTP_SECURE ?>)</div>
            </div>
            <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4">
                <div class="flex items-center gap-2 mb-2">
                    <i data-lucide="mail" class="icon-sm text-gray-500"></i>
                    <div class="text-sm text-gray-600 dark:text-gray-400">From Email</div>
                </div>
                <div class="text-lg font-semibold text-gray-900 dark:text-white"><?= FROM_EMAIL ?></div>
            </div>
        </div>
    </div>

    <!-- Send Test Email Card -->
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 mb-6">
        <h2 class="text-xl font-semibold text-gray-900 dark:text-white flex items-center gap-2 mb-4">
            <i data-lucide="send" class="icon-md text-green-600"></i>
            <span>Send Test Email</span>
        </h2>
        
        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Recipient Email</label>
                <input type="email" id="test-email-recipient" class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-900 text-gray-900 dark:text-white" placeholder="admin@example.com" value="<?= htmlspecialchars($user['email']) ?>">
            </div>
            
            <button onclick="sendTestEmail()" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg flex items-center gap-2">
                <i data-lucide="mail" class="icon-sm"></i>
                <span>Send Test Email</span>
            </button>
            
            <div id="test-email-result" class="hidden">
                <div class="border rounded-lg p-4">
                    <pre id="test-email-output" class="text-sm whitespace-pre-wrap"></pre>
                </div>
            </div>
        </div>
    </div>

    <!-- Email Queue Status -->
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 mb-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                <i data-lucide="inbox" class="icon-md text-purple-600"></i>
                <span>Email Queue</span>
            </h2>
            <button onclick="refreshQueue()" class="text-blue-600 hover:text-blue-700 flex items-center gap-1">
                <i data-lucide="refresh-cw" class="icon-sm"></i>
                <span>Refresh</span>
            </button>
        </div>
        
        <div id="queue-stats" class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
            <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 bg-yellow-50 dark:bg-yellow-900/20">
                <div class="flex items-center gap-2 mb-2">
                    <i data-lucide="clock" class="icon-sm text-yellow-600"></i>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Queued</div>
                </div>
                <div class="text-2xl font-bold text-yellow-600 dark:text-yellow-400" id="queued-count">-</div>
            </div>
            <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 bg-green-50 dark:bg-green-900/20">
                <div class="flex items-center gap-2 mb-2">
                    <i data-lucide="check-circle" class="icon-sm text-green-600"></i>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Sent Today</div>
                </div>
                <div class="text-2xl font-bold text-green-600 dark:text-green-400" id="sent-count">-</div>
            </div>
            <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 bg-red-50 dark:bg-red-900/20">
                <div class="flex items-center gap-2 mb-2">
                    <i data-lucide="x-circle" class="icon-sm text-red-600"></i>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Failed</div>
                </div>
                <div class="text-2xl font-bold text-red-600 dark:text-red-400" id="failed-count">-</div>
            </div>
            <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 bg-blue-50 dark:bg-blue-900/20">
                <div class="flex items-center gap-2 mb-2">
                    <i data-lucide="trending-up" class="icon-sm text-blue-600"></i>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Success Rate</div>
                </div>
                <div class="text-2xl font-bold text-blue-600 dark:text-blue-400" id="success-rate">-</div>
            </div>
        </div>
        
        <div id="queue-table-container">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-900">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Recipient</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Subject</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Created</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody id="queue-table-body" class="divide-y divide-gray-200 dark:divide-gray-700">
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                            <i data-lucide="loader" class="icon-lg animate-spin mx-auto mb-2"></i>
                            <div>Loading queue...</div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Email Logs -->
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                <i data-lucide="file-text" class="icon-md text-gray-600"></i>
                <span>Recent Email Logs</span>
            </h2>
            <button onclick="refreshLogs()" class="text-blue-600 hover:text-blue-700 flex items-center gap-1">
                <i data-lucide="refresh-cw" class="icon-sm"></i>
                <span>Refresh</span>
            </button>
        </div>
        
        <div id="logs-container" class="space-y-2 max-h-96 overflow-y-auto">
            <div class="text-center text-gray-500 dark:text-gray-400 py-8">
                <i data-lucide="loader" class="icon-lg animate-spin mx-auto mb-2"></i>
                <div>Loading logs...</div>
            </div>
        </div>
    </div>

</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';

// Initialize Lucide icons
document.addEventListener('DOMContentLoaded', function() {
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
    
    setTimeout(() => {
        refreshQueue();
        refreshLogs();
    }, 500);
    
    // Auto-refresh every 30 seconds
    setInterval(() => {
        refreshQueue();
        refreshLogs();
    }, 30000);
});

// Test SMTP Connection
async function testSMTPConnection() {
    const resultDiv = document.getElementById('smtp-test-result');
    const outputPre = document.getElementById('smtp-test-output');
    
    resultDiv.classList.remove('hidden');
    outputPre.textContent = 'Testing SMTP connection...\n';
    
    try {
        const response = await fetch(BASE_PATH + '/api/admin/test-smtp.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'test_connection' })
        });
        
        const result = await response.json();
        
        if (result.success) {
            outputPre.textContent = '✅ SMTP Connection Successful!\n\n' + (result.log || '');
            outputPre.className = 'text-sm text-green-700 dark:text-green-300 whitespace-pre-wrap';
        } else {
            outputPre.textContent = '❌ SMTP Connection Failed!\n\n' + result.error + '\n\n' + (result.log || '');
            outputPre.className = 'text-sm text-red-700 dark:text-red-300 whitespace-pre-wrap';
        }
    } catch (error) {
        console.error('[v0] SMTP test error:', error);
        outputPre.textContent = '❌ Error: ' + error.message;
        outputPre.className = 'text-sm text-red-700 dark:text-red-300 whitespace-pre-wrap';
    }
}

// Send Test Email
async function sendTestEmail() {
    const recipient = document.getElementById('test-email-recipient').value;
    
    if (!recipient || !recipient.includes('@')) {
        alert('Please enter a valid email address');
        return;
    }
    
    const resultDiv = document.getElementById('test-email-result');
    const outputPre = document.getElementById('test-email-output');
    
    resultDiv.classList.remove('hidden');
    outputPre.textContent = 'Sending test email to ' + recipient + '...\n';
    
    try {
        const response = await fetch(BASE_PATH + '/api/admin/test-smtp.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                action: 'send_test',
                recipient: recipient
            })
        });
        
        const result = await response.json();
        
        if (result.success && result.delivered) {
            outputPre.textContent = '✅ Email Sent Successfully!\n\nMethod: ' + result.method.toUpperCase() + '\nTime: ' + result.timestamp + '\n\nPlease check the inbox for ' + recipient;
            outputPre.className = 'text-sm text-green-700 dark:text-green-300 whitespace-pre-wrap';
        } else if (result.success === false && result.method === 'queued') {
            outputPre.textContent = '⚠️ Email Queued (Not Sent)\n\nSMTP Error: ' + result.smtp_error + '\n\nThe email was queued for later delivery. Please check SMTP configuration.';
            outputPre.className = 'text-sm text-yellow-700 dark:text-yellow-300 whitespace-pre-wrap';
        } else {
            outputPre.textContent = '❌ Email Failed!\n\nError: ' + result.error;
            outputPre.className = 'text-sm text-red-700 dark:text-red-300 whitespace-pre-wrap';
        }
    } catch (error) {
        console.error('[v0] Send test error:', error);
        outputPre.textContent = '❌ Error: ' + error.message;
        outputPre.className = 'text-sm text-red-700 dark:text-red-300 whitespace-pre-wrap';
    }
}

// Refresh Queue
async function refreshQueue() {
    console.log('[v0] Starting queue refresh...');
    try {
        const response = await fetch(BASE_PATH + '/api/admin/email-queue-status.php');
        console.log('[v0] Queue response status:', response.status);
        
        if (!response.ok) {
            throw new Error('HTTP ' + response.status);
        }
        
        const result = await response.json();
        console.log('[v0] Queue result:', result);
        
        if (result.success) {
            document.getElementById('queued-count').textContent = result.stats.queued || 0;
            document.getElementById('sent-count').textContent = result.stats.sent_today || 0;
            document.getElementById('failed-count').textContent = result.stats.failed || 0;
            document.getElementById('success-rate').textContent = (result.stats.success_rate || 0) + '%';
            
            // Update table
            const tbody = document.getElementById('queue-table-body');
            if (result.queue.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">No emails in queue</td></tr>';
            } else {
                tbody.innerHTML = result.queue.map(email => `
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                        <td class="px-4 py-3 text-sm text-gray-900 dark:text-white">${email.recipient}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400">${email.subject}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 text-xs rounded-full ${email.status === 'sent' ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' : email.status === 'failed' ? 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200'}">
                                ${email.status}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400">${email.created}</td>
                        <td class="px-4 py-3">
                            ${email.status === 'pending' ? '<button onclick="retryEmail(' + email.id + ')" class="text-blue-600 hover:text-blue-700 text-sm">Retry</button>' : ''}
                        </td>
                    </tr>
                `).join('');
            }
        } else {
            console.error('[v0] Queue refresh failed:', result.error);
            const tbody = document.getElementById('queue-table-body');
            tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center text-red-500">Error loading queue: ' + result.error + '</td></tr>';
        }
    } catch (error) {
        console.error('[v0] Queue refresh error:', error);
        const tbody = document.getElementById('queue-table-body');
        tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center text-red-500">Error: ' + error.message + '</td></tr>';
    }
}

// Refresh Logs
async function refreshLogs() {
    const container = document.getElementById('logs-container');
    console.log('[v0] Starting logs refresh...');
    
    try {
        const response = await fetch(BASE_PATH + '/api/admin/email-logs.php');
        console.log('[v0] Logs response status:', response.status);
        
        if (!response.ok) {
            throw new Error('HTTP ' + response.status);
        }
        
        const result = await response.json();
        console.log('[v0] Logs result:', result);
        
        if (result.success && result.logs && result.logs.length > 0) {
            container.innerHTML = result.logs.map(log => `
                <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-3 text-sm">
                    <div class="flex items-center justify-between mb-1">
                        <span class="font-medium text-gray-900 dark:text-white">${log.type || 'Log'}</span>
                        <span class="text-gray-500 dark:text-gray-400 text-xs">${log.timestamp || ''}</span>
                    </div>
                    <div class="text-gray-600 dark:text-gray-400">${log.message || ''}</div>
                </div>
            `).join('');
        } else {
            container.innerHTML = '<div class="text-center text-gray-500 dark:text-gray-400 py-4">No logs available</div>';
        }
    } catch (error) {
        console.error('[v0] Logs refresh error:', error);
        container.innerHTML = '<div class="text-center text-red-500 py-4">Error loading logs: ' + error.message + '</div>';
    }
}

// Retry Email
async function retryEmail(emailId) {
    if (!confirm('Retry sending this email?')) return;
    
    try {
        const response = await fetch(BASE_PATH + '/api/admin/retry-email.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email_id: emailId })
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('Email retry initiated');
            refreshQueue();
        } else {
            alert('Error: ' + result.error);
        }
    } catch (error) {
        console.error('[v0] Retry error:', error);
        alert('Error: ' + error.message);
    }
}
</script>

<?php $layout->renderFooter(); ?>
