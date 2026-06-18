<?php
$currentPath = $_SERVER['REQUEST_URI'] ?? '';
$basePath = BASE_PATH;
$adminRole = Auth::user()['role'] ?? '';
$isSuperAdmin = in_array($adminRole, ['super_admin', 'admin']);
?>

<!-- Professional Admin Sidebar -->
<aside class="w-64 bg-slate-900 min-h-screen fixed left-0 top-0 shadow-2xl z-40 flex flex-col">
    <!-- Header -->
    <div class="p-6 border-b border-slate-700">
        <a href="<?= BASE_PATH ?>/admin/dashboard" class="flex items-center gap-3">
            <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center">
                <i data-lucide="layout-dashboard" class="w-6 h-6 text-white"></i>
            </div>
            <div>
                <h2 class="text-white font-bold text-lg">Admin Panel</h2>
                <p class="text-slate-400 text-xs">iTransfer Namibia</p>
            </div>
        </a>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 overflow-y-auto py-4 px-3">
        <!-- Dashboard -->
        <div class="mb-6">
            <a href="<?= BASE_PATH ?>/admin/dashboard" class="nav-item <?= strpos($currentPath, '/admin/dashboard') !== false ? 'active' : '' ?>">
                <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                <span>Dashboard</span>
            </a>
        </div>

        <!-- Core Management -->
        <div class="mb-6">
            <p class="text-slate-500 text-xs font-bold uppercase tracking-wider px-3 mb-2">Core Management</p>
            
            <a href="<?= BASE_PATH ?>/admin/users" class="nav-item <?= strpos($currentPath, '/admin/users') !== false ? 'active' : '' ?>">
                <i data-lucide="users" class="w-5 h-5"></i>
                <span>User Management</span>
                <?php
                $pendingUsersStmt = $pdo->query("SELECT COUNT(*) FROM users WHERE approval_status = 'pending'");
                $pendingUsers = $pendingUsersStmt->fetchColumn();
                if ($pendingUsers > 0):
                ?>
                <span class="ml-auto bg-amber-500 text-white text-xs font-bold px-2 py-0.5 rounded-full"><?= $pendingUsers ?></span>
                <?php endif; ?>
            </a>
            
            <a href="<?= BASE_PATH ?>/admin/transfers" class="nav-item <?= strpos($currentPath, '/admin/transfers') !== false && strpos($currentPath, '/admin/transfer-detail') === false ? 'active' : '' ?>">
                <i data-lucide="arrow-left-right" class="w-5 h-5"></i>
                <span>Transfer Requests</span>
            </a>
            
            <a href="<?= BASE_PATH ?>/admin/payments" class="nav-item <?= strpos($currentPath, '/admin/payments') !== false ? 'active' : '' ?>">
                <i data-lucide="credit-card" class="w-5 h-5"></i>
                <span>Payments</span>
                <?php
                $pendingPaymentsStmt = $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'");
                $pendingPayments = $pendingPaymentsStmt->fetchColumn();
                if ($pendingPayments > 0):
                ?>
                <span class="ml-auto bg-green-500 text-white text-xs font-bold px-2 py-0.5 rounded-full"><?= $pendingPayments ?></span>
                <?php endif; ?>
            </a>
            
            <a href="<?= BASE_PATH ?>/admin/subscriptions" class="nav-item <?= strpos($currentPath, '/admin/subscriptions') !== false ? 'active' : '' ?>">
                <i data-lucide="crown" class="w-5 h-5"></i>
                <span>Subscriptions</span>
            </a>
        </div>

        <!-- Marketing & Revenue -->
        <div class="mb-6">
            <p class="text-slate-500 text-xs font-bold uppercase tracking-wider px-3 mb-2">Marketing</p>
            
            <a href="<?= BASE_PATH ?>/admin/campaigns" class="nav-item <?= strpos($currentPath, '/admin/campaigns') !== false ? 'active' : '' ?>">
                <i data-lucide="megaphone" class="w-5 h-5"></i>
                <span>Ad Campaigns</span>
            </a>
            
            <a href="<?= BASE_PATH ?>/admin/adverts" class="nav-item <?= strpos($currentPath, '/admin/adverts') !== false ? 'active' : '' ?>">
                <i data-lucide="layout-template" class="w-5 h-5"></i>
                <span>Advert Manager</span>
            </a>
            
            <a href="<?= BASE_PATH ?>/admin/email-campaigns" class="nav-item <?= strpos($currentPath, '/admin/email-campaigns') !== false ? 'active' : '' ?>">
                <i data-lucide="mail" class="w-5 h-5"></i>
                <span>Email Campaigns</span>
            </a>
        </div>

        <!-- System Data -->
        <div class="mb-6">
            <p class="text-slate-500 text-xs font-bold uppercase tracking-wider px-3 mb-2">System Data</p>
            
            <a href="<?= BASE_PATH ?>/admin/schools" class="nav-item <?= strpos($currentPath, '/admin/schools') !== false ? 'active' : '' ?>">
                <i data-lucide="school" class="w-5 h-5"></i>
                <span>Schools</span>
            </a>
            
            <a href="<?= BASE_PATH ?>/admin/regions" class="nav-item <?= strpos($currentPath, '/admin/regions') !== false ? 'active' : '' ?>">
                <i data-lucide="map" class="w-5 h-5"></i>
                <span>Regions</span>
            </a>
            
            <a href="<?= BASE_PATH ?>/admin/circuits" class="nav-item <?= strpos($currentPath, '/admin/circuits') !== false ? 'active' : '' ?>">
                <i data-lucide="network" class="w-5 h-5"></i>
                <span>Circuits</span>
            </a>
        </div>

        <!-- Analytics & Reports -->
        <div class="mb-6">
            <p class="text-slate-500 text-xs font-bold uppercase tracking-wider px-3 mb-2">Analytics</p>
            
            <a href="<?= BASE_PATH ?>/admin/analytics" class="nav-item <?= strpos($currentPath, '/admin/analytics') !== false ? 'active' : '' ?>">
                <i data-lucide="bar-chart-3" class="w-5 h-5"></i>
                <span>Analytics</span>
            </a>
            
            <a href="<?= BASE_PATH ?>/admin/reports" class="nav-item <?= strpos($currentPath, '/admin/reports') !== false ? 'active' : '' ?>">
                <i data-lucide="file-text" class="w-5 h-5"></i>
                <span>Reports</span>
            </a>
            
            <a href="<?= BASE_PATH ?>/admin/audit-logs" class="nav-item <?= strpos($currentPath, '/admin/audit-logs') !== false ? 'active' : '' ?>">
                <i data-lucide="shield-check" class="w-5 h-5"></i>
                <span>Audit Logs</span>
            </a>
        </div>

        <!-- System -->
        <?php if ($isSuperAdmin): ?>
        <div class="mb-6">
            <p class="text-slate-500 text-xs font-bold uppercase tracking-wider px-3 mb-2">System</p>
            
            <a href="<?= BASE_PATH ?>/admin/settings" class="nav-item <?= strpos($currentPath, '/admin/settings') !== false ? 'active' : '' ?>">
                <i data-lucide="settings" class="w-5 h-5"></i>
                <span>Settings</span>
            </a>
            
            <a href="<?= BASE_PATH ?>/admin/system-health" class="nav-item <?= strpos($currentPath, '/admin/system-health') !== false ? 'active' : '' ?>">
                <i data-lucide="activity" class="w-5 h-5"></i>
                <span>System Health</span>
            </a>
            
            <a href="<?= BASE_PATH ?>/admin/error-logs" class="nav-item <?= strpos($currentPath, '/admin/error-logs') !== false ? 'active' : '' ?>">
                <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                <span>Error Logs</span>
            </a>
        </div>
        <?php endif; ?>
    </nav>

    <!-- Footer -->
    <div class="p-4 border-t border-slate-700">
        <div class="flex items-center gap-3 mb-3">
            <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-purple-600 rounded-full flex items-center justify-center">
                <span class="text-white font-bold text-sm"><?= strtoupper(substr(Auth::user()['name'] ?? 'A', 0, 1)) ?></span>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-white text-sm font-medium truncate"><?= Auth::user()['name'] ?? 'Admin' ?></p>
                <p class="text-slate-400 text-xs truncate"><?= ucfirst(str_replace('_', ' ', $adminRole)) ?></p>
            </div>
        </div>
        <a href="<?= BASE_PATH ?>/logout" class="flex items-center justify-center gap-2 w-full py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-lg transition-colors">
            <i data-lucide="log-out" class="w-4 h-4"></i>
            <span class="text-sm font-medium">Logout</span>
        </a>
    </div>
</aside>

<!-- Mobile Menu Toggle -->
<button id="mobile-menu-toggle" class="lg:hidden fixed top-4 left-4 z-50 p-2 bg-slate-900 text-white rounded-lg shadow-lg">
    <i data-lucide="menu" class="w-6 h-6"></i>
</button>

<style>
.nav-item {
    @apply flex items-center gap-3 px-3 py-2.5 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white transition-all mb-1 relative;
}
.nav-item.active {
    @apply bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-lg;
}
.nav-item.active::before {
    content: '';
    @apply absolute left-0 top-1/2 -translate-y-1/2 w-1 h-8 bg-white rounded-r-full;
}
</style>

<script>
// Mobile menu toggle
document.getElementById('mobile-menu-toggle')?.addEventListener('click', function() {
    document.querySelector('aside').classList.toggle('hidden');
});

// Initialize Lucide icons
if (typeof lucide !== 'undefined') {
    lucide.createIcons();
}
</script>
