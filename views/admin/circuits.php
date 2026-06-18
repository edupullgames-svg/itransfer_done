<?php 
require_once __DIR__ . '/../../config.php';
requireLogin();
requireRole('admin');

$user = getCurrentUser();
$pageTitle = "Circuits Management";
$pageSubtitle = "Manage educational circuits across regions";

// Get regions for dropdown
$schoolService = new SchoolService($pdo);
$regions = $schoolService->getAllRegions();

ob_start();
?>

<div class="p-8">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Circuits Management</h1>
            <p class="text-gray-600">Manage educational circuits across regions</p>
        </div>
        <div class="flex gap-3">
            <button onclick="openImportModal()" class="flex items-center gap-2 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                <i data-lucide="upload" class="w-4 h-4"></i>
                Import Excel
            </button>
            <button onclick="openCreateModal()" class="flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                <i data-lucide="plus" class="w-4 h-4"></i>
                Add Circuit
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200 mb-6 flex gap-4 items-center">
        <div class="flex-1">
            <label class="block text-xs font-medium text-gray-500 mb-1">Filter by Region</label>
            <select id="regionFilter" onchange="loadCircuits()" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                <option value="">All Regions</option>
                <?php foreach ($regions as $region): ?>
                    <option value="<?= $region['id'] ?>"><?= htmlspecialchars($region['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex-1">
            <label class="block text-xs font-medium text-gray-500 mb-1">Search</label>
            <div class="relative">
                <i data-lucide="search" class="absolute left-3 top-2.5 w-4 h-4 text-gray-400"></i>
                <input type="text" id="searchInput" onkeyup="filterTable()" placeholder="Search circuits..." class="w-full pl-9 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
        </div>
    </div>

    <!-- Circuits Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Circuit Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Region</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Schools</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200" id="circuits-table-body">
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
</div>

<!-- Create/Edit Modal -->
<div id="circuitModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md mx-4 transform transition-all">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-900" id="modalTitle">Add Circuit</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form id="circuitForm" onsubmit="handleCircuitSubmit(event)" class="p-6">
            <input type="hidden" id="circuitId" name="id">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Region</label>
                <select id="circuitRegion" name="region_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                    <option value="">Select Region</option>
                    <?php foreach ($regions as $region): ?>
                        <option value="<?= $region['id'] ?>"><?= htmlspecialchars($region['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Circuit Name</label>
                <input type="text" id="circuitName" name="name" required 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none"
                       placeholder="e.g. Windhoek East">
            </div>
            <div class="flex justify-end gap-3 mt-6">
                <button type="button" onclick="closeModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg transition-colors">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-2">
                    <span id="submitBtnText">Create Circuit</span>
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
            <h3 class="text-lg font-bold text-gray-900">Import Circuits</h3>
            <button onclick="closeImportModal()" class="text-gray-400 hover:text-gray-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form id="importForm" onsubmit="handleImport(event)" class="p-6">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Region</label>
                <select name="region_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                    <option value="">Select Region</option>
                    <?php foreach ($regions as $region): ?>
                        <option value="<?= $region['id'] ?>"><?= htmlspecialchars($region['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="mt-1 text-xs text-gray-500">All circuits in the file will be added to this region</p>
            </div>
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
                <p class="mt-2 text-xs text-gray-500">Format: Column A = Circuit Name</p>
            </div>
            <div class="flex justify-end gap-3 mt-6">
                <button type="button" onclick="closeImportModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg transition-colors">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                    <span id="importBtnText">Import Circuits</span>
                    <div id="importSpinner" class="hidden animate-spin rounded-full h-4 w-4 border-b-2 border-white"></div>
                </button>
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
        
        tbody.innerHTML = `
            <tr>
                <td colspan="5" class="px-6 py-12 text-center">
                    <div class="flex justify-center">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
                    </div>
                </td>
            </tr>
        `;

        try {
            const url = regionId 
                ? `<?= BASE_PATH ?>/api/admin/circuits.php?region_id=${regionId}`
                : '<?= BASE_PATH ?>/api/admin/circuits.php';
                
            const response = await fetch(url);
            const data = await response.json();
            
            tbody.innerHTML = '';
            
            if (data.success && data.data.length > 0) {
                allCircuits = data.data;
                renderTable(allCircuits);
            } else {
                allCircuits = [];
                tbody.innerHTML = '<tr><td colspan="5" class="px-6 py-4 text-center text-gray-500">No circuits found</td></tr>';
            }
        } catch (error) {
            console.error('Error loading circuits:', error);
            tbody.innerHTML = '<tr><td colspan="5" class="px-6 py-4 text-center text-red-500">Error loading data</td></tr>';
        }
    }

    function renderTable(circuits) {
        const tbody = document.getElementById('circuits-table-body');
        tbody.innerHTML = '';
        
        if (circuits.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="px-6 py-4 text-center text-gray-500">No matching circuits found</td></tr>';
            return;
        }

        circuits.forEach(circuit => {
            const row = `
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">#${circuit.id}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${circuit.name}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                        <span class="px-2 py-1 bg-gray-100 rounded-md text-xs font-medium">${circuit.region_name}</span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">${circuit.school_count || 0} Schools</span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <button onclick="editCircuit(${circuit.id}, '${circuit.name}', ${circuit.region_id})" class="text-blue-600 hover:text-blue-900 mr-3">
                            <i data-lucide="edit-2" class="w-4 h-4"></i>
                        </button>
                        <button onclick="deleteCircuit(${circuit.id})" class="text-red-600 hover:text-red-900">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    </td>
                </tr>
            `;
            tbody.innerHTML += row;
        });
        lucide.createIcons();
    }

    function filterTable() {
        const searchTerm = document.getElementById('searchInput').value.toLowerCase();
        const filtered = allCircuits.filter(circuit => 
            circuit.name.toLowerCase().includes(searchTerm) || 
            circuit.region_name.toLowerCase().includes(searchTerm)
        );
        renderTable(filtered);
    }

    function openCreateModal() {
        isEditing = false;
        document.getElementById('modalTitle').textContent = 'Add Circuit';
        document.getElementById('submitBtnText').textContent = 'Create Circuit';
        document.getElementById('circuitForm').reset();
        document.getElementById('circuitId').value = '';
        
        // Pre-select region if filter is active
        const regionFilter = document.getElementById('regionFilter').value;
        if (regionFilter) {
            document.getElementById('circuitRegion').value = regionFilter;
        }
        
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
        const form = e.target;
        const formData = new FormData(form);
        const btn = form.querySelector('button[type="submit"]');
        const spinner = document.getElementById('submitSpinner');
        
        btn.disabled = true;
        spinner.classList.remove('hidden');

        try {
            const url = isEditing ? '<?= BASE_PATH ?>/api/admin/circuits/update.php' : '<?= BASE_PATH ?>/api/admin/circuits/create.php';
            const response = await fetch(url, {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                closeModal();
                loadCircuits();
            } else {
                alert(result.message || 'An error occurred');
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Failed to save circuit');
        } finally {
            btn.disabled = false;
            spinner.classList.add('hidden');
        }
    }

    async function deleteCircuit(id) {
        if (!confirm('Are you sure? This will delete all associated schools!')) return;

        try {
            const response = await fetch('<?= BASE_PATH ?>/api/admin/circuits/delete.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ id })
            });
            
            const result = await response.json();
            
            if (result.success) {
                loadCircuits();
            } else {
                alert(result.message || 'Failed to delete circuit');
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
            const response = await fetch('<?= BASE_PATH ?>/api/admin/circuits/import.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                closeImportModal();
                loadCircuits();
                alert(`Successfully imported ${result.count} circuits`);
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
    loadCircuits();
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_new.php';
?>
