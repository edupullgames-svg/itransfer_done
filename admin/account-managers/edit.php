<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

// Only Super Admin can edit Account Managers
if ($adminUser['role'] !== 'super_admin') {
    header('Location: ' . BASE_PATH . '/admin/dashboard?error=access_denied');
    exit;
}

$managerId = $_GET['id'] ?? null;
if (!$managerId) {
    header('Location: ' . BASE_PATH . '/admin/account-managers?error=missing_id');
    exit;
}

// Fetch Account Manager details
$stmt = $pdo->prepare("
    SELECT u.*, amp.employee_number, amp.date_employed, amp.date_of_birth
    FROM users u
    LEFT JOIN account_manager_permissions amp ON u.id = amp.user_id
    WHERE u.id = ? AND u.role = 'account_manager'
");
$stmt->execute([$managerId]);
$manager = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$manager) {
    header('Location: ' . BASE_PATH . '/admin/account-managers?error=not_found');
    exit;
}

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Edit Account Manager')
       ->setPageDescription('Update Account Manager details')
       ->setSidebarActive('account-managers')
       ->addBreadcrumb('Account Managers', BASE_PATH . '/admin/account-managers')
       ->addBreadcrumb('Edit');

$layout->startContent();
?>

<div class="bg-white rounded-lg shadow-sm p-6">
    <form id="editAccountManagerForm" class="space-y-6">
        <input type="hidden" name="id" value="<?= $manager['id'] ?>">
        
        <!-- Personal Information -->
        <div class="border-b pb-6">
            <h3 class="text-lg font-semibold mb-4">Personal Information</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Full Name *</label>
                    <input type="text" name="name" required value="<?= htmlspecialchars($manager['name']) ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Email Address *</label>
                    <input type="email" name="email" required value="<?= htmlspecialchars($manager['email']) ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Phone Number *</label>
                    <input type="tel" name="phone" required value="<?= htmlspecialchars($manager['phone'] ?? '') ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Gender *</label>
                    <select name="gender" required 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="Male" <?= $manager['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= $manager['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Date of Birth *</label>
                    <input type="date" name="date_of_birth" required value="<?= htmlspecialchars($manager['date_of_birth'] ?? '') ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                    <select name="status" required 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="active" <?= $manager['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $manager['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Employment Information -->
        <div class="border-b pb-6">
            <h3 class="text-lg font-semibold mb-4">Employment Information</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Employee Number *</label>
                    <input type="text" name="employee_number" required value="<?= htmlspecialchars($manager['employee_number'] ?? '') ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Date Employed *</label>
                    <input type="date" name="date_employed" required value="<?= htmlspecialchars($manager['date_employed'] ?? '') ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
            </div>
        </div>

        <!-- Password Change -->
        <div class="border-b pb-6">
            <h3 class="text-lg font-semibold mb-4">Change Password (Optional)</h3>
            <p class="text-sm text-gray-600 mb-4">Leave blank to keep current password</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                    <input type="password" name="password" minlength="8"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <p class="text-sm text-gray-500 mt-1">Minimum 8 characters</p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Confirm New Password</label>
                    <input type="password" name="confirm_password" minlength="8"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="flex gap-4">
            <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                Update Account Manager
            </button>
            <a href="<?= BASE_PATH ?>/admin/account-managers" class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                Cancel
            </a>
        </div>
    </form>
</div>

<script>
document.getElementById('editAccountManagerForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    
    // Validate passwords match if provided
    if (data.password && data.password !== data.confirm_password) {
        alert('Passwords do not match');
        return;
    }
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/account-managers/update.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('Account Manager updated successfully!');
            window.location.href = '<?= BASE_PATH ?>/admin/account-managers';
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) {
        alert('Failed to update Account Manager');
        console.error(error);
    }
});

lucide.createIcons();
</script>

<?php $layout->endContent(); ?>
