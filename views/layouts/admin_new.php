<?php
// Admin Layout - Dark Command Center Theme
// Used by various admin views
if (!defined('CONFIG_LOADED')) {
    require_once __DIR__ . '/../../config.php';
}
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AvatarHelper.php';

if (!Auth::check()) {
    header('Location: ' . BASE_PATH . '/admin');
    exit;
}

$user = Auth::user();
if (!in_array($user['role'] ?? '', ['admin', 'super_admin'])) {
    header('Location: ' . BASE_PATH . '/dashboard');
    exit;
}

$currentPath = $_SERVER['REQUEST_URI'] ?? '';

// Get unread notification count
$unreadCount = 0;
try {
    $stmt = $GLOBALS['pdo']->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE (user_id = ? OR user_id IS NULL) AND is_read = 0");
    $stmt->execute([$user['id']]);
    $unreadCount = $stmt->fetch()['cnt'] ?? 0;
} catch (Exception $e) {
    // Ignore
}

$logoUrl = AvatarHelper::getLogoUrl();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Admin' ?> - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .dark-sidebar {
            background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
        }
        .sidebar-link {
            color: #94a3b8;
        }
        .sidebar-link:hover {
            background: rgba(59, 130, 246, 0.1);
            color: #60a5fa;
        }
        .sidebar-link.active {
            background: rgba(59, 130, 246, 0.2);
            color: #60a5fa;
            border-left: 3px solid #3b82f6;
        }
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #ef4444;
            color: white;
            font-size: 10px;
            padding: 2px 6px;
            border-radius: 9999px;
            font-weight: 700;
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen flex">

    <!-- Sidebar - Dark Command Center Style -->
    <aside class="w-64 dark-sidebar hidden md:flex flex-col fixed h-full z-20">
        <div class="p-6 border-b border-slate-700 flex items-center justify-center">
            <a href="<?= BASE_PATH ?>/admin/dashboard" class="flex items-center gap-3">
                <!-- Fixed logo path to use AvatarHelper -->
                <img src="<?= $logoUrl ?>" alt="Logo" class="h-12 w-auto brightness-0 invert" onerror="this.onerror=null; this.src='<?= BASE_PATH ?>/assets/logo.png';">
            </a>
        </div>
        
        <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1">
            <p class="px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Overview</p>
            
            <a href="<?= BASE_PATH ?>/admin/dashboard" class="sidebar-link flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-colors <?= strpos($currentPath, '/admin/dashboard') !== false && strpos($currentPath, '/admin/dashboard') === strrpos($currentPath, '/admin/dashboard') ? 'active' : '' ?>">
                <i data-lucide="layout-dashboard" class="w-5 h-5 mr-3"></i>
                Dashboard
            </a>
            
            <a href="<?= BASE_PATH ?>/admin/analytics" class="sidebar-link flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-colors <?= strpos($currentPath, '/admin/analytics') !== false ? 'active' : '' ?>">
                <i data-lucide="bar-chart-2" class="w-5 h-5 mr-3"></i>
                Analytics
            </a>

            <p class="px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider mt-6 mb-2">Revenue</p>

            <!-- Added Payments link -->
            <a href="<?= BASE_PATH ?>/admin/payments" class="sidebar-link flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-colors <?= strpos($currentPath, '/admin/payments') !== false ? 'active' : '' ?>">
                <i data-lucide="credit-card" class="w-5 h-5 mr-3"></i>
                Payments
            </a>

            <!-- Added Escrow link -->
            <a href="<?= BASE_PATH ?>/admin/escrow" class="sidebar-link flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-colors <?= strpos($currentPath, '/admin/escrow') !== false ? 'active' : '' ?>">
                <i data-lucide="shield-check" class="w-5 h-5 mr-3"></i>
                Escrow
            </a>

            <!-- Added Adverts link -->
            <a href="<?= BASE_PATH ?>/admin/adverts" class="sidebar-link flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-colors <?= strpos($currentPath, '/admin/adverts') !== false ? 'active' : '' ?>">
                <i data-lucide="megaphone" class="w-5 h-5 mr-3"></i>
                Adverts
            </a>

            <p class="px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider mt-6 mb-2">Management</p>

            <a href="<?= BASE_PATH ?>/admin/users" class="sidebar-link flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-colors <?= strpos($currentPath, '/admin/users') !== false || strpos($currentPath, '/admin/user-detail') !== false ? 'active' : '' ?>">
                <i data-lucide="users" class="w-5 h-5 mr-3"></i>
                Users
            </a>
            
            <a href="<?= BASE_PATH ?>/admin/transfers" class="sidebar-link flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-colors <?= strpos($currentPath, '/admin/transfers') !== false || strpos($currentPath, '/admin/transfer-detail') !== false ? 'active' : '' ?>">
                <i data-lucide="arrow-left-right" class="w-5 h-5 mr-3"></i>
                Transfers
            </a>

            <a href="<?= BASE_PATH ?>/admin/schools" class="sidebar-link flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-colors <?= strpos($currentPath, '/admin/schools') !== false ? 'active' : '' ?>">
                <i data-lucide="school" class="w-5 h-5 mr-3"></i>
                Schools
            </a>

            <a href="<?= BASE_PATH ?>/admin/regions" class="sidebar-link flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-colors <?= strpos($currentPath, '/admin/regions') !== false ? 'active' : '' ?>">
                <i data-lucide="map" class="w-5 h-5 mr-3"></i>
                Regions & Circuits
            </a>

            <a href="<?= BASE_PATH ?>/admin/map" class="sidebar-link flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-colors <?= strpos($currentPath, '/admin/map') !== false ? 'active' : '' ?>">
                <i data-lucide="map-pin" class="w-5 h-5 mr-3"></i>
                Live Map
            </a>

            <p class="px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider mt-6 mb-2">System</p>

            <a href="<?= BASE_PATH ?>/admin/settings" class="sidebar-link flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-colors <?= strpos($currentPath, '/admin/settings') !== false ? 'active' : '' ?>">
                <i data-lucide="settings" class="w-5 h-5 mr-3"></i>
                Settings
            </a>
            
            <a href="<?= BASE_PATH ?>/admin/audit_logs" class="sidebar-link flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-colors <?= strpos($currentPath, '/admin/audit') !== false ? 'active' : '' ?>">
                <i data-lucide="file-text" class="w-5 h-5 mr-3"></i>
                Audit Logs
            </a>

            <a href="<?= BASE_PATH ?>/admin/notifications" class="sidebar-link flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-colors <?= strpos($currentPath, '/admin/notifications') !== false ? 'active' : '' ?> relative">
                <i data-lucide="bell" class="w-5 h-5 mr-3"></i>
                Notifications
                <?php if ($unreadCount > 0): ?>
                    <span class="notification-badge" id="admin-notif-badge"><?= $unreadCount ?></span>
                <?php endif; ?>
            </a>
        </nav>

        <div class="p-4 border-t border-slate-700">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-full bg-amber-500 flex items-center justify-center text-slate-900 font-bold">
                    <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
                </div>
                <div class="overflow-hidden">
                    <p class="text-sm font-medium text-white truncate"><?= htmlspecialchars($user['name'] ?? 'User') ?></p>
                    <p class="text-xs text-slate-400 truncate"><?= htmlspecialchars($user['email'] ?? '') ?></p>
                </div>
            </div>
            <a href="<?= BASE_PATH ?>/logout" class="flex items-center justify-center w-full px-4 py-2 text-sm font-medium text-red-400 bg-red-900/30 rounded-lg hover:bg-red-900/50 transition-colors">
                <i data-lucide="log-out" class="w-4 h-4 mr-2"></i>
                Logout
            </a>
        </div>
    </aside>

    <!-- Mobile Header -->
    <div class="md:hidden fixed top-0 left-0 right-0 bg-slate-900 border-b border-slate-700 z-30 px-4 py-3 flex items-center justify-between">
        <a href="<?= BASE_PATH ?>/admin/dashboard">
            <!-- Fixed mobile logo path -->
            <img src="<?= $logoUrl ?>" alt="Logo" class="h-8 w-auto brightness-0 invert" onerror="this.onerror=null; this.src='<?= BASE_PATH ?>/assets/logo.png';">
        </a>
        <button id="mobile-menu-btn" class="p-2 rounded-lg text-slate-300 hover:bg-slate-800">
            <i data-lucide="menu" class="w-6 h-6"></i>
        </button>
    </div>

    <!-- Main Content -->
    <main class="flex-1 md:ml-64 p-4 md:p-8 pt-20 md:pt-8 overflow-y-auto">
        <?php if (isset($pageTitle)): ?>
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900"><?= htmlspecialchars($pageTitle) ?></h1>
            <?php if (isset($pageSubtitle)): ?>
                <p class="text-gray-500"><?= htmlspecialchars($pageSubtitle) ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Output the page content -->
        <?php if (isset($content)) echo $content; ?>
    </main>

    <script>
        lucide.createIcons();
        
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const sidebar = document.querySelector('aside');
        
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', () => {
                sidebar.classList.toggle('hidden');
                sidebar.classList.toggle('flex');
                sidebar.classList.toggle('w-full');
                sidebar.classList.toggle('fixed');
                sidebar.classList.toggle('inset-0');
                sidebar.classList.toggle('z-40');
            });
        }

        function updateNotificationBadge() {
            fetch('<?= BASE_PATH ?>/api/notifications/get.php?limit=1')
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.unread_count > 0) {
                        const badge = document.getElementById('admin-notif-badge');
                        if (badge) {
                            badge.textContent = data.unread_count;
                            badge.style.display = 'block';
                        }
                    }
                })
                .catch(err => console.error('Failed to fetch notifications:', err));
        }
        
        setInterval(updateNotificationBadge, 10000);
        updateNotificationBadge();
    </script>
</body>
</html>
