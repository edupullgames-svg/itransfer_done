<?php
/**
 * Notification Settings Page
 * NEW FILE - Allows users to manage notification preferences
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/NotificationService.php';

requireLogin();
$user_id = Auth::id();

$service = new NotificationService($pdo);
$preferences = $service->getUserPreferences($user_id);

// Set defaults if no preferences exist
if (!$preferences) {
    $preferences = [
        'email_matches' => 1,
        'email_messages' => 1,
        'email_promotions' => 1,
        'email_weekly_digest' => 1,
        'push_matches' => 1,
        'push_messages' => 1,
        'email_enabled' => 1,
        'push_enabled' => 1,
        'sms_enabled' => 0,
        'notification_frequency' => 'instant',
        'sound_enabled' => 1
    ];
}

require_once __DIR__ . '/../partials/header.php';
require_once __DIR__ . '/../partials/mobile-nav.php';
?>

<div class="min-h-screen bg-gray-50 pt-8 pb-20">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Back Button -->
        <div class="mb-6">
            <a href="<?= BASE_PATH ?>/dashboard/notifications" class="inline-flex items-center gap-2 text-blue-600 hover:text-blue-800 font-medium transition-colors">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Back to Notifications
            </a>
        </div>
        
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Notification Settings</h1>
            <p class="text-gray-600 mt-2">Manage how and when you receive notifications</p>
        </div>

        <form id="settingsForm" class="space-y-6">
            <!-- Email Notifications Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="p-6 border-b border-gray-100 bg-gray-50">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                                <i data-lucide="mail" class="w-6 h-6 text-blue-600"></i>
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-gray-900">Email Notifications</h2>
                                <p class="text-sm text-gray-500">Receive updates via email</p>
                            </div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="email_enabled" class="sr-only peer" <?= $preferences['email_enabled'] ? 'checked' : '' ?>>
                            <div class="w-14 h-7 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:start-[4px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-6 after:w-6 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>
                </div>
                <div class="p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-semibold text-gray-900">New Matches</p>
                            <p class="text-sm text-gray-500">When you get a new compatible match</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="email_matches" class="sr-only peer" <?= $preferences['email_matches'] ? 'checked' : '' ?>>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-semibold text-gray-900">New Messages</p>
                            <p class="text-sm text-gray-500">When someone sends you a message</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="email_messages" class="sr-only peer" <?= $preferences['email_messages'] ? 'checked' : '' ?>>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-semibold text-gray-900">Weekly Digest</p>
                            <p class="text-sm text-gray-500">Weekly summary of your activity</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="email_weekly_digest" class="sr-only peer" <?= $preferences['email_weekly_digest'] ? 'checked' : '' ?>>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-semibold text-gray-900">Promotions & Updates</p>
                            <p class="text-sm text-gray-500">News, tips, and special offers</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="email_promotions" class="sr-only peer" <?= $preferences['email_promotions'] ? 'checked' : '' ?>>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Push Notifications Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="p-6 border-b border-gray-100 bg-gray-50">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                                <i data-lucide="bell" class="w-6 h-6 text-purple-600"></i>
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-gray-900">Push Notifications</h2>
                                <p class="text-sm text-gray-500">Real-time alerts in your browser</p>
                            </div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="push_enabled" class="sr-only peer" <?= $preferences['push_enabled'] ? 'checked' : '' ?>>
                            <div class="w-14 h-7 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-purple-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:start-[4px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-6 after:w-6 after:transition-all peer-checked:bg-purple-600"></div>
                        </label>
                    </div>
                </div>
                <div class="p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-semibold text-gray-900">Match Notifications</p>
                            <p class="text-sm text-gray-500">Instant alerts for new matches</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="push_matches" class="sr-only peer" <?= $preferences['push_matches'] ? 'checked' : '' ?>>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-purple-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-purple-600"></div>
                        </label>
                    </div>
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-semibold text-gray-900">Message Notifications</p>
                            <p class="text-sm text-gray-500">Instant alerts for new messages</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="push_messages" class="sr-only peer" <?= $preferences['push_messages'] ? 'checked' : '' ?>>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-purple-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-purple-600"></div>
                        </label>
                    </div>
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-semibold text-gray-900">Sound Effects</p>
                            <p class="text-sm text-gray-500">Play sound when notification arrives</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="sound_enabled" class="sr-only peer" <?= $preferences['sound_enabled'] ? 'checked' : '' ?>>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-purple-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-purple-600"></div>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Notification Frequency Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="p-6 border-b border-gray-100 bg-gray-50">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 bg-amber-100 rounded-xl flex items-center justify-center">
                            <i data-lucide="clock" class="w-6 h-6 text-amber-600"></i>
                        </div>
                        <div>
                            <h2 class="text-lg font-bold text-gray-900">Notification Frequency</h2>
                            <p class="text-sm text-gray-500">Control how often you receive notifications</p>
                        </div>
                    </div>
                </div>
                <div class="p-6">
                    <div class="space-y-3">
                        <label class="flex items-center gap-3 p-4 border-2 border-gray-200 rounded-xl cursor-pointer hover:border-blue-500 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50 transition-all">
                            <input type="radio" name="notification_frequency" value="instant" class="w-5 h-5 text-blue-600" <?= $preferences['notification_frequency'] === 'instant' ? 'checked' : '' ?>>
                            <div class="flex-1">
                                <p class="font-semibold text-gray-900">Instant</p>
                                <p class="text-sm text-gray-500">Receive notifications immediately</p>
                            </div>
                        </label>
                        <label class="flex items-center gap-3 p-4 border-2 border-gray-200 rounded-xl cursor-pointer hover:border-blue-500 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50 transition-all">
                            <input type="radio" name="notification_frequency" value="hourly" class="w-5 h-5 text-blue-600" <?= $preferences['notification_frequency'] === 'hourly' ? 'checked' : '' ?>>
                            <div class="flex-1">
                                <p class="font-semibold text-gray-900">Hourly Digest</p>
                                <p class="text-sm text-gray-500">Batch notifications every hour</p>
                            </div>
                        </label>
                        <label class="flex items-center gap-3 p-4 border-2 border-gray-200 rounded-xl cursor-pointer hover:border-blue-500 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50 transition-all">
                            <input type="radio" name="notification_frequency" value="daily" class="w-5 h-5 text-blue-600" <?= $preferences['notification_frequency'] === 'daily' ? 'checked' : '' ?>>
                            <div class="flex-1">
                                <p class="font-semibold text-gray-900">Daily Digest</p>
                                <p class="text-sm text-gray-500">One summary email per day</p>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Save Button -->
            <div class="flex justify-end gap-4 pt-4">
                <a href="<?= BASE_PATH ?>/dashboard/notifications" class="px-6 py-3 border border-gray-300 text-gray-700 font-semibold rounded-xl hover:bg-gray-50 transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-3 bg-blue-600 text-white font-semibold rounded-xl hover:bg-blue-700 transition-colors flex items-center gap-2">
                    <i data-lucide="save" class="w-5 h-5"></i>
                    Save Settings
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('settingsForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const preferences = {};
    
    // Convert checkbox values to 1/0
    const checkboxes = ['email_enabled', 'email_matches', 'email_messages', 'email_promotions', 
                        'email_weekly_digest', 'push_enabled', 'push_matches', 'push_messages', 'sound_enabled'];
    
    checkboxes.forEach(name => {
        preferences[name] = formData.get(name) === 'on' ? 1 : 0;
    });
    
    // Add frequency
    preferences.notification_frequency = formData.get('notification_frequency');
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/notifications/update-preferences.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(preferences)
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Show success message
            alert('Settings saved successfully!');
            window.location.href = '<?= BASE_PATH ?>/dashboard/notifications';
        } else {
            alert('Failed to save settings: ' + result.message);
        }
    } catch (error) {
        console.error(error);
        alert('Error saving settings');
    }
});
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
