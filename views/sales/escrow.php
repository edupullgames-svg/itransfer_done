<?php
/**
 * Sales Admin Escrow Management Page
 */
require_once __DIR__ . '/../../config.php';
requireLogin();

// Check if user is sales admin
$user = getCurrentUser();
if (!in_array($user['role'], ['sales_admin', 'admin', 'super_admin'])) {
    header('Location: ' . BASE_PATH . '/dashboard');
    exit;
}

require_once __DIR__ . '/../../includes/EscrowService.php';

$escrowService = new EscrowService($pdo);
$stats = $escrowService->getStats();
$pendingPayouts = $escrowService->getPendingPayouts();
$allOffers = $escrowService->getAllOffers();

$pageTitle = "Escrow Management";
ob_start();
?>

<div class="mb-8">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Escrow Management</h1>
            <p class="text-slate-500">Manage payments, verify POPs, and process payouts</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-emerald-100 text-emerald-800">
                <span class="w-2 h-2 bg-emerald-500 rounded-full mr-2 animate-pulse"></span>
                Live Data
            </span>
        </div>
    </div>
</div>

<!-- Stats Grid -->
<div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-4 mb-8">
    <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-100">
        <div class="flex items-center gap-3">
            <div class="bg-amber-100 p-2 rounded-lg">
                <i data-lucide="clock" class="w-5 h-5 text-amber-600"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-slate-900"><?= $stats['pending_offers'] ?? 0 ?></p>
                <p class="text-xs text-slate-500">Pending Offers</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-100">
        <div class="flex items-center gap-3">
            <div class="bg-blue-100 p-2 rounded-lg">
                <i data-lucide="lock" class="w-5 h-5 text-blue-600"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-slate-900">N$<?= number_format($stats['funds_on_hold'] ?? 0, 0) ?></p>
                <p class="text-xs text-slate-500">Funds Held</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-100">
        <div class="flex items-center gap-3">
            <div class="bg-purple-100 p-2 rounded-lg">
                <i data-lucide="file-check" class="w-5 h-5 text-purple-600"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-slate-900"><?= $stats['pops_pending'] ?? 0 ?></p>
                <p class="text-xs text-slate-500">POPs to Verify</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-100">
        <div class="flex items-center gap-3">
            <div class="bg-orange-100 p-2 rounded-lg">
                <i data-lucide="banknote" class="w-5 h-5 text-orange-600"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-slate-900"><?= $stats['payouts_pending'] ?? 0 ?></p>
                <p class="text-xs text-slate-500">Payouts Due</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-100">
        <div class="flex items-center gap-3">
            <div class="bg-emerald-100 p-2 rounded-lg">
                <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-slate-900"><?= $stats['total_completed'] ?? 0 ?></p>
                <p class="text-xs text-slate-500">Completed</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-100">
        <div class="flex items-center gap-3">
            <div class="bg-indigo-100 p-2 rounded-lg">
                <i data-lucide="trending-up" class="w-5 h-5 text-indigo-600"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-slate-900">N$<?= number_format($stats['total_volume'] ?? 0, 0) ?></p>
                <p class="text-xs text-slate-500">Total Volume</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-100">
        <div class="flex items-center gap-3">
            <div class="bg-green-100 p-2 rounded-lg">
                <i data-lucide="wallet" class="w-5 h-5 text-green-600"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-slate-900">N$<?= number_format($stats['total_fees'] ?? 0, 0) ?></p>
                <p class="text-xs text-slate-500">Fees Earned</p>
            </div>
        </div>
    </div>
</div>

