<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Pending Approvals')
       ->setPageDescription('Review and approve new user registrations')
       ->setSidebarActive('pending-users')
       ->addBreadcrumb('Users', '/admin/users.php')
       ->addBreadcrumb('Pending Approvals');

// Pagination
$page = (int)($_GET['page'] ?? 1);
$limit = 25;
$offset = ($page - 1) * $limit;

// Filters
$roleFilter = $_GET['role'] ?? '';
$search = $_GET['search'] ?? '';

// Build WHERE clause
$whereConditions = ["approval_status = 'pending'", "role NOT IN ('admin', 'super_admin')"];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(name LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $search_param = "%{$search}%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
}

if (!empty($roleFilter)) {
    $whereConditions[] = "role = ?";
    $params[] = $roleFilter;
}

$whereSQL = implode(' AND ', $whereConditions);

// Get total count
$countStmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM users WHERE $whereSQL");
$countStmt->execute($params);
$totalUsers = $countStmt->fetch()['cnt'] ?? 0;
$totalPages = ceil($totalUsers / $limit);

// Get pending users
$users = [];
try {
    $stmt = $pdo->prepare("
        SELECT id, name, email, phone, role, status, approval_status, selected_package, created_at,
               persal_number, current_school, current_region, current_circuit
        FROM users 
        WHERE $whereSQL 
        ORDER BY created_at DESC 
        LIMIT ? OFFSET ?
    ");
    $stmt->execute(array_merge($params, [$limit, $offset]));
    $users = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Pending users list error: " . $e->getMessage());
}

// Stats
$stats = ['total_pending' => 0, 'teachers' => 0, 'principals' => 0, 'hods' => 0];
try {
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_pending,
            COUNT(CASE WHEN role = 'teacher' THEN 1 END) as teachers,
            COUNT(CASE WHEN role = 'principal' THEN 1 END) as principals,
            COUNT(CASE WHEN role = 'hod' THEN 1 END) as hods
        FROM users WHERE approval_status = 'pending' AND role NOT IN ('admin', 'super_admin')
    ");
    $stats = $stmt->fetch();
} catch (Exception $e) {
    error_log("Pending stats error: " . $e->getMessage());
}

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Stats Overview -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="user-check" class="w-6 h-6 text-yellow-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Total Pending</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['total_pending'] ?? 0) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="user" class="w-6 h-6 text-blue-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Teachers</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['teachers'] ?? 0) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="user-cog" class="w-6 h-6 text-purple-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Principals</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['principals'] ?? 0) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="users" class="w-6 h-6 text-green-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">HODs</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['hods'] ?? 0) ?></p>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <form method="GET" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Search</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                           placeholder="Name, email, or phone..." 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Role</label>
                    <select name="role" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="">All Roles</option>
                        <option value="teacher" <?= $roleFilter === 'teacher' ? 'selected' : '' ?>>Teacher</option>
                        <option value="principal" <?= $roleFilter === 'principal' ? 'selected' : '' ?>>Principal</option>
                        <option value="hod" <?= $roleFilter === 'hod' ? 'selected' : '' ?>>HOD</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="search" class="w-4 h-4"></i> Filter
                    </button>
                    <a href="<?= BASE_PATH ?>/admin/users/pending.php" class="px-4 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors">
                        Reset
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Bulk Actions -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-4">
                <input type="checkbox" id="select-all" class="rounded" onclick="toggleSelectAll()">
                <span class="text-sm text-gray-600">Select All</span>
            </div>
            <div class="flex gap-2">
                <button onclick="bulkApprove()" class="px-4 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                    <i data-lucide="check-circle" class="w-4 h-4"></i> Approve Selected
                </button>
                <button onclick="bulkReject()" class="px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2">
                    <i data-lucide="x-circle" class="w-4 h-4"></i> Reject Selected
                </button>
            </div>
        </div>
    </div>

    <!-- Pending Users Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-bold text-gray-900">Pending Approvals</h2>
            <p class="text-sm text-gray-500 mt-1">Showing <?= count($users) ?> of <?= number_format($totalUsers) ?> pending users</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700"><input type="checkbox" class="rounded"></th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">User</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Contact</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Role</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Current School</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Region</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Registered</th>
                        <th class="px-6 py-4 text-right font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center">
                            <i data-lucide="check-circle" class="w-12 h-12 text-green-400 mx-auto mb-4"></i>
                            <p class="text-gray-500 font-medium">No pending approvals</p>
                            <p class="text-sm text-gray-400 mt-1">All users have been reviewed</p>
                        </td>
                    </tr>
                    <?php else: foreach ($users as $user): ?>
                    <tr class="border-b border-gray-100 hover:bg-yellow-50 transition-colors" id="user-row-<?= $user['id'] ?>">
                        <td class="px-6 py-4">
                            <input type="checkbox" class="user-checkbox rounded" value="<?= $user['id'] ?>">
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($user['name']) ?></div>
                            <div class="text-xs text-gray-500">PERSAL: <?= htmlspecialchars($user['persal_number'] ?? 'N/A') ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-gray-900"><?= htmlspecialchars($user['email']) ?></div>
                            <div class="text-xs text-gray-500"><?= htmlspecialchars($user['phone'] ?? 'N/A') ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                <?= ucfirst($user['role']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($user['current_school'] ?? 'N/A') ?></td>
                        <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($user['current_region'] ?? 'N/A') ?></td>
                        <td class="px-6 py-4 text-gray-600"><?= date('M j, Y', strtotime($user['created_at'])) ?></td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="<?= BASE_PATH ?>/admin/user-detail.php?id=<?= $user['id'] ?>" 
                                   class="px-3 py-2 text-gray-600 hover:bg-gray-100 rounded-lg transition-colors" title="View Details">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </a>
                                <button onclick="approveUser(<?= $user['id'] ?>)" 
                                        class="px-3 py-2 text-green-600 hover:bg-green-50 rounded-lg transition-colors" title="Approve">
                                    <i data-lucide="check" class="w-4 h-4"></i>
                                </button>
                                <button onclick="rejectUser(<?= $user['id'] ?>)" 
                                        class="px-3 py-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Reject">
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-between">
            <div class="text-sm text-gray-600">Page <?= $page ?> of <?= $totalPages ?></div>
            <div class="flex gap-2">
                <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&role=<?= $roleFilter ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">Previous</a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= min($totalPages, 5); $i++): ?>
                <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&role=<?= $roleFilter ?>" 
                   class="px-4 py-2 rounded-lg transition-colors <?= $page === $i ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
                    <?= $i ?>
                </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&role=<?= $roleFilter ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">Next</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function toggleSelectAll() {
        const selectAll = document.getElementById('select-all');
        document.querySelectorAll('.user-checkbox').forEach(cb => cb.checked = selectAll.checked);
    }

    function getSelectedUsers() {
        return Array.from(document.querySelectorAll('.user-checkbox:checked')).map(cb => cb.value);
    }

    function approveUser(userId) {
        if (confirm('Approve this user?')) {
            fetch(`<?= BASE_PATH ?>/api/admin/users/approve.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: userId })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) {
                    document.getElementById('user-row-' + userId).remove();
                }
            })
            .catch(e => showError('Error approving user'));
        }
    }

    function rejectUser(userId) {
        const reason = prompt('Reason for rejection:');
        if (reason !== null) {
            fetch(`<?= BASE_PATH ?>/api/admin/users/reject.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: userId, reason })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) {
                    document.getElementById('user-row-' + userId).remove();
                }
            })
            .catch(e => showError('Error rejecting user'));
        }
    }

    function bulkApprove() {
        const users = getSelectedUsers();
        if (users.length === 0) {
            showToast('Please select at least one user', 'error');
            return;
        }
        if (confirm(`Approve ${users.length} user(s)?`)) {
            fetch(`<?= BASE_PATH ?>/api/admin/users/bulk-approve.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_ids: users })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) setTimeout(() => location.reload(), 1500);
            })
            .catch(e => showError('Error processing bulk approval'));
        }
    }

    function bulkReject() {
        const users = getSelectedUsers();
        if (users.length === 0) {
            showToast('Please select at least one user', 'error');
            return;
        }
        const reason = prompt('Reason for rejection:');
        if (reason !== null) {
            fetch(`<?= BASE_PATH ?>/api/admin/users/bulk-reject.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_ids: users, reason })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) setTimeout(() => location.reload(), 1500);
            })
            .catch(e => showError('Error processing bulk rejection'));
        }
    }
</script>

<?php $layout->renderFooter(); ?>
