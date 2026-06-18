<?php
/**
 * Subscription Page - Plan Selection
 * Redirects to checkout page for payment processing
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/SubscriptionService.php';

requireLogin();

$user = getCurrentUser();
$subscriptionService = new SubscriptionService($pdo);
$currentSubscription = $subscriptionService->getStatus($user['id']);
$currentPlan = $currentSubscription['plan'] ?? $user['selected_package'] ?? 'free';

$bankDetails = [
    'name' => 'POPYA ASSISTANCE FOUNDATION',
    'bank' => 'Bank Windhoek',
    'account_number' => 'CHK-8045950486',
    'branch_code' => '483-373',
    'swift_code' => 'BWLINANX',
    'account_type' => 'Business Cheque Account'
];

require_once __DIR__ . '/../partials/header.php';
require_once __DIR__ . '/../partials/mobile-nav.php'; // Added mobile navigation for consistency across dashboard
?>

<div class="min-h-screen bg-gray-50 pt-8 pb-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row gap-8">
            <?php require_once __DIR__ . '/../partials/sidebar.php'; ?>

            <div class="flex-1">
                <div class="bg-white rounded-3xl shadow-xl border border-gray-100 overflow-hidden">
                    <div class="bg-gradient-to-r from-blue-900 via-indigo-900 to-blue-800 p-10 relative overflow-hidden">
                        <div class="absolute inset-0 opacity-30"></div>
                        <div class="absolute top-0 right-0 w-64 h-64 bg-white/5 rounded-full -translate-y-1/2 translate-x-1/2"></div>
                        <div class="absolute bottom-0 left-0 w-32 h-32 bg-white/5 rounded-full translate-y-1/2 -translate-x-1/2"></div>
                        <div class="relative z-10">
                            <h2 class="text-3xl font-bold text-white mb-2">Choose Your Plan</h2>
                            <p class="text-blue-100 text-lg">Unlock powerful features to accelerate your transfer journey</p>
                        </div>
                    </div>

                    <div class="p-8">
                        <!-- Current Plan Status -->
                        <div class="mb-8 p-4 <?= $currentPlan === 'premium' ? 'bg-gradient-to-r from-amber-50 to-orange-50 border-amber-200' : ($currentPlan === 'standard' ? 'bg-blue-50 border-blue-200' : 'bg-gray-50 border-gray-200') ?> rounded-xl border">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <?php if ($currentPlan === 'premium'): ?>
                                    <div class="bg-gradient-to-br from-amber-400 to-orange-500 p-2 rounded-lg">
                                        <i data-lucide="crown" class="w-5 h-5 text-white"></i>
                                    </div>
                                    <?php elseif ($currentPlan === 'standard'): ?>
                                    <div class="bg-blue-500 p-2 rounded-lg">
                                        <i data-lucide="star" class="w-5 h-5 text-white"></i>
                                    </div>
                                    <?php else: ?>
                                    <div class="bg-gray-400 p-2 rounded-lg">
                                        <i data-lucide="user" class="w-5 h-5 text-white"></i>
                                    </div>
                                    <?php endif; ?>
                                    <div>
                                        <p class="font-semibold text-gray-900">
                                            Current Plan: <span class="<?= $currentPlan === 'premium' ? 'text-amber-600' : ($currentPlan === 'standard' ? 'text-blue-600' : 'text-gray-600') ?>"><?= ucfirst($currentPlan) ?></span>
                                        </p>
                                        <?php if ($currentSubscription && $currentSubscription['status'] === 'active' && isset($currentSubscription['expires_at'])): ?>
                                        <p class="text-sm text-gray-500">Renews on <?= date('M d, Y', strtotime($currentSubscription['expires_at'])) ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if ($currentSubscription && $currentSubscription['status'] === 'active'): ?>
                                <span class="px-3 py-1 bg-green-100 text-green-700 text-sm font-medium rounded-full">Active</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Updated pricing cards with proper redirect to checkout -->
                        <div class="grid md:grid-cols-3 gap-6 mb-10">
                            <!-- Free Plan -->
                            <div class="bg-white rounded-2xl shadow-sm border-2 <?= $currentPlan === 'free' ? 'border-gray-400 ring-2 ring-gray-300 ring-offset-2' : 'border-gray-100' ?> p-8 relative overflow-hidden flex flex-col">
                                <?php if ($currentPlan === 'free'): ?>
                                <span class="absolute -top-0 left-1/2 -translate-x-1/2 -translate-y-1/2 bg-gray-600 text-white text-xs font-bold px-3 py-1 rounded-full">CURRENT</span>
                                <?php endif; ?>
                                <div class="text-center mb-6">
                                    <div class="bg-gray-100 w-14 h-14 rounded-full flex items-center justify-center mx-auto mb-4">
                                        <i data-lucide="user" class="w-7 h-7 text-gray-600"></i>
                                    </div>
                                    <h3 class="text-xl font-bold text-gray-900">Free</h3>
                                    <div class="text-3xl font-bold text-gray-900 mt-2">N$0<span class="text-base font-normal text-gray-500">/month</span></div>
                                </div>
                                <ul class="space-y-3 mb-8 flex-grow">
                                    <li class="flex items-center gap-2 text-sm text-gray-600"><i data-lucide="check" class="w-4 h-4 text-green-500 flex-shrink-0"></i> Create transfer profile</li>
                                    <li class="flex items-center gap-2 text-sm text-gray-600"><i data-lucide="check" class="w-4 h-4 text-green-500 flex-shrink-0"></i> Basic matching algorithm</li>
                                    <li class="flex items-center gap-2 text-sm text-gray-600"><i data-lucide="check" class="w-4 h-4 text-green-500 flex-shrink-0"></i> View up to 5 profiles/day</li>
                                    <li class="flex items-center gap-2 text-sm text-gray-400"><i data-lucide="x" class="w-4 h-4 flex-shrink-0"></i> Limited messaging</li>
                                    <li class="flex items-center gap-2 text-sm text-gray-400"><i data-lucide="x" class="w-4 h-4 flex-shrink-0"></i> No priority matching</li>
                                    <li class="flex items-center gap-2 text-sm text-gray-400"><i data-lucide="x" class="w-4 h-4 flex-shrink-0"></i> No escrow payments</li>
                                </ul>
                                <?php if ($currentPlan === 'free'): ?>
                                <button disabled class="w-full py-3 rounded-xl bg-gray-100 text-gray-500 font-semibold cursor-not-allowed">Current Plan</button>
                                <?php else: ?>
                                <button onclick="confirmDowngrade('free')" class="w-full py-3 rounded-xl bg-gray-100 text-gray-600 font-semibold hover:bg-gray-200 transition">Downgrade to Free</button>
                                <?php endif; ?>
                            </div>

                            <!-- Standard Plan -->
                            <div class="bg-white rounded-2xl shadow-sm border-2 <?= $currentPlan === 'standard' ? 'border-blue-500 ring-2 ring-blue-500 ring-offset-2' : 'border-blue-200' ?> p-8 relative overflow-hidden flex flex-col">
                                <?php if ($currentPlan === 'standard'): ?>
                                <span class="absolute -top-0 left-1/2 -translate-x-1/2 -translate-y-1/2 bg-blue-600 text-white text-xs font-bold px-3 py-1 rounded-full">CURRENT</span>
                                <?php elseif ($currentPlan === 'free'): ?>
                                <span class="absolute top-0 right-0 bg-blue-100 text-blue-700 text-xs font-bold px-3 py-1 rounded-bl-xl rounded-tr-2xl">POPULAR</span>
                                <?php endif; ?>
                                <div class="text-center mb-6">
                                    <div class="bg-blue-100 w-14 h-14 rounded-full flex items-center justify-center mx-auto mb-4">
                                        <i data-lucide="star" class="w-7 h-7 text-blue-600"></i>
                                    </div>
                                    <h3 class="text-xl font-bold text-gray-900">Standard</h3>
                                    <div class="text-3xl font-bold text-blue-900 mt-2">N$100<span class="text-base font-normal text-gray-500">/30 days</span></div>
                                </div>
                                <ul class="space-y-3 mb-8 flex-grow">
                                    <li class="flex items-center gap-2 text-sm text-gray-600"><i data-lucide="check" class="w-4 h-4 text-blue-500 flex-shrink-0"></i> Everything in Free</li>
                                    <li class="flex items-center gap-2 text-sm text-gray-600"><i data-lucide="check" class="w-4 h-4 text-blue-500 flex-shrink-0"></i> <strong>Unlimited</strong> profile views</li>
                                    <li class="flex items-center gap-2 text-sm text-gray-600"><i data-lucide="check" class="w-4 h-4 text-blue-500 flex-shrink-0"></i> Priority matching algorithm</li>
                                    <li class="flex items-center gap-2 text-sm text-gray-600"><i data-lucide="check" class="w-4 h-4 text-blue-500 flex-shrink-0"></i> <strong>Unlimited</strong> messaging</li>
                                    <li class="flex items-center gap-2 text-sm text-gray-600"><i data-lucide="check" class="w-4 h-4 text-blue-500 flex-shrink-0"></i> Email match notifications</li>
                                    <li class="flex items-center gap-2 text-sm text-gray-400"><i data-lucide="x" class="w-4 h-4 flex-shrink-0"></i> No escrow payments</li>
                                </ul>
                                <?php if ($currentPlan === 'free'): ?>
                                <a href="<?= BASE_PATH ?>/subscription/checkout?plan=standard" class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-bold transition text-center block">Select Plan</a>
                                <?php elseif ($currentPlan === 'standard'): ?>
                                <button disabled class="w-full py-3 rounded-xl bg-blue-100 text-blue-500 font-semibold cursor-not-allowed">Current Plan</button>
                                <?php else: ?>
                                <button onclick="confirmDowngrade('standard')" class="w-full py-3 rounded-xl bg-gray-100 text-gray-600 font-semibold hover:bg-gray-200 transition">Downgrade to Standard</button>
                                <?php endif; ?>
                            </div>

                            <!-- Premium Plan -->
                            <div class="bg-gradient-to-b from-amber-50 to-orange-50 rounded-2xl shadow-xl border-2 <?= $currentPlan === 'premium' ? 'border-amber-500 ring-2 ring-amber-500 ring-offset-2' : 'border-amber-300' ?> p-8 relative overflow-hidden flex flex-col transform md:scale-105">
                                <?php if ($currentPlan === 'premium'): ?>
                                <span class="absolute -top-0 left-1/2 -translate-x-1/2 -translate-y-1/2 bg-amber-500 text-white text-xs font-bold px-3 py-1 rounded-full">CURRENT</span>
                                <?php else: ?>
                                <span class="absolute top-0 right-0 bg-gradient-to-r from-amber-500 to-orange-500 text-white text-xs font-bold px-3 py-1 rounded-bl-xl rounded-tr-2xl">BEST VALUE</span>
                                <?php endif; ?>
                                <div class="text-center mb-6">
                                    <div class="bg-gradient-to-br from-amber-400 to-orange-500 w-14 h-14 rounded-full flex items-center justify-center mx-auto mb-4 shadow-lg">
                                        <i data-lucide="crown" class="w-7 h-7 text-white"></i>
                                    </div>
                                    <h3 class="text-xl font-bold text-gray-900">Premium</h3>
                                    <div class="text-3xl font-bold text-gray-900 mt-2">N$200<span class="text-base font-normal text-gray-500">/30 days</span></div>
                                </div>
                                <ul class="space-y-3 mb-8 flex-grow">
                                    <li class="flex items-center gap-2 text-sm text-gray-700"><i data-lucide="check" class="w-4 h-4 text-amber-500 flex-shrink-0"></i> Everything in Standard</li>
                                    <li class="flex items-center gap-2 text-sm text-gray-700 font-medium"><i data-lucide="shield-check" class="w-4 h-4 text-amber-500 flex-shrink-0"></i> <strong>Secure Escrow Payments</strong></li>
                                    <li class="flex items-center gap-2 text-sm text-gray-700"><i data-lucide="check" class="w-4 h-4 text-amber-500 flex-shrink-0"></i> Transfer document upload</li>
                                    <li class="flex items-center gap-2 text-sm text-gray-700"><i data-lucide="check" class="w-4 h-4 text-amber-500 flex-shrink-0"></i> Premium dashboard</li>
                                    <li class="flex items-center gap-2 text-sm text-gray-700"><i data-lucide="badge-check" class="w-4 h-4 text-amber-500 flex-shrink-0"></i> Verified badge</li>
                                    <li class="flex items-center gap-2 text-sm text-gray-700"><i data-lucide="check" class="w-4 h-4 text-amber-500 flex-shrink-0"></i> Priority support</li>
                                </ul>
                                <?php if ($currentPlan === 'premium'): ?>
                                <button disabled class="w-full py-3 rounded-xl bg-amber-200 text-amber-700 font-semibold cursor-not-allowed">Current Plan</button>
                                <?php else: ?>
                                <a href="<?= BASE_PATH ?>/subscription/checkout?plan=premium" class="w-full py-3 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white rounded-xl font-bold transition shadow-lg text-center block">Select Plan</a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Escrow Benefits Section -->
                        <div class="bg-gradient-to-r from-slate-900 to-slate-800 rounded-2xl p-8 mb-10 text-white">
                            <div class="flex items-center gap-3 mb-6">
                                <div class="bg-amber-500 p-2 rounded-lg">
                                    <i data-lucide="shield-check" class="w-6 h-6 text-white"></i>
                                </div>
                                <div>
                                    <h3 class="text-xl font-bold">Premium Escrow Protection</h3>
                                    <p class="text-slate-300 text-sm">Exclusive to Premium members</p>
                                </div>
                            </div>
                            <div class="grid md:grid-cols-4 gap-6">
                                <div class="bg-white/10 backdrop-blur-sm rounded-xl p-4">
                                    <div class="text-amber-400 mb-2"><i data-lucide="handshake" class="w-8 h-8"></i></div>
                                    <h4 class="font-semibold mb-1">Secure Offers</h4>
                                    <p class="text-sm text-slate-300">Make binding offers to your matches with payment protection</p>
                                </div>
                                <div class="bg-white/10 backdrop-blur-sm rounded-xl p-4">
                                    <div class="text-amber-400 mb-2"><i data-lucide="vault" class="w-8 h-8"></i></div>
                                    <h4 class="font-semibold mb-1">Funds Held Safely</h4>
                                    <p class="text-sm text-slate-300">Your payment is held securely until transfer is complete</p>
                                </div>
                                <div class="bg-white/10 backdrop-blur-sm rounded-xl p-4">
                                    <div class="text-amber-400 mb-2"><i data-lucide="file-check" class="w-8 h-8"></i></div>
                                    <h4 class="font-semibold mb-1">Document Verification</h4>
                                    <p class="text-sm text-slate-300">Upload appointment letters as proof of successful transfer</p>
                                </div>
                                <div class="bg-white/10 backdrop-blur-sm rounded-xl p-4">
                                    <div class="text-amber-400 mb-2"><i data-lucide="banknote" class="w-8 h-8"></i></div>
                                    <h4 class="font-semibold mb-1">Guaranteed Payout</h4>
                                    <p class="text-sm text-slate-300">Funds released automatically when transfer is confirmed</p>
                                </div>
                            </div>
                        </div>

                        <!-- Feature Comparison Table -->
                        <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden mb-10">
                            <div class="p-6 border-b border-gray-200 bg-gray-50">
                                <h3 class="text-xl font-bold text-gray-900">Compare All Features</h3>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Feature</th>
                                            <th class="px-6 py-4 text-center text-sm font-semibold text-gray-900">Free</th>
                                            <th class="px-6 py-4 text-center text-sm font-semibold text-blue-600">Standard</th>
                                            <th class="px-6 py-4 text-center text-sm font-semibold text-amber-600">Premium</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        <tr>
                                            <td class="px-6 py-4 text-sm text-gray-600">Profile Views per Day</td>
                                            <td class="px-6 py-4 text-center text-sm">5</td>
                                            <td class="px-6 py-4 text-center text-sm font-medium text-blue-600">Unlimited</td>
                                            <td class="px-6 py-4 text-center text-sm font-medium text-amber-600">Unlimited</td>
                                        </tr>
                                        <tr>
                                            <td class="px-6 py-4 text-sm text-gray-600">Messaging</td>
                                            <td class="px-6 py-4 text-center text-sm">Limited</td>
                                            <td class="px-6 py-4 text-center text-sm font-medium text-blue-600">Unlimited</td>
                                            <td class="px-6 py-4 text-center text-sm font-medium text-amber-600">Unlimited</td>
                                        </tr>
                                        <tr>
                                            <td class="px-6 py-4 text-sm text-gray-600">Matching Algorithm</td>
                                            <td class="px-6 py-4 text-center text-sm">Basic</td>
                                            <td class="px-6 py-4 text-center text-sm font-medium text-blue-600">Priority</td>
                                            <td class="px-6 py-4 text-center text-sm font-medium text-amber-600">Advanced AI</td>
                                        </tr>
                                        <tr>
                                            <td class="px-6 py-4 text-sm text-gray-600">Email Notifications</td>
                                            <td class="px-6 py-4 text-center"><i data-lucide="x" class="w-4 h-4 text-gray-300 inline"></i></td>
                                            <td class="px-6 py-4 text-center"><i data-lucide="check" class="w-4 h-4 text-green-500 inline"></i></td>
                                            <td class="px-6 py-4 text-center"><i data-lucide="check" class="w-4 h-4 text-green-500 inline"></i></td>
                                        </tr>
                                        <tr class="bg-amber-50">
                                            <td class="px-6 py-4 text-sm text-gray-700 font-medium">Escrow Payments</td>
                                            <td class="px-6 py-4 text-center"><i data-lucide="x" class="w-4 h-4 text-gray-300 inline"></i></td>
                                            <td class="px-6 py-4 text-center"><i data-lucide="x" class="w-4 h-4 text-gray-300 inline"></i></td>
                                            <td class="px-6 py-4 text-center"><i data-lucide="check" class="w-4 h-4 text-amber-500 inline"></i></td>
                                        </tr>
                                        <tr class="bg-amber-50">
                                            <td class="px-6 py-4 text-sm text-gray-700 font-medium">Document Upload</td>
                                            <td class="px-6 py-4 text-center"><i data-lucide="x" class="w-4 h-4 text-gray-300 inline"></i></td>
                                            <td class="px-6 py-4 text-center"><i data-lucide="x" class="w-4 h-4 text-gray-300 inline"></i></td>
                                            <td class="px-6 py-4 text-center"><i data-lucide="check" class="w-4 h-4 text-amber-500 inline"></i></td>
                                        </tr>
                                        <tr class="bg-amber-50">
                                            <td class="px-6 py-4 text-sm text-gray-700 font-medium">Verified Badge</td>
                                            <td class="px-6 py-4 text-center"><i data-lucide="x" class="w-4 h-4 text-gray-300 inline"></i></td>
                                            <td class="px-6 py-4 text-center"><i data-lucide="x" class="w-4 h-4 text-gray-300 inline"></i></td>
                                            <td class="px-6 py-4 text-center"><i data-lucide="check" class="w-4 h-4 text-amber-500 inline"></i></td>
                                        </tr>
                                        <tr>
                                            <td class="px-6 py-4 text-sm text-gray-600">Customer Support</td>
                                            <td class="px-6 py-4 text-center text-sm">Email</td>
                                            <td class="px-6 py-4 text-center text-sm font-medium text-blue-600">Priority</td>
                                            <td class="px-6 py-4 text-center text-sm font-medium text-amber-600">Priority + Chat</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- FAQ Section -->
                        <div class="mt-10">
                            <h3 class="text-xl font-bold text-gray-900 mb-6 text-center">Frequently Asked Questions</h3>
                            <div class="grid md:grid-cols-2 gap-6">
                                <div class="bg-white rounded-xl border border-gray-200 p-6">
                                    <h4 class="font-semibold text-gray-900 mb-2">What is Escrow Protection?</h4>
                                    <p class="text-sm text-gray-600">Escrow ensures secure transfers by holding payment until both parties complete their transfer. Once both teachers upload their official appointment letters, the funds are released to the payee.</p>
                                </div>
                                <div class="bg-white rounded-xl border border-gray-200 p-6">
                                    <h4 class="font-semibold text-gray-900 mb-2">Can I upgrade anytime?</h4>
                                    <p class="text-sm text-gray-600">Yes! You can upgrade your plan at any time. Your new benefits will be available immediately after payment verification.</p>
                                </div>
                                <div class="bg-white rounded-xl border border-gray-200 p-6">
                                    <h4 class="font-semibold text-gray-900 mb-2">How does payment work?</h4>
                                    <p class="text-sm text-gray-600">We accept bank transfers and mobile payments. After making payment, upload your proof of payment and our team will verify it within 24 hours.</p>
                                </div>
                                <div class="bg-white rounded-xl border border-gray-200 p-6">
                                    <h4 class="font-semibold text-gray-900 mb-2">Is there a refund policy?</h4>
                                    <p class="text-sm text-gray-600">We offer a 7-day money-back guarantee if you're not satisfied with your subscription. Contact support for assistance.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Added downgrade confirmation modal -->
<div id="downgradeModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <div class="text-center mb-6">
            <div class="w-16 h-16 bg-yellow-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i data-lucide="alert-triangle" class="w-8 h-8 text-yellow-600"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-900">Confirm Downgrade</h3>
            <p class="text-gray-600 mt-2" id="downgradeMessage">Are you sure you want to downgrade your plan?</p>
        </div>
        
        <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-4 mb-6">
            <p class="text-sm text-yellow-800"><strong>Warning:</strong> Downgrading will remove premium features from your account. This action takes effect immediately.</p>
        </div>
        
        <div class="flex gap-3">
            <button onclick="closeDowngradeModal()" class="flex-1 py-3 bg-gray-100 text-gray-700 font-medium rounded-xl hover:bg-gray-200 transition">
                Cancel
            </button>
            <button onclick="processDowngrade()" id="confirmDowngradeBtn" class="flex-1 py-3 bg-red-600 text-white font-bold rounded-xl hover:bg-red-700 transition">
                Yes, Downgrade
            </button>
        </div>
    </div>
</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';
const currentPlan = '<?= $currentPlan ?>';
let targetPlan = null;

function confirmDowngrade(plan) {
    if (plan === currentPlan) {
        alert('You are already on this plan.');
        return;
    }
    
    targetPlan = plan;
    const planName = plan.charAt(0).toUpperCase() + plan.slice(1);
    document.getElementById('downgradeMessage').innerHTML = `
        Downgrading will remove ${currentPlan === 'premium' ? 'Premium' : 'Standard'} features. 
        You will be moved to the <strong>${planName}</strong> plan.
    `;
    document.getElementById('downgradeModal').classList.remove('hidden');
    lucide.createIcons();
}

function closeDowngradeModal() {
    document.getElementById('downgradeModal').classList.add('hidden');
    targetPlan = null;
}

async function processDowngrade() {
    if (!targetPlan) return;
    
    const btn = document.getElementById('confirmDowngradeBtn');
    btn.disabled = true;
    btn.textContent = 'Processing...';
    
    try {
        const response = await fetch(`${BASE_PATH}/api/subscription/downgrade.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ plan: targetPlan })
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('Your plan has been downgraded successfully.');
            window.location.reload();
        } else {
            alert(result.message || 'Failed to downgrade. Please try again.');
        }
    } catch (error) {
        alert('An error occurred. Please try again.');
    } finally {
        btn.disabled = false;
        btn.textContent = 'Yes, Downgrade';
        closeDowngradeModal();
    }
}

lucide.createIcons();
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
