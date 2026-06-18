<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';
require_once __DIR__ . '/../includes/CSRF.php';

requireLogin();
$adminUser = requireAdminAccess();

if ($adminUser['role'] !== 'super_admin') {
    header('Location: ' . BASE_PATH . '/admin');
    exit;
}

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Role Management')
       ->setPageDescription('Manage user roles and permissions')
       ->setSidebarActive('roles')
       ->addBreadcrumb('Role Management');

$message = '';
$messageType = 'success';

// Handle role change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!CSRF::verify($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid CSRF token';
        $messageType = 'error';
    } else {
        if ($_POST['action'] === 'change_role') {
            $userId = (int)$_POST['user_id'];
            $newRole = $_POST['new_role'];
            
            $allowedRoles = ['teacher', 'hod', 'principal', 'secretary', 'sales_admin', 'admin', 'super_admin'];
            if (in_array($newRole, $allowedRoles)) {
                try {
                    $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
                    $stmt->execute([$newRole, $userId]);
                    
                    // Log the action
                    require_once __DIR__ . '/../includes/ActivityLogger.php';
                    ActivityLogger::log($pdo, $adminUser['id'], 'role_changed', 'user', $userId, "Changed role to $newRole");
                    
                    $message = 'Role updated successfully';
                } catch (Exception $e) {
                    $message = 'Failed to update role: ' . $e->getMessage();
                    $messageType = 'error';
                }
            } else {
                $message = 'Invalid role selected';
                $messageType = 'error';
            }
        }
    }
}

// Fetch users with their roles
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$roleFilter = $_GET['role'] ?? '';
$searchQuery = $_GET['search'] ?? '';

$query = "SELECT id, name, email, role, status, created_at FROM users WHERE 1=1";
$params = [];

if ($roleFilter) {
    $query .= " AND role = ?";
    $params[] = $roleFilter;
}
if ($searchQuery) {
    $query .= " AND (name LIKE ? OR email LIKE ?)";
    $params[] = "%$searchQuery%";
    $params[] = "%$searchQuery%";
}

$countQuery = str_replace("id, name, email, role, status, created_at", "COUNT(*)", $query);
$countStmt = $pdo->prepare($countQuery);
$countStmt->execute($params);
$totalUsers = $countStmt->fetchColumn();
$totalPages = ceil($totalUsers / $limit);

$query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $pdo->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->execute();
$users = $stmt->fetchAll();

