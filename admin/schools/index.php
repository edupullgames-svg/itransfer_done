<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('School Management')
       ->setPageDescription('Manage schools within circuits')
       ->setSidebarActive('schools')
       ->addBreadcrumb('Schools');

// Filters
$circuitFilter = $_GET['circuit'] ?? '';
$regionFilter = $_GET['region'] ?? '';
$typeFilter = $_GET['type'] ?? '';
$search = $_GET['search'] ?? '';

// Pagination
$page = (int)($_GET['page'] ?? 1);
$limit = 50;
$offset = ($page - 1) * $limit;

// Get regions and circuits for filter
$regions = [];
$circuits = [];
try {
    $stmt = $pdo->query("SELECT id, name FROM regions ORDER BY name ASC");
    $regions = $stmt->fetchAll();
    
    $circuitQuery = "SELECT c.id, c.name, r.name as region_name FROM circuits c LEFT JOIN regions r ON c.region_id = r.id";
    if (!empty($regionFilter)) {
        $circuitQuery .= " WHERE c.region_id = " . intval($regionFilter);
    }
    $circuitQuery .= " ORDER BY r.name ASC, c.name ASC";
    $stmt = $pdo->query($circuitQuery);
    $circuits = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Filter data error: " . $e->getMessage());
}

// Build WHERE clause
$whereConditions = [];
$params = [];

if (!empty($circuitFilter)) {
    $whereConditions[] = "s.circuit_id = ?";
    $params[] = $circuitFilter;
} elseif (!empty($regionFilter)) {
    $whereConditions[] = "c.region_id = ?";
    $params[] = $regionFilter;
}

if (!empty($typeFilter)) {
    $whereConditions[] = "s.type = ?";
    $params[] = $typeFilter;
}

if (!empty($search)) {
    $whereConditions[] = "s.name LIKE ?";
    $params[] = "%{$search}%";
}

$whereSQL = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Get total count
$countStmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM schools s LEFT JOIN circuits c ON s.circuit_id = c.id $whereSQL");
$countStmt->execute($params);
$totalSchools = $countStmt->fetch()['cnt'] ?? 0;
$totalPages = ceil($totalSchools / $limit);

