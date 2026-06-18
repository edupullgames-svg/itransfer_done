<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/AvatarHelper.php';
require 'partials/header.php';

// Check if user is logged in
$isLoggedIn = isLoggedIn();
$user = $isLoggedIn ? getCurrentUser() : null;

$stats = [
    'regions' => 14,
    'circuits' => 0,
    'schools' => 0,
    'teachers' => 0,
    'requests' => 0
];

// Get PDO from GLOBALS to ensure we have the connection
$pdo = $GLOBALS['pdo'] ?? null;

if ($pdo) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM regions");
        $row = $stmt->fetch();
        $stats['regions'] = max((int)($row['cnt'] ?? 0), 14);
    } catch (Exception $e) {
        error_log("Stats regions error: " . $e->getMessage());
    }

    try {
        $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM circuits");
        $row = $stmt->fetch();
        $stats['circuits'] = (int)($row['cnt'] ?? 0);
    } catch (Exception $e) {
        error_log("Stats circuits error: " . $e->getMessage());
    }

    try {
        $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM schools");
        $row = $stmt->fetch();
        $stats['schools'] = (int)($row['cnt'] ?? 0);
    } catch (Exception $e) {
        error_log("Stats schools error: " . $e->getMessage());
    }

    try {
        $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role IN ('teacher', 'hod', 'principal', 'secretary', 'user') AND status = 'active'");
        $row = $stmt->fetch();
        $stats['teachers'] = (int)($row['cnt'] ?? 0);
    } catch (Exception $e) {
        error_log("Stats teachers error: " . $e->getMessage());
    }

    try {
        $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM transfer_requests WHERE status IN ('active', 'open', 'pending')");
        $row = $stmt->fetch();
        $stats['requests'] = (int)($row['cnt'] ?? 0);
    } catch (Exception $e) {
        error_log("Stats requests error: " . $e->getMessage());
    }
} else {
    error_log("PDO connection not available for stats");
}

$slideImages = AvatarHelper::getAllSlideUrls();

// Slide content data for animated text
$slideData = [
    [
        'headline' => 'Find Your Perfect<br><span class="bg-gradient-to-r from-yellow-400 via-yellow-300 to-yellow-500 bg-clip-text text-transparent">Transfer Match</span>',
        'subtext' => 'Search by subject, grade, region and circuit — fast, verified, and secure. Connect with educators across all 14 regions.',
        'cta_primary' => $isLoggedIn ? 'Browse Transfers' : 'Get Started Free',
        'cta_secondary' => $isLoggedIn ? 'Post Request' : 'How It Works'
    ],
    [
        'headline' => 'Secure Escrow<br><span class="bg-gradient-to-r from-yellow-400 via-yellow-300 to-yellow-500 bg-clip-text text-transparent">Protection</span>',
        'subtext' => 'Our premium escrow service ensures safe and secure transfer arrangements. Your funds are protected until transfer is complete.',
        'cta_primary' => $isLoggedIn ? 'View Escrow' : 'Learn About Escrow',
        'cta_secondary' => 'See Pricing'
    ],
    [
        'headline' => 'Verified Teacher<br><span class="bg-gradient-to-r from-yellow-400 via-yellow-300 to-yellow-500 bg-clip-text text-transparent">Profiles</span>',
        'subtext' => 'Every educator on our platform is verified. View qualifications, experience, and transfer preferences with confidence.',
        'cta_primary' => $isLoggedIn ? 'Browse Profiles' : 'Join Today',
        'cta_secondary' => 'Why Verify?'
    ],
    [
        'headline' => 'Priority Matching<br><span class="bg-gradient-to-r from-yellow-400 via-yellow-300 to-yellow-500 bg-clip-text text-transparent">Algorithm</span>',
        'subtext' => 'Our smart matching system finds compatible transfer partners based on your location, subjects, and preferences.',
        'cta_primary' => $isLoggedIn ? 'View Matches' : 'Start Matching',
        'cta_secondary' => 'How It Works'
    ]
];
?>

