<?php 
require_once __DIR__ . '/../../config.php';
requireLogin();
requireRole('admin');

require_once __DIR__ . '/../partials/header.php'; 
?>

<div class="min-h-screen bg-gray-50 pt-8 pb-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-8">
            <a href="<?= BASE_PATH ?>/admin/dashboard" class="text-gray-500 hover:text-gray-700 flex items-center gap-2 mb-4">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Back to Dashboard
            </a>
            <h1 class="text-3xl font-bold text-gray-900">Error Logs</h1>
            <p class="text-gray-600 mt-1">System error tracking and monitoring</p>
        </div>

        <!-- Error Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500 font-medium">Login Errors</p>
                        <p class="text-3xl font-bold text-red-600 mt-2" id="loginErrors">0</p>
                    </div>
                    <div class="w-12 h-12 bg-red-50 rounded-lg flex items-center justify-center">
                        <i data-lucide="alert-circle" class="w-6 h-6 text-red-600"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500 font-medium">Payment Errors</p>
                        <p class="text-3xl font-bold text-orange-600 mt-2" id="paymentErrors">0</p>
                    </div>
                    <div class="w-12 h-12 bg-orange-50 rounded-lg flex items-center justify-center">
                        <i data-lucide="credit-card" class="w-6 h-6 text-orange-600"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500 font-medium">API Errors</p>
                        <p class="text-3xl font-bold text-purple-600 mt-2" id="apiErrors">0</p>
                    </div>
                    <div class="w-12 h-12 bg-purple-50 rounded-lg flex items-center justify-center">
                        <i data-lucide="server" class="w-6 h-6 text-purple-600"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500 font-medium">System Errors</p>
                        <p class="text-3xl font-bold text-blue-600 mt-2" id="systemErrors">0</p>
                    </div>
                    <div class="w-12 h-12 bg-blue-50 rounded-lg flex items-center justify-center">
                        <i data-lucide="alert-triangle" class="w-6 h-6 text-blue-600"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <select id="errorTypeFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    <option value="">All Error Types</option>
                    <option value="login_failed">Login Failed</option>
                    <option value="registration_failed">Registration Failed</option>
                    <option value="payment_failed">Payment Failed</option>
                    <option value="api_error">API Error</option>
                    <option value="database_error">Database Error</option>
                    <option value="system_error">System Error</option>
                </select>
                
                <input type="date" id="dateFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                
                <button onclick="loadErrors()" class="bg-blue-900 text-white px-6 py-2 rounded-lg hover:bg-blue-800 transition">
                    <i data-lucide="filter" class="w-4 h-4 inline mr-2"></i>
                    Apply Filters
                </button>
            </div>
        </div>

        <!-- Error Logs Table -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Error Code</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Message</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">IP Address</th>
                        </tr>
                    </thead>
                    <tbody id="errorLogsTable" class="bg-white divide-y divide-gray-200">
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-gray-500">
                                <i data-lucide="loader-2" class="w-6 h-6 animate-spin mx-auto mb-2"></i>
                                Loading error logs...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
async function loadErrors() {
    try {
        const res = await fetch('<?= BASE_PATH ?>/api/admin/error-logs.php');
        const data = await res.json();
        
        if (data.success) {
            displayErrorStats(data.stats);
            displayErrorLogs(data.errors);
        } else {
            console.error('[v0] Error loading logs:', data.message);
            document.getElementById('errorLogsTable').innerHTML = '<tr><td colspan="6" class="px-6 py-4 text-center text-red-600">Error loading logs: ' + (data.message || 'Unknown error') + '</td></tr>';
        }
    } catch (e) {
        console.error('[v0] Error loading logs:', e);
        document.getElementById('errorLogsTable').innerHTML = '<tr><td colspan="6" class="px-6 py-4 text-center text-red-600">Failed to load error logs. Please try again.</td></tr>';
    }
}

function displayErrorStats(stats) {
    const statMap = {
        'login_failed': 'loginErrors',
        'payment_failed': 'paymentErrors',
        'api_error': 'apiErrors',
        'system_error': 'systemErrors'
    };
    
    Object.keys(statMap).forEach(type => {
        const stat = stats.find(s => s.error_type === type);
        document.getElementById(statMap[type]).textContent = stat ? stat.count : 0;
    });
}

function displayErrorLogs(errors) {
    const table = document.getElementById('errorLogsTable');
    
    if (errors.length === 0) {
        table.innerHTML = '<tr><td colspan="6" class="px-6 py-4 text-center text-gray-500">No error logs found</td></tr>';
        return;
    }
    
    table.innerHTML = errors.map(error => {
        const errorTypeColors = {
            'login_failed': 'bg-red-100 text-red-800',
            'payment_failed': 'bg-orange-100 text-orange-800',
            'api_error': 'bg-purple-100 text-purple-800',
            'database_error': 'bg-yellow-100 text-yellow-800',
            'system_error': 'bg-blue-100 text-blue-800'
        };
        
        return `
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                    ${formatDateTime(error.created_at)}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 py-1 text-xs font-bold rounded-full bg-red-100 text-red-800">
                        ${error.error_code || 'N/A'}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 py-1 text-xs font-medium rounded-full ${errorTypeColors[error.error_type] || 'bg-gray-100 text-gray-800'}">
                        ${error.error_type.replace('_', ' ').toUpperCase()}
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-900 max-w-md truncate">
                    ${error.error_message}
                </td>
                <td class="px-6 py-4 text-sm text-gray-500">
                    ${error.user_email || 'N/A'}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    ${error.ip_address || 'N/A'}
                </td>
            </tr>
        `;
    }).join('');
    
    lucide.createIcons();
}

function formatDateTime(dateString) {
    const date = new Date(dateString);
    return date.toLocaleString('en-GB', { 
        day: '2-digit', 
        month: 'short', 
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

loadErrors();
lucide.createIcons();
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
