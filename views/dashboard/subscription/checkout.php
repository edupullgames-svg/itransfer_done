<?php
/**
 * Subscription Checkout Page
 * Supports Bank Transfer and Mobile Money payment methods
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/PlanHelper.php';

requireLogin();

$user = getCurrentUser();
$userId = $user['id'];
$selectedPlan = $_GET['plan'] ?? 'standard';

// Validate plan
$validPlans = ['standard', 'premium'];
if (!in_array($selectedPlan, $validPlans)) {
    $selectedPlan = 'standard';
}

// Plan details
$plans = [
    'standard' => [
        'name' => 'Standard',
        'price' => 100,
        'period' => 'month',
        'features' => [
            'Unlimited transfer posts',
            'Priority matching algorithm',
            'Unlimited messaging',
            'Email notifications',
            'Profile visibility boost'
        ]
    ],
    'premium' => [
        'name' => 'Premium',
        'price' => 200,
        'period' => 'month',
        'features' => [
            'Everything in Standard',
            'Secure Escrow payments',
            'Document upload & management',
            'Premium dashboard',
            'Verified badge',
            'Priority support'
        ]
    ]
];

$plan = $plans[$selectedPlan];

// Bank details - Updated to FNB Gold Business Account
$bankDetails = [
    'name' => 'iTransfer Namibia',
    'bank' => 'First National Bank (FNB)',
    'account_type' => 'Gold Business Account',
    'account_number' => '64290596378',
    'branch_code' => '281173',
    'swift_code' => 'FIRNNANX'
];

// Mobile money providers
$mobileProviders = [
    'fnb-ewallet' => 'FNB — eWallet',
    'bw-easywallet' => 'Bank Windhoek — EasyWallet',
    'sb-bluewallet' => 'Standard Bank — BlueWallet',
    'ned-nebmoney' => 'Nedbank — NebMoney'
];

$mobilePaymentNumber = '+264 81 457 4899';

// Generate reference suggestion
$referenceSuggestion = 'ITRANS-' . $userId . '-' . time();

require_once __DIR__ . '/../../partials/header.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Back Button -->
        <a href="<?= BASE_PATH ?>/dashboard/subscription" class="inline-flex items-center gap-2 text-gray-600 hover:text-gray-900 mb-6 transition">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Back to Plans
        </a>

        <div class="grid lg:grid-cols-3 gap-8">
            <!-- Checkout Form -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
                    <!-- Header -->
                    <div class="bg-gradient-to-r <?= $selectedPlan === 'premium' ? 'from-amber-500 to-orange-500' : 'from-blue-600 to-indigo-600' ?> p-6 text-white">
                        <h1 class="text-2xl font-bold">Complete Your Purchase</h1>
                        <p class="text-white/80 text-sm mt-1">Upgrade to <?= $plan['name'] ?> Plan</p>
                    </div>

                    <form id="checkoutForm" class="p-6 space-y-8" enctype="multipart/form-data">
                        <input type="hidden" name="plan" value="<?= $selectedPlan ?>">
                        <input type="hidden" name="amount" value="<?= $plan['price'] ?>">
                        
                        <!-- Step 1: Payment Method Selection -->
                        <div>
                            <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                                <span class="bg-blue-600 text-white w-6 h-6 rounded-full flex items-center justify-center text-sm">1</span>
                                Select Payment Method
                            </h2>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <!-- Bank Transfer -->
                                <label class="payment-method-option cursor-pointer">
                                    <input type="radio" name="payment_method" value="bank" class="sr-only peer" required>
                                    <div class="border-2 border-gray-200 rounded-xl p-4 peer-checked:border-blue-500 peer-checked:bg-blue-50 hover:border-blue-300 transition">
                                        <div class="flex items-center gap-3">
                                            <div class="bg-gray-100 peer-checked:bg-blue-200 p-2 rounded-lg">
                                                <i data-lucide="building-2" class="w-6 h-6 text-gray-600"></i>
                                            </div>
                                            <div>
                                                <p class="font-bold text-gray-900">Bank Transfer</p>
                                                <p class="text-xs text-gray-500">Direct deposit or EFT</p>
                                            </div>
                                        </div>
                                    </div>
                                </label>
                                
                                <!-- Mobile Money -->
                                <label class="payment-method-option cursor-pointer">
                                    <input type="radio" name="payment_method" value="mobile" class="sr-only peer">
                                    <div class="border-2 border-gray-200 rounded-xl p-4 peer-checked:border-blue-500 peer-checked:bg-blue-50 hover:border-blue-300 transition">
                                        <div class="flex items-center gap-3">
                                            <div class="bg-gray-100 peer-checked:bg-blue-200 p-2 rounded-lg">
                                                <i data-lucide="smartphone" class="w-6 h-6 text-gray-600"></i>
                                            </div>
                                            <div>
                                                <p class="font-bold text-gray-900">Mobile Money</p>
                                                <p class="text-xs text-gray-500">eWallet, EasyWallet, etc.</p>
                                            </div>
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Bank Transfer Details (shown when bank selected) -->
                        <div id="bankDetails" class="hidden">
                            <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                                <span class="bg-blue-600 text-white w-6 h-6 rounded-full flex items-center justify-center text-sm">2</span>
                                Bank Account Details
                            </h2>
                            
                            <div class="bg-gradient-to-r from-slate-900 to-slate-800 rounded-xl p-6 text-white mb-6">
                                <div class="flex items-center gap-2 mb-4">
                                    <i data-lucide="landmark" class="w-5 h-5 text-blue-400"></i>
                                    <span class="font-semibold">Make payment to:</span>
                                </div>
                                <div class="grid grid-cols-2 gap-4 text-sm">
                                    <div>
                                        <p class="text-slate-400">Account Name</p>
                                        <p class="font-bold text-white"><?= $bankDetails['name'] ?></p>
                                    </div>
                                    <div>
                                        <p class="text-slate-400">Bank</p>
                                        <p class="font-bold text-white"><?= $bankDetails['bank'] ?></p>
                                    </div>
                                    <div>
                                        <p class="text-slate-400">Account Number</p>
                                        <p class="font-bold text-blue-400 font-mono"><?= $bankDetails['account_number'] ?></p>
                                    </div>
                                    <div>
                                        <p class="text-slate-400">Branch Code</p>
                                        <p class="font-bold text-white font-mono"><?= $bankDetails['branch_code'] ?></p>
                                    </div>
                                </div>
                                <div class="mt-4 p-3 bg-blue-500/20 border border-blue-500/30 rounded-lg">
                                    <p class="text-blue-300 text-xs flex items-center gap-2">
                                        <i data-lucide="info" class="w-4 h-4"></i>
                                        Use this reference: <code class="bg-white/10 px-2 py-0.5 rounded font-mono"><?= $referenceSuggestion ?></code>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Mobile Money Provider (shown when mobile selected) -->
                        <div id="mobileDetails" class="hidden">
                            <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                                <span class="bg-blue-600 text-white w-6 h-6 rounded-full flex items-center justify-center text-sm">2</span>
                                Mobile Money Payment
                            </h2>
                            
                            <!-- Added Mobile Money payment instructions with phone number -->
                            <div class="bg-gradient-to-r from-green-600 to-emerald-600 rounded-xl p-6 text-white mb-6">
                                <div class="flex items-center gap-2 mb-4">
                                    <i data-lucide="smartphone" class="w-5 h-5 text-green-200"></i>
                                    <span class="font-semibold">Send Payment To:</span>
                                </div>
                                <div class="text-center py-4">
                                    <p class="text-green-200 text-sm mb-2">Mobile Money Number</p>
                                    <p class="text-3xl font-bold text-white font-mono tracking-wider"><?= $mobilePaymentNumber ?></p>
                                </div>
                                <div class="mt-4 p-4 bg-white/10 border border-white/20 rounded-lg">
                                    <p class="text-white font-semibold text-sm mb-2 flex items-center gap-2">
                                        <i data-lucide="alert-circle" class="w-4 h-4"></i>
                                        Important Instructions:
                                    </p>
                                    <ul class="text-green-100 text-sm space-y-1 list-disc list-inside">
                                        <li>Include your <strong>Full Name</strong> as the sender</li>
                                        <li>Include your <strong>Mobile Number</strong> in the reference</li>
                                        <li>Amount: <strong>N$<?= $plan['price'] ?></strong></li>
                                    </ul>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Select Your Provider</label>
                                <select name="provider" id="providerSelect" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-blue-500 focus:border-blue-500 transition">
                                    <option value="">-- Choose Provider --</option>
                                    <?php foreach ($mobileProviders as $key => $label): ?>
                                    <option value="<?= $key ?>"><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Provider confirmation banner -->
                            <div id="providerBanner" class="hidden bg-gradient-to-r from-green-500 to-emerald-600 text-white rounded-xl p-4 mb-4">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <i data-lucide="check-circle" class="w-5 h-5"></i>
                                        <span>You chose: <strong id="selectedProviderName"></strong></span>
                                    </div>
                                    <span class="font-bold">N$<?= $plan['price'] ?></span>
                                </div>
                            </div>
                            
                            <!-- Added Sender Name and Sender Mobile fields -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Sender's Name <span class="text-red-500">*</span></label>
                                    <input type="text" name="sender_name" id="senderName" placeholder="Full name of person who paid" required
                                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-blue-500 focus:border-blue-500 transition">
                                    <p class="text-xs text-gray-500 mt-1">Name of the person making the payment</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Sender's Mobile Number <span class="text-red-500">*</span></label>
                                    <input type="tel" name="sender_mobile" id="senderMobile" placeholder="+264 81 123 4567" required
                                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-blue-500 focus:border-blue-500 transition">
                                    <p class="text-xs text-gray-500 mt-1">Mobile number used for the payment</p>
                                </div>
                            </div>
                        </div>

                        <!-- Step 3: Payment Reference & POP Upload -->
                        <div id="uploadSection" class="hidden">
                            <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                                <span class="bg-blue-600 text-white w-6 h-6 rounded-full flex items-center justify-center text-sm">3</span>
                                Upload Proof of Payment
                            </h2>
                            
                            <div class="space-y-4">
                                <!-- Payment Reference -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Payment Reference <span class="text-red-500">*</span></label>
                                    <input type="text" name="payment_reference" id="paymentReference" value="<?= $referenceSuggestion ?>" required
                                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-blue-500 focus:border-blue-500 transition">
                                    <p class="text-xs text-gray-500 mt-1">The reference number from your payment receipt</p>
                                </div>
                                
                                <!-- POP Upload -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Proof of Payment <span class="text-red-500">*</span></label>
                                    <div class="border-2 border-dashed border-gray-300 rounded-xl p-6 text-center hover:border-blue-400 transition cursor-pointer" onclick="document.getElementById('popFile').click()">
                                        <input type="file" name="proof_of_payment" id="popFile" accept=".jpg,.jpeg,.png,.pdf" required class="hidden">
                                        <div id="uploadPlaceholder">
                                            <i data-lucide="upload-cloud" class="w-12 h-12 text-gray-400 mx-auto mb-3"></i>
                                            <p class="text-gray-600 font-medium">Click to upload or drag and drop</p>
                                            <p class="text-xs text-gray-400 mt-1">JPG, PNG or PDF (max 10MB)</p>
                                        </div>
                                        <div id="uploadPreview" class="hidden">
                                            <i data-lucide="file-check" class="w-12 h-12 text-green-500 mx-auto mb-3"></i>
                                            <p class="text-green-600 font-medium" id="fileName"></p>
                                            <p class="text-xs text-gray-500 mt-1">Click to change file</p>
                                        </div>
                                    </div>
                                    <!-- Upload progress -->
                                    <div id="uploadProgress" class="hidden mt-3">
                                        <div class="bg-gray-200 rounded-full h-2">
                                            <div id="progressBar" class="bg-blue-600 h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
                                        </div>
                                        <p class="text-xs text-gray-500 mt-1 text-center" id="progressText">Uploading...</p>
                                    </div>
                                </div>
                                
                                <!-- Notes -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes (Optional)</label>
                                    <textarea name="notes" id="paymentNotes" rows="3" placeholder="Any additional information about the payment...&#10;&#10;Example: Payment made by my spouse John Doe on my behalf."
                                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-blue-500 focus:border-blue-500 transition resize-none"></textarea>
                                    <p class="text-xs text-gray-500 mt-1">If someone else is paying on your behalf, please indicate here</p>
                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div id="submitSection" class="hidden">
                            <button type="submit" id="submitBtn" disabled
                                class="w-full py-4 bg-gradient-to-r <?= $selectedPlan === 'premium' ? 'from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600' : 'from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700' ?> text-white font-bold rounded-xl transition disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                                <i data-lucide="upload" class="w-5 h-5"></i>
                                Upload POP & Submit Payment
                            </button>
                            <p class="text-xs text-gray-500 text-center mt-3">
                                Your subscription will be activated within 24 hours after admin verification
                            </p>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Order Summary Sidebar -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 sticky top-8">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">Order Summary</h3>
                    
                    <!-- Plan Card -->
                    <div class="<?= $selectedPlan === 'premium' ? 'bg-gradient-to-r from-amber-50 to-orange-50 border-amber-200' : 'bg-blue-50 border-blue-200' ?> border rounded-xl p-4 mb-4">
                        <div class="flex items-center gap-3 mb-3">
                            <?php if ($selectedPlan === 'premium'): ?>
                            <div class="bg-gradient-to-br from-amber-400 to-orange-500 p-2 rounded-lg">
                                <i data-lucide="crown" class="w-5 h-5 text-white"></i>
                            </div>
                            <?php else: ?>
                            <div class="bg-blue-500 p-2 rounded-lg">
                                <i data-lucide="star" class="w-5 h-5 text-white"></i>
                            </div>
                            <?php endif; ?>
                            <div>
                                <p class="font-bold text-gray-900"><?= $plan['name'] ?> Plan</p>
                                <p class="text-xs text-gray-500">Monthly subscription</p>
                            </div>
                        </div>
                        <ul class="space-y-2">
                            <?php foreach (array_slice($plan['features'], 0, 4) as $feature): ?>
                            <li class="flex items-center gap-2 text-sm text-gray-600">
                                <i data-lucide="check" class="w-4 h-4 <?= $selectedPlan === 'premium' ? 'text-amber-500' : 'text-blue-500' ?>"></i>
                                <?= $feature ?>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    
                    <!-- Price Breakdown -->
                    <div class="border-t border-gray-200 pt-4 space-y-2">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600"><?= $plan['name'] ?> Plan</span>
                            <span class="text-gray-900">N$<?= $plan['price'] ?></span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Period</span>
                            <span class="text-gray-900">1 Month</span>
                        </div>
                    </div>
                    
                    <!-- Total -->
                    <div class="border-t border-gray-200 mt-4 pt-4">
                        <div class="flex justify-between items-center">
                            <span class="text-lg font-bold text-gray-900">Total</span>
                            <span class="text-2xl font-bold <?= $selectedPlan === 'premium' ? 'text-amber-600' : 'text-blue-600' ?>">N$<?= $plan['price'] ?></span>
                        </div>
                    </div>
                    
                    <!-- Security badges -->
                    <div class="mt-6 pt-4 border-t border-gray-100">
                        <div class="flex items-center gap-2 text-gray-500 text-xs">
                            <i data-lucide="shield-check" class="w-4 h-4 text-green-500"></i>
                            <span>Secure & Verified Payments</span>
                        </div>
                        <div class="flex items-center gap-2 text-gray-500 text-xs mt-2">
                            <i data-lucide="clock" class="w-4 h-4 text-blue-500"></i>
                            <span>Activation within 24 hours</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    lucide.createIcons();
    
    const form = document.getElementById('checkoutForm');
    const bankDetails = document.getElementById('bankDetails');
    const mobileDetails = document.getElementById('mobileDetails');
    const uploadSection = document.getElementById('uploadSection');
    const submitSection = document.getElementById('submitSection');
    const submitBtn = document.getElementById('submitBtn');
    const popFile = document.getElementById('popFile');
    const providerSelect = document.getElementById('providerSelect');
    const providerBanner = document.getElementById('providerBanner');
    
    // Payment method selection
    document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.value === 'bank') {
                bankDetails.classList.remove('hidden');
                mobileDetails.classList.add('hidden');
                // Remove required from mobile fields
                document.getElementById('senderName').removeAttribute('required');
                document.getElementById('senderMobile').removeAttribute('required');
            } else {
                mobileDetails.classList.remove('hidden');
                bankDetails.classList.add('hidden');
                // Add required to mobile fields
                document.getElementById('senderName').setAttribute('required', 'required');
                document.getElementById('senderMobile').setAttribute('required', 'required');
            }
            uploadSection.classList.remove('hidden');
            submitSection.classList.remove('hidden');
            lucide.createIcons();
            validateForm();
        });
    });
    
    // Provider selection
    if (providerSelect) {
        providerSelect.addEventListener('change', function() {
            if (this.value) {
                providerBanner.classList.remove('hidden');
                document.getElementById('selectedProviderName').textContent = this.options[this.selectedIndex].text;
            } else {
                providerBanner.classList.add('hidden');
            }
            lucide.createIcons();
            validateForm();
        });
    }
    
    // File upload preview
    popFile.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            const file = this.files[0];
            document.getElementById('uploadPlaceholder').classList.add('hidden');
            document.getElementById('uploadPreview').classList.remove('hidden');
            document.getElementById('fileName').textContent = file.name;
            lucide.createIcons();
            validateForm();
        }
    });
    
    // Form validation
    function validateForm() {
        const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
        const reference = document.getElementById('paymentReference').value.trim();
        const file = popFile.files[0];
        
        let valid = paymentMethod && reference && file;
        
        // Additional validation for mobile money
        if (paymentMethod && paymentMethod.value === 'mobile') {
            const senderName = document.getElementById('senderName').value.trim();
            const senderMobile = document.getElementById('senderMobile').value.trim();
            valid = valid && senderName && senderMobile;
        }
        
        submitBtn.disabled = !valid;
    }
    
    document.getElementById('paymentReference').addEventListener('input', validateForm);
    document.getElementById('senderName')?.addEventListener('input', validateForm);
    document.getElementById('senderMobile')?.addEventListener('input', validateForm);
    
    // Form submission
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i data-lucide="loader-2" class="w-5 h-5 animate-spin"></i> Processing...';
        lucide.createIcons();
        
        const formData = new FormData(form);
        
        try {
            const response = await fetch('<?= BASE_PATH ?>/api/subscription/checkout.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                // Redirect to confirmation
                window.location.href = '<?= BASE_PATH ?>/subscription/confirmation?payment_id=' + result.payment_id;
            } else {
                alert(result.message || 'Payment submission failed. Please try again.');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i data-lucide="upload" class="w-5 h-5"></i> Upload POP & Submit Payment';
                lucide.createIcons();
            }
        } catch (error) {
            console.error('Error:', error);
            alert('An error occurred. Please try again.');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i data-lucide="upload" class="w-5 h-5"></i> Upload POP & Submit Payment';
            lucide.createIcons();
        }
    });
});
</script>

<?php require_once __DIR__ . '/../../partials/footer.php'; ?>
