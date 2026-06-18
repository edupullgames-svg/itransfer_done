<?php 
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/DashboardTheme.php';
requireLogin();

$user = getCurrentUser();
if (!$user) {
    redirect('/login');
}

try {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user['id']]);
    $fullUser = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($fullUser) {
        $user = array_merge($user, $fullUser);
    }
} catch (Exception $e) {
    // Use existing user data
}

$isPremium = PlanHelper::isPremium($user['id']);
$isStandard = PlanHelper::isStandard($user['id']);
$isFree = !$isPremium && !$isStandard;
$theme = DashboardTheme::getTheme($isPremium, $isStandard);

require_once __DIR__ . '/../partials/header.php';
require_once __DIR__ . '/../partials/mobile-nav.php'; 
?>

<!-- Use theme-consistent background -->
<div class="min-h-screen <?= $theme['bg'] ?> pt-8 pb-24 lg:pb-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row gap-8">
            
            <!-- Use shared sidebar partial -->
            <?php require_once __DIR__ . '/../partials/sidebar.php'; ?>

            <!-- Main Content -->
            <div class="flex-1">
                <div class="<?= $isPremium ? 'bg-gray-900 border-amber-500/20' : 'bg-white border-gray-100' ?> rounded-3xl shadow-xl border overflow-hidden">
                    <!-- Theme-consistent header -->
                    <div class="<?= $theme['gradient'] ?> p-8 relative overflow-hidden">
                        <div class="absolute inset-0 bg-[url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PGNpcmNsZSBjeD0iMSIgY3k9IjEiIHI9IjEiIGZpbGw9IiNmZmYiIGZpbGwtb3BhY2l0eT0iMC4xIi8+PC9zdmc+')] opacity-30"></div>
                        <div class="relative">
                            <h2 class="text-3xl font-bold text-white mb-2 flex items-center gap-3">
                                <i data-lucide="settings" class="w-8 h-8"></i>
                                Account Settings
                            </h2>
                            <p class="<?= $isPremium ? 'text-amber-200' : 'text-blue-100' ?>">Manage your security and preferences</p>
                        </div>
                    </div>
                    
                    <div class="p-8">
                        <div id="settings-message" class="hidden mb-6"></div>

                        <!-- Change Password Section -->
                        <div class="mb-8">
                            <h3 class="text-xl font-bold <?= $isPremium ? 'text-white' : 'text-gray-900' ?> mb-6 flex items-center gap-2">
                                <div class="w-10 h-10 <?= $isPremium ? 'bg-amber-500/20' : 'bg-red-100' ?> rounded-xl flex items-center justify-center">
                                    <i data-lucide="lock" class="w-5 h-5 <?= $isPremium ? 'text-amber-400' : 'text-red-600' ?>"></i>
                                </div>
                                Change Password
                            </h3>
                            <form id="password-form" class="space-y-6" onsubmit="changePassword(event)">
                                <div>
                                    <label class="block text-sm font-bold <?= $isPremium ? 'text-gray-300' : 'text-gray-700' ?> mb-2">Current Password *</label>
                                    <input type="password" name="current_password" required class="w-full px-4 py-4 rounded-xl border-2 <?= $isPremium ? 'bg-gray-800 border-gray-700 text-white focus:border-amber-500' : 'border-gray-200 focus:border-blue-500' ?> focus:ring-2 focus:ring-blue-200 outline-none transition text-base">
                                </div>
                                <div>
                                    <label class="block text-sm font-bold <?= $isPremium ? 'text-gray-300' : 'text-gray-700' ?> mb-2">New Password *</label>
                                    <input type="password" name="new_password" required minlength="8" class="w-full px-4 py-4 rounded-xl border-2 <?= $isPremium ? 'bg-gray-800 border-gray-700 text-white focus:border-amber-500' : 'border-gray-200 focus:border-blue-500' ?> focus:ring-2 focus:ring-blue-200 outline-none transition text-base">
                                    <p class="text-xs <?= $isPremium ? 'text-gray-500' : 'text-gray-500' ?> mt-1">Must be at least 8 characters long</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-bold <?= $isPremium ? 'text-gray-300' : 'text-gray-700' ?> mb-2">Confirm New Password *</label>
                                    <input type="password" name="confirm_password" required minlength="8" class="w-full px-4 py-4 rounded-xl border-2 <?= $isPremium ? 'bg-gray-800 border-gray-700 text-white focus:border-amber-500' : 'border-gray-200 focus:border-blue-500' ?> focus:ring-2 focus:ring-blue-200 outline-none transition text-base">
                                </div>
                                <div class="flex justify-end">
                                    <button type="submit" class="px-8 py-4 <?= $isPremium ? 'bg-amber-500 hover:bg-amber-600' : 'bg-red-600 hover:bg-red-700' ?> text-white font-bold rounded-xl shadow-lg transition-transform transform hover:-translate-y-0.5 flex items-center">
                                        <i data-lucide="shield-check" class="w-5 h-5 mr-2"></i>
                                        Update Password
                                    </button>
                                </div>
                            </form>
                        </div>

                        <div class="h-px <?= $isPremium ? 'bg-gray-700' : 'bg-gradient-to-r from-transparent via-gray-300 to-transparent' ?> my-8"></div>

                        <!-- Added Notification Preferences Section -->
                        <div class="mb-8">
                            <h3 class="text-xl font-bold <?= $isPremium ? 'text-white' : 'text-gray-900' ?> mb-6 flex items-center gap-2">
                                <div class="w-10 h-10 <?= $isPremium ? 'bg-amber-500/20' : 'bg-purple-100' ?> rounded-xl flex items-center justify-center">
                                    <i data-lucide="bell" class="w-5 h-5 <?= $isPremium ? 'text-amber-400' : 'text-purple-600' ?>"></i>
                                </div>
                                Notification Preferences
                            </h3>
                            <div class="space-y-4">
                                <label class="flex items-center justify-between p-4 <?= $isPremium ? 'bg-gray-800' : 'bg-gray-50' ?> rounded-xl">
                                    <div>
                                        <p class="font-semibold <?= $isPremium ? 'text-white' : 'text-gray-900' ?>">Email Notifications</p>
                                        <p class="text-xs <?= $isPremium ? 'text-gray-400' : 'text-gray-500' ?>">Receive updates via email</p>
                                    </div>
                                    <input type="checkbox" id="pref_email" checked class="w-5 h-5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                </label>
                                <label class="flex items-center justify-between p-4 <?= $isPremium ? 'bg-gray-800' : 'bg-gray-50' ?> rounded-xl">
                                    <div>
                                        <p class="font-semibold <?= $isPremium ? 'text-white' : 'text-gray-900' ?>">Match Notifications</p>
                                        <p class="text-xs <?= $isPremium ? 'text-gray-400' : 'text-gray-500' ?>">Get notified when you have new matches</p>
                                    </div>
                                    <input type="checkbox" id="pref_matches" checked class="w-5 h-5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                </label>
                                <label class="flex items-center justify-between p-4 <?= $isPremium ? 'bg-gray-800' : 'bg-gray-50' ?> rounded-xl">
                                    <div>
                                        <p class="font-semibold <?= $isPremium ? 'text-white' : 'text-gray-900' ?>">Message Notifications</p>
                                        <p class="text-xs <?= $isPremium ? 'text-gray-400' : 'text-gray-500' ?>">Get notified for new messages</p>
                                    </div>
                                    <input type="checkbox" id="pref_messages" checked class="w-5 h-5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                </label>
                                <div class="flex justify-end mt-4">
                                    <button onclick="saveNotificationPreferences()" class="px-6 py-3 <?= $isPremium ? 'bg-amber-500 hover:bg-amber-600' : 'bg-blue-600 hover:bg-blue-700' ?> text-white font-semibold rounded-xl transition">
                                        Save Preferences
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="h-px <?= $isPremium ? 'bg-gray-700' : 'bg-gradient-to-r from-transparent via-gray-300 to-transparent' ?> my-8"></div>

                        <!-- Account Information -->
                        <div>
                            <h3 class="text-xl font-bold <?= $isPremium ? 'text-white' : 'text-gray-900' ?> mb-6 flex items-center gap-2">
                                <div class="w-10 h-10 <?= $isPremium ? 'bg-amber-500/20' : 'bg-blue-100' ?> rounded-xl flex items-center justify-center">
                                    <i data-lucide="info" class="w-5 h-5 <?= $isPremium ? 'text-amber-400' : 'text-blue-600' ?>"></i>
                                </div>
                                Account Information
                            </h3>
                            <div class="grid md:grid-cols-2 gap-6">
                                <div class="p-4 <?= $isPremium ? 'bg-gray-800' : 'bg-gray-50' ?> rounded-xl">
                                    <p class="text-sm <?= $isPremium ? 'text-gray-400' : 'text-gray-500' ?> mb-1">Email Address</p>
                                    <p class="font-semibold <?= $isPremium ? 'text-white' : 'text-gray-900' ?>"><?= htmlspecialchars($user['email']) ?></p>
                                </div>
                                <div class="p-4 <?= $isPremium ? 'bg-gray-800' : 'bg-gray-50' ?> rounded-xl">
                                    <p class="text-sm <?= $isPremium ? 'text-gray-400' : 'text-gray-500' ?> mb-1">Account Status</p>
                                    <span class="inline-flex items-center px-3 py-1 <?= $isPremium ? 'bg-amber-500/20 text-amber-400' : 'bg-green-100 text-green-700' ?> text-sm font-semibold rounded-full">
                                        <i data-lucide="check-circle" class="w-4 h-4 mr-1"></i>
                                        <?= $isPremium ? 'Premium Active' : ($isStandard ? 'Standard Active' : 'Active') ?>
                                    </span>
                                </div>
                                <div class="p-4 <?= $isPremium ? 'bg-gray-800' : 'bg-gray-50' ?> rounded-xl">
                                    <p class="text-sm <?= $isPremium ? 'text-gray-400' : 'text-gray-500' ?> mb-1">Member Since</p>
                                    <p class="font-semibold <?= $isPremium ? 'text-white' : 'text-gray-900' ?>"><?= isset($user['created_at']) ? date('F Y', strtotime($user['created_at'])) : 'N/A' ?></p>
                                </div>
                                <div class="p-4 <?= $isPremium ? 'bg-gray-800' : 'bg-gray-50' ?> rounded-xl">
                                    <p class="text-sm <?= $isPremium ? 'text-gray-400' : 'text-gray-500' ?> mb-1">Last Login</p>
                                    <p class="font-semibold <?= $isPremium ? 'text-white' : 'text-gray-900' ?>"><?= isset($user['last_login']) ? date('M d, Y', strtotime($user['last_login'])) : 'Today' ?></p>
                                </div>
                            </div>
                        </div>

                        <!-- Added Data Management Section -->
                        <div class="h-px <?= $isPremium ? 'bg-gray-700' : 'bg-gradient-to-r from-transparent via-gray-300 to-transparent' ?> my-8"></div>
                        
                        <div>
                            <h3 class="text-xl font-bold <?= $isPremium ? 'text-white' : 'text-gray-900' ?> mb-6 flex items-center gap-2">
                                <div class="w-10 h-10 <?= $isPremium ? 'bg-amber-500/20' : 'bg-green-100' ?> rounded-xl flex items-center justify-center">
                                    <i data-lucide="database" class="w-5 h-5 <?= $isPremium ? 'text-amber-400' : 'text-green-600' ?>"></i>
                                </div>
                                Data Management
                            </h3>
                            <div class="grid md:grid-cols-2 gap-4">
                                <a href="<?= BASE_PATH ?>/api/user/export-data.php" class="flex items-center gap-4 p-4 <?= $isPremium ? 'bg-gray-800 hover:bg-gray-700' : 'bg-gray-50 hover:bg-gray-100' ?> rounded-xl transition">
                                    <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                                        <i data-lucide="download" class="w-6 h-6 text-blue-600"></i>
                                    </div>
                                    <div>
                                        <p class="font-semibold <?= $isPremium ? 'text-white' : 'text-gray-900' ?>">Export My Data</p>
                                        <p class="text-xs <?= $isPremium ? 'text-gray-400' : 'text-gray-500' ?>">Download all your data (GDPR)</p>
                                    </div>
                                </a>
                                <a href="<?= BASE_PATH ?>/dashboard/documents" class="flex items-center gap-4 p-4 <?= $isPremium ? 'bg-gray-800 hover:bg-gray-700' : 'bg-gray-50 hover:bg-gray-100' ?> rounded-xl transition">
                                    <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                                        <i data-lucide="file-text" class="w-6 h-6 text-purple-600"></i>
                                    </div>
                                    <div>
                                        <p class="font-semibold <?= $isPremium ? 'text-white' : 'text-gray-900' ?>">My Documents</p>
                                        <p class="text-xs <?= $isPremium ? 'text-gray-400' : 'text-gray-500' ?>">View uploaded documents</p>
                                    </div>
                                </a>
                            </div>
                        </div>

                        <!-- Added Danger Zone Section -->
                        <div class="h-px <?= $isPremium ? 'bg-gray-700' : 'bg-gradient-to-r from-transparent via-gray-300 to-transparent' ?> my-8"></div>
                        
                        <div>
                            <h3 class="text-xl font-bold text-red-600 mb-6 flex items-center gap-2">
                                <div class="w-10 h-10 bg-red-100 rounded-xl flex items-center justify-center">
                                    <i data-lucide="alert-triangle" class="w-5 h-5 text-red-600"></i>
                                </div>
                                Danger Zone
                            </h3>
                            <div class="p-6 border-2 border-red-200 <?= $isPremium ? 'bg-red-900/20' : 'bg-red-50' ?> rounded-xl">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="font-semibold <?= $isPremium ? 'text-white' : 'text-gray-900' ?>">Delete Account</p>
                                        <p class="text-sm <?= $isPremium ? 'text-gray-400' : 'text-gray-600' ?>">Permanently delete your account and all data. This cannot be undone.</p>
                                    </div>
                                    <button onclick="showDeleteAccountModal()" class="px-6 py-3 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-xl transition">
                                        Delete Account
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Account Modal -->
<div id="delete-account-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
    <div class="<?= $isPremium ? 'bg-gray-900 border-gray-700' : 'bg-white' ?> rounded-2xl shadow-2xl max-w-md w-full p-6 border">
        <div class="text-center mb-6">
            <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i data-lucide="alert-triangle" class="w-8 h-8 text-red-600"></i>
            </div>
            <h3 class="text-xl font-bold <?= $isPremium ? 'text-white' : 'text-gray-900' ?>">Delete Your Account?</h3>
            <p class="<?= $isPremium ? 'text-gray-400' : 'text-gray-600' ?> text-sm mt-2">This action is permanent and cannot be undone. All your data will be removed.</p>
        </div>
        <form id="delete-account-form" class="space-y-4">
            <div>
                <label class="block text-sm font-medium <?= $isPremium ? 'text-gray-300' : 'text-gray-700' ?> mb-2">Enter your password to confirm</label>
                <input type="password" name="password" required class="w-full px-4 py-3 rounded-xl <?= $isPremium ? 'bg-gray-800 border-gray-700 text-white' : 'border-gray-300' ?> border focus:ring-2 focus:ring-red-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium <?= $isPremium ? 'text-gray-300' : 'text-gray-700' ?> mb-2">Reason for leaving (optional)</label>
                <textarea name="reason" rows="2" class="w-full px-4 py-3 rounded-xl <?= $isPremium ? 'bg-gray-800 border-gray-700 text-white' : 'border-gray-300' ?> border focus:ring-2 focus:ring-red-500 outline-none" placeholder="Help us improve..."></textarea>
            </div>
            <div class="flex gap-3 pt-4">
                <button type="button" onclick="closeDeleteAccountModal()" class="flex-1 px-4 py-3 <?= $isPremium ? 'bg-gray-700 text-white' : 'bg-gray-200 text-gray-700' ?> rounded-xl font-semibold transition">Cancel</button>
                <button type="submit" class="flex-1 px-4 py-3 bg-red-600 hover:bg-red-700 text-white rounded-xl font-semibold transition">Delete Account</button>
            </div>
        </form>
    </div>
