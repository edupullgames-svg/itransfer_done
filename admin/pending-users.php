<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';

// Ensure admin access
$auth = new Auth($pdo);
if (!$auth->check() || $auth->user()['role'] !== 'admin') {
    header('Location: ' . BASE_PATH . '/admin/login');
    exit;
}

$user = $auth->user();
$pageTitle = 'Pending User Approvals';

// Get pending users
try {
    $stmt = $pdo->prepare("
        SELECT 
            id, 
            name, 
            email, 
            phone, 
            role, 
            selected_package, 
            current_school, 
            desired_schools, 
            subjects_grades,
            created_at 
        FROM users 
        WHERE approval_status = 'pending' 
        ORDER BY created_at DESC
    ");
    $stmt->execute();
    $pendingUsers = $stmt->fetchAll();
} catch (PDOException $e) {
    $pendingUsers = [];
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - iTransfer Admin</title>
    <link rel="icon" type="image/svg+xml" href="<?= BASE_PATH ?>/public/favicon.svg">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen">
        <!-- Header -->
        <header class="bg-white border-b border-gray-200 sticky top-0 z-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center h-16">
                    <div class="flex items-center gap-4">
                        <a href="<?= BASE_PATH ?>/admin/dashboard.php" class="text-gray-600 hover:text-gray-900">
                            <i data-lucide="arrow-left" class="w-5 h-5"></i>
                        </a>
                        <h1 class="text-xl font-bold text-gray-900">Pending User Approvals</h1>
                    </div>
                    <div class="flex items-center gap-4">
                        <span class="px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-sm font-medium">
                            <?= count($pendingUsers) ?> Pending
                        </span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <?php if (isset($error)): ?>
                <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg mb-6">
                    <strong>Error:</strong> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if (empty($pendingUsers)): ?>
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-12 text-center">
                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i data-lucide="check-circle" class="w-8 h-8 text-gray-400"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">No Pending Approvals</h3>
                    <p class="text-gray-600">All user registrations have been reviewed.</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($pendingUsers as $pendingUser): ?>
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
                            <div class="flex items-start justify-between gap-6">
                                <div class="flex-1">
                                    <div class="flex items-start gap-4">
                                        <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold text-lg">
                                            <?= strtoupper(substr($pendingUser['name'], 0, 1)) ?>
                                        </div>
                                        <div class="flex-1">
                                            <h3 class="text-lg font-bold text-gray-900"><?= htmlspecialchars($pendingUser['name']) ?></h3>
                                            <div class="flex items-center gap-4 mt-1 text-sm text-gray-600">
                                                <span class="flex items-center gap-1">
                                                    <i data-lucide="mail" class="w-4 h-4"></i>
                                                    <?= htmlspecialchars($pendingUser['email']) ?>
                                                </span>
                                                <span class="flex items-center gap-1">
                                                    <i data-lucide="phone" class="w-4 h-4"></i>
                                                    <?= htmlspecialchars($pendingUser['phone']) ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-4 grid grid-cols-2 md:grid-cols-4 gap-4">
                                        <div>
                                            <span class="text-xs text-gray-500 block mb-1">Role</span>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                <?= ucfirst($pendingUser['role']) ?>
                                            </span>
                                        </div>
                                        <div>
                                            <span class="text-xs text-gray-500 block mb-1">Package</span>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                                <?= ucfirst($pendingUser['selected_package']) ?>
                                            </span>
                                        </div>
                                        <div>
                                            <span class="text-xs text-gray-500 block mb-1">Current School</span>
                                            <span class="text-sm font-medium text-gray-900">
                                                <?= htmlspecialchars($pendingUser['current_school'] ?? 'Not specified') ?>
                                            </span>
                                        </div>
                                        <div>
                                            <span class="text-xs text-gray-500 block mb-1">Registered</span>
                                            <span class="text-sm text-gray-900">
                                                <?= date('M j, Y', strtotime($pendingUser['created_at'])) ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex flex-col gap-2">
                                    <button 
                                        onclick="approveUser(<?= $pendingUser['id'] ?>)"
                                        class="flex items-center gap-2 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors font-medium"
                                    >
                                        <i data-lucide="check" class="w-4 h-4"></i>
                                        Approve
                                    </button>
                                    <button 
                                        onclick="rejectUser(<?= $pendingUser['id'] ?>)"
                                        class="flex items-center gap-2 px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors font-medium"
                                    >
                                        <i data-lucide="x" class="w-4 h-4"></i>
                                        Reject
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
        lucide.createIcons();

        async function approveUser(userId) {
            if (!confirm('Are you sure you want to approve this user? They will receive an approval email and can login immediately.')) {
                return;
            }

            try {
                const response = await fetch('<?= BASE_PATH ?>/api/admin/approve_user.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ user_id: userId })
                });

                const result = await response.json();
                
                if (result.success) {
                    alert('User approved successfully! Approval email sent.');
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                alert('Failed to approve user: ' + error.message);
            }
        }

        async function rejectUser(userId) {
            const reason = prompt('Enter rejection reason (optional):');
            if (reason === null) return; // User cancelled

            try {
                const response = await fetch('<?= BASE_PATH ?>/api/admin/approve_user.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        user_id: userId, 
                        action: 'reject',
                        reason: reason || 'Your registration did not meet our requirements.'
                    })
                });

                const result = await response.json();
                
                if (result.success) {
                    alert('User rejected successfully! Rejection email sent.');
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                alert('Failed to reject user: ' + error.message);
            }
        }
    </script>
</body>
</html>