<!-- Pending Payouts Section -->
<?php if (!empty($pendingPayouts) && count($pendingPayouts) > 0): ?>
<div class="bg-gradient-to-r from-orange-500 to-amber-500 rounded-xl p-6 mb-8 text-white shadow-lg">
    <div class="flex items-center justify-between mb-4">
        <div class="flex items-center gap-3">
            <div class="bg-white/20 p-2 rounded-lg">
                <i data-lucide="alert-circle" class="w-6 h-6"></i>
            </div>
            <div>
                <h2 class="text-lg font-bold">Payouts Requiring Action</h2>
                <p class="text-orange-100 text-sm"><?= count($pendingPayouts) ?> payout(s) waiting to be processed</p>
            </div>
        </div>
    </div>
    
    <div class="space-y-3">
        <?php foreach (array_slice($pendingPayouts, 0, 5) as $payout): ?>
        <div class="bg-white/10 backdrop-blur rounded-lg p-4 flex items-center justify-between">
            <div class="flex items-center gap-4">
                <div class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center font-bold">
                    <?= strtoupper(substr($payout['payee_name'] ?? 'U', 0, 1)) ?>
                </div>
                <div>
                    <p class="font-semibold"><?= htmlspecialchars($payout['payee_name'] ?? 'Unknown') ?></p>
                    <p class="text-sm text-orange-100"><?= $payout['payout_reference'] ?? $payout['offer_reference'] ?? 'N/A' ?></p>
                </div>
            </div>
            <div class="text-right">
                <p class="text-xl font-bold">N$<?= number_format($payout['net_amount'] ?? $payout['amount'] ?? 0, 2) ?></p>
                <button onclick="openPayoutModal(<?= htmlspecialchars(json_encode($payout)) ?>)" 
                        class="mt-1 text-sm bg-white text-orange-600 px-3 py-1 rounded-full font-medium hover:bg-orange-50 transition-colors">
                    Process Now
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- All Offers Table -->
<div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
        <h2 class="font-bold text-slate-900">All Escrow Offers</h2>
        <div class="flex items-center gap-2">
            <select id="statusFilter" onchange="filterOffers(this.value)" class="text-sm border-slate-200 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                <option value="">All Statuses</option>
                <option value="sent">Pending</option>
                <option value="payment_pending">POP Uploaded</option>
                <option value="payment_confirmed">Payment Confirmed</option>
                <option value="awaiting_confirmation">Ready for Payout</option>
                <option value="completed">Completed</option>
            </select>
        </div>
    </div>
    
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">
                <tr>
                    <th class="px-6 py-3">Reference</th>
                    <th class="px-6 py-3">Payer</th>
                    <th class="px-6 py-3">Payee</th>
                    <th class="px-6 py-3">Amount</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3">Date</th>
                    <th class="px-6 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100" id="offersTable">
                <?php if (!empty($allOffers)): foreach ($allOffers as $offer): ?>
                <tr class="hover:bg-slate-50 offer-row" data-status="<?= $offer['status'] ?>">
                    <td class="px-6 py-4">
                        <span class="font-mono text-sm font-medium text-blue-600"><?= $offer['offer_reference'] ?? 'N/A' ?></span>
                    </td>
                    <td class="px-6 py-4">
                        <div>
                            <p class="font-medium text-slate-900"><?= htmlspecialchars($offer['payer_name'] ?? 'Unknown') ?></p>
                            <p class="text-xs text-slate-500"><?= $offer['payer_email'] ?? '' ?></p>
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <div>
                            <p class="font-medium text-slate-900"><?= htmlspecialchars($offer['payee_name'] ?? 'Unknown') ?></p>
                            <p class="text-xs text-slate-500"><?= $offer['payee_email'] ?? '' ?></p>
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <span class="font-bold text-slate-900">N$<?= number_format($offer['amount'] ?? 0, 2) ?></span>
                    </td>
                    <td class="px-6 py-4">
                        <?php
                        $statusColors = [
                            'sent' => 'bg-amber-100 text-amber-800',
                            'awaiting_payment' => 'bg-blue-100 text-blue-800',
                            'payment_pending' => 'bg-purple-100 text-purple-800',
                            'payment_confirmed' => 'bg-emerald-100 text-emerald-800',
                            'awaiting_confirmation' => 'bg-orange-100 text-orange-800',
                            'completed' => 'bg-green-100 text-green-800',
                            'rejected' => 'bg-red-100 text-red-800',
                            'cancelled' => 'bg-slate-100 text-slate-800',
                        ];
                        $statusLabels = [
                            'sent' => 'Pending',
                            'awaiting_payment' => 'Awaiting Payment',
                            'payment_pending' => 'POP Uploaded',
                            'payment_confirmed' => 'Funds Held',
                            'awaiting_confirmation' => 'Ready for Payout',
                            'completed' => 'Completed',
                            'rejected' => 'Rejected',
                            'cancelled' => 'Cancelled',
                        ];
                        $color = $statusColors[$offer['status']] ?? 'bg-slate-100 text-slate-800';
                        $label = $statusLabels[$offer['status']] ?? ucfirst($offer['status']);
                        ?>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $color ?>">
                            <?= $label ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-500">
                        <?= isset($offer['created_at']) ? date('M j, Y', strtotime($offer['created_at'])) : 'N/A' ?>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-2">
                            <?php if ($offer['status'] === 'payment_pending' && !empty($offer['pop_url'])): ?>
                            <button onclick="viewPOP('<?= $offer['pop_url'] ?>', <?= $offer['payment_id'] ?? $offer['id'] ?>)" 
                                    class="text-purple-600 hover:text-purple-800 font-medium text-sm">
                                Verify POP
                            </button>
                            <?php elseif ($offer['status'] === 'awaiting_confirmation'): ?>
                            <button onclick="initiatePayout(<?= $offer['id'] ?>)" 
                                    class="text-orange-600 hover:text-orange-800 font-medium text-sm">
                                Process Payout
                            </button>
                            <?php endif; ?>
                            <button onclick="viewOfferDetails(<?= $offer['id'] ?>)" 
                                    class="text-slate-400 hover:text-slate-600">
                                <i data-lucide="eye" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; else: ?>
                <tr>
                    <td colspan="7" class="px-6 py-12 text-center text-slate-500">
                        <i data-lucide="inbox" class="w-12 h-12 mx-auto text-slate-300 mb-3"></i>
                        <p>No escrow offers yet</p>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- POP Verification Modal -->
