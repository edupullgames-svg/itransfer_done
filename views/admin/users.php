<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

// Ensure Admin Access
if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$currentUser = Auth::user();
$isSuperAdmin = $currentUser['role'] === 'super_admin' || $currentUser['email'] === 'admin@itransfernamibia.com';

// Page Configuration
$pageTitle = "User Management";
$pageSubtitle = "Manage teachers, HODs, principals, and administrative officers";
$pageActions = '
    <div class="flex flex-wrap gap-2 items-center">
        <input type="text" id="searchInput" onkeyup="debounceSearch()" placeholder="Search users..." class="px-4 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none min-w-[200px]">
        
        <select id="filterSelect" onchange="loadUsers()" class="px-4 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
            <option value="all">All Status</option>
            <option value="pending">Pending Approval</option>
            <option value="approved">Approved</option>
            <option value="rejected">Rejected</option>
        </select>

        <select id="roleSelect" onchange="loadUsers()" class="px-4 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
            <option value="all">All Roles</option>
            <option value="teacher">Teachers</option>
            <option value="hod">HODs</option>
            <option value="principal">Principals</option>
            <option value="secretary">Secretaries</option>
            <option value="sales_admin">Sales Admins</option>
            <option value="admin">Admins</option>
        </select>

        <div class="relative">
            <button onclick="toggleExportMenu()" class="flex items-center gap-2 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors shadow-sm">
                <i data-lucide="download" class="w-4 h-4"></i>
                <span class="hidden sm:inline">Export</span>
                <i data-lucide="chevron-down" class="w-4 h-4"></i>
            </button>
            <div id="exportMenu" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-200 z-50">
                <button onclick="exportUsers(\'csv\')" class="w-full px-4 py-3 text-left text-sm hover:bg-gray-50 flex items-center gap-2">
                    <i data-lucide="file-text" class="w-4 h-4 text-green-600"></i>
                    Export as CSV
                </button>
                <button onclick="exportUsers(\'excel\')" class="w-full px-4 py-3 text-left text-sm hover:bg-gray-50 flex items-center gap-2 border-t">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4 text-green-600"></i>
                    Export as Excel
                </button>
            </div>
        </div>

        <button onclick="openCreateUserModal()" class="flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors shadow-sm whitespace-nowrap">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span class="hidden sm:inline">Add User</span>
        </button>
    </div>
';

ob_start();
?>

<!-- Add super admin indicator badge -->
<?php if ($isSuperAdmin): ?>
<div class="mb-4 bg-purple-50 border border-purple-200 rounded-lg p-3 flex items-center gap-2">
    <i data-lucide="shield-check" class="w-5 h-5 text-purple-600"></i>
    <span class="text-sm font-medium text-purple-800">Super Admin Mode - Full user management access</span>
</div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <!-- Bulk actions bar -->
    <div id="bulkActionsBar" class="hidden bg-blue-50 border-b border-blue-200 px-6 py-3">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <span class="text-sm font-medium text-blue-800">
                    <span id="selectedCount">0</span> users selected
                </span>
            </div>
            <div class="flex items-center gap-2">
                <button onclick="bulkApprove()" class="px-3 py-1.5 bg-green-600 text-white text-sm rounded-lg hover:bg-green-700 transition-colors">
                    <i data-lucide="check" class="w-4 h-4 inline mr-1"></i> Approve
                </button>
                <button onclick="bulkSuspend()" class="px-3 py-1.5 bg-amber-600 text-white text-sm rounded-lg hover:bg-amber-700 transition-colors">
                    <i data-lucide="pause" class="w-4 h-4 inline mr-1"></i> Suspend
                </button>
                <?php if ($isSuperAdmin): ?>
                <button onclick="bulkDelete()" class="px-3 py-1.5 bg-red-600 text-white text-sm rounded-lg hover:bg-red-700 transition-colors">
                    <i data-lucide="trash-2" class="w-4 h-4 inline mr-1"></i> Delete
                </button>
                <?php endif; ?>
                <button onclick="clearSelection()" class="px-3 py-1.5 bg-gray-200 text-gray-700 text-sm rounded-lg hover:bg-gray-300 transition-colors">
                    Cancel
                </button>
            </div>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left">
                        <input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll()" class="w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plan</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody id="usersTableBody" class="bg-white divide-y divide-gray-200">
                <tr>
                    <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                        <div class="flex justify-center items-center gap-2">
                            <div class="animate-spin rounded-full h-5 w-5 border-b-2 border-blue-600"></div>
                            Loading users...
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination controls -->
    <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex flex-col sm:flex-row justify-between items-center gap-4">
        <span class="text-sm text-gray-500" id="resultCount">Loading stats...</span>
        <div class="flex items-center gap-2">
            <button id="prevPageBtn" onclick="changePage(-1)" disabled class="px-3 py-1.5 text-sm bg-white border border-gray-300 rounded-lg hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                <i data-lucide="chevron-left" class="w-4 h-4 inline"></i> Previous
            </button>
            <span id="pageInfo" class="text-sm text-gray-600 px-3">Page 1</span>
            <button id="nextPageBtn" onclick="changePage(1)" class="px-3 py-1.5 text-sm bg-white border border-gray-300 rounded-lg hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                Next <i data-lucide="chevron-right" class="w-4 h-4 inline"></i>
            </button>
        </div>
    </div>
