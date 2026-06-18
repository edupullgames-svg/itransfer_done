<?php
/**
 * Admin Schools Management - Professional Dashboard
 * Uses new AdminLayout system
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';
require_once __DIR__ . '/../includes/SchoolService.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Schools Management')
       ->setPageDescription('Manage schools across all circuits and regions')
       ->setSidebarActive('schools')
       ->addBreadcrumb('Schools');

// Get regions for dropdown
try {
    $stmt = $pdo->query("SELECT * FROM regions ORDER BY name");
    $regions = $stmt->fetchAll();
} catch (PDOException $e) {
    $regions = [];
}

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
                <i data-lucide="plus" class="w-4 h-4"></i> Add School
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Filter by Region</label>
                <select id="regionFilter" onchange="loadCircuitsForFilter()" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                    <option value="">All Regions</option>
                    <?php foreach ($regions as $region): ?>
                    <option value="<?= $region['id'] ?>"><?= htmlspecialchars($region['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Filter by Circuit</label>
                <select id="circuitFilter" onchange="loadSchools()" disabled class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                    <option value="">Select Region First</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Search</label>
                <div class="relative">
                    <i data-lucide="search" class="absolute left-3 top-2.5 w-4 h-4 text-gray-400"></i>
                    <input type="text" id="searchInput" onkeyup="filterTable()" placeholder="Search schools..."
                           class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                </div>
            </div>
        </div>
    </div>

    <!-- Schools Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">ID</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">School Name</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Type</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Circuit</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Region</th>
                        <th class="px-6 py-4 text-right font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100" id="schools-table-body">
                    <tr><td colspan="6" class="px-6 py-12 text-center"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-red-600 mx-auto"></div></td></tr>
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 text-sm text-gray-500" id="showingText">Loading...</div>
    </div>
</div>

<!-- Create/Edit Modal -->
<div id="schoolModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md mx-4">
        <div class="p-6 border-b border-gray-200 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-900" id="modalTitle">Add School</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="schoolForm" onsubmit="handleSchoolSubmit(event)" class="p-6">
            <input type="hidden" id="schoolId" name="id">
            <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Region</label>
                <select id="modalRegion" onchange="loadCircuitsForModal()" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="">Select Region</option>
                    <?php foreach ($regions as $region): ?>
                    <option value="<?= $region['id'] ?>"><?= htmlspecialchars($region['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Circuit</label>
                <select id="modalCircuit" name="circuit_id" required disabled class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="">Select Region First</option>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-2">School Name</label>
                <input type="text" id="schoolName" name="name" required placeholder="e.g. Windhoek High School"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-2">School Type</label>
                <select id="schoolType" name="type" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="Primary">Primary</option>
                    <option value="Junior Secondary">Junior Secondary</option>
                    <option value="Senior Secondary">Senior Secondary</option>
                    <option value="Combined">Combined</option>
                </select>
            </div>
            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700"><span id="submitBtnText">Create School</span></button>
            </div>
        </form>
    </div>
</div>

<!-- Import Modal -->
<div id="importModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md mx-4">
        <div class="p-6 border-b border-gray-200 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-900">Import Schools</h3>
            <button onclick="closeImportModal()" class="text-gray-400 hover:text-gray-600"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="importForm" onsubmit="handleImport(event)" class="p-6">
            <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Region</label>
                <select id="importRegion" onchange="loadCircuitsForImport()" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="">Select Region</option>
                    <?php foreach ($regions as $region): ?>
                    <option value="<?= $region['id'] ?>"><?= htmlspecialchars($region['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Circuit</label>
                <select id="importCircuit" name="circuit_id" required disabled class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="">Select Region First</option>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Excel File</label>
                <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                <p class="text-xs text-gray-500 mt-1">Format: Col A = Name, Col B = Type</p>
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
let allSchools = [];

async function loadCircuitsForFilter() {
    const regionId = document.getElementById('regionFilter').value;
    const circuitSelect = document.getElementById('circuitFilter');
    
    if (!regionId) {
        circuitSelect.innerHTML = '<option value="">Select Region First</option>';
        circuitSelect.disabled = true;
        loadSchools();
        return;
    }

    try {
        const response = await fetch(`<?= BASE_PATH ?>/api/admin/circuits.php?region_id=${regionId}`);
        const data = await response.json();
        circuitSelect.innerHTML = '<option value="">All Circuits</option>';
        if (data.success && data.data.length > 0) {
            data.data.forEach(c => { circuitSelect.innerHTML += `<option value="${c.id}">${c.name}</option>`; });
            circuitSelect.disabled = false;
        }
        loadSchools();
    } catch (error) { console.error('Error:', error); }
}

async function loadCircuitsForModal(selectedCircuitId = null) {
    const regionId = document.getElementById('modalRegion').value;
    const circuitSelect = document.getElementById('modalCircuit');
    
    if (!regionId) { circuitSelect.innerHTML = '<option value="">Select Region First</option>'; circuitSelect.disabled = true; return; }

    try {
        const response = await fetch(`<?= BASE_PATH ?>/api/admin/circuits.php?region_id=${regionId}`);
        const data = await response.json();
        circuitSelect.innerHTML = '<option value="">Select Circuit</option>';
        if (data.success && data.data.length > 0) {
            data.data.forEach(c => {
                const selected = selectedCircuitId == c.id ? 'selected' : '';
                circuitSelect.innerHTML += `<option value="${c.id}" ${selected}>${c.name}</option>`;
            });
            circuitSelect.disabled = false;
        }
    } catch (error) { console.error('Error:', error); }
}

async function loadCircuitsForImport() {
    const regionId = document.getElementById('importRegion').value;
    const circuitSelect = document.getElementById('importCircuit');
    
    if (!regionId) { circuitSelect.innerHTML = '<option value="">Select Region First</option>'; circuitSelect.disabled = true; return; }

    try {
        const response = await fetch(`<?= BASE_PATH ?>/api/admin/circuits.php?region_id=${regionId}`);
        const data = await response.json();
        circuitSelect.innerHTML = '<option value="">Select Circuit</option>';
        if (data.success && data.data.length > 0) {
            data.data.forEach(c => { circuitSelect.innerHTML += `<option value="${c.id}">${c.name}</option>`; });
            circuitSelect.disabled = false;
        }
    } catch (error) { console.error('Error:', error); }
}

async function loadSchools() {
    const regionId = document.getElementById('regionFilter').value;
    const circuitId = document.getElementById('circuitFilter').value;
    const tbody = document.getElementById('schools-table-body');
    tbody.innerHTML = '<tr><td colspan="6" class="px-6 py-12 text-center"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-red-600 mx-auto"></div></td></tr>';

    try {
        let url = '<?= BASE_PATH ?>/api/admin/schools.php';
        const params = new URLSearchParams();
        if (regionId) params.append('region_id', regionId);
        if (circuitId) params.append('circuit_id', circuitId);
        if (params.toString()) url += '?' + params.toString();
        
        const response = await fetch(url);
        const data = await response.json();
        
        if (data.success && data.data.length > 0) {
            allSchools = data.data;
            renderTable(allSchools);
        } else {
            allSchools = [];
            tbody.innerHTML = '<tr><td colspan="6" class="px-6 py-12 text-center text-gray-500">No schools found</td></tr>';
        }
        document.getElementById('showingText').textContent = `Showing ${allSchools.length} schools`;
    } catch (error) { tbody.innerHTML = '<tr><td colspan="6" class="px-6 py-4 text-center text-red-500">Error loading data</td></tr>'; }
}

function renderTable(schools) {
    const tbody = document.getElementById('schools-table-body');
    tbody.innerHTML = schools.map(school => `
        <tr class="hover:bg-gray-50 transition-colors">
            <td class="px-6 py-4 text-gray-500">#${school.id}</td>
            <td class="px-6 py-4 font-semibold text-gray-900">${school.name}</td>
            <td class="px-6 py-4"><span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">${school.type}</span></td>
            <td class="px-6 py-4 text-gray-600">${school.circuit_name}</td>
            <td class="px-6 py-4 text-gray-600">${school.region_name}</td>
            <td class="px-6 py-4 text-right">
                <button onclick="editSchool(${school.id}, '${school.name.replace(/'/g, "\\'")}', '${school.type}', ${school.circuit_id}, ${school.region_id})" class="text-blue-600 hover:text-blue-900 mr-3"><i data-lucide="edit-2" class="w-4 h-4"></i></button>
                <button onclick="deleteSchool(${school.id})" class="text-red-600 hover:text-red-900"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
            </td>
        </tr>
    `).join('');
    lucide.createIcons();
}

function filterTable() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const filtered = allSchools.filter(s => s.name.toLowerCase().includes(searchTerm) || s.circuit_name.toLowerCase().includes(searchTerm) || s.region_name.toLowerCase().includes(searchTerm));
    renderTable(filtered);
}

function openCreateModal() {
    isEditing = false;
    document.getElementById('modalTitle').textContent = 'Add School';
    document.getElementById('submitBtnText').textContent = 'Create School';
    document.getElementById('schoolForm').reset();
    document.getElementById('modalCircuit').disabled = true;
    document.getElementById('schoolModal').classList.remove('hidden');
    document.getElementById('schoolModal').classList.add('flex');
}

function editSchool(id, name, type, circuitId, regionId) {
    isEditing = true;
    document.getElementById('modalTitle').textContent = 'Edit School';
    document.getElementById('submitBtnText').textContent = 'Update School';
    document.getElementById('schoolId').value = id;
    document.getElementById('schoolName').value = name;
    document.getElementById('schoolType').value = type;
    document.getElementById('modalRegion').value = regionId;
    loadCircuitsForModal(circuitId);
    document.getElementById('schoolModal').classList.remove('hidden');
    document.getElementById('schoolModal').classList.add('flex');
}

function closeModal() { document.getElementById('schoolModal').classList.add('hidden'); document.getElementById('schoolModal').classList.remove('flex'); }

async function handleSchoolSubmit(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    const url = isEditing ? '<?= BASE_PATH ?>/api/admin/schools/update.php' : '<?= BASE_PATH ?>/api/admin/schools/create.php';
    
    try {
        const response = await fetch(url, { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) { closeModal(); loadSchools(); showToast(result.message || 'Success', 'success'); }
        else { showToast(result.message || 'Error', 'error'); }
    } catch (error) { showToast('Failed to save school', 'error'); }
}

async function deleteSchool(id) {
    if (!confirm('Delete this school?')) return;
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/schools/delete.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id })
        });
        const result = await response.json();
        if (result.success) { loadSchools(); showToast('School deleted', 'success'); }
        else { showToast(result.message || 'Error', 'error'); }
    } catch (error) { showToast('Failed to delete', 'error'); }
}

function openImportModal() { document.getElementById('importModal').classList.remove('hidden'); document.getElementById('importModal').classList.add('flex'); }
function closeImportModal() { document.getElementById('importModal').classList.add('hidden'); document.getElementById('importModal').classList.remove('flex'); }

async function handleImport(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/schools/import.php', { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) { closeImportModal(); loadSchools(); showToast(`Imported ${result.count} schools`, 'success'); }
        else { showToast(result.message || 'Import failed', 'error'); }
    } catch (error) { showToast('Import error', 'error'); }
}

loadSchools();
</script>

<?php $layout->renderFooter(); ?>