// Role statistics
$stmt = $pdo->query("
    SELECT role, COUNT(*) as count 
    FROM users 
    GROUP BY role 
    ORDER BY count DESC
");
$roleStats = $stmt->fetchAll();

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <?php if ($message): ?>
    <div class="p-5 rounded-xl <?= $messageType === 'error' ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-green-50 text-green-700 border border-green-200' ?>">
        <div class="flex items-center gap-3">
            <i data-lucide="<?= $messageType === 'error' ? 'alert-circle' : 'check-circle' ?>" class="icon-md flex-shrink-0"></i>
            <span class="font-semibold"><?= htmlspecialchars($message) ?></span>
        </div>
    </div>
    <?php endif; ?>

    <!-- Role Statistics -->
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-4">
        <?php foreach ($roleStats as $stat): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <p class="text-xs font-bold text-gray-500 uppercase mb-2 tracking-wide"><?= htmlspecialchars($stat['role']) ?></p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stat['count']) ?></p>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="md:col-span-2">
                <label class="block text-sm font-bold text-gray-700 mb-2">Search</label>
                <input type="text" name="search" value="<?= htmlspecialchars($searchQuery) ?>" 
                       placeholder="Name or email..." 
                       class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-2">Filter by Role</label>
                <select name="role" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <option value="">All Roles</option>
                    <option value="teacher" <?= $roleFilter === 'teacher' ? 'selected' : '' ?>>Teacher</option>
                    <option value="hod" <?= $roleFilter === 'hod' ? 'selected' : '' ?>>HOD</option>
                    <option value="principal" <?= $roleFilter === 'principal' ? 'selected' : '' ?>>Principal</option>
                    <option value="secretary" <?= $roleFilter === 'secretary' ? 'selected' : '' ?>>Secretary</option>
                    <option value="sales_admin" <?= $roleFilter === 'sales_admin' ? 'selected' : '' ?>>Sales Admin</option>
                    <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="super_admin" <?= $roleFilter === 'super_admin' ? 'selected' : '' ?>>Super Admin</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 px-4 py-2.5 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition-colors flex items-center justify-center gap-2">
                    <i data-lucide="search" class="icon-sm"></i> Filter
                </button>
                <a href="<?= BASE_PATH ?>/admin/roles" class="px-4 py-2.5 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Users Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left font-bold text-gray-700">User</th>
                        <th class="px-6 py-4 text-left font-bold text-gray-700">Current Role</th>
                        <th class="px-6 py-4 text-left font-bold text-gray-700">Status</th>
                        <th class="px-6 py-4 text-left font-bold text-gray-700">Member Since</th>
                        <th class="px-6 py-4 text-left font-bold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($users as $user): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($user['name']) ?></div>
                            <div class="text-xs text-gray-500 mt-0.5"><?= htmlspecialchars($user['email']) ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-3 py-1.5 bg-blue-100 text-blue-800 rounded-full text-xs font-bold">
                                <?= htmlspecialchars($user['role']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-3 py-1.5 <?= $user['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?> rounded-full text-xs font-bold">
                                <?= htmlspecialchars($user['status']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-600">
                            <?= date('M j, Y', strtotime($user['created_at'])) ?>
                        </td>
                        <td class="px-6 py-4">
                            <button onclick="openRoleModal(<?= $user['id'] ?>, '<?= htmlspecialchars($user['name']) ?>', '<?= $user['role'] ?>')" 
                                    class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-xs font-semibold transition-colors">
                                <i data-lucide="edit-3" class="icon-xs"></i> Change Role
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-between">
            <div class="text-sm text-gray-600">Page <?= $page ?> of <?= $totalPages ?></div>
            <div class="flex gap-2">
                <?php
                $queryParams = $_GET;
                $queryParams['page'] = max(1, $page - 1);
                $prevUrl = '?' . http_build_query($queryParams);
                $queryParams['page'] = min($totalPages, $page + 1);
                $nextUrl = '?' . http_build_query($queryParams);
                ?>
                <a href="<?= $prevUrl ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors <?= $page <= 1 ? 'opacity-50 pointer-events-none' : '' ?>">Previous</a>
                <a href="<?= $nextUrl ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors <?= $page >= $totalPages ? 'opacity-50 pointer-events-none' : '' ?>">Next</a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Role Change Modal -->
<div id="roleModal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-md w-full">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-xl font-bold text-gray-900">Change User Role</h3>
            <p class="text-sm text-gray-500 mt-2">Update role for <span id="modalUserName" class="font-bold text-gray-900"></span></p>
        </div>
        <form method="POST" class="p-6">
            <?= CSRF::input() ?>
            <input type="hidden" name="action" value="change_role">
            <input type="hidden" name="user_id" id="modalUserId">
            
            <label class="block text-sm font-bold text-gray-700 mb-2">New Role</label>
            <select name="new_role" id="modalRoleSelect" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent mb-6">
                <option value="teacher">Teacher</option>
                <option value="hod">Head of Department</option>
                <option value="principal">Principal</option>
                <option value="secretary">Secretary</option>
                <option value="sales_admin">Sales Admin</option>
                <option value="admin">Admin</option>
                <option value="super_admin">Super Admin</option>
            </select>

            <div class="flex gap-3">
                <button type="submit" class="flex-1 px-4 py-2.5 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition-colors flex items-center justify-center gap-2">
                    <i data-lucide="check" class="icon-sm"></i> Update Role
                </button>
                <button type="button" onclick="closeRoleModal()" class="px-4 py-2.5 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openRoleModal(userId, userName, currentRole) {
    document.getElementById('modalUserId').value = userId;
    document.getElementById('modalUserName').textContent = userName;
    document.getElementById('modalRoleSelect').value = currentRole;
    document.getElementById('roleModal').classList.remove('hidden');
}

function closeRoleModal() {
    document.getElementById('roleModal').classList.add('hidden');
}
</script>

<?php $layout->renderFooter(); ?>
