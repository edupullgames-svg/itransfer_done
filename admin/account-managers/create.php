<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

// Only Super Admin can create Account Managers
if ($adminUser['role'] !== 'super_admin') {
    header('Location: ' . BASE_PATH . '/admin/dashboard?error=access_denied');
    exit;
}

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Create Account Manager')
       ->setPageDescription('Add a new Account Manager to the platform')
       ->setSidebarActive('account-managers')
       ->addBreadcrumb('Account Managers', BASE_PATH . '/admin/account-managers')
       ->addBreadcrumb('Create New');

$layout->startContent();
?>

<div class="bg-white rounded-lg shadow-sm p-6">
    <form id="createAccountManagerForm" class="space-y-6">
        <!-- Personal Information -->
        <div class="border-b pb-6">
            <h3 class="text-lg font-semibold mb-4">Personal Information</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Full Name *</label>
                    <input type="text" name="name" required 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Email Address *</label>
                    <input type="email" name="email" required 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Phone Number *</label>
                    <input type="tel" name="phone" required 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Gender *</label>
                    <select name="gender" required 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Date of Birth *</label>
                    <input type="date" name="date_of_birth" required 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
            </div>
        </div>

        <!-- Employment Information -->
        <div class="border-b pb-6">
            <h3 class="text-lg font-semibold mb-4">Employment Information</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Employee Number *</label>
                    <input type="text" name="employee_number" required 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Date Employed *</label>
                    <input type="date" name="date_employed" required 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
            </div>
        </div>

        <!-- Account Access -->
        <div class="border-b pb-6">
            <h3 class="text-lg font-semibold mb-4">Account Access</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Password *</label>
                    <input type="password" name="password" required minlength="8"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <p class="text-sm text-gray-500 mt-1">Minimum 8 characters</p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Confirm Password *</label>
                    <input type="password" name="confirm_password" required minlength="8"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
            </div>
        </div>

        <!-- Permission Summary -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
            <h4 class="font-semibold text-blue-900 mb-2 flex items-center gap-2">
                <i data-lucide="shield-check" class="w-5 h-5"></i>
                Account Manager Permissions
            </h4>
            <ul class="space-y-2 text-sm text-blue-800">
                <li class="flex items-center gap-2">
                    <i data-lucide="check" class="w-4 h-4 text-green-600"></i>
                    Full access to user management
                </li>
                <li class="flex items-center gap-2">
                    <i data-lucide="check" class="w-4 h-4 text-green-600"></i>
                    Match management and monitoring
                </li>
                <li class="flex items-center gap-2">
                    <i data-lucide="check" class="w-4 h-4 text-green-600"></i>
                    Reports and analytics
                </li>
                <li class="flex items-center gap-2">
                    <i data-lucide="x" class="w-4 h-4 text-red-600"></i>
                    NO access to payments or financial data
                </li>
                <li class="flex items-center gap-2">
                    <i data-lucide="x" class="w-4 h-4 text-red-600"></i>
                    NO access to escrow management
                </li>
            </ul>
        </div>

        <!-- Actions -->
        <div class="flex gap-4">
            <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                Create Account Manager
            </button>
            <a href="<?= BASE_PATH ?>/admin/account-managers" class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                Cancel
            </a>
        </div>
    </form>
</div>

<script>
document.getElementById('createAccountManagerForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    
    // Validate passwords match
    if (data.password !== data.confirm_password) {
        alert('Passwords do not match');
        return;
    }
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/account-managers/create.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('Account Manager created successfully!');
            window.location.href = '<?= BASE_PATH ?>/admin/account-managers';
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) {
        alert('Failed to create Account Manager');
        console.error(error);
    }
});

lucide.createIcons();
</script>

<?php $layout->endContent(); ?>