<!-- ========================================== -->
<!-- HERO SECTION - Redesigned from scratch with /assets/ paths -->
<!-- ========================================== -->
<div class="relative bg-gradient-to-br from-slate-900 via-blue-900 to-slate-900 overflow-hidden min-h-[700px] lg:min-h-[800px]" id="hero-section">
    <!-- Animated Background -->
    <div class="absolute inset-0">
        <div class="absolute top-20 left-10 w-96 h-96 bg-blue-500/20 rounded-full blur-3xl animate-pulse"></div>
        <div class="absolute bottom-20 right-10 w-80 h-80 bg-yellow-500/10 rounded-full blur-3xl animate-pulse" style="animation-delay: 1s;"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-indigo-500/10 rounded-full blur-3xl"></div>
    </div>

    <!-- Hero Slider Background - Using AvatarHelper slide URLs -->
    <div class="absolute inset-0">
        <div class="absolute inset-0 bg-gradient-to-r from-slate-900/95 via-slate-900/75 to-slate-900/90 z-10"></div>
        <div id="hero-slider" class="relative h-full w-full">
            <div class="hero-slide active absolute inset-0 w-full h-full transition-all duration-1000" data-slide="0">
                <img src="<?= $slideImages[1] ?>" class="w-full h-full object-cover" alt="Man with phone" loading="eager" onerror="this.style.opacity='0.5';">
            </div>
            <div class="hero-slide absolute inset-0 w-full h-full transition-all duration-1000 opacity-0" data-slide="1">
                <img src="<?= $slideImages[2] ?>" class="w-full h-full object-cover" alt="Professional woman" loading="lazy" onerror="this.style.opacity='0.5';">
            </div>
            <div class="hero-slide absolute inset-0 w-full h-full transition-all duration-1000 opacity-0" data-slide="2">
                <img src="<?= $slideImages[3] ?>" class="w-full h-full object-cover" alt="Teacher with glasses" loading="lazy" onerror="this.style.opacity='0.5';">
            </div>
            <div class="hero-slide absolute inset-0 w-full h-full transition-all duration-1000 opacity-0" data-slide="3">
                <img src="<?= $slideImages[4] ?>" class="w-full h-full object-cover" alt="Woman with tablet" loading="lazy" onerror="this.style.opacity='0.5';">
            </div>
        </div>
    </div>

    <!-- Hero Content -->
    <div class="relative z-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 min-h-[700px] lg:min-h-[800px] flex items-center">
        <div class="w-full py-20">
            <!-- Center Content -->
            <div class="text-center max-w-4xl mx-auto">
                <!-- Badge -->
                <div class="inline-flex items-center gap-2 bg-white/10 backdrop-blur-md rounded-full px-5 py-2.5 mb-8 border border-white/20 animate-fade-in">
                    <span class="relative flex h-2.5 w-2.5">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-green-500"></span>
                    </span>
                    <span class="text-white/90 font-medium text-sm">Namibia's #1 Teacher Transfer Platform</span>
                </div>

                <!-- Headline with Animation -->
                <h1 id="hero-content" class="mb-6">
                    <span id="hero-headline" class="block text-4xl sm:text-5xl lg:text-6xl xl:text-7xl font-black text-white leading-tight tracking-tight transition-all duration-700 transform">
                        Find Your Perfect<br>
                        <span class="bg-gradient-to-r from-yellow-400 via-yellow-300 to-yellow-500 bg-clip-text text-transparent">Transfer Match</span>
                    </span>
                </h1>

                <!-- Subtext with Animation -->
                <p id="hero-subtext" class="text-lg sm:text-xl lg:text-2xl text-blue-100/90 mb-10 max-w-3xl mx-auto leading-relaxed transition-all duration-700">
                    Search by subject, grade, region and circuit — fast, verified, and secure. Connect with educators across all 14 regions.
                </p>

                <!-- CTAs -->
                <div class="flex flex-col sm:flex-row gap-4 justify-center" id="hero-ctas">
                    <?php if ($isLoggedIn): ?>
                        <a href="<?= BASE_PATH ?>/dashboard/browse" class="group inline-flex items-center justify-center bg-gradient-to-r from-yellow-400 to-yellow-500 text-slate-900 px-8 py-4 rounded-2xl font-bold text-lg hover:from-yellow-300 hover:to-yellow-400 transition-all shadow-lg hover:-translate-y-0.5">
                            <span>Browse Transfers</span>
                            <i data-lucide="search" class="ml-2 w-5 h-5"></i>
                        </a>
                        <a href="<?= BASE_PATH ?>/dashboard/create-request" class="group inline-flex items-center justify-center bg-white/10 backdrop-blur-md text-white border border-white/30 px-8 py-4 rounded-2xl font-bold text-lg hover:bg-white/20 transition-all">
                            <span>Post Request</span>
                            <i data-lucide="plus" class="ml-2 w-5 h-5"></i>
                        </a>
                    <?php else: ?>
                        <a href="<?= BASE_PATH ?>/register" class="group inline-flex items-center justify-center bg-gradient-to-r from-yellow-400 to-yellow-500 text-slate-900 px-8 py-4 rounded-2xl font-bold text-lg hover:from-yellow-300 hover:to-yellow-400 transition-all shadow-lg hover:-translate-y-0.5">
                            <span>Get Started Free</span>
                            <i data-lucide="arrow-right" class="ml-2 w-5 h-5"></i>
                        </a>
                        <a href="#how-it-works" class="group inline-flex items-center justify-center bg-white/10 backdrop-blur-md text-white border border-white/30 px-8 py-4 rounded-2xl font-bold text-lg hover:bg-white/20 transition-all">
                            <span>How It Works</span>
                            <i data-lucide="play" class="ml-2 w-5 h-5"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Stats Bar -->
            <div class="mt-16 grid grid-cols-2 md:grid-cols-4 gap-4 max-w-4xl mx-auto">
                <div class="bg-white/5 backdrop-blur-sm rounded-2xl p-4 text-center border border-white/10">
                    <div class="text-3xl font-black text-yellow-400"><?= number_format($stats['regions']) ?></div>
                    <div class="text-white/60 text-sm font-medium">Regions</div>
                </div>
                <div class="bg-white/5 backdrop-blur-sm rounded-2xl p-4 text-center border border-white/10">
                    <div class="text-3xl font-black text-yellow-400"><?= number_format($stats['circuits']) ?></div>
                    <div class="text-white/60 text-sm font-medium">Circuits</div>
                </div>
                <div class="bg-white/5 backdrop-blur-sm rounded-2xl p-4 text-center border border-white/10">
                    <div class="text-3xl font-black text-yellow-400"><?= number_format($stats['teachers']) ?>+</div>
                    <div class="text-white/60 text-sm font-medium">Teachers</div>
                </div>
                <div class="bg-white/5 backdrop-blur-sm rounded-2xl p-4 text-center border border-white/10">
                    <div class="text-3xl font-black text-yellow-400"><?= number_format($stats['requests']) ?>+</div>
                    <div class="text-white/60 text-sm font-medium">Active Requests</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Slide Indicators -->
    <div class="absolute bottom-8 left-1/2 -translate-x-1/2 z-30 flex gap-3">
        <button class="slide-indicator w-3 h-3 rounded-full bg-white transition-all duration-300" data-slide="0"></button>
        <button class="slide-indicator w-2 h-2 rounded-full bg-white/40 hover:bg-white/60 transition-all duration-300" data-slide="1"></button>
        <button class="slide-indicator w-2 h-2 rounded-full bg-white/40 hover:bg-white/60 transition-all duration-300" data-slide="2"></button>
        <button class="slide-indicator w-2 h-2 rounded-full bg-white/40 hover:bg-white/60 transition-all duration-300" data-slide="3"></button>
    </div>
</div>

