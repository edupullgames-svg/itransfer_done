<?php
/**
 * Admin Regions Management - Professional Dashboard
 * Uses new AdminLayout system
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Regions Management')
       ->setPageDescription('Manage the 14 regions of Namibia')
       ->setSidebarActive('regions')
       ->addBreadcrumb('Regions');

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
                <i data-lucide="plus" class="w-4 h-4"></i> Add Region
            </button>
        </div>
    </div>

    <!-- Regions Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">ID</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Region Name</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Circuits</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Schools</th>
                        <th class="px-6 py-4 text-right font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100" id="regions-table-body">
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
<div id="regionModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md mx-4">
        <div class="p-6 border-b border-gray-200 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-900" id="modalTitle">Add Region</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="regionForm" onsubmit="handleRegionSubmit(event)" class="p-6">
            <input type="hidden" id="regionId" name="id">
            <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Region Name</label>
                <input type="text" id="regionName" name="name" required placeholder="e.g. Khomas"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
            </div>
            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700">
                    <span id="submitBtnText">Create Region</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Import Modal -->
<div id="importModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md mx-4">
        <div class="p-6 border-b border-gray-200 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-900">Import Regions</h3>
            <button onclick="closeImportModal()" class="text-gray-400 hover:text-gray-600"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="importForm" onsubmit="handleImport(event)" class="p-6">
            <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Excel File</label>
                <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                <p class="text-xs text-gray-500 mt-1">Format: Column A = Region Name</p>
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

async function loadRegions() {
    const tbody = document.getElementById('regions-table-body');
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/regions.php');
        const data = await response.json();
        
        if (data.success && data.data.length > 0) {
            tbody.innerHTML = data.data.map(region => `
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4 text-gray-500">#${region.id}</td>
                    <td class="px-6 py-4 font-semibold text-gray-900">${region.name}</td>
                    <td class="px-6 py-4"><span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">${region.circuit_count || 0} Circuits</span></td>
                    <td class="px-6 py-4"><span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">${region.school_count || 0} Schools</span></td>
                    <td class="px-6 py-4 text-right">
                        <button onclick="editRegion(${region.id}, '${region.name}')" class="text-blue-600 hover:text-blue-900 mr-3"><i data-lucide="edit-2" class="w-4 h-4"></i></button>
                        <button onclick="deleteRegion(${region.id})" class="text-red-600 hover:text-red-900"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                    </td>
                </tr>
            `).join('');
            lucide.createIcons();
        } else {
            tbody.innerHTML = '<tr><td colspan="5" class="px-6 py-12 text-center text-gray-500">No regions found</td></tr>';
        }
    } catch (error) { tbody.innerHTML = '<tr><td colspan="5" class="px-6 py-4 text-center text-red-500">Error loading data</td></tr>'; }
}

function openCreateModal() {
    isEditing = false;
    document.getElementById('modalTitle').textContent = 'Add Region';
    document.getElementById('submitBtnText').textContent = 'Create Region';
    document.getElementById('regionForm').reset();
    document.getElementById('regionModal').classList.remove('hidden');
    document.getElementById('regionModal').classList.add('flex');
}

function editRegion(id, name) {
    isEditing = true;
    document.getElementById('modalTitle').textContent = 'Edit Region';
    document.getElementById('submitBtnText').textContent = 'Update Region';
    document.getElementById('regionId').value = id;
    document.getElementById('regionName').value = name;
    document.getElementById('regionModal').classList.remove('hidden');
    document.getElementById('regionModal').classList.add('flex');
}

function closeModal() { document.getElementById('regionModal').classList.add('hidden'); document.getElementById('regionModal').classList.remove('flex'); }

async function handleRegionSubmit(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    const url = isEditing ? '<?= BASE_PATH ?>/api/admin/regions/update.php' : '<?= BASE_PATH ?>/api/admin/regions/create.php';
    
    try {
        const response = await fetch(url, { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) { closeModal(); loadRegions(); showToast(result.message || 'Success', 'success'); }
        else { showToast(result.message || 'Error', 'error'); }
    } catch (error) { showToast('Failed to save region', 'error'); }
}

async function deleteRegion(id) {
    if (!confirm('Delete this region? This will also delete all circuits and schools!')) return;
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/regions/delete.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id })
        });
        const result = await response.json();
        if (result.success) { loadRegions(); showToast('Region deleted', 'success'); }
        else { showToast(result.message || 'Error', 'error'); }
    } catch (error) { showToast('Failed to delete', 'error'); }
}

function openImportModal() { document.getElementById('importModal').classList.remove('hidden'); document.getElementById('importModal').classList.add('flex'); }
function closeImportModal() { document.getElementById('importModal').classList.add('hidden'); document.getElementById('importModal').classList.remove('flex'); }

async function handleImport(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/regions/import.php', { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) { closeImportModal(); loadRegions(); showToast(`Imported ${result.count} regions`, 'success'); }
        else { showToast(result.message || 'Import failed', 'error'); }
    } catch (error) { showToast('Import error', 'error'); }
}

loadRegions();
</script>

<?php $layout->renderFooter(); ?>
