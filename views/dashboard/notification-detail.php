<?php
/**
 * View Notification Detail Page
 * New file for viewing individual notification details
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

requireLogin();
$user_id = Auth::id();
$notification_id = $_GET['id'] ?? null;

if (!$notification_id) {
    header('Location: ' . BASE_PATH . '/dashboard/notifications');
    exit;
}

// Fetch notification
try {
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->execute([$notification_id, $user_id]);
    $notification = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$notification) {
        header('Location: ' . BASE_PATH . '/dashboard/notifications');
        exit;
    }
    
    // Mark as read
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
    $stmt->execute([$notification_id]);
    
} catch (PDOException $e) {
    header('Location: ' . BASE_PATH . '/dashboard/notifications');
    exit;
}

require_once __DIR__ . '/../partials/header.php';
require_once __DIR__ . '/../partials/mobile-nav.php'; // Added mobile navigation for consistency across dashboard
?>

<div class="min-h-screen bg-gray-50 pt-8 pb-12">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Back Button -->
        <a href="<?= BASE_PATH ?>/dashboard/notifications" class="inline-flex items-center gap-2 text-gray-600 hover:text-gray-900 mb-6 font-medium">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
            Back to Notifications
        </a>
        
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
            <!-- Header -->
            <div class="p-6 border-b border-gray-100 bg-gray-50/50">
                <div class="flex items-start gap-4">
                    <div class="flex-shrink-0">
                        <?php if ($notification['type'] === 'match'): ?>
                            <div class="w-14 h-14 bg-green-100 rounded-2xl flex items-center justify-center text-green-600">
                                <i data-lucide="check-circle-2" class="w-7 h-7"></i>
                            </div>
                        <?php elseif ($notification['type'] === 'message'): ?>
                            <div class="w-14 h-14 bg-blue-100 rounded-2xl flex items-center justify-center text-blue-600">
                                <i data-lucide="message-circle" class="w-7 h-7"></i>
                            </div>
                        <?php elseif ($notification['type'] === 'escrow'): ?>
                            <div class="w-14 h-14 bg-amber-100 rounded-2xl flex items-center justify-center text-amber-600">
                                <i data-lucide="shield-check" class="w-7 h-7"></i>
                            </div>
                        <?php elseif ($notification['type'] === 'payment'): ?>
                            <div class="w-14 h-14 bg-purple-100 rounded-2xl flex items-center justify-center text-purple-600">
                                <i data-lucide="credit-card" class="w-7 h-7"></i>
                            </div>
                        <?php else: ?>
                            <div class="w-14 h-14 bg-gray-100 rounded-2xl flex items-center justify-center text-gray-600">
                                <i data-lucide="bell" class="w-7 h-7"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="flex-1">
                        <h1 class="text-xl font-bold text-gray-900 mb-1">
                            <?= htmlspecialchars($notification['title'] ?? 'Notification') ?>
                        </h1>
                        <p class="text-sm text-gray-500">
                            <?= date('F j, Y \a\t g:i a', strtotime($notification['created_at'])) ?>
                        </p>
                    </div>
                    <span class="px-3 py-1 bg-<?= $notification['type'] === 'match' ? 'green' : ($notification['type'] === 'message' ? 'blue' : 'gray') ?>-100 text-<?= $notification['type'] === 'match' ? 'green' : ($notification['type'] === 'message' ? 'blue' : 'gray') ?>-700 text-xs font-semibold rounded-full capitalize">
                        <?= htmlspecialchars($notification['type'] ?? 'info') ?>
                    </span>
                </div>
            </div>
            
            <!-- Body -->
            <div class="p-6">
                <div class="prose prose-gray max-w-none">
                    <p class="text-gray-700 text-base leading-relaxed">
                        <?= nl2br(htmlspecialchars($notification['message'])) ?>
                    </p>
                </div>
                
                <?php if (!empty($notification['action_url']) || !empty($notification['link'])): ?>
                <div class="mt-8 pt-6 border-t border-gray-100">
                    <a href="<?= BASE_PATH . ($notification['action_url'] ?? $notification['link']) ?>" class="inline-flex items-center gap-2 px-6 py-3 bg-blue-600 text-white font-bold rounded-xl hover:bg-blue-700 transition-colors">
                        View Details
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Footer -->
            <div class="p-6 bg-gray-50 border-t border-gray-100">
                <div class="flex items-center justify-between">
                    <button onclick="deleteNotification(<?= $notification['id'] ?>)" class="text-red-600 hover:text-red-700 font-medium text-sm flex items-center gap-2">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                        Delete Notification
                    </button>
                    <a href="<?= BASE_PATH ?>/dashboard/notifications" class="text-gray-500 hover:text-gray-700 font-medium text-sm">
                        Back to All
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
async function deleteNotification(id) {
    if (!confirm('Are you sure you want to delete this notification?')) return;
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/notifications/delete.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ notification_id: id })
        });
        const result = await response.json();
        
        if (result.success) {
            window.location.href = '<?= BASE_PATH ?>/dashboard/notifications';
        } else {
            alert('Failed to delete notification');
        }
    } catch (e) {
        alert('Error deleting notification');
    }
}
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
