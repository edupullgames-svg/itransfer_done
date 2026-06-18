<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Region Management')
       ->setPageDescription('Manage Namibian regions for transfer matching')
       ->setSidebarActive('regions')
       ->addBreadcrumb('Regions');

// Get regions with stats
$regions = [];
try {
    $stmt = $pdo->query("
        SELECT r.*, 
               COUNT(DISTINCT c.id) as circuit_count,
               COUNT(DISTINCT s.id) as school_count,
               COUNT(DISTINCT u.id) as user_count
        FROM regions r
        LEFT JOIN circuits c ON r.id = c.region_id
        LEFT JOIN schools s ON c.id = s.circuit_id
        LEFT JOIN users u ON u.current_region = r.name
        GROUP BY r.id
        ORDER BY r.name ASC
    ");
    $regions = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Regions list error: " . $e->getMessage());
}

// Stats
$stats = ['total_regions' => count($regions), 'total_circuits' => 0, 'total_schools' => 0];
try {
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM circuits");
    $stats['total_circuits'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM schools");
    $stats['total_schools'] = $stmt->fetch()['cnt'] ?? 0;
} catch (Exception $e) {
    error_log("Region stats error: " . $e->getMessage());
}

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Stats Overview -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="map" class="w-6 h-6 text-blue-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Total Regions</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['total_regions']) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="git-branch" class="w-6 h-6 text-green-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Total Circuits</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['total_circuits']) ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                    <i data-lucide="school" class="w-6 h-6 text-purple-600"></i>
                </div>
            </div>
            <p class="text-sm text-gray-600 font-medium mb-1">Total Schools</p>
            <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['total_schools']) ?></p>
        </div>
    </div>

    <!-- Add Region Form -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-bold text-gray-900 mb-4">Add New Region</h3>
        <form id="add-region-form" class="flex gap-4">
            <input type="text" name="name" placeholder="Region name..." required
                   class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
            <button type="submit" class="px-6 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                <i data-lucide="plus" class="w-4 h-4"></i> Add Region
            </button>
        </form>
    </div>

    <!-- Regions Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-bold text-gray-900">Regions</h2>
            <p class="text-sm text-gray-500 mt-1"><?= count($regions) ?> regions configured</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">ID</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Region Name</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Circuits</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Schools</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Users</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Created</th>
                        <th class="px-6 py-4 text-right font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($regions)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center">
                            <i data-lucide="map" class="w-12 h-12 text-gray-400 mx-auto mb-4"></i>
                            <p class="text-gray-500 font-medium">No regions configured</p>
                        </td>
                    </tr>
                    <?php else: foreach ($regions as $region): ?>
                    <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors" id="region-row-<?= $region['id'] ?>">
                        <td class="px-6 py-4 font-mono text-gray-600"><?= $region['id'] ?></td>
                        <td class="px-6 py-4">
                            <span class="font-semibold text-gray-900" id="region-name-<?= $region['id'] ?>"><?= htmlspecialchars($region['name']) ?></span>
                        </td>
                        <td class="px-6 py-4">
                            <a href="<?= BASE_PATH ?>/admin/circuits/index.php?region=<?= $region['id'] ?>" class="text-blue-600 hover:underline font-semibold">
                                <?= number_format($region['circuit_count']) ?>
                            </a>
                        </td>
                        <td class="px-6 py-4 text-gray-600"><?= number_format($region['school_count']) ?></td>
                        <td class="px-6 py-4 text-gray-600"><?= number_format($region['user_count']) ?></td>
                        <td class="px-6 py-4 text-gray-600"><?= date('M j, Y', strtotime($region['created_at'])) ?></td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <button onclick="editRegion(<?= $region['id'] ?>, '<?= htmlspecialchars($region['name'], ENT_QUOTES) ?>')" 
                                        class="px-3 py-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Edit">
                                    <i data-lucide="edit-2" class="w-4 h-4"></i>
                                </button>
                                <button onclick="deleteRegion(<?= $region['id'] ?>)" 
                                        class="px-3 py-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Delete">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    document.getElementById('add-region-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const name = this.name.value.trim();
        if (!name) return;

        fetch(`<?= BASE_PATH ?>/api/admin/regions/create.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ name })
        })
        .then(r => r.json())
        .then(d => {
            showToast(d.message, d.success ? 'success' : 'error');
            if (d.success) setTimeout(() => location.reload(), 1500);
        })
        .catch(e => showError('Error creating region'));
    });

    function editRegion(regionId, currentName) {
        const newName = prompt('Enter new region name:', currentName);
        if (newName && newName !== currentName) {
            fetch(`<?= BASE_PATH ?>/api/admin/regions/update.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ region_id: regionId, name: newName })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) {
                    document.getElementById('region-name-' + regionId).textContent = newName;
                }
            })
            .catch(e => showError('Error updating region'));
        }
    }

    function deleteRegion(regionId) {
        if (confirm('Delete this region? All associated circuits and schools will also be deleted. This action cannot be undone.')) {
            fetch(`<?= BASE_PATH ?>/api/admin/regions/delete.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ region_id: regionId })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) {
                    document.getElementById('region-row-' + regionId).remove();
                }
            })
            .catch(e => showError('Error deleting region'));
        }
    }
</script>

<?php $layout->renderFooter(); ?>