<div id="popModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-lg font-bold text-slate-900">Verify Payment Proof</h3>
            <button onclick="closeModal('popModal')" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div class="p-6">
            <div class="bg-slate-100 rounded-xl p-2 mb-6">
                <img id="popImage" src="/placeholder.svg" alt="Payment Proof" class="w-full h-auto rounded-lg max-h-96 object-contain">
            </div>
            <div class="flex items-center gap-4">
                <button onclick="verifyPayment(true)" 
                        class="flex-1 bg-emerald-600 text-white font-bold py-3 rounded-xl hover:bg-emerald-700 transition-colors flex items-center justify-center gap-2">
                    <i data-lucide="check" class="w-5 h-5"></i>
                    Approve Payment
                </button>
                <button onclick="showRejectForm()" 
                        class="flex-1 bg-red-600 text-white font-bold py-3 rounded-xl hover:bg-red-700 transition-colors flex items-center justify-center gap-2">
                    <i data-lucide="x" class="w-5 h-5"></i>
                    Reject
                </button>
            </div>
            <div id="rejectForm" class="hidden mt-4">
                <textarea id="rejectionReason" rows="3" placeholder="Enter rejection reason..." 
                          class="w-full rounded-xl border-slate-200 focus:ring-red-500 focus:border-red-500"></textarea>
                <button onclick="verifyPayment(false)" 
                        class="mt-2 w-full bg-red-600 text-white font-bold py-2 rounded-xl hover:bg-red-700 transition-colors">
                    Confirm Rejection
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Payout Processing Modal -->
<div id="payoutModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-lg font-bold text-slate-900">Process Payout</h3>
            <button onclick="closeModal('payoutModal')" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div class="p-6">
            <div class="bg-emerald-50 rounded-xl p-4 mb-6">
                <p class="text-sm text-emerald-600 font-medium">Payout Amount</p>
                <p id="payoutAmount" class="text-3xl font-bold text-emerald-700">N$0.00</p>
                <p id="payoutPayee" class="text-sm text-emerald-600 mt-1">To: </p>
            </div>
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Bank Transaction Reference</label>
                    <input type="text" id="txReference" placeholder="e.g., TXN123456789" 
                           class="w-full rounded-xl border-slate-200 focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Upload Receipt (Optional)</label>
                    <input type="file" id="receiptFile" accept="image/*,.pdf"
                           class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                </div>
            </div>
            
            <button onclick="completePayout()" 
                    class="mt-6 w-full bg-emerald-600 text-white font-bold py-3 rounded-xl hover:bg-emerald-700 transition-colors flex items-center justify-center gap-2">
                <i data-lucide="send" class="w-5 h-5"></i>
                Mark as Paid
            </button>
        </div>
    </div>
