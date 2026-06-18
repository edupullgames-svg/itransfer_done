<?php
// Admin Layout
if (!isset($pageTitle)) {
    $pageTitle = 'Admin Dashboard';
}
$currentUser = getCurrentUser();

require_once __DIR__ . '/../../includes/AvatarHelper.php';
$logoUrl = AvatarHelper::getLogoUrl();
$userAvatar = AvatarHelper::getAvatarUrl($currentUser);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - <?= APP_NAME ?> Admin</title>
    <!-- Updated favicon -->
    <link rel="icon" type="image/svg+xml" href="<?= AvatarHelper::getFaviconUrl() ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <!-- Added HTMX and Alpine.js for interactive admin features -->
    <script src="https://unpkg.com/htmx.org@1.9.10"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .sidebar-link.active { background-color: #eff6ff; color: #2563eb; border-right: 3px solid #2563eb; }
    </style>
</head>
<body class="bg-gray-50">
    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <aside class="w-64 bg-white border-r border-gray-200 hidden md:flex flex-col z-10">
            <div class="p-6 border-b border-gray-100">
                <a href="<?= BASE_PATH ?>/admin/dashboard" class="flex items-center gap-3">
                    <!-- Use logo from AvatarHelper -->
                    <img src="<?= $logoUrl ?>" alt="<?= APP_NAME ?>" class="w-8 h-8 rounded-lg" onerror="this.src='<?= BASE_PATH ?>/public/icon.svg'">
                    <span class="font-bold text-xl text-gray-900"><?= APP_NAME ?></span>
                </a>
            </div>
            
            <nav class="flex-1 overflow-y-auto py-4">
                <div class="px-4 mb-2 text-xs font-semibold text-gray-400 uppercase tracking-wider">Overview</div>
                <a href="<?= BASE_PATH ?>/admin/dashboard" class="sidebar-link flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors <?= strpos($_SERVER['REQUEST_URI'], '/admin/dashboard') !== false ? 'active' : '' ?>">
                    <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                    Dashboard
                </a>
                <a href="<?= BASE_PATH ?>/admin/analytics" class="sidebar-link flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors <?= strpos($_SERVER['REQUEST_URI'], '/admin/analytics') !== false ? 'active' : '' ?>">
                    <i data-lucide="bar-chart-2" class="w-5 h-5"></i>
                    Analytics
                </a>

                <div class="px-4 mt-6 mb-2 text-xs font-semibold text-gray-400 uppercase tracking-wider">Management</div>
                <a href="<?= BASE_PATH ?>/admin/users" class="sidebar-link flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors <?= strpos($_SERVER['REQUEST_URI'], '/admin/users') !== false ? 'active' : '' ?>">
                    <i data-lucide="users" class="w-5 h-5"></i>
                    Users
                </a>
                <a href="<?= BASE_PATH ?>/admin/schools" class="sidebar-link flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors <?= strpos($_SERVER['REQUEST_URI'], '/admin/schools') !== false ? 'active' : '' ?>">
                    <i data-lucide="school" class="w-5 h-5"></i>
                    Schools
                </a>
                <a href="<?= BASE_PATH ?>/admin/circuits" class="sidebar-link flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors <?= strpos($_SERVER['REQUEST_URI'], '/admin/circuits') !== false ? 'active' : '' ?>">
                    <i data-lucide="network" class="w-5 h-5"></i>
                    Circuits
                </a>
                <a href="<?= BASE_PATH ?>/admin/regions" class="sidebar-link flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors <?= strpos($_SERVER['REQUEST_URI'], '/admin/regions') !== false ? 'active' : '' ?>">
                    <i data-lucide="map" class="w-5 h-5"></i>
                    Regions
                </a>

                <div class="px-4 mt-6 mb-2 text-xs font-semibold text-gray-400 uppercase tracking-wider">Operations</div>
                <a href="<?= BASE_PATH ?>/admin/transfers" class="sidebar-link flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors <?= strpos($_SERVER['REQUEST_URI'], '/admin/transfers') !== false ? 'active' : '' ?>">
                    <i data-lucide="arrow-left-right" class="w-5 h-5"></i>
                    Transfers
                </a>
                <a href="<?= BASE_PATH ?>/admin/pending-approvals" class="sidebar-link flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors <?= strpos($_SERVER['REQUEST_URI'], '/admin/pending-approvals') !== false ? 'active' : '' ?>">
                    <i data-lucide="check-circle" class="w-5 h-5"></i>
                    Approvals
                </a>
                <a href="<?= BASE_PATH ?>/admin/subscriptions" class="sidebar-link flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors <?= strpos($_SERVER['REQUEST_URI'], '/admin/subscriptions') !== false ? 'active' : '' ?>">
                    <i data-lucide="credit-card" class="w-5 h-5"></i>
                    Subscriptions
                </a>
                
                <div class="px-4 mt-6 mb-2 text-xs font-semibold text-gray-400 uppercase tracking-wider">System</div>
                <a href="<?= BASE_PATH ?>/admin/settings" class="sidebar-link flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors <?= strpos($_SERVER['REQUEST_URI'], '/admin/settings') !== false ? 'active' : '' ?>">
                    <i data-lucide="settings" class="w-5 h-5"></i>
                    Settings
                </a>
                <a href="<?= BASE_PATH ?>/admin/audit_logs" class="sidebar-link flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors <?= strpos($_SERVER['REQUEST_URI'], '/admin/audit_logs') !== false ? 'active' : '' ?>">
                    <i data-lucide="file-text" class="w-5 h-5"></i>
                    Audit Logs
                </a>
                <a href="<?= BASE_PATH ?>/admin/error-logs" class="sidebar-link flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors <?= strpos($_SERVER['REQUEST_URI'], '/admin/error-logs') !== false ? 'active' : '' ?>">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                    Error Logs
                </a>
            </nav>

            <div class="p-4 border-t border-gray-200">
                <div class="flex items-center gap-3 mb-4">
                    <!-- Use AvatarHelper for admin avatar -->
                    <img src="<?= htmlspecialchars($userAvatar) ?>" 
                         alt="<?= htmlspecialchars($currentUser['name']) ?>"
                         class="w-10 h-10 rounded-full object-cover"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div class="w-10 h-10 rounded-full bg-blue-100 items-center justify-center text-blue-600 font-bold hidden">
                        <?= strtoupper(substr($currentUser['name'], 0, 1)) ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-900 truncate"><?= htmlspecialchars($currentUser['name']) ?></p>
                        <p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($currentUser['email']) ?></p>
                    </div>
                </div>
                <a href="<?= BASE_PATH ?>/logout" class="flex items-center justify-center gap-2 w-full px-4 py-2 text-sm font-medium text-red-600 bg-red-50 rounded-lg hover:bg-red-100 transition-colors">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                    Sign Out
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 overflow-y-auto bg-gray-50">
            <!-- Mobile Header -->
            <div class="md:hidden bg-white border-b border-gray-200 p-4 flex items-center justify-between sticky top-0 z-20">
                <a href="<?= BASE_PATH ?>/admin/dashboard" class="flex items-center gap-2">
                    <!-- Use logo in mobile header -->
                    <img src="<?= $logoUrl ?>" alt="<?= APP_NAME ?>" class="w-8 h-8 rounded-lg" onerror="this.src='<?= BASE_PATH ?>/public/icon.svg'">
                    <span class="font-bold text-lg text-gray-900"><?= APP_NAME ?></span>
                </a>
                <button id="mobile-menu-btn" class="p-2 text-gray-600 hover:bg-gray-100 rounded-lg">
                    <i data-lucide="menu" class="w-6 h-6"></i>
                </button>
            </div>

            <!-- Mobile Sidebar (Hidden by default) -->
            <div id="mobile-sidebar" class="fixed inset-0 bg-gray-800 bg-opacity-50 z-30 hidden">
                <div class="bg-white w-64 h-full flex flex-col">
                    <div class="p-4 border-b border-gray-200 flex justify-between items-center">
                        <span class="font-bold text-xl">Menu</span>
                        <button id="close-sidebar-btn" class="p-2 text-gray-600 hover:bg-gray-100 rounded-lg">
                            <i data-lucide="x" class="w-6 h-6"></i>
                        </button>
                    </div>
                    <nav class="flex-1 overflow-y-auto py-4">
                        <!-- Same links as desktop sidebar -->
                        <a href="<?= BASE_PATH ?>/admin/dashboard" class="flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50">
                            <i data-lucide="layout-dashboard" class="w-5 h-5"></i> Dashboard
                        </a>
                        <a href="<?= BASE_PATH ?>/admin/users" class="flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50">
                            <i data-lucide="users" class="w-5 h-5"></i> Users
                        </a>
                        <a href="<?= BASE_PATH ?>/admin/schools" class="flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50">
                            <i data-lucide="school" class="w-5 h-5"></i> Schools
                        </a>
                        <a href="<?= BASE_PATH ?>/admin/circuits" class="flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50">
                            <i data-lucide="network" class="w-5 h-5"></i> Circuits
                        </a>
                        <a href="<?= BASE_PATH ?>/admin/regions" class="flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50">
                            <i data-lucide="map" class="w-5 h-5"></i> Regions
                        </a>
                        <a href="<?= BASE_PATH ?>/admin/transfers" class="flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50">
                            <i data-lucide="arrow-left-right" class="w-5 h-5"></i> Transfers
                        </a>
                        <a href="<?= BASE_PATH ?>/admin/pending-approvals" class="flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50">
                            <i data-lucide="check-circle" class="w-5 h-5"></i> Approvals
                        </a>
                        <a href="<?= BASE_PATH ?>/admin/subscriptions" class="flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50">
                            <i data-lucide="credit-card" class="w-5 h-5"></i> Subscriptions
                        </a>
                        <a href="<?= BASE_PATH ?>/admin/settings" class="flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50">
                            <i data-lucide="settings" class="w-5 h-5"></i> Settings
                        </a>
                        <a href="<?= BASE_PATH ?>/admin/audit_logs" class="flex items-center gap-3 px-6 py-3 text-gray-600 hover:bg-gray-50">
                            <i data-lucide="file-text" class="w-5 h-5"></i> Audit Logs
                        </a>
                        <a href="<?= BASE_PATH ?>/logout" class="flex items-center gap-3 px-6 py-3 text-red-600 hover:bg-red-50 mt-4">
                            <i data-lucide="log-out" class="w-5 h-5"></i> Sign Out
                        </a>
                    </nav>
                </div>
            </div>

            <div class="p-6 md:p-8 max-w-7xl mx-auto">
                <?php if (isset($content)) echo $content; ?>
            </div>
        </main>
    </div>

    <script>
        lucide.createIcons();
        htmx.process(); // Initialize HTMX
        
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const closeSidebarBtn = document.getElementById('close-sidebar-btn');
        const mobileSidebar = document.getElementById('mobile-sidebar');

        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', () => {
                mobileSidebar.classList.remove('hidden');
            });
        }

        if (closeSidebarBtn) {
            closeSidebarBtn.addEventListener('click', () => {
                mobileSidebar.classList.add('hidden');
            });
        }

        if (mobileSidebar) {
            mobileSidebar.addEventListener('click', (e) => {
                if (e.target === mobileSidebar) {
                    mobileSidebar.classList.add('hidden');
                }
            });
        }
    </script>
</body>
</html>
