<?php require 'partials/header.php'; ?>

<div class="bg-gray-50">
    <!-- Hero Section -->
    <div class="bg-gradient-to-br from-blue-900 via-blue-800 to-blue-900 text-white py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">About iTransfer Namibia</h1>
            <p class="text-xl text-blue-100 max-w-3xl mx-auto">Namibia's first dedicated digital platform designed to simplify school-to-school transfer opportunities for Teachers, HODs, and Principals.</p>
        </div>
    </div>

    <!-- Live Statistics Section -->
    <div class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl font-bold text-gray-900 mb-12 text-center">Platform Statistics</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6" id="stats-container">
                <!-- Stats will be loaded dynamically -->
                <div class="bg-gradient-to-br from-blue-50 to-blue-100 p-6 rounded-2xl text-center border border-blue-200 shadow-sm">
                    <i data-lucide="users" class="w-12 h-12 text-blue-900 mx-auto mb-3"></i>
                    <div class="text-4xl font-bold text-blue-900 mb-2 counter" data-target="0">0</div>
                    <div class="text-sm font-medium text-blue-700">Registered Teachers</div>
                </div>
                <div class="bg-gradient-to-br from-orange-50 to-orange-100 p-6 rounded-2xl text-center border border-orange-200 shadow-sm">
                    <i data-lucide="briefcase" class="w-12 h-12 text-orange-900 mx-auto mb-3"></i>
                    <div class="text-4xl font-bold text-orange-900 mb-2 counter" data-target="0">0</div>
                    <div class="text-sm font-medium text-orange-700">Registered HODs</div>
                </div>
                <div class="bg-gradient-to-br from-green-50 to-green-100 p-6 rounded-2xl text-center border border-green-200 shadow-sm">
                    <i data-lucide="graduation-cap" class="w-12 h-12 text-green-900 mx-auto mb-3"></i>
                    <div class="text-4xl font-bold text-green-900 mb-2 counter" data-target="0">0</div>
                    <div class="text-sm font-medium text-green-700">Registered Principals</div>
                </div>
                <div class="bg-gradient-to-br from-purple-50 to-purple-100 p-6 rounded-2xl text-center border border-purple-200 shadow-sm">
                    <i data-lucide="map-pin" class="w-12 h-12 text-purple-900 mx-auto mb-3"></i>
                    <div class="text-4xl font-bold text-purple-900 mb-2 counter" data-target="0">0</div>
                    <div class="text-sm font-medium text-purple-700">Regions Covered</div>
                </div>
                <div class="bg-gradient-to-br from-indigo-50 to-indigo-100 p-6 rounded-2xl text-center border border-indigo-200 shadow-sm">
                    <i data-lucide="file-text" class="w-12 h-12 text-indigo-900 mx-auto mb-3"></i>
                    <div class="text-4xl font-bold text-indigo-900 mb-2 counter" data-target="0">0</div>
                    <div class="text-sm font-medium text-indigo-700">Transfer Requests Posted</div>
                </div>
                <div class="bg-gradient-to-br from-teal-50 to-teal-100 p-6 rounded-2xl text-center border border-teal-200 shadow-sm">
                    <i data-lucide="check-circle" class="w-12 h-12 text-teal-900 mx-auto mb-3"></i>
                    <div class="text-4xl font-bold text-teal-900 mb-2 counter" data-target="0">0</div>
                    <div class="text-sm font-medium text-teal-700">Successful Transfers</div>
                </div>
                <div class="bg-gradient-to-br from-rose-50 to-rose-100 p-6 rounded-2xl text-center border border-rose-200 shadow-sm">
                    <i data-lucide="star" class="w-12 h-12 text-rose-900 mx-auto mb-3"></i>
                    <div class="text-4xl font-bold text-rose-900 mb-2 counter" data-target="0">0</div>
                    <div class="text-sm font-medium text-rose-700">Active Featured Listings</div>
                </div>
                <div class="bg-gradient-to-br from-amber-50 to-amber-100 p-6 rounded-2xl text-center border border-amber-200 shadow-sm">
                    <i data-lucide="trending-up" class="w-12 h-12 text-amber-900 mx-auto mb-3"></i>
                    <div class="text-4xl font-bold text-amber-900 mb-2 counter" data-target="0">0</div>
                    <div class="text-sm font-medium text-amber-700">Active Requests</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Who We Are -->
    <div class="py-16 bg-gray-50">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl font-bold text-gray-900 mb-8 text-center">Who We Are</h2>
            <div class="prose prose-lg max-w-none text-gray-600 space-y-4 text-center">
                <p>iTransfer is Namibia's first dedicated digital platform designed to simplify school-to-school transfer opportunities for Teachers, HODs, and Principals.</p>
                <p>Our goal is to remove manual paperwork, reduce delays, and make transfers transparent and stress-free.</p>
                <p class="font-semibold text-gray-900">We believe:</p>
                <ul class="list-none space-y-2">
                    <li>✓ Transfers should be easy</li>
                    <li>✓ Educators deserve better mobility</li>
                    <li>✓ Technology can solve delays and inefficiencies</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- What We Do -->
    <div class="py-16 bg-white">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl font-bold text-gray-900 mb-8 text-center">What We Do</h2>
            <div class="grid md:grid-cols-2 gap-6">
                <div class="flex items-start space-x-4">
                    <div class="flex-shrink-0">
                        <i data-lucide="link" class="w-8 h-8 text-blue-900"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900 mb-2">Connect Educators</h3>
                        <p class="text-gray-600">Based on region, subject, and availability</p>
                    </div>
                </div>
                <div class="flex items-start space-x-4">
                    <div class="flex-shrink-0">
                        <i data-lucide="shield-check" class="w-8 h-8 text-blue-900"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900 mb-2">Verified Postings</h3>
                        <p class="text-gray-600">Offer verified transfer postings</p>
                    </div>
                </div>
                <div class="flex items-start space-x-4">
                    <div class="flex-shrink-0">
                        <i data-lucide="bell" class="w-8 h-8 text-blue-900"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900 mb-2">Real-time Notifications</h3>
                        <p class="text-gray-600">Provide real-time notifications</p>
                    </div>
                </div>
                <div class="flex items-start space-x-4">
                    <div class="flex-shrink-0">
                        <i data-lucide="crown" class="w-8 h-8 text-blue-900"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900 mb-2">Premium Plans</h3>
                        <p class="text-gray-600">Support Free and Premium Plans</p>
                    </div>
                </div>
                <div class="flex items-start space-x-4">
                    <div class="flex-shrink-0">
                        <i data-lucide="eye" class="w-8 h-8 text-blue-900"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900 mb-2">Visibility</h3>
                        <p class="text-gray-600">Give educators visibility and fair opportunities</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mission & Vision -->
    <div class="py-16 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid md:grid-cols-2 gap-12">
                <div class="bg-white p-8 rounded-2xl shadow-lg border border-gray-100">
                    <div class="w-16 h-16 bg-blue-100 rounded-2xl flex items-center justify-center mb-6">
                        <i data-lucide="target" class="w-8 h-8 text-blue-900"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-4">Our Mission</h2>
                    <p class="text-gray-600 leading-relaxed">To empower educators with a transparent, digital, and efficient platform that simplifies transfers and improves their career flexibility.</p>
                </div>
                <div class="bg-white p-8 rounded-2xl shadow-lg border border-gray-100">
                    <div class="w-16 h-16 bg-blue-100 rounded-2xl flex items-center justify-center mb-6">
                        <i data-lucide="eye" class="w-8 h-8 text-blue-900"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-4">Our Vision</h2>
                    <p class="text-gray-600 leading-relaxed">To become Namibia's most trusted digital system supporting school-to-school transfers nationwide.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Core Values -->
    <div class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl font-bold text-gray-900 mb-12 text-center">Core Values</h2>
            <div class="grid md:grid-cols-5 gap-8">
                <div class="text-center">
                    <div class="w-16 h-16 bg-blue-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <i data-lucide="shield-check" class="w-8 h-8 text-blue-900"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Transparency</h3>
                    <p class="text-gray-600">Clear processes and open communication</p>
                </div>
                <div class="text-center">
                    <div class="w-16 h-16 bg-blue-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <i data-lucide="zap" class="w-8 h-8 text-blue-900"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Efficiency</h3>
                    <p class="text-gray-600">Streamlined processes that save time</p>
                </div>
                <div class="text-center">
                    <div class="w-16 h-16 bg-blue-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <i data-lucide="scale" class="w-8 h-8 text-blue-900"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Fairness</h3>
                    <p class="text-gray-600">Equal opportunities for all educators</p>
                </div>
                <div class="text-center">
                    <div class="w-16 h-16 bg-blue-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <i data-lucide="lightbulb" class="w-8 h-8 text-blue-900"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Innovation</h3>
                    <p class="text-gray-600">Leveraging technology for better solutions</p>
                </div>
                <div class="text-center">
                    <div class="w-16 h-16 bg-blue-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <i data-lucide="lock" class="w-8 h-8 text-blue-900"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Security</h3>
                    <p class="text-gray-600">Protecting your data and privacy</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    lucide.createIcons();

    // Animated counter function
    function animateCounter(element, target, duration = 2000) {
        const start = 0;
        const increment = target / (duration / 16);
        let current = start;
        
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                element.textContent = target.toLocaleString();
                clearInterval(timer);
            } else {
                element.textContent = Math.floor(current).toLocaleString();
            }
        }, 16);
    }

    // Fetch and display live statistics
    async function loadStats() {
        try {
            const response = await fetch('<?= BASE_PATH ?>/api/stats.php');
            const data = await response.json();
            
            if (data.success) {
                const stats = data.data;
                const counters = document.querySelectorAll('.counter');
                
                // Map stats to counter elements
                const statsMap = [
                    stats.total_teachers || 0,
                    stats.total_hods || 0,
                    stats.total_principals || 0,
                    stats.regions_covered || 14,
                    stats.total_requests || 0,
                    stats.successful_transfers || 0,
                    stats.active_featured || 0,
                    stats.active_requests || 0
                ];
                
                counters.forEach((counter, index) => {
                    const target = statsMap[index];
                    counter.setAttribute('data-target', target);
                    animateCounter(counter, target);
                });
            }
        } catch (error) {
            console.error('Error loading stats:', error);
        }
    }

    // Load stats when page loads
    document.addEventListener('DOMContentLoaded', loadStats);
</script>

<?php require 'partials/footer.php'; ?>
