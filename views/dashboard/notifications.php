<?php 
/**
 * Notifications Page - Fully Functional
 * Complete rewrite with view detail links and better UI
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

requireLogin();
$user_id = Auth::id();

// Fetch notifications with pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

try {
    // Get total count
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ?");
    $countStmt->execute([$user_id]);
    $totalCount = $countStmt->fetchColumn();
    $totalPages = ceil($totalCount / $limit);
    
    // Get notifications
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->bindValue(1, $user_id, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->bindValue(3, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get unread count
    $unreadStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $unreadStmt->execute([$user_id]);
    $unreadCount = $unreadStmt->fetchColumn();
    
} catch (PDOException $e) {
    $notifications = [];
    $totalCount = 0;
    $totalPages = 0;
    $unreadCount = 0;
}

require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen bg-gray-50 pt-8 pb-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Added back to dashboard button -->
        <div class="mb-6">
            <a href="<?= BASE_PATH ?>/dashboard" class="inline-flex items-center gap-2 text-blue-600 hover:text-blue-800 font-medium transition-colors">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Back to Dashboard
            </a>
        </div>
        
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Notifications</h1>
                <p class="text-gray-600 mt-1">
                    <?php if ($unreadCount > 0): ?>
                        You have <span class="font-semibold text-blue-600"><?= $unreadCount ?></span> unread notification<?= $unreadCount > 1 ? 's' : '' ?>
                    <?php else: ?>
                        All caught up! No unread notifications.
                    <?php endif; ?>
                </p>
            </div>
            <div class="flex gap-3">
                <!-- Added Settings button -->
                <a href="<?= BASE_PATH ?>/dashboard/notification-settings" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-800 font-medium border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors flex items-center gap-2">
                    <i data-lucide="settings" class="w-4 h-4"></i>
                    Settings
                </a>
                <?php if (!empty($notifications)): ?>
                    <button onclick="markAllRead()" class="px-4 py-2 text-sm text-blue-600 hover:text-blue-800 font-medium border border-blue-200 rounded-lg hover:bg-blue-50 transition-colors">
                        Mark all as read
                    </button>
                    <button onclick="clearAllRead()" class="px-4 py-2 text-sm text-gray-500 hover:text-gray-700 font-medium border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                        Clear read
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Filter Tabs -->
        <div class="flex gap-2 mb-6 overflow-x-auto pb-2">
            <button onclick="filterNotifications('all')" class="notification-filter active px-4 py-2 text-sm font-semibold rounded-lg bg-gray-900 text-white">
                All (<?= $totalCount ?>)
            </button>
            <button onclick="filterNotifications('unread')" class="notification-filter px-4 py-2 text-sm font-semibold rounded-lg bg-white text-gray-600 border border-gray-200 hover:bg-gray-50">
                Unread (<?= $unreadCount ?>)
            </button>
            <button onclick="filterNotifications('match')" class="notification-filter px-4 py-2 text-sm font-semibold rounded-lg bg-white text-gray-600 border border-gray-200 hover:bg-gray-50">
                Matches
            </button>
            <button onclick="filterNotifications('message')" class="notification-filter px-4 py-2 text-sm font-semibold rounded-lg bg-white text-gray-600 border border-gray-200 hover:bg-gray-50">
                Messages
            </button>
            <button onclick="filterNotifications('system')" class="notification-filter px-4 py-2 text-sm font-semibold rounded-lg bg-white text-gray-600 border border-gray-200 hover:bg-gray-50">
                System
            </button>
        </div>

        <!-- Notifications List -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
            <?php if (empty($notifications)): ?>
                <div class="p-12 text-center">
                    <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i data-lucide="bell-off" class="w-10 h-10 text-gray-400"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">No notifications yet</h3>
                    <p class="text-gray-500 max-w-sm mx-auto">We'll notify you when there are updates to your transfer requests, matches, and messages.</p>
                </div>
            <?php else: ?>
                <div class="divide-y divide-gray-100" id="notifications-list">
                    <?php foreach ($notifications as $notification): ?>
                        <div class="notification-item p-5 hover:bg-gray-50 transition-colors cursor-pointer <?= !$notification['is_read'] ? 'bg-blue-50/40' : '' ?>" 
                             data-type="<?= htmlspecialchars($notification['type'] ?? 'system') ?>"
                             data-read="<?= $notification['is_read'] ? 'true' : 'false' ?>"
                             onclick="viewNotification(<?= $notification['id'] ?>)">
                            <div class="flex gap-4">
                                <div class="flex-shrink-0 mt-1">
                                    <?php if ($notification['type'] === 'match'): ?>
                                        <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center text-green-600">
                                            <i data-lucide="check-circle-2" class="w-6 h-6"></i>
                                        </div>
                                    <?php elseif ($notification['type'] === 'message'): ?>
                                        <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center text-blue-600">
                                            <i data-lucide="message-circle" class="w-6 h-6"></i>
                                        </div>
                                    <?php elseif ($notification['type'] === 'escrow'): ?>
                                        <div class="w-12 h-12 bg-amber-100 rounded-xl flex items-center justify-center text-amber-600">
                                            <i data-lucide="shield-check" class="w-6 h-6"></i>
                                        </div>
                                    <?php elseif ($notification['type'] === 'payment'): ?>
                                        <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center text-purple-600">
                                            <i data-lucide="credit-card" class="w-6 h-6"></i>
                                        </div>
                                    <?php else: ?>
                                        <div class="w-12 h-12 bg-gray-100 rounded-xl flex items-center justify-center text-gray-600">
                                            <i data-lucide="bell" class="w-6 h-6"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex justify-between items-start gap-4">
                                        <div>
                                            <h4 class="text-sm font-bold text-gray-900 <?= !$notification['is_read'] ? 'text-blue-900' : '' ?>">
                                                <?= htmlspecialchars($notification['title'] ?? 'Notification') ?>
                                            </h4>
                                            <p class="text-sm text-gray-600 mt-1 line-clamp-2 <?= !$notification['is_read'] ? 'font-medium' : '' ?>">
                                                <?= htmlspecialchars($notification['message']) ?>
                                            </p>
                                        </div>
                                        <div class="flex items-center gap-3 flex-shrink-0">
                                            <?php if (!$notification['is_read']): ?>
                                                <span class="w-2.5 h-2.5 bg-blue-500 rounded-full"></span>
                                            <?php endif; ?>
                                            <span class="text-xs text-gray-400 whitespace-nowrap">
                                                <?= date('M j, g:i a', strtotime($notification['created_at'])) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-4 mt-3">
                                        <span class="text-xs px-2 py-1 rounded-full capitalize <?= $notification['type'] === 'match' ? 'bg-green-100 text-green-700' : ($notification['type'] === 'message' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600') ?>">
                                            <?= htmlspecialchars($notification['type'] ?? 'info') ?>
                                        </span>
                                        <?php if (isset($notification['link']) && $notification['link']): ?>
                                            <a href="<?= BASE_PATH . $notification['link'] ?>" class="text-xs text-blue-600 font-medium hover:underline flex items-center gap-1" onclick="event.stopPropagation();">
                                                View Details <i data-lucide="arrow-right" class="w-3 h-3"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="p-4 bg-gray-50 border-t border-gray-200 flex items-center justify-between">
                    <p class="text-sm text-gray-500">
                        Showing <?= $offset + 1 ?> to <?= min($offset + $limit, $totalCount) ?> of <?= $totalCount ?> notifications
                    </p>
                    <div class="flex gap-2">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1 ?>" class="px-3 py-1 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Previous</a>
                        <?php endif; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?= $page + 1 ?>" class="px-3 py-1 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Next</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Added mobile navigation -->
<?php require_once __DIR__ . '/../partials/mobile-nav.php'; ?>

<script>
function viewNotification(id) {
    window.location.href = '<?= BASE_PATH ?>/dashboard/notification-detail?id=' + id;
}

async function markAllRead() {
    try {
        const res = await fetch('<?= BASE_PATH ?>/api/notifications/mark-as-read.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({})
        });
        const data = await res.json();
        if (data.success) {
            window.location.reload();
        }
    } catch (e) {
        console.error(e);
    }
}

async function clearAllRead() {
    if (!confirm('This will delete all read notifications. Continue?')) return;
    
    try {
        const res = await fetch('<?= BASE_PATH ?>/api/notifications/clear-read.php', {
            method: 'POST'
        });
        const data = await res.json();
        if (data.success) {
            window.location.reload();
        }
    } catch (e) {
        console.error(e);
    }
}

function filterNotifications(type) {
    // Update active button
    document.querySelectorAll('.notification-filter').forEach(btn => {
        btn.classList.remove('active', 'bg-gray-900', 'text-white');
        btn.classList.add('bg-white', 'text-gray-600', 'border', 'border-gray-200');
    });
    event.target.classList.add('active', 'bg-gray-900', 'text-white');
    event.target.classList.remove('bg-white', 'text-gray-600', 'border', 'border-gray-200');
    
    // Filter items
    document.querySelectorAll('.notification-item').forEach(item => {
        if (type === 'all') {
            item.style.display = '';
        } else if (type === 'unread') {
            item.style.display = item.dataset.read === 'false' ? '' : 'none';
        } else {
            item.style.display = item.dataset.type === type ? '' : 'none';
        }
    });
}
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
