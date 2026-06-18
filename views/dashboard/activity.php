<?php
/**
 * Activity Page - Comprehensive Activity Feed
 * Shows all user activities, notifications, and platform interactions
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/DashboardTheme.php';
require_once __DIR__ . '/../../includes/AvatarHelper.php';

if (!Auth::check()) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$user = Auth::user();
$userId = Auth::id();
$userPlan = PlanHelper::getUserPlan($pdo, $userId);
$selectedPlan = PlanHelper::getSelectedPlan($pdo, $userId);
$theme = DashboardTheme::getTheme($selectedPlan);
$isPremium = PlanHelper::isPremium($userPlan);
$isStandard = PlanHelper::isStandardOrHigher($userPlan) && !$isPremium;

// Pagination
$page = (int)($_GET['page'] ?? 1);
$limit = 20;
$offset = ($page - 1) * $limit;

// Filter
$filterType = $_GET['type'] ?? 'all';

// Get all activity types for this user
$activities = [];
$totalActivities = 0;

try {
    // Build activity from multiple sources
    $allActivities = [];
    
    // 1. Notifications
    $notifStmt = $pdo->prepare("
        SELECT 
            n.id,
            'notification' as source,
            n.type as activity_type,
            n.title,
            n.message,
            n.is_read,
            n.created_at,
            n.link,
            NULL as related_user_id,
            NULL as related_user_name,
            NULL as related_avatar
        FROM notifications n
        WHERE n.user_id = ?
        ORDER BY n.created_at DESC
        LIMIT 50
    ");
    $notifStmt->execute([$userId]);
    $notifications = $notifStmt->fetchAll(PDO::FETCH_ASSOC);
    $allActivities = array_merge($allActivities, $notifications);
    
    // 2. Matches received
    $matchStmt = $pdo->prepare("
        SELECT 
            ms.id,
            'match' as source,
            'new_match' as activity_type,
            CONCAT('New match with ', u.name) as title,
            CONCAT('You matched with ', u.name, ' (', ROUND(ms.score), '% compatibility)') as message,
            0 as is_read,
            ms.created_at,
            CONCAT(?, '/dashboard/matches') as link,
            u.id as related_user_id,
            u.name as related_user_name,
            u.profile_picture_url as related_avatar
        FROM match_scores ms
        JOIN users u ON (CASE WHEN ms.user_a_id = ? THEN ms.user_b_id ELSE ms.user_a_id END) = u.id
        WHERE (ms.user_a_id = ? OR ms.user_b_id = ?)
        ORDER BY ms.created_at DESC
        LIMIT 30
    ");
    $matchStmt->execute([BASE_PATH, $userId, $userId, $userId]);
    $matches = $matchStmt->fetchAll(PDO::FETCH_ASSOC);
    $allActivities = array_merge($allActivities, $matches);
    
    // 3. Messages received
    $msgStmt = $pdo->prepare("
        SELECT 
            m.id,
            'message' as source,
            'message_received' as activity_type,
            CONCAT('Message from ', u.name) as title,
            SUBSTRING(m.content, 1, 100) as message,
            m.is_read,
            m.created_at,
            CONCAT(?, '/dashboard/messages?chat=', m.sender_id) as link,
            u.id as related_user_id,
            u.name as related_user_name,
            u.profile_picture_url as related_avatar
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.receiver_id = ?
        ORDER BY m.created_at DESC
        LIMIT 30
    ");
    $msgStmt->execute([BASE_PATH, $userId]);
    $messages = $msgStmt->fetchAll(PDO::FETCH_ASSOC);
    $allActivities = array_merge($allActivities, $messages);
    
    // 4. Transfer request status changes
    $transferStmt = $pdo->prepare("
        SELECT 
            tr.id,
            'transfer' as source,
            CONCAT('transfer_', tr.status) as activity_type,
            CONCAT('Transfer Request #', tr.id, ' ', UPPER(tr.status)) as title,
            CONCAT('Your transfer request to ', r.name, ' is now ', tr.status) as message,
            0 as is_read,
            tr.updated_at as created_at,
            CONCAT(?, '/dashboard/requests') as link,
            NULL as related_user_id,
            NULL as related_user_name,
            NULL as related_avatar
        FROM transfer_requests tr
        LEFT JOIN regions r ON tr.desired_region_id = r.id
        WHERE tr.user_id = ?
        ORDER BY tr.updated_at DESC
        LIMIT 20
    ");
    $transferStmt->execute([BASE_PATH, $userId]);
    $transfers = $transferStmt->fetchAll(PDO::FETCH_ASSOC);
    $allActivities = array_merge($allActivities, $transfers);
    
    // 5. Profile views (if table exists)
    try {
        $viewsStmt = $pdo->prepare("
            SELECT 
                pv.id,
                'profile_view' as source,
                'profile_viewed' as activity_type,
                CONCAT(u.name, ' viewed your profile') as title,
                'Someone checked out your profile' as message,
                0 as is_read,
                pv.viewed_at as created_at,
                CONCAT(?, '/dashboard/profile') as link,
                u.id as related_user_id,
                u.name as related_user_name,
                u.profile_picture_url as related_avatar
            FROM profile_views pv
            JOIN users u ON pv.viewer_id = u.id
            WHERE pv.user_id = ? AND pv.viewer_id != ?
            ORDER BY pv.viewed_at DESC
            LIMIT 20
        ");
        $viewsStmt->execute([BASE_PATH, $userId, $userId]);
        $profileViews = $viewsStmt->fetchAll(PDO::FETCH_ASSOC);
        $allActivities = array_merge($allActivities, $profileViews);
    } catch (Exception $e) {
        // Table might not exist
    }
    
    // Filter by type if specified
    if ($filterType !== 'all') {
        $allActivities = array_filter($allActivities, function($a) use ($filterType) {
            return $a['source'] === $filterType;
        });
    }
    
    // Sort all activities by created_at
    usort($allActivities, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    
    $totalActivities = count($allActivities);
    
    // Paginate
    $activities = array_slice($allActivities, $offset, $limit);
    
} catch (Exception $e) {
    error_log("Error fetching activity: " . $e->getMessage());
}

// Get activity stats
$activityStats = ['total_matches' => 0, 'messages_received' => 0, 'requests_created' => 0, 'profile_views' => 0];
try {
    $statsStmt = $pdo->prepare("
        SELECT 
            (SELECT COUNT(*) FROM match_scores WHERE user_a_id = ? OR user_b_id = ?) as total_matches,
            (SELECT COUNT(*) FROM messages WHERE receiver_id = ?) as messages_received,
            (SELECT COUNT(*) FROM transfer_requests WHERE user_id = ?) as requests_created,
            (SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0) as unread_notifications
    ");
    $statsStmt->execute([$userId, $userId, $userId, $userId, $userId]);
    $activityStats = $statsStmt->fetch(PDO::FETCH_ASSOC) ?: $activityStats;
} catch (Exception $e) {
    // Use defaults
}

$totalPages = ceil($totalActivities / $limit);

$pageTitle = 'Activity - iTransfer Namibia';
require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen <?= $theme['bg'] ?> pb-24">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        
        <!-- Page Header -->
        <div class="<?= $theme['card'] ?> rounded-2xl shadow-lg border p-6 mb-6">
            <div class="flex items-center justify-between flex-wrap gap-4">
                <div class="flex items-center gap-4">
                    <div class="p-3 <?= $isPremium ? 'bg-gradient-to-br from-amber-400 to-orange-500' : ($isStandard ? 'bg-gradient-to-br from-blue-500 to-indigo-500' : 'bg-slate-800') ?> rounded-xl shadow-lg">
                        <i data-lucide="activity" class="w-6 h-6 text-white"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold <?= $theme['text'] ?>">Activity Feed</h1>
                        <p class="<?= $theme['textMuted'] ?>">All your recent activities and notifications</p>
                    </div>
                </div>
                
                <!-- Mark all as read -->
                <button onclick="markAllRead()" class="px-4 py-2 <?= $isPremium ? 'bg-slate-700 hover:bg-slate-600' : 'bg-gray-200 hover:bg-gray-300' ?> <?= $theme['text'] ?> text-sm font-semibold rounded-lg transition-colors flex items-center gap-2">
                    <i data-lucide="check-check" class="w-4 h-4"></i>
                    Mark all read
                </button>
            </div>
        </div>
        
        <!-- Activity Stats -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="<?= $theme['card'] ?> border rounded-xl p-4 text-center">
                <div class="p-2 <?= $isPremium ? 'bg-amber-500/10' : 'bg-blue-500/10' ?> rounded-lg w-fit mx-auto mb-2">
                    <i data-lucide="zap" class="w-5 h-5 <?= $isPremium ? 'text-amber-400' : 'text-blue-600' ?>"></i>
                </div>
                <div class="text-2xl font-bold <?= $theme['text'] ?>"><?= number_format($activityStats['total_matches'] ?? 0) ?></div>
                <div class="text-xs <?= $theme['textMuted'] ?>">Total Matches</div>
            </div>
            
            <div class="<?= $theme['card'] ?> border rounded-xl p-4 text-center">
                <div class="p-2 <?= $isPremium ? 'bg-purple-500/10' : 'bg-indigo-500/10' ?> rounded-lg w-fit mx-auto mb-2">
                    <i data-lucide="message-circle" class="w-5 h-5 <?= $isPremium ? 'text-purple-400' : 'text-indigo-600' ?>"></i>
                </div>
                <div class="text-2xl font-bold <?= $theme['text'] ?>"><?= number_format($activityStats['messages_received'] ?? 0) ?></div>
                <div class="text-xs <?= $theme['textMuted'] ?>">Messages</div>
            </div>
            
            <div class="<?= $theme['card'] ?> border rounded-xl p-4 text-center">
                <div class="p-2 <?= $isPremium ? 'bg-green-500/10' : 'bg-emerald-500/10' ?> rounded-lg w-fit mx-auto mb-2">
                    <i data-lucide="file-plus" class="w-5 h-5 <?= $isPremium ? 'text-green-400' : 'text-emerald-600' ?>"></i>
                </div>
                <div class="text-2xl font-bold <?= $theme['text'] ?>"><?= number_format($activityStats['requests_created'] ?? 0) ?></div>
                <div class="text-xs <?= $theme['textMuted'] ?>">Requests</div>
            </div>
            
            <div class="<?= $theme['card'] ?> border rounded-xl p-4 text-center">
                <div class="p-2 <?= $isPremium ? 'bg-rose-500/10' : 'bg-pink-500/10' ?> rounded-lg w-fit mx-auto mb-2">
                    <i data-lucide="bell" class="w-5 h-5 <?= $isPremium ? 'text-rose-400' : 'text-pink-600' ?>"></i>
                </div>
                <div class="text-2xl font-bold <?= $theme['text'] ?>"><?= number_format($activityStats['unread_notifications'] ?? 0) ?></div>
                <div class="text-xs <?= $theme['textMuted'] ?>">Unread</div>
            </div>
        </div>
        
        <!-- Filter Tabs -->
        <div class="<?= $theme['card'] ?> border rounded-xl p-2 mb-6">
            <div class="flex flex-wrap gap-2">
                <?php
                $filters = [
                    'all' => ['label' => 'All Activity', 'icon' => 'list'],
                    'notification' => ['label' => 'Notifications', 'icon' => 'bell'],
                    'match' => ['label' => 'Matches', 'icon' => 'zap'],
                    'message' => ['label' => 'Messages', 'icon' => 'message-circle'],
                    'transfer' => ['label' => 'Transfers', 'icon' => 'repeat'],
                    'profile_view' => ['label' => 'Profile Views', 'icon' => 'eye']
                ];
                foreach ($filters as $key => $filter):
                    $isActive = $filterType === $key;
                ?>
                <a href="?type=<?= $key ?>" class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all <?= $isActive 
                    ? ($isPremium ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white' : 'bg-gradient-to-r from-blue-500 to-indigo-500 text-white') 
                    : ($isPremium ? 'text-slate-400 hover:bg-slate-700' : 'text-gray-600 hover:bg-gray-100') ?>">
                    <i data-lucide="<?= $filter['icon'] ?>" class="w-4 h-4"></i>
                    <span class="hidden sm:inline"><?= $filter['label'] ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Activity Feed -->
        <div class="<?= $theme['card'] ?> border rounded-xl overflow-hidden">
            <?php if (empty($activities)): ?>
            <!-- Empty state -->
            <div class="text-center py-16 px-6">
                <div class="w-20 h-20 <?= $isPremium ? 'bg-slate-700' : 'bg-gray-100' ?> rounded-full mx-auto mb-4 flex items-center justify-center">
                    <i data-lucide="inbox" class="w-10 h-10 <?= $isPremium ? 'text-slate-500' : 'text-gray-400' ?>"></i>
                </div>
                <h3 class="text-lg font-bold <?= $theme['text'] ?> mb-2">No Activity Yet</h3>
                <p class="<?= $theme['textMuted'] ?> max-w-sm mx-auto mb-6">
                    <?= $filterType !== 'all' ? 'No ' . strtolower($filters[$filterType]['label']) . ' to show.' : 'Your activity feed is empty. Start by creating a transfer request!' ?>
                </p>
                <div class="flex flex-col sm:flex-row gap-3 justify-center">
                    <a href="<?= BASE_PATH ?>/dashboard/create-request" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 <?= $isPremium ? 'bg-gradient-to-r from-amber-500 to-orange-500' : 'bg-gradient-to-r from-blue-500 to-indigo-500' ?> text-white font-bold rounded-xl hover:opacity-90 transition-opacity">
                        <i data-lucide="plus-circle" class="w-4 h-4"></i>
                        Create Request
                    </a>
                    <a href="<?= BASE_PATH ?>/dashboard/browse" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 <?= $isPremium ? 'bg-slate-700 hover:bg-slate-600' : 'bg-gray-200 hover:bg-gray-300' ?> <?= $theme['text'] ?> font-bold rounded-xl transition-colors">
                        <i data-lucide="search" class="w-4 h-4"></i>
                        Browse Transfers
                    </a>
                </div>
            </div>
            <?php else: ?>
            <div class="divide-y <?= $isPremium ? 'divide-slate-700' : 'divide-gray-100' ?>">
                <?php foreach ($activities as $activity): 
                    // Determine icon and colors based on activity type
                    $iconMap = [
                        'notification' => 'bell',
                        'new_match' => 'zap',
                        'match' => 'zap',
                        'message_received' => 'message-circle',
                        'message' => 'message-circle',
                        'transfer_active' => 'check-circle',
                        'transfer_pending' => 'clock',
                        'transfer_expired' => 'x-circle',
                        'profile_viewed' => 'eye',
                        'profile_view' => 'eye',
                        'system' => 'info'
                    ];
                    
                    $colorMap = [
                        'notification' => $isPremium ? 'from-blue-500 to-cyan-500' : 'from-blue-500 to-indigo-500',
                        'match' => $isPremium ? 'from-amber-400 to-orange-500' : 'from-yellow-400 to-orange-500',
                        'new_match' => $isPremium ? 'from-amber-400 to-orange-500' : 'from-yellow-400 to-orange-500',
                        'message' => $isPremium ? 'from-purple-500 to-pink-500' : 'from-purple-500 to-indigo-500',
                        'message_received' => $isPremium ? 'from-purple-500 to-pink-500' : 'from-purple-500 to-indigo-500',
                        'transfer' => 'from-green-500 to-emerald-500',
                        'profile_view' => 'from-rose-500 to-pink-500',
                        'profile_viewed' => 'from-rose-500 to-pink-500'
                    ];
                    
                    $source = $activity['source'] ?? 'notification';
                    $activityType = $activity['activity_type'] ?? 'system';
                    $icon = $iconMap[$activityType] ?? $iconMap[$source] ?? 'activity';
                    $gradient = $colorMap[$activityType] ?? $colorMap[$source] ?? 'from-gray-500 to-slate-500';
                    $isUnread = !($activity['is_read'] ?? true);
                    
                    // Time ago
                    $createdAt = strtotime($activity['created_at']);
                    $now = time();
                    $diff = $now - $createdAt;
                    if ($diff < 60) {
                        $timeAgo = 'Just now';
                    } elseif ($diff < 3600) {
                        $timeAgo = floor($diff / 60) . 'm ago';
                    } elseif ($diff < 86400) {
                        $timeAgo = floor($diff / 3600) . 'h ago';
                    } elseif ($diff < 604800) {
                        $timeAgo = floor($diff / 86400) . 'd ago';
                    } else {
                        $timeAgo = date('M j', $createdAt);
                    }
                ?>
                <a href="<?= htmlspecialchars($activity['link'] ?? '#') ?>" class="flex items-start gap-4 p-4 <?= $isPremium ? 'hover:bg-slate-800/50' : 'hover:bg-gray-50' ?> transition-colors <?= $isUnread ? ($isPremium ? 'bg-slate-800/30' : 'bg-blue-50/50') : '' ?>">
                    <!-- Avatar or Icon -->
                    <div class="relative shrink-0">
                        <?php if (!empty($activity['related_avatar'])): ?>
                        <img src="<?= htmlspecialchars(AvatarHelper::getUrl($activity['related_avatar'])) ?>" 
                             alt="<?= htmlspecialchars($activity['related_user_name'] ?? '') ?>" 
                             class="w-12 h-12 rounded-full object-cover border-2 <?= $isPremium ? 'border-slate-600' : 'border-white' ?> shadow">
                        <?php else: ?>
                        <div class="w-12 h-12 rounded-full bg-gradient-to-br <?= $gradient ?> flex items-center justify-center shadow">
                            <i data-lucide="<?= $icon ?>" class="w-5 h-5 text-white"></i>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($isUnread): ?>
                        <span class="absolute -top-1 -right-1 w-3 h-3 <?= $isPremium ? 'bg-amber-500' : 'bg-blue-500' ?> rounded-full border-2 <?= $isPremium ? 'border-slate-900' : 'border-white' ?>"></span>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Content -->
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold <?= $theme['text'] ?> text-sm leading-tight mb-1">
                            <?= htmlspecialchars($activity['title'] ?? 'Activity') ?>
                        </p>
                        <?php if (!empty($activity['message'])): ?>
                        <p class="text-sm <?= $theme['textMuted'] ?> line-clamp-2 mb-2">
                            <?= htmlspecialchars($activity['message']) ?>
                        </p>
                        <?php endif; ?>
                        <div class="flex items-center gap-3 text-xs <?= $theme['textMuted'] ?>">
                            <span class="flex items-center gap-1">
                                <i data-lucide="clock" class="w-3 h-3"></i>
                                <?= $timeAgo ?>
                            </span>
                            <span class="px-2 py-0.5 rounded-full <?= $isPremium ? 'bg-slate-700' : 'bg-gray-100' ?> capitalize">
                                <?= str_replace('_', ' ', $source) ?>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Arrow -->
                    <div class="shrink-0 self-center">
                        <i data-lucide="chevron-right" class="w-5 h-5 <?= $theme['textMuted'] ?>"></i>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="p-4 border-t <?= $isPremium ? 'border-slate-700' : 'border-gray-100' ?>">
                <div class="flex items-center justify-between">
                    <p class="text-sm <?= $theme['textMuted'] ?>">
                        Page <?= $page ?> of <?= $totalPages ?> (<?= number_format($totalActivities) ?> items)
                    </p>
                    <div class="flex gap-2">
                        <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>&type=<?= $filterType ?>" class="px-4 py-2 <?= $isPremium ? 'bg-slate-700 hover:bg-slate-600' : 'bg-gray-200 hover:bg-gray-300' ?> <?= $theme['text'] ?> text-sm font-medium rounded-lg transition-colors">
                            Previous
                        </a>
                        <?php endif; ?>
                        
                        <?php if ($page < $totalPages): ?>
                        <a href="?page=<?= $page + 1 ?>&type=<?= $filterType ?>" class="px-4 py-2 <?= $isPremium ? 'bg-gradient-to-r from-amber-500 to-orange-500' : 'bg-gradient-to-r from-blue-500 to-indigo-500' ?> text-white text-sm font-medium rounded-lg transition-colors">
                            Next
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
        
    </div>
</div>

<?php require_once __DIR__ . '/../partials/mobile-nav.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof lucide !== 'undefined') lucide.createIcons();
});

function markAllRead() {
    fetch('<?= BASE_PATH ?>/api/notifications/mark-all-read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
        }
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            // Remove unread indicators
            document.querySelectorAll('[class*="bg-blue-50"], [class*="bg-slate-800/30"]').forEach(el => {
                el.classList.remove('bg-blue-50/50', 'bg-slate-800/30');
            });
            document.querySelectorAll('.absolute.-top-1.-right-1').forEach(el => el.remove());
            
            // Update unread count
            const unreadCount = document.querySelector('[data-stat="unread"]');
            if (unreadCount) unreadCount.textContent = '0';
        }
    })
    .catch(err => console.error('Error marking all read:', err));
}
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
