<?php require_once __DIR__ . '/partials/header.php'; ?>

<div class="min-h-screen bg-gradient-to-b from-gray-50 to-white">
    <!-- Hero Section -->
    <div class="bg-gradient-to-br from-blue-900 to-blue-800 text-white py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Transparent Pricing, No Hidden Fees</h1>
            <p class="text-xl text-blue-100 max-w-3xl mx-auto">
                Choose the plan that fits your career goals. Switch or cancel anytime.
            </p>
        </div>
    </div>

    <!-- Pricing Cards -->
    <div class="py-16 -mt-12 relative z-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid md:grid-cols-3 gap-8">
                <!-- Free Plan -->
                <div class="bg-white border border-gray-200 rounded-3xl p-8 hover:shadow-xl transition-all hover:-translate-y-1 flex flex-col">
                    <div class="mb-6">
                        <h3 class="text-2xl font-bold text-gray-900 mb-2">Free</h3>
                        <div class="text-5xl font-bold text-blue-900 mb-2">N$ 0</div>
                        <p class="text-gray-600">For teachers exploring options</p>
                    </div>
                    
                    <ul class="space-y-4 mb-8 flex-grow">
                        <li class="flex items-start text-gray-400">
                            <i data-lucide="x-circle" class="w-5 h-5 mr-3 mt-0.5 flex-shrink-0"></i>
                            <span>Can't view matches</span>
                        </li>
                        <li class="flex items-start text-gray-700">
                            <i data-lucide="check-circle" class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0"></i>
                            <span>Basic browsing</span>
                        </li>
                        <li class="flex items-start text-gray-700">
                            <i data-lucide="check-circle" class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0"></i>
                            <span>Limited messaging</span>
                        </li>
                        <li class="flex items-start text-gray-400">
                            <i data-lucide="x-circle" class="w-5 h-5 mr-3 mt-0.5 flex-shrink-0"></i>
                            <span>No priority matching</span>
                        </li>
                        <li class="flex items-start text-gray-400">
                            <i data-lucide="x-circle" class="w-5 h-5 mr-3 mt-0.5 flex-shrink-0"></i>
                            <span>No email support</span>
                        </li>
                    </ul>
                    
                    <a href="<?= BASE_PATH ?>/register?plan=free" class="block w-full py-4 px-6 bg-gray-100 text-gray-900 font-bold rounded-xl text-center hover:bg-gray-200 transition">
                        Get Started Free
                    </a>
                </div>

                <!-- Standard Plan -->
                <div class="bg-white border border-gray-200 rounded-3xl p-8 hover:shadow-xl transition-all hover:-translate-y-1 flex flex-col">
                    <div class="mb-6">
                        <h3 class="text-2xl font-bold text-gray-900 mb-2">Standard</h3>
                        <div class="flex items-baseline gap-2 mb-2">
                            <span class="text-5xl font-bold text-blue-900">N$ 100</span>
                            <span class="text-gray-500 font-medium">/month</span>
                        </div>
                        <p class="text-gray-600">For active job seekers</p>
                    </div>
                    
                    <ul class="space-y-4 mb-8 flex-grow">
                        <li class="flex items-start text-gray-700">
                            <i data-lucide="check-circle" class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0"></i>
                            <span>50 profile views/month</span>
                        </li>
                        <li class="flex items-start text-gray-700">
                            <i data-lucide="check-circle" class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0"></i>
                            <span>More visibility</span>
                        </li>
                        <li class="flex items-start text-gray-700">
                            <i data-lucide="check-circle" class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0"></i>
                            <span>Normal messaging</span>
                        </li>
                        <li class="flex items-start text-gray-700">
                            <i data-lucide="check-circle" class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0"></i>
                            <span>Email support</span>
                        </li>
                    </ul>
                    
                    <a href="<?= BASE_PATH ?>/register?plan=standard" class="block w-full py-4 px-6 bg-blue-900 text-white font-bold rounded-xl text-center hover:bg-blue-800 transition">
                        Get Started
                    </a>
                </div>

                <!-- Premium Plan - Most Popular -->
                <div class="bg-white border-2 border-blue-900 rounded-3xl p-8 relative shadow-2xl transform md:scale-105 z-20 flex flex-col">
                    <div class="absolute -top-4 left-1/2 transform -translate-x-1/2">
                        <span class="bg-blue-900 text-white text-sm font-bold px-6 py-2 rounded-full uppercase tracking-wide shadow-lg">
                            Most Popular
                        </span>
                    </div>
                    
                    <div class="mb-6 mt-2">
                        <h3 class="text-2xl font-bold text-gray-900 mb-2">Premium</h3>
                        <div class="flex items-baseline gap-2 mb-2">
                            <span class="text-5xl font-bold text-blue-900">N$ 200</span>
                            <span class="text-gray-500 font-medium">/month</span>
                        </div>
                        <p class="text-gray-600">For serious career movers</p>
                    </div>
                    
                    <ul class="space-y-4 mb-8 flex-grow">
                        <li class="flex items-start text-gray-800 font-medium">
                            <i data-lucide="check-circle" class="w-5 h-5 text-blue-600 mr-3 mt-0.5 flex-shrink-0"></i>
                            <span>Unlimited views</span>
                        </li>
                        <li class="flex items-start text-gray-800 font-medium">
                            <i data-lucide="check-circle" class="w-5 h-5 text-blue-600 mr-3 mt-0.5 flex-shrink-0"></i>
                            <span>Priority matching</span>
                        </li>
                        <li class="flex items-start text-gray-800 font-medium">
                            <i data-lucide="check-circle" class="w-5 h-5 text-blue-600 mr-3 mt-0.5 flex-shrink-0"></i>
                            <span>Featured profile</span>
                        </li>
                        <li class="flex items-start text-gray-800 font-medium">
                            <i data-lucide="check-circle" class="w-5 h-5 text-blue-600 mr-3 mt-0.5 flex-shrink-0"></i>
                            <span>Full messaging</span>
                        </li>
                        <li class="flex items-start text-gray-800 font-medium">
                            <i data-lucide="check-circle" class="w-5 h-5 text-blue-600 mr-3 mt-0.5 flex-shrink-0"></i>
                            <span>Early access</span>
                        </li>
                    </ul>
                    
                    <a href="<?= BASE_PATH ?>/register?plan=premium" class="block w-full py-4 px-6 bg-blue-900 text-white font-bold rounded-xl text-center hover:bg-blue-800 transition shadow-xl">
                        Start Premium
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- FAQ Section -->
    <div class="py-16 bg-gray-50">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl font-bold text-gray-900 mb-12 text-center">Frequently Asked Questions</h2>
            
            <div class="space-y-6">
                <div class="bg-white rounded-xl p-6 shadow-sm">
                    <h3 class="font-bold text-lg text-gray-900 mb-2">Can I switch plans anytime?</h3>
                    <p class="text-gray-600">Yes! Upgrade or downgrade your plan at any time. Changes take effect immediately.</p>
                </div>
                
                <div class="bg-white rounded-xl p-6 shadow-sm">
                    <h3 class="font-bold text-lg text-gray-900 mb-2">What payment methods do you accept?</h3>
                    <p class="text-gray-600">We accept bank transfers, mobile money (MTN, TN Mobile), and debit/credit cards.</p>
                </div>
                
                <div class="bg-white rounded-xl p-6 shadow-sm">
                    <h3 class="font-bold text-lg text-gray-900 mb-2">Is there a contract or commitment?</h3>
                    <p class="text-gray-600">No contracts required. Pay month-to-month and cancel anytime with no penalties.</p>
                </div>
                
                <div class="bg-white rounded-xl p-6 shadow-sm">
                    <h3 class="font-bold text-lg text-gray-900 mb-2">How long does Featured Listing last?</h3>
                    <p class="text-gray-600">Featured status lasts for 7 days. You can renew it weekly to maintain top placement.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- CTA Section -->
    <div class="py-20 bg-blue-900 text-white">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-3xl md:text-4xl font-bold mb-6">Ready to Find Your Perfect Match?</h2>
            <p class="text-xl text-blue-100 mb-8">Join thousands of Namibian educators making career moves.</p>
            <a href="<?= BASE_PATH ?>/register" class="inline-flex items-center bg-yellow-500 text-blue-900 px-8 py-4 rounded-full font-bold text-lg hover:bg-yellow-400 transition-all shadow-lg">
                Get Started Now
                <i data-lucide="arrow-right" class="ml-2 w-5 h-5"></i>
            </a>
        </div>
    </div>
</div>

<script>
    lucide.createIcons();
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