</div>

<!-- Create User Modal -->
<div id="createUserModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 backdrop-blur-sm">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md mx-4 transform transition-all scale-100">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50 rounded-t-xl">
            <h3 class="text-lg font-bold text-gray-900">Add New User</h3>
            <button onclick="closeCreateUserModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form id="createUserForm" onsubmit="handleCreateUser(event)" class="p-6 space-y-4 max-h-[80vh] overflow-y-auto">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Full Name *</label>
                <input type="text" name="name" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none transition-shadow">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email Address *</label>
                <input type="email" name="email" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none transition-shadow">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Password *</label>
                <input type="password" name="password" required minlength="6" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none transition-shadow">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                <input type="tel" name="phone" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none transition-shadow">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Role *</label>
                    <select name="role" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none transition-shadow bg-white">
                        <option value="teacher">Teacher</option>
                        <option value="hod">HOD</option>
                        <option value="principal">Principal</option>
                        <option value="secretary">Secretary</option>
                        <option value="sales_admin">Sales Admin</option>
                        <?php if ($isSuperAdmin): ?>
                        <option value="admin">Admin</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Plan</label>
                    <select name="plan" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none transition-shadow bg-white">
                        <option value="free">Free</option>
                        <option value="standard">Standard</option>
                        <option value="premium">Premium</option>
                        <option value="ultimate">Ultimate</option>
                    </select>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <input type="checkbox" name="auto_approve" id="auto_approve" class="w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                <label for="auto_approve" class="text-sm text-gray-700">Auto-approve this user</label>
            </div>
            
            <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-100">
                <button type="button" onclick="closeCreateUserModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg transition-colors">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors shadow-sm">Create User</button>
            </div>
        </form>
    </div>
</div>

<!-- Quick Edit Modal -->
<div id="quickEditModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 backdrop-blur-sm">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-lg mx-4">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-gradient-to-r from-blue-600 to-indigo-600 rounded-t-xl">
            <h3 class="text-lg font-bold text-white">Quick Edit User</h3>
            <button onclick="closeQuickEditModal()" class="text-white/80 hover:text-white transition-colors">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form id="quickEditForm" onsubmit="handleQuickEdit(event)" class="p-6 space-y-4">
            <input type="hidden" id="quickEdit_userId" name="id">
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                    <input type="text" id="quickEdit_name" name="name" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                    <input type="email" id="quickEdit_email" name="email" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                    <select id="quickEdit_role" name="role" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                        <option value="teacher">Teacher</option>
                        <option value="hod">HOD</option>
                        <option value="principal">Principal</option>
                        <option value="secretary">Secretary</option>
                        <option value="sales_admin">Sales Admin</option>
                        <?php if ($isSuperAdmin): ?>
                        <option value="admin">Admin</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Approval Status</label>
                    <select id="quickEdit_approval" name="approval_status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Account Status</label>
                    <select id="quickEdit_status" name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                        <option value="active">Active</option>
                        <option value="pending">Pending</option>
                        <option value="banned">Banned</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Subscription Plan</label>
                    <select id="quickEdit_plan" name="subscription_plan" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                        <option value="free">Free</option>
                        <option value="standard">Standard</option>
                        <option value="premium">Premium</option>
                        <option value="ultimate">Ultimate</option>
                    </select>
                </div>
            </div>
            
            <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-100">
                <button type="button" onclick="closeQuickEditModal()" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg transition-colors">Cancel</button>
                <a id="quickEdit_viewFull" href="#" class="px-4 py-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors">Full Profile</a>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors shadow-sm">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';
const IS_SUPER_ADMIN = <?= $isSuperAdmin ? 'true' : 'false' ?>;

