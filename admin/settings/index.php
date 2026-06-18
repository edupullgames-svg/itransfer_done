<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

// Only super_admin can access settings
if ($adminUser['role'] !== 'super_admin') {
    header('Location: ' . BASE_PATH . '/admin/dashboard.php');
    exit;
}

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Platform Settings')
       ->setPageDescription('Configure platform-wide settings and options')
       ->setSidebarActive('settings')
       ->addBreadcrumb('Settings');

// Get current settings
$settings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM platform_settings");
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {
    error_log("Settings load error: " . $e->getMessage());
}

// Handle form submission
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        foreach ($_POST as $key => $value) {
            if (strpos($key, 'setting_') === 0) {
                $settingKey = substr($key, 8); // Remove 'setting_' prefix
                $stmt = $pdo->prepare("
                    INSERT INTO platform_settings (setting_key, setting_value) 
                    VALUES (?, ?) 
                    ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
                ");
                $stmt->execute([$settingKey, $value]);
                $settings[$settingKey] = $value;
            }
        }
        
        $pdo->commit();
        $message = 'Settings updated successfully';
        $messageType = 'success';
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Settings save error: " . $e->getMessage());
        $message = 'Error saving settings';
        $messageType = 'error';
    }
}

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <?php if ($message): ?>
    <div class="p-4 rounded-lg <?= $messageType === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
        <div class="flex items-center gap-2">
            <i data-lucide="<?= $messageType === 'success' ? 'check-circle' : 'alert-circle' ?>" class="w-5 h-5"></i>
            <span class="font-semibold"><?= htmlspecialchars($message) ?></span>
        </div>
    </div>
    <?php endif; ?>

    <form method="POST" class="space-y-6">
        <!-- Bank Details -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2">
                <i data-lucide="building" class="w-5 h-5 text-gray-600"></i>
                Bank Account Details
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Bank Name</label>
                    <input type="text" name="setting_bank_name" value="<?= htmlspecialchars($settings['bank_name'] ?? '') ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Account Name</label>
                    <input type="text" name="setting_bank_account_name" value="<?= htmlspecialchars($settings['bank_account_name'] ?? '') ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Account Number</label>
                    <input type="text" name="setting_bank_account_number" value="<?= htmlspecialchars($settings['bank_account_number'] ?? '') ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Branch Code</label>
                    <input type="text" name="setting_bank_branch_code" value="<?= htmlspecialchars($settings['bank_branch_code'] ?? '') ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>
            </div>
        </div>

        <!-- Platform Pricing -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2">
                <i data-lucide="credit-card" class="w-5 h-5 text-gray-600"></i>
                Subscription Pricing (NAD)
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Free Plan Limit</label>
                    <input type="number" name="setting_free_plan_posts" value="<?= htmlspecialchars($settings['free_plan_posts'] ?? '1') ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                    <p class="text-xs text-gray-500 mt-1">Number of transfer posts allowed</p>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Standard Plan Price</label>
                    <input type="number" name="setting_standard_plan_price" value="<?= htmlspecialchars($settings['standard_plan_price'] ?? '150') ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Premium Plan Price</label>
                    <input type="number" name="setting_premium_plan_price" value="<?= htmlspecialchars($settings['premium_plan_price'] ?? '350') ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>
            </div>
        </div>

        <!-- Featured Listing Prices -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2">
                <i data-lucide="star" class="w-5 h-5 text-gray-600"></i>
                Featured Listing Prices (NAD)
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">7 Days Featured</label>
                    <input type="number" name="setting_featured_7_days" value="<?= htmlspecialchars($settings['featured_7_days'] ?? '50') ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">14 Days Featured</label>
                    <input type="number" name="setting_featured_14_days" value="<?= htmlspecialchars($settings['featured_14_days'] ?? '80') ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">30 Days Featured</label>
                    <input type="number" name="setting_featured_30_days" value="<?= htmlspecialchars($settings['featured_30_days'] ?? '120') ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>
            </div>
        </div>

        <!-- Escrow Settings -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2">
                <i data-lucide="shield" class="w-5 h-5 text-gray-600"></i>
                Escrow Settings
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Escrow Fee (%)</label>
                    <input type="number" step="0.1" name="setting_escrow_fee_percent" value="<?= htmlspecialchars($settings['escrow_fee_percent'] ?? '5') ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Min Escrow Amount</label>
                    <input type="number" name="setting_min_escrow_amount" value="<?= htmlspecialchars($settings['min_escrow_amount'] ?? '100') ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Max Escrow Amount</label>
                    <input type="number" name="setting_max_escrow_amount" value="<?= htmlspecialchars($settings['max_escrow_amount'] ?? '50000') ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>
            </div>
        </div>

        <!-- Contact Information -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2">
                <i data-lucide="mail" class="w-5 h-5 text-gray-600"></i>
                Contact Information
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Support Email</label>
                    <input type="email" name="setting_support_email" value="<?= htmlspecialchars($settings['support_email'] ?? '') ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Support Phone</label>
                    <input type="text" name="setting_support_phone" value="<?= htmlspecialchars($settings['support_phone'] ?? '') ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Physical Address</label>
                    <textarea name="setting_physical_address" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent"><?= htmlspecialchars($settings['physical_address'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <!-- Platform Features -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2">
                <i data-lucide="settings" class="w-5 h-5 text-gray-600"></i>
                Platform Features
            </h3>
            <div class="space-y-4">
                <label class="flex items-center gap-3">
                    <input type="checkbox" name="setting_maintenance_mode" value="1" 
                           <?= ($settings['maintenance_mode'] ?? '0') === '1' ? 'checked' : '' ?>
                           class="w-5 h-5 rounded border-gray-300 text-red-600 focus:ring-red-500">
                    <span class="font-semibold text-gray-900">Maintenance Mode</span>
                    <span class="text-sm text-gray-500">- Enable to show maintenance page to users</span>
                </label>
                <label class="flex items-center gap-3">
                    <input type="checkbox" name="setting_require_approval" value="1" 
                           <?= ($settings['require_approval'] ?? '1') === '1' ? 'checked' : '' ?>
                           class="w-5 h-5 rounded border-gray-300 text-red-600 focus:ring-red-500">
                    <span class="font-semibold text-gray-900">Require User Approval</span>
                    <span class="text-sm text-gray-500">- New users must be approved by admin</span>
                </label>
                <label class="flex items-center gap-3">
                    <input type="checkbox" name="setting_escrow_enabled" value="1" 
                           <?= ($settings['escrow_enabled'] ?? '1') === '1' ? 'checked' : '' ?>
                           class="w-5 h-5 rounded border-gray-300 text-red-600 focus:ring-red-500">
                    <span class="font-semibold text-gray-900">Enable Escrow</span>
                    <span class="text-sm text-gray-500">- Allow users to use escrow service</span>
                </label>
                <label class="flex items-center gap-3">
                    <input type="checkbox" name="setting_email_notifications" value="1" 
                           <?= ($settings['email_notifications'] ?? '1') === '1' ? 'checked' : '' ?>
                           class="w-5 h-5 rounded border-gray-300 text-red-600 focus:ring-red-500">
                    <span class="font-semibold text-gray-900">Email Notifications</span>
                    <span class="text-sm text-gray-500">- Send email notifications to users</span>
                </label>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="flex justify-end">
            <button type="submit" class="px-8 py-3 bg-red-600 text-white font-bold rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2">
                <i data-lucide="save" class="w-5 h-5"></i>
                Save All Settings
            </button>
        </div>
    </form>
</div>

<?php $layout->renderFooter(); ?>
