<?php 
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

// Ensure admin access
if (!Auth::check() || Auth::user()['role'] !== 'admin') {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$pageTitle = "Transfer Requests";
$pageSubtitle = "Monitor and manage all transfer requests";

ob_start();
?>

<!-- Filters -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
    <div class="grid md:grid-cols-4 gap-4">
        <input type="text" id="search-input" placeholder="Search by name or school..." class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
        <select id="role-filter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
            <option value="">All Roles</option>
            <option value="teacher">Teacher</option>
            <option value="hod">HOD</option>
            <option value="principal">Principal</option>
        </select>
        <select id="status-filter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
            <option value="">All Status</option>
            <option value="pending">Pending</option>
            <option value="matched">Matched</option>
            <option value="completed">Completed</option>
        </select>
        <button onclick="loadTransfers()" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-medium">
            Apply Filters
        </button>
    </div>
</div>

<!-- Transfers Table -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">From</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">To</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200" id="transfers-table">
                <tr>
                    <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600 mx-auto"></div>
                        <p class="mt-4">Loading transfers...</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<script>
async function loadTransfers() {
    const search = document.getElementById('search-input').value;
    const role = document.getElementById('role-filter').value;
    const status = document.getElementById('status-filter').value;

    try {
        // Build query string
        const params = new URLSearchParams();
        if (search) params.append('search', search);
        if (role) params.append('role', role);
        if (status) params.append('status', status);

        const response = await fetch('<?= BASE_PATH ?>/api/admin/transfers.php?' + params.toString());
        const result = await response.json();
        
        displayTransfers(result.success ? result.data : []);
    } catch (error) {
        console.error('Error loading transfers:', error);
        document.getElementById('transfers-table').innerHTML = `
            <tr><td colspan="6" class="px-6 py-8 text-center text-red-500">Error loading data</td></tr>
        `;
    }
}

function displayTransfers(transfers) {
    const tbody = document.getElementById('transfers-table');
    
    if (transfers.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                    <p>No transfer requests found</p>
                </td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = transfers.map(transfer => {
        const statusClass = transfer.status === 'pending' ? 'bg-yellow-100 text-yellow-800' :
                           transfer.status === 'matched' ? 'bg-green-100 text-green-800' :
                           transfer.status === 'completed' ? 'bg-blue-100 text-blue-800' :
                           'bg-gray-100 text-gray-800';
        
        return `
            <tr class="hover:bg-gray-50 transition-colors">
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="flex items-center">
                        <div class="h-8 w-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold mr-3">
                            ${transfer.user_name.charAt(0)}
                        </div>
                        <div>
                            <div class="text-sm font-medium text-gray-900">${transfer.user_name}</div>
                            <div class="text-xs text-gray-500">${transfer.user_email}</div>
                        </div>
                    </div>
                </td>
                <td class="px-6 py-4">
                    <div class="text-sm text-gray-900">${transfer.current_school_name || 'N/A'}</div>
                    <div class="text-xs text-gray-500">${transfer.current_region_name || 'N/A'}</div>
                </td>
                <td class="px-6 py-4">
                    <div class="text-sm font-medium text-gray-900">${transfer.desired_region_name || 'Any region'}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full ${statusClass} capitalize">
                        ${transfer.status}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    ${new Date(transfer.created_at).toLocaleDateString()}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <!-- Added link to new transfer-detail page -->
                    <a href="<?= BASE_PATH ?>/admin/transfer-detail?id=${transfer.id}" class="text-blue-600 hover:text-blue-900 mr-3">View Request</a>
                    <a href="<?= BASE_PATH ?>/admin/user-detail?id=${transfer.user_id}" class="text-gray-500 hover:text-gray-700 mr-3">User Profile</a>
                    <button onclick="deleteTransfer(${transfer.id})" class="text-red-600 hover:text-red-900">Delete</button>
                </td>
            </tr>
        `;
    }).join('');
}

async function deleteTransfer(id) {
    if (!confirm('Are you sure you want to delete this transfer request?')) return;
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/transfer/delete.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ request_id: id })
        });
        
        const result = await response.json();
        if (result.success) {
            loadTransfers();
        } else {
            alert(result.message || 'Failed to delete transfer');
        }
    } catch (error) {
        console.error('Error deleting transfer:', error);
    }
}

// Initial load
loadTransfers();
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_new.php';
?>
