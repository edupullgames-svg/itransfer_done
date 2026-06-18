<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$userId = (int)($_GET['id'] ?? 0);

if ($userId === 0) {
    redirect('/admin/users/index.php');
}

$user = null;
try {
    $stmt = $pdo->prepare("
        SELECT 
            u.*,
            p.current_school_id,
            p.subjects_taught,
            p.grades_taught,
            p.bio,
            p.employment_status,
            s.name as school_name,
            s.type as school_type,
            c.name as circuit_name,
            r.name as region_name
        FROM users u
        LEFT JOIN profiles p ON u.id = p.user_id
        LEFT JOIN schools s ON p.current_school_id = s.id
        LEFT JOIN circuits c ON s.circuit_id = c.id
        LEFT JOIN regions r ON c.region_id = r.id
        WHERE u.id = ?
    ");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
} catch (Exception $e) {
    error_log("User detail error: " . $e->getMessage());
    redirect('/admin/users/index.php');
}

if (!$user) {
    redirect('/admin/users/index.php');
}

$subjectsNames = [];
if (!empty($user['subjects_taught'])) {
    try {
        $subjectIds = explode(',', $user['subjects_taught']);
        $placeholders = str_repeat('?,', count($subjectIds) - 1) . '?';
        $stmt = $pdo->prepare("SELECT name FROM subjects WHERE id IN ($placeholders)");
        $stmt->execute($subjectIds);
        $subjectsNames = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        error_log("Subjects fetch error: " . $e->getMessage());
    }
}

// Get user activity
$transfers = [];
try {
    $stmt = $pdo->prepare("
        SELECT 
            tr.id, 
            tr.status, 
            tr.created_at,
            tr.notes,
            GROUP_CONCAT(DISTINCT s.name SEPARATOR ', ') as desired_schools
        FROM transfer_requests tr
        LEFT JOIN transfer_request_destinations trd ON tr.id = trd.request_id
        LEFT JOIN schools s ON trd.school_id = s.id
        WHERE tr.user_id = ? 
        GROUP BY tr.id
        ORDER BY tr.created_at DESC 
        LIMIT 10
    ");
    $stmt->execute([$userId]);
    $transfers = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("User transfers error: " . $e->getMessage());
}

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle($user['name'])
       ->setPageDescription('View and manage user details')
       ->setSidebarActive('users')
       ->addBreadcrumb('Users', BASE_PATH . '/admin/users.php')
       ->addBreadcrumb(htmlspecialchars($user['name']));

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- User Profile Card -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Info -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center gap-6 mb-6 pb-6 border-b border-gray-200">
                <div class="w-24 h-24 bg-gradient-to-br from-blue-500 to-purple-600 rounded-full flex items-center justify-center text-white font-bold text-2xl shadow-lg">
                    <?= strtoupper(substr($user['name'], 0, 1)) ?>
                </div>
                <div class="flex-1">
                    <h1 class="text-3xl font-bold text-gray-900"><?= htmlspecialchars($user['name']) ?></h1>
                    <p class="text-gray-600 mt-1"><?= htmlspecialchars($user['email']) ?></p>
                    <p class="text-gray-600"><?= htmlspecialchars($user['phone']) ?></p>
                    <div class="flex gap-3 mt-4">
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                            <?= ucfirst(str_replace('_', ' ', $user['role'])) ?>
                        </span>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                            <?= ucfirst($user['status']) ?>
                        </span>
                        <?php if (!empty($user['approval_status'])): ?>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">
                            <?= ucfirst($user['approval_status']) ?>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="flex flex-col gap-2">
                    <a href="<?= BASE_PATH ?>/admin/users/edit.php?id=<?= $user['id'] ?>" class="px-4 py-2 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-2">
                        <i data-lucide="edit-2" class="w-4 h-4"></i> Edit
                    </a>
                    <button onclick="resetPassword(<?= $user['id'] ?>)" class="px-4 py-2 bg-orange-600 text-white font-semibold rounded-lg hover:bg-orange-700 transition-colors flex items-center gap-2">
                        <i data-lucide="key" class="w-4 h-4"></i> Reset Pass
                    </button>
                </div>
            </div>

            <!-- Added Teacher Profile Section -->
            <?php if ($user['role'] !== 'admin'): ?>
            <div class="mb-6 pb-6 border-b border-gray-200">
                <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <i data-lucide="graduation-cap" class="w-5 h-5 text-blue-600"></i>
                    Teacher Profile Information
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Current School -->
                    <div class="bg-gradient-to-br from-blue-50 to-indigo-50 rounded-lg p-4 border border-blue-100">
                        <p class="text-sm text-blue-700 font-semibold mb-2 flex items-center gap-2">
                            <i data-lucide="school" class="w-4 h-4"></i>
                            Current School
                        </p>
                        <?php if (!empty($user['school_name'])): ?>
                            <p class="text-gray-900 font-bold text-lg"><?= htmlspecialchars($user['school_name']) ?></p>
                            <p class="text-sm text-gray-600 mt-1"><?= htmlspecialchars($user['school_type']) ?></p>
                            <p class="text-sm text-gray-500 mt-1">
                                <i data-lucide="map-pin" class="w-3 h-3 inline"></i>
                                <?= htmlspecialchars($user['circuit_name']) ?>, <?= htmlspecialchars($user['region_name']) ?>
                            </p>
                        <?php else: ?>
                            <p class="text-gray-500 italic">Not assigned</p>
                        <?php endif; ?>
                    </div>

                    <!-- Subjects Taught -->
                    <div class="bg-gradient-to-br from-green-50 to-emerald-50 rounded-lg p-4 border border-green-100">
                        <p class="text-sm text-green-700 font-semibold mb-2 flex items-center gap-2">
                            <i data-lucide="book-open" class="w-4 h-4"></i>
                            Subjects Taught
                        </p>
                        <?php if (!empty($subjectsNames)): ?>
                            <div class="flex flex-wrap gap-2 mt-2">
                                <?php foreach ($subjectsNames as $subject): ?>
                                    <span class="px-3 py-1 bg-green-600 text-white text-xs font-semibold rounded-full">
                                        <?= htmlspecialchars($subject) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-gray-500 italic">No subjects specified</p>
                        <?php endif; ?>
                    </div>

                    <!-- Grades Taught -->
                    <div class="bg-gradient-to-br from-purple-50 to-pink-50 rounded-lg p-4 border border-purple-100">
                        <p class="text-sm text-purple-700 font-semibold mb-2 flex items-center gap-2">
                            <i data-lucide="users" class="w-4 h-4"></i>
                            Grades Taught
                        </p>
                        <?php if (!empty($user['grades_taught'])): ?>
                            <p class="text-gray-900 font-bold text-lg">Grade <?= htmlspecialchars($user['grades_taught']) ?></p>
                        <?php else: ?>
                            <p class="text-gray-500 italic">No grades specified</p>
                        <?php endif; ?>
                    </div>

                    <!-- Employment Status -->
                    <div class="bg-gradient-to-br from-orange-50 to-amber-50 rounded-lg p-4 border border-orange-100">
                        <p class="text-sm text-orange-700 font-semibold mb-2 flex items-center gap-2">
                            <i data-lucide="briefcase" class="w-4 h-4"></i>
                            Employment Status
                        </p>
                        <?php if (!empty($user['employment_status'])): ?>
                            <span class="px-3 py-1 bg-orange-600 text-white text-sm font-semibold rounded-full inline-block">
                                <?= ucfirst(str_replace('_', ' ', htmlspecialchars($user['employment_status']))) ?>
                            </span>
                        <?php else: ?>
                            <p class="text-gray-500 italic">Not specified</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Bio Section -->
                <?php if (!empty($user['bio'])): ?>
                <div class="mt-4 bg-gray-50 rounded-lg p-4 border border-gray-200">
                    <p class="text-sm text-gray-700 font-semibold mb-2 flex items-center gap-2">
                        <i data-lucide="file-text" class="w-4 h-4"></i>
                        Biography
                    </p>
                    <p class="text-gray-700 leading-relaxed"><?= nl2br(htmlspecialchars($user['bio'])) ?></p>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Account Details -->
            <div class="space-y-4">
                <h2 class="text-lg font-bold text-gray-900">Account Information</h2>
                <div class="grid grid-cols-2 gap-6">
                    <div>
                        <p class="text-sm text-gray-600 font-semibold mb-1">Registration Date</p>
                        <p class="text-gray-900"><?= date('F j, Y g:i A', strtotime($user['created_at'])) ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600 font-semibold mb-1">Last Login</p>
                        <p class="text-gray-900"><?= $user['last_login'] ? date('F j, Y g:i A', strtotime($user['last_login'])) : 'Never' ?></p>
                    </div>
                    <?php if (!empty($user['selected_package'])): ?>
                    <div>
                        <p class="text-sm text-gray-600 font-semibold mb-1">Subscription Plan</p>
                        <p class="text-gray-900"><?= ucfirst($user['selected_package']) ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($user['approval_status'])): ?>
                    <div>
                        <p class="text-sm text-gray-600 font-semibold mb-1">Approval Status</p>
                        <p class="text-gray-900"><?= ucfirst($user['approval_status']) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 h-fit">
            <h2 class="text-lg font-bold text-gray-900 mb-4">Quick Actions</h2>
            <div class="space-y-2">
                <button onclick="approveUser(<?= $user['id'] ?>)" class="w-full px-4 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition-colors flex items-center justify-center gap-2">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                    Approve User
                </button>
                <button onclick="rejectUser(<?= $user['id'] ?>)" class="w-full px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center gap-2">
                    <i data-lucide="x-circle" class="w-4 h-4"></i>
                    Reject User
                </button>
                <button onclick="banUser(<?= $user['id'] ?>)" class="w-full px-4 py-2 bg-orange-600 text-white font-semibold rounded-lg hover:bg-orange-700 transition-colors flex items-center justify-center gap-2">
                    <i data-lucide="user-x" class="w-4 h-4"></i>
                    Ban User
                </button>
                <a href="<?= BASE_PATH ?>/admin/transfers/create.php?user_id=<?= $user['id'] ?>" class="block w-full px-4 py-2 bg-purple-600 text-white font-semibold rounded-lg hover:bg-purple-700 transition-colors text-center flex items-center justify-center gap-2">
                    <i data-lucide="plus-circle" class="w-4 h-4"></i>
                    Create Transfer
                </a>
                <a href="<?= BASE_PATH ?>/admin/users/index.php" class="block w-full px-4 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors text-center flex items-center justify-center gap-2">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    Back to List
                </a>
            </div>
        </div>
    </div>

    <!-- Enhanced Transfer Requests Section -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                <i data-lucide="repeat" class="w-5 h-5 text-blue-600"></i>
                Transfer Requests History
            </h2>
            <span class="px-3 py-1 bg-blue-100 text-blue-800 text-sm font-semibold rounded-full">
                <?= count($transfers) ?> Total
            </span>
        </div>
        <?php if (empty($transfers)): ?>
        <div class="text-center py-12 bg-gray-50 rounded-lg">
            <i data-lucide="inbox" class="w-16 h-16 text-gray-400 mx-auto mb-3"></i>
            <p class="text-gray-500 font-medium">No transfer requests found</p>
            <p class="text-gray-400 text-sm mt-1">This user has not submitted any transfer requests yet</p>
        </div>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b-2 border-gray-200">
                    <tr>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Transfer ID</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Status</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Desired Schools</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Date</th>
                        <th class="text-right py-3 px-4 font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transfers as $transfer): ?>
                    <tr class="border-b border-gray-100 hover:bg-blue-50 transition-colors">
                        <td class="py-3 px-4 font-mono font-semibold text-blue-600">#<?= $transfer['id'] ?></td>
                        <td class="py-3 px-4">
                            <?php
                            $statusColors = [
                                'active' => 'bg-blue-100 text-blue-800',
                                'matched' => 'bg-green-100 text-green-800',
                                'completed' => 'bg-purple-100 text-purple-800',
                                'cancelled' => 'bg-red-100 text-red-800'
                            ];
                            $colorClass = $statusColors[$transfer['status']] ?? 'bg-gray-100 text-gray-800';
                            ?>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $colorClass ?>">
                                <?= ucfirst($transfer['status']) ?>
                            </span>
                        </td>
                        <td class="py-3 px-4 text-gray-700">
                            <?= !empty($transfer['desired_schools']) ? htmlspecialchars($transfer['desired_schools']) : '<span class="text-gray-400 italic">Not specified</span>' ?>
                        </td>
                        <td class="py-3 px-4 text-gray-600"><?= date('M j, Y', strtotime($transfer['created_at'])) ?></td>
                        <td class="py-3 px-4 text-right">
                            <a href="<?= BASE_PATH ?>/admin/transfers/detail.php?id=<?= $transfer['id'] ?>" class="text-blue-600 hover:text-blue-700 font-semibold inline-flex items-center gap-1">
                                View Details
                                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>

    function approveUser(userId) {
        if (confirm('Approve this user?')) {
            fetch(`<?= BASE_PATH ?>/api/admin/users/approve.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: userId })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) setTimeout(() => location.reload(), 1500);
            })
            .catch(e => showError('Error approving user'));
        }
    }

    function rejectUser(userId) {
        const reason = prompt('Reason for rejection:');
        if (reason !== null) {
            fetch(`<?= BASE_PATH ?>/api/admin/users/reject.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: userId, reason })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) setTimeout(() => location.reload(), 1500);
            })
            .catch(e => showError('Error rejecting user'));
        }
    }

    function banUser(userId) {
        if (confirm('Ban this user?')) {
            fetch(`<?= BASE_PATH ?>/api/admin/users/ban.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: userId })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) setTimeout(() => location.reload(), 1500);
            })
            .catch(e => showError('Error banning user'));
        }
    }

    function resetPassword(userId) {
        if (confirm('Send password reset email?')) {
            fetch(`<?= BASE_PATH ?>/api/admin/users/reset-password.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: userId })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
            })
            .catch(e => showError('Error sending reset email'));
        }
    }
</script>

<?php $layout->renderFooter(); ?>
