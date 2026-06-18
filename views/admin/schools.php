<?php 
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

// Ensure admin access
if (!Auth::check() || Auth::user()['role'] !== 'admin') {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

// Get regions for dropdown
try {
    $stmt = $pdo->query("SELECT * FROM regions ORDER BY name");
    $regions = $stmt->fetchAll();
} catch (PDOException $e) {
    $regions = [];
}

$pageTitle = "Schools Management";
$pageSubtitle = "Manage schools across all circuits and regions";
$pageActions = '
    <button onclick="openImportModal()" class="flex items-center gap-2 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
        <i data-lucide="upload" class="w-4 h-4"></i>
        Import Excel
    </button>
    <button onclick="openCreateModal()" class="flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
        <i data-lucide="plus" class="w-4 h-4"></i>
        Add School
    </button>
';

ob_start();
?>

<!-- Filters -->
<div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 grid grid-cols-1 md:grid-cols-3 gap-4">
    <div>
        <label class="block text-xs font-medium text-gray-500 mb-1">Filter by Region</label>
        <select id="regionFilter" onchange="loadCircuitsForFilter()" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
            <option value="">All Regions</option>
            <?php foreach ($regions as $region): ?>
                <option value="<?= $region['id'] ?>"><?= htmlspecialchars($region['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="block text-xs font-medium text-gray-500 mb-1">Filter by Circuit</label>
        <select id="circuitFilter" onchange="loadSchools()" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none" disabled>
            <option value="">Select Region First</option>
        </select>
    </div>
    <div>
        <label class="block text-xs font-medium text-gray-500 mb-1">Search</label>
        <div class="relative">
            <i data-lucide="search" class="absolute left-3 top-2.5 w-4 h-4 text-gray-400"></i>
            <input type="text" id="searchInput" onkeyup="filterTable()" placeholder="Search schools..." class="w-full pl-9 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
        </div>
    </div>
</div>

<!-- Schools Table -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">School Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Circuit</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Region</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200" id="schools-table-body">
                <tr>
                    <td colspan="6" class="px-6 py-12 text-center">
                        <div class="flex justify-center">
                            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 text-xs text-gray-500 flex justify-between items-center">
        <span id="showingText">Showing all schools</span>
    </div>
</div>

<!-- Create/Edit Modal -->
<div id="schoolModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md mx-4 transform transition-all">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-900" id="modalTitle">Add School</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form id="schoolForm" onsubmit="handleSchoolSubmit(event)" class="p-6">
            <input type="hidden" id="schoolId" name="id">
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Region</label>
                <select id="modalRegion" onchange="loadCircuitsForModal()" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                    <option value="">Select Region</option>
                    <?php foreach ($regions as $region): ?>
                        <option value="<?= $region['id'] ?>"><?= htmlspecialchars($region['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Circuit</label>
                <select id="modalCircuit" name="circuit_id" required disabled class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                    <option value="">Select Region First</option>
                </select>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">School Name</label>
                <input type="text" id="schoolName" name="name" required 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none"
                       placeholder="e.g. Windhoek High School">
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">School Type</label>
                <select id="schoolType" name="type" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                    <option value="Primary">Primary</option>
                    <option value="Junior Secondary">Junior Secondary</option>
                    <option value="Senior Secondary">Senior Secondary</option>
                    <option value="Combined">Combined</option>
                </select>
            </div>

            <div class="flex justify-end gap-3 mt-6">
                <button type="button" onclick="closeModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg transition-colors">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-2">
                    <span id="submitBtnText">Create School</span>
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
            <h3 class="text-lg font-bold text-gray-900">Import Schools</h3>
            <button onclick="closeImportModal()" class="text-gray-400 hover:text-gray-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form id="importForm" onsubmit="handleImport(event)" class="p-6">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Region</label>
                <select id="importRegion" onchange="loadCircuitsForImport()" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                    <option value="">Select Region</option>
                    <?php foreach ($regions as $region): ?>
                        <option value="<?= $region['id'] ?>"><?= htmlspecialchars($region['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Circuit</label>
                <select id="importCircuit" name="circuit_id" required disabled class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                    <option value="">Select Region First</option>
                </select>
                <p class="mt-1 text-xs text-gray-500">All schools in the file will be added to this circuit</p>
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
                <p class="mt-2 text-xs text-gray-500">Format: Col A = Name, Col B = Type (Primary, etc.)</p>
            </div>
            <div class="flex justify-end gap-3 mt-6">
                <button type="button" onclick="closeImportModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg transition-colors">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                    <span id="importBtnText">Import Schools</span>
                    <div id="importSpinner" class="hidden animate-spin rounded-full h-4 w-4 border-b-2 border-white"></div>
                </button>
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
            loadSchools(); // Load all schools if region cleared
            return;
        }

        try {
            const response = await fetch(`<?= BASE_PATH ?>/api/admin/circuits.php?region_id=${regionId}`);
            const data = await response.json();
            
            circuitSelect.innerHTML = '<option value="">All Circuits</option>';
            if (data.success && data.data.length > 0) {
                data.data.forEach(circuit => {
                    circuitSelect.innerHTML += `<option value="${circuit.id}">${circuit.name}</option>`;
                });
                circuitSelect.disabled = false;
            } else {
                circuitSelect.innerHTML = '<option value="">No circuits found</option>';
                circuitSelect.disabled = true;
            }
            loadSchools(); // Reload schools for selected region
        } catch (error) {
            console.error('Error loading circuits:', error);
        }
    }

    async function loadCircuitsForModal(selectedCircuitId = null) {
        const regionId = document.getElementById('modalRegion').value;
        const circuitSelect = document.getElementById('modalCircuit');
        
        if (!regionId) {
            circuitSelect.innerHTML = '<option value="">Select Region First</option>';
            circuitSelect.disabled = true;
            return;
        }

        try {
            const response = await fetch(`<?= BASE_PATH ?>/api/admin/circuits.php?region_id=${regionId}`);
            const data = await response.json();
            
            circuitSelect.innerHTML = '<option value="">Select Circuit</option>';
            if (data.success && data.data.length > 0) {
                data.data.forEach(circuit => {
                    const selected = selectedCircuitId == circuit.id ? 'selected' : '';
                    circuitSelect.innerHTML += `<option value="${circuit.id}" ${selected}>${circuit.name}</option>`;
                });
                circuitSelect.disabled = false;
            } else {
                circuitSelect.innerHTML = '<option value="">No circuits found</option>';
                circuitSelect.disabled = true;
            }
        } catch (error) {
            console.error('Error loading circuits:', error);
        }
    }

    async function loadCircuitsForImport() {
        const regionId = document.getElementById('importRegion').value;
        const circuitSelect = document.getElementById('importCircuit');
        
        if (!regionId) {
            circuitSelect.innerHTML = '<option value="">Select Region First</option>';
            circuitSelect.disabled = true;
            return;
        }

        try {
            const response = await fetch(`<?= BASE_PATH ?>/api/admin/circuits.php?region_id=${regionId}`);
            const data = await response.json();
            
            circuitSelect.innerHTML = '<option value="">Select Circuit</option>';
            if (data.success && data.data.length > 0) {
                data.data.forEach(circuit => {
                    circuitSelect.innerHTML += `<option value="${circuit.id}">${circuit.name}</option>`;
                });
                circuitSelect.disabled = false;
            } else {
                circuitSelect.innerHTML = '<option value="">No circuits found</option>';
                circuitSelect.disabled = true;
            }
        } catch (error) {
            console.error('Error loading circuits:', error);
        }
    }

    async function loadSchools() {
        const regionId = document.getElementById('regionFilter').value;
        const circuitId = document.getElementById('circuitFilter').value;
        const tbody = document.getElementById('schools-table-body');
        
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="px-6 py-12 text-center">
                    <div class="flex justify-center">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
                    </div>
                </td>
            </tr>
        `;

        try {
            let url = '<?= BASE_PATH ?>/api/admin/schools.php';
            const params = new URLSearchParams();
            if (regionId) params.append('region_id', regionId);
            if (circuitId) params.append('circuit_id', circuitId);
            
            if (params.toString()) url += '?' + params.toString();
                
            const response = await fetch(url);
            const data = await response.json();
            
            tbody.innerHTML = '';
            
            if (data.success && data.data.length > 0) {
                allSchools = data.data;
                renderTable(allSchools);
            } else {
                allSchools = [];
                tbody.innerHTML = '<tr><td colspan="6" class="px-6 py-4 text-center text-gray-500">No schools found</td></tr>';
            }
            document.getElementById('showingText').textContent = `Showing ${allSchools.length} schools`;
        } catch (error) {
            console.error('Error loading schools:', error);
            tbody.innerHTML = '<tr><td colspan="6" class="px-6 py-4 text-center text-red-500">Error loading data</td></tr>';
        }
    }

    function renderTable(schools) {
        const tbody = document.getElementById('schools-table-body');
        tbody.innerHTML = '';
        
        if (schools.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="px-6 py-4 text-center text-gray-500">No matching schools found</td></tr>';
            return;
        }

        schools.forEach(school => {
            const row = `
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">#${school.id}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${school.name}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                        <span class="px-2 py-1 bg-blue-50 text-blue-700 rounded-md text-xs font-medium">${school.type}</span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${school.circuit_name}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${school.region_name}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <button onclick="editSchool(${school.id}, '${school.name}', '${school.type}', ${school.circuit_id}, ${school.region_id})" class="text-blue-600 hover:text-blue-900 mr-3">
                            <i data-lucide="edit-2" class="w-4 h-4"></i>
                        </button>
                        <button onclick="deleteSchool(${school.id})" class="text-red-600 hover:text-red-900">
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
        const filtered = allSchools.filter(school => 
            school.name.toLowerCase().includes(searchTerm) || 
            school.circuit_name.toLowerCase().includes(searchTerm) ||
            school.region_name.toLowerCase().includes(searchTerm)
        );
        renderTable(filtered);
    }

    function openCreateModal() {
        isEditing = false;
        document.getElementById('modalTitle').textContent = 'Add School';
        document.getElementById('submitBtnText').textContent = 'Create School';
        document.getElementById('schoolForm').reset();
        document.getElementById('schoolId').value = '';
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
        
        // Load circuits and select the correct one
        loadCircuitsForModal(circuitId);
        
        document.getElementById('schoolModal').classList.remove('hidden');
        document.getElementById('schoolModal').classList.add('flex');
    }

    function closeModal() {
        document.getElementById('schoolModal').classList.add('hidden');
        document.getElementById('schoolModal').classList.remove('flex');
    }

    async function handleSchoolSubmit(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        const btn = form.querySelector('button[type="submit"]');
        const spinner = document.getElementById('submitSpinner');
        
        btn.disabled = true;
        spinner.classList.remove('hidden');

        try {
            const url = isEditing ? '<?= BASE_PATH ?>/api/admin/schools/update.php' : '<?= BASE_PATH ?>/api/admin/schools/create.php';
            const response = await fetch(url, {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                closeModal();
                loadSchools();
            } else {
                alert(result.message || 'An error occurred');
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Failed to save school');
        } finally {
            btn.disabled = false;
            spinner.classList.add('hidden');
        }
    }

    async function deleteSchool(id) {
        if (!confirm('Are you sure you want to delete this school?')) return;

        try {
            const response = await fetch('<?= BASE_PATH ?>/api/admin/schools/delete.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ id })
            });
            
            const result = await response.json();
            
            if (result.success) {
                loadSchools();
            } else {
                alert(result.message || 'Failed to delete school');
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
            const response = await fetch('<?= BASE_PATH ?>/api/admin/schools/import.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                closeImportModal();
                loadSchools();
                alert(`Successfully imported ${result.count} schools`);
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
    loadSchools();
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_new.php';
?>
