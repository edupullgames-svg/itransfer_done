<?php
/**
 * Help & Support Page
 * Comprehensive help center with FAQs, contact options, and support resources
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/DashboardTheme.php';

requireLogin();

$user = getCurrentUser();
$userId = $user['id'];

// Get plan info for theme
$selectedPlan = PlanHelper::getSelectedPlan($pdo, $userId);
$theme = DashboardTheme::getTheme($selectedPlan);
$isPremium = ($selectedPlan === 'premium' || $selectedPlan === 'ultimate');
$isStandard = ($selectedPlan === 'standard');

$pageTitle = 'Help & Support - iTransfer Namibia';
require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen <?= $theme['bg'] ?> pb-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col lg:flex-row gap-8">
            <!-- Left Sidebar -->
            <div class="hidden lg:block w-64 shrink-0">
                <div class="sticky top-24 space-y-6">
                    <?php require_once __DIR__ . '/../partials/sidebar.php'; ?>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="flex-1 min-w-0 space-y-6">
                
                <!-- Header Section -->
                <div class="<?= $theme['card'] ?> rounded-2xl shadow-lg border p-8">
                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-14 h-14 <?= $isPremium ? 'bg-amber-500/10' : ($isStandard ? 'bg-blue-500/10' : 'bg-gray-500/10') ?> rounded-xl flex items-center justify-center">
                            <i data-lucide="help-circle" class="w-7 h-7 <?= $theme['accentText'] ?>"></i>
                        </div>
                        <div>
                            <h1 class="text-3xl font-bold <?= $theme['text'] ?>">Help & Support</h1>
                            <p class="<?= $theme['textMuted'] ?> text-sm mt-1">Get answers and assistance for using iTransfer Namibia</p>
                        </div>
                    </div>
                </div>

                <!-- Quick Contact Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <a href="mailto:support@itransfernamibia.com" class="<?= $theme['card'] ?> border rounded-xl p-6 <?= $theme['cardHover'] ?> transition-all group">
                        <div class="w-12 h-12 <?= $isPremium ? 'bg-amber-500/10' : ($isStandard ? 'bg-blue-500/10' : 'bg-gray-500/10') ?> rounded-lg flex items-center justify-center mb-4">
                            <i data-lucide="mail" class="w-6 h-6 <?= $theme['accentText'] ?>"></i>
                        </div>
                        <h3 class="font-bold <?= $theme['text'] ?> mb-2">Email Support</h3>
                        <p class="text-sm <?= $theme['textMuted'] ?>">support@itransfernamibia.com</p>
                        <p class="text-xs <?= $theme['textMuted'] ?> mt-2">Response within 24 hours</p>
                    </a>

                    <a href="tel:+264812345678" class="<?= $theme['card'] ?> border rounded-xl p-6 <?= $theme['cardHover'] ?> transition-all group">
                        <div class="w-12 h-12 <?= $isPremium ? 'bg-green-500/10' : ($isStandard ? 'bg-indigo-500/10' : 'bg-gray-500/10') ?> rounded-lg flex items-center justify-center mb-4">
                            <i data-lucide="phone" class="w-6 h-6 <?= $isPremium ? 'text-green-400' : ($isStandard ? 'text-indigo-500' : 'text-gray-600') ?>"></i>
                        </div>
                        <h3 class="font-bold <?= $theme['text'] ?> mb-2">Phone Support</h3>
                        <p class="text-sm <?= $theme['textMuted'] ?>">+264 81 234 5678</p>
                        <p class="text-xs <?= $theme['textMuted'] ?> mt-2">Mon-Fri: 8AM - 5PM</p>
                    </a>

                    <a href="#faq" class="<?= $theme['card'] ?> border rounded-xl p-6 <?= $theme['cardHover'] ?> transition-all group">
                        <div class="w-12 h-12 <?= $isPremium ? 'bg-purple-500/10' : ($isStandard ? 'bg-cyan-500/10' : 'bg-gray-500/10') ?> rounded-lg flex items-center justify-center mb-4">
                            <i data-lucide="message-square" class="w-6 h-6 <?= $isPremium ? 'text-purple-400' : ($isStandard ? 'text-cyan-500' : 'text-gray-600') ?>"></i>
                        </div>
                        <h3 class="font-bold <?= $theme['text'] ?> mb-2">Browse FAQs</h3>
                        <p class="text-sm <?= $theme['textMuted'] ?>">Find quick answers</p>
                        <p class="text-xs <?= $theme['textMuted'] ?> mt-2">Instant help available</p>
                    </a>
                </div>

                <!-- Frequently Asked Questions -->
                <div id="faq" class="<?= $theme['card'] ?> border rounded-xl p-6">
                    <h2 class="text-2xl font-bold <?= $theme['text'] ?> mb-6">Frequently Asked Questions</h2>
                    
                    <div class="space-y-4">
                        <!-- FAQ Item 1 -->
                        <div class="border-b <?= $theme['border'] ?> pb-4">
                            <button onclick="toggleFAQ(1)" class="w-full flex items-start justify-between gap-4 text-left group">
                                <div>
                                    <h3 class="font-bold <?= $theme['text'] ?> mb-2">How do I create a transfer request?</h3>
                                    <div id="faq-1" class="hidden <?= $theme['textMuted'] ?> text-sm mt-2 leading-relaxed">
                                        <p>To create a transfer request:</p>
                                        <ol class="list-decimal list-inside mt-2 space-y-1">
                                            <li>Click the "Create Request" button in your dashboard</li>
                                            <li>Fill in your current school and desired location details</li>
                                            <li>Provide reasons for your transfer request</li>
                                            <li>Upload required documents (CV, ID copy, qualifications)</li>
                                            <li>Review and submit your request</li>
                                        </ol>
                                        <p class="mt-2">Your request will be reviewed and activated within 24-48 hours.</p>
                                    </div>
                                </div>
                                <i data-lucide="chevron-down" class="w-5 h-5 <?= $theme['textMuted'] ?> transition-transform duration-200" id="icon-1"></i>
                            </button>
                        </div>

                        <!-- FAQ Item 2 -->
                        <div class="border-b <?= $theme['border'] ?> pb-4">
                            <button onclick="toggleFAQ(2)" class="w-full flex items-start justify-between gap-4 text-left group">
                                <div>
                                    <h3 class="font-bold <?= $theme['text'] ?> mb-2">How does the matching system work?</h3>
                                    <div id="faq-2" class="hidden <?= $theme['textMuted'] ?> text-sm mt-2 leading-relaxed">
                                        <p>Our intelligent matching algorithm analyzes:</p>
                                        <ul class="list-disc list-inside mt-2 space-y-1">
                                            <li>Geographic location preferences (current vs desired)</li>
                                            <li>Subject specialization compatibility</li>
                                            <li>School type and experience level</li>
                                            <li>Teaching phase and role requirements</li>
                                        </ul>
                                        <p class="mt-2">You'll receive match notifications when compatible teachers are found. Standard and Premium users get priority matching.</p>
                                    </div>
                                </div>
                                <i data-lucide="chevron-down" class="w-5 h-5 <?= $theme['textMuted'] ?> transition-transform duration-200" id="icon-2"></i>
                            </button>
                        </div>

                        <!-- FAQ Item 3 -->
                        <div class="border-b <?= $theme['border'] ?> pb-4">
                            <button onclick="toggleFAQ(3)" class="w-full flex items-start justify-between gap-4 text-left group">
                                <div>
                                    <h3 class="font-bold <?= $theme['text'] ?> mb-2">What documents do I need to upload?</h3>
                                    <div id="faq-3" class="hidden <?= $theme['textMuted'] ?> text-sm mt-2 leading-relaxed">
                                        <p>Required documents include:</p>
                                        <ul class="list-disc list-inside mt-2 space-y-1">
                                            <li><strong>Curriculum Vitae (CV)</strong> - Updated teaching CV</li>
                                            <li><strong>ID Copy</strong> - Valid Namibian ID or passport</li>
                                            <li><strong>Qualifications</strong> - Teaching certificates and degrees</li>
                                            <li><strong>Proof of Employment</strong> - Current school employment letter</li>
                                        </ul>
                                        <p class="mt-2">Optional: Transfer request letter from your principal. All documents should be in PDF or image format (max 5MB each).</p>
                                    </div>
                                </div>
                                <i data-lucide="chevron-down" class="w-5 h-5 <?= $theme['textMuted'] ?> transition-transform duration-200" id="icon-3"></i>
                            </button>
                        </div>

                        <!-- FAQ Item 4 -->
                        <div class="border-b <?= $theme['border'] ?> pb-4">
                            <button onclick="toggleFAQ(4)" class="w-full flex items-start justify-between gap-4 text-left group">
                                <div>
                                    <h3 class="font-bold <?= $theme['text'] ?> mb-2">What are the differences between Free, Standard, and Premium plans?</h3>
                                    <div id="faq-4" class="hidden <?= $theme['textMuted'] ?> text-sm mt-2 leading-relaxed">
                                        <div class="space-y-3">
                                            <div>
                                                <p class="font-semibold text-gray-600">Free Plan:</p>
                                                <p>1 transfer request ever, 14-day duration, 5 transfer views, 5 messages/day</p>
                                            </div>
                                            <div>
                                                <p class="font-semibold text-blue-600">Standard Plan (N$100/month):</p>
                                                <p>Unlimited monthly requests, 5 active max, 30-day duration, unlimited views, priority matching, saved searches</p>
                                            </div>
                                            <div>
                                                <p class="font-semibold text-amber-600">Premium Plan (N$200/month):</p>
                                                <p>Everything in Standard plus: 90-day duration, escrow & secure offers, featured listings, priority support</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <i data-lucide="chevron-down" class="w-5 h-5 <?= $theme['textMuted'] ?> transition-transform duration-200" id="icon-4"></i>
                            </button>
                        </div>

                        <!-- FAQ Item 5 -->
                        <div class="border-b <?= $theme['border'] ?> pb-4">
                            <button onclick="toggleFAQ(5)" class="w-full flex items-start justify-between gap-4 text-left group">
                                <div>
                                    <h3 class="font-bold <?= $theme['text'] ?> mb-2">How do I communicate with potential matches?</h3>
                                    <div id="faq-5" class="hidden <?= $theme['textMuted'] ?> text-sm mt-2 leading-relaxed">
                                        <p>Once you have a match:</p>
                                        <ol class="list-decimal list-inside mt-2 space-y-1">
                                            <li>Go to your "Matches" page to view compatible teachers</li>
                                            <li>Click on a match profile to view their details</li>
                                            <li>Click "Start Chat" to send a message</li>
                                            <li>You'll receive notifications for new messages</li>
                                        </ol>
                                        <p class="mt-2">Free users are limited to 5 messages per day. Upgrade to Standard or Premium for unlimited messaging.</p>
                                    </div>
                                </div>
                                <i data-lucide="chevron-down" class="w-5 h-5 <?= $theme['textMuted'] ?> transition-transform duration-200" id="icon-5"></i>
                            </button>
                        </div>

                        <!-- FAQ Item 6 -->
                        <div class="pb-4">
                            <button onclick="toggleFAQ(6)" class="w-full flex items-start justify-between gap-4 text-left group">
                                <div>
                                    <h3 class="font-bold <?= $theme['text'] ?> mb-2">How do I upgrade my plan?</h3>
                                    <div id="faq-6" class="hidden <?= $theme['textMuted'] ?> text-sm mt-2 leading-relaxed">
                                        <p>To upgrade your subscription:</p>
                                        <ol class="list-decimal list-inside mt-2 space-y-1">
                                            <li>Go to "Subscription" in your navigation menu</li>
                                            <li>Choose between Standard (N$100/month) or Premium (N$200/month)</li>
                                            <li>Complete payment via bank transfer or direct deposit</li>
                                            <li>Upload proof of payment</li>
                                            <li>Your account will be upgraded within 24 hours after verification</li>
                                        </ol>
                                        <p class="mt-2">Contact support if you need assistance with payment or have questions about plans.</p>
                                    </div>
                                </div>
                                <i data-lucide="chevron-down" class="w-5 h-5 <?= $theme['textMuted'] ?> transition-transform duration-200" id="icon-6"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Contact Form -->
                <div class="<?= $theme['card'] ?> border rounded-xl p-6">
                    <h2 class="text-2xl font-bold <?= $theme['text'] ?> mb-6">Still Need Help?</h2>
                    <p class="<?= $theme['textMuted'] ?> mb-6">Send us a message and we'll get back to you as soon as possible.</p>
                    
                    <form action="<?= BASE_PATH ?>/api/support/submit" method="POST" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium <?= $theme['text'] ?> mb-2">Subject</label>
                            <input type="text" name="subject" required class="w-full px-4 py-2 <?= $isPremium ? 'bg-slate-800 border-slate-700 text-white' : 'bg-white border-gray-300 text-gray-900' ?> border rounded-lg focus:ring-2 <?= $isPremium ? 'focus:ring-amber-500' : ($isStandard ? 'focus:ring-blue-500' : 'focus:ring-gray-500') ?> focus:border-transparent outline-none">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium <?= $theme['text'] ?> mb-2">Category</label>
                            <select name="category" required class="w-full px-4 py-2 <?= $isPremium ? 'bg-slate-800 border-slate-700 text-white' : 'bg-white border-gray-300 text-gray-900' ?> border rounded-lg focus:ring-2 <?= $isPremium ? 'focus:ring-amber-500' : ($isStandard ? 'focus:ring-blue-500' : 'focus:ring-gray-500') ?> focus:border-transparent outline-none">
                                <option value="">Select a category...</option>
                                <option value="account">Account & Profile</option>
                                <option value="transfer">Transfer Requests</option>
                                <option value="matching">Matching & Connections</option>
                                <option value="payment">Payment & Billing</option>
                                <option value="technical">Technical Issue</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium <?= $theme['text'] ?> mb-2">Message</label>
                            <textarea name="message" required rows="6" class="w-full px-4 py-2 <?= $isPremium ? 'bg-slate-800 border-slate-700 text-white' : 'bg-white border-gray-300 text-gray-900' ?> border rounded-lg focus:ring-2 <?= $isPremium ? 'focus:ring-amber-500' : ($isStandard ? 'focus:ring-blue-500' : 'focus:ring-gray-500') ?> focus:border-transparent outline-none resize-none"></textarea>
                        </div>
                        
                        <button type="submit" class="w-full px-6 py-3 <?= $isPremium ? 'bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600' : ($isStandard ? 'bg-gradient-to-r from-blue-500 to-indigo-500 hover:from-blue-600 hover:to-indigo-600' : 'bg-gradient-to-r from-gray-600 to-gray-700 hover:from-gray-700 hover:to-gray-800') ?> text-white font-bold rounded-lg transition-all shadow-md hover:shadow-lg">
                            Send Message
                        </button>
                    </form>
                </div>

                <!-- Additional Resources -->
                <div class="<?= $theme['card'] ?> border rounded-xl p-6">
                    <h2 class="text-2xl font-bold <?= $theme['text'] ?> mb-4">Additional Resources</h2>
                    <div class="space-y-3">
                        <a href="<?= BASE_PATH ?>/about" class="flex items-center gap-3 p-3 <?= $isPremium ? 'hover:bg-slate-800' : ($isStandard ? 'hover:bg-blue-50' : 'hover:bg-gray-50') ?> rounded-lg transition-colors">
                            <i data-lucide="info" class="w-5 h-5 <?= $theme['accentText'] ?>"></i>
                            <span class="<?= $theme['text'] ?>">About iTransfer Namibia</span>
                        </a>
                        <a href="<?= BASE_PATH ?>/terms" class="flex items-center gap-3 p-3 <?= $isPremium ? 'hover:bg-slate-800' : ($isStandard ? 'hover:bg-blue-50' : 'hover:bg-gray-50') ?> rounded-lg transition-colors">
                            <i data-lucide="file-text" class="w-5 h-5 <?= $theme['accentText'] ?>"></i>
                            <span class="<?= $theme['text'] ?>">Terms of Service</span>
                        </a>
                        <a href="<?= BASE_PATH ?>/privacy" class="flex items-center gap-3 p-3 <?= $isPremium ? 'hover:bg-slate-800' : ($isStandard ? 'hover:bg-blue-50' : 'hover:bg-gray-50') ?> rounded-lg transition-colors">
                            <i data-lucide="shield" class="w-5 h-5 <?= $theme['accentText'] ?>"></i>
                            <span class="<?= $theme['text'] ?>">Privacy Policy</span>
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
function toggleFAQ(id) {
    const content = document.getElementById(`faq-${id}`);
    const icon = document.getElementById(`icon-${id}`);
    
    if (content.classList.contains('hidden')) {
        content.classList.remove('hidden');
        icon.style.transform = 'rotate(180deg)';
    } else {
        content.classList.add('hidden');
        icon.style.transform = 'rotate(0deg)';
    }
}
</script>

<?php require_once __DIR__ . '/../partials/dashboard-footer.php'; ?>