<style>
    .hero-slide {
        transition: opacity 1s ease-in-out, transform 1.5s ease-in-out;
    }

    .hero-slide.active {
        opacity: 1;
        transform: scale(1.05);
    }

    .hero-slide:not(.active) {
        opacity: 0;
        transform: scale(1);
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .animate-fade-in {
        animation: fadeIn 0.8s ease-out forwards;
    }
</style>

<script>
(function() {
    const slides = document.querySelectorAll('.hero-slide');
    const indicators = document.querySelectorAll('.slide-indicator');
    const headline = document.getElementById('hero-headline');
    const subtext = document.getElementById('hero-subtext');
    
    const slideData = [
        {
            headline: 'Find Your Perfect<br><span class="bg-gradient-to-r from-yellow-400 via-yellow-300 to-yellow-500 bg-clip-text text-transparent">Transfer Match</span>',
            subtext: 'Search by subject, grade, region and circuit — fast, verified, and secure. Connect with educators across all 14 regions.'
        },
        {
            headline: 'Secure Escrow<br><span class="bg-gradient-to-r from-yellow-400 via-yellow-300 to-yellow-500 bg-clip-text text-transparent">Protection</span>',
            subtext: 'Our premium escrow service ensures safe and secure transfer arrangements. Your funds are protected until transfer is complete.'
        },
        {
            headline: 'Verified Teacher<br><span class="bg-gradient-to-r from-yellow-400 via-yellow-300 to-yellow-500 bg-clip-text text-transparent">Profiles</span>',
            subtext: 'Every educator on our platform is verified. View qualifications, experience, and transfer preferences with confidence.'
        },
        {
            headline: 'Priority Matching<br><span class="bg-gradient-to-r from-yellow-400 via-yellow-300 to-yellow-500 bg-clip-text text-transparent">Algorithm</span>',
            subtext: 'Our smart matching system finds compatible transfer partners based on your location, subjects, and preferences.'
        }
    ];
    
    let currentSlide = 0;
    let autoSlideInterval;
    
    function updateSlide(index) {
        // Update slide images
        slides.forEach((slide, i) => {
            if (i === index) {
                slide.classList.add('active');
                slide.classList.remove('opacity-0');
            } else {
                slide.classList.remove('active');
                slide.classList.add('opacity-0');
            }
        });
        
        // Update indicators
        indicators.forEach((indicator, i) => {
            if (i === index) {
                indicator.classList.remove('w-2', 'h-2', 'bg-white/40');
                indicator.classList.add('w-3', 'h-3', 'bg-white');
            } else {
                indicator.classList.remove('w-3', 'h-3', 'bg-white');
                indicator.classList.add('w-2', 'h-2', 'bg-white/40');
            }
        });
        
        // Animate text content
        if (headline && slideData[index]) {
            headline.style.opacity = '0';
            headline.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                headline.innerHTML = slideData[index].headline;
                headline.style.opacity = '1';
                headline.style.transform = 'translateY(0)';
            }, 300);
        }
        
        if (subtext && slideData[index]) {
            subtext.style.opacity = '0';
            setTimeout(() => {
                subtext.textContent = slideData[index].subtext;
                subtext.style.opacity = '1';
            }, 400);
        }
        
        currentSlide = index;
    }
    
    function nextSlide() {
        const next = (currentSlide + 1) % slides.length;
        updateSlide(next);
    }
    
    function startAutoSlide() {
        autoSlideInterval = setInterval(nextSlide, 5000);
    }
    
    function stopAutoSlide() {
        clearInterval(autoSlideInterval);
    }
    
    // Indicator click handlers
    indicators.forEach((indicator, index) => {
        indicator.addEventListener('click', () => {
            stopAutoSlide();
            updateSlide(index);
            startAutoSlide();
        });
    });
    
    // Start auto-slide
    startAutoSlide();
    
    // Pause on hover
    const heroSection = document.getElementById('hero-section');
    if (heroSection) {
        heroSection.addEventListener('mouseenter', stopAutoSlide);
        heroSection.addEventListener('mouseleave', startAutoSlide);
    }

    // Initialize Lucide icons
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
})();
</script>

