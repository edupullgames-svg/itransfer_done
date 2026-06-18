<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/ErrorHandler.php';

requireLogin();

$user = getCurrentUser();

if (!in_array($user['role'], ['admin', 'super_admin'])) {
    header('Location: ' . BASE_PATH . '/dashboard');
    exit;
}

$stats = [
    'pending_offers' => 0,
    'funds_on_hold' => 0,
    'pops_pending' => 0,
    'awaiting_confirmation' => 0,
    'payouts_pending' => 0,
    'disputes' => 0,
    'total_completed' => 0
];

try {
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM escrow_offers WHERE status IN ('sent', 'accepted', 'awaiting_payment')");
    $stats['pending_offers'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total FROM escrow_offers WHERE status IN ('payment_confirmed', 'payment_verified', 'documents_pending')");
    $stats['funds_on_hold'] = $stmt->fetch()['total'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM escrow_offers WHERE status IN ('payment_uploaded', 'payment_pending') AND pop_url IS NOT NULL");
    $stats['pops_pending'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM escrow_offers WHERE status IN ('payment_confirmed', 'documents_submitted')");
    $stats['awaiting_confirmation'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM escrow_offers WHERE status IN ('transfer_verified', 'payment_confirmed')");
    $stats['payouts_pending'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM escrow_offers WHERE status = 'disputed'");
    $stats['disputes'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM escrow_offers WHERE status = 'completed'");
    $stats['total_completed'] = $stmt->fetch()['cnt'] ?? 0;
} catch (Exception $e) {
    error_log("Escrow stats error: " . $e->getMessage());
}

$offers = [];
try {
    $stmt = $pdo->query("
        SELECT 
            e.*,
            payer.name as payer_name,
            payer.email as payer_email,
            payee.name as payee_name,
            payee.email as payee_email
        FROM escrow_offers e
        LEFT JOIN users payer ON e.payer_id = payer.id
        LEFT JOIN users payee ON e.payee_id = payee.id
        ORDER BY e.created_at DESC
        LIMIT 100
    ");
    $offers = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Escrow offers error: " . $e->getMessage());
}

$pageTitle = 'Transfer Escrow';

ob_start();
?>

<div class="min-h-screen bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Breadcrumb -->
        <nav class="mb-6">
            <a href="<?= BASE_PATH ?>/admin/dashboard.php" class="text-gray-500 hover:text-blue-600 text-sm font-medium flex items-center gap-1 mb-2">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Back to Dashboard
            </a>
        </nav>
        
        <!-- Header -->
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-3xl font-black text-gray-900">Transfer Escrow Management</h1>
                <p class="text-gray-500 mt-1">Secure transfer verification and fund management</p>
            </div>
        </div>
        
        <!-- KPI Stats -->
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-4 mb-8">
            <div class="bg-white rounded-2xl p-4 shadow-sm border border-gray-100">
                <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">Pending Offers</p>
                <p class="text-2xl font-bold text-gray-900"><?= $stats['pending_offers'] ?></p>
            </div>
            <div class="bg-gradient-to-br from-amber-50 to-yellow-50 rounded-2xl p-4 shadow-sm border border-amber-200">
                <p class="text-xs text-amber-700 uppercase tracking-wider mb-1">Funds on Hold</p>
                <p class="text-2xl font-bold text-amber-900">N$ <?= number_format($stats['funds_on_hold']) ?></p>
            </div>
            <div class="bg-white rounded-2xl p-4 shadow-sm border border-gray-100">
                <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">POPs Pending</p>
                <p class="text-2xl font-bold text-orange-600"><?= $stats['pops_pending'] ?></p>
            </div>
            <div class="bg-white rounded-2xl p-4 shadow-sm border border-gray-100">
                <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">Awaiting Confirm</p>
                <p class="text-2xl font-bold text-purple-600"><?= $stats['awaiting_confirmation'] ?></p>
            </div>
            <div class="bg-white rounded-2xl p-4 shadow-sm border border-gray-100">
                <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">Payouts Due</p>
                <p class="text-2xl font-bold text-blue-600"><?= $stats['payouts_pending'] ?></p>
            </div>
            <div class="bg-white rounded-2xl p-4 shadow-sm border border-gray-100">
                <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">Disputes</p>
                <p class="text-2xl font-bold text-red-600"><?= $stats['disputes'] ?></p>
            </div>
            <div class="bg-gradient-to-br from-green-50 to-emerald-50 rounded-2xl p-4 shadow-sm border border-green-200">
                <p class="text-xs text-green-700 uppercase tracking-wider mb-1">Completed</p>
                <p class="text-2xl font-bold text-green-900"><?= $stats['total_completed'] ?></p>
            </div>
        </div>
        
        <!-- Filter Tabs -->
        <div class="flex items-center gap-2 mb-6 overflow-x-auto pb-2">
            <button onclick="filterOffers('all')" class="offer-filter active px-4 py-2 rounded-full text-sm font-bold bg-gray-900 text-white" data-filter="all">All</button>
            <button onclick="filterOffers('payment_uploaded')" class="offer-filter px-4 py-2 rounded-full text-sm font-bold bg-white text-gray-600 border border-gray-200" data-filter="payment_uploaded">Verify POPs</button>
            <button onclick="filterOffers('payment_confirmed')" class="offer-filter px-4 py-2 rounded-full text-sm font-bold bg-white text-gray-600 border border-gray-200" data-filter="payment_confirmed">Verified</button>
            <button onclick="filterOffers('completed')" class="offer-filter px-4 py-2 rounded-full text-sm font-bold bg-white text-gray-600 border border-gray-200" data-filter="completed">Completed</button>
        </div>
        
        <!-- Toast Container -->
        <div id="toast-container" class="fixed top-6 right-6 z-[9999] space-y-3 max-w-md"></div>
        
        <!-- Offers Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="text-left px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Reference</th>
                        <th class="text-left px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Payer</th>
                        <th class="text-left px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Payee</th>
                        <th class="text-left px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Amount</th>
                        <th class="text-left px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="text-left px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Created</th>
                        <th class="text-right px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100" id="offers-tbody">
                    <?php if (empty($offers)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-500">No escrow offers found</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($offers as $offer): ?>
                    <tr class="hover:bg-gray-50 offer-row" data-status="<?= $offer['status'] ?>">
                        <td class="px-6 py-4">
                            <span class="font-mono text-sm font-bold text-gray-900"><?= htmlspecialchars($offer['offer_reference'] ?? 'N/A') ?></span>
                        </td>
                        <td class="px-6 py-4">
                            <div>
                                <p class="font-medium text-gray-900"><?= htmlspecialchars($offer['payer_name'] ?? 'Unknown') ?></p>
                                <p class="text-sm text-gray-500"><?= htmlspecialchars($offer['payer_email'] ?? '') ?></p>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div>
                                <p class="font-medium text-gray-900"><?= htmlspecialchars($offer['payee_name'] ?? 'Unknown') ?></p>
                                <p class="text-sm text-gray-500"><?= htmlspecialchars($offer['payee_email'] ?? '') ?></p>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="font-bold text-gray-900">N$ <?= number_format($offer['amount'] ?? 0, 2) ?></span>
                        </td>
                        <td class="px-6 py-4">
                            <?php 
                            $statusColors = [
                                'sent' => 'bg-yellow-100 text-yellow-700',
                                'accepted' => 'bg-blue-100 text-blue-700',
                                'awaiting_payment' => 'bg-orange-100 text-orange-700',
                                'payment_uploaded' => 'bg-purple-100 text-purple-700',
                                'payment_pending' => 'bg-purple-100 text-purple-700',
                                'payment_verified' => 'bg-cyan-100 text-cyan-700',
                                'payment_confirmed' => 'bg-cyan-100 text-cyan-700',
                                'awaiting_confirmation' => 'bg-pink-100 text-pink-700',
                                'completed' => 'bg-green-100 text-green-700',
                                'cancelled' => 'bg-gray-100 text-gray-700',
                                'rejected' => 'bg-red-100 text-red-700',
                            ];
                            $statusClass = $statusColors[$offer['status']] ?? 'bg-gray-100 text-gray-700';
                            ?>
                            <span class="inline-flex items-center gap-1 text-xs font-medium <?= $statusClass ?> px-2 py-1 rounded-full">
                                <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                <?= ucwords(str_replace('_', ' ', $offer['status'])) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500">
                            <?= isset($offer['created_at']) ? date('M j, Y', strtotime($offer['created_at'])) : 'N/A' ?>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <?php if (!empty($offer['pop_url'])): ?>
                                <a href="<?= htmlspecialchars($offer['pop_url']) ?>" target="_blank" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition" title="View POP">
                                    <i data-lucide="file-text" class="w-4 h-4"></i>
                                </a>
                                <?php endif; ?>
                                
                                <!-- Fixed status checking for correct database values -->
                                <?php if (in_array($offer['status'], ['payment_uploaded', 'payment_pending', 'awaiting_payment']) && !empty($offer['pop_url'])): ?>
                                <button onclick="verifyPayment(<?= $offer['id'] ?>, true)" class="px-3 py-1.5 bg-green-100 text-green-700 rounded-lg text-sm font-medium hover:bg-green-200 transition">Verify</button>
                                <button onclick="verifyPayment(<?= $offer['id'] ?>, false)" class="px-3 py-1.5 bg-red-100 text-red-700 rounded-lg text-sm font-medium hover:bg-red-200 transition">Reject</button>
                                <?php endif; ?>
                                
                                <?php if (in_array($offer['status'], ['payment_confirmed', 'payment_verified', 'transfer_verified', 'documents_submitted'])): ?>
                                <button onclick="processPayout(<?= $offer['id'] ?>)" class="px-3 py-1.5 bg-amber-100 text-amber-700 rounded-lg text-sm font-medium hover:bg-amber-200 transition">Process Payout</button>
                                <?php endif; ?>
                                
                                <button onclick="viewOfferDetails(<?= $offer['id'] ?>)" class="p-2 text-gray-600 hover:bg-gray-100 rounded-lg transition" title="View Details">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';

function filterOffers(status) {
    const rows = document.querySelectorAll('.offer-row');
    const buttons = document.querySelectorAll('.offer-filter');
    
    buttons.forEach(btn => {
        btn.classList.remove('active', 'bg-gray-900', 'text-white');
        btn.classList.add('bg-white', 'text-gray-600', 'border', 'border-gray-200');
    });
    
    const activeBtn = document.querySelector(`[data-filter="${status}"]`);
    if (activeBtn) {
        activeBtn.classList.remove('bg-white', 'text-gray-600', 'border', 'border-gray-200');
        activeBtn.classList.add('active', 'bg-gray-900', 'text-white');
    }
    
    rows.forEach(row => {
        if (status === 'all' || row.dataset.status === status || row.dataset.status.includes(status)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function showToast(type, title, message) {
    const container = document.getElementById('toast-container');
    const colors = {
        success: 'bg-green-500',
        error: 'bg-red-500',
        info: 'bg-blue-500'
    };
    
    const toast = document.createElement('div');
    toast.className = `${colors[type] || colors.info} text-white px-6 py-4 rounded-xl shadow-2xl flex items-start gap-3 animate-slide-in`;
    toast.innerHTML = `
        <i data-lucide="${type === 'success' ? 'check-circle' : type === 'error' ? 'alert-circle' : 'info'}" class="w-5 h-5 mt-0.5"></i>
        <div class="flex-1">
            <p class="font-bold">${title}</p>
            <p class="text-sm opacity-90">${message}</p>
        </div>
        <button onclick="this.parentElement.remove()" class="hover:bg-white/20 p-1 rounded">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
    `;
    
    container.appendChild(toast);
    if (typeof lucide !== 'undefined') lucide.createIcons();
    setTimeout(() => toast.remove(), 5000);
}

async function verifyPayment(offerId, approved) {
    const action = approved ? 'approve' : 'reject';
    const reason = approved ? '' : prompt('Reason for rejection:');
    
    if (!approved && reason === null) return;
    if (!approved && !reason.trim()) {
        showToast('error', 'Error', 'Please provide a rejection reason');
        return;
    }
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/escrow/verify-payment.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ offer_id: offerId, action, reason })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('success', approved ? 'Payment Verified!' : 'Payment Rejected', data.message);
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast('error', 'Error', data.message || 'Action failed');
        }
    } catch (error) {
        console.error('[v0] Error:', error);
        showToast('error', 'Error', 'An error occurred. Please try again.');
    }
}

async function processPayout(offerId) {
    const reference = prompt('Enter bank transaction reference:');
    if (!reference) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/escrow/process-payout.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ offer_id: offerId, transaction_reference: reference })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('success', 'Payout Processed!', 'The payout has been completed successfully.');
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast('error', 'Error', data.message || 'Payout failed');
        }
    } catch (error) {
        console.error('[v0] Error:', error);
        showToast('error', 'Error', 'An error occurred');
    }
}

function viewOfferDetails(offerId) {
    window.open(`${BASE_PATH}/api/escrow/get-offer.php?id=${offerId}`, '_blank');
}

if (typeof lucide !== 'undefined') {
    lucide.createIcons();
}
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_new.php';
?>
