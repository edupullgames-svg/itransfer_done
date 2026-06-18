<?php 
require_once __DIR__ . '/../../config.php';
requireLogin();
requireRole('admin');

$user = getCurrentUser();
require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen bg-gray-50 pt-8 pb-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-8 flex justify-between items-end">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Subscription Management</h1>
                <p class="text-gray-600 mt-2">Review payment proofs and manage subscriptions</p>
            </div>
            <a href="<?= BASE_PATH ?>/admin/dashboard" class="inline-flex items-center text-blue-600 font-semibold hover:text-blue-800">
                <i data-lucide="arrow-left" class="w-5 h-5 mr-2"></i>
                Back to Dashboard
            </a>
        </div>

        <!-- Added stats cards for subscription overview -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <div class="flex items-center justify-between mb-4">
                    <div class="text-gray-500 text-sm font-medium">Pending Payments</div>
                    <div class="p-3 bg-yellow-50 rounded-xl text-yellow-600">
                        <i data-lucide="clock" class="w-6 h-6"></i>
                    </div>
                </div>
                <div class="text-3xl font-bold text-gray-900" id="stat-pending">0</div>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <div class="flex items-center justify-between mb-4">
                    <div class="text-gray-500 text-sm font-medium">Active Subscriptions</div>
                    <div class="p-3 bg-green-50 rounded-xl text-green-600">
                        <i data-lucide="check-circle" class="w-6 h-6"></i>
                    </div>
                </div>
                <div class="text-3xl font-bold text-gray-900" id="stat-active">0</div>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <div class="flex items-center justify-between mb-4">
                    <div class="text-gray-500 text-sm font-medium">Monthly Revenue</div>
                    <div class="p-3 bg-blue-50 rounded-xl text-blue-600">
                        <i data-lucide="dollar-sign" class="w-6 h-6"></i>
                    </div>
                </div>
                <div class="text-3xl font-bold text-gray-900" id="stat-revenue">N$ 0</div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-900">Pending Payment Approvals</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plan</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment Method</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Proof</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Submitted</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200" id="payments-table">
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600 mx-auto"></div>
                                <p class="mt-4">Loading payments...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    async function loadPayments() {
        try {
            const response = await fetch('<?= BASE_PATH ?>/api/admin/pending_payments.php');
            const result = await response.json();
            
            const tbody = document.getElementById('payments-table');
            
            if (result.success && result.data.length > 0) {
                // Update stats
                document.getElementById('stat-pending').textContent = result.data.length;
                
                tbody.innerHTML = result.data.map(payment => {
                    const planBadge = payment.plan === 'premium' ? 
                        '<span class="px-2 py-1 bg-blue-100 text-blue-800 text-xs font-semibold rounded-full">Premium</span>' :
                        '<span class="px-2 py-1 bg-purple-100 text-purple-800 text-xs font-semibold rounded-full">Featured</span>';
                    
                    return `
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">${payment.user_name}</div>
                                <div class="text-xs text-gray-500">${payment.user_email}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">${planBadge}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900">N$ ${payment.amount}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${payment.payment_method || 'Bank Transfer'}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                ${payment.proof_url ? 
                                    `<a href="${payment.proof_url}" target="_blank" class="text-blue-600 hover:text-blue-900 inline-flex items-center">
                                        <i data-lucide="external-link" class="w-4 h-4 mr-1"></i>
                                        View Proof
                                    </a>` : 
                                    '<span class="text-gray-400">No proof</span>'
                                }
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${new Date(payment.created_at).toLocaleDateString()}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button onclick="approvePayment(${payment.id})" class="text-green-600 hover:text-green-900 mr-3 inline-flex items-center">
                                    <i data-lucide="check" class="w-4 h-4 mr-1"></i>
                                    Approve
                                </button>
                                <button onclick="rejectPayment(${payment.id})" class="text-red-600 hover:text-red-900 inline-flex items-center">
                                    <i data-lucide="x" class="w-4 h-4 mr-1"></i>
                                    Reject
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('');
                
                lucide.createIcons();
            } else {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                            <i data-lucide="check-circle-2" class="w-12 h-12 mx-auto text-green-500 mb-2"></i>
                            <p class="text-lg font-medium">No pending payments</p>
                        </td>
                    </tr>
                `;
                lucide.createIcons();
            }
            
            // Load active subscriptions count
            const statsResponse = await fetch('<?= BASE_PATH ?>/api/admin/stats');
            const statsData = await statsResponse.json();
            if (statsData.success) {
                document.getElementById('stat-active').textContent = statsData.stats.premium_subs;
                document.getElementById('stat-revenue').textContent = 'N$ ' + statsData.stats.revenue;
            }
        } catch (error) {
            console.error('[v0] Error loading payments:', error);
        }
    }

    async function approvePayment(paymentId) {
        if (!confirm('Approve this payment and activate subscription?')) return;
        
        try {
            const response = await fetch('<?= BASE_PATH ?>/api/admin/approve_payment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ payment_id: paymentId })
            });
            
            const result = await response.json();
            if (result.success) {
                alert('Payment approved and subscription activated!');
                loadPayments();
            } else {
                alert('Error: ' + result.message);
            }
        } catch (error) {
            console.error('[v0] Error approving payment:', error);
        }
    }

    async function rejectPayment(paymentId) {
        const reason = prompt('Enter reason for rejection:');
        if (!reason) return;
        
        try {
            const response = await fetch('<?= BASE_PATH ?>/api/admin/approve_payment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    payment_id: paymentId, 
                    action: 'reject',
                    reason: reason 
                })
            });
            
            const result = await response.json();
            if (result.success) {
                alert('Payment rejected. User has been notified.');
                loadPayments();
            }
        } catch (error) {
            console.error('[v0] Error rejecting payment:', error);
        }
    }

    loadPayments();
    lucide.createIcons();
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
