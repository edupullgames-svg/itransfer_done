<?php
/**
 * Admin Dashboard - COMMAND CENTER STYLE
 * Real-time analytics, modern UI, comprehensive management
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

// Ensure admin access
if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$adminUser = Auth::user();

// Fetch comprehensive stats
try {
    // Core stats
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE LOWER(role) IN ('teacher', 'hod', 'principal', 'secretary')");
    $totalUsers = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE approval_status = 'pending'");
    $pendingApprovals = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM transfer_requests WHERE status IN ('active', 'open')");
    $activeTransfers = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM transfer_requests WHERE status = 'completed'");
    $completedTransfers = $stmt->fetchColumn();

    // Revenue stats
    $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'approved' AND MONTH(created_at) = MONTH(CURRENT_DATE())");
    $monthlyRevenue = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'approved'");
    $totalRevenue = $stmt->fetchColumn();

    // Subscription stats
    $stmt = $pdo->query("SELECT COUNT(*) FROM subscriptions WHERE status = 'active' AND plan_type = 'premium'");
    $premiumUsers = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM subscriptions WHERE status = 'active' AND plan_type = 'standard'");
    $standardUsers = $stmt->fetchColumn();

    // Pending payments
    $stmt = $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'");
    $pendingPayments = $stmt->fetchColumn();

    // Escrow stats
    $stmt = $pdo->query("SELECT COUNT(*) FROM escrow_offers WHERE status NOT IN ('completed', 'cancelled', 'expired')");
    $activeEscrows = $stmt->fetchColumn() ?: 0;

    $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM escrow_offers WHERE status IN ('pop_verified', 'documents_pending', 'transfer_complete')");
    $escrowHoldings = $stmt->fetchColumn() ?: 0;

    // Active adverts
    $stmt = $pdo->query("SELECT COUNT(*) FROM adverts WHERE status = 'active'");
    $activeAdverts = $stmt->fetchColumn() ?: 0;

    // Today's registrations
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()");
    $todayRegistrations = $stmt->fetchColumn();

    // Recent users
    $stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 8");
    $recentUsers = $stmt->fetchAll();

    // Recent transfers
    $stmt = $pdo->query("
        SELECT tr.*, u.name as user_name, u.profile_picture_url, u.gender, u.role as user_role
        FROM transfer_requests tr 
        JOIN users u ON tr.user_id = u.id 
        ORDER BY tr.created_at DESC LIMIT 6
    ");
    $recentTransfers = $stmt->fetchAll();

    // Recent payments
    $stmt = $pdo->query("
        SELECT p.*, u.name as user_name 
        FROM payments p 
        JOIN users u ON p.user_id = u.id 
        WHERE p.status = 'pending'
        ORDER BY p.created_at DESC LIMIT 5
    ");
    $pendingPaymentsList = $stmt->fetchAll();

    $stmt = $pdo->query("SELECT role, COUNT(*) as count FROM users WHERE status = 'active' AND LOWER(role) IN ('teacher', 'hod', 'principal', 'secretary') GROUP BY role");
    $roleCounts = [];
    while ($row = $stmt->fetch()) {
        $roleCounts[strtolower($row['role'])] = $row['count'];
    }

} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    $totalUsers = $pendingApprovals = $activeTransfers = $completedTransfers = 0;
    $monthlyRevenue = $totalRevenue = $premiumUsers = $standardUsers = 0;
    $pendingPayments = $activeEscrows = $escrowHoldings = $activeAdverts = 0;
    $todayRegistrations = 0;
    $recentUsers = $recentTransfers = $pendingPaymentsList = [];
    $roleCounts = [];
}

ob_start();
?>

<style>
@keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
@keyframes pulse-glow { 0%, 100% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.4); } 50% { box-shadow: 0 0 20px 5px rgba(59, 130, 246, 0.2); } }
@keyframes countUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
.card-enter { opacity: 0; animation: slideUp 0.5s ease-out forwards; }
.stat-pulse { animation: pulse-glow 3s infinite; }
.number-animate { animation: countUp 0.5s ease-out forwards; }

/* Toast notification styles */
.toast-container { position: fixed; top: 20px; right: 20px; z-index: 9999; }
.toast { display: flex; align-items: center; gap: 12px; padding: 16px 20px; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); animation: slideInRight 0.3s ease-out; max-width: 400px; }
.toast-success { background: linear-gradient(135deg, #10b981, #059669); color: white; }
.toast-error { background: linear-gradient(135deg, #ef4444, #dc2626); color: white; }
@keyframes slideInRight { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
@keyframes slideOutRight { from { transform: translateX(0); opacity: 1; } to { transform: translateX(100%); opacity: 0; } }
.toast-exit { animation: slideOutRight 0.3s ease-out forwards; }
</style>

<!-- Toast container for notifications -->
<div id="toast-container" class="toast-container"></div>

<!-- Command Center Header -->
<div class="mb-8 card-enter" style="animation-delay: 0.1s">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3 mb-2">
                <div class="w-12 h-12 bg-gradient-to-br from-blue-600 to-indigo-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i data-lucide="layout-dashboard" class="w-6 h-6 text-white"></i>
                </div>
                <div>
                    <h1 class="text-2xl lg:text-3xl font-bold text-gray-900">Command Center</h1>
                    <p class="text-gray-500">Welcome back, <?= htmlspecialchars($adminUser['name']) ?></p>
                </div>
            </div>
        </div>
        <div class="flex flex-wrap gap-3">
            <button onclick="openBroadcastModal()" class="inline-flex items-center px-5 py-2.5 bg-gradient-to-r from-purple-600 to-indigo-600 text-white font-bold rounded-xl hover:from-purple-700 hover:to-indigo-700 transition-all shadow-lg hover:-translate-y-0.5">
                <i data-lucide="megaphone" class="w-5 h-5 mr-2"></i> Broadcast
            </button>
            <a href="<?= BASE_PATH ?>/admin/users" class="inline-flex items-center px-5 py-2.5 bg-white border border-gray-200 text-gray-700 font-bold rounded-xl hover:bg-gray-50 transition-all shadow-sm">
                <i data-lucide="users" class="w-5 h-5 mr-2"></i> Manage Users
            </a>
        </div>
    </div>
</div>

<!-- Real-time Status Bar -->
<div class="bg-gradient-to-r from-slate-900 via-blue-900 to-slate-900 rounded-2xl p-4 mb-8 shadow-xl card-enter" style="animation-delay: 0.15s">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="relative">
                <div class="w-3 h-3 bg-green-500 rounded-full animate-pulse"></div>
                <div class="absolute inset-0 w-3 h-3 bg-green-500 rounded-full animate-ping"></div>
            </div>
            <span class="text-white font-medium">System Online</span>
            <span class="text-slate-400 text-sm">Last updated: <span id="last-update-time"><?= date('H:i:s') ?></span></span>
        </div>
        <div class="flex items-center gap-6 text-sm">
            <div class="flex items-center gap-2 text-amber-400">
                <i data-lucide="clock" class="w-4 h-4"></i>
                <span><?= $pendingApprovals ?> pending approvals</span>
            </div>
            <div class="flex items-center gap-2 text-green-400">
                <i data-lucide="trending-up" class="w-4 h-4"></i>
                <span>+<?= $todayRegistrations ?> today</span>
            </div>
            <div class="flex items-center gap-2 text-blue-400">
                <i data-lucide="activity" class="w-4 h-4"></i>
                <span><?= $activeTransfers ?> active transfers</span>
            </div>
        </div>
    </div>
</div>

<!-- Primary Stats Grid -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-6 mb-8">
    <!-- Total Users -->
    <div class="bg-white rounded-2xl p-5 lg:p-6 shadow-lg border border-gray-100 hover:shadow-xl transition-all hover:-translate-y-1 card-enter" style="animation-delay: 0.2s">
        <div class="flex items-center justify-between mb-4">
            <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-lg">
                <i data-lucide="users" class="w-6 h-6 text-white"></i>
            </div>
            <span class="flex items-center gap-1 text-xs font-bold text-green-600 bg-green-50 px-2 py-1 rounded-full">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-green-500"></span>
                </span>
                Live
            </span>
        </div>
        <h3 class="text-3xl lg:text-4xl font-bold text-gray-900 mb-1 number-animate" id="stat-total-users"><?= number_format($totalUsers) ?></h3>
        <p class="text-sm text-gray-500 font-medium">Total Users</p>
        <div class="mt-3 flex items-center gap-2 text-xs text-green-600">
            <i data-lucide="trending-up" class="w-3 h-3"></i>
            <span>+<?= $todayRegistrations ?> today</span>
        </div>
    </div>

    <!-- Pending Approvals -->
    <div class="bg-white rounded-2xl p-5 lg:p-6 shadow-lg border border-gray-100 hover:shadow-xl transition-all hover:-translate-y-1 relative overflow-hidden card-enter <?= $pendingApprovals > 0 ? 'stat-pulse' : '' ?>" style="animation-delay: 0.25s">
        <div class="flex items-center justify-between mb-4">
            <div class="w-12 h-12 bg-gradient-to-br from-amber-500 to-orange-600 rounded-xl flex items-center justify-center shadow-lg">
                <i data-lucide="user-check" class="w-6 h-6 text-white"></i>
            </div>
            <?php if ($pendingApprovals > 0): ?>
            <span class="text-xs font-bold text-white bg-red-500 px-3 py-1 rounded-full shadow-lg animate-pulse">
                Action Needed
            </span>
            <?php endif; ?>
        </div>
        <h3 class="text-3xl lg:text-4xl font-bold text-gray-900 mb-1" id="stat-pending-approvals"><?= number_format($pendingApprovals) ?></h3>
        <p class="text-sm text-gray-500 font-medium">Pending Approvals</p>
        <?php if ($pendingApprovals > 0): ?>
        <a href="<?= BASE_PATH ?>/admin/pending-approvals" class="mt-3 inline-flex items-center gap-1 text-xs text-amber-600 font-bold hover:underline">
            Review now <i data-lucide="arrow-right" class="w-3 h-3"></i>
        </a>
        <?php endif; ?>
    </div>

    <!-- Monthly Revenue -->
    <div class="bg-white rounded-2xl p-5 lg:p-6 shadow-lg border border-gray-100 hover:shadow-xl transition-all hover:-translate-y-1 card-enter" style="animation-delay: 0.3s">
        <div class="flex items-center justify-between mb-4">
            <div class="w-12 h-12 bg-gradient-to-br from-green-500 to-emerald-600 rounded-xl flex items-center justify-center shadow-lg">
                <i data-lucide="dollar-sign" class="w-6 h-6 text-white"></i>
            </div>
            <span class="text-xs font-bold text-blue-600 bg-blue-50 px-2 py-1 rounded-full"><?= date('M Y') ?></span>
        </div>
        <h3 class="text-3xl lg:text-4xl font-bold text-gray-900 mb-1">N$<?= number_format($monthlyRevenue) ?></h3>
        <p class="text-sm text-gray-500 font-medium">Monthly Revenue</p>
        <div class="mt-3 text-xs text-gray-500">
            Total: <span class="font-bold text-gray-900">N$<?= number_format($totalRevenue) ?></span>
        </div>
    </div>

    <!-- Active Transfers -->
    <div class="bg-white rounded-2xl p-5 lg:p-6 shadow-lg border border-gray-100 hover:shadow-xl transition-all hover:-translate-y-1 card-enter" style="animation-delay: 0.35s">
        <div class="flex items-center justify-between mb-4">
            <div class="w-12 h-12 bg-gradient-to-br from-purple-500 to-pink-600 rounded-xl flex items-center justify-center shadow-lg">
                <i data-lucide="arrow-left-right" class="w-6 h-6 text-white"></i>
            </div>
            <span class="text-xs font-bold text-purple-600 bg-purple-50 px-2 py-1 rounded-full">Active</span>
        </div>
        <h3 class="text-3xl lg:text-4xl font-bold text-gray-900 mb-1" id="stat-active-transfers"><?= number_format($activeTransfers) ?></h3>
        <p class="text-sm text-gray-500 font-medium">Active Transfers</p>
        <div class="mt-3 text-xs text-gray-500">
            Completed: <span class="font-bold text-green-600"><?= number_format($completedTransfers) ?></span>
        </div>
    </div>
</div>

<!-- Secondary Stats Row -->
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
    <!-- Premium Users -->
    <div class="bg-gradient-to-br from-amber-50 to-orange-50 rounded-xl p-4 border border-amber-200 card-enter" style="animation-delay: 0.4s">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-gradient-to-br from-amber-500 to-orange-500 rounded-lg flex items-center justify-center">
                <i data-lucide="crown" class="w-5 h-5 text-white"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900"><?= $premiumUsers ?></p>
                <p class="text-xs text-amber-700 font-medium">Premium Users</p>
            </div>
        </div>
    </div>

    <!-- Standard Users -->
    <div class="bg-gradient-to-br from-blue-50 to-indigo-50 rounded-xl p-4 border border-blue-200 card-enter" style="animation-delay: 0.45s">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-indigo-500 rounded-lg flex items-center justify-center">
                <i data-lucide="star" class="w-5 h-5 text-white"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900"><?= $standardUsers ?></p>
                <p class="text-xs text-blue-700 font-medium">Standard Users</p>
            </div>
        </div>
    </div>

    <!-- Pending Payments -->
    <div class="bg-gradient-to-br from-rose-50 to-pink-50 rounded-xl p-4 border border-rose-200 card-enter" style="animation-delay: 0.5s">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-gradient-to-br from-rose-500 to-pink-500 rounded-lg flex items-center justify-center">
                <i data-lucide="credit-card" class="w-5 h-5 text-white"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900"><?= $pendingPayments ?></p>
                <p class="text-xs text-rose-700 font-medium">Pending Payments</p>
            </div>
        </div>
    </div>

    <!-- Active Escrows -->
    <div class="bg-gradient-to-br from-emerald-50 to-teal-50 rounded-xl p-4 border border-emerald-200 card-enter" style="animation-delay: 0.55s">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-gradient-to-br from-emerald-500 to-teal-500 rounded-lg flex items-center justify-center">
                <i data-lucide="shield-check" class="w-5 h-5 text-white"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900"><?= $activeEscrows ?></p>
                <p class="text-xs text-emerald-700 font-medium">Active Escrows</p>
            </div>
        </div>
    </div>

    <!-- Active Adverts -->
    <div class="bg-gradient-to-br from-violet-50 to-purple-50 rounded-xl p-4 border border-violet-200 card-enter" style="animation-delay: 0.6s">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-gradient-to-br from-violet-500 to-purple-500 rounded-lg flex items-center justify-center">
                <i data-lucide="megaphone" class="w-5 h-5 text-white"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900"><?= $activeAdverts ?></p>
                <p class="text-xs text-violet-700 font-medium">Active Adverts</p>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 card-enter" style="animation-delay: 0.65s">
        <div class="flex justify-between items-center mb-6">
            <div>
                <h3 class="font-bold text-gray-900 text-lg">Revenue Overview</h3>
                <p class="text-sm text-gray-500">Monthly revenue trends</p>
            </div>
            <span class="text-xs text-gray-500 bg-gray-100 px-3 py-1 rounded-full">Last 6 Months</span>
        </div>
        <div class="h-72">
            <canvas id="revenueChart"></canvas>
        </div>
    </div>
    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 card-enter" style="animation-delay: 0.7s">
        <div class="flex justify-between items-center mb-6">
            <div>
                <h3 class="font-bold text-gray-900 text-lg">User Growth</h3>
                <p class="text-sm text-gray-500">New registrations per month</p>
            </div>
            <span class="text-xs text-gray-500 bg-gray-100 px-3 py-1 rounded-full">Last 6 Months</span>
        </div>
        <div class="h-72">
            <canvas id="userGrowthChart"></canvas>
        </div>
    </div>
</div>

<!-- Main Content Grid -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    
    <!-- Recent Registrations -->
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden card-enter" style="animation-delay: 0.75s">
        <div class="p-6 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-gray-900 text-lg">Recent Registrations</h3>
                <p class="text-sm text-gray-500">Latest user signups</p>
            </div>
            <a href="<?= BASE_PATH ?>/admin/users" class="text-sm text-blue-600 hover:text-blue-800 font-bold flex items-center gap-1">
                View All <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-gray-600 font-medium text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-6 py-4">User</th>
                        <th class="px-6 py-4">Role</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Date</th>
                        <th class="px-6 py-4">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($recentUsers as $user): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <?php 
                                $roleGradients = [
                                    'teacher' => 'from-blue-500 to-indigo-600',
                                    'hod' => 'from-purple-500 to-pink-600',
                                    'principal' => 'from-emerald-500 to-teal-600',
                                    'secretary' => 'from-amber-500 to-orange-600'
                                ];
                                $gradient = $roleGradients[strtolower($user['role'])] ?? 'from-gray-500 to-gray-600';
                                ?>
                                <div class="w-10 h-10 rounded-xl bg-gradient-to-br <?= $gradient ?> flex items-center justify-center text-white font-bold shadow-lg">
                                    <?= strtoupper(substr($user['name'], 0, 1)) ?>
                                </div>
                                <div>
                                    <div class="font-bold text-gray-900"><?= htmlspecialchars($user['name']) ?></div>
                                    <div class="text-xs text-gray-500"><?= htmlspecialchars($user['email']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 bg-gray-100 text-gray-700 text-xs font-bold rounded-full capitalize"><?= htmlspecialchars($user['role']) ?></span>
                        </td>
                        <td class="px-6 py-4">
                            <?php if ($user['approval_status'] === 'approved'): ?>
                                <span class="inline-flex items-center gap-1 px-3 py-1 bg-green-100 text-green-700 text-xs font-bold rounded-full">
                                    <i data-lucide="check" class="w-3 h-3"></i> Approved
                                </span>
                            <?php elseif ($user['approval_status'] === 'pending'): ?>
                                <span class="inline-flex items-center gap-1 px-3 py-1 bg-amber-100 text-amber-700 text-xs font-bold rounded-full">
                                    <i data-lucide="clock" class="w-3 h-3"></i> Pending
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center gap-1 px-3 py-1 bg-red-100 text-red-700 text-xs font-bold rounded-full">
                                    <i data-lucide="x" class="w-3 h-3"></i> Rejected
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 text-gray-500"><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                        <td class="px-6 py-4">
                            <a href="<?= BASE_PATH ?>/admin/user-detail?id=<?= $user['id'] ?>" class="text-blue-600 hover:text-blue-800 font-bold text-sm">View</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pending Payments -->
    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden card-enter" style="animation-delay: 0.8s">
        <div class="p-6 border-b border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-gray-900 text-lg">Pending Payments</h3>
                    <p class="text-sm text-gray-500">Awaiting verification</p>
                </div>
                <?php if ($pendingPayments > 0): ?>
                <span class="w-8 h-8 bg-red-500 text-white text-sm font-bold rounded-full flex items-center justify-center animate-pulse"><?= min($pendingPayments, 99) ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="divide-y divide-gray-100 max-h-96 overflow-y-auto">
            <?php if (empty($pendingPaymentsList)): ?>
                <div class="p-8 text-center text-gray-500">
                    <i data-lucide="check-circle" class="w-12 h-12 mx-auto mb-3 opacity-30"></i>
                    <p>No pending payments</p>
                </div>
            <?php else: ?>
                <?php foreach ($pendingPaymentsList as $payment): ?>
                <div class="p-4 hover:bg-gray-50 transition-colors">
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-bold text-gray-900"><?= htmlspecialchars($payment['user_name']) ?></span>
                        <span class="text-sm font-bold text-green-600">N$<?= number_format($payment['amount']) ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-gray-500 capitalize"><?= $payment['plan_type'] ?? 'Subscription' ?></span>
                        <span class="text-xs text-gray-400"><?= date('M d', strtotime($payment['created_at'])) ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="p-4 border-t border-gray-100 bg-gray-50">
            <a href="<?= BASE_PATH ?>/admin/payments" class="block text-center text-sm text-blue-600 hover:text-blue-800 font-bold">
                View All Payments
            </a>
        </div>
    </div>
</div>

<!-- Recent Transfers -->
<div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden card-enter" style="animation-delay: 0.85s">
    <div class="p-6 border-b border-gray-100 flex items-center justify-between">
        <div>
            <h3 class="font-bold text-gray-900 text-lg">Recent Transfer Requests</h3>
            <p class="text-sm text-gray-500">Latest transfer activity</p>
        </div>
        <a href="<?= BASE_PATH ?>/admin/transfers" class="text-sm text-blue-600 hover:text-blue-800 font-bold flex items-center gap-1">
            View All <i data-lucide="arrow-right" class="w-4 h-4"></i>
        </a>
    </div>
    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4 p-6">
        <?php foreach ($recentTransfers as $transfer): 
            $roleGradients = [
                'teacher' => 'from-blue-500 to-indigo-600',
                'hod' => 'from-purple-500 to-pink-600',
                'principal' => 'from-emerald-500 to-teal-600',
                'secretary' => 'from-amber-500 to-orange-600'
            ];
            $gradient = $roleGradients[strtolower($transfer['user_role'] ?? 'teacher')] ?? 'from-gray-500 to-gray-600';
        ?>
        <div class="bg-gray-50 rounded-xl p-4 border border-gray-100 hover:border-blue-200 hover:shadow-md transition-all">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br <?= $gradient ?> flex items-center justify-center text-white font-bold shadow-lg">
                    <?= strtoupper(substr($transfer['user_name'], 0, 1)) ?>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-gray-900 truncate"><?= htmlspecialchars($transfer['user_name']) ?></p>
                    <p class="text-xs text-gray-500 capitalize"><?= $transfer['user_role'] ?? 'Teacher' ?></p>
                </div>
                <span class="px-2 py-1 <?= $transfer['status'] === 'active' || $transfer['status'] === 'open' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' ?> text-xs font-bold rounded-full capitalize"><?= $transfer['status'] ?></span>
            </div>
            <p class="text-sm text-gray-600 line-clamp-2 mb-3"><?= htmlspecialchars(substr($transfer['notes'] ?? 'No notes', 0, 80)) ?>...</p>
            <div class="flex items-center justify-between">
                <span class="text-xs text-gray-400"><?= date('M d, Y', strtotime($transfer['created_at'])) ?></span>
                <a href="<?= BASE_PATH ?>/admin/transfer-detail?id=<?= $transfer['id'] ?>" class="text-xs text-blue-600 hover:text-blue-800 font-bold">Details</a>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($recentTransfers)): ?>
            <div class="col-span-3 p-8 text-center text-gray-500">
                <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-3 opacity-30"></i>
                <p>No recent transfers</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Improved Broadcast Modal with AJAX and all user types -->
<div id="broadcast-modal" class="fixed inset-0 z-50 hidden">
    <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" onclick="closeBroadcastModal()"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full p-6 relative">
            <button onclick="closeBroadcastModal()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
            <div class="flex items-center gap-3 mb-6">
                <div class="w-12 h-12 bg-gradient-to-br from-purple-600 to-indigo-600 rounded-xl flex items-center justify-center">
                    <i data-lucide="megaphone" class="w-6 h-6 text-white"></i>
                </div>
                <div>
                    <h3 class="text-xl font-bold text-gray-900">Send Broadcast</h3>
                    <p class="text-sm text-gray-500">Notify users instantly</p>
                </div>
            </div>
            
            <form id="broadcast-form" class="space-y-4">
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Title</label>
                    <input type="text" name="title" id="broadcast-title" required class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Enter notification title...">
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Message</label>
                    <textarea name="message" id="broadcast-message" rows="3" required class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Enter your message..."></textarea>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Target Audience</label>
                    <select name="target_role" id="broadcast-target" class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="all">All Users (<?= $totalUsers ?>)</option>
                        <option value="teacher">Teachers Only (<?= $roleCounts['teacher'] ?? 0 ?>)</option>
                        <option value="hod">HODs Only (<?= $roleCounts['hod'] ?? 0 ?>)</option>
                        <option value="principal">Principals Only (<?= $roleCounts['principal'] ?? 0 ?>)</option>
                        <option value="secretary">Secretaries Only (<?= $roleCounts['secretary'] ?? 0 ?>)</option>
                        <option value="premium">Premium Users Only (<?= $premiumUsers ?>)</option>
                        <option value="standard">Standard Users Only (<?= $standardUsers ?>)</option>
                        <option value="free">Free Users Only</option>
                    </select>
                </div>
                <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-xl">
                    <input type="checkbox" name="send_email" id="send-email" value="1" class="w-5 h-5 text-blue-600 rounded">
                    <label for="send-email" class="text-sm text-gray-700">Also send email notification</label>
                </div>
                <div class="flex gap-3 pt-4">
                    <button type="button" onclick="closeBroadcastModal()" class="flex-1 py-3 border border-gray-200 rounded-xl font-bold text-gray-600 hover:bg-gray-50 transition">Cancel</button>
                    <button type="submit" id="broadcast-submit" class="flex-1 py-3 bg-gradient-to-r from-purple-600 to-indigo-600 text-white rounded-xl font-bold hover:from-purple-700 hover:to-indigo-700 transition flex items-center justify-center gap-2">
                        <span>Send Broadcast</span>
                        <i data-lucide="send" class="w-4 h-4"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const basePath = '<?= BASE_PATH ?>';

function showToast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <i data-lucide="${type === 'success' ? 'check-circle' : 'alert-circle'}" class="w-6 h-6"></i>
        <span class="font-medium">${message}</span>
    `;
    container.appendChild(toast);
    lucide.createIcons();
    
    setTimeout(() => {
        toast.classList.add('toast-exit');
        setTimeout(() => toast.remove(), 300);
    }, 5000);
}

function openBroadcastModal() {
    document.getElementById('broadcast-modal').classList.remove('hidden');
    lucide.createIcons();
}

function closeBroadcastModal() {
    document.getElementById('broadcast-modal').classList.add('hidden');
    document.getElementById('broadcast-form').reset();
}

document.getElementById('broadcast-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const submitBtn = document.getElementById('broadcast-submit');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Sending...';
    submitBtn.disabled = true;
    lucide.createIcons();
    
    const formData = new FormData();
    formData.append('title', document.getElementById('broadcast-title').value);
    formData.append('message', document.getElementById('broadcast-message').value);
    formData.append('target_role', document.getElementById('broadcast-target').value);
    formData.append('send_email', document.getElementById('send-email').checked ? '1' : '0');
    
    try {
        const response = await fetch(basePath + '/api/admin/notifications/send.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast(result.message, 'success');
            closeBroadcastModal();
        } else {
            showToast(result.message || 'Failed to send broadcast', 'error');
        }
    } catch (error) {
        console.error('Broadcast error:', error);
        showToast('An error occurred while sending the broadcast', 'error');
    } finally {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
        lucide.createIcons();
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    const userGrowthCtx = document.getElementById('userGrowthChart').getContext('2d');

    const revenueChart = new Chart(revenueCtx, {
        type: 'line',
        data: {
            labels: [],
            datasets: [{
                label: 'Revenue (N$)',
                data: [],
                borderColor: 'rgb(16, 185, 129)',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                tension: 0.4,
                fill: true,
                borderWidth: 3
            }]
        },
        options: { 
            responsive: true, 
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } },
                x: { grid: { display: false } }
            }
        }
    });

    const userGrowthChart = new Chart(userGrowthCtx, {
        type: 'bar',
        data: {
            labels: [],
            datasets: [{
                label: 'New Users',
                data: [],
                backgroundColor: 'rgb(99, 102, 241)',
                borderRadius: 8
            }]
        },
        options: { 
            responsive: true, 
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } },
                x: { grid: { display: false } }
            }
        }
    });

    // Fetch chart data
    fetch(basePath + '/api/admin/stats.php')
        .then(res => res.json())
        .then(data => {
            if (data.revenue) {
                revenueChart.data.labels = data.revenue.labels;
                revenueChart.data.datasets[0].data = data.revenue.values;
                revenueChart.update();
            }
            if (data.users) {
                userGrowthChart.data.labels = data.users.labels;
                userGrowthChart.data.datasets[0].data = data.users.values;
                userGrowthChart.update();
            }
        })
        .catch(err => console.error('Failed to load chart data:', err));
    
    lucide.createIcons();
});
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/admin_new.php';
?>
