<?php 
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AvatarHelper.php';

// Ensure user is logged in
requireLogin();

$user = getCurrentUser();

// Include NotificationService
require_once __DIR__ . '/../../includes/NotificationService.php';
$notificationService = new NotificationService($pdo);
$unreadCount = $notificationService->getUnreadCount($user['id']);

$userAvatar = AvatarHelper::getAvatarUrl($user);
$logoUrl = AvatarHelper::getLogoUrl();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Dashboard - <?= APP_NAME ?></title>
    
    <!-- PWA Manifest -->
    <link rel="manifest" href="/public/manifest.json">
    <meta name="theme-color" content="#00529B"> <!-- Updated to match logo blue -->
    <!-- Updated favicon and apple-touch-icon -->
    <link rel="icon" type="image/png" href="<?= AvatarHelper::getFaviconUrl() ?>">
    <link rel="apple-touch-icon" href="<?= AvatarHelper::getFaviconUrl() ?>"> <!-- Now uses PNG logo -->
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <style>
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background-color: #F8FAFC;
            -webkit-tap-highlight-color: transparent;
        }
        .glass-nav {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.03);
        }
        .nav-item.active {
            background: linear-gradient(135deg, #EFF6FF 0%, #DBEAFE 100%);
            color: #1D4ED8;
            font-weight: 700;
            border-left: 4px solid #2563EB;
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.1);
        }
        .nav-item:hover:not(.active) {
            background-color: #F1F5F9;
            color: #1E293B;
            transform: translateX(4px);
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: 0 10px 40px -10px rgba(0,0,0,0.05);
        }
        /* Safe area for mobile devices */
        .safe-area-bottom {
            padding-bottom: env(safe-area-inset-bottom, 0);
        }
        /* Custom scrollbar */
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 antialiased min-h-screen selection:bg-blue-200 selection:text-blue-900">

    <!-- PWA Install Prompt (Hidden by default) -->
    <div id="pwa-install-prompt" class="hidden fixed bottom-24 left-4 right-4 md:left-auto md:right-6 md:w-96 z-[100] bg-white rounded-2xl p-4 shadow-2xl border border-slate-200">
        <div class="flex items-start gap-4">
            <div class="bg-blue-600 rounded-xl p-3 text-white">
                <i data-lucide="download" class="w-6 h-6"></i>
            </div>
            <div class="flex-1">
                <h4 class="font-bold text-slate-900">Install App</h4>
                <p class="text-sm text-slate-500 mt-1">Install iTransfer on your home screen for easier access and offline use.</p>
                <div class="flex gap-2 mt-3">
                    <button id="pwa-install-btn" class="px-4 py-2 bg-blue-600 text-white text-sm font-bold rounded-lg hover:bg-blue-700 transition-colors">Install</button>
                    <button onclick="document.getElementById('pwa-install-prompt').style.display='none'" class="px-4 py-2 text-slate-500 hover:bg-slate-50 text-sm font-bold rounded-lg transition-colors">Later</button>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Register Service Worker
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js')
                    .then(reg => console.log('SW Registered!', reg))
                    .catch(err => console.log('SW Failed:', err));
            });
        }

        // Install Prompt Logic
        let deferredPrompt;
        const installPrompt = document.getElementById('pwa-install-prompt');
        const installBtn = document.getElementById('pwa-install-btn');

        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            installPrompt.classList.remove('hidden');
        });

        installBtn?.addEventListener('click', async () => {
            if (!deferredPrompt) return;
            deferredPrompt.prompt();
            const { outcome } = await deferredPrompt.userChoice;
            if (outcome === 'accepted') {
                installPrompt.style.display = 'none';
            }
            deferredPrompt = null;
        });
    </script>

    <!-- Mobile Header -->
    <div class="lg:hidden glass-nav sticky top-0 z-50 px-4 py-3 flex items-center justify-between">
        <div class="flex items-center gap-2">
            <a href="<?= BASE_PATH ?>/dashboard" class="flex items-center gap-2">
                <img src="<?= $logoUrl ?>" alt="iTransfer Logo" class="h-8 w-8 rounded-lg" onerror="this.src='<?= BASE_PATH ?>/public/icon.svg'">
                <span class="font-bold text-lg tracking-tight text-slate-900"><?= APP_NAME ?></span>
            </a>
        </div>
        
        <div class="flex items-center gap-3">
            <a href="<?= BASE_PATH ?>/dashboard/notifications" class="relative p-2 text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">
                <i data-lucide="bell" class="w-5 h-5"></i>
                <?php if ($unreadCount > 0): ?>
                    <span class="absolute top-1.5 right-1.5 w-2.5 h-2.5 bg-red-500 rounded-full border-2 border-white animate-pulse"></span>
                <?php endif; ?>
            </a>
            <a href="<?= BASE_PATH ?>/dashboard/profile">
                <img src="<?= htmlspecialchars($userAvatar) ?>" 
                     alt="<?= htmlspecialchars($user['name']) ?>" 
                     class="w-9 h-9 rounded-full object-cover border-2 border-white shadow-sm"
                     onerror="this.src='<?= AvatarHelper::getDefaultAvatar($user) ?>'">
            </a>
        </div>
    </div>

    <!-- Desktop Sidebar Navigation -->
    <nav id="sidebar" class="hidden lg:flex fixed inset-y-0 left-0 z-40 w-72 bg-white/90 backdrop-blur-xl border-r border-slate-200 flex-col">
        <div class="p-6 flex items-center gap-3 border-b border-slate-100">
            <img src="<?= $logoUrl ?>" alt="iTransfer Logo" class="h-9 w-9 shadow-sm rounded-lg" onerror="this.src='<?= BASE_PATH ?>/public/icon.svg'">
            <div>
                <h1 class="font-bold text-xl tracking-tight text-slate-900"><?= APP_NAME ?></h1>
                <p class="text-xs text-slate-500 font-medium">Transfer Platform</p>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto py-6 px-4 space-y-1 custom-scrollbar">
            <p class="px-4 text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Menu</p>
            
            <?php
            $currentPath = $_SERVER['REQUEST_URI'];
            $menuItems = [
                ['url' => '/dashboard', 'icon' => 'layout-dashboard', 'label' => 'Dashboard', 'exact' => true],
                ['url' => '/dashboard/browse', 'icon' => 'search', 'label' => 'Browse Transfers'],
                ['url' => '/dashboard/matches', 'icon' => 'zap', 'label' => 'My Matches', 'badge' => true],
                ['url' => '/dashboard/requests', 'icon' => 'file-text', 'label' => 'My Requests'],
                ['url' => '/dashboard/chat', 'icon' => 'message-circle', 'label' => 'Messages'],
                ['url' => '/dashboard/activity', 'icon' => 'activity', 'label' => 'Activity'],
                ['url' => '/dashboard/notifications', 'icon' => 'bell', 'label' => 'Notifications', 'count' => $unreadCount],
            ];

            foreach ($menuItems as $item):
                $isActive = isset($item['exact']) 
                    ? $currentPath === BASE_PATH . $item['url'] 
                    : strpos($currentPath, BASE_PATH . $item['url']) === 0;
            ?>
                <a href="<?= BASE_PATH . $item['url'] ?>" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium transition-all duration-200 group <?= $isActive ? 'active' : 'text-slate-600' ?>">
                    <i data-lucide="<?= $item['icon'] ?>" class="w-5 h-5 <?= $isActive ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' ?> transition-colors"></i>
                    <span class="flex-1"><?= $item['label'] ?></span>
                    <?php if (isset($item['count']) && $item['count'] > 0): ?>
                        <span class="bg-red-500 text-white text-xs font-bold px-2 py-0.5 rounded-full shadow-sm shadow-red-200"><?= $item['count'] ?></span>
                    <?php elseif (isset($item['badge'])): ?>
                        <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>

            <div class="pt-6 mt-6 border-t border-slate-100">
                <p class="px-4 text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Account</p>
                <a href="<?= BASE_PATH ?>/dashboard/profile" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium text-slate-600 transition-all duration-200 group">
                    <i data-lucide="user" class="w-5 h-5 text-slate-400 group-hover:text-slate-600"></i>
                    Profile
                </a>
                <a href="<?= BASE_PATH ?>/dashboard/subscription" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium text-slate-600 transition-all duration-200 group">
                    <i data-lucide="credit-card" class="w-5 h-5 text-slate-400 group-hover:text-slate-600"></i>
                    Subscription
                </a>
                <a href="<?= BASE_PATH ?>/dashboard/settings" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium text-slate-600 transition-all duration-200 group">
                    <i data-lucide="settings" class="w-5 h-5 text-slate-400 group-hover:text-slate-600"></i>
                    Settings
                </a>
                <a href="<?= BASE_PATH ?>/logout" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium text-red-600 hover:bg-red-50 transition-all duration-200 group">
                    <i data-lucide="log-out" class="w-5 h-5 text-red-400 group-hover:text-red-600"></i>
                    Logout
                </a>
            </div>
        </div>

        <!-- User Profile Snippet -->
        <div class="p-4 border-t border-slate-100 bg-slate-50/50">
            <div class="flex items-center gap-3 p-3 rounded-xl bg-white border border-slate-100 shadow-sm">
                <img src="<?= htmlspecialchars($userAvatar) ?>" 
                     alt="<?= htmlspecialchars($user['name']) ?>" 
                     class="w-10 h-10 rounded-full object-cover border border-slate-100"
                     onerror="this.src='<?= AvatarHelper::getDefaultAvatar($user) ?>'">
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-bold text-slate-900 truncate"><?= htmlspecialchars($user['name']) ?></p>
                    <p class="text-xs text-slate-500 truncate capitalize"><?= htmlspecialchars($user['role'] ?? 'Teacher') ?></p>
                </div>
                <a href="<?= BASE_PATH ?>/logout" class="p-2 text-slate-400 hover:text-red-500 hover:bg-red-50 rounded-lg transition-colors" title="Logout">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content Area -->
    <main class="lg:pl-72 min-h-screen pb-24 lg:pb-0 transition-all duration-300">
        <!-- Desktop Top Bar -->
        <div class="hidden lg:flex glass-nav sticky top-0 z-20 px-8 py-4 justify-between items-center">
            <h2 class="text-xl font-bold text-slate-800 capitalize"><?= str_replace(['/dashboard', '/'], ['', ' '], parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)) ?: 'Dashboard' ?></h2>
            
            <div class="flex items-center gap-6">
                <!-- Search Bar -->
                <div class="relative hidden md:block group">
                    <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-blue-500 transition-colors"></i>
                    <input type="text" placeholder="Search..." class="pl-10 pr-4 py-2 bg-slate-100 border-none rounded-full text-sm w-64 focus:ring-2 focus:ring-blue-500/20 focus:bg-white transition-all outline-none">
                </div>

                <div class="h-6 w-px bg-slate-200"></div>

                <a href="<?= BASE_PATH ?>/dashboard/create-request" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-full text-sm font-bold shadow-lg shadow-blue-500/25 transition-all hover:-translate-y-0.5 hover:shadow-blue-500/40 flex items-center gap-2">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>New Request</span>
                </a>
                
                <a href="<?= BASE_PATH ?>/logout" class="p-2 text-slate-400 hover:text-red-500 hover:bg-red-50 rounded-lg transition-colors" title="Logout">
                    <i data-lucide="log-out" class="w-5 h-5"></i>
                </a>
            </div>
        </div>

        <!-- Injected Corporate Adverts Banner -->
        <?php
        if (class_exists('AdvertService') && isset($pdo)) {
            $advertService = new AdvertService($pdo);
            $topBanners = $advertService->getActiveAdverts('dashboard_top');
            
            if (!empty($topBanners)) {
                $banner = $topBanners[0];
                echo '
                <div class="px-6 lg:px-8 pt-6 pb-0">
                    <a href="' . htmlspecialchars($banner['target_url'] ?? '#') . '" target="_blank" onclick="trackClick(' . $banner['id'] . ')" class="block relative rounded-xl overflow-hidden shadow-md hover:shadow-lg transition-all group">
                        <img src="' . htmlspecialchars($banner['image_url']) . '" class="w-full h-32 object-cover transition-transform duration-700 group-hover:scale-105" alt="' . htmlspecialchars($banner['title']) . '">
                        <div class="absolute inset-0 bg-gradient-to-r from-black/50 to-transparent flex items-center px-8">
                            <div class="text-white">
                                <p class="text-xs font-bold uppercase tracking-wider opacity-80 mb-1">Sponsored</p>
                                <h3 class="text-2xl font-bold">' . htmlspecialchars($banner['title']) . '</h3>
                                <p class="text-sm opacity-90">' . htmlspecialchars($banner['company_name']) . '</p>
                            </div>
                        </div>
                    </a>
                </div>
                <script>
                    function trackClick(id) {
                        fetch("' . BASE_PATH . '/api/track_click.php?id=" + id, { mode: "no-cors" });
                    }
                </script>
                ';
                
                $advertService->trackImpression($banner['id']);
            }
        }
        ?>
        
        <!-- Content Wrapper -->
        <div class="p-6 lg:p-8">
            <?php if (isset($content)) echo $content; ?>
        </div>
    </main>

    <!-- Mobile navigation is now handled by mobile-nav.php partial -->
    <?php include_once __DIR__ . '/../partials/mobile-nav.php'; ?>

    <script>
        // Initialize Lucide Icons
        lucide.createIcons();
    </script>
</body>
</html>
