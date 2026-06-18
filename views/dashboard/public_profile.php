<?php 
require_once __DIR__ . '/../../config.php';
requireLogin();

$viewerId = Auth::id();
$profileId = $_GET['user_id'] ?? $_GET['id'] ?? null;

if (!$profileId) {
    redirect('/dashboard/browse');
}

// Fetch profile data
$stmt = $pdo->prepare("
    SELECT 
        u.id, u.name, u.role, u.created_at, u.profile_visibility,
        p.bio, p.employment_status, p.subjects_taught, p.grades_taught,
        s.name as school_name,
        r.name as region_name
    FROM users u
    LEFT JOIN profiles p ON u.id = p.user_id
    LEFT JOIN schools s ON p.current_school_id = s.id
    LEFT JOIN circuits c ON s.circuit_id = c.id
    LEFT JOIN regions r ON c.region_id = r.id
    WHERE u.id = ?
");
$stmt->execute([$profileId]);
$user = $stmt->fetch();

if (!$user) {
    die('User not found');
}

// Check visibility
if ($user['profile_visibility'] === 'private' && $viewerId !== $user['id']) {
    die('This profile is private.');
}

// Fetch active transfer requests
$stmt = $pdo->prepare("
    SELECT tr.*, r.name as current_region_name
    FROM transfer_requests tr
    LEFT JOIN regions r ON tr.current_region_id = r.id
    WHERE tr.user_id = ? AND tr.status = 'active'
    ORDER BY tr.created_at DESC
");
$stmt->execute([$profileId]);
$requests = $stmt->fetchAll();

require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen bg-gray-50 pt-8 pb-12">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Profile Header -->
        <div class="bg-white rounded-3xl shadow-xl overflow-hidden mb-8">
            <div class="h-32 bg-gradient-to-r from-blue-600 to-purple-600"></div>
            <div class="px-8 pb-8">
                <div class="relative flex justify-between items-end -mt-12 mb-6">
                    <div class="flex items-end gap-6">
                        <div class="h-32 w-32 rounded-2xl bg-white p-1 shadow-lg">
                            <div class="h-full w-full rounded-xl bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center text-white font-bold text-4xl">
                                <?= strtoupper(substr($user['name'], 0, 1)) ?>
                            </div>
                        </div>
                        <div class="mb-2">
                            <h1 class="text-3xl font-bold text-gray-900"><?= htmlspecialchars($user['name']) ?></h1>
                            <div class="flex items-center gap-3 text-gray-600 mt-1">
                                <span class="capitalize font-medium"><?= htmlspecialchars($user['role']) ?></span>
                                <span>•</span>
                                <span><?= htmlspecialchars($user['school_name'] ?? 'No School Listed') ?></span>
                            </div>
                        </div>
                    </div>
                    <?php if ($viewerId !== $user['id']): ?>
                        <a href="<?= BASE_PATH ?>/dashboard/chat?user_id=<?= $user['id'] ?>" class="px-6 py-3 bg-blue-600 text-white font-bold rounded-xl hover:bg-blue-700 transition shadow-lg flex items-center gap-2">
                            <i data-lucide="message-circle" class="w-5 h-5"></i>
                            Message
                        </a>
                    <?php endif; ?>
                </div>

                <div class="grid md:grid-cols-3 gap-8">
                    <div class="md:col-span-2 space-y-8">
                        <!-- About Section -->
                        <div>
                            <h3 class="text-lg font-bold text-gray-900 mb-3">About</h3>
                            <p class="text-gray-600 leading-relaxed">
                                <?= nl2br(htmlspecialchars($user['bio'] ?? 'No bio added yet.')) ?>
                            </p>
                        </div>

                        <!-- Active Requests -->
                        <div>
                            <h3 class="text-lg font-bold text-gray-900 mb-4">Active Transfer Requests</h3>
                            <?php if (empty($requests)): ?>
                                <p class="text-gray-500 italic">No active requests.</p>
                            <?php else: ?>
                                <div class="space-y-4">
                                    <?php foreach ($requests as $req): ?>
                                        <div class="bg-gray-50 rounded-xl p-4 border border-gray-200 hover:border-blue-300 transition cursor-pointer" onclick="window.location.href='<?= BASE_PATH ?>/dashboard/request-detail?id=<?= $req['id'] ?>'">
                                            <div class="flex justify-between items-start">
                                                <div>
                                                    <div class="flex items-center gap-2 mb-2">
                                                        <span class="px-2 py-1 bg-blue-100 text-blue-700 text-xs font-bold rounded-md">
                                                            <?= htmlspecialchars($req['current_region_name']) ?>
                                                        </span>
                                                        <i data-lucide="arrow-right" class="w-4 h-4 text-gray-400"></i>
                                                        <span class="px-2 py-1 bg-green-100 text-green-700 text-xs font-bold rounded-md">
                                                            <?= htmlspecialchars($req['preferred_regions']) ?>
                                                        </span>
                                                    </div>
                                                    <p class="text-sm text-gray-600 line-clamp-2"><?= htmlspecialchars($req['additional_info']) ?></p>
                                                </div>
                                                <i data-lucide="chevron-right" class="w-5 h-5 text-gray-400"></i>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Sidebar Info -->
                    <div class="space-y-6">
                        <div class="bg-gray-50 rounded-xl p-6 border border-gray-200">
                            <h4 class="font-bold text-gray-900 mb-4">Details</h4>
                            <div class="space-y-4">
                                <div>
                                    <p class="text-xs text-gray-500 uppercase font-bold">Region</p>
                                    <p class="text-gray-900"><?= htmlspecialchars($user['region_name'] ?? 'Not specified') ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 uppercase font-bold">Employment Status</p>
                                    <p class="text-gray-900 capitalize"><?= htmlspecialchars($user['employment_status'] ?? 'Not specified') ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 uppercase font-bold">Member Since</p>
                                    <p class="text-gray-900"><?= date('F Y', strtotime($user['created_at'])) ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
