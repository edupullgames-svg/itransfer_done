<?php
/**
 * Premium Escrow Dashboard
 * Secure transfer management for premium users
 * Updated with Sent/Received tabs for better UX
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

$escrowService = new EscrowService($pdo);

$sentOffers = $escrowService->getSentOffers($userId);
$receivedOffers = $escrowService->getReceivedOffers($userId);
$pendingOffers = $escrowService->getPendingActionOffers($userId);
$allOffers = $escrowService->getOffersByUser($userId);

$stats = $escrowService->getEscrowStats();
$bankDetails = $escrowService->getBankDetails();
$userBankDetails = $escrowService->getUserBankDetails($userId);

// Count offers requiring action
$needsActionCount = count(array_filter($pendingOffers, fn($o) => !empty($o['required_action'])));
$receivedPendingCount = count(array_filter($receivedOffers, fn($o) => $o['status'] === 'sent'));

require_once __DIR__ . '/../partials/header.php';
require_once __DIR__ . '/../partials/mobile-nav.php'; // Added mobile navigation
?>

<div class="min-h-screen <?= $theme['bg'] ?>">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-24 lg:pb-8">
        <div class="flex flex-col lg:flex-row gap-8">
            <?php require_once __DIR__ . '/../partials/sidebar.php'; ?>
            
            <div class="flex-1 space-y-6">
                <!-- Page Header -->
                <div class="<?= $theme['card'] ?> rounded-3xl shadow-xl border p-6 lg:p-8 relative overflow-hidden">
                    <?php if ($isPremium): ?>
                    <div class="absolute top-0 right-0 w-64 h-64 bg-amber-500/10 rounded-full blur-3xl -translate-y-1/2 translate-x-1/2"></div>
                    <?php endif; ?>
                    <div class="relative flex flex-col lg:flex-row lg:items-center gap-6">
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 bg-gradient-to-br from-amber-400 to-amber-600 rounded-2xl flex items-center justify-center shadow-lg shadow-amber-500/25">
                                <i data-lucide="shield-check" class="w-7 h-7 text-white"></i>
                            </div>
                            <div>
                                <h1 class="text-2xl lg:text-3xl font-bold <?= $theme['text'] ?>">Secure Escrow</h1>
                                <p class="<?= $isPremium ? 'text-amber-400' : $theme['textMuted'] ?>">Premium Transfer Protection</p>
                            </div>
                        </div>
                        <div class="lg:ml-auto flex flex-wrap gap-3">
                            <button onclick="openBankDetailsModal()" class="px-4 py-2 <?= $isPremium ? 'bg-white/10 hover:bg-white/20 border-white/20 text-white' : 'bg-gray-100 hover:bg-gray-200 border-gray-200 text-gray-700' ?> border rounded-xl text-sm font-medium transition flex items-center gap-2">
                                <i data-lucide="building-2" class="w-4 h-4"></i>
                                My Bank Details
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Action Required Banner -->
                <?php if ($needsActionCount > 0): ?>
                <div class="<?= $isPremium ? 'bg-gradient-to-r from-amber-500/20 to-orange-500/20 border-amber-500/30' : 'bg-gradient-to-r from-blue-50 to-indigo-50 border-blue-200' ?> rounded-2xl p-4 border flex items-center gap-4">
                    <div class="w-12 h-12 <?= $isPremium ? 'bg-amber-500/30' : 'bg-blue-100' ?> rounded-xl flex items-center justify-center flex-shrink-0">
                        <i data-lucide="alert-circle" class="w-6 h-6 <?= $isPremium ? 'text-amber-400' : 'text-blue-600' ?>"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-bold <?= $theme['text'] ?>"><?= $needsActionCount ?> Offer<?= $needsActionCount > 1 ? 's' : '' ?> Require Your Action</p>
                        <p class="text-sm <?= $theme['textMuted'] ?>">Please review and respond to pending offers</p>
                    </div>
                    <a href="#pending-tab" onclick="switchTab('pending')" class="px-4 py-2 <?= $theme['buttonBg'] ?> <?= $theme['buttonText'] ?> rounded-xl font-medium text-sm transition flex items-center gap-2">
                        View Now
                    </a>
                </div>
                <?php endif; ?>
                
                <!-- Stats Cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="<?= $theme['statCard'] ?> rounded-2xl p-5 border">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-10 h-10 <?= $isPremium ? 'bg-blue-500/20' : 'bg-blue-100' ?> rounded-xl flex items-center justify-center">
                                <i data-lucide="send" class="w-5 h-5 <?= $isPremium ? 'text-blue-400' : 'text-blue-600' ?>"></i>
                            </div>
                        </div>
                        <p class="text-2xl font-bold <?= $theme['text'] ?>"><?= count($sentOffers) ?></p>
                        <p class="text-sm <?= $theme['textMuted'] ?>">Sent Offers</p>
                    </div>
                    <div class="<?= $theme['statCard'] ?> rounded-2xl p-5 border relative">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-10 h-10 <?= $isPremium ? 'bg-green-500/20' : 'bg-green-100' ?> rounded-xl flex items-center justify-center">
                                <i data-lucide="inbox" class="w-5 h-5 <?= $isPremium ? 'text-green-400' : 'text-green-600' ?>"></i>
                            </div>
                        </div>
                        <p class="text-2xl font-bold <?= $theme['text'] ?>"><?= count($receivedOffers) ?></p>
                        <p class="text-sm <?= $theme['textMuted'] ?>">Received Offers</p>
                        <?php if ($receivedPendingCount > 0): ?>
                        <span class="absolute top-3 right-3 w-6 h-6 bg-red-500 text-white text-xs font-bold rounded-full flex items-center justify-center"><?= $receivedPendingCount ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="<?= $theme['statCard'] ?> rounded-2xl p-5 border">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-10 h-10 <?= $isPremium ? 'bg-emerald-500/20' : 'bg-emerald-100' ?> rounded-xl flex items-center justify-center">
                                <i data-lucide="check-circle" class="w-5 h-5 <?= $isPremium ? 'text-emerald-400' : 'text-emerald-600' ?>"></i>
                            </div>
                        </div>
                        <p class="text-2xl font-bold <?= $theme['text'] ?>"><?= count(array_filter($allOffers, fn($o) => $o['status'] === 'completed')) ?></p>
                        <p class="text-sm <?= $theme['textMuted'] ?>">Completed</p>
                    </div>
                    <div class="<?= $theme['statCard'] ?> rounded-2xl p-5 border">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-10 h-10 <?= $isPremium ? 'bg-purple-500/20' : 'bg-purple-100' ?> rounded-xl flex items-center justify-center">
                                <i data-lucide="banknote" class="w-5 h-5 <?= $isPremium ? 'text-purple-400' : 'text-purple-600' ?>"></i>
                            </div>
                        </div>
                        <p class="text-2xl font-bold <?= $theme['text'] ?>">N$<?= number_format(array_sum(array_map(fn($o) => $o['status'] === 'completed' ? $o['amount'] : 0, $allOffers))) ?></p>
                        <p class="text-sm <?= $theme['textMuted'] ?>">Total Value</p>
                    </div>
                </div>
                
                <!-- Platform Bank Details Card -->
                <div class="<?= $isPremium ? 'bg-gradient-to-br from-slate-800 to-slate-900 border-amber-500/20' : 'bg-gradient-to-r from-blue-900 to-indigo-900 border-blue-300' ?> rounded-3xl p-6 border">
                    <div class="flex items-start gap-4 mb-6">
                        <div class="w-14 h-14 bg-gradient-to-br from-amber-400 to-amber-600 rounded-2xl flex items-center justify-center shadow-lg shadow-amber-500/25">
                            <i data-lucide="landmark" class="w-7 h-7 text-white"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-white mb-1">Platform Escrow Account</h3>
                            <p class="<?= $isPremium ? 'text-slate-400' : 'text-blue-200' ?> text-sm">Use these details when making escrow payments</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                        <div class="<?= $isPremium ? 'bg-white/5' : 'bg-white/10' ?> rounded-xl p-4">
                            <p class="text-amber-400 text-xs uppercase tracking-wider mb-1">Account Holder</p>
                            <p class="font-bold text-white text-sm"><?= htmlspecialchars($bankDetails['account_holder'] ?? 'POPYA ASSISTANCE FOUNDATION') ?></p>
                        </div>
                        <div class="<?= $isPremium ? 'bg-white/5' : 'bg-white/10' ?> rounded-xl p-4">
                            <p class="text-amber-400 text-xs uppercase tracking-wider mb-1">Bank</p>
                            <p class="font-bold text-white"><?= htmlspecialchars($bankDetails['bank_name'] ?? 'Bank Windhoek') ?></p>
                        </div>
                        <div class="<?= $isPremium ? 'bg-white/5' : 'bg-white/10' ?> rounded-xl p-4">
                            <p class="text-amber-400 text-xs uppercase tracking-wider mb-1">Account Number</p>
                            <p class="font-bold text-white font-mono"><?= htmlspecialchars($bankDetails['account_number'] ?? 'CHK-8045950486') ?></p>
                        </div>
                        <div class="<?= $isPremium ? 'bg-white/5' : 'bg-white/10' ?> rounded-xl p-4">
                            <p class="text-amber-400 text-xs uppercase tracking-wider mb-1">Branch Code</p>
                            <p class="font-bold text-white font-mono"><?= htmlspecialchars($bankDetails['branch'] ?? '483-373') ?></p>
                        </div>
                        <div class="<?= $isPremium ? 'bg-white/5' : 'bg-white/10' ?> rounded-xl p-4">
                            <p class="text-amber-400 text-xs uppercase tracking-wider mb-1">SWIFT Code</p>
                            <p class="font-bold text-white font-mono"><?= htmlspecialchars($bankDetails['swift'] ?? 'BWLINANX') ?></p>
                        </div>
                        <div class="<?= $isPremium ? 'bg-white/5' : 'bg-white/10' ?> rounded-xl p-4">
                            <p class="text-amber-400 text-xs uppercase tracking-wider mb-1">Account Type</p>
                            <p class="font-bold text-white text-sm"><?= htmlspecialchars($bankDetails['account_type'] ?? 'Business Cheque') ?></p>
                        </div>
                    </div>
                    <p class="mt-4 text-sm <?= $isPremium ? 'text-slate-400' : 'text-blue-200' ?> flex items-center gap-2">
                        <i data-lucide="info" class="w-4 h-4 text-amber-400"></i>
                        Always use your offer reference number as payment reference
                    </p>
                </div>
                
                <!-- Tabbed Offers List -->
                <div class="<?= $theme['card'] ?> rounded-3xl border shadow-xl overflow-hidden">
                    <!-- Tab Navigation -->
                    <div class="border-b <?= $theme['border'] ?> p-2">
                        <div class="flex gap-2 overflow-x-auto">
                            <button onclick="switchTab('pending')" id="tab-pending" class="tab-btn flex-shrink-0 px-4 py-2.5 rounded-xl font-medium text-sm transition flex items-center gap-2 <?= $isPremium ? 'data-[active=true]:bg-amber-500/20 data-[active=true]:text-amber-400' : 'data-[active=true]:bg-blue-100 data-[active=true]:text-blue-700' ?>" data-active="true">
                                <i data-lucide="alert-circle" class="w-4 h-4"></i>
                                Action Required
                                <?php if ($needsActionCount > 0): ?>
                                <span class="w-5 h-5 <?= $isPremium ? 'bg-amber-500' : 'bg-blue-600' ?> text-white text-xs font-bold rounded-full flex items-center justify-center"><?= $needsActionCount ?></span>
                                <?php endif; ?>
                            </button>
                            <button onclick="switchTab('received')" id="tab-received" class="tab-btn flex-shrink-0 px-4 py-2.5 rounded-xl font-medium text-sm transition flex items-center gap-2 <?= $theme['textMuted'] ?>" data-active="false">
                                <i data-lucide="inbox" class="w-4 h-4"></i>
                                Received
                                <?php if ($receivedPendingCount > 0): ?>
                                <span class="w-5 h-5 bg-red-500 text-white text-xs font-bold rounded-full flex items-center justify-center"><?= $receivedPendingCount ?></span>
                                <?php endif; ?>
                            </button>
                            <button onclick="switchTab('sent')" id="tab-sent" class="tab-btn flex-shrink-0 px-4 py-2.5 rounded-xl font-medium text-sm transition flex items-center gap-2 <?= $theme['textMuted'] ?>" data-active="false">
                                <i data-lucide="send" class="w-4 h-4"></i>
                                Sent
                            </button>
                            <button onclick="switchTab('all')" id="tab-all" class="tab-btn flex-shrink-0 px-4 py-2.5 rounded-xl font-medium text-sm transition flex items-center gap-2 <?= $theme['textMuted'] ?>" data-active="false">
                                <i data-lucide="list" class="w-4 h-4"></i>
                                All Offers
                            </button>
                        </div>
                    </div>
                    
                    <!-- Tab Content: Action Required -->
                    <div id="content-pending" class="tab-content">
                        <div class="divide-y <?= $theme['border'] ?>">
                            <?php if (empty($pendingOffers) || $needsActionCount === 0): ?>
                            <div class="p-12 text-center">
                                <div class="w-20 h-20 <?= $isPremium ? 'bg-slate-700' : 'bg-gray-100' ?> rounded-full flex items-center justify-center mx-auto mb-4">
                                    <i data-lucide="check-circle" class="w-10 h-10 <?= $isPremium ? 'text-green-400' : 'text-green-600' ?>"></i>
                                </div>
                                <h3 class="font-bold <?= $theme['text'] ?> text-lg mb-2">All Caught Up!</h3>
                                <p class="<?= $theme['textMuted'] ?>">No offers require your immediate action.</p>
                            </div>
                            <?php else: ?>
                            <?php foreach ($pendingOffers as $offer): ?>
                            <?php if (!empty($offer['required_action'])): ?>
                            <?php $statusColor = DashboardTheme::getStatusColor($offer['status'], $isPremium); ?>
                            <div class="p-6 <?= $isPremium ? 'hover:bg-white/5' : 'hover:bg-gray-50' ?> transition">
                                <div class="flex flex-col lg:flex-row lg:items-center gap-4">
                                    <div class="flex-1">
                                        <div class="flex flex-wrap items-center gap-2 mb-2">
                                            <!-- Action badge -->
                                            <?php if ($offer['required_action'] === 'accept_reject'): ?>
                                            <span class="px-3 py-1 bg-amber-500/20 text-amber-400 text-xs font-bold rounded-full border border-amber-500/30">
                                                NEEDS RESPONSE
                                            </span>
                                            <?php elseif ($offer['required_action'] === 'upload_payment'): ?>
                                            <span class="px-3 py-1 bg-blue-500/20 text-blue-400 text-xs font-bold rounded-full border border-blue-500/30">
                                                UPLOAD PAYMENT
                                            </span>
                                            <?php elseif ($offer['required_action'] === 'confirm_delivery'): ?>
                                            <span class="px-3 py-1 bg-green-500/20 text-green-400 text-xs font-bold rounded-full border border-green-500/30">
                                                CONFIRM DELIVERY
                                            </span>
                                            <?php endif; ?>
                                            <span class="px-2 py-1 <?= $statusColor ?> text-xs font-bold rounded-full border">
                                                <?= ucfirst(str_replace('_', ' ', $offer['status'])) ?>
                                            </span>
                                        </div>
                                        <h4 class="font-bold <?= $theme['text'] ?> mb-1">
                                            <?= htmlspecialchars($offer['offer_reference']) ?>
                                        </h4>
                                        <p class="text-sm <?= $theme['textMuted'] ?>">
                                            <?php if ($offer['offer_direction'] === 'received'): ?>
                                            From <strong><?= htmlspecialchars($offer['payer_name']) ?></strong> - N$<?= number_format($offer['amount']) ?>
                                            <?php else: ?>
                                            To <strong><?= htmlspecialchars($offer['payee_name']) ?></strong> - N$<?= number_format($offer['amount']) ?>
                                            <?php endif; ?>
                                        </p>
                                        <p class="text-xs <?= $theme['textMuted'] ?> mt-1">
                                            Created <?= date('M d, Y', strtotime($offer['created_at'])) ?>
                                        </p>
                                    </div>
                                    <div class="flex gap-2">
                                        <?php if ($offer['required_action'] === 'accept_reject'): ?>
                                        <button onclick="acceptOffer(<?= $offer['id'] ?>)" class="px-4 py-2 bg-green-500 hover:bg-green-600 text-white rounded-xl font-bold text-sm transition flex items-center gap-2">
                                            <i data-lucide="check" class="w-4 h-4"></i>
                                            Accept
                                        </button>
                                        <button onclick="rejectOffer(<?= $offer['id'] ?>)" class="px-4 py-2 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-xl font-medium text-sm transition">
                                            Reject
                                        </button>
                                        <?php else: ?>
                                        <a href="<?= BASE_PATH ?>/dashboard/escrow-detail?id=<?= $offer['id'] ?>" class="px-4 py-2 <?= $theme['buttonBg'] ?> <?= $theme['buttonText'] ?> rounded-xl font-bold text-sm transition flex items-center gap-2">
                                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                                            Take Action
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Tab Content: Received Offers -->
                    <div id="content-received" class="tab-content hidden">
                        <div class="divide-y <?= $theme['border'] ?>">
                            <?php if (empty($receivedOffers)): ?>
                            <div class="p-12 text-center">
                                <div class="w-20 h-20 <?= $isPremium ? 'bg-slate-700' : 'bg-gray-100' ?> rounded-full flex items-center justify-center mx-auto mb-4">
                                    <i data-lucide="inbox" class="w-10 h-10 <?= $theme['textMuted'] ?> opacity-50"></i>
                                </div>
                                <h3 class="font-bold <?= $theme['text'] ?> text-lg mb-2">No Received Offers</h3>
                                <p class="<?= $theme['textMuted'] ?>">You haven't received any escrow offers yet.</p>
                            </div>
                            <?php else: ?>
                            <?php foreach ($receivedOffers as $offer): ?>
                            <?php $statusColor = DashboardTheme::getStatusColor($offer['status'], $isPremium); ?>
                            <div class="p-6 <?= $isPremium ? 'hover:bg-white/5' : 'hover:bg-gray-50' ?> transition">
                                <div class="flex flex-col lg:flex-row lg:items-center gap-4">
                                    <div class="flex-1">
                                        <div class="flex flex-wrap items-center gap-2 mb-2">
                                            <span class="px-2 py-1 bg-green-500/20 text-green-400 text-xs font-medium rounded-full">
                                                RECEIVED
                                            </span>
                                            <span class="px-2 py-1 <?= $statusColor ?> text-xs font-bold rounded-full border">
                                                <?= ucfirst(str_replace('_', ' ', $offer['status'])) ?>
                                            </span>
                                            <span class="text-xs <?= $theme['textMuted'] ?>">
                                                <?= date('M d, Y', strtotime($offer['created_at'])) ?>
                                            </span>
                                        </div>
                                        <h4 class="font-bold <?= $theme['text'] ?> mb-1">
                                            <?= htmlspecialchars($offer['offer_reference']) ?>
                                        </h4>
                                        <p class="text-sm <?= $theme['textMuted'] ?>">
                                            From <strong><?= htmlspecialchars($offer['payer_name']) ?></strong> - 
                                            <span class="<?= $isPremium ? 'text-amber-400' : 'text-blue-600' ?> font-bold">N$<?= number_format($offer['amount']) ?></span>
                                            <span class="text-xs">(You receive: N$<?= number_format($offer['net_amount'] ?? $offer['amount'] * 0.95) ?>)</span>
                                        </p>
                                    </div>
                                    <div class="flex gap-2">
                                        <?php if ($offer['status'] === 'sent'): ?>
                                        <button onclick="acceptOffer(<?= $offer['id'] ?>)" class="px-4 py-2 bg-green-500 hover:bg-green-600 text-white rounded-xl font-bold text-sm transition flex items-center gap-2">
                                            <i data-lucide="check" class="w-4 h-4"></i>
                                            Accept
                                        </button>
                                        <button onclick="rejectOffer(<?= $offer['id'] ?>)" class="px-4 py-2 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-xl font-medium text-sm transition">
                                            Reject
                                        </button>
                                        <?php else: ?>
                                        <a href="<?= BASE_PATH ?>/dashboard/escrow-detail?id=<?= $offer['id'] ?>" class="px-4 py-2 <?= $theme['buttonBg'] ?> <?= $theme['buttonText'] ?> rounded-xl font-bold text-sm transition flex items-center gap-2">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                            View Details
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Tab Content: Sent Offers -->
                    <div id="content-sent" class="tab-content hidden">
                        <div class="divide-y <?= $theme['border'] ?>">
                            <?php if (empty($sentOffers)): ?>
                            <div class="p-12 text-center">
                                <div class="w-20 h-20 <?= $isPremium ? 'bg-slate-700' : 'bg-gray-100' ?> rounded-full flex items-center justify-center mx-auto mb-4">
                                    <i data-lucide="send" class="w-10 h-10 <?= $theme['textMuted'] ?> opacity-50"></i>
                                </div>
                                <h3 class="font-bold <?= $theme['text'] ?> text-lg mb-2">No Sent Offers</h3>
                                <p class="<?= $theme['textMuted'] ?> mb-6">You haven't sent any escrow offers yet.</p>
                                <a href="<?= BASE_PATH ?>/dashboard/matches" class="inline-flex items-center gap-2 px-6 py-3 <?= $theme['buttonBg'] ?> <?= $theme['buttonText'] ?> rounded-xl font-bold transition">
                                    <i data-lucide="search" class="w-5 h-5"></i>
                                    Find Matches
                                </a>
                            </div>
                            <?php else: ?>
                            <?php foreach ($sentOffers as $offer): ?>
                            <?php $statusColor = DashboardTheme::getStatusColor($offer['status'], $isPremium); ?>
                            <div class="p-6 <?= $isPremium ? 'hover:bg-white/5' : 'hover:bg-gray-50' ?> transition">
                                <div class="flex flex-col lg:flex-row lg:items-center gap-4">
                                    <div class="flex-1">
                                        <div class="flex flex-wrap items-center gap-2 mb-2">
                                            <span class="px-2 py-1 bg-blue-500/20 text-blue-400 text-xs font-medium rounded-full">
                                                SENT
                                            </span>
                                            <span class="px-2 py-1 <?= $statusColor ?> text-xs font-bold rounded-full border">
                                                <?= ucfirst(str_replace('_', ' ', $offer['status'])) ?>
                                            </span>
                                            <span class="text-xs <?= $theme['textMuted'] ?>">
                                                <?= date('M d, Y', strtotime($offer['created_at'])) ?>
                                            </span>
                                        </div>
                                        <h4 class="font-bold <?= $theme['text'] ?> mb-1">
                                            <?= htmlspecialchars($offer['offer_reference']) ?>
                                        </h4>
                                        <p class="text-sm <?= $theme['textMuted'] ?>">
                                            To <strong><?= htmlspecialchars($offer['payee_name']) ?></strong> - 
                                            <span class="<?= $isPremium ? 'text-amber-400' : 'text-blue-600' ?> font-bold">N$<?= number_format($offer['amount']) ?></span>
                                        </p>
                                    </div>
                                    <div class="flex gap-2">
                                        <a href="<?= BASE_PATH ?>/dashboard/escrow-detail?id=<?= $offer['id'] ?>" class="px-4 py-2 <?= $theme['buttonBg'] ?> <?= $theme['buttonText'] ?> rounded-xl font-bold text-sm transition flex items-center gap-2">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                            View
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Tab Content: All Offers -->
                    <div id="content-all" class="tab-content hidden">
                        <div class="divide-y <?= $theme['border'] ?>">
                            <?php if (empty($allOffers)): ?>
                            <div class="p-12 text-center">
                                <div class="w-20 h-20 <?= $isPremium ? 'bg-slate-700' : 'bg-gray-100' ?> rounded-full flex items-center justify-center mx-auto mb-4">
                                    <i data-lucide="shield" class="w-10 h-10 <?= $theme['textMuted'] ?> opacity-50"></i>
                                </div>
                                <h3 class="font-bold <?= $theme['text'] ?> text-lg mb-2">No Escrow Offers Yet</h3>
                                <p class="<?= $theme['textMuted'] ?> mb-6 max-w-md mx-auto">Start securing your transfer agreements with our escrow protection system.</p>
                                <a href="<?= BASE_PATH ?>/dashboard/matches" class="inline-flex items-center gap-2 px-6 py-3 <?= $theme['buttonBg'] ?> <?= $theme['buttonText'] ?> rounded-xl font-bold transition">
                                    <i data-lucide="search" class="w-5 h-5"></i>
                                    Find Matches
                                </a>
                            </div>
                            <?php else: ?>
                            <?php foreach ($allOffers as $offer): ?>
                            <?php 
                            $statusColor = DashboardTheme::getStatusColor($offer['status'], $isPremium); 
                            $isSent = $offer['payer_id'] == $userId;
                            ?>
                            <div class="p-6 <?= $isPremium ? 'hover:bg-white/5' : 'hover:bg-gray-50' ?> transition">
                                <div class="flex flex-col lg:flex-row lg:items-center gap-4">
                                    <div class="flex-1">
                                        <div class="flex flex-wrap items-center gap-2 mb-2">
                                            <span class="px-2 py-1 <?= $isSent ? 'bg-blue-500/20 text-blue-400' : 'bg-green-500/20 text-green-400' ?> text-xs font-medium rounded-full">
                                                <?= $isSent ? 'SENT' : 'RECEIVED' ?>
                                            </span>
                                            <span class="px-2 py-1 <?= $statusColor ?> text-xs font-bold rounded-full border">
                                                <?= ucfirst(str_replace('_', ' ', $offer['status'])) ?>
                                            </span>
                                            <span class="text-xs <?= $theme['textMuted'] ?>">
                                                <?= date('M d, Y', strtotime($offer['created_at'])) ?>
                                            </span>
                                        </div>
                                        <h4 class="font-bold <?= $theme['text'] ?> mb-1">
                                            <?= htmlspecialchars($offer['offer_reference']) ?>
                                        </h4>
                                        <p class="text-sm <?= $theme['textMuted'] ?>">
                                            <?php if ($isSent): ?>
                                            To <strong><?= htmlspecialchars($offer['payee_name']) ?></strong>
                                            <?php else: ?>
                                            From <strong><?= htmlspecialchars($offer['payer_name']) ?></strong>
                                            <?php endif; ?>
                                            - <span class="<?= $isPremium ? 'text-amber-400' : 'text-blue-600' ?> font-bold">N$<?= number_format($offer['amount']) ?></span>
                                        </p>
                                    </div>
                                    <div class="flex gap-2">
                                        <a href="<?= BASE_PATH ?>/dashboard/escrow-detail?id=<?= $offer['id'] ?>" class="px-4 py-2 <?= $theme['buttonBg'] ?> <?= $theme['buttonText'] ?> rounded-xl font-bold text-sm transition flex items-center gap-2">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                            View
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bank Details Modal -->
<div id="bank-details-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="<?= $theme['card'] ?> rounded-2xl shadow-2xl max-w-md w-full p-6 border max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-xl font-bold <?= $theme['text'] ?>">My Bank Details</h3>
            <button onclick="closeBankDetailsModal()" class="p-2 <?= $theme['hoverBg'] ?> rounded-lg transition">
                <i data-lucide="x" class="w-5 h-5 <?= $theme['textMuted'] ?>"></i>
            </button>
        </div>
        <form id="bank-details-form" class="space-y-4">
            <div>
                <label class="block text-sm font-medium <?= $theme['text'] ?> mb-1">Bank Name</label>
                <input type="text" name="bank_name" value="<?= htmlspecialchars($userBankDetails['bank_name'] ?? '') ?>" class="w-full px-4 py-3 rounded-xl <?= $theme['input'] ?> border focus:ring-2 outline-none" placeholder="e.g., Bank Windhoek">
            </div>
            <div>
                <label class="block text-sm font-medium <?= $theme['text'] ?> mb-1">Account Holder Name</label>
                <input type="text" name="account_holder" value="<?= htmlspecialchars($userBankDetails['account_holder'] ?? '') ?>" class="w-full px-4 py-3 rounded-xl <?= $theme['input'] ?> border focus:ring-2 outline-none" placeholder="Your full name as on account">
            </div>
            <div>
                <label class="block text-sm font-medium <?= $theme['text'] ?> mb-1">Account Number</label>
                <input type="text" name="account_number" value="<?= htmlspecialchars($userBankDetails['account_number'] ?? '') ?>" class="w-full px-4 py-3 rounded-xl <?= $theme['input'] ?> border focus:ring-2 outline-none" placeholder="Your account number">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium <?= $theme['text'] ?> mb-1">Branch Code</label>
                    <input type="text" name="branch_code" value="<?= htmlspecialchars($userBankDetails['branch_code'] ?? '') ?>" class="w-full px-4 py-3 rounded-xl <?= $theme['input'] ?> border focus:ring-2 outline-none" placeholder="e.g., 483-373">
                </div>
                <div>
                    <label class="block text-sm font-medium <?= $theme['text'] ?> mb-1">Account Type</label>
                    <select name="account_type" class="w-full px-4 py-3 rounded-xl <?= $theme['input'] ?> border focus:ring-2 outline-none">
                        <option value="savings" <?= ($userBankDetails['account_type'] ?? '') === 'savings' ? 'selected' : '' ?>>Savings</option>
                        <option value="cheque" <?= ($userBankDetails['account_type'] ?? '') === 'cheque' ? 'selected' : '' ?>>Cheque</option>
                        <option value="current" <?= ($userBankDetails['account_type'] ?? '') === 'current' ? 'selected' : '' ?>>Current</option>
                    </select>
                </div>
            </div>
            <div class="pt-4 flex gap-3">
                <button type="button" onclick="closeBankDetailsModal()" class="flex-1 px-4 py-3 <?= $theme['buttonSecondary'] ?> rounded-xl font-bold transition">Cancel</button>
                <button type="submit" class="flex-1 px-4 py-3 <?= $theme['buttonBg'] ?> <?= $theme['buttonText'] ?> rounded-xl font-bold transition">Save Details</button>
            </div>
        </form>
    </div>
</div>

<!-- Reject Reason Modal -->
<div id="reject-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="<?= $theme['card'] ?> rounded-2xl shadow-2xl max-w-md w-full p-6 border">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-xl font-bold <?= $theme['text'] ?>">Reject Offer</h3>
            <button onclick="closeRejectModal()" class="p-2 <?= $theme['hoverBg'] ?> rounded-lg transition">
                <i data-lucide="x" class="w-5 h-5 <?= $theme['textMuted'] ?>"></i>
            </button>
        </div>
        <form id="reject-form" class="space-y-4">
            <input type="hidden" name="offer_id" id="reject-offer-id">
            <div>
                <label class="block text-sm font-medium <?= $theme['text'] ?> mb-1">Reason for Rejection (Optional)</label>
                <textarea name="reason" rows="3" class="w-full px-4 py-3 rounded-xl <?= $theme['input'] ?> border focus:ring-2 outline-none resize-none" placeholder="Please provide a reason..."></textarea>
            </div>
            <div class="pt-4 flex gap-3">
                <button type="button" onclick="closeRejectModal()" class="flex-1 px-4 py-3 <?= $theme['buttonSecondary'] ?> rounded-xl font-bold transition">Cancel</button>
                <button type="submit" class="flex-1 px-4 py-3 bg-red-500 hover:bg-red-600 text-white rounded-xl font-bold transition">Reject Offer</button>
            </div>
        </form>
    </div>
</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';
const isPremium = <?= $isPremium ? 'true' : 'false' ?>;

document.addEventListener('DOMContentLoaded', () => {
    lucide.createIcons();
});

function switchTab(tab) {
    // Update tab buttons
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.dataset.active = 'false';
        btn.classList.remove(isPremium ? 'bg-amber-500/20' : 'bg-blue-100');
        btn.classList.remove(isPremium ? 'text-amber-400' : 'text-blue-700');
        btn.classList.add(isPremium ? 'text-slate-400' : 'text-gray-500');
    });
    
    const activeBtn = document.getElementById('tab-' + tab);
    activeBtn.dataset.active = 'true';
    activeBtn.classList.add(isPremium ? 'bg-amber-500/20' : 'bg-blue-100');
    activeBtn.classList.add(isPremium ? 'text-amber-400' : 'text-blue-700');
    activeBtn.classList.remove(isPremium ? 'text-slate-400' : 'text-gray-500');
    
    // Update tab content
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.add('hidden');
    });
    document.getElementById('content-' + tab).classList.remove('hidden');
}

// Accept offer
async function acceptOffer(offerId) {
    if (!confirm('Are you sure you want to accept this escrow offer?')) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/escrow/accept.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ offer_id: offerId })
        });
        const result = await response.json();
        
        if (result.success) {
            alert('Offer accepted! The payer will be notified to make payment.');
            location.reload();
        } else {
            alert(result.message || 'Failed to accept offer');
        }
    } catch (error) {
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
    }
}

// Reject offer
function rejectOffer(offerId) {
    document.getElementById('reject-offer-id').value = offerId;
    document.getElementById('reject-modal').classList.remove('hidden');
    document.getElementById('reject-modal').classList.add('flex');
}

function closeRejectModal() {
    document.getElementById('reject-modal').classList.add('hidden');
    document.getElementById('reject-modal').classList.remove('flex');
}

document.getElementById('reject-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const offerId = document.getElementById('reject-offer-id').value;
    const reason = this.querySelector('[name="reason"]').value;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/escrow/reject.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ offer_id: offerId, reason: reason })
        });
        const result = await response.json();
        
        if (result.success) {
            closeRejectModal();
            alert('Offer rejected.');
            location.reload();
        } else {
            alert(result.message || 'Failed to reject offer');
        }
    } catch (error) {
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
    }
});

// Bank details modal
function openBankDetailsModal() {
    document.getElementById('bank-details-modal').classList.remove('hidden');
    document.getElementById('bank-details-modal').classList.add('flex');
}

function closeBankDetailsModal() {
    document.getElementById('bank-details-modal').classList.add('hidden');
    document.getElementById('bank-details-modal').classList.remove('flex');
}

document.getElementById('bank-details-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    try {
        const response = await fetch(`${BASE_PATH}/api/escrow/update-bank-details.php`, {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        
        if (result.success) {
            closeBankDetailsModal();
            alert('Bank details saved successfully!');
        } else {
            alert(result.message || 'Failed to save bank details');
        }
    } catch (error) {
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
    }
});
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