// Get schools
$schools = [];
try {
    $stmt = $pdo->prepare("
        SELECT s.*, c.name as circuit_name, r.name as region_name
        FROM schools s
        LEFT JOIN circuits c ON s.circuit_id = c.id
        LEFT JOIN regions r ON c.region_id = r.id
        $whereSQL
        ORDER BY r.name ASC, c.name ASC, s.name ASC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute(array_merge($params, [$limit, $offset]));
    $schools = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Schools list error: " . $e->getMessage());
}

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Filter Section -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <form method="GET" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-6 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Search School</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                           placeholder="School name..." 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Region</label>
                    <select name="region" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent" onchange="this.form.submit()">
                        <option value="">All Regions</option>
                        <?php foreach ($regions as $r): ?>
                        <option value="<?= $r['id'] ?>" <?= $regionFilter == $r['id'] ? 'selected' : '' ?>><?= htmlspecialchars($r['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Circuit</label>
                    <select name="circuit" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="">All Circuits</option>
                        <?php foreach ($circuits as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $circuitFilter == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['region_name']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Type</label>
                    <select name="type" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="">All Types</option>
                        <option value="Primary" <?= $typeFilter === 'Primary' ? 'selected' : '' ?>>Primary</option>
                        <option value="Junior Secondary" <?= $typeFilter === 'Junior Secondary' ? 'selected' : '' ?>>Junior Secondary</option>
                        <option value="Senior Secondary" <?= $typeFilter === 'Senior Secondary' ? 'selected' : '' ?>>Senior Secondary</option>
                        <option value="Combined" <?= $typeFilter === 'Combined' ? 'selected' : '' ?>>Combined</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="search" class="w-4 h-4"></i> Filter
                    </button>
                    <a href="<?= BASE_PATH ?>/admin/schools/index.php" class="px-4 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors">
                        Reset
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Add School Form -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-bold text-gray-900 mb-4">Add New School</h3>
        <form id="add-school-form" class="flex flex-wrap gap-4">
            <select name="circuit_id" required class="w-64 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                <option value="">Select Circuit</option>
                <?php foreach ($circuits as $c): ?>
                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['region_name']) ?>)</option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="name" placeholder="School name..." required
                   class="flex-1 min-w-64 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
            <select name="type" required class="w-48 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                <option value="">School Type</option>
                <option value="Primary">Primary</option>
                <option value="Junior Secondary">Junior Secondary</option>
                <option value="Senior Secondary">Senior Secondary</option>
                <option value="Combined">Combined</option>
            </select>
            <button type="submit" class="px-6 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                <i data-lucide="plus" class="w-4 h-4"></i> Add School
            </button>
        </form>
    </div>

    <!-- Schools Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-bold text-gray-900">Schools</h2>
            <p class="text-sm text-gray-500 mt-1">Showing <?= count($schools) ?> of <?= number_format($totalSchools) ?> schools</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">ID</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">School Name</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Type</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Circuit</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Region</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Source</th>
                        <th class="px-6 py-4 text-right font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($schools)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center">
                            <i data-lucide="school" class="w-12 h-12 text-gray-400 mx-auto mb-4"></i>
                            <p class="text-gray-500 font-medium">No schools found</p>
                        </td>
                    </tr>
                    <?php else: foreach ($schools as $school): ?>
                    <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors" id="school-row-<?= $school['id'] ?>">
                        <td class="px-6 py-4 font-mono text-gray-600"><?= $school['id'] ?></td>
                        <td class="px-6 py-4">
                            <span class="font-semibold text-gray-900" id="school-name-<?= $school['id'] ?>"><?= htmlspecialchars($school['name']) ?></span>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold 
                                <?php
                                switch($school['type']) {
                                    case 'Primary': echo 'bg-green-100 text-green-800'; break;
                                    case 'Junior Secondary': echo 'bg-blue-100 text-blue-800'; break;
                                    case 'Senior Secondary': echo 'bg-purple-100 text-purple-800'; break;
                                    default: echo 'bg-orange-100 text-orange-800';
                                }
                                ?>">
                                <?= htmlspecialchars($school['type']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($school['circuit_name']) ?></td>
                        <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($school['region_name']) ?></td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $school['is_user_added'] ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800' ?>">
                                <?= $school['is_user_added'] ? 'User Added' : 'System' ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <button onclick="editSchool(<?= $school['id'] ?>, '<?= htmlspecialchars($school['name'], ENT_QUOTES) ?>')" 
                                        class="px-3 py-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Edit">
                                    <i data-lucide="edit-2" class="w-4 h-4"></i>
                                </button>
                                <button onclick="deleteSchool(<?= $school['id'] ?>)" 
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
                <a href="?page=<?= $page - 1 ?>&region=<?= $regionFilter ?>&circuit=<?= $circuitFilter ?>&type=<?= $typeFilter ?>&search=<?= urlencode($search) ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">Previous</a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= min($totalPages, 5); $i++): ?>
                <a href="?page=<?= $i ?>&region=<?= $regionFilter ?>&circuit=<?= $circuitFilter ?>&type=<?= $typeFilter ?>&search=<?= urlencode($search) ?>" class="px-4 py-2 rounded-lg transition-colors <?= $page === $i ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
                    <?= $i ?>
                </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                <a href="?page=<?= $page + 1 ?>&region=<?= $regionFilter ?>&circuit=<?= $circuitFilter ?>&type=<?= $typeFilter ?>&search=<?= urlencode($search) ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">Next</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
    document.getElementById('add-school-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const circuitId = this.circuit_id.value;
        const name = this.name.value.trim();
        const type = this.type.value;
        if (!circuitId || !name || !type) return;

        fetch(`<?= BASE_PATH ?>/api/admin/schools/create.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ circuit_id: circuitId, name, type })
        })
        .then(r => r.json())
        .then(d => {
            showToast(d.message, d.success ? 'success' : 'error');
            if (d.success) setTimeout(() => location.reload(), 1500);
        })
        .catch(e => showError('Error creating school'));
    });

    function editSchool(schoolId, currentName) {
        const newName = prompt('Enter new school name:', currentName);
        if (newName && newName !== currentName) {
            fetch(`<?= BASE_PATH ?>/api/admin/schools/update.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ school_id: schoolId, name: newName })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) {
                    document.getElementById('school-name-' + schoolId).textContent = newName;
                }
            })
            .catch(e => showError('Error updating school'));
        }
    }

    function deleteSchool(schoolId) {
        if (confirm('Delete this school? This action cannot be undone.')) {
            fetch(`<?= BASE_PATH ?>/api/admin/schools/delete.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ school_id: schoolId })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) {
                    document.getElementById('school-row-' + schoolId).remove();
                }
            })
            .catch(e => showError('Error deleting school'));
        }
    }
</script>

<?php $layout->renderFooter(); ?>