<!-- ========================================== -->
<!-- LIVE STATS COUNTER SECTION - Below Hero -->
<!-- ========================================== -->
<section class="relative bg-white py-16 -mt-1">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Section Header -->
        <div class="text-center mb-12">
            <div class="inline-flex items-center gap-2 bg-blue-50 rounded-full px-4 py-2 mb-4">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-blue-600"></span>
                </span>
                <span class="text-blue-700 font-semibold text-sm">Real-Time Platform Data</span>
            </div>
            <h2 class="text-3xl md:text-4xl font-black text-slate-900 mb-3">Our Growing Network</h2>
            <p class="text-lg text-gray-600 max-w-2xl mx-auto">Connecting educators across Namibia with verified, real-time statistics</p>
        </div>

        <!-- Updated counters to use PHP-rendered data-target values -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 md:gap-6">
            <!-- Regions Counter -->
            <div class="relative bg-gradient-to-br from-blue-50 to-blue-100 rounded-3xl p-6 md:p-8 border border-blue-200 overflow-hidden group hover:shadow-xl transition-all duration-300">
                <div class="absolute top-0 right-0 w-32 h-32 bg-blue-200/50 rounded-full -mr-10 -mt-10 group-hover:scale-110 transition-transform"></div>
                <div class="relative z-10">
                    <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-blue-600 rounded-2xl flex items-center justify-center mb-4 shadow-lg shadow-blue-500/30 group-hover:scale-110 transition-transform">
                        <i data-lucide="map" class="w-7 h-7 text-white"></i>
                    </div>
                    <div class="text-4xl md:text-5xl font-black text-slate-900 mb-2">
                        <span id="counter-regions" class="counter-animate" data-target="<?= $stats['regions'] ?>">0</span>
                    </div>
                    <p class="text-blue-700 font-semibold text-sm md:text-base">Regions Covered</p>
                    <p class="text-blue-600/70 text-xs mt-1">All Namibian regions</p>
                </div>
            </div>

            <!-- Circuits Counter -->
            <div class="relative bg-gradient-to-br from-amber-50 to-amber-100 rounded-3xl p-6 md:p-8 border border-amber-200 overflow-hidden group hover:shadow-xl transition-all duration-300">
                <div class="absolute top-0 right-0 w-32 h-32 bg-amber-200/50 rounded-full -mr-10 -mt-10 group-hover:scale-110 transition-transform"></div>
                <div class="relative z-10">
                    <div class="w-14 h-14 bg-gradient-to-br from-amber-500 to-amber-600 rounded-2xl flex items-center justify-center mb-4 shadow-lg shadow-amber-500/30 group-hover:scale-110 transition-transform">
                        <i data-lucide="network" class="w-7 h-7 text-white"></i>
                    </div>
                    <div class="text-4xl md:text-5xl font-black text-slate-900 mb-2">
                        <span id="counter-circuits" class="counter-animate" data-target="<?= $stats['circuits'] ?>">0</span>
                    </div>
                    <p class="text-amber-700 font-semibold text-sm md:text-base">Circuits</p>
                    <p class="text-amber-600/70 text-xs mt-1">Educational circuits</p>
                </div>
            </div>

            <!-- Schools Counter - NEW 5th Counter -->
            <div class="relative bg-gradient-to-br from-teal-50 to-teal-100 rounded-3xl p-6 md:p-8 border border-teal-200 overflow-hidden group hover:shadow-xl transition-all duration-300">
                <div class="absolute top-0 right-0 w-32 h-32 bg-teal-200/50 rounded-full -mr-10 -mt-10 group-hover:scale-110 transition-transform"></div>
                <div class="relative z-10">
                    <div class="w-14 h-14 bg-gradient-to-br from-teal-500 to-teal-600 rounded-2xl flex items-center justify-center mb-4 shadow-lg shadow-teal-500/30 group-hover:scale-110 transition-transform">
                        <i data-lucide="school" class="w-7 h-7 text-white"></i>
                    </div>
                    <div class="text-4xl md:text-5xl font-black text-slate-900 mb-2">
                        <span id="counter-schools" class="counter-animate" data-target="<?= $stats['schools'] ?>">0</span>
                    </div>
                    <p class="text-teal-700 font-semibold text-sm md:text-base">Schools</p>
                    <p class="text-teal-600/70 text-xs mt-1">Registered schools</p>
                </div>
            </div>

            <!-- Teachers Counter -->
            <div class="relative bg-gradient-to-br from-green-50 to-green-100 rounded-3xl p-6 md:p-8 border border-green-200 overflow-hidden group hover:shadow-xl transition-all duration-300">
                <div class="absolute top-0 right-0 w-32 h-32 bg-green-200/50 rounded-full -mr-10 -mt-10 group-hover:scale-110 transition-transform"></div>
                <div class="relative z-10">
                    <div class="w-14 h-14 bg-gradient-to-br from-green-500 to-green-600 rounded-2xl flex items-center justify-center mb-4 shadow-lg shadow-green-500/30 group-hover:scale-110 transition-transform">
                        <i data-lucide="users" class="w-7 h-7 text-white"></i>
                    </div>
                    <div class="text-4xl md:text-5xl font-black text-slate-900 mb-2">
                        <span id="counter-teachers" class="counter-animate" data-target="<?= $stats['teachers'] ?>">0</span>
                    </div>
                    <p class="text-green-700 font-semibold text-sm md:text-base">Educators</p>
                    <p class="text-green-600/70 text-xs mt-1">Registered teachers</p>
                </div>
            </div>

            <!-- Transfer Requests Counter -->
            <div class="relative bg-gradient-to-br from-purple-50 to-purple-100 rounded-3xl p-6 md:p-8 border border-purple-200 overflow-hidden group hover:shadow-xl transition-all duration-300">
                <div class="absolute top-0 right-0 w-32 h-32 bg-purple-200/50 rounded-full -mr-10 -mt-10 group-hover:scale-110 transition-transform"></div>
                <div class="relative z-10">
                    <div class="w-14 h-14 bg-gradient-to-br from-purple-500 to-purple-600 rounded-2xl flex items-center justify-center mb-4 shadow-lg shadow-purple-500/30 group-hover:scale-110 transition-transform">
                        <i data-lucide="repeat" class="w-7 h-7 text-white"></i>
                    </div>
                    <div class="text-4xl md:text-5xl font-black text-slate-900 mb-2">
                        <span id="counter-requests" class="counter-animate" data-target="<?= $stats['requests'] ?>">0</span>
                    </div>
                    <p class="text-purple-700 font-semibold text-sm md:text-base">Transfer Requests</p>
                    <p class="text-purple-600/70 text-xs mt-1">Active requests</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ========================================== -->
