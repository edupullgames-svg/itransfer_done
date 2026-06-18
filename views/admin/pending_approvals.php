<?php 
require_once __DIR__ . '/../../config.php';
requireLogin();
requireRole('admin');

$user = getCurrentUser();
require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen bg-gray-50 pt-8 pb-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-8 flex justify-between items-end">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Pending User Approvals</h1>
                <p class="text-gray-600 mt-2">Review and approve new user registrations</p>
            </div>
            <a href="<?= BASE_PATH ?>/admin/dashboard" class="inline-flex items-center text-blue-600 font-semibold hover:text-blue-800">
                <i data-lucide="arrow-left" class="w-5 h-5 mr-2"></i>
                Back to Dashboard
            </a>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-200 bg-gradient-to-r from-blue-50 to-purple-50">
                <div class="flex items-center gap-3">
                    <div class="p-3 bg-yellow-100 rounded-full">
                        <i data-lucide="clock" class="w-6 h-6 text-yellow-600"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Awaiting Review</h2>
                        <p class="text-sm text-gray-600">New users pending admin approval</p>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Package</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">School</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Registered</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200" id="pending-users-table">
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                <i data-lucide="loader" class="w-8 h-8 mx-auto animate-spin mb-2"></i>
                                <p>Loading pending users...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    async function loadPendingUsers() {
        try {
            const response = await fetch('<?= BASE_PATH ?>/api/admin/pending_users.php');
            const result = await response.json();
            
            const tbody = document.getElementById('pending-users-table');
            
            if (result.success && result.data.length > 0) {
                tbody.innerHTML = '';
                
                result.data.forEach(user => {
                    const packageBadge = user.selected_package === 'premium' 
                        ? '<span class="px-2 py-1 bg-blue-100 text-blue-800 text-xs font-semibold rounded-full">PREMIUM</span>'
                        : user.selected_package === 'ultimate'
                        ? '<span class="px-2 py-1 bg-purple-100 text-purple-800 text-xs font-semibold rounded-full">ULTIMATE</span>'
                        : '<span class="px-2 py-1 bg-gray-100 text-gray-800 text-xs font-semibold rounded-full">FREE</span>';
                    
                    const row = `
                        <tr class="hover:bg-gray-50" data-user-id="${user.id}">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">${user.name}</div>
                                <div class="text-xs text-gray-500">${user.phone || 'N/A'}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${user.email}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 capitalize">${user.role}</td>
                            <td class="px-6 py-4 whitespace-nowrap">${packageBadge}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">${user.current_school || 'Not specified'}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${new Date(user.created_at).toLocaleDateString()}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button onclick="approveUser(${user.id})" class="text-green-600 hover:text-green-900 mr-3 inline-flex items-center">
                                    <i data-lucide="check-circle" class="w-4 h-4 mr-1"></i>
                                    Approve
                                </button>
                                <button onclick="rejectUser(${user.id})" class="text-red-600 hover:text-red-900 inline-flex items-center">
                                    <i data-lucide="x-circle" class="w-4 h-4 mr-1"></i>
                                    Reject
                                </button>
                            </td>
                        </tr>
                    `;
                    tbody.innerHTML += row;
                });
                
                lucide.createIcons();
            } else {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                            <i data-lucide="check-circle-2" class="w-12 h-12 mx-auto text-green-500 mb-2"></i>
                            <p class="text-lg font-medium">No pending approvals</p>
                            <p class="text-sm">All caught up! Check back later for new registrations.</p>
                        </td>
                    </tr>
                `;
                lucide.createIcons();
            }
        } catch (error) {
            console.error('[v0] Error loading pending users:', error);
            document.getElementById('pending-users-table').innerHTML = `
                <tr>
                    <td colspan="7" class="px-6 py-8 text-center text-red-600">
                        <p>Error loading pending users. Please try again.</p>
                    </td>
                </tr>
            `;
        }
    }

    async function approveUser(userId) {
        if (!confirm('Are you sure you want to approve this user?')) return;
        
        try {
            const response = await fetch('<?= BASE_PATH ?>/api/admin/approve_user.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: userId })
            });
            
            const result = await response.json();
            
            if (result.success) {
                alert('User approved successfully! Approval email has been sent.');
                loadPendingUsers();
            } else {
                alert('Error: ' + result.message);
            }
        } catch (error) {
            console.error('[v0] Error approving user:', error);
            alert('An error occurred. Please try again.');
        }
    }

    async function rejectUser(userId) {
        const reason = prompt('Enter reason for rejection (optional):');
        if (reason === null) return; // User cancelled
        
        try {
            const response = await fetch('<?= BASE_PATH ?>/api/admin/approve_user.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    user_id: userId, 
                    action: 'reject',
                    reason: reason || 'Please contact support for more information.'
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                alert('User registration rejected. Notification email has been sent.');
                loadPendingUsers();
            } else {
                alert('Error: ' + result.message);
            }
        } catch (error) {
            console.error('[v0] Error rejecting user:', error);
            alert('An error occurred. Please try again.');
        }
    }

    loadPendingUsers();
    lucide.createIcons();
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
