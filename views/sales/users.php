<?php
/**
 * Sales Admin - User Plan Management
 * Allows viewing, upgrading, and downgrading user subscriptions
 */
$pageTitle = 'User Plan Management';
$currentPage = 'users';

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

requireLogin();
requireRole(['admin', 'sales_admin']);

$user = getCurrentUser();

// Get users with their subscription info
try {
    $stmt = $pdo->query("
        SELECT 
            u.id,
            u.name,
            u.email,
            u.phone,
            u.subscription_plan,
            u.subscription_expires_at,
            u.created_at,
            u.profile_picture_url,
            u.gender,
            (SELECT COUNT(*) FROM transfer_requests WHERE user_id = u.id) as request_count,
            (SELECT COUNT(*) FROM messages WHERE sender_id = u.id) as message_count,
            (SELECT COUNT(*) FROM payments WHERE user_id = u.id AND status = 'approved') as payment_count,
            (SELECT SUM(amount) FROM payments WHERE user_id = u.id AND status = 'approved') as total_paid
        FROM users u
        WHERE u.role NOT IN ('admin', 'sales_admin')
        ORDER BY u.created_at DESC
        LIMIT 100
    ");
    $users = $stmt->fetchAll();
} catch (Exception $e) {
    $users = [];
}

// Get plan stats
try {
    $stmt = $pdo->query("SELECT subscription_plan, COUNT(*) as count FROM users WHERE role NOT IN ('admin', 'sales_admin') GROUP BY subscription_plan");
    $planStats = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Exception $e) {
    $planStats = [];
}

require_once __DIR__ . '/partials/header.php';
?>

<div class="min-h-screen bg-gray-50">
    <?php require_once __DIR__ . '/partials/sidebar.php'; ?>
    
    <div class="lg:pl-64">
        <div class="p-6 lg:p-8">
            <!-- Header -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">User Plan Management</h1>
                    <p class="text-gray-500">View and manage user subscriptions</p>
                </div>
                <div class="flex gap-3">
                    <button onclick="exportUsers()" class="px-4 py-2 bg-white border border-gray-200 text-gray-700 font-medium rounded-xl hover:bg-gray-50 flex items-center gap-2">
                        <i data-lucide="download" class="w-4 h-4"></i>
                        Export
                    </button>
                </div>
            </div>
            
            <!-- Plan Stats -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
                <div class="bg-gray-100 rounded-2xl p-5">
                    <p class="text-3xl font-bold text-gray-900"><?= $planStats['free'] ?? 0 ?></p>
                    <p class="text-sm text-gray-500">Free Users</p>
                </div>
                <div class="bg-blue-50 rounded-2xl p-5">
                    <p class="text-3xl font-bold text-blue-600"><?= $planStats['standard'] ?? 0 ?></p>
                    <p class="text-sm text-blue-600">Standard (N$100)</p>
                </div>
                <div class="bg-amber-50 rounded-2xl p-5">
                    <p class="text-3xl font-bold text-amber-600"><?= $planStats['premium'] ?? 0 ?></p>
                    <p class="text-sm text-amber-600">Premium (N$200)</p>
                </div>
                <div class="bg-green-50 rounded-2xl p-5">
                    <p class="text-3xl font-bold text-green-600">N$<?= number_format(array_sum(array_column($users, 'total_paid'))) ?></p>
                    <p class="text-sm text-green-600">Total Revenue</p>
                </div>
            </div>
            
            <!-- Search & Filter -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-6">
                <div class="flex flex-col md:flex-row gap-4">
                    <div class="flex-1">
                        <input type="text" id="searchUsers" placeholder="Search by name or email..." class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <select id="filterPlan" class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500">
                        <option value="">All Plans</option>
                        <option value="free">Free</option>
                        <option value="standard">Standard</option>
                        <option value="premium">Premium</option>
                    </select>
                </div>
            </div>
            
            <!-- Users Table -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-100">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase">User</th>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase">Plan</th>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase">Expires</th>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase">Activity</th>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase">Total Paid</th>
                                <th class="px-6 py-4 text-right text-xs font-bold text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100" id="usersTableBody">
                            <?php foreach ($users as $u): 
                                $avatar = $u['profile_picture_url'] ?: (BASE_PATH . '/assets/images/avatars/' . (strtolower($u['gender'] ?? 'male') === 'female' ? 'female' : 'male') . '.webp');
                                $planClass = match($u['subscription_plan']) {
                                    'premium' => 'bg-amber-100 text-amber-700',
                                    'standard' => 'bg-blue-100 text-blue-700',
                                    default => 'bg-gray-100 text-gray-700'
                                };
                            ?>
                            <tr class="hover:bg-gray-50 user-row" data-name="<?= strtolower($u['name']) ?>" data-email="<?= strtolower($u['email']) ?>" data-plan="<?= $u['subscription_plan'] ?>">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <img src="<?= htmlspecialchars($avatar) ?>" class="w-10 h-10 rounded-full object-cover" onerror="this.src='<?= BASE_PATH ?>/assets/images/avatars/male.webp'">
                                        <div>
                                            <p class="font-medium text-gray-900"><?= htmlspecialchars($u['name']) ?></p>
                                            <p class="text-sm text-gray-500"><?= htmlspecialchars($u['email']) ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-3 py-1 rounded-full text-xs font-bold <?= $planClass ?>"><?= ucfirst($u['subscription_plan'] ?: 'free') ?></span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500">
                                    <?= $u['subscription_expires_at'] ? date('M j, Y', strtotime($u['subscription_expires_at'])) : 'N/A' ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm">
                                        <span class="text-gray-900"><?= $u['request_count'] ?></span> <span class="text-gray-500">requests</span>
                                        <span class="text-gray-300 mx-1">|</span>
                                        <span class="text-gray-900"><?= $u['message_count'] ?></span> <span class="text-gray-500">messages</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 font-medium text-gray-900">
                                    N$<?= number_format($u['total_paid'] ?? 0) ?>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex justify-end gap-2">
                                        <button onclick="openChangePlanModal(<?= $u['id'] ?>, '<?= htmlspecialchars($u['name']) ?>', '<?= $u['subscription_plan'] ?>')" class="px-3 py-1.5 bg-blue-50 text-blue-600 text-xs font-bold rounded-lg hover:bg-blue-100">
                                            Change Plan
                                        </button>
                                        <a href="<?= BASE_PATH ?>/admin/user-detail?id=<?= $u['id'] ?>" class="px-3 py-1.5 bg-gray-100 text-gray-600 text-xs font-bold rounded-lg hover:bg-gray-200">
                                            View
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Change Plan Modal -->
<div id="changePlanModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 hidden">
    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full mx-4 p-6">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-lg font-bold text-gray-900">Change Subscription Plan</h3>
            <button onclick="closeChangePlanModal()" class="text-gray-400 hover:text-gray-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        
        <form id="changePlanForm">
            <input type="hidden" id="changePlanUserId" name="user_id">
            
            <p class="text-gray-600 mb-4">Changing plan for: <strong id="changePlanUserName"></strong></p>
            <p class="text-sm text-gray-500 mb-4">Current plan: <span id="changePlanCurrent" class="font-bold"></span></p>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">New Plan</label>
                <select name="new_plan" id="newPlanSelect" class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500" required>
                    <option value="free">Free (N$0)</option>
                    <option value="standard">Standard (N$100/month)</option>
                    <option value="premium">Premium (N$200/month)</option>
                </select>
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Reason/Notes</label>
                <textarea name="notes" class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500" rows="2" placeholder="Optional notes for this change..."></textarea>
            </div>
            
            <div class="flex items-center gap-2 mb-4">
                <input type="checkbox" id="sendNotification" name="send_notification" checked class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                <label for="sendNotification" class="text-sm text-gray-600">Send email notification to user</label>
            </div>
            
            <div class="flex gap-3">
                <button type="button" onclick="closeChangePlanModal()" class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 font-medium rounded-xl hover:bg-gray-200">Cancel</button>
                <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 text-white font-medium rounded-xl hover:bg-blue-700">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    const BASE_PATH = '<?= BASE_PATH ?>';
    lucide.createIcons();
    
    // Search and filter
    document.getElementById('searchUsers').addEventListener('input', filterUsers);
    document.getElementById('filterPlan').addEventListener('change', filterUsers);
    
    function filterUsers() {
        const search = document.getElementById('searchUsers').value.toLowerCase();
        const plan = document.getElementById('filterPlan').value;
        
        document.querySelectorAll('.user-row').forEach(row => {
            const name = row.dataset.name;
            const email = row.dataset.email;
            const userPlan = row.dataset.plan || 'free';
            
            const matchesSearch = name.includes(search) || email.includes(search);
            const matchesPlan = !plan || userPlan === plan;
            
            row.style.display = (matchesSearch && matchesPlan) ? '' : 'none';
        });
    }
    
    function openChangePlanModal(userId, userName, currentPlan) {
        document.getElementById('changePlanUserId').value = userId;
        document.getElementById('changePlanUserName').textContent = userName;
        document.getElementById('changePlanCurrent').textContent = (currentPlan || 'free').toUpperCase();
        document.getElementById('newPlanSelect').value = currentPlan || 'free';
        document.getElementById('changePlanModal').classList.remove('hidden');
    }
    
    function closeChangePlanModal() {
        document.getElementById('changePlanModal').classList.add('hidden');
    }
    
    document.getElementById('changePlanForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(e.target);
        
        try {
            const response = await fetch(`${BASE_PATH}/api/admin/change-plan.php`, {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                alert('Plan updated successfully!');
                location.reload();
            } else {
                alert(result.message || 'Failed to update plan');
            }
        } catch (error) {
            alert('Network error. Please try again.');
        }
    });
    
    function exportUsers() {
        window.location.href = `${BASE_PATH}/api/admin/export-users.php`;
    }
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