<!-- HOW IT WORKS SECTION -->
<!-- ========================================== -->
<section id="how-it-works" class="py-20 bg-gradient-to-b from-white to-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
            <span class="inline-block px-4 py-2 bg-blue-100 text-blue-700 rounded-full text-sm font-semibold mb-4">Simple Process</span>
            <h2 class="text-3xl md:text-4xl font-black text-slate-900 mb-4">How iTransfer Works</h2>
            <p class="text-lg text-gray-600 max-w-2xl mx-auto">Get started in minutes with our streamlined transfer process</p>
        </div>

        <div class="grid md:grid-cols-4 gap-8">
            <!-- Step 1 -->
            <div class="relative text-center group">
                <div class="w-20 h-20 bg-gradient-to-br from-blue-500 to-blue-600 rounded-3xl flex items-center justify-center mx-auto mb-6 shadow-xl shadow-blue-500/30 group-hover:scale-110 transition-transform">
                    <span class="text-3xl font-black text-white">1</span>
                </div>
                <div class="hidden md:block absolute top-10 left-[60%] w-full h-0.5 bg-gradient-to-r from-blue-300 to-transparent"></div>
                <h3 class="text-xl font-bold text-slate-900 mb-3">Create Profile</h3>
                <p class="text-gray-600">Register and complete your educator profile with qualifications and preferences.</p>
            </div>

            <!-- Step 2 -->
            <div class="relative text-center group">
                <div class="w-20 h-20 bg-gradient-to-br from-green-500 to-green-600 rounded-3xl flex items-center justify-center mx-auto mb-6 shadow-xl shadow-green-500/30 group-hover:scale-110 transition-transform">
                    <span class="text-3xl font-black text-white">2</span>
                </div>
                <div class="hidden md:block absolute top-10 left-[60%] w-full h-0.5 bg-gradient-to-r from-green-300 to-transparent"></div>
                <h3 class="text-xl font-bold text-slate-900 mb-3">Post Request</h3>
                <p class="text-gray-600">Submit your transfer request with current and desired locations.</p>
            </div>

            <!-- Step 3 -->
            <div class="relative text-center group">
                <div class="w-20 h-20 bg-gradient-to-br from-amber-500 to-amber-600 rounded-3xl flex items-center justify-center mx-auto mb-6 shadow-xl shadow-amber-500/30 group-hover:scale-110 transition-transform">
                    <span class="text-3xl font-black text-white">3</span>
                </div>
                <div class="hidden md:block absolute top-10 left-[60%] w-full h-0.5 bg-gradient-to-r from-amber-300 to-transparent"></div>
                <h3 class="text-xl font-bold text-slate-900 mb-3">Get Matched</h3>
                <p class="text-gray-600">Our system finds compatible transfer partners based on your criteria.</p>
            </div>

            <!-- Step 4 -->
            <div class="relative text-center group">
                <div class="w-20 h-20 bg-gradient-to-br from-purple-500 to-purple-600 rounded-3xl flex items-center justify-center mx-auto mb-6 shadow-xl shadow-purple-500/30 group-hover:scale-110 transition-transform">
                    <span class="text-3xl font-black text-white">4</span>
                </div>
                <h3 class="text-xl font-bold text-slate-900 mb-3">Complete Transfer</h3>
                <p class="text-gray-600">Finalize your transfer with secure escrow protection (Premium).</p>
            </div>
        </div>
    </div>
</section>

<!-- ========================================== -->
<!-- LATEST TRANSFER REQUESTS SECTION -->
<!-- ========================================== -->
<section class="py-20 bg-gradient-to-b from-slate-50 to-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-12">
            <div>
                <span class="inline-block px-4 py-2 bg-emerald-100 text-emerald-700 rounded-full text-sm font-semibold mb-4">
                    <i data-lucide="sparkles" class="w-4 h-4 inline mr-1"></i>
                    Latest Opportunities
                </span>
                <h2 class="text-3xl md:text-4xl font-black text-slate-900">Teachers Seeking Transfers</h2>
                <p class="text-slate-500 mt-2">Connect with educators looking for new opportunities</p>
            </div>
            <a href="<?= BASE_PATH ?>/register" class="mt-4 md:mt-0 inline-flex items-center gap-2 px-6 py-3 bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-bold rounded-xl hover:from-blue-700 hover:to-indigo-700 transition-all shadow-lg shadow-blue-600/25 hover:shadow-xl hover:shadow-blue-600/30 hover:-translate-y-0.5">
                <i data-lucide="user-plus" class="w-5 h-5"></i>
                Register to Browse All
            </a>
        </div>

        <div id="latest-requests-container" class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- Loading skeleton -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 animate-pulse">
                <div class="flex items-center gap-4 mb-5">
                    <div class="w-14 h-14 bg-slate-200 rounded-full"></div>
                    <div class="flex-1">
                        <div class="h-4 bg-slate-200 rounded w-3/4 mb-2"></div>
                        <div class="h-3 bg-slate-100 rounded w-1/2"></div>
                    </div>
                </div>
                <div class="space-y-3">
                    <div class="h-3 bg-slate-100 rounded"></div>
                    <div class="h-3 bg-slate-100 rounded w-5/6"></div>
                    <div class="h-3 bg-slate-100 rounded w-4/6"></div>
                </div>
            </div>
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 animate-pulse hidden md:block">
                <div class="flex items-center gap-4 mb-5">
                    <div class="w-14 h-14 bg-slate-200 rounded-full"></div>
                    <div class="flex-1">
                        <div class="h-4 bg-slate-200 rounded w-3/4 mb-2"></div>
                        <div class="h-3 bg-slate-100 rounded w-1/2"></div>
                    </div>
                </div>
                <div class="space-y-3">
                    <div class="h-3 bg-slate-100 rounded"></div>
                    <div class="h-3 bg-slate-100 rounded w-5/6"></div>
                </div>
            </div>
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 animate-pulse hidden lg:block">
                <div class="flex items-center gap-4 mb-5">
                    <div class="w-14 h-14 bg-slate-200 rounded-full"></div>
                    <div class="flex-1">
                        <div class="h-4 bg-slate-200 rounded w-3/4 mb-2"></div>
                        <div class="h-3 bg-slate-100 rounded w-1/2"></div>
                    </div>
                </div>
                <div class="space-y-3">
                    <div class="h-3 bg-slate-100 rounded"></div>
                    <div class="h-3 bg-slate-100 rounded w-5/6"></div>
                </div>
            </div>
        </div>

        <!-- View More CTA -->
        <div class="text-center mt-10">
            <p class="text-slate-500 mb-4">Want to see more transfer requests?</p>
            <a href="<?= BASE_PATH ?>/register" class="inline-flex items-center gap-2 text-blue-600 hover:text-blue-700 font-semibold hover:underline">
                Create a free account to browse all requests
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </a>
        </div>
    </div>
</section>

