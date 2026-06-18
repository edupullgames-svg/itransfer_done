<?php
/**
 * Email Campaign Details View
 * View detailed statistics and recipient information for a campaign
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$campaignId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$campaignId) {
    header('Location: ' . BASE_PATH . '/admin/email-campaigns/index.php');
    exit;
}

// Fetch campaign details
try {
    $stmt = $pdo->prepare("
        SELECT * FROM email_campaigns 
        WHERE id = ?
    ");
    $stmt->execute([$campaignId]);
    $campaign = $stmt->fetch();
    
    if (!$campaign) {
        header('Location: ' . BASE_PATH . '/admin/email-campaigns/index.php');
        exit;
    }
    
    // Fetch recipient statistics
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
            SUM(CASE WHEN opened_at IS NOT NULL THEN 1 ELSE 0 END) as opened,
            SUM(CASE WHEN clicked_at IS NOT NULL THEN 1 ELSE 0 END) as clicked
        FROM email_recipients
        WHERE campaign_id = ?
    ");
    $stmt->execute([$campaignId]);
    $stats = $stmt->fetch();
    
    // Fetch recent recipients
    $stmt = $pdo->prepare("
        SELECT er.*, u.name, u.email
        FROM email_recipients er
        LEFT JOIN users u ON er.user_id = u.id
        WHERE er.campaign_id = ?
        ORDER BY er.created_at DESC
        LIMIT 100
    ");
    $stmt->execute([$campaignId]);
    $recipients = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Campaign fetch error: " . $e->getMessage());
    header('Location: ' . BASE_PATH . '/admin/email-campaigns/index.php');
    exit;
}

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Campaign Details')
       ->setSidebarActive('email-campaigns')
       ->addBreadcrumb('Email Campaigns', BASE_PATH . '/admin/email-campaigns/index.php')
       ->addBreadcrumb($campaign['name']);

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();

$openRate = $stats['sent'] > 0 ? round(($stats['opened'] / $stats['sent']) * 100, 1) : 0;
$clickRate = $stats['opened'] > 0 ? round(($stats['clicked'] / $stats['opened']) * 100, 1) : 0;
?>

<div class="space-y-6">
    <!-- Campaign Header -->
    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
        <div class="flex items-start justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900"><?= htmlspecialchars($campaign['name']) ?></h2>
                <p class="text-gray-600 mt-2"><strong>Subject:</strong> <?= htmlspecialchars($campaign['subject']) ?></p>
                <div class="flex items-center gap-4 mt-4 text-sm text-gray-500">
                    <span class="flex items-center gap-1">
                        <i data-lucide="calendar" class="w-4 h-4"></i>
                        <?= date('M j, Y g:i A', strtotime($campaign['created_at'])) ?>
                    </span>
                    <span class="flex items-center gap-1">
                        <i data-lucide="users" class="w-4 h-4"></i>
                        <?= ucfirst($campaign['target_audience']) ?> Audience
                    </span>
                </div>
            </div>
            <?php
            $statusColors = [
                'draft' => 'bg-gray-100 text-gray-800',
                'sending' => 'bg-yellow-100 text-yellow-800',
                'sent' => 'bg-green-100 text-green-800'
            ];
            $statusClass = $statusColors[$campaign['status']] ?? 'bg-gray-100 text-gray-800';
            ?>
            <span class="px-4 py-2 inline-flex text-sm font-semibold rounded-full <?= $statusClass ?>">
                <?= ucfirst($campaign['status']) ?>
            </span>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
        <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
            <div class="flex items-center justify-between mb-2">
                <span class="text-gray-600 text-sm">Total Recipients</span>
                <i data-lucide="users" class="w-5 h-5 text-gray-400"></i>
            </div>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['total']) ?></p>
        </div>
        
        <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
            <div class="flex items-center justify-between mb-2">
                <span class="text-gray-600 text-sm">Sent</span>
                <i data-lucide="send" class="w-5 h-5 text-green-500"></i>
            </div>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['sent']) ?></p>
        </div>
        
        <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
            <div class="flex items-center justify-between mb-2">
                <span class="text-gray-600 text-sm">Opened</span>
                <i data-lucide="eye" class="w-5 h-5 text-blue-500"></i>
            </div>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['opened']) ?></p>
            <p class="text-xs text-gray-500 mt-1"><?= $openRate ?>% open rate</p>
        </div>
        
        <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
            <div class="flex items-center justify-between mb-2">
                <span class="text-gray-600 text-sm">Clicked</span>
                <i data-lucide="mouse-pointer-click" class="w-5 h-5 text-purple-500"></i>
            </div>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['clicked']) ?></p>
            <p class="text-xs text-gray-500 mt-1"><?= $clickRate ?>% click rate</p>
        </div>
        
        <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
            <div class="flex items-center justify-between mb-2">
                <span class="text-gray-600 text-sm">Failed</span>
                <i data-lucide="x-circle" class="w-5 h-5 text-red-500"></i>
            </div>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['failed']) ?></p>
        </div>
    </div>

    <!-- Campaign Content -->
    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
        <h3 class="text-lg font-bold text-gray-900 mb-4">Email Content</h3>
        <div class="prose max-w-none">
            <?= $campaign['content'] ?>
        </div>
    </div>

    <!-- Recipients Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-bold text-gray-900">Recipients (<?= number_format(count($recipients)) ?>)</h3>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Recipient</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Status</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Sent At</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Opened At</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Clicked At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recipients as $recipient): ?>
                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($recipient['name'] ?? 'N/A') ?></div>
                            <div class="text-xs text-gray-500"><?= htmlspecialchars($recipient['email']) ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <?php
                            $statusColors = [
                                'sent' => 'bg-green-100 text-green-800',
                                'pending' => 'bg-yellow-100 text-yellow-800',
                                'failed' => 'bg-red-100 text-red-800'
                            ];
                            $statusClass = $statusColors[$recipient['status']] ?? 'bg-gray-100 text-gray-800';
                            ?>
                            <span class="px-2.5 py-1 inline-flex text-xs font-semibold rounded-full <?= $statusClass ?>">
                                <?= ucfirst($recipient['status']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-600">
                            <?= $recipient['sent_at'] ? date('M j, g:i A', strtotime($recipient['sent_at'])) : '-' ?>
                        </td>
                        <td class="px-6 py-4 text-gray-600">
                            <?= $recipient['opened_at'] ? date('M j, g:i A', strtotime($recipient['opened_at'])) : '-' ?>
                        </td>
                        <td class="px-6 py-4 text-gray-600">
                            <?= $recipient['clicked_at'] ? date('M j, g:i A', strtotime($recipient['clicked_at'])) : '-' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php $layout->renderFooter(); ?>