let currentPage = 1;
let totalPages = 1;
let perPage = 20;
let selectedUsers = new Set();
let allUsers = [];
let searchTimeout = null;

function debounceSearch() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        currentPage = 1;
        loadUsers();
    }, 300);
}

async function loadUsers() {
    const search = document.getElementById('searchInput').value;
    const filter = document.getElementById('filterSelect').value;
    const role = document.getElementById('roleSelect').value;
    const t = Date.now();
    
    let url = `${BASE_PATH}/api/admin/users.php?t=${t}&page=${currentPage}&per_page=${perPage}`;
    if (search) url += `&search=${encodeURIComponent(search)}`;
    if (filter !== 'all') url += `&status=${filter}`;
    if (role !== 'all') url += `&role=${role}`;
    
    try {
        const response = await fetch(url);
        const result = await response.json();
        
        if (!result.success && result.message) {
            throw new Error(result.message);
        }
        
        const users = result.data || [];
        allUsers = users;
        
        totalPages = result.total_pages || Math.ceil((result.total || users.length) / perPage) || 1;
        updatePaginationUI();

        const tbody = document.getElementById('usersTableBody');
        tbody.innerHTML = '';
        
        if (users.length > 0) {
            document.getElementById('resultCount').textContent = `Showing ${users.length} of ${result.total || users.length} users`;
            
            users.forEach(user => {
                const statusClass = getStatusClass(user.approval_status);
                const roleClass = getRoleClass(user.role);
                const planClass = getPlanClass(user.subscription_plan || user.selected_package || 'free');
                const isChecked = selectedUsers.has(user.id) ? 'checked' : '';
                const canEdit = IS_SUPER_ADMIN || (user.role !== 'admin' && user.role !== 'super_admin');
                
                const row = document.createElement('tr');
                row.className = 'hover:bg-gray-50 transition-colors group';
                row.innerHTML = `
                    <td class="px-4 py-4">
                        <input type="checkbox" data-user-id="${user.id}" ${isChecked} 
                            ${canEdit ? `onchange="toggleUserSelection(${user.id})"` : 'disabled'} 
                            class="user-checkbox w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 ${!canEdit ? 'opacity-50' : ''}">
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex items-center">
                            <div class="h-10 w-10 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center text-white font-bold text-sm shadow-sm">
                                ${(user.name || 'U').charAt(0).toUpperCase()}
                            </div>
                            <div class="ml-4">
                                <div class="text-sm font-medium text-gray-900">${escapeHtml(user.name || 'Unknown')}</div>
                                <div class="text-sm text-gray-500">${escapeHtml(user.email || '')}</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full border ${roleClass}">
                            ${formatRole(user.role)}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-medium rounded-full ${planClass}">
                            ${ucfirst(user.subscription_plan || user.selected_package || 'Free')}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full border ${statusClass}">
                            ${ucfirst(user.approval_status || 'pending')}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        ${formatDate(user.created_at)}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <div class="flex justify-end gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                            ${canEdit ? `
                            <button onclick="openQuickEditModal(${user.id})" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Quick Edit">
                                <i data-lucide="edit-2" class="w-4 h-4"></i>
                            </button>
                            ` : ''}
                            <a href="${BASE_PATH}/admin/user/${user.id}" class="p-2 text-gray-600 hover:bg-gray-100 rounded-lg transition-colors" title="View Profile">
                                <i data-lucide="eye" class="w-4 h-4"></i>
                            </a>
                            ${canEdit && IS_SUPER_ADMIN ? `
                            <button onclick="deleteUser(${user.id}, '${escapeHtml(user.name)}')" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Delete">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                            ` : ''}
                        </div>
                    </td>
                `;
                tbody.appendChild(row);
            });
            
            lucide.createIcons();
        } else {
            document.getElementById('resultCount').textContent = 'No users found';
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                        <i data-lucide="users" class="w-12 h-12 mx-auto mb-3 text-gray-300"></i>
                        <p class="font-medium">No users found</p>
                        <p class="text-sm">Try adjusting your search or filters</p>
                    </td>
                </tr>
            `;
            lucide.createIcons();
        }
    } catch (error) {
        console.error('Error loading users:', error);
        showToast('Failed to load users: ' + error.message, 'error');
    }
}

function updatePaginationUI() {
    document.getElementById('pageInfo').textContent = `Page ${currentPage} of ${totalPages}`;
    document.getElementById('prevPageBtn').disabled = currentPage <= 1;
    document.getElementById('nextPageBtn').disabled = currentPage >= totalPages;
}

function changePage(delta) {
    const newPage = currentPage + delta;
    if (newPage >= 1 && newPage <= totalPages) {
        currentPage = newPage;
        loadUsers();
    }
}

function toggleSelectAll() {
    const isChecked = document.getElementById('selectAllCheckbox').checked;
    const checkboxes = document.querySelectorAll('.user-checkbox:not(:disabled)');
    
    checkboxes.forEach(cb => {
        cb.checked = isChecked;
        const userId = parseInt(cb.dataset.userId);
        if (isChecked) {
            selectedUsers.add(userId);
        } else {
            selectedUsers.delete(userId);
        }
    });
    
    updateBulkActionsBar();
}

function toggleUserSelection(userId) {
    if (selectedUsers.has(userId)) {
        selectedUsers.delete(userId);
    } else {
        selectedUsers.add(userId);
    }
    updateBulkActionsBar();
}

function updateBulkActionsBar() {
    const bar = document.getElementById('bulkActionsBar');
    const count = selectedUsers.size;
    
    if (count > 0) {
        bar.classList.remove('hidden');
        document.getElementById('selectedCount').textContent = count;
    } else {
        bar.classList.add('hidden');
    }
}

function clearSelection() {
    selectedUsers.clear();
    document.querySelectorAll('.user-checkbox').forEach(cb => cb.checked = false);
    document.getElementById('selectAllCheckbox').checked = false;
    updateBulkActionsBar();
}

async function bulkApprove() {
    if (selectedUsers.size === 0) return;
    if (!confirm(`Approve ${selectedUsers.size} selected users?`)) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/users/bulk.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'approve', user_ids: Array.from(selectedUsers) })
        });
        const result = await response.json();
        
        if (result.success) {
            showToast(`${selectedUsers.size} users approved`, 'success');
            clearSelection();
            loadUsers();
        } else {
            throw new Error(result.message);
        }
    } catch (error) {
        showToast(error.message, 'error');
    }
}

