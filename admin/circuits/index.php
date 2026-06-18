<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Circuit Management')
       ->setPageDescription('Manage educational circuits within regions')
       ->setSidebarActive('circuits')
       ->addBreadcrumb('Circuits');

// Filters
$regionFilter = $_GET['region'] ?? '';
$search = $_GET['search'] ?? '';

// Pagination
$page = (int)($_GET['page'] ?? 1);
$limit = 50;
$offset = ($page - 1) * $limit;

// Get regions for filter
$regions = [];
try {
    $stmt = $pdo->query("SELECT id, name FROM regions ORDER BY name ASC");
    $regions = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Regions list error: " . $e->getMessage());
}

// Build WHERE clause
$whereConditions = [];
$params = [];

if (!empty($regionFilter)) {
    $whereConditions[] = "c.region_id = ?";
    $params[] = $regionFilter;
}

if (!empty($search)) {
    $whereConditions[] = "c.name LIKE ?";
    $params[] = "%{$search}%";
}

$whereSQL = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Get total count
$countStmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM circuits c $whereSQL");
$countStmt->execute($params);
$totalCircuits = $countStmt->fetch()['cnt'] ?? 0;
$totalPages = ceil($totalCircuits / $limit);

// Get circuits
$circuits = [];
try {
    $stmt = $pdo->prepare("
        SELECT c.*, r.name as region_name,
               COUNT(DISTINCT s.id) as school_count
        FROM circuits c
        LEFT JOIN regions r ON c.region_id = r.id
        LEFT JOIN schools s ON c.id = s.circuit_id
        $whereSQL
        GROUP BY c.id
        ORDER BY r.name ASC, c.name ASC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute(array_merge($params, [$limit, $offset]));
    $circuits = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Circuits list error: " . $e->getMessage());
}

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Filter Section -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <form method="GET" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Search Circuit</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                           placeholder="Circuit name..." 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Region</label>
                    <select name="region" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="">All Regions</option>
                        <?php foreach ($regions as $r): ?>
                        <option value="<?= $r['id'] ?>" <?= $regionFilter == $r['id'] ? 'selected' : '' ?>><?= htmlspecialchars($r['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="search" class="w-4 h-4"></i> Filter
                    </button>
                    <a href="<?= BASE_PATH ?>/admin/circuits/index.php" class="px-4 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors">
                        Reset
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Add Circuit Form -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-bold text-gray-900 mb-4">Add New Circuit</h3>
        <form id="add-circuit-form" class="flex gap-4">
            <select name="region_id" required class="w-48 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                <option value="">Select Region</option>
                <?php foreach ($regions as $r): ?>
                <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="name" placeholder="Circuit name..." required
                   class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
            <button type="submit" class="px-6 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                <i data-lucide="plus" class="w-4 h-4"></i> Add Circuit
            </button>
        </form>
    </div>

    <!-- Circuits Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-bold text-gray-900">Circuits</h2>
            <p class="text-sm text-gray-500 mt-1">Showing <?= count($circuits) ?> of <?= number_format($totalCircuits) ?> circuits</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">ID</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Circuit Name</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Region</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Schools</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Source</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Created</th>
                        <th class="px-6 py-4 text-right font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($circuits)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center">
                            <i data-lucide="git-branch" class="w-12 h-12 text-gray-400 mx-auto mb-4"></i>
                            <p class="text-gray-500 font-medium">No circuits found</p>
                        </td>
                    </tr>
                    <?php else: foreach ($circuits as $circuit): ?>
                    <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors" id="circuit-row-<?= $circuit['id'] ?>">
                        <td class="px-6 py-4 font-mono text-gray-600"><?= $circuit['id'] ?></td>
                        <td class="px-6 py-4">
                            <span class="font-semibold text-gray-900" id="circuit-name-<?= $circuit['id'] ?>"><?= htmlspecialchars($circuit['name']) ?></span>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                <?= htmlspecialchars($circuit['region_name']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <a href="<?= BASE_PATH ?>/admin/schools/index.php?circuit=<?= $circuit['id'] ?>" class="text-blue-600 hover:underline font-semibold">
                                <?= number_format($circuit['school_count']) ?>
                            </a>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $circuit['is_user_added'] ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800' ?>">
                                <?= $circuit['is_user_added'] ? 'User Added' : 'System' ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-600"><?= date('M j, Y', strtotime($circuit['created_at'])) ?></td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <button onclick="editCircuit(<?= $circuit['id'] ?>, '<?= htmlspecialchars($circuit['name'], ENT_QUOTES) ?>')" 
                                        class="px-3 py-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Edit">
                                    <i data-lucide="edit-2" class="w-4 h-4"></i>
                                </button>
                                <button onclick="deleteCircuit(<?= $circuit['id'] ?>)" 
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

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-between">
            <div class="text-sm text-gray-600">Page <?= $page ?> of <?= $totalPages ?></div>
            <div class="flex gap-2">
                <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>&region=<?= $regionFilter ?>&search=<?= urlencode($search) ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">Previous</a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= min($totalPages, 5); $i++): ?>
                <a href="?page=<?= $i ?>&region=<?= $regionFilter ?>&search=<?= urlencode($search) ?>" class="px-4 py-2 rounded-lg transition-colors <?= $page === $i ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
                    <?= $i ?>
                </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                <a href="?page=<?= $page + 1 ?>&region=<?= $regionFilter ?>&search=<?= urlencode($search) ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">Next</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
    document.getElementById('add-circuit-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const regionId = this.region_id.value;
        const name = this.name.value.trim();
        if (!regionId || !name) return;

        fetch(`<?= BASE_PATH ?>/api/admin/circuits/create.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ region_id: regionId, name })
        })
        .then(r => r.json())
        .then(d => {
            showToast(d.message, d.success ? 'success' : 'error');
            if (d.success) setTimeout(() => location.reload(), 1500);
        })
        .catch(e => showError('Error creating circuit'));
    });

    function editCircuit(circuitId, currentName) {
        const newName = prompt('Enter new circuit name:', currentName);
        if (newName && newName !== currentName) {
            fetch(`<?= BASE_PATH ?>/api/admin/circuits/update.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ circuit_id: circuitId, name: newName })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) {
                    document.getElementById('circuit-name-' + circuitId).textContent = newName;
                }
            })
            .catch(e => showError('Error updating circuit'));
        }
    }

    function deleteCircuit(circuitId) {
        if (confirm('Delete this circuit? All associated schools will also be deleted. This action cannot be undone.')) {
            fetch(`<?= BASE_PATH ?>/api/admin/circuits/delete.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ circuit_id: circuitId })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) {
                    document.getElementById('circuit-row-' + circuitId).remove();
                }
            })
            .catch(e => showError('Error deleting circuit'));
        }
    }
</script>

<?php $layout->renderFooter(); ?>