</div>

<input type="hidden" id="currentPaymentId" value="">
<input type="hidden" id="currentPayoutId" value="">
<input type="hidden" id="currentOfferId" value="">

<script>
let currentPaymentId = null;
let currentPayoutId = null;
let currentOfferId = null;

function filterOffers(status) {
    const rows = document.querySelectorAll('.offer-row');
    rows.forEach(row => {
        if (!status || row.dataset.status === status) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function viewPOP(url, paymentId) {
    currentPaymentId = paymentId;
    document.getElementById('currentPaymentId').value = paymentId;
    document.getElementById('popImage').src = url;
    document.getElementById('popModal').classList.remove('hidden');
    document.getElementById('rejectForm').classList.add('hidden');
}

function showRejectForm() {
    document.getElementById('rejectForm').classList.remove('hidden');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.add('hidden');
}

function verifyPayment(approved) {
    const paymentId = document.getElementById('currentPaymentId').value;
    const reason = approved ? '' : document.getElementById('rejectionReason').value;
    
    fetch('<?= BASE_PATH ?>/api/admin/escrow/verify-payment.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ payment_id: paymentId, approved: approved, reason: reason })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert(approved ? 'Payment approved successfully!' : 'Payment rejected.');
            location.reload();
        } else {
            alert('Error: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(err => alert('Error processing request'));
    
    closeModal('popModal');
}

function initiatePayout(offerId) {
    currentOfferId = offerId;
    document.getElementById('currentOfferId').value = offerId;
    
    fetch('<?= BASE_PATH ?>/api/admin/escrow/process-payout.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ offer_id: offerId, action: 'request' })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            currentPayoutId = data.payout_id;
            document.getElementById('currentPayoutId').value = data.payout_id;
            document.getElementById('payoutAmount').textContent = 'N$' + parseFloat(data.net_amount || 0).toFixed(2);
            document.getElementById('payoutPayee').textContent = 'To: ' + (data.payee_name || 'Payee');
            document.getElementById('payoutModal').classList.remove('hidden');
        } else {
            alert('Error: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(err => alert('Error processing request'));
}

function openPayoutModal(payout) {
    currentPayoutId = payout.id;
    document.getElementById('currentPayoutId').value = payout.id;
    document.getElementById('payoutAmount').textContent = 'N$' + parseFloat(payout.net_amount || payout.amount || 0).toFixed(2);
    document.getElementById('payoutPayee').textContent = 'To: ' + (payout.payee_name || 'Payee');
    document.getElementById('payoutModal').classList.remove('hidden');
}

function completePayout() {
    const payoutId = document.getElementById('currentPayoutId').value;
    const txReference = document.getElementById('txReference').value;
    
    if (!txReference) {
        alert('Please enter a bank transaction reference');
        return;
    }
    
    fetch('<?= BASE_PATH ?>/api/admin/escrow/complete-payout.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ payout_id: payoutId, transaction_reference: txReference })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('Payout completed successfully!');
            location.reload();
        } else {
            alert('Error: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(err => alert('Error processing payout'));
    
    closeModal('payoutModal');
}

function viewOfferDetails(offerId) {
    window.location.href = '<?= BASE_PATH ?>/api/escrow/get-offer.php?id=' + offerId;
}

// Initialize Lucide icons
document.addEventListener('DOMContentLoaded', function() {
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
});
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/sales.php';
?>