async function bulkSuspend() {
    if (selectedUsers.size === 0) return;
    if (!confirm(`Suspend ${selectedUsers.size} selected users?`)) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/users/bulk.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'suspend', user_ids: Array.from(selectedUsers) })
        });
        const result = await response.json();
        
        if (result.success) {
            showToast(`${selectedUsers.size} users suspended`, 'success');
            clearSelection();
            loadUsers();
        } else {
            throw new Error(result.message);
        }
    } catch (error) {
        showToast(error.message, 'error');
    }
}

async function bulkDelete() {
    if (!IS_SUPER_ADMIN) {
        showToast('Only super admin can delete users', 'error');
        return;
    }
    if (selectedUsers.size === 0) return;
    if (!confirm(`DELETE ${selectedUsers.size} users? This cannot be undone!`)) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/users/bulk.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'delete', user_ids: Array.from(selectedUsers) })
        });
        const result = await response.json();
        
        if (result.success) {
            showToast(`${selectedUsers.size} users deleted`, 'success');
            clearSelection();
            loadUsers();
        } else {
            throw new Error(result.message);
        }
    } catch (error) {
        showToast(error.message, 'error');
    }
}

async function deleteUser(userId, userName) {
    if (!IS_SUPER_ADMIN) {
        showToast('Only super admin can delete users', 'error');
        return;
    }
    if (!confirm(`Delete user "${userName}"? This cannot be undone!`)) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/users/delete.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: userId })
        });
        const result = await response.json();
        
        if (result.success) {
            showToast('User deleted', 'success');
            loadUsers();
        } else {
            throw new Error(result.message);
        }
    } catch (error) {
        showToast(error.message, 'error');
    }
}

function openCreateUserModal() {
    document.getElementById('createUserModal').classList.remove('hidden');
    document.getElementById('createUserModal').classList.add('flex');
}

function closeCreateUserModal() {
    document.getElementById('createUserModal').classList.add('hidden');
    document.getElementById('createUserModal').classList.remove('flex');
    document.getElementById('createUserForm').reset();
}

async function handleCreateUser(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());
    data.auto_approve = form.auto_approve.checked;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/users/create.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await response.json();
        
        if (result.success) {
            showToast('User created successfully', 'success');
            closeCreateUserModal();
            loadUsers();
        } else {
            throw new Error(result.message);
        }
    } catch (error) {
        showToast(error.message, 'error');
    }
}

