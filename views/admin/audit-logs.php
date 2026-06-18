<?php
require_once __DIR__ . '/../../config.php';
requireAdmin();

$pageTitle = 'Audit Logs';
$pageSubtitle = 'System activity and security logs';

ob_start();
?>

<div class="space-y-6">
    <!-- Filters -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="grid md:grid-cols-4 gap-4">
            <input type="text" id="search-input" placeholder="Search logs..." class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
            <select id="action-filter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                <option value="">All Actions</option>
                <option value="login">Login</option>
                <option value="logout">Logout</option>
                <option value="user_created">User Created</option>
                <option value="user_updated">User Updated</option>
                <option value="user_deleted">User Deleted</option>
                <option value="payment_approved">Payment Approved</option>
                <option value="transfer_created">Transfer Created</option>
            </select>
            <button onclick="loadLogs()" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-medium">
                Apply Filters
            </button>
            <button onclick="exportLogs()" class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-medium">
                Export CSV
            </button>
        </div>
    </div>

    <!-- Logs Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Timestamp</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Details</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">IP Address</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200" id="logs-table">
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600 mx-auto"></div>
                            <p class="mt-4">Loading logs...</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <div class="bg-gray-50 px-6 py-4 flex items-center justify-between border-t border-gray-200">
            <div class="text-sm text-gray-700">
                Showing <span id="showing-from">0</span> to <span id="showing-to">0</span> of <span id="total-logs">0</span> logs
            </div>
            <div class="flex gap-2" id="pagination">
                <!-- Pagination buttons will be inserted here -->
            </div>
        </div>
    </div>
</div>

<script>
let currentPage = 1;
let totalPages = 1;

async function loadLogs(page = 1) {
    currentPage = page;
    const search = document.getElementById('search-input').value;
    const action = document.getElementById('action-filter').value;

    try {
        const params = new URLSearchParams({
            page: page,
            limit: 50,
            search: search,
            action: action
        });

        const response = await fetch('<?= BASE_PATH ?>/api/admin/audit-logs.php?' + params.toString());
        const result = await response.json();
        
        if (result.success) {
            displayLogs(result.data);
            updatePagination(result.total, result.page, result.limit);
        }
    } catch (error) {
        console.error('Error loading logs:', error);
        document.getElementById('logs-table').innerHTML = `
            <tr><td colspan="5" class="px-6 py-8 text-center text-red-500">Error loading data</td></tr>
        `;
    }
}

function displayLogs(logs) {
    const tbody = document.getElementById('logs-table');
    
    if (logs.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                    <p>No logs found</p>
                </td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = logs.map(log => `
        <tr class="hover:bg-gray-50 transition-colors">
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                ${new Date(log.created_at).toLocaleString()}
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm font-medium text-gray-900">${log.user_name || 'System'}</div>
                <div class="text-xs text-gray-500">${log.user_email || 'N/A'}</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
                <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                    ${log.action}
                </span>
            </td>
            <td class="px-6 py-4 text-sm text-gray-500">
                ${log.details || 'N/A'}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                ${log.ip_address || 'N/A'}
            </td>
        </tr>
    `).join('');
}

function updatePagination(total, page, limit) {
    totalPages = Math.ceil(total / limit);
    const from = (page - 1) * limit + 1;
    const to = Math.min(page * limit, total);
    
    document.getElementById('showing-from').textContent = from;
    document.getElementById('showing-to').textContent = to;
    document.getElementById('total-logs').textContent = total;
    
    const pagination = document.getElementById('pagination');
    let html = '';
    
    if (page > 1) {
        html += `<button onclick="loadLogs(${page - 1})" class="px-3 py-1 border border-gray-300 rounded hover:bg-gray-50">Previous</button>`;
    }
    
    for (let i = Math.max(1, page - 2); i <= Math.min(totalPages, page + 2); i++) {
        const active = i === page ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50';
        html += `<button onclick="loadLogs(${i})" class="px-3 py-1 border border-gray-300 rounded ${active}">${i}</button>`;
    }
    
    if (page < totalPages) {
        html += `<button onclick="loadLogs(${page + 1})" class="px-3 py-1 border border-gray-300 rounded hover:bg-gray-50">Next</button>`;
    }
    
    pagination.innerHTML = html;
}

function exportLogs() {
    const search = document.getElementById('search-input').value;
    const action = document.getElementById('action-filter').value;
    const params = new URLSearchParams({ search, action, export: 'csv' });
    window.location.href = '<?= BASE_PATH ?>/api/admin/audit-logs.php?' + params.toString();
}

// Initial load
loadLogs();
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/admin_new.php';
?>
