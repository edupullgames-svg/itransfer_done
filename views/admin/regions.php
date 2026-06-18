<?php 
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

// Ensure admin access
if (!Auth::check() || Auth::user()['role'] !== 'admin') {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$pageTitle = "Regions Management";
$pageSubtitle = "Manage the 14 regions of Namibia";
$pageActions = '
    <button onclick="openImportModal()" class="flex items-center gap-2 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
        <i data-lucide="upload" class="w-4 h-4"></i>
        Import Excel
    </button>
    <button onclick="openCreateModal()" class="flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
        <i data-lucide="plus" class="w-4 h-4"></i>
        Add Region
    </button>
';

ob_start();
?>

<!-- Regions Table -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Region Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Circuits</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Schools</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200" id="regions-table-body">
                <tr>
                    <td colspan="5" class="px-6 py-12 text-center">
                        <div class="flex justify-center">
                            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Create/Edit Modal -->
<div id="regionModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md mx-4 transform transition-all">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-900" id="modalTitle">Add Region</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form id="regionForm" onsubmit="handleRegionSubmit(event)" class="p-6">
            <input type="hidden" id="regionId" name="id">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Region Name</label>
                <input type="text" id="regionName" name="name" required 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all"
                       placeholder="e.g. Khomas">
            </div>
            <div class="flex justify-end gap-3 mt-6">
                <button type="button" onclick="closeModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg transition-colors">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-2">
                    <span id="submitBtnText">Create Region</span>
                    <div id="submitSpinner" class="hidden animate-spin rounded-full h-4 w-4 border-b-2 border-white"></div>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Import Modal -->
<div id="importModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md mx-4">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-900">Import Regions</h3>
            <button onclick="closeImportModal()" class="text-gray-400 hover:text-gray-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form id="importForm" onsubmit="handleImport(event)" class="p-6">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Excel File (.xlsx, .xls)</label>
                <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg hover:border-blue-500 transition-colors cursor-pointer" onclick="document.getElementById('fileInput').click()">
                    <div class="space-y-1 text-center">
                        <i data-lucide="upload-cloud" class="mx-auto h-12 w-12 text-gray-400"></i>
                        <div class="flex text-sm text-gray-600">
                            <span class="relative cursor-pointer bg-white rounded-md font-medium text-blue-600 hover:text-blue-500 focus-within:outline-none focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-blue-500">
                                <span>Upload a file</span>
                                <input id="fileInput" name="file" type="file" class="sr-only" accept=".xlsx,.xls,.csv" required onchange="updateFileName(this)">
                            </span>
                            <p class="pl-1">or drag and drop</p>
                        </div>
                        <p class="text-xs text-gray-500" id="fileName">XLSX, XLS up to 10MB</p>
                    </div>
                </div>
                <p class="mt-2 text-xs text-gray-500">Format: Column A = Region Name</p>
            </div>
            <div class="flex justify-end gap-3 mt-6">
                <button type="button" onclick="closeImportModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg transition-colors">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                    <span id="importBtnText">Import Regions</span>
                    <div id="importSpinner" class="hidden animate-spin rounded-full h-4 w-4 border-b-2 border-white"></div>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    let isEditing = false;

    async function loadRegions() {
        try {
            const response = await fetch('<?= BASE_PATH ?>/api/admin/regions.php');
            const data = await response.json();
            
            const tbody = document.getElementById('regions-table-body');
            tbody.innerHTML = '';
            
            if (data.success && data.data.length > 0) {
                data.data.forEach(region => {
                    const row = `
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">#${region.id}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${region.name}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">${region.circuit_count || 0} Circuits</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">${region.school_count || 0} Schools</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <button onclick="editRegion(${region.id}, '${region.name}')" class="text-blue-600 hover:text-blue-900 mr-3">
                                    <i data-lucide="edit-2" class="w-4 h-4"></i>
                                </button>
                                <button onclick="deleteRegion(${region.id})" class="text-red-600 hover:text-red-900">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                    tbody.innerHTML += row;
                });
                lucide.createIcons();
            } else {
                tbody.innerHTML = '<tr><td colspan="5" class="px-6 py-4 text-center text-gray-500">No regions found</td></tr>';
            }
        } catch (error) {
            console.error('Error loading regions:', error);
        }
    }

    function openCreateModal() {
        isEditing = false;
        document.getElementById('modalTitle').textContent = 'Add Region';
        document.getElementById('submitBtnText').textContent = 'Create Region';
        document.getElementById('regionForm').reset();
        document.getElementById('regionId').value = '';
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

    function closeModal() {
        document.getElementById('regionModal').classList.add('hidden');
        document.getElementById('regionModal').classList.remove('flex');
    }

    async function handleRegionSubmit(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        const btn = form.querySelector('button[type="submit"]');
        const spinner = document.getElementById('submitSpinner');
        
        btn.disabled = true;
        spinner.classList.remove('hidden');

        try {
            const url = isEditing ? '<?= BASE_PATH ?>/api/admin/regions/update.php' : '<?= BASE_PATH ?>/api/admin/regions/create.php';
            const response = await fetch(url, {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                closeModal();
                loadRegions();
            } else {
                alert(result.message || 'An error occurred');
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Failed to save region');
        } finally {
            btn.disabled = false;
            spinner.classList.add('hidden');
        }
    }

    async function deleteRegion(id) {
        if (!confirm('Are you sure? This will delete all associated circuits and schools!')) return;

        try {
            const response = await fetch('<?= BASE_PATH ?>/api/admin/regions/delete.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ id })
            });
            
            const result = await response.json();
            
            if (result.success) {
                loadRegions();
            } else {
                alert(result.message || 'Failed to delete region');
            }
        } catch (error) {
            console.error('Error:', error);
            alert('An error occurred while deleting');
        }
    }

    // Import Modal Functions
    function openImportModal() {
        document.getElementById('importModal').classList.remove('hidden');
        document.getElementById('importModal').classList.add('flex');
    }

    function closeImportModal() {
        document.getElementById('importModal').classList.add('hidden');
        document.getElementById('importModal').classList.remove('flex');
    }

    function updateFileName(input) {
        const fileName = input.files[0]?.name || 'XLSX, XLS up to 10MB';
        document.getElementById('fileName').textContent = fileName;
    }

    async function handleImport(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        const btn = form.querySelector('button[type="submit"]');
        const spinner = document.getElementById('importSpinner');
        
        btn.disabled = true;
        spinner.classList.remove('hidden');

        try {
            const response = await fetch('<?= BASE_PATH ?>/api/admin/regions/import.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                closeImportModal();
                loadRegions();
                alert(`Successfully imported ${result.count} regions`);
            } else {
                alert(result.message || 'Import failed');
            }
        } catch (error) {
            console.error('Error:', error);
            alert('An error occurred during import');
        } finally {
            btn.disabled = false;
            spinner.classList.add('hidden');
        }
    }

    // Initial load
    loadRegions();
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_new.php';
?>
