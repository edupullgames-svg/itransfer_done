<?php
require_once __DIR__ . '/../../includes/Auth.php';

$currentUser = Auth::user();
$canAccessFinancials = Auth::canAccessFinancials();
$isAccountManager = Auth::isAccountManager();
?>

<aside class="fixed top-0 left-0 z-40 w-64 h-screen pt-20 transition-transform -translate-x-full bg-white border-r border-gray-200 sm:translate-x-0">
    <div class="h-full px-3 pb-4 overflow-y-auto bg-white">
        <ul class="space-y-2 font-medium">
            <!-- Dashboard -->
            <li>
                <!-- Account Manager routes to their own dashboard -->
                <a href="<?= BASE_PATH ?>/admin/<?= $isAccountManager ? 'account-manager.php' : 'dashboard.php' ?>" class="flex items-center p-2 text-gray-900 rounded-lg hover:bg-gray-100 group">
                    <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                    <span class="ms-3">Dashboard</span>
                </a>
            </li>

            <!-- Users Management -->
            <li>
                <a href="<?= BASE_PATH ?>/admin/users.php" class="flex items-center p-2 text-gray-900 rounded-lg hover:bg-gray-100 group">
                    <i data-lucide="users" class="w-5 h-5"></i>
                    <span class="ms-3">Users</span>
                </a>
            </li>

            <!-- Matches -->
            <li>
                <a href="<?= BASE_PATH ?>/admin/matches.php" class="flex items-center p-2 text-gray-900 rounded-lg hover:bg-gray-100 group">
                    <i data-lucide="heart-handshake" class="w-5 h-5"></i>
                    <span class="ms-3">Matches</span>
                </a>
            </li>
            
            <!-- Recalculate Matches -->
            <li>
                <a href="<?= BASE_PATH ?>/admin/recalculate-matches.php" class="flex items-center p-2 text-gray-900 rounded-lg hover:bg-gray-100 group">
                    <i data-lucide="refresh-cw" class="w-5 h-5"></i>
                    <span class="ms-3">Recalculate Matches</span>
                </a>
            </li>

            <!-- Transfers -->
            <li>
                <a href="<?= BASE_PATH ?>/admin/transfers.php" class="flex items-center p-2 text-gray-900 rounded-lg hover:bg-gray-100 group">
                    <i data-lucide="repeat" class="w-5 h-5"></i>
                    <span class="ms-3">Transfers</span>
                </a>
            </li>

            <!-- Financial sections only visible to Super Admin and Admin -->
            <?php if ($canAccessFinancials): ?>
            <li>
                <a href="<?= BASE_PATH ?>/admin/payments/index.php" class="flex items-center p-2 text-gray-900 rounded-lg hover:bg-gray-100 group">
                    <i data-lucide="credit-card" class="w-5 h-5"></i>
                    <span class="ms-3">Payments</span>
                </a>
            </li>

            <li>
                <a href="<?= BASE_PATH ?>/admin/subscriptions.php" class="flex items-center p-2 text-gray-900 rounded-lg hover:bg-gray-100 group">
                    <i data-lucide="package" class="w-5 h-5"></i>
                    <span class="ms-3">Subscriptions</span>
                </a>
            </li>

            <li>
                <a href="<?= BASE_PATH ?>/admin/escrow/index.php" class="flex items-center p-2 text-gray-900 rounded-lg hover:bg-gray-100 group">
                    <i data-lucide="shield-check" class="w-5 h-5"></i>
                    <span class="ms-3">Escrow</span>
                </a>
            </li>
            <?php endif; ?>

            <!-- Account Managers section only visible to Super Admin -->
            <?php if ($currentUser['role'] === 'super_admin'): ?>
            <li>
                <a href="<?= BASE_PATH ?>/admin/account-managers/index.php" class="flex items-center p-2 text-gray-900 rounded-lg hover:bg-gray-100 group">
                    <i data-lucide="user-cog" class="w-5 h-5"></i>
                    <span class="ms-3">Account Managers</span>
                </a>
            </li>
            <?php endif; ?>

            <!-- Reports -->
            <li>
                <a href="<?= BASE_PATH ?>/admin/reports.php" class="flex items-center p-2 text-gray-900 rounded-lg hover:bg-gray-100 group">
                    <i data-lucide="bar-chart" class="w-5 h-5"></i>
                    <span class="ms-3">Reports</span>
                </a>
            </li>

            <!-- Settings -->
            <li>
                <a href="<?= BASE_PATH ?>/admin/settings.php" class="flex items-center p-2 text-gray-900 rounded-lg hover:bg-gray-100 group">
                    <i data-lucide="settings" class="w-5 h-5"></i>
                    <span class="ms-3">Settings</span>
                </a>
            </li>
        </ul>
    </div>
</aside>