<!-- ========================================== -->
<!-- PRICING SECTION -->
<!-- ========================================== -->
<section class="py-20 bg-gradient-to-br from-slate-900 via-blue-900 to-slate-900 relative overflow-hidden">
    <div class="absolute inset-0 bg-[url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjAiIGhlaWdodD0iNjAiIHZpZXdCb3g9IjAgMCA2MCA2MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48ZyBmaWxsPSNub25lIiBmaWxsLXJ1bGU9ImV2ZW5vZGQiPjxwYXRoIGQ9Ik0wIDBoNjB2NjBIMHoiLz48cGF0aCBkPSJNMzAgMzBtLTEgMGExIDEgMCAxIDAgMiAwYTEgMSAwIDEgMCAtMiAwIiBmaWxsPSJyZ2JhKDI1NSwyNTUsMjU1LDAuMDUpIi8+PC9nPjwvc3ZnPg==')] opacity-50"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="text-center mb-16">
            <span class="inline-block px-4 py-2 bg-white/10 text-yellow-400 rounded-full text-sm font-semibold mb-4 border border-white/20">Pricing Plans</span>
            <h2 class="text-3xl md:text-4xl font-black text-white mb-4">Choose Your Plan</h2>
            <p class="text-lg text-blue-200 max-w-2xl mx-auto">Start free and upgrade when you need more features</p>
        </div>

        <div class="grid md:grid-cols-3 gap-8 max-w-5xl mx-auto">
            <!-- Free Plan -->
            <div class="bg-white/5 backdrop-blur-sm rounded-3xl p-8 border border-white/10 hover:border-white/30 transition-all group">
                <div class="text-center mb-8">
                    <h3 class="text-2xl font-bold text-white mb-2">Free</h3>
                    <div class="flex items-baseline justify-center gap-1">
                        <span class="text-4xl font-black text-white">N$0</span>
                        <span class="text-blue-300">/month</span>
                    </div>
                </div>
                <ul class="space-y-4 mb-8">
                    <li class="flex items-center gap-3 text-blue-100">
                        <i data-lucide="check" class="w-5 h-5 text-green-400"></i>
                        Browse transfer requests
                    </li>
                    <li class="flex items-center gap-3 text-blue-100">
                        <i data-lucide="check" class="w-5 h-5 text-green-400"></i>
                        1 transfer post
                    </li>
                    <li class="flex items-center gap-3 text-blue-300/50">
                        <i data-lucide="x" class="w-5 h-5 text-red-400"></i>
                        Can't view matches
                    </li>
                    <li class="flex items-center gap-3 text-blue-300/50">
                        <i data-lucide="x" class="w-5 h-5 text-red-400"></i>
                        No messaging
                    </li>
                    <li class="flex items-center gap-3 text-blue-300/50">
                        <i data-lucide="x" class="w-5 h-5 text-red-400"></i>
                        No escrow protection
                    </li>
                </ul>
                <a href="<?= BASE_PATH ?>/register?plan=free" class="block w-full py-3 text-center bg-white/10 text-white font-bold rounded-xl hover:bg-white/20 transition border border-white/20">
                    Get Started
                </a>
            </div>

            <!-- Standard Plan -->
            <div class="bg-white/5 backdrop-blur-sm rounded-3xl p-8 border border-blue-400/30 hover:border-blue-400/50 transition-all group relative">
                <div class="absolute -top-4 left-1/2 -translate-x-1/2 bg-blue-500 text-white text-xs font-bold px-4 py-1.5 rounded-full">POPULAR</div>
                <div class="text-center mb-8">
                    <h3 class="text-2xl font-bold text-white mb-2">Standard</h3>
                    <div class="flex items-baseline justify-center gap-1">
                        <span class="text-4xl font-black text-white">N$100</span>
                        <span class="text-blue-300">/month</span>
                    </div>
                </div>
                <ul class="space-y-4 mb-8">
                    <li class="flex items-center gap-3 text-blue-100">
                        <i data-lucide="check" class="w-5 h-5 text-green-400"></i>
                        Unlimited messaging
                    </li>
                    <li class="flex items-center gap-3 text-blue-100">
                        <i data-lucide="check" class="w-5 h-5 text-green-400"></i>
                        5 transfer posts
                    </li>
                    <li class="flex items-center gap-3 text-blue-100">
                        <i data-lucide="check" class="w-5 h-5 text-green-400"></i>
                        Unlimited match views
                    </li>
                    <li class="flex items-center gap-3 text-blue-100">
                        <i data-lucide="check" class="w-5 h-5 text-green-400"></i>
                        Match alerts
                    </li>
                    <li class="flex items-center gap-3 text-blue-300/50">
                        <i data-lucide="x" class="w-5 h-5 text-red-400"></i>
                        No escrow protection
                    </li>
                </ul>
                <a href="<?= BASE_PATH ?>/register?plan=standard" class="block w-full py-3 text-center bg-blue-500 text-white font-bold rounded-xl hover:bg-blue-600 transition shadow-lg shadow-blue-500/30">
                    Choose Standard
                </a>
            </div>

            <!-- Premium Plan -->
            <div class="bg-gradient-to-br from-amber-500/20 to-amber-600/10 backdrop-blur-sm rounded-3xl p-8 border-2 border-amber-400/50 hover:border-amber-400 transition-all group relative shadow-2xl shadow-amber-500/20">
                <div class="absolute -top-4 left-1/2 -translate-x-1/2 bg-gradient-to-r from-amber-400 to-amber-500 text-slate-900 text-xs font-bold px-4 py-1.5 rounded-full flex items-center gap-1">
                    <i data-lucide="crown" class="w-3 h-3"></i>
                    BEST VALUE
                </div>
                <div class="text-center mb-8">
                    <h3 class="text-2xl font-bold text-white mb-2">Premium</h3>
                    <div class="flex items-baseline justify-center gap-1">
                        <span class="text-4xl font-black text-amber-400">N$200</span>
                        <span class="text-amber-200">/month</span>
                    </div>
                </div>
                <ul class="space-y-4 mb-8">
                    <li class="flex items-center gap-3 text-amber-100">
                        <i data-lucide="check" class="w-5 h-5 text-green-400"></i>
                        All Standard features
                    </li>
                    <li class="flex items-center gap-3 text-amber-100">
                        <i data-lucide="check" class="w-5 h-5 text-green-400"></i>
                        <strong>Secure Escrow</strong> protection
                    </li>
                    <li class="flex items-center gap-3 text-amber-100">
                        <i data-lucide="check" class="w-5 h-5 text-green-400"></i>
                        Priority matching
                    </li>
                    <li class="flex items-center gap-3 text-amber-100">
                        <i data-lucide="check" class="w-5 h-5 text-green-400"></i>
                        Featured profile badge
                    </li>
                    <li class="flex items-center gap-3 text-amber-100">
                        <i data-lucide="check" class="w-5 h-5 text-green-400"></i>
                        Unlimited posts
                    </li>
                </ul>
                <a href="<?= BASE_PATH ?>/register?plan=premium" class="block w-full py-3 text-center bg-gradient-to-r from-amber-400 to-amber-500 text-slate-900 font-bold rounded-xl hover:from-amber-300 hover:to-amber-400 transition shadow-lg shadow-amber-500/30">
                    Choose Premium
                </a>
            </div>
        </div>
    </div>
