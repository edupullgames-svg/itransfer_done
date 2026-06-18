<?php
/**
 * Create Escrow Offer Page
 * Allows premium users to create secure escrow offers
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/EscrowService.php';
require_once __DIR__ . '/../../includes/DashboardTheme.php';

requireLogin();

$user = getCurrentUser();
$userId = $user['id'];
$userPlan = PlanHelper::getUserPlan($pdo, $userId);
$isPremium = PlanHelper::isPremium($userPlan);
$isStandard = PlanHelper::isStandardOrHigher($userPlan) && !$isPremium;
$isEscrowEnabled = PlanHelper::hasFeatureAccess($userPlan, 'escrow');

// Redirect non-premium users to upgrade
if (!$isEscrowEnabled) {
    header('Location: ' . BASE_PATH . '/dashboard/subscription?upgrade=premium&reason=escrow');
    exit;
}

$theme = DashboardTheme::getTheme($isPremium, $isStandard);

// Get payee from URL if provided (coming from matches or conversation)
$payeeId = isset($_GET['payee_id']) ? (int)$_GET['payee_id'] : null;
$conversationId = isset($_GET['conversation_id']) ? (int)$_GET['conversation_id'] : null;
$payee = null;

if ($payeeId) {
    $stmt = $pdo->prepare("SELECT id, name, email, profile_picture FROM users WHERE id = ? AND id != ?");
    $stmt->execute([$payeeId, $userId]);
    $payee = $stmt->fetch();
}

$escrowService = new EscrowService($pdo);
$bankDetails = $escrowService->getBankDetails();

require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen <?= $theme['bg'] ?>">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col lg:flex-row gap-8">
            <?php require_once __DIR__ . '/../partials/sidebar.php'; ?>
            
            <div class="flex-1 space-y-6">
                <!-- Page Header -->
                <div class="<?= $theme['card'] ?> rounded-3xl shadow-xl border p-6 lg:p-8 relative overflow-hidden">
                    <?php if ($isPremium): ?>
                    <div class="absolute top-0 right-0 w-64 h-64 bg-amber-500/10 rounded-full blur-3xl -translate-y-1/2 translate-x-1/2"></div>
                    <?php endif; ?>
                    <div class="relative flex items-center gap-4">
                        <a href="<?= BASE_PATH ?>/dashboard/escrow" class="p-2 <?= $theme['hoverBg'] ?> rounded-xl transition">
                            <i data-lucide="arrow-left" class="w-5 h-5 <?= $theme['textMuted'] ?>"></i>
                        </a>
                        <div class="w-14 h-14 bg-gradient-to-br from-amber-400 to-amber-600 rounded-2xl flex items-center justify-center shadow-lg shadow-amber-500/25">
                            <i data-lucide="shield-plus" class="w-7 h-7 text-white"></i>
                        </div>
                        <div>
                            <h1 class="text-2xl lg:text-3xl font-bold <?= $theme['text'] ?>">Create Escrow Offer</h1>
                            <p class="<?= $isPremium ? 'text-amber-400' : $theme['textMuted'] ?>">Set up a secure transfer agreement</p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Create Offer Form -->
                    <div class="lg:col-span-2 <?= $theme['card'] ?> rounded-3xl shadow-xl border p-6 lg:p-8">
                        <form id="create-escrow-form" class="space-y-6">
                            <?php if ($conversationId): ?>
                            <input type="hidden" name="conversation_id" value="<?= $conversationId ?>">
                            <?php endif; ?>

                            <!-- Payee Selection -->
                            <div>
                                <label class="block text-sm font-bold <?= $theme['text'] ?> mb-2">
                                    <i data-lucide="user" class="w-4 h-4 inline mr-1"></i>
                                    Payee (Recipient)
                                </label>
                                <?php if ($payee): ?>
                                <div class="flex items-center gap-4 p-4 <?= $isPremium ? 'bg-white/5 border-white/10' : 'bg-gray-50 border-gray-200' ?> border rounded-xl">
                                    <img src="<?= htmlspecialchars($payee['profile_picture'] ?? BASE_PATH . '/assets/images/avatars/male.webp') ?>" 
                                         alt="<?= htmlspecialchars($payee['name']) ?>" 
                                         class="w-12 h-12 rounded-full object-cover">
                                    <div class="flex-1">
                                        <p class="font-bold <?= $theme['text'] ?>"><?= htmlspecialchars($payee['name']) ?></p>
                                        <p class="text-sm <?= $theme['textMuted'] ?>"><?= htmlspecialchars($payee['email']) ?></p>
                                    </div>
                                    <input type="hidden" name="payee_id" value="<?= $payee['id'] ?>">
                                    <a href="<?= BASE_PATH ?>/dashboard/create-escrow" class="text-sm <?= $isPremium ? 'text-amber-400' : 'text-red-600' ?> hover:underline">Change</a>
                                </div>
                                <?php else: ?>
                                <div class="relative">
                                    <input type="text" id="payee-search" placeholder="Search by name or email..." 
                                           class="w-full px-4 py-3 rounded-xl <?= $theme['input'] ?> border focus:ring-2 outline-none">
                                    <input type="hidden" name="payee_id" id="payee-id" required>
                                    <div id="payee-results" class="absolute z-10 w-full mt-1 <?= $theme['card'] ?> border rounded-xl shadow-xl hidden max-h-60 overflow-y-auto"></div>
                                </div>
                                <p class="mt-2 text-xs <?= $theme['textMuted'] ?>">Search for the user you want to create an escrow agreement with</p>
                                <?php endif; ?>
                            </div>

                            <!-- Amount -->
                            <div>
                                <label class="block text-sm font-bold <?= $theme['text'] ?> mb-2">
                                    <i data-lucide="banknote" class="w-4 h-4 inline mr-1"></i>
                                    Escrow Amount (N$)
                                </label>
                                <div class="relative">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold <?= $theme['textMuted'] ?>">N$</span>
                                    <input type="number" name="amount" min="100" step="0.01" required
                                           class="w-full pl-12 pr-4 py-3 rounded-xl <?= $theme['input'] ?> border focus:ring-2 outline-none"
                                           placeholder="Enter amount">
                                </div>
                                <p class="mt-2 text-xs <?= $theme['textMuted'] ?>">Minimum amount: N$100. This amount will be held in escrow until transfer is verified.</p>
                            </div>

                            <!-- Description/Notes -->
                            <div>
                                <label class="block text-sm font-bold <?= $theme['text'] ?> mb-2">
                                    <i data-lucide="file-text" class="w-4 h-4 inline mr-1"></i>
                                    Description / Terms
                                </label>
                                <textarea name="notes" rows="4" 
                                          class="w-full px-4 py-3 rounded-xl <?= $theme['input'] ?> border focus:ring-2 outline-none resize-none"
                                          placeholder="Describe the transfer agreement, what's being exchanged, any conditions..."></textarea>
                            </div>

                            <!-- Deadline -->
                            <div>
                                <label class="block text-sm font-bold <?= $theme['text'] ?> mb-2">
                                    <i data-lucide="calendar" class="w-4 h-4 inline mr-1"></i>
                                    Payment Deadline (Optional)
                                </label>
                                <input type="datetime-local" name="deadline" 
                                       class="w-full px-4 py-3 rounded-xl <?= $theme['input'] ?> border focus:ring-2 outline-none"
                                       min="<?= date('Y-m-d\TH:i', strtotime('+1 hour')) ?>">
                                <p class="mt-2 text-xs <?= $theme['textMuted'] ?>">Optional: Set a deadline for when payment must be made</p>
                            </div>

                            <!-- Submit Button -->
                            <div class="pt-4 flex gap-4">
                                <a href="<?= BASE_PATH ?>/dashboard/escrow" 
                                   class="flex-1 px-6 py-4 <?= $theme['buttonSecondary'] ?> rounded-xl font-bold text-center transition">
                                    Cancel
                                </a>
                                <button type="submit" id="submit-btn"
                                        class="flex-1 px-6 py-4 bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-white rounded-xl font-bold transition flex items-center justify-center gap-2">
                                    <i data-lucide="shield-check" class="w-5 h-5"></i>
                                    Create Escrow Offer
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Info Sidebar -->
                    <div class="space-y-6">
                        <!-- How It Works -->
                        <div class="<?= $theme['card'] ?> rounded-2xl border p-6">
                            <h3 class="font-bold <?= $theme['text'] ?> mb-4 flex items-center gap-2">
                                <i data-lucide="info" class="w-5 h-5 <?= $isPremium ? 'text-amber-400' : 'text-blue-500' ?>"></i>
                                How Escrow Works
                            </h3>
                            <ol class="space-y-4">
                                <li class="flex gap-3">
                                    <span class="w-6 h-6 bg-gradient-to-br from-amber-400 to-amber-600 text-white rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0">1</span>
                                    <div>
                                        <p class="font-medium <?= $theme['text'] ?> text-sm">Create Offer</p>
                                        <p class="text-xs <?= $theme['textMuted'] ?>">You create an offer with amount and terms</p>
                                    </div>
                                </li>
                                <li class="flex gap-3">
                                    <span class="w-6 h-6 bg-gradient-to-br from-amber-400 to-amber-600 text-white rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0">2</span>
                                    <div>
                                        <p class="font-medium <?= $theme['text'] ?> text-sm">Payee Accepts</p>
                                        <p class="text-xs <?= $theme['textMuted'] ?>">The recipient reviews and accepts the offer</p>
                                    </div>
                                </li>
                                <li class="flex gap-3">
                                    <span class="w-6 h-6 bg-gradient-to-br from-amber-400 to-amber-600 text-white rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0">3</span>
                                    <div>
                                        <p class="font-medium <?= $theme['text'] ?> text-sm">Payment to Escrow</p>
                                        <p class="text-xs <?= $theme['textMuted'] ?>">You pay to our secure escrow account</p>
                                    </div>
                                </li>
                                <li class="flex gap-3">
                                    <span class="w-6 h-6 bg-gradient-to-br from-amber-400 to-amber-600 text-white rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0">4</span>
                                    <div>
                                        <p class="font-medium <?= $theme['text'] ?> text-sm">Transfer Verified</p>
                                        <p class="text-xs <?= $theme['textMuted'] ?>">Admin verifies payment and transfers</p>
                                    </div>
                                </li>
                                <li class="flex gap-3">
                                    <span class="w-6 h-6 bg-gradient-to-br from-green-400 to-green-600 text-white rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0">5</span>
                                    <div>
                                        <p class="font-medium <?= $theme['text'] ?> text-sm">Funds Released</p>
                                        <p class="text-xs <?= $theme['textMuted'] ?>">Payee receives funds after confirmation</p>
                                    </div>
                                </li>
                            </ol>
                        </div>

                        <!-- Platform Bank Details -->
                        <div class="<?= $isPremium ? 'bg-gradient-to-br from-slate-800 to-slate-900 border-amber-500/20' : 'bg-gradient-to-r from-blue-900 to-indigo-900 border-blue-300' ?> rounded-2xl p-6 border">
                            <h3 class="font-bold text-white mb-4 flex items-center gap-2">
                                <i data-lucide="landmark" class="w-5 h-5 text-amber-400"></i>
                                Escrow Account
                            </h3>
                            <div class="space-y-3 text-sm">
                                <div class="flex justify-between">
                                    <span class="text-slate-400">Bank:</span>
                                    <span class="font-medium text-white"><?= htmlspecialchars($bankDetails['bank_name'] ?? 'Bank Windhoek') ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-400">Account:</span>
                                    <span class="font-medium text-white font-mono"><?= htmlspecialchars($bankDetails['account_number'] ?? 'CHK-8045950486') ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-400">Branch:</span>
                                    <span class="font-medium text-white font-mono"><?= htmlspecialchars($bankDetails['branch'] ?? '483-373') ?></span>
                                </div>
                            </div>
                            <p class="mt-4 text-xs text-amber-400 flex items-center gap-1">
                                <i data-lucide="info" class="w-3 h-3"></i>
                                Use offer reference as payment reference
                            </p>
                        </div>

                        <!-- Protection Info -->
                        <div class="<?= $theme['card'] ?> rounded-2xl border p-6">
                            <h3 class="font-bold <?= $theme['text'] ?> mb-3 flex items-center gap-2">
                                <i data-lucide="shield" class="w-5 h-5 text-green-500"></i>
                                Your Protection
                            </h3>
                            <ul class="space-y-2 text-sm <?= $theme['textMuted'] ?>">
                                <li class="flex items-center gap-2">
                                    <i data-lucide="check" class="w-4 h-4 text-green-500"></i>
                                    Funds held securely until verified
                                </li>
                                <li class="flex items-center gap-2">
                                    <i data-lucide="check" class="w-4 h-4 text-green-500"></i>
                                    Dispute resolution available
                                </li>
                                <li class="flex items-center gap-2">
                                    <i data-lucide="check" class="w-4 h-4 text-green-500"></i>
                                    Full transaction audit trail
                                </li>
                                <li class="flex items-center gap-2">
                                    <i data-lucide="check" class="w-4 h-4 text-green-500"></i>
                                    Refund if terms not met
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';
let searchTimeout = null;

document.addEventListener('DOMContentLoaded', () => {
    lucide.createIcons();
    
    const payeeSearch = document.getElementById('payee-search');
    const payeeResults = document.getElementById('payee-results');
    const payeeIdInput = document.getElementById('payee-id');
    
    if (payeeSearch) {
        payeeSearch.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const query = this.value.trim();
            
            if (query.length < 2) {
                payeeResults.classList.add('hidden');
                return;
            }
            
            searchTimeout = setTimeout(async () => {
                try {
                    const response = await fetch(`${BASE_PATH}/api/users/search.php?q=${encodeURIComponent(query)}`);
                    const data = await response.json();
                    
                    if (data.success && data.users.length > 0) {
                        payeeResults.innerHTML = data.users.map(user => `
                            <div class="p-3 hover:bg-gray-100 dark:hover:bg-white/5 cursor-pointer flex items-center gap-3 border-b last:border-0" 
                                 data-id="${user.id}" data-name="${user.name}">
                                <img src="${user.profile_picture || '<?= BASE_PATH ?>/assets/images/avatars/male.webp'}" 
                                     alt="${user.name}" class="w-10 h-10 rounded-full object-cover">
                                <div>
                                    <p class="font-medium text-gray-900 dark:text-white">${user.name}</p>
                                    <p class="text-sm text-gray-500">${user.email}</p>
                                </div>
                            </div>
                        `).join('');
                        
                        payeeResults.classList.remove('hidden');
                        
                        // Add click handlers
                        payeeResults.querySelectorAll('[data-id]').forEach(el => {
                            el.addEventListener('click', function() {
                                payeeIdInput.value = this.dataset.id;
                                payeeSearch.value = this.dataset.name;
                                payeeResults.classList.add('hidden');
                            });
                        });
                    } else {
                        payeeResults.innerHTML = '<p class="p-4 text-center text-gray-500">No users found</p>';
                        payeeResults.classList.remove('hidden');
                    }
                } catch (error) {
                    console.error('Search error:', error);
                }
            }, 300);
        });
        
        // Close results on outside click
        document.addEventListener('click', function(e) {
            if (!payeeSearch.contains(e.target) && !payeeResults.contains(e.target)) {
                payeeResults.classList.add('hidden');
            }
        });
    }
});

document.getElementById('create-escrow-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const submitBtn = document.getElementById('submit-btn');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i data-lucide="loader-2" class="w-5 h-5 animate-spin"></i> Creating...';
    lucide.createIcons();
    
    try {
        const formData = new FormData(this);
        const data = Object.fromEntries(formData.entries());
        
        const response = await fetch(`${BASE_PATH}/api/escrow/create-offer.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('Escrow offer created successfully!');
            window.location.href = `${BASE_PATH}/dashboard/escrow-detail?id=${result.offer_id}`;
        } else {
            alert(result.message || 'Failed to create escrow offer');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
            lucide.createIcons();
        }
    } catch (error) {
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        lucide.createIcons();
    }
});
</script>

<?php require_once __DIR__ . '/../partials/mobile-nav.php'; ?>
