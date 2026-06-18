<?php
/**
 * Payment Confirmation Page
 * Shown after user submits payment proof
 * Enhanced with real-time status polling and better UX
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

requireLogin();

$user = getCurrentUser();
$paymentId = $_GET['payment_id'] ?? null;

// Get payment details if available
$payment = null;
if ($paymentId) {
    $stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ? AND user_id = ?");
    $stmt->execute([$paymentId, $user['id']]);
    $payment = $stmt->fetch();
}

require_once __DIR__ . '/../../partials/header.php';
?>

<div class="min-h-screen bg-gradient-to-b from-gray-50 to-gray-100 py-12">
    <div class="max-w-lg mx-auto px-4">
        <div class="bg-white rounded-3xl shadow-2xl border border-gray-100 overflow-hidden">
            <!-- Success Animation Header -->
            <div class="bg-gradient-to-r from-green-500 to-emerald-600 p-10 relative overflow-hidden">
                <!-- Animated circles -->
                <div class="absolute top-0 left-0 w-40 h-40 bg-white/10 rounded-full -ml-20 -mt-20 animate-pulse"></div>
                <div class="absolute bottom-0 right-0 w-32 h-32 bg-white/10 rounded-full -mr-10 -mb-10"></div>
                
                <div class="relative z-10 text-center">
                    <div class="w-24 h-24 bg-white/20 rounded-full flex items-center justify-center mx-auto mb-6 animate-bounce">
                        <i data-lucide="check-circle" class="w-14 h-14 text-white"></i>
                    </div>
                    <h1 class="text-3xl font-bold text-white mb-2">Payment Received!</h1>
                    <p class="text-green-100 text-lg">Your proof of payment has been submitted successfully</p>
                </div>
            </div>
            
            <!-- Content -->
            <div class="p-8">
                <!-- Status Card with Live Polling -->
                <div id="status-card" class="bg-gradient-to-r from-amber-50 to-yellow-50 border-2 border-amber-200 rounded-2xl p-6 mb-6">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-amber-100 rounded-full flex items-center justify-center">
                            <i data-lucide="clock" class="w-6 h-6 text-amber-600 animate-pulse" id="status-icon"></i>
                        </div>
                        <div class="flex-1">
                            <h3 class="font-bold text-amber-900" id="status-title">Pending Verification</h3>
                            <p class="text-sm text-amber-700" id="status-message">Our admin team is reviewing your payment...</p>
                        </div>
                    </div>
                    
                    <!-- Progress indicator -->
                    <div class="mt-4 bg-amber-100 rounded-full h-2 overflow-hidden">
                        <div id="progress-bar" class="h-full bg-amber-500 rounded-full transition-all duration-1000" style="width: 33%"></div>
                    </div>
                    <p class="text-xs text-amber-600 mt-2 text-center" id="progress-text">Step 1 of 3: Payment submitted</p>
                </div>
                
                <!-- What happens next -->
                <div class="bg-blue-50 border border-blue-100 rounded-2xl p-5 mb-6">
                    <h4 class="font-bold text-blue-900 mb-3 flex items-center gap-2">
                        <i data-lucide="info" class="w-5 h-5"></i>
                        What happens next?
                    </h4>
                    <ul class="space-y-3 text-sm text-blue-800">
                        <li class="flex items-start gap-3">
                            <span class="w-6 h-6 bg-blue-200 rounded-full flex items-center justify-center text-xs font-bold text-blue-700 shrink-0">1</span>
                            <span>Admin reviews your payment proof (usually within 24 hours)</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="w-6 h-6 bg-blue-200 rounded-full flex items-center justify-center text-xs font-bold text-blue-700 shrink-0">2</span>
                            <span>Your subscription is activated <strong>instantly</strong> upon approval</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="w-6 h-6 bg-blue-200 rounded-full flex items-center justify-center text-xs font-bold text-blue-700 shrink-0">3</span>
                            <span>You receive an <strong>email notification</strong> confirming your upgrade</span>
                        </li>
                    </ul>
                </div>
                
                <?php if ($payment): ?>
                <div class="bg-gray-50 border border-gray-200 rounded-2xl p-5 mb-6">
                    <h3 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i data-lucide="receipt" class="w-5 h-5 text-gray-600"></i>
                        Payment Details
                    </h3>
                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between items-center py-2 border-b border-gray-100">
                            <span class="text-gray-500">Reference</span>
                            <span class="font-mono font-bold text-gray-900 bg-gray-100 px-2 py-1 rounded"><?= htmlspecialchars($payment['reference'] ?? 'N/A') ?></span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-100">
                            <span class="text-gray-500">Plan</span>
                            <span class="font-bold text-gray-900 capitalize flex items-center gap-2">
                                <?php if (($payment['plan_type'] ?? '') === 'premium'): ?>
                                <i data-lucide="crown" class="w-4 h-4 text-amber-500"></i>
                                <?php endif; ?>
                                <?= htmlspecialchars($payment['plan_type'] ?? 'N/A') ?>
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-100">
                            <span class="text-gray-500">Amount</span>
                            <span class="font-bold text-2xl text-green-600">N$<?= number_format($payment['amount'] ?? 0) ?></span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-100">
                            <span class="text-gray-500">Method</span>
                            <span class="text-gray-900 capitalize"><?= htmlspecialchars($payment['payment_method'] ?? 'Bank Transfer') ?></span>
                        </div>
                        <div class="flex justify-between items-center py-2">
                            <span class="text-gray-500">Status</span>
                            <span id="payment-status-badge" class="px-3 py-1 bg-yellow-100 text-yellow-700 text-xs font-bold rounded-full flex items-center gap-1">
                                <i data-lucide="loader-2" class="w-3 h-3 animate-spin"></i>
                                Pending Verification
                            </span>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Proof of Payment Preview -->
                <?php if ($payment && !empty($payment['pop_url'])): ?>
                <div class="mb-6">
                    <button onclick="toggleProofPreview()" class="w-full py-3 border border-gray-200 text-gray-700 font-medium rounded-xl hover:bg-gray-50 transition flex items-center justify-center gap-2">
                        <i data-lucide="file-image" class="w-5 h-5"></i>
                        View Uploaded Proof
                    </button>
                    <div id="proof-preview" class="hidden mt-4 p-4 bg-gray-50 rounded-xl">
                        <img src="<?= BASE_PATH . htmlspecialchars($payment['pop_url']) ?>" alt="Payment Proof" class="max-w-full rounded-lg border shadow-sm mx-auto" onerror="this.parentElement.innerHTML='<p class=\'text-gray-500 text-sm text-center\'>Unable to load image</p>'">
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Action Buttons -->
                <div class="space-y-3">
                    <a href="<?= BASE_PATH ?>/dashboard/payments" class="block w-full py-3.5 border-2 border-gray-200 text-gray-700 font-bold rounded-xl hover:bg-gray-50 hover:border-gray-300 transition text-center flex items-center justify-center gap-2">
                        <i data-lucide="list" class="w-5 h-5"></i>
                        View All Payments
                    </a>
                    <a href="<?= BASE_PATH ?>/dashboard" class="block w-full py-3.5 bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-bold rounded-xl hover:from-blue-700 hover:to-indigo-700 transition text-center flex items-center justify-center gap-2 shadow-lg shadow-blue-600/20">
                        <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                        Back to Dashboard
                    </a>
                </div>
                
                <!-- Help Section -->
                <div class="mt-8 pt-6 border-t border-gray-100 text-center">
                    <p class="text-sm text-gray-500 mb-2">Need help or have questions?</p>
                    <div class="flex items-center justify-center gap-4">
                        <a href="mailto:info@itransfernamibia.com" class="text-blue-600 hover:text-blue-700 text-sm font-medium flex items-center gap-1">
                            <i data-lucide="mail" class="w-4 h-4"></i>
                            Email Support
                        </a>
                        <span class="text-gray-300">|</span>
                        <a href="https://wa.me/264811511511" target="_blank" class="text-green-600 hover:text-green-700 text-sm font-medium flex items-center gap-1">
                            <i data-lucide="message-circle" class="w-4 h-4"></i>
                            WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';
const paymentId = <?= $paymentId ? (int)$paymentId : 'null' ?>;
let pollInterval = null;

function pollPaymentStatus() {
    if (!paymentId) return;
    
    fetch(`${BASE_PATH}/api/subscription/status.php?payment_id=${paymentId}`)
        .then(r => r.json())
        .then(data => {
            if (data.success && data.status) {
                updateStatusUI(data.status, data.plan);
            }
        })
        .catch(e => console.log('Status check failed:', e));
}

function updateStatusUI(status, plan) {
    const statusCard = document.getElementById('status-card');
    const statusIcon = document.getElementById('status-icon');
    const statusTitle = document.getElementById('status-title');
    const statusMessage = document.getElementById('status-message');
    const progressBar = document.getElementById('progress-bar');
    const progressText = document.getElementById('progress-text');
    const statusBadge = document.getElementById('payment-status-badge');
    
    if (status === 'approved') {
        // Stop polling
        if (pollInterval) clearInterval(pollInterval);
        
        // Update card to success state
        statusCard.className = 'bg-gradient-to-r from-green-50 to-emerald-50 border-2 border-green-200 rounded-2xl p-6 mb-6';
        statusIcon.className = 'w-6 h-6 text-green-600';
        statusIcon.setAttribute('data-lucide', 'check-circle');
        statusTitle.textContent = 'Payment Approved!';
        statusTitle.className = 'font-bold text-green-900';
        statusMessage.textContent = 'Your ' + (plan || 'subscription') + ' plan is now active!';
        statusMessage.className = 'text-sm text-green-700';
        progressBar.style.width = '100%';
        progressBar.className = 'h-full bg-green-500 rounded-full transition-all duration-1000';
        progressText.textContent = 'Completed! Your subscription is active';
        progressText.className = 'text-xs text-green-600 mt-2 text-center';
        
        if (statusBadge) {
            statusBadge.className = 'px-3 py-1 bg-green-100 text-green-700 text-xs font-bold rounded-full flex items-center gap-1';
            statusBadge.innerHTML = '<i data-lucide="check" class="w-3 h-3"></i> Approved';
        }
        
        lucide.createIcons();
        
        // Show celebration
        showCelebration();
        
    } else if (status === 'rejected') {
        if (pollInterval) clearInterval(pollInterval);
        
        statusCard.className = 'bg-gradient-to-r from-red-50 to-rose-50 border-2 border-red-200 rounded-2xl p-6 mb-6';
        statusIcon.className = 'w-6 h-6 text-red-600';
        statusIcon.setAttribute('data-lucide', 'x-circle');
        statusTitle.textContent = 'Verification Failed';
        statusTitle.className = 'font-bold text-red-900';
        statusMessage.textContent = 'Please re-upload your proof of payment or contact support.';
        statusMessage.className = 'text-sm text-red-700';
        
        if (statusBadge) {
            statusBadge.className = 'px-3 py-1 bg-red-100 text-red-700 text-xs font-bold rounded-full';
            statusBadge.innerHTML = 'Rejected';
        }
        
        lucide.createIcons();
    }
}

function showCelebration() {
    // Create celebration overlay
    const celebration = document.createElement('div');
    celebration.className = 'fixed inset-0 bg-black/50 z-50 flex items-center justify-center';
    celebration.innerHTML = `
        <div class="bg-white rounded-3xl p-10 text-center max-w-md mx-4 animate-bounce-in">
            <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-6">
                <i data-lucide="party-popper" class="w-10 h-10 text-green-600"></i>
            </div>
            <h2 class="text-2xl font-bold text-gray-900 mb-2">Congratulations!</h2>
            <p class="text-gray-600 mb-6">Your subscription is now active. Enjoy your premium features!</p>
            <button onclick="this.closest('.fixed').remove(); window.location.href='${BASE_PATH}/dashboard'" class="w-full py-3 bg-gradient-to-r from-green-500 to-emerald-600 text-white font-bold rounded-xl hover:from-green-600 hover:to-emerald-700 transition">
                Go to Dashboard
            </button>
        </div>
    `;
    document.body.appendChild(celebration);
    lucide.createIcons();
}

function toggleProofPreview() {
    const preview = document.getElementById('proof-preview');
    preview.classList.toggle('hidden');
}

// Start polling
document.addEventListener('DOMContentLoaded', function() {
    lucide.createIcons();
    
    // Poll every 10 seconds
    if (paymentId) {
        pollPaymentStatus();
        pollInterval = setInterval(pollPaymentStatus, 10000);
    }
});
</script>

<style>
@keyframes bounce-in {
    0% { transform: scale(0.3); opacity: 0; }
    50% { transform: scale(1.05); }
    70% { transform: scale(0.9); }
    100% { transform: scale(1); opacity: 1; }
}
.animate-bounce-in {
    animation: bounce-in 0.6s ease-out;
}
</style>

<?php require_once __DIR__ . '/../../partials/footer.php'; ?>
