<?php
/**
 * Admin User Activity Monitor
 * Monitor ALL users' activities across the platform
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';
require_once __DIR__ . '/../../includes/AvatarHelper.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('User Activity Monitor')
       ->setPageDescription('Real-time monitoring of all user activities across the platform')
       ->setSidebarActive('user-activity')
       ->addBreadcrumb('User Activity');

// Pagination
$page = (int)($_GET['page'] ?? 1);
$limit = 50;
$offset = ($page - 1) * $limit;

// Filters
$activityType = $_GET['type'] ?? 'all';
$dateFrom = $_GET['date_from'] ?? date('Y-m-d', strtotime('-7 days'));
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$searchUser = $_GET['search'] ?? '';

// Get platform-wide activities
$activities = [];
$totalActivities = 0;
$activityBreakdown = [];

try {
    // Build comprehensive activity feed from multiple sources
    $allActivities = [];
    
    // Date range filter
    $dateFilter = "DATE(created_at) BETWEEN '$dateFrom' AND '$dateTo'";
    
    // 1. New user registrations
    if ($activityType === 'all' || $activityType === 'registration') {
        $stmt = $pdo->prepare("
            SELECT 
                u.id,
                'registration' as activity_type,
                u.name as user_name,
                u.email as user_email,
                u.profile_picture_url as user_avatar,
                CONCAT('New user registered: ', u.name) as description,
                u.created_at,
                u.approval_status as status,
                NULL as metadata
            FROM users u
            WHERE u.role NOT IN ('admin', 'super_admin', 'account_manager')
            AND $dateFilter
            " . ($searchUser ? "AND (u.name LIKE ? OR u.email LIKE ?)" : "") . "
            ORDER BY u.created_at DESC
            LIMIT 200
        ");
        if ($searchUser) {
            $stmt->execute(["%$searchUser%", "%$searchUser%"]);
        } else {
            $stmt->execute();
        }
        $allActivities = array_merge($allActivities, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }
    
    // 2. Transfer requests created/updated
    if ($activityType === 'all' || $activityType === 'transfer') {
        $stmt = $pdo->prepare("
            SELECT 
                tr.id,
                'transfer' as activity_type,
                u.name as user_name,
                u.email as user_email,
                u.profile_picture_url as user_avatar,
                CONCAT('Transfer request to ', COALESCE(r.name, 'Unknown')) as description,
                tr.created_at,
                tr.status,
                JSON_OBJECT('transfer_id', tr.id, 'region', r.name) as metadata
            FROM transfer_requests tr
            JOIN users u ON tr.user_id = u.id
            LEFT JOIN regions r ON tr.desired_region_id = r.id
            WHERE DATE(tr.created_at) BETWEEN ? AND ?
            " . ($searchUser ? "AND (u.name LIKE ? OR u.email LIKE ?)" : "") . "
            ORDER BY tr.created_at DESC
            LIMIT 200
        ");
        $params = [$dateFrom, $dateTo];
        if ($searchUser) {
            $params[] = "%$searchUser%";
            $params[] = "%$searchUser%";
        }
        $stmt->execute($params);
        $allActivities = array_merge($allActivities, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }
    
    // 3. Messages sent
    if ($activityType === 'all' || $activityType === 'message') {
        $stmt = $pdo->prepare("
            SELECT 
                m.id,
                'message' as activity_type,
                u.name as user_name,
                u.email as user_email,
                u.profile_picture_url as user_avatar,
                CONCAT('Sent message to ', r.name) as description,
                m.created_at,
                'sent' as status,
                JSON_OBJECT('recipient', r.name) as metadata
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            JOIN users r ON m.receiver_id = r.id
            WHERE DATE(m.created_at) BETWEEN ? AND ?
            " . ($searchUser ? "AND (u.name LIKE ? OR u.email LIKE ?)" : "") . "
            ORDER BY m.created_at DESC
            LIMIT 200
        ");
        $params = [$dateFrom, $dateTo];
        if ($searchUser) {
            $params[] = "%$searchUser%";
            $params[] = "%$searchUser%";
        }
        $stmt->execute($params);
        $allActivities = array_merge($allActivities, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }
    
    // 4. Matches created
    if ($activityType === 'all' || $activityType === 'match') {
        $stmt = $pdo->prepare("
            SELECT 
                ms.id,
                'match' as activity_type,
                ua.name as user_name,
                ua.email as user_email,
                ua.profile_picture_url as user_avatar,
                CONCAT('Matched with ', ub.name, ' (', ROUND(ms.total_score), '%)') as description,
                ms.created_at,
                'matched' as status,
                JSON_OBJECT('match_score', ms.total_score, 'partner', ub.name) as metadata
            FROM match_scores ms
            JOIN users ua ON ms.user_a_id = ua.id
            JOIN users ub ON ms.user_b_id = ub.id
            WHERE DATE(ms.created_at) BETWEEN ? AND ?
            " . ($searchUser ? "AND (ua.name LIKE ? OR u.email LIKE ?)" : "") . "
            ORDER BY ms.created_at DESC
            LIMIT 200
        ");
        $params = [$dateFrom, $dateTo];
        if ($searchUser) {
            $params[] = "%$searchUser%";
            $params[] = "%$searchUser%";
        }
        $stmt->execute($params);
        $allActivities = array_merge($allActivities, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }
    
    // 5. Payments
    if ($activityType === 'all' || $activityType === 'payment') {
        $stmt = $pdo->prepare("
            SELECT 
                p.id,
                'payment' as activity_type,
                u.name as user_name,
                u.email as user_email,
                u.profile_picture_url as user_avatar,
                CONCAT('Payment of N\$', FORMAT(p.amount, 2), ' - ', p.description) as description,
                p.created_at,
                p.status,
                JSON_OBJECT('amount', p.amount, 'method', p.payment_method) as metadata
            FROM payments p
            JOIN users u ON p.user_id = u.id
            WHERE DATE(p.created_at) BETWEEN ? AND ?
            " . ($searchUser ? "AND (u.name LIKE ? OR u.email LIKE ?)" : "") . "
            ORDER BY p.created_at DESC
            LIMIT 200
        ");
        $params = [$dateFrom, $dateTo];
        if ($searchUser) {
            $params[] = "%$searchUser%";
            $params[] = "%$searchUser%";
        }
        $stmt->execute($params);
        $allActivities = array_merge($allActivities, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }
    
    // 6. Profile updates (from activity_log if exists)
    if ($activityType === 'all' || $activityType === 'profile') {
        try {
            $tableCheck = $pdo->query("SHOW TABLES LIKE 'activity_log'");
            if ($tableCheck->rowCount() > 0) {
                $stmt = $pdo->prepare("
                    SELECT 
                        al.id,
                        al.activity_type,
                        u.name as user_name,
                        u.email as user_email,
                        u.profile_picture_url as user_avatar,
                        CASE 
                            WHEN al.activity_type = 'profile_update' THEN 'Updated profile'
                            WHEN al.activity_type = 'profile_complete' THEN 'Completed profile'
                            ELSE al.activity_type
                        END as description,
                        al.created_at,
                        'completed' as status,
                        al.activity_data as metadata
                    FROM activity_log al
                    JOIN users u ON al.user_id = u.id
                    WHERE DATE(al.created_at) BETWEEN ? AND ?
                    AND al.activity_type IN ('profile_update', 'profile_complete')
                    " . ($searchUser ? "AND (u.name LIKE ? OR u.email LIKE ?)" : "") . "
                    ORDER BY al.created_at DESC
                    LIMIT 100
                ");
                $params = [$dateFrom, $dateTo];
                if ($searchUser) {
                    $params[] = "%$searchUser%";
                    $params[] = "%$searchUser%";
                }
                $stmt->execute($params);
                $allActivities = array_merge($allActivities, $stmt->fetchAll(PDO::FETCH_ASSOC));
            }
        } catch (Exception $e) {
            // Table doesn't exist
        }
    }
    
    // 7. Logins (from login_logs if exists)
    if ($activityType === 'all' || $activityType === 'login') {
        try {
            $tableCheck = $pdo->query("SHOW TABLES LIKE 'login_logs'");
            if ($tableCheck->rowCount() > 0) {
                $stmt = $pdo->prepare("
                    SELECT 
                        ll.id,
                        'login' as activity_type,
                        u.name as user_name,
                        u.email as user_email,
                        u.profile_picture_url as user_avatar,
                        CONCAT('Logged in from ', COALESCE(ll.ip_address, 'Unknown IP')) as description,
                        ll.created_at,
                        ll.status,
                        JSON_OBJECT('ip', ll.ip_address, 'device', ll.user_agent) as metadata
                    FROM login_logs ll
                    JOIN users u ON ll.user_id = u.id
                    WHERE DATE(ll.created_at) BETWEEN ? AND ?
                    " . ($searchUser ? "AND (u.name LIKE ? OR u.email LIKE ?)" : "") . "
                    ORDER BY ll.created_at DESC
                    LIMIT 200
                ");
                $params = [$dateFrom, $dateTo];
                if ($searchUser) {
                    $params[] = "%$searchUser%";
                    $params[] = "%$searchUser%";
                }
                $stmt->execute($params);
                $allActivities = array_merge($allActivities, $stmt->fetchAll(PDO::FETCH_ASSOC));
            }
        } catch (Exception $e) {
            // Table doesn't exist
        }
    }
    
    // Sort all activities by created_at
    usort($allActivities, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    
    $totalActivities = count($allActivities);
    
    // Paginate
    $activities = array_slice($allActivities, $offset, $limit);
    
    // Get activity breakdown for stats
    $breakdownStmt = $pdo->query("
        SELECT 
            (SELECT COUNT(*) FROM users WHERE DATE(created_at) BETWEEN '$dateFrom' AND '$dateTo' AND role NOT IN ('admin', 'super_admin', 'account_manager')) as registrations,
            (SELECT COUNT(*) FROM transfer_requests WHERE DATE(created_at) BETWEEN '$dateFrom' AND '$dateTo') as transfers,
            (SELECT COUNT(*) FROM messages WHERE DATE(created_at) BETWEEN '$dateFrom' AND '$dateTo') as messages,
            (SELECT COUNT(*) FROM match_scores WHERE DATE(created_at) BETWEEN '$dateFrom' AND '$dateTo') as matches,
            (SELECT COUNT(*) FROM payments WHERE DATE(created_at) BETWEEN '$dateFrom' AND '$dateTo') as payments
    ");
    $activityBreakdown = $breakdownStmt->fetch(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    error_log("User activity error: " . $e->getMessage());
}

$totalPages = ceil($totalActivities / $limit);

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    
    <!-- Activity Stats Cards -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="flex items-center gap-3">
                <div class="p-2 bg-green-100 rounded-lg">
                    <i data-lucide="user-plus" class="w-5 h-5 text-green-600"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-gray-900"><?= number_format($activityBreakdown['registrations'] ?? 0) ?></div>
                    <div class="text-xs text-gray-500">Registrations</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="flex items-center gap-3">
                <div class="p-2 bg-blue-100 rounded-lg">
                    <i data-lucide="repeat" class="w-5 h-5 text-blue-600"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-gray-900"><?= number_format($activityBreakdown['transfers'] ?? 0) ?></div>
                    <div class="text-xs text-gray-500">Transfers</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="flex items-center gap-3">
                <div class="p-2 bg-purple-100 rounded-lg">
                    <i data-lucide="message-circle" class="w-5 h-5 text-purple-600"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-gray-900"><?= number_format($activityBreakdown['messages'] ?? 0) ?></div>
                    <div class="text-xs text-gray-500">Messages</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="flex items-center gap-3">
                <div class="p-2 bg-amber-100 rounded-lg">
                    <i data-lucide="heart-handshake" class="w-5 h-5 text-amber-600"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-gray-900"><?= number_format($activityBreakdown['matches'] ?? 0) ?></div>
                    <div class="text-xs text-gray-500">Matches</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="flex items-center gap-3">
                <div class="p-2 bg-emerald-100 rounded-lg">
                    <i data-lucide="credit-card" class="w-5 h-5 text-emerald-600"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-gray-900"><?= number_format($activityBreakdown['payments'] ?? 0) ?></div>
                    <div class="text-xs text-gray-500">Payments</div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <form method="GET" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Activity Type</label>
                    <select name="type" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="all" <?= $activityType === 'all' ? 'selected' : '' ?>>All Activities</option>
                        <option value="registration" <?= $activityType === 'registration' ? 'selected' : '' ?>>Registrations</option>
                        <option value="transfer" <?= $activityType === 'transfer' ? 'selected' : '' ?>>Transfers</option>
                        <option value="message" <?= $activityType === 'message' ? 'selected' : '' ?>>Messages</option>
                        <option value="match" <?= $activityType === 'match' ? 'selected' : '' ?>>Matches</option>
                        <option value="payment" <?= $activityType === 'payment' ? 'selected' : '' ?>>Payments</option>
                        <option value="login" <?= $activityType === 'login' ? 'selected' : '' ?>>Logins</option>
                        <option value="profile" <?= $activityType === 'profile' ? 'selected' : '' ?>>Profile Updates</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">From Date</label>
                    <input type="date" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">To Date</label>
                    <input type="date" name="date_to" value="<?= htmlspecialchars($dateTo) ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Search User</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($searchUser) ?>" 
                           placeholder="Name or email..."
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                
                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="search" class="w-4 h-4"></i>
                        Filter
                    </button>
                    <a href="?" class="px-4 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors">
                        Reset
                    </a>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Real-time Indicator -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2 text-sm text-gray-600">
            <span class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></span>
            <span>Live monitoring • <?= number_format($totalActivities) ?> activities found</span>
        </div>
        <button onclick="location.reload()" class="text-sm text-blue-600 hover:text-blue-700 font-medium flex items-center gap-1">
            <i data-lucide="refresh-cw" class="w-4 h-4"></i>
            Refresh
        </button>
    </div>
    
    <!-- Activity Feed Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">User</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Activity</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Description</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Status</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Timestamp</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($activities)): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center">
                            <i data-lucide="inbox" class="w-12 h-12 text-gray-400 mx-auto mb-4"></i>
                            <p class="text-gray-500 font-medium">No activities found</p>
                            <p class="text-gray-400 text-sm">Try adjusting your filters</p>
                        </td>
                    </tr>
                    <?php else: foreach ($activities as $activity): 
                        // Activity type colors and icons
                        $typeConfig = [
                            'registration' => ['icon' => 'user-plus', 'bg' => 'bg-green-100', 'text' => 'text-green-700'],
                            'transfer' => ['icon' => 'repeat', 'bg' => 'bg-blue-100', 'text' => 'text-blue-700'],
                            'message' => ['icon' => 'message-circle', 'bg' => 'bg-purple-100', 'text' => 'text-purple-700'],
                            'match' => ['icon' => 'heart-handshake', 'bg' => 'bg-amber-100', 'text' => 'text-amber-700'],
                            'payment' => ['icon' => 'credit-card', 'bg' => 'bg-emerald-100', 'text' => 'text-emerald-700'],
                            'login' => ['icon' => 'log-in', 'bg' => 'bg-gray-100', 'text' => 'text-gray-700'],
                            'profile_update' => ['icon' => 'user-check', 'bg' => 'bg-indigo-100', 'text' => 'text-indigo-700'],
                            'profile_complete' => ['icon' => 'award', 'bg' => 'bg-pink-100', 'text' => 'text-pink-700']
                        ];
                        $type = $activity['activity_type'];
                        $config = $typeConfig[$type] ?? ['icon' => 'activity', 'bg' => 'bg-gray-100', 'text' => 'text-gray-700'];
                        
                        // Status colors
                        $statusColors = [
                            'pending' => 'bg-yellow-100 text-yellow-800',
                            'active' => 'bg-green-100 text-green-800',
                            'approved' => 'bg-green-100 text-green-800',
                            'completed' => 'bg-green-100 text-green-800',
                            'success' => 'bg-green-100 text-green-800',
                            'sent' => 'bg-blue-100 text-blue-800',
                            'matched' => 'bg-amber-100 text-amber-800',
                            'expired' => 'bg-red-100 text-red-800',
                            'rejected' => 'bg-red-100 text-red-800',
                            'failed' => 'bg-red-100 text-red-800'
                        ];
                        $status = strtolower($activity['status'] ?? 'unknown');
                        $statusClass = $statusColors[$status] ?? 'bg-gray-100 text-gray-800';
                    ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <?php if (!empty($activity['user_avatar'])): ?>
                                <img src="<?= htmlspecialchars(AvatarHelper::getUrl($activity['user_avatar'])) ?>" 
                                     alt="" class="w-10 h-10 rounded-full object-cover">
                                <?php else: ?>
                                <div class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center text-white font-bold">
                                    <?= strtoupper(substr($activity['user_name'] ?? '?', 0, 1)) ?>
                                </div>
                                <?php endif; ?>
                                <div>
                                    <div class="font-semibold text-gray-900"><?= htmlspecialchars($activity['user_name'] ?? 'Unknown') ?></div>
                                    <div class="text-xs text-gray-500"><?= htmlspecialchars($activity['user_email'] ?? '') ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold <?= $config['bg'] ?> <?= $config['text'] ?>">
                                <i data-lucide="<?= $config['icon'] ?>" class="w-3 h-3"></i>
                                <?= ucfirst(str_replace('_', ' ', $type)) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-600 max-w-xs truncate">
                            <?= htmlspecialchars($activity['description'] ?? 'N/A') ?>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $statusClass ?>">
                                <?= ucfirst($status) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-500 whitespace-nowrap">
                            <div class="text-sm"><?= date('M j, Y', strtotime($activity['created_at'])) ?></div>
                            <div class="text-xs text-gray-400"><?= date('g:i A', strtotime($activity['created_at'])) ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <a href="<?= BASE_PATH ?>/admin/users/detail.php?id=<?= $activity['id'] ?? '' ?>" 
                                   class="p-2 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                                   title="View User">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-between">
            <div class="text-sm text-gray-600">
                Showing <?= $offset + 1 ?> - <?= min($offset + $limit, $totalActivities) ?> of <?= number_format($totalActivities) ?>
            </div>
            <div class="flex gap-2">
                <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>&type=<?= $activityType ?>&date_from=<?= $dateFrom ?>&date_to=<?= $dateTo ?>&search=<?= urlencode($searchUser) ?>" 
                   class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors flex items-center gap-1">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                    Previous
                </a>
                <?php endif; ?>
                
                <span class="px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold">
                    <?= $page ?>
                </span>
                
                <?php if ($page < $totalPages): ?>
                <a href="?page=<?= $page + 1 ?>&type=<?= $activityType ?>&date_from=<?= $dateFrom ?>&date_to=<?= $dateTo ?>&search=<?= urlencode($searchUser) ?>" 
                   class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors flex items-center gap-1">
                    Next
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Auto-refresh every 60 seconds
setTimeout(() => location.reload(), 60000);
</script>

<?php $layout->renderFooter(); ?>
