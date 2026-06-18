<?php
/**
 * Account Managers Management
 * CRUD for Account Manager user type
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

if ($adminUser['role'] !== 'super_admin') {
    header('Location: ' . BASE_PATH . '/admin/dashboard.php');
    exit;
}

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Account Managers')
       ->setPageDescription('Manage Account Manager users with restricted financial access')
       ->setSidebarActive('account-managers')
       ->addBreadcrumb('Account Managers');

// Get all account managers
$stmt = $pdo->query("
    SELECT u.*, amp.*
    FROM users u
    LEFT JOIN account_manager_permissions amp ON u.id = amp.user_id
    WHERE u.role = 'account_manager'
    ORDER BY u.created_at DESC
");
$accountManagers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$layout->startContent();
?>

<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Account Managers</h2>
            <p class="text-gray-600 mt-1">Users with admin privileges but no financial access</p>
        </div>
        <a href="<?= BASE_PATH ?>/admin/account-managers/create.php" class="px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold transition flex items-center gap-2">
            <i data-lucide="user-plus" class="w-5 h-5"></i>
            Add Account Manager
        </a>
    </div>
    
    <!-- Account Managers Table -->
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Phone</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employee #</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date Employed</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($accountManagers)): ?>
                <tr>
                    <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                        <i data-lucide="users" class="w-12 h-12 mx-auto mb-3 text-gray-400"></i>
                        <p>No Account Managers yet. Create one to get started.</p>
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($accountManagers as $manager): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <img src="<?= $manager['profile_picture_url'] ?? BASE_PATH . '/assets/images/avatars/male.webp' ?>" alt="<?= htmlspecialchars($manager['name']) ?>" class="w-10 h-10 rounded-full mr-3 object-cover">
                                <div>
                                    <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($manager['name']) ?></div>
                                    <div class="text-xs text-gray-500">Account Manager</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($manager['email']) ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($manager['phone'] ?? 'N/A') ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($manager['employee_number'] ?? 'N/A') ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= $manager['date_employed'] ? date('M d, Y', strtotime($manager['date_employed'])) : 'N/A' ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full <?= $manager['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                <?= ucfirst($manager['status']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <a href="<?= BASE_PATH ?>/admin/account-managers/edit.php?id=<?= $manager['id'] ?>" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                <i data-lucide="edit" class="w-4 h-4 inline"></i> Edit
                            </a>
                            <button onclick="deleteManager(<?= $manager['id'] ?>, '<?= htmlspecialchars($manager['name']) ?>')" class="text-red-600 hover:text-red-900">
                                <i data-lucide="trash-2" class="w-4 h-4 inline"></i> Delete
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
async function deleteManager(id, name) {
    if (!confirm(`Are you sure you want to delete Account Manager "${name}"? This action cannot be undone.`)) {
        return;
    }
    
    try {
        const response = await fetch(`<?= BASE_PATH ?>/api/admin/account-managers/delete.php`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ id })
        });
        const data = await response.json();
        
        if (data.success) {
            alert('Account Manager deleted successfully');
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    } catch (error) {
        alert('Failed to delete Account Manager');
    }
}

if (typeof lucide !== 'undefined') lucide.createIcons();
</script>

<?php $layout->endContent(); ?>
