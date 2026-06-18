<?php 
require_once __DIR__ . '/../../config.php';
requireLogin();
requireRole('admin');

// Fetch Settings
$stmt = $pdo->query("SELECT * FROM settings");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$currentSettings = [];
foreach ($rows as $row) {
    $currentSettings[$row['key_name']] = $row['value'];
}

$pageTitle = "System Settings";
$pageSubtitle = "Configure global platform settings";

ob_start();
?>

<div id="message-container" class="hidden mb-6 p-4 rounded-lg"></div>

<form id="settings-form" onsubmit="saveSettings(event)" class="max-w-4xl">
    <div class="space-y-6">
        <!-- General Settings -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                <i data-lucide="globe" class="w-5 h-5 text-blue-600"></i>
                General Settings
            </h3>
            <div class="grid gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Site Name</label>
                    <input type="text" name="settings[site_name]" value="<?= htmlspecialchars($currentSettings['site_name'] ?? 'iTransfer Namibia') ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Support Email</label>
                    <input type="email" name="settings[support_email]" value="<?= htmlspecialchars($currentSettings['support_email'] ?? 'support@itransfer.com') ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
            </div>
        </div>

        <!-- System Control -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                <i data-lucide="shield" class="w-5 h-5 text-red-600"></i>
                System Control
            </h3>
            <div class="space-y-4">
                <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                    <div>
                        <h4 class="font-medium text-gray-900">Maintenance Mode</h4>
                        <p class="text-sm text-gray-500">Disable access to the site for all users except admins.</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="settings[maintenance_mode]" value="1" class="sr-only peer" <?= ($currentSettings['maintenance_mode'] ?? '0') == '1' ? 'checked' : '' ?>>
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                    </label>
                </div>

                <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                    <div>
                        <h4 class="font-medium text-gray-900">Allow Registrations</h4>
                        <p class="text-sm text-gray-500">Enable or disable new user registrations.</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="settings[allow_registrations]" value="1" class="sr-only peer" <?= ($currentSettings['allow_registrations'] ?? '1') == '1' ? 'checked' : '' ?>>
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                    </label>
                </div>
            </div>
        </div>

        <!-- Admin Password Change -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                <i data-lucide="lock" class="w-5 h-5 text-red-600"></i>
                Change Admin Password
            </h3>
            <form id="password-form" onsubmit="changeAdminPassword(event)" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Current Password</label>
                    <input type="password" name="current_password" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                    <input type="password" name="new_password" required minlength="8" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Confirm New Password</label>
                    <input type="password" name="confirm_password" required minlength="8" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <button type="submit" class="px-6 py-2 bg-red-600 text-white font-bold rounded-lg hover:bg-red-700 transition">
                    Update Password
                </button>
            </form>
        </div>

        <div class="flex justify-end">
            <button type="submit" id="save-btn" class="px-6 py-3 bg-blue-600 text-white font-bold rounded-xl hover:bg-blue-700 shadow-lg transition flex items-center gap-2">
                <span>Save Changes</span>
                <div id="spinner" class="hidden animate-spin rounded-full h-4 w-4 border-b-2 border-white"></div>
            </button>
        </div>
    </div>
</form>

<script>
async function saveSettings(e) {
    e.preventDefault();
    const form = e.target;
    const btn = document.getElementById('save-btn');
    const spinner = document.getElementById('spinner');
    const messageContainer = document.getElementById('message-container');
    
    // Collect data
    const formData = new FormData(form);
    const settings = {};
    
    formData.forEach((value, key) => {
        if (key.startsWith('settings[')) {
            const settingKey = key.replace('settings[', '').replace(']', '');
            settings[settingKey] = value;
        }
    });
    
    // Handle unchecked checkboxes
    const checkboxes = form.querySelectorAll('input[type="checkbox"]');
    checkboxes.forEach(cb => {
        const name = cb.name.replace('settings[', '').replace(']', '');
        if (!settings[name]) {
            settings[name] = '0';
        }
    });

    btn.disabled = true;
    spinner.classList.remove('hidden');
    messageContainer.classList.add('hidden');

    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/settings/save.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ settings })
        });

        const result = await response.json();

        messageContainer.textContent = result.message || 'Settings saved successfully';
        messageContainer.classList.remove('hidden', 'bg-green-50', 'text-green-800', 'bg-red-50', 'text-red-800');
        
        if (result.success) {
            messageContainer.classList.add('bg-green-50', 'text-green-800');
        } else {
            messageContainer.classList.add('bg-red-50', 'text-red-800');
        }
    } catch (error) {
        console.error('[v0] Error saving settings:', error);
        messageContainer.textContent = 'An error occurred while saving settings.';
        messageContainer.classList.remove('hidden');
        messageContainer.classList.add('bg-red-50', 'text-red-800');
    } finally {
        btn.disabled = false;
        spinner.classList.add('hidden');
    }
}

async function changeAdminPassword(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());
    const messageContainer = document.getElementById('message-container');
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/change-password.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        messageContainer.textContent = result.message;
        messageContainer.classList.remove('hidden', 'bg-green-50', 'text-green-800', 'bg-red-50', 'text-red-800');
        
        if (result.success) {
            messageContainer.classList.add('bg-green-50', 'text-green-800');
            form.reset();
        } else {
            messageContainer.classList.add('bg-red-50', 'text-red-800');
        }
    } catch (error) {
        messageContainer.textContent = 'An error occurred while changing password.';
        messageContainer.classList.remove('hidden');
        messageContainer.classList.add('bg-red-50', 'text-red-800');
    }
}
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_new.php';
?>