</div>

<script>
lucide.createIcons();

async function changePassword(event) {
    event.preventDefault();
    const form = event.target;
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());
    
    const btn = form.querySelector('button[type="submit"]');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i data-lucide="loader-2" class="w-5 h-5 animate-spin mr-2"></i> Updating...';
    lucide.createIcons();
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/user/change-password.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast(result.message, 'success');
            form.reset();
        } else {
            showToast(result.message, 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showToast('An error occurred while updating password', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalText;
        lucide.createIcons();
    }
}

async function saveNotificationPreferences() {
    const prefs = {
        email_notifications: document.getElementById('pref_email').checked,
        notify_matches: document.getElementById('pref_matches').checked,
        notify_messages: document.getElementById('pref_messages').checked
    };
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/user/notification-preferences.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(prefs)
        });
        const result = await response.json();
        showToast(result.message, result.success ? 'success' : 'error');
    } catch (error) {
        showToast('Error saving preferences', 'error');
    }
}

function showDeleteAccountModal() {
    document.getElementById('delete-account-modal').classList.remove('hidden');
    document.getElementById('delete-account-modal').classList.add('flex');
}

function closeDeleteAccountModal() {
    document.getElementById('delete-account-modal').classList.add('hidden');
    document.getElementById('delete-account-modal').classList.remove('flex');
}

