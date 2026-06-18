<?php
/**
 * Admin Circuits Management - Professional Dashboard
 * Uses new AdminLayout system
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';
require_once __DIR__ . '/../includes/SchoolService.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Circuits Management')
       ->setPageDescription('Manage educational circuits across regions')
       ->setSidebarActive('circuits')
       ->addBreadcrumb('Circuits');

// Get regions for dropdown
$schoolService = new SchoolService($pdo);
$regions = $schoolService->getAllRegions();

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- Header Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div></div>
        <div class="flex gap-3">
            <button onclick="openImportModal()" class="px-4 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                <i data-lucide="upload" class="w-4 h-4"></i> Import Excel
            </button>
            <button onclick="openCreateModal()" class="px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2">
                <i data-lucide="plus" class="w-4 h-4"></i> Add Circuit
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Filter by Region</label>
                <select id="regionFilter" onchange="loadCircuits()" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                    <option value="">All Regions</option>
                    <?php foreach ($regions as $region): ?>
                    <option value="<?= $region['id'] ?>"><?= htmlspecialchars($region['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Search</label>
                <div class="relative">
                    <i data-lucide="search" class="absolute left-3 top-2.5 w-4 h-4 text-gray-400"></i>
                    <input type="text" id="searchInput" onkeyup="filterTable()" placeholder="Search circuits..." 
                           class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                </div>
            </div>
        </div>
    </div>

    <!-- Circuits Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">ID</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Circuit Name</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Region</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Schools</th>
                        <th class="px-6 py-4 text-right font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100" id="circuits-table-body">
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center">
                            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-red-600 mx-auto"></div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create/Edit Modal -->
<div id="circuitModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md mx-4">
        <div class="p-6 border-b border-gray-200 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-900" id="modalTitle">Add Circuit</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="circuitForm" onsubmit="handleCircuitSubmit(event)" class="p-6">
            <input type="hidden" id="circuitId" name="id">
            <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Region</label>
                <select id="circuitRegion" name="region_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                    <option value="">Select Region</option>
                    <?php foreach ($regions as $region): ?>
                    <option value="<?= $region['id'] ?>"><?= htmlspecialchars($region['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Circuit Name</label>
                <input type="text" id="circuitName" name="name" required placeholder="e.g. Windhoek East"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
            </div>
            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700">
                    <span id="submitBtnText">Create Circuit</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Import Modal -->
<div id="importModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md mx-4">
        <div class="p-6 border-b border-gray-200 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-900">Import Circuits</h3>
            <button onclick="closeImportModal()" class="text-gray-400 hover:text-gray-600"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="importForm" onsubmit="handleImport(event)" class="p-6">
            <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Region</label>
                <select name="region_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                    <option value="">Select Region</option>
                    <?php foreach ($regions as $region): ?>
                    <option value="<?= $region['id'] ?>"><?= htmlspecialchars($region['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Excel File</label>
                <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                <p class="text-xs text-gray-500 mt-1">Format: Column A = Circuit Name</p>
            </div>
            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeImportModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700">Import</button>
            </div>
        </form>
    </div>
</div>

<script>
let isEditing = false;
let allCircuits = [];

async function loadCircuits() {
    const regionId = document.getElementById('regionFilter').value;
    const tbody = document.getElementById('circuits-table-body');
    tbody.innerHTML = '<tr><td colspan="5" class="px-6 py-12 text-center"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-red-600 mx-auto"></div></td></tr>';

    try {
        const url = regionId ? `<?= BASE_PATH ?>/api/admin/circuits.php?region_id=${regionId}` : '<?= BASE_PATH ?>/api/admin/circuits.php';
        const response = await fetch(url);
        const data = await response.json();
        
        if (data.success && data.data.length > 0) {
            allCircuits = data.data;
            renderTable(allCircuits);
        } else {
            allCircuits = [];
            tbody.innerHTML = '<tr><td colspan="5" class="px-6 py-12 text-center text-gray-500"><i data-lucide="inbox" class="w-12 h-12 mx-auto mb-4 text-gray-400"></i><p>No circuits found</p></td></tr>';
            lucide.createIcons();
        }
    } catch (error) {
        tbody.innerHTML = '<tr><td colspan="5" class="px-6 py-4 text-center text-red-500">Error loading data</td></tr>';
    }
}

function renderTable(circuits) {
    const tbody = document.getElementById('circuits-table-body');
    tbody.innerHTML = circuits.map(circuit => `
        <tr class="hover:bg-gray-50 transition-colors">
            <td class="px-6 py-4 text-gray-500">#${circuit.id}</td>
            <td class="px-6 py-4 font-semibold text-gray-900">${circuit.name}</td>
            <td class="px-6 py-4"><span class="px-3 py-1 bg-gray-100 text-gray-700 rounded-full text-xs font-semibold">${circuit.region_name}</span></td>
            <td class="px-6 py-4"><span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">${circuit.school_count || 0} Schools</span></td>
            <td class="px-6 py-4 text-right">
                <button onclick="editCircuit(${circuit.id}, '${circuit.name}', ${circuit.region_id})" class="text-blue-600 hover:text-blue-900 mr-3"><i data-lucide="edit-2" class="w-4 h-4"></i></button>
                <button onclick="deleteCircuit(${circuit.id})" class="text-red-600 hover:text-red-900"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
            </td>
        </tr>
    `).join('');
    lucide.createIcons();
}

function filterTable() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const filtered = allCircuits.filter(c => c.name.toLowerCase().includes(searchTerm) || c.region_name.toLowerCase().includes(searchTerm));
    renderTable(filtered);
}

function openCreateModal() {
    isEditing = false;
    document.getElementById('modalTitle').textContent = 'Add Circuit';
    document.getElementById('submitBtnText').textContent = 'Create Circuit';
    document.getElementById('circuitForm').reset();
    document.getElementById('circuitModal').classList.remove('hidden');
    document.getElementById('circuitModal').classList.add('flex');
}

function editCircuit(id, name, regionId) {
    isEditing = true;
    document.getElementById('modalTitle').textContent = 'Edit Circuit';
    document.getElementById('submitBtnText').textContent = 'Update Circuit';
    document.getElementById('circuitId').value = id;
    document.getElementById('circuitName').value = name;
    document.getElementById('circuitRegion').value = regionId;
    document.getElementById('circuitModal').classList.remove('hidden');
    document.getElementById('circuitModal').classList.add('flex');
}

function closeModal() {
    document.getElementById('circuitModal').classList.add('hidden');
    document.getElementById('circuitModal').classList.remove('flex');
}

async function handleCircuitSubmit(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    const url = isEditing ? '<?= BASE_PATH ?>/api/admin/circuits/update.php' : '<?= BASE_PATH ?>/api/admin/circuits/create.php';
    
    try {
        const response = await fetch(url, { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) { closeModal(); loadCircuits(); showToast(result.message || 'Success', 'success'); }
        else { showToast(result.message || 'Error', 'error'); }
    } catch (error) { showToast('Failed to save circuit', 'error'); }
}

async function deleteCircuit(id) {
    if (!confirm('Delete this circuit? This will also delete all associated schools!')) return;
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/circuits/delete.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id })
        });
        const result = await response.json();
        if (result.success) { loadCircuits(); showToast('Circuit deleted', 'success'); }
        else { showToast(result.message || 'Error', 'error'); }
    } catch (error) { showToast('Failed to delete', 'error'); }
}

function openImportModal() { document.getElementById('importModal').classList.remove('hidden'); document.getElementById('importModal').classList.add('flex'); }
function closeImportModal() { document.getElementById('importModal').classList.add('hidden'); document.getElementById('importModal').classList.remove('flex'); }

async function handleImport(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/circuits/import.php', { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) { closeImportModal(); loadCircuits(); showToast(`Imported ${result.count} circuits`, 'success'); }
        else { showToast(result.message || 'Import failed', 'error'); }
    } catch (error) { showToast('Import error', 'error'); }
}

loadCircuits();
</script>

<?php $layout->renderFooter(); ?>