</section>

<!-- ========================================== -->
<!-- CTA SECTION -->
<!-- ========================================== -->
<section class="py-20 bg-white">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h2 class="text-3xl md:text-4xl font-black text-slate-900 mb-6">Ready to Find Your Transfer Match?</h2>
        <p class="text-lg text-gray-600 mb-10 max-w-2xl mx-auto">Join thousands of Namibian educators who have successfully found their ideal transfer partners through our platform.</p>
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="<?= BASE_PATH ?>/register" class="inline-flex items-center justify-center bg-gradient-to-r from-blue-600 to-blue-700 text-white px-8 py-4 rounded-2xl font-bold text-lg hover:from-blue-500 hover:to-blue-600 transition-all shadow-lg shadow-blue-600/25">
                Create Free Account
                <i data-lucide="arrow-right" class="ml-2 w-5 h-5"></i>
            </a>
            <a href="<?= BASE_PATH ?>/about" class="inline-flex items-center justify-center bg-gray-100 text-gray-900 px-8 py-4 rounded-2xl font-bold text-lg hover:bg-gray-200 transition-all">
                Learn More
                <i data-lucide="info" class="ml-2 w-5 h-5"></i>
            </a>
        </div>
    </div>
</section>

<script>
    console.log('[v0] Home page script loaded');
    // Initialize Lucide icons once
    lucide.createIcons();

    // Counter animation
    function initCounters() {
        const counters = document.querySelectorAll('.counter-animate');

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const el = entry.target;
                    const target = parseInt(el.getAttribute('data-target')) || 0;
                    animateCounter(el, target);
                    observer.unobserve(el); // Stop observing once animated
                }
            });
        }, { threshold: 0.5 }); // Trigger when 50% of the element is visible

        counters.forEach(counter => {
            observer.observe(counter);
        });
    }

    function animateCounter(element, target, duration = 2000) {
        if (target === 0) {
            element.textContent = '0';
            return;
        }

        let startTimestamp = null;
        const step = (timestamp) => {
            if (!startTimestamp) startTimestamp = timestamp;
            const progress = Math.min((timestamp - startTimestamp) / duration, 1);
            const current = Math.floor(target * progress);
            element.textContent = current.toLocaleString();
            if (progress < 1) {
                window.requestAnimationFrame(step);
            } else {
                element.textContent = target.toLocaleString(); // Ensure exact target is displayed
            }
        };
        window.requestAnimationFrame(step);
    }

    function fetchLatestRequests() {
        const container = document.getElementById('latest-requests-container');
        const basePath = '<?= BASE_PATH ?>';
        
        console.log('[v0] Fetching latest requests from:', basePath + '/api/public/latest-requests.php');
        
        fetch(basePath + '/api/public/latest-requests.php?limit=6')
            .then(response => {
                console.log('[v0] Response status:', response.status);
                if (!response.ok) {
                    throw new Error('HTTP error ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                console.log('[v0] Received data:', data);
                
                if (!data.success) {
                    throw new Error(data.message || 'API returned error');
                }
                
                if (!data.data || data.data.length === 0) {
                    container.innerHTML = `
                        <div class="col-span-3 text-center py-12">
                            <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i data-lucide="inbox" class="w-8 h-8 text-slate-400"></i>
                            </div>
                            <p class="text-slate-600 font-semibold">No transfer requests available yet</p>
                            <p class="text-slate-500 text-sm mt-2">Be the first to post a transfer request!</p>
                        </div>
                    `;
                    lucide.createIcons();
                    return;
                }
                
                const roleConfig = {
                    'Teacher': { bg: 'bg-blue-100', text: 'text-blue-700', icon: 'graduation-cap' },
                    'HOD': { bg: 'bg-purple-100', text: 'text-purple-700', icon: 'briefcase' },
                    'Principal': { bg: 'bg-amber-100', text: 'text-amber-700', icon: 'crown' },
                    'Secretary': { bg: 'bg-teal-100', text: 'text-teal-700', icon: 'clipboard-list' }
                };
                
                let html = '';
                data.data.forEach((req, index) => {
                    const maleAvatar = '<?= AvatarHelper::getMaleAvatarUrl() ?>';
                    const femaleAvatar = '<?= AvatarHelper::getFemaleAvatarUrl() ?>';
                    const gender = (req.gender || 'male').toLowerCase();
                    const defaultAvatar = gender === 'female' ? femaleAvatar : maleAvatar;
                    
                    let avatarUrl;
                    if (req.avatar_url && (req.avatar_url.startsWith('http://') || req.avatar_url.startsWith('https://'))) {
                        avatarUrl = req.avatar_url;
                    } else if (req.avatar_url && req.avatar_url.length > 0) {
                        // Route through proxy for any local path
                        avatarUrl = basePath + '/serve-image.php?path=' + encodeURIComponent(req.avatar_url);
                    } else {
                        avatarUrl = defaultAvatar;
                    }
                    
                    const role = req.role || 'Teacher';
                    const config = roleConfig[role] || roleConfig['Teacher'];
                    
                    // Animation delay for staggered entrance
                    const delay = index * 100;
                    
                    html += `
                        <div class="group bg-white rounded-2xl border border-slate-100 shadow-sm hover:shadow-xl hover:border-blue-200 transition-all duration-300 overflow-hidden" style="animation: fadeInUp 0.5s ease-out ${delay}ms both;">
                            <!-- Card Header with Avatar and Role -->
                            <div class="p-5 pb-4">
                                <div class="flex items-start gap-4">
                                    <!-- Avatar -->
                                    <div class="relative flex-shrink-0">
                                        <!-- Updated onerror to use proxy URL -->
                                        <img src="${avatarUrl}" alt="${req.teacher_name}" 
                                             class="w-14 h-14 rounded-full object-cover border-2 border-slate-100 group-hover:border-blue-200 transition-colors" 
                                             onerror="this.onerror=null;this.src='${defaultAvatar}';">
                                    </div>
                                    
                                    <!-- Name and Role -->
                                    <div class="flex-1 min-w-0">
                                        <h4 class="font-bold text-slate-900 text-lg truncate">${req.teacher_name}</h4>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 ${config.bg} ${config.text} rounded-full text-xs font-semibold mt-1">
                                            <i data-lucide="${config.icon}" class="w-3 h-3"></i>
                                            ${role.toUpperCase()}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Location Details -->
                            <div class="px-5 pb-4 space-y-3">
                                <!-- Current Location (FROM) -->
                                <div class="bg-red-50/50 rounded-xl p-3 border border-red-100/50">
                                    <div class="flex items-center gap-2 mb-2">
                                        <span class="flex items-center justify-center w-6 h-6 bg-red-100 rounded-full">
                                            <i data-lucide="map-pin" class="w-3.5 h-3.5 text-red-600"></i>
                                        </span>
                                        <span class="text-xs font-bold text-red-600 uppercase tracking-wide">Current Location</span>
                                    </div>
                                    <div class="space-y-1 pl-8">
                                        <div class="flex items-center gap-2 text-sm">
                                            <i data-lucide="school" class="w-3.5 h-3.5 text-slate-400"></i>
                                            <span class="text-slate-700 truncate">${req.current_school || 'N/A'}</span>
                                        </div>
                                        <div class="flex items-center gap-2 text-sm">
                                            <i data-lucide="git-branch" class="w-3.5 h-3.5 text-slate-400"></i>
                                            <span class="text-slate-600 truncate">${req.current_circuit || 'N/A'}</span>
                                        </div>
                                        <div class="flex items-center gap-2 text-sm">
                                            <i data-lucide="map" class="w-3.5 h-3.5 text-slate-400"></i>
                                            <span class="text-slate-600 truncate">${req.current_region || 'N/A'}</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Arrow Divider -->
                                <div class="flex justify-center">
                                    <div class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center">
                                        <i data-lucide="arrow-down" class="w-4 h-4 text-slate-400"></i>
                                    </div>
                                </div>
                                
                                <!-- Preferred Location (TO) -->
                                <div class="bg-emerald-50/50 rounded-xl p-3 border border-emerald-100/50">
                                    <div class="flex items-center gap-2 mb-2">
                                        <span class="flex items-center justify-center w-6 h-6 bg-emerald-100 rounded-full">
                                            <i data-lucide="navigation" class="w-3.5 h-3.5 text-emerald-600"></i>
                                        </span>
                                        <span class="text-xs font-bold text-emerald-600 uppercase tracking-wide">Preferred Location</span>
                                    </div>
                                    <div class="space-y-1 pl-8">
                                        <div class="flex items-center gap-2 text-sm">
                                            <i data-lucide="school" class="w-3.5 h-3.5 text-slate-400"></i>
                                            <span class="text-slate-700 truncate">${req.preferred_school || 'N/A'}</span>
                                        </div>
                                        <div class="flex items-center gap-2 text-sm">
                                            <i data-lucide="git-branch" class="w-3.5 h-3.5 text-slate-400"></i>
                                            <span class="text-slate-600 truncate">${req.preferred_circuit || 'N/A'}</span>
                                        </div>
                                        <div class="flex items-center gap-2 text-sm">
                                            <i data-lucide="map" class="w-3.5 h-3.5 text-slate-400"></i>
                                            <span class="text-slate-600 truncate">${req.preferred_region || 'N/A'}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- CTA Button -->
                            <div class="px-5 pb-5">
                                <a href="<?= BASE_PATH ?>/register" 
                                   class="flex items-center justify-center gap-2 w-full py-3 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-semibold rounded-xl transition-all shadow-sm hover:shadow-md group-hover:shadow-lg group-hover:shadow-blue-600/20">
                                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                                    Register to Connect
                                </a>
                            </div>
                        </div>
                    `;
                });
                
                container.innerHTML = html;
                lucide.createIcons(); // Re-initialize icons for the new content
                console.log('[v0] Successfully rendered', data.data.length, 'transfer requests');
            })
            .catch(err => {
                console.error('[v0] Error fetching requests:', err);
                const container = document.getElementById('latest-requests-container');
                container.innerHTML = `
                    <div class="col-span-3 text-center py-12">
                        <div class="w-16 h-16 bg-red-50 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i data-lucide="alert-circle" class="w-8 h-8 text-red-500"></i>
                        </div>
                        <p class="text-slate-600 font-semibold">Unable to load transfer requests</p>
                        <p class="text-slate-500 text-sm mt-2">Please try again later</p>
                        <button onclick="fetchLatestRequests()" class="mt-4 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                            Retry
                        </button>
                    </div>
                `;
                lucide.createIcons();
            });
    }

    // Run initialization functions on DOMContentLoaded
    document.addEventListener('DOMContentLoaded', function() {
        console.log('[v0] DOM loaded, initializing...');
        initCounters();
        fetchLatestRequests();
    });
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