document.getElementById('delete-account-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    if (!confirm('Are you absolutely sure? This will permanently delete your account!')) return;
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/user/delete-account.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await response.json();
        
        if (result.success) {
            alert('Your account has been deleted. You will be redirected to the homepage.');
            window.location.href = '<?= BASE_PATH ?>/';
        } else {
            showToast(result.message, 'error');
        }
    } catch (error) {
        showToast('Error deleting account', 'error');
    }
});

function showToast(message, type = 'success') {
    const msgDiv = document.getElementById('settings-message');
    const isPremium = <?= $isPremium ? 'true' : 'false' ?>;
    msgDiv.className = `mb-6 p-4 rounded-xl flex items-center gap-3 ${type === 'success' ? (isPremium ? 'bg-green-900/50 text-green-400 border border-green-500/20' : 'bg-green-50 text-green-800 border-2 border-green-200') : (isPremium ? 'bg-red-900/50 text-red-400 border border-red-500/20' : 'bg-red-50 text-red-800 border-2 border-red-200')}`;
    msgDiv.innerHTML = `
        <i data-lucide="${type === 'success' ? 'check-circle' : 'alert-circle'}" class="w-5 h-5"></i>
        <span class="font-medium">${message}</span>
    `;
    msgDiv.classList.remove('hidden');
    lucide.createIcons();
    setTimeout(() => msgDiv.classList.add('hidden'), 5000);
}
</script>
