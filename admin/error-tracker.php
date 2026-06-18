<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/ErrorHandler.php';

requireLogin();
$adminUser = requireAdminAccess();

$recentErrors = ErrorHandler::getRecentErrors(100);

$pageTitle = 'Error Tracking Dashboard';

$apiEndpoints = [
    '/api/transfer/feed.php' => 'Transfer Feed',
    '/api/transfer/my-requests.php' => 'My Requests',
    '/api/transfer/matches.php' => 'Matches',
    '/api/admin/user-detail.php' => 'User Detail',
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-50">

<div class="min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Header -->
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-3xl font-black text-gray-900">Error Tracking Dashboard</h1>
                <p class="text-gray-500 mt-1">Monitor and diagnose platform errors</p>
            </div>
            <div class="flex gap-3">
                <button onclick="refreshErrors()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center gap-2">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    Refresh
                </button>
                <a href="<?= BASE_PATH ?>/admin/dashboard.php" class="px-4 py-2 bg-gray-900 text-white rounded-lg hover:bg-gray-800 transition">
                    Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Added API Health Check Section -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-8">
            <h2 class="text-lg font-black text-gray-900 mb-4 flex items-center gap-2">
                <i data-lucide="activity" class="w-5 h-5 text-blue-600"></i>
                API Health Monitor
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4" id="api-health-grid">
                <?php foreach ($apiEndpoints as $endpoint => $label): ?>
                <div class="border border-gray-200 rounded-lg p-4" data-endpoint="<?= htmlspecialchars($endpoint) ?>">
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-bold text-gray-900"><?= htmlspecialchars($label) ?></span>
                        <span class="api-status-badge px-2 py-1 text-xs font-bold rounded-full bg-gray-100 text-gray-500">
                            Checking...
                        </span>
                    </div>
                    <p class="text-xs text-gray-600 font-mono mb-2"><?= htmlspecialchars($endpoint) ?></p>
                    <div class="flex items-center gap-3 text-xs">
                        <span class="api-response-time text-gray-500">-</span>
                        <span class="api-status-text text-gray-500">-</span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <button onclick="checkAllAPIs()" class="mt-4 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-bold">
                Check All APIs
            </button>
        </div>

        <!-- Added JavaScript Console Logs Section -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-8">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-black text-gray-900 flex items-center gap-2">
                    <i data-lucide="code" class="w-5 h-5 text-purple-600"></i>
                    JavaScript Console Logs
                </h2>
                <button onclick="clearConsoleLogs()" class="px-3 py-1 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition text-sm font-bold">
                    Clear
                </button>
            </div>
            <div id="console-logs" class="bg-gray-50 rounded-lg p-4 max-h-64 overflow-y-auto space-y-2">
                <p class="text-xs text-gray-500">Waiting for console logs...</p>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                <div class="flex items-center justify-between mb-2">
                    <i data-lucide="alert-circle" class="w-8 h-8 text-red-500"></i>
                    <span class="text-3xl font-black text-gray-900" id="total-errors"><?= count($recentErrors) ?></span>
                </div>
                <p class="text-sm font-bold text-gray-600">Total Errors (Last 100)</p>
            </div>
            
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                <div class="flex items-center justify-between mb-2">
                    <i data-lucide="database" class="w-8 h-8 text-orange-500"></i>
                    <span class="text-3xl font-black text-gray-900" id="db-errors">
                        <?= count(array_filter($recentErrors, fn($e) => ($e['error']['type'] ?? '') === 'DATABASE')) ?>
                    </span>
                </div>
                <p class="text-sm font-bold text-gray-600">Database Errors</p>
            </div>
            
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                <div class="flex items-center justify-between mb-2">
                    <i data-lucide="code" class="w-8 h-8 text-purple-500"></i>
                    <span class="text-3xl font-black text-gray-900" id="api-errors">
                        <?= count(array_filter($recentErrors, fn($e) => strpos($e['url'] ?? '', '/api/') !== false)) ?>
                    </span>
                </div>
                <p class="text-sm font-bold text-gray-600">API Errors</p>
            </div>
            
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                <div class="flex items-center justify-between mb-2">
                    <i data-lucide="clock" class="w-8 h-8 text-blue-500"></i>
                    <span class="text-3xl font-black text-gray-900" id="recent-errors">
                        <?= count(array_filter($recentErrors, fn($e) => strtotime($e['timestamp'] ?? '0') > strtotime('-1 hour'))) ?>
                    </span>
                </div>
                <p class="text-sm font-bold text-gray-600">Last Hour</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-6">
            <div class="flex items-center gap-4 flex-wrap">
                <div class="flex items-center gap-2">
                    <label class="text-sm font-bold text-gray-700">Filter:</label>
                    <select id="error-type-filter" onchange="filterErrors()" class="px-3 py-2 border border-gray-200 rounded-lg text-sm">
                        <option value="all">All Types</option>
                        <option value="DATABASE">Database</option>
                        <option value="EXCEPTION">Exceptions</option>
                        <option value="ERROR">Errors</option>
                        <option value="WARNING">Warnings</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <label class="text-sm font-bold text-gray-700">URL:</label>
                    <input type="text" id="url-filter" onkeyup="filterErrors()" placeholder="Filter by URL..." class="px-3 py-2 border border-gray-200 rounded-lg text-sm w-64">
                </div>
                <button onclick="clearErrors()" class="ml-auto px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition text-sm font-bold">
                    Clear All Errors
                </button>
            </div>
        </div>

        <!-- Error List -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="text-left px-6 py-4 text-xs font-bold text-gray-500 uppercase">Time</th>
                            <th class="text-left px-6 py-4 text-xs font-bold text-gray-500 uppercase">Type</th>
                            <th class="text-left px-6 py-4 text-xs font-bold text-gray-500 uppercase">Message</th>
                            <th class="text-left px-6 py-4 text-xs font-bold text-gray-500 uppercase">Location</th>
                            <th class="text-left px-6 py-4 text-xs font-bold text-gray-500 uppercase">URL</th>
                            <th class="text-right px-6 py-4 text-xs font-bold text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100" id="errors-tbody">
                        <?php if (empty($recentErrors)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                <i data-lucide="check-circle" class="w-12 h-12 mx-auto mb-2 text-green-500"></i>
                                <p class="font-bold">No errors logged!</p>
                                <p class="text-sm">The platform is running smoothly.</p>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($recentErrors as $idx => $error): ?>
                        <tr class="hover:bg-gray-50 error-row" data-type="<?= htmlspecialchars($error['error']['type'] ?? 'UNKNOWN') ?>" data-url="<?= htmlspecialchars($error['url'] ?? '') ?>">
                            <td class="px-6 py-4">
                                <span class="text-sm text-gray-600"><?= htmlspecialchars($error['timestamp'] ?? 'N/A') ?></span>
                            </td>
                            <td class="px-6 py-4">
                                <?php 
                                $type = $error['error']['type'] ?? 'UNKNOWN';
                                $typeColors = [
                                    'DATABASE' => 'bg-orange-100 text-orange-700',
                                    'EXCEPTION' => 'bg-red-100 text-red-700',
                                    'ERROR' => 'bg-red-100 text-red-700',
                                    'WARNING' => 'bg-yellow-100 text-yellow-700',
                                    'NOTICE' => 'bg-blue-100 text-blue-700',
                                ];
                                $typeClass = $typeColors[$type] ?? 'bg-gray-100 text-gray-700';
                                ?>
                                <span class="inline-flex items-center gap-1 text-xs font-medium <?= $typeClass ?> px-2 py-1 rounded-full">
                                    <?= htmlspecialchars($type) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <p class="font-medium text-gray-900 text-sm"><?= htmlspecialchars($error['error']['message'] ?? 'Unknown error') ?></p>
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-xs text-gray-600 font-mono">
                                    <?= htmlspecialchars(basename($error['error']['file'] ?? 'N/A')) ?>:<?= htmlspecialchars($error['error']['line'] ?? '?') ?>
                                </p>
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-xs text-gray-600 font-mono max-w-xs truncate" title="<?= htmlspecialchars($error['url'] ?? '') ?>">
                                    <?= htmlspecialchars($error['method'] ?? 'GET') ?> <?= htmlspecialchars($error['url'] ?? 'N/A') ?>
                                </p>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <button onclick="viewErrorDetails(<?= $idx ?>)" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </button>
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

<!-- Error Details Modal -->
<div id="error-modal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-hidden">
        <div class="flex items-center justify-between p-6 border-b border-gray-200">
            <h2 class="text-xl font-black text-gray-900">Error Details</h2>
            <button onclick="closeErrorModal()" class="p-2 hover:bg-gray-100 rounded-lg transition">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div class="p-6 overflow-y-auto max-h-[70vh]">
            <pre id="error-details" class="bg-gray-50 p-4 rounded-lg text-xs font-mono overflow-x-auto"></pre>
        </div>
    </div>
</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';
const errors = <?= json_encode($recentErrors) ?>;

const consoleLogs = [];
const originalConsoleLog = console.log;
const originalConsoleError = console.error;
const originalConsoleWarn = console.warn;

console.log = function(...args) {
    originalConsoleLog.apply(console, args);
    addConsoleLog('log', args);
};

console.error = function(...args) {
    originalConsoleError.apply(console, args);
    addConsoleLog('error', args);
};

console.warn = function(...args) {
    originalConsoleWarn.apply(console, args);
    addConsoleLog('warn', args);
};

function addConsoleLog(type, args) {
    const message = args.map(arg => typeof arg === 'object' ? JSON.stringify(arg) : String(arg)).join(' ');
    const timestamp = new Date().toLocaleTimeString();
    
    consoleLogs.unshift({ type, message, timestamp });
    if (consoleLogs.length > 50) consoleLogs.pop();
    
    updateConsoleDisplay();
}

function updateConsoleDisplay() {
    const container = document.getElementById('console-logs');
    if (consoleLogs.length === 0) {
        container.innerHTML = '<p class="text-xs text-gray-500">No console logs captured yet...</p>';
        return;
    }
    
    const typeColors = {
        'log': 'bg-blue-50 border-blue-200 text-blue-800',
        'error': 'bg-red-50 border-red-200 text-red-800',
        'warn': 'bg-yellow-50 border-yellow-200 text-yellow-800'
    };
    
    container.innerHTML = consoleLogs.map(log => `
        <div class="flex items-start gap-2 text-xs font-mono p-2 rounded border ${typeColors[log.type] || 'bg-gray-50'}">
            <span class="text-gray-500 shrink-0">[${log.timestamp}]</span>
            <span class="font-bold shrink-0">${log.type.toUpperCase()}:</span>
            <span class="break-all">${escapeHtml(log.message)}</span>
        </div>
    `).join('');
}

function clearConsoleLogs() {
    consoleLogs.length = 0;
    updateConsoleDisplay();
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

async function checkAllAPIs() {
    const endpoints = document.querySelectorAll('[data-endpoint]');
    
    for (const element of endpoints) {
        const endpoint = element.dataset.endpoint;
        await checkAPIHealth(endpoint, element);
    }
}

async function checkAPIHealth(endpoint, element) {
    const statusBadge = element.querySelector('.api-status-badge');
    const responseTime = element.querySelector('.api-response-time');
    const statusText = element.querySelector('.api-status-text');
    
    statusBadge.textContent = 'Checking...';
    statusBadge.className = 'api-status-badge px-2 py-1 text-xs font-bold rounded-full bg-gray-100 text-gray-500';
    
    const startTime = performance.now();
    
    try {
        const response = await fetch(`${BASE_PATH}${endpoint}`, {
            method: 'GET',
            headers: { 'Accept': 'application/json' }
        });
        
        const endTime = performance.now();
        const duration = Math.round(endTime - startTime);
        
        responseTime.textContent = `${duration}ms`;
        
        if (response.ok) {
            const contentType = response.headers.get('content-type');
            if (contentType && contentType.includes('application/json')) {
                statusBadge.textContent = 'OK';
                statusBadge.className = 'api-status-badge px-2 py-1 text-xs font-bold rounded-full bg-green-100 text-green-700';
                statusText.textContent = `HTTP ${response.status}`;
                statusText.className = 'api-status-text text-green-600';
            } else {
                statusBadge.textContent = 'WARNING';
                statusBadge.className = 'api-status-badge px-2 py-1 text-xs font-bold rounded-full bg-yellow-100 text-yellow-700';
                statusText.textContent = `Not JSON (${contentType || 'unknown'})`;
                statusText.className = 'api-status-text text-yellow-600';
            }
        } else {
            statusBadge.textContent = 'ERROR';
            statusBadge.className = 'api-status-badge px-2 py-1 text-xs font-bold rounded-full bg-red-100 text-red-700';
            statusText.textContent = `HTTP ${response.status}`;
            statusText.className = 'api-status-text text-red-600';
        }
        
        responseTime.className = duration < 500 ? 'api-response-time text-green-600' : duration < 1000 ? 'api-response-time text-yellow-600' : 'api-response-time text-red-600';
    } catch (error) {
        statusBadge.textContent = 'FAILED';
        statusBadge.className = 'api-status-badge px-2 py-1 text-xs font-bold rounded-full bg-red-100 text-red-700';
        statusText.textContent = error.message;
        statusText.className = 'api-status-text text-red-600';
        responseTime.textContent = '-';
    }
}

function filterErrors() {
    const typeFilter = document.getElementById('error-type-filter').value;
    const urlFilter = document.getElementById('url-filter').value.toLowerCase();
    const rows = document.querySelectorAll('.error-row');
    
    rows.forEach(row => {
        const type = row.dataset.type;
        const url = row.dataset.url.toLowerCase();
        
        const typeMatch = typeFilter === 'all' || type === typeFilter;
        const urlMatch = !urlFilter || url.includes(urlFilter);
        
        row.style.display = (typeMatch && urlMatch) ? '' : 'none';
    });
}

function viewErrorDetails(index) {
    const error = errors[index];
    document.getElementById('error-details').textContent = JSON.stringify(error, null, 2);
    document.getElementById('error-modal').classList.remove('hidden');
    if (typeof lucide !== 'undefined') lucide.createIcons();
}

function closeErrorModal() {
    document.getElementById('error-modal').classList.add('hidden');
}

async function clearErrors() {
    if (!confirm('Clear all error logs? This cannot be undone.')) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/clear-error-logs.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' }
        });
        const data = await response.json();
        
        if (data.success) {
            location.reload();
        } else {
            alert('Failed to clear errors');
        }
    } catch (error) {
        alert('An error occurred');
    }
}

function refreshErrors() {
    location.reload();
}

// Auto-check APIs on load
document.addEventListener('DOMContentLoaded', () => {
    checkAllAPIs();
});

if (typeof lucide !== 'undefined') {
    lucide.createIcons();
}
</script>

</body>
</html>