function openQuickEditModal(userId) {
    const user = allUsers.find(u => u.id === userId);
    if (!user) return;
    
    document.getElementById('quickEdit_userId').value = user.id;
    document.getElementById('quickEdit_name').value = user.name || '';
    document.getElementById('quickEdit_email').value = user.email || '';
    document.getElementById('quickEdit_role').value = user.role || 'teacher';
    document.getElementById('quickEdit_approval').value = user.approval_status || 'pending';
    document.getElementById('quickEdit_status').value = user.status || 'active';
    document.getElementById('quickEdit_plan').value = user.subscription_plan || user.selected_package || 'free';
    document.getElementById('quickEdit_viewFull').href = `${BASE_PATH}/admin/user/${user.id}`;
    
    document.getElementById('quickEditModal').classList.remove('hidden');
    document.getElementById('quickEditModal').classList.add('flex');
}

function closeQuickEditModal() {
    document.getElementById('quickEditModal').classList.add('hidden');
    document.getElementById('quickEditModal').classList.remove('flex');
}

async function handleQuickEdit(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/users/update.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await response.json();
        
        if (result.success) {
            showToast('User updated successfully', 'success');
            closeQuickEditModal();
            loadUsers();
        } else {
            throw new Error(result.message);
        }
    } catch (error) {
        showToast(error.message, 'error');
    }
}

function toggleExportMenu() {
    document.getElementById('exportMenu').classList.toggle('hidden');
}

function exportUsers(format) {
    const search = document.getElementById('searchInput').value;
    const status = document.getElementById('filterSelect').value;
    const role = document.getElementById('roleSelect').value;
    
    let url = `${BASE_PATH}/api/admin/users/export.php?format=${format}`;
    if (search) url += `&search=${encodeURIComponent(search)}`;
    if (status !== 'all') url += `&status=${status}`;
    if (role !== 'all') url += `&role=${role}`;
    
    window.location.href = url;
    document.getElementById('exportMenu').classList.add('hidden');
}

// Helper functions
function getStatusClass(status) {
    const classes = {
        'approved': 'bg-green-100 text-green-800 border-green-200',
        'pending': 'bg-yellow-100 text-yellow-800 border-yellow-200',
        'rejected': 'bg-red-100 text-red-800 border-red-200'
    };
    return classes[status] || classes['pending'];
}

function getRoleClass(role) {
    const classes = {
        'super_admin': 'bg-purple-100 text-purple-800 border-purple-200',
        'admin': 'bg-purple-100 text-purple-800 border-purple-200',
        'sales_admin': 'bg-pink-100 text-pink-800 border-pink-200',
        'principal': 'bg-blue-100 text-blue-800 border-blue-200',
        'hod': 'bg-indigo-100 text-indigo-800 border-indigo-200',
        'secretary': 'bg-cyan-100 text-cyan-800 border-cyan-200',
        'teacher': 'bg-gray-100 text-gray-800 border-gray-200'
    };
    return classes[role] || classes['teacher'];
}

function getPlanClass(plan) {
    const classes = {
        'ultimate': 'bg-amber-100 text-amber-800',
        'premium': 'bg-amber-100 text-amber-800',
        'standard': 'bg-blue-100 text-blue-800',
        'free': 'bg-gray-100 text-gray-600'
    };
    return classes[plan?.toLowerCase()] || classes['free'];
}

function formatRole(role) {
    const names = {
        'super_admin': 'Super Admin',
        'admin': 'Admin',
        'sales_admin': 'Sales Admin',
        'principal': 'Principal',
        'hod': 'HOD',
        'secretary': 'Secretary',
        'teacher': 'Teacher'
    };
    return names[role] || ucfirst(role);
}

function formatDate(dateStr) {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('en-ZA', { 
        year: 'numeric', month: 'short', day: 'numeric' 
    });
}

function ucfirst(str) {
    return str ? str.charAt(0).toUpperCase() + str.slice(1) : '';
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text || '';
    return div.innerHTML;
}

function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `fixed bottom-5 right-5 px-5 py-3 rounded-xl shadow-xl z-50 flex items-center gap-2 ${type === 'success' ? 'bg-green-500' : 'bg-red-500'} text-white`;
    toast.innerHTML = `
        <i data-lucide="${type === 'success' ? 'check-circle' : 'alert-circle'}" class="w-5 h-5"></i>
        <span>${message}</span>
    `;
    document.body.appendChild(toast);
    lucide.createIcons();
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.3s';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Close menus on click outside
document.addEventListener('click', (e) => {
    if (!e.target.closest('#exportMenu') && !e.target.closest('[onclick*="toggleExportMenu"]')) {
        document.getElementById('exportMenu').classList.add('hidden');
    }
});

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    loadUsers();
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/admin_new.php';
?>
