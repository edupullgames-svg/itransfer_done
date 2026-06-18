<?php
// Sales Admin Layout
$currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

require_once __DIR__ . '/../../includes/AvatarHelper.php';
$logoUrl = AvatarHelper::getLogoUrl();
$userAvatar = AvatarHelper::getAvatarUrl(Auth::user());
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Sales Dashboard' ?> - <?= APP_NAME ?></title>
    <!-- Use favicon from AvatarHelper -->
    <link rel="icon" type="image/svg+xml" href="<?= AvatarHelper::getFaviconUrl() ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <aside class="hidden md:flex flex-col w-64 bg-slate-900 text-white border-r border-slate-800">
            <div class="h-16 flex items-center px-6 border-b border-slate-800 bg-slate-950">
                <a href="<?= BASE_PATH ?>/sales/dashboard" class="flex items-center gap-2 font-bold text-lg">
                    <!-- Use logo from AvatarHelper -->
                    <img src="<?= $logoUrl ?>" alt="<?= APP_NAME ?>" class="w-8 h-8 rounded-lg" onerror="this.src='<?= BASE_PATH ?>/public/icon.svg'">
                    <span>Sales Portal</span>
                </a>
            </div>

            <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1">
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider px-3 mb-2">Management</div>
                
                <a href="<?= BASE_PATH ?>/sales/dashboard" class="flex items-center px-3 py-2.5 rounded-lg group transition-colors <?= strpos($currentPath, '/sales/dashboard') !== false ? 'bg-blue-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' ?>">
                    <i data-lucide="layout-dashboard" class="w-5 h-5 mr-3"></i>
                    Dashboard
                </a>

                <!-- Added Escrow & Clients menu items for sales admin -->
                <a href="<?= BASE_PATH ?>/sales/escrow" class="flex items-center px-3 py-2.5 rounded-lg group transition-colors <?= strpos($currentPath, '/sales/escrow') !== false ? 'bg-blue-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' ?>">
                    <i data-lucide="shield-check" class="w-5 h-5 mr-3"></i>
                    Escrow & Payments
                    <?php 
                    // Show badge if there are pending items
                    try {
                        require_once __DIR__ . '/../../includes/EscrowService.php';
                        $escrowService = new EscrowService($pdo);
                        $stats = $escrowService->getStats();
                        $pending = ($stats['pops_pending'] ?? 0) + ($stats['payouts_pending'] ?? 0);
                        if ($pending > 0): 
                    ?>
                    <span class="ml-auto bg-orange-500 text-white text-xs font-bold px-2 py-0.5 rounded-full"><?= $pending ?></span>
                    <?php endif; } catch(Exception $e) {} ?>
                </a>

                <a href="<?= BASE_PATH ?>/sales/adverts" class="flex items-center px-3 py-2.5 rounded-lg group transition-colors <?= strpos($currentPath, '/sales/adverts') !== false ? 'bg-blue-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' ?>">
                    <i data-lucide="megaphone" class="w-5 h-5 mr-3"></i>
                    Adverts
                </a>
                
                <a href="<?= BASE_PATH ?>/sales/clients" class="flex items-center px-3 py-2.5 rounded-lg group transition-colors <?= strpos($currentPath, '/sales/clients') !== false ? 'bg-blue-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' ?>">
                    <i data-lucide="users" class="w-5 h-5 mr-3"></i>
                    Clients
                </a>

                <a href="<?= BASE_PATH ?>/sales/invoices" class="flex items-center px-3 py-2.5 rounded-lg group transition-colors <?= strpos($currentPath, '/sales/invoices') !== false ? 'bg-blue-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' ?>">
                    <i data-lucide="file-text" class="w-5 h-5 mr-3"></i>
                    Invoices
                </a>

                <a href="<?= BASE_PATH ?>/sales/campaigns" class="flex items-center px-3 py-2.5 rounded-lg group transition-colors <?= strpos($currentPath, '/sales/campaigns') !== false ? 'bg-blue-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' ?>">
                    <i data-lucide="mail" class="w-5 h-5 mr-3"></i>
                    Campaigns
                </a>

                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider px-3 mt-6 mb-2">System</div>
                
                <a href="<?= BASE_PATH ?>/sales/settings" class="flex items-center px-3 py-2.5 rounded-lg group transition-colors <?= strpos($currentPath, '/sales/settings') !== false ? 'bg-blue-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' ?>">
                    <i data-lucide="settings" class="w-5 h-5 mr-3"></i>
                    Settings
                </a>
            </nav>

            <!-- User Profile & Logout at bottom -->
            <div class="p-4 border-t border-slate-800 bg-slate-950">
                <div class="flex items-center gap-3 mb-3">
                    <!-- Use AvatarHelper for user avatar -->
                    <img src="<?= htmlspecialchars($userAvatar) ?>" 
                         alt="<?= htmlspecialchars(Auth::user()['name'] ?? 'User') ?>"
                         class="w-10 h-10 rounded-full object-cover"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div class="w-10 h-10 rounded-full bg-blue-600 items-center justify-center text-sm font-bold hidden">
                        <?= strtoupper(substr(Auth::user()['name'] ?? 'S', 0, 1)) ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-white truncate"><?= Auth::user()['name'] ?? 'Sales Admin' ?></p>
                        <p class="text-xs text-slate-500 truncate"><?= Auth::user()['email'] ?? '' ?></p>
                    </div>
                </div>
                <a href="<?= BASE_PATH ?>/logout" class="flex items-center justify-center gap-2 w-full px-4 py-2 bg-red-600/20 text-red-400 rounded-lg hover:bg-red-600 hover:text-white transition-colors font-medium">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                    Logout
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 flex flex-col min-w-0 overflow-hidden bg-slate-50">
            <!-- Mobile Header -->
            <header class="md:hidden flex items-center justify-between h-16 px-4 border-b border-slate-200 bg-white">
                <a href="<?= BASE_PATH ?>/sales/dashboard" class="flex items-center font-bold text-slate-800">
                    <!-- Use logo in mobile header -->
                    <img src="<?= $logoUrl ?>" alt="<?= APP_NAME ?>" class="w-8 h-8 rounded-lg mr-2" onerror="this.src='<?= BASE_PATH ?>/public/icon.svg'">
                    Sales Portal
                </a>
                <button onclick="toggleMobileMenu()" class="text-slate-500 hover:text-slate-700">
                    <i data-lucide="menu" class="w-6 h-6"></i>
                </button>
            </header>
            
            <!-- Mobile Menu Drawer -->
            <div id="mobileMenu" class="hidden md:hidden fixed inset-0 z-50 bg-black/50" onclick="toggleMobileMenu()">
                <div class="absolute right-0 top-0 h-full w-72 bg-slate-900 p-4" onclick="event.stopPropagation()">
                    <div class="flex justify-between items-center mb-6">
                        <span class="text-white font-bold">Menu</span>
                        <button onclick="toggleMobileMenu()" class="text-slate-400 hover:text-white">
                            <i data-lucide="x" class="w-6 h-6"></i>
                        </button>
                    </div>
                    <nav class="space-y-2">
                        <a href="<?= BASE_PATH ?>/sales/dashboard" class="flex items-center px-3 py-2.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white">
                            <i data-lucide="layout-dashboard" class="w-5 h-5 mr-3"></i> Dashboard
                        </a>
                        <a href="<?= BASE_PATH ?>/sales/escrow" class="flex items-center px-3 py-2.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white">
                            <i data-lucide="shield-check" class="w-5 h-5 mr-3"></i> Escrow
                        </a>
                        <a href="<?= BASE_PATH ?>/sales/adverts" class="flex items-center px-3 py-2.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white">
                            <i data-lucide="megaphone" class="w-5 h-5 mr-3"></i> Adverts
                        </a>
                        <a href="<?= BASE_PATH ?>/sales/clients" class="flex items-center px-3 py-2.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white">
                            <i data-lucide="users" class="w-5 h-5 mr-3"></i> Clients
                        </a>
                        <a href="<?= BASE_PATH ?>/sales/invoices" class="flex items-center px-3 py-2.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white">
                            <i data-lucide="file-text" class="w-5 h-5 mr-3"></i> Invoices
                        </a>
                        <a href="<?= BASE_PATH ?>/sales/settings" class="flex items-center px-3 py-2.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white">
                            <i data-lucide="settings" class="w-5 h-5 mr-3"></i> Settings
                        </a>
                        <hr class="border-slate-700 my-4">
                        <a href="<?= BASE_PATH ?>/logout" class="flex items-center px-3 py-2.5 rounded-lg text-red-400 hover:bg-red-600/20">
                            <i data-lucide="log-out" class="w-5 h-5 mr-3"></i> Logout
                        </a>
                    </nav>
                </div>
            </div>

            <div class="flex-1 overflow-auto p-4 md:p-8">
                <div class="max-w-7xl mx-auto">
                    <?= $content ?? '' ?>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        lucide.createIcons();
        
        function toggleMobileMenu() {
            const menu = document.getElementById('mobileMenu');
            menu.classList.toggle('hidden');
        }
    </script>
</body>
</html>
