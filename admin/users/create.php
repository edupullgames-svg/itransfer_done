<?php
/**
 * Admin Create User Page
 * Allows admins to create new users including all staff types
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$errors = [];
$success = false;
$formData = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'role' => 'teacher',
    'gender' => '',
    'subscription_plan' => 'free',
    'approval_status' => 'approved'
];

// Get regions for dropdown
$regions = [];
try {
    $stmt = $pdo->query("SELECT id, name FROM regions ORDER BY name");
    $regions = $stmt->fetchAll();
} catch (Exception $e) {
    // Regions may not exist
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'name' => trim($_POST['name'] ?? ''),
        'email' => trim(strtolower($_POST['email'] ?? '')),
        'phone' => trim($_POST['phone'] ?? ''),
        'role' => trim($_POST['role'] ?? 'teacher'),
        'gender' => trim($_POST['gender'] ?? ''),
        'subscription_plan' => trim($_POST['subscription_plan'] ?? 'free'),
        'approval_status' => trim($_POST['approval_status'] ?? 'approved')
    ];
    $password = $_POST['password'] ?? '';
    
    // Validation
    if (empty($formData['name'])) {
        $errors['name'] = 'Name is required';
    }
    
    if (empty($formData['email'])) {
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email format';
    } else {
        // Check email uniqueness
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $checkStmt->execute([$formData['email']]);
        if ($checkStmt->fetch()) {
            $errors['email'] = 'Email is already registered';
        }
    }
    
    if (empty($password)) {
        $errors['password'] = 'Password is required';
    } elseif (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters';
    }
    
    if (empty($formData['gender'])) {
        $errors['gender'] = 'Gender is required';
    }
    
    // Restrict admin role creation to super_admin only
    $restrictedRoles = ['admin', 'super_admin', 'sales_admin'];
    if (in_array($formData['role'], $restrictedRoles) && $adminUser['role'] !== 'super_admin') {
        $errors['role'] = 'Only super admin can create admin users';
    }
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            
            $stmt = $pdo->prepare("
                INSERT INTO users (
                    name, email, password, phone, role, gender,
                    approval_status, status, user_type,
                    selected_package, subscription_plan, 
                    created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?, ?, ?, NOW(), NOW())
            ");
            
            $stmt->execute([
                $formData['name'],
                $formData['email'],
                $hashedPassword,
                $formData['phone'],
                $formData['role'],
                $formData['gender'],
                $formData['approval_status'],
                $formData['role'],
                $formData['subscription_plan'],
                $formData['subscription_plan']
            ]);
            
            $newUserId = $pdo->lastInsertId();
            
            // Create profile
            try {
                $profileStmt = $pdo->prepare("INSERT INTO profiles (user_id, created_at) VALUES (?, NOW())");
                $profileStmt->execute([$newUserId]);
            } catch (Exception $e) {
                // Non-fatal
            }
            
            // Log action
            try {
                $logStmt = $pdo->prepare("
                    INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address, created_at)
                    VALUES (?, 'admin_create_user', 'user', ?, ?, ?, NOW())
                ");
                $logStmt->execute([
                    $adminUser['id'],
                    $newUserId,
                    json_encode(['name' => $formData['name'], 'email' => $formData['email'], 'role' => $formData['role']]),
                    $_SERVER['REMOTE_ADDR'] ?? 'unknown'
                ]);
            } catch (Exception $e) {
                // Non-fatal
            }
            
            $pdo->commit();
            $success = true;
            
            // Clear form on success
            $formData = [
                'name' => '',
                'email' => '',
                'phone' => '',
                'role' => 'teacher',
                'gender' => '',
                'subscription_plan' => 'free',
                'approval_status' => 'approved'
            ];
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Admin create user error: " . $e->getMessage());
            $errors['general'] = 'Failed to create user. Please try again.';
        }
    }
}

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Create New User')
       ->setPageDescription('Add a new user to the platform')
       ->setSidebarActive('users')
       ->addBreadcrumb('Users', BASE_PATH . '/admin/users/index.php')
       ->addBreadcrumb('Create User');

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-xl font-bold text-gray-900">Create New User</h2>
            <p class="text-sm text-gray-500 mt-1">Add a new teacher, support staff, or admin user to the platform</p>
        </div>
        
        <?php if ($success): ?>
        <div class="p-4 bg-green-50 border-b border-green-200">
            <div class="flex items-center gap-2 text-green-700">
                <i data-lucide="check-circle" class="w-5 h-5"></i>
                <span class="font-semibold">User created successfully!</span>
            </div>
            <p class="text-sm text-green-600 mt-1">
                <a href="<?= BASE_PATH ?>/admin/users/index.php" class="underline">View all users</a> or create another user below.
            </p>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($errors['general'])): ?>
        <div class="p-4 bg-red-50 border-b border-red-200">
            <div class="flex items-center gap-2 text-red-700">
                <i data-lucide="alert-circle" class="w-5 h-5"></i>
                <span class="font-semibold"><?= htmlspecialchars($errors['general']) ?></span>
            </div>
        </div>
        <?php endif; ?>
        
        <form method="POST" class="p-6 space-y-6">
            <!-- Basic Info -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Full Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="<?= htmlspecialchars($formData['name']) ?>" required
                           class="w-full px-4 py-2.5 border <?= isset($errors['name']) ? 'border-red-500' : 'border-gray-300' ?> rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent"
                           placeholder="John Doe">
                    <?php if (isset($errors['name'])): ?>
                    <p class="text-red-500 text-xs mt-1"><?= htmlspecialchars($errors['name']) ?></p>
                    <?php endif; ?>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Email <span class="text-red-500">*</span></label>
                    <input type="email" name="email" value="<?= htmlspecialchars($formData['email']) ?>" required
                           class="w-full px-4 py-2.5 border <?= isset($errors['email']) ? 'border-red-500' : 'border-gray-300' ?> rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent"
                           placeholder="user@example.com">
                    <?php if (isset($errors['email'])): ?>
                    <p class="text-red-500 text-xs mt-1"><?= htmlspecialchars($errors['email']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Phone</label>
                    <input type="tel" name="phone" value="<?= htmlspecialchars($formData['phone']) ?>"
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent"
                           placeholder="+264 81 123 4567">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Password <span class="text-red-500">*</span></label>
                    <input type="password" name="password" required minlength="6"
                           class="w-full px-4 py-2.5 border <?= isset($errors['password']) ? 'border-red-500' : 'border-gray-300' ?> rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent"
                           placeholder="Minimum 6 characters">
                    <?php if (isset($errors['password'])): ?>
                    <p class="text-red-500 text-xs mt-1"><?= htmlspecialchars($errors['password']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Gender <span class="text-red-500">*</span></label>
                    <select name="gender" required
                            class="w-full px-4 py-2.5 border <?= isset($errors['gender']) ? 'border-red-500' : 'border-gray-300' ?> rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent bg-white">
                        <option value="">Select Gender</option>
                        <option value="Male" <?= $formData['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= $formData['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                    </select>
                    <?php if (isset($errors['gender'])): ?>
                    <p class="text-red-500 text-xs mt-1"><?= htmlspecialchars($errors['gender']) ?></p>
                    <?php endif; ?>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Role <span class="text-red-500">*</span></label>
                    <select name="role" required
                            class="w-full px-4 py-2.5 border <?= isset($errors['role']) ? 'border-red-500' : 'border-gray-300' ?> rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent bg-white">
                        <optgroup label="Teaching Staff">
                            <option value="teacher" <?= $formData['role'] === 'teacher' ? 'selected' : '' ?>>Teacher</option>
                            <option value="hod" <?= $formData['role'] === 'hod' ? 'selected' : '' ?>>Head of Department (HOD)</option>
                            <option value="deputy_principal" <?= $formData['role'] === 'deputy_principal' ? 'selected' : '' ?>>Deputy Principal</option>
                            <option value="principal" <?= $formData['role'] === 'principal' ? 'selected' : '' ?>>Principal</option>
                        </optgroup>
                        <optgroup label="Support Staff">
                            <option value="secretary" <?= $formData['role'] === 'secretary' ? 'selected' : '' ?>>Secretary</option>
                            <option value="catering_matron" <?= $formData['role'] === 'catering_matron' ? 'selected' : '' ?>>Catering Matron</option>
                            <option value="chief_matron" <?= $formData['role'] === 'chief_matron' ? 'selected' : '' ?>>Chief Matron</option>
                            <option value="household_matron" <?= $formData['role'] === 'household_matron' ? 'selected' : '' ?>>Household Matron</option>
                            <option value="childcare_matron" <?= $formData['role'] === 'childcare_matron' ? 'selected' : '' ?>>Childcare Matron</option>
                            <option value="cleaner" <?= $formData['role'] === 'cleaner' ? 'selected' : '' ?>>Cleaner</option>
                            <option value="clerk" <?= $formData['role'] === 'clerk' ? 'selected' : '' ?>>Clerk</option>
                        </optgroup>
                        <?php if ($adminUser['role'] === 'super_admin'): ?>
                        <optgroup label="Admin Roles (Super Admin Only)">
                            <option value="sales_admin" <?= $formData['role'] === 'sales_admin' ? 'selected' : '' ?>>Sales Admin</option>
                            <option value="admin" <?= $formData['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                            <option value="super_admin" <?= $formData['role'] === 'super_admin' ? 'selected' : '' ?>>Super Admin</option>
                        </optgroup>
                        <?php endif; ?>
                    </select>
                    <?php if (isset($errors['role'])): ?>
                    <p class="text-red-500 text-xs mt-1"><?= htmlspecialchars($errors['role']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Subscription Plan</label>
                    <select name="subscription_plan"
                            class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent bg-white">
                        <option value="free" <?= $formData['subscription_plan'] === 'free' ? 'selected' : '' ?>>Free</option>
                        <option value="standard" <?= $formData['subscription_plan'] === 'standard' ? 'selected' : '' ?>>Standard (N$100/month)</option>
                        <option value="premium" <?= $formData['subscription_plan'] === 'premium' ? 'selected' : '' ?>>Premium (N$200/month)</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Approval Status</label>
                    <select name="approval_status"
                            class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent bg-white">
                        <option value="approved" <?= $formData['approval_status'] === 'approved' ? 'selected' : '' ?>>Approved (Can login immediately)</option>
                        <option value="pending" <?= $formData['approval_status'] === 'pending' ? 'selected' : '' ?>>Pending (Requires approval)</option>
                    </select>
                </div>
            </div>
            
            <div class="pt-4 border-t border-gray-200 flex items-center justify-between">
                <a href="<?= BASE_PATH ?>/admin/users/index.php" class="px-4 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2">
                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                    Create User
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    lucide.createIcons();
</script>

<?php $layout->renderFooter(); ?>
