<?php
/**
 * Sales Admin Payments Management Page
 * Full payment management with POP viewing, approval, and download
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'sales_admin'])) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$user = Auth::user();
$pageTitle = "Payment Management";

require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-gradient-to-r from-emerald-600 to-teal-700 text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h1 class="text-2xl md:text-3xl font-bold">Payment Management</h1>
                    <p class="text-emerald-100 mt-1">Review, approve, and manage subscription payments</p>
                </div>
                <div class="flex gap-3">
                    <button onclick="refreshPayments()" class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-lg font-medium transition flex items-center gap-2">
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                        Refresh
                    </button>
                    <button onclick="exportPayments()" class="px-4 py-2 bg-white text-emerald-700 rounded-lg font-bold hover:bg-emerald-50 transition flex items-center gap-2">
                        <i data-lucide="download" class="w-4 h-4"></i>
                        Export CSV
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Stats Cards -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-white p-4 md:p-6 rounded-xl shadow-sm border border-gray-100">
                <div class="flex items-center justify-between mb-2">
                    <div class="p-2 bg-yellow-100 rounded-lg">
                        <i data-lucide="clock" class="w-5 h-5 text-yellow-600"></i>
                    </div>
                </div>
                <div class="text-2xl font-bold text-gray-900" id="pending-count">0</div>
                <p class="text-sm text-gray-500">Pending</p>
            </div>
            <div class="bg-white p-4 md:p-6 rounded-xl shadow-sm border border-gray-100">
                <div class="flex items-center justify-between mb-2">
                    <div class="p-2 bg-green-100 rounded-lg">
                        <i data-lucide="check-circle" class="w-5 h-5 text-green-600"></i>
                    </div>
                </div>
                <div class="text-2xl font-bold text-gray-900" id="approved-count">0</div>
                <p class="text-sm text-gray-500">Approved</p>
            </div>
            <div class="bg-white p-4 md:p-6 rounded-xl shadow-sm border border-gray-100">
                <div class="flex items-center justify-between mb-2">
                    <div class="p-2 bg-red-100 rounded-lg">
                        <i data-lucide="x-circle" class="w-5 h-5 text-red-600"></i>
                    </div>
                </div>
                <div class="text-2xl font-bold text-gray-900" id="rejected-count">0</div>
                <p class="text-sm text-gray-500">Rejected</p>
            </div>
            <div class="bg-white p-4 md:p-6 rounded-xl shadow-sm border border-gray-100">
                <div class="flex items-center justify-between mb-2">
                    <div class="p-2 bg-emerald-100 rounded-lg">
                        <i data-lucide="dollar-sign" class="w-5 h-5 text-emerald-600"></i>
                    </div>
                </div>
                <div class="text-2xl font-bold text-gray-900" id="total-revenue">N$ 0</div>
                <p class="text-sm text-gray-500">Total Revenue</p>
            </div>
        </div>

        <!-- Bank Details Reference Card -->
        <div class="bg-gradient-to-r from-gray-800 to-gray-900 text-white p-6 rounded-xl mb-8">
            <h3 class="font-bold text-lg mb-3 flex items-center gap-2">
                <i data-lucide="building" class="w-5 h-5"></i>
                Platform Bank Details (For Reference)
            </h3>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 text-sm">
                <div>
                    <p class="text-gray-400">Account Name</p>
                    <p class="font-medium">POPYA ASSISTANCE FOUNDATION</p>
                </div>
                <div>
                    <p class="text-gray-400">Bank</p>
                    <p class="font-medium">Bank Windhoek</p>
                </div>
                <div>
                    <p class="text-gray-400">Account Number</p>
                    <p class="font-mono font-medium">CHK-8045950486</p>
                </div>
                <div>
                    <p class="text-gray-400">Branch Code</p>
                    <p class="font-mono font-medium">483-373</p>
                </div>
                <div>
                    <p class="text-gray-400">SWIFT Code</p>
                    <p class="font-mono font-medium">BWLINANX</p>
                </div>
                <div>
                    <p class="text-gray-400">Account Type</p>
                    <p class="font-medium">Business Cheque</p>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="border-b border-gray-200 overflow-x-auto">
                <nav class="flex min-w-max px-4">
                    <button onclick="switchTab('pending')" id="tab-pending" class="tab-btn px-4 py-4 text-sm font-bold border-b-2 border-emerald-600 text-emerald-600">
                        Pending Approval
                    </button>
                    <button onclick="switchTab('approved')" id="tab-approved" class="tab-btn px-4 py-4 text-sm font-bold border-b-2 border-transparent text-gray-500 hover:text-gray-700">
                        Approved
                    </button>
                    <button onclick="switchTab('rejected')" id="tab-rejected" class="tab-btn px-4 py-4 text-sm font-bold border-b-2 border-transparent text-gray-500 hover:text-gray-700">
                        Rejected
                    </button>
                    <button onclick="switchTab('all')" id="tab-all" class="tab-btn px-4 py-4 text-sm font-bold border-b-2 border-transparent text-gray-500 hover:text-gray-700">
                        All Payments
                    </button>
                </nav>
            </div>

            <!-- Mobile Card View -->
            <div class="md:hidden p-4" id="payments-cards">
                <div class="text-center py-8 text-gray-500">
                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-emerald-600 mx-auto mb-4"></div>
                    Loading payments...
                </div>
            </div>

            <!-- Desktop Table View -->
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Plan</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Method</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sender Details</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200" id="payments-table">
                        <tr>
                            <td colspan="8" class="px-6 py-8 text-center text-gray-500">
                                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-emerald-600 mx-auto mb-4"></div>
                                Loading payments...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- POP View Modal -->
<div id="pop-modal" class="fixed inset-0 z-50 hidden bg-black/80 items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-3xl w-full max-h-[90vh] overflow-hidden">
        <div class="flex items-center justify-between p-4 border-b">
            <h3 class="text-lg font-bold text-gray-900">Proof of Payment</h3>
            <div class="flex items-center gap-2">
                <a id="pop-download-link" href="#" download class="px-3 py-2 bg-emerald-600 text-white rounded-lg text-sm font-medium hover:bg-emerald-700 flex items-center gap-2">
                    <i data-lucide="download" class="w-4 h-4"></i>
                    Download
                </a>
                <button onclick="closePOPModal()" class="p-2 text-gray-400 hover:text-gray-600 rounded-lg">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
        </div>
        <div id="pop-content" class="p-4 overflow-auto max-h-[70vh] flex items-center justify-center bg-gray-100">
            <!-- POP image will be loaded here -->
        </div>
    </div>
</div>

<!-- Payment Details Modal -->
<div id="details-modal" class="fixed inset-0 z-50 hidden bg-black/50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full max-h-[90vh] overflow-auto">
        <div class="p-6 border-b">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-gray-900">Payment Details</h3>
                <button onclick="closeDetailsModal()" class="p-2 text-gray-400 hover:text-gray-600 rounded-lg">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
        </div>
        <div id="details-content" class="p-6">
            <!-- Details will be loaded here -->
        </div>
    </div>
</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';
let currentTab = 'pending';

async function loadPayments(status = 'pending') {
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/payments.php?status=${status}`);
        const result = await response.json();
        
        if (result.success) {
            renderPayments(result.data || []);
            updateStats(result.stats || {});
        }
    } catch (error) {
        console.error('Error loading payments:', error);
    }
}

function updateStats(stats) {
    document.getElementById('pending-count').textContent = stats.pending || 0;
    document.getElementById('approved-count').textContent = stats.approved || 0;
    document.getElementById('rejected-count').textContent = stats.rejected || 0;
    document.getElementById('total-revenue').textContent = 'N$ ' + (stats.total_revenue || 0).toLocaleString();
}

function renderPayments(payments) {
    const tbody = document.getElementById('payments-table');
    const cards = document.getElementById('payments-cards');
    
    if (payments.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="px-6 py-12 text-center text-gray-500">No payments found</td></tr>';
        cards.innerHTML = '<div class="text-center py-12 text-gray-500">No payments found</div>';
        return;
    }
    
    // Desktop table
    tbody.innerHTML = payments.map(p => {
        const statusBadge = {
            'pending': '<span class="px-2 py-1 bg-yellow-100 text-yellow-800 text-xs font-semibold rounded-full">Pending</span>',
            'approved': '<span class="px-2 py-1 bg-green-100 text-green-800 text-xs font-semibold rounded-full">Approved</span>',
            'rejected': '<span class="px-2 py-1 bg-red-100 text-red-800 text-xs font-semibold rounded-full">Rejected</span>'
        }[p.status] || '<span class="px-2 py-1 bg-gray-100 text-gray-800 text-xs font-semibold rounded-full">' + p.status + '</span>';
        
        const planBadge = {
            'premium': '<span class="px-2 py-1 bg-purple-100 text-purple-800 text-xs font-semibold rounded-full">Premium N$200</span>',
            'standard': '<span class="px-2 py-1 bg-blue-100 text-blue-800 text-xs font-semibold rounded-full">Standard N$100</span>',
            'free': '<span class="px-2 py-1 bg-gray-100 text-gray-800 text-xs font-semibold rounded-full">Free</span>'
        }[p.plan_type] || '<span class="px-2 py-1 bg-gray-100 text-gray-800 text-xs font-semibold rounded-full">' + (p.plan_type || 'Unknown') + '</span>';
        
        const senderDetails = p.sender_name || p.sender_bank || p.sender_account_number ? `
            <div class="text-xs">
                ${p.sender_name ? `<div class="font-medium">${p.sender_name}</div>` : ''}
                ${p.sender_bank ? `<div class="text-gray-500">${p.sender_bank}</div>` : ''}
                ${p.sender_account_number ? `<div class="font-mono text-gray-500">${p.sender_account_number}</div>` : ''}
                ${p.transaction_reference ? `<div class="text-emerald-600 mt-1">Ref: ${p.transaction_reference}</div>` : ''}
            </div>
        ` : '<span class="text-gray-400 text-xs">Not provided</span>';
        
        let actions = '';
        if (p.status === 'pending') {
            actions = `
                <button onclick="approvePayment(${p.id})" class="text-green-600 hover:text-green-800 font-medium text-sm mr-2">Approve</button>
                <button onclick="rejectPayment(${p.id})" class="text-red-600 hover:text-red-800 font-medium text-sm">Reject</button>
            `;
        }
        
        return `
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-4">
                    <div class="font-medium text-gray-900">${p.user_name || 'Unknown'}</div>
                    <div class="text-xs text-gray-500">${p.user_email || ''}</div>
                </td>
                <td class="px-4 py-4">${planBadge}</td>
                <td class="px-4 py-4 font-bold text-gray-900">N$ ${p.amount || 0}</td>
                <td class="px-4 py-4 text-sm text-gray-600">${p.payment_method || 'Bank Transfer'}</td>
                <td class="px-4 py-4">${senderDetails}</td>
                <td class="px-4 py-4">${statusBadge}</td>
                <td class="px-4 py-4 text-sm text-gray-500">${new Date(p.created_at).toLocaleDateString()}</td>
                <td class="px-4 py-4 text-right">
                    ${p.proof_url ? `<button onclick="viewPOP('${p.proof_url}')" class="text-blue-600 hover:text-blue-800 text-sm mr-2">View POP</button>` : ''}
                    <button onclick="viewDetails(${JSON.stringify(p).replace(/"/g, '&quot;')})" class="text-gray-600 hover:text-gray-800 text-sm mr-2">Details</button>
                    ${actions}
                </td>
            </tr>
        `;
    }).join('');
    
    // Mobile cards
    cards.innerHTML = payments.map(p => {
        const statusColor = {
            'pending': 'bg-yellow-100 text-yellow-800',
            'approved': 'bg-green-100 text-green-800',
            'rejected': 'bg-red-100 text-red-800'
        }[p.status] || 'bg-gray-100 text-gray-800';
        
        return `
            <div class="bg-white border border-gray-200 rounded-xl p-4 mb-4">
                <div class="flex items-start justify-between mb-3">
                    <div>
                        <div class="font-bold text-gray-900">${p.user_name || 'Unknown'}</div>
                        <div class="text-xs text-gray-500">${p.user_email || ''}</div>
                    </div>
                    <span class="px-2 py-1 ${statusColor} text-xs font-semibold rounded-full">${p.status}</span>
                </div>
                <div class="grid grid-cols-2 gap-3 text-sm mb-4">
                    <div>
                        <span class="text-gray-500">Plan:</span>
                        <span class="font-medium ml-1">${p.plan_type || 'Unknown'}</span>
                    </div>
                    <div>
                        <span class="text-gray-500">Amount:</span>
                        <span class="font-bold ml-1">N$ ${p.amount || 0}</span>
                    </div>
                    <div>
                        <span class="text-gray-500">Method:</span>
                        <span class="ml-1">${p.payment_method || 'Bank'}</span>
                    </div>
                    <div>
                        <span class="text-gray-500">Date:</span>
                        <span class="ml-1">${new Date(p.created_at).toLocaleDateString()}</span>
                    </div>
                </div>
                ${p.sender_name || p.transaction_reference ? `
                    <div class="bg-gray-50 rounded-lg p-3 mb-4 text-xs">
                        ${p.sender_name ? `<div><strong>Sender:</strong> ${p.sender_name}</div>` : ''}
                        ${p.sender_bank ? `<div><strong>Bank:</strong> ${p.sender_bank}</div>` : ''}
                        ${p.transaction_reference ? `<div class="text-emerald-600"><strong>Ref:</strong> ${p.transaction_reference}</div>` : ''}
                    </div>
                ` : ''}
                <div class="flex gap-2">
                    ${p.proof_url ? `<button onclick="viewPOP('${p.proof_url}')" class="flex-1 py-2 bg-blue-50 text-blue-600 rounded-lg text-sm font-medium">View POP</button>` : ''}
                    ${p.status === 'pending' ? `
                        <button onclick="approvePayment(${p.id})" class="flex-1 py-2 bg-green-600 text-white rounded-lg text-sm font-medium">Approve</button>
                        <button onclick="rejectPayment(${p.id})" class="flex-1 py-2 bg-red-50 text-red-600 rounded-lg text-sm font-medium">Reject</button>
                    ` : ''}
                </div>
            </div>
        `;
    }).join('');
    
    lucide.createIcons();
}

function switchTab(tab) {
    currentTab = tab;
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('border-emerald-600', 'text-emerald-600');
        btn.classList.add('border-transparent', 'text-gray-500');
    });
    document.getElementById(`tab-${tab}`).classList.remove('border-transparent', 'text-gray-500');
    document.getElementById(`tab-${tab}`).classList.add('border-emerald-600', 'text-emerald-600');
    loadPayments(tab);
}

function viewPOP(url) {
    const modal = document.getElementById('pop-modal');
    const content = document.getElementById('pop-content');
    const downloadLink = document.getElementById('pop-download-link');
    
    // Handle relative URLs
    let fullUrl = url;
    if (!url.startsWith('http')) {
        fullUrl = url.startsWith('/') ? url : '/' + url;
    }
    
    content.innerHTML = `<img src="${fullUrl}" alt="Proof of Payment" class="max-w-full max-h-[60vh] rounded-lg shadow-lg" onerror="this.onerror=null; this.src='${BASE_PATH}/placeholder.svg?height=400&width=600&query=payment+proof'; this.parentElement.innerHTML += '<p class=\\'text-red-500 mt-4\\'>Image could not be loaded</p>';">`;
    downloadLink.href = fullUrl;
    
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    lucide.createIcons();
}

function closePOPModal() {
    document.getElementById('pop-modal').classList.add('hidden');
    document.getElementById('pop-modal').classList.remove('flex');
}

function viewDetails(payment) {
    const modal = document.getElementById('details-modal');
    const content = document.getElementById('details-content');
    
    content.innerHTML = `
        <div class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="text-xs text-gray-500">User</label>
                    <p class="font-medium">${payment.user_name || 'Unknown'}</p>
                </div>
                <div>
                    <label class="text-xs text-gray-500">Email</label>
                    <p class="font-medium">${payment.user_email || 'N/A'}</p>
                </div>
                <div>
                    <label class="text-xs text-gray-500">Plan</label>
                    <p class="font-medium">${payment.plan_type || 'Unknown'}</p>
                </div>
                <div>
                    <label class="text-xs text-gray-500">Amount</label>
                    <p class="font-bold text-lg">N$ ${payment.amount || 0}</p>
                </div>
                <div>
                    <label class="text-xs text-gray-500">Payment Method</label>
                    <p class="font-medium">${payment.payment_method || 'Bank Transfer'}</p>
                </div>
                <div>
                    <label class="text-xs text-gray-500">Status</label>
                    <p class="font-medium capitalize">${payment.status}</p>
                </div>
            </div>
            ${payment.sender_name || payment.sender_bank ? `
                <div class="border-t pt-4">
                    <h4 class="font-bold text-sm mb-2">Sender Information</h4>
                    <div class="bg-gray-50 rounded-lg p-3 text-sm">
                        ${payment.sender_name ? `<div><strong>Name:</strong> ${payment.sender_name}</div>` : ''}
                        ${payment.sender_bank ? `<div><strong>Bank:</strong> ${payment.sender_bank}</div>` : ''}
                        ${payment.sender_account_number ? `<div><strong>Account:</strong> ${payment.sender_account_number}</div>` : ''}
                        ${payment.transaction_reference ? `<div class="text-emerald-600"><strong>Reference:</strong> ${payment.transaction_reference}</div>` : ''}
                    </div>
                </div>
            ` : ''}
            ${payment.admin_notes ? `
                <div class="border-t pt-4">
                    <h4 class="font-bold text-sm mb-2">Admin Notes</h4>
                    <p class="text-gray-600 text-sm">${payment.admin_notes}</p>
                </div>
            ` : ''}
            <div class="border-t pt-4 text-xs text-gray-500">
                <p>Created: ${new Date(payment.created_at).toLocaleString()}</p>
                ${payment.approved_at ? `<p>Processed: ${new Date(payment.approved_at).toLocaleString()}</p>` : ''}
            </div>
        </div>
    `;
    
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeDetailsModal() {
    document.getElementById('details-modal').classList.add('hidden');
    document.getElementById('details-modal').classList.remove('flex');
}

async function approvePayment(id) {
    if (!confirm('Approve this payment and activate the subscription?')) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/approve_payment.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ payment_id: id, action: 'approve' })
        });
        
        const result = await response.json();
        if (result.success) {
            alert('Payment approved successfully!');
            refreshPayments();
        } else {
            alert('Error: ' + (result.message || 'Failed to approve'));
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Network error occurred');
    }
}

async function rejectPayment(id) {
    const reason = prompt('Enter reason for rejection:');
    if (reason === null) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/approve_payment.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ payment_id: id, action: 'reject', admin_notes: reason })
        });
        
        const result = await response.json();
        if (result.success) {
            alert('Payment rejected.');
            refreshPayments();
        } else {
            alert('Error: ' + (result.message || 'Failed to reject'));
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Network error occurred');
    }
}

function refreshPayments() {
    loadPayments(currentTab);
}

function exportPayments() {
    window.location.href = `${BASE_PATH}/api/admin/payments.php?export=csv&status=${currentTab}`;
}

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    loadPayments('pending');
    lucide.createIcons();
});
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
