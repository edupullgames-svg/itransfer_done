<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

// Ensure Admin Access
if (!Auth::check() || Auth::user()['role'] !== 'admin') {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$pageTitle = "Transfer Request Details";
$pageSubtitle = "View and manage transfer request information";
$pageActions = '
    <div class="flex gap-2">
        <a href="' . BASE_PATH . '/admin/transfers" class="flex items-center gap-2 px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Back
        </a>
        <button onclick="openEditModal()" class="flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
            <i data-lucide="edit-2" class="w-4 h-4"></i>
            Edit Request
        </button>
        <button onclick="deleteTransfer()" class="flex items-center gap-2 px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
            <i data-lucide="trash-2" class="w-4 h-4"></i>
            Delete Request
        </button>
    </div>
';

ob_start();
?>

<div id="transferDetailContent">
    <div class="flex justify-center items-center py-12">
        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
    </div>
</div>

<!-- Added Edit Modal -->
<div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl p-6 w-full max-w-md mx-4">
        <h3 class="text-lg font-bold mb-4">Edit Transfer Request</h3>
        <form id="editForm" onsubmit="updateTransfer(event)">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <select name="status" id="editStatus" class="w-full p-2 border rounded-lg">
                    <option value="pending">Pending</option>
                    <option value="active">Active</option>
                    <option value="matched">Matched</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">Admin Notes</label>
                <textarea name="notes" id="editNotes" rows="4" class="w-full p-2 border rounded-lg" placeholder="Internal notes..."></textarea>
            </div>
            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 text-gray-600 hover:bg-gray-100 rounded-lg">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
let requestId = new URLSearchParams(window.location.search).get('id');
let currentTransfer = null; // Store current transfer data

async function loadTransferDetail() {
    if (!requestId) {
        document.getElementById('transferDetailContent').innerHTML = `
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                Error: No Request ID provided
            </div>
        `;
        return;
    }

    try {
        const response = await fetch(`<?= BASE_PATH ?>/api/admin/transfer-detail.php?id=${requestId}`);
        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message || 'Failed to load transfer details');
        }

        const transfer = result.data;
        currentTransfer = transfer; // Save data for edit modal
        
        // Status Badge Color
        const statusColors = {
            'pending': 'bg-yellow-100 text-yellow-800 border-yellow-200',
            'matched': 'bg-green-100 text-green-800 border-green-200',
            'completed': 'bg-blue-100 text-blue-800 border-blue-200',
            'cancelled': 'bg-red-100 text-red-800 border-red-200',
            'active': 'bg-green-50 text-green-700 border-green-200'
        };
        const statusClass = statusColors[transfer.status] || 'bg-gray-100 text-gray-800';

        document.getElementById('transferDetailContent').innerHTML = `
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left Column: Request Overview -->
                <div class="lg:col-span-1 space-y-6">
                    <!-- User Card -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <h3 class="text-sm font-bold text-gray-500 uppercase mb-4">Requested By</h3>
                        <div class="flex items-center gap-4 mb-4">
                            <div class="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold text-lg">
                                ${transfer.user_name.charAt(0)}
                            </div>
                            <div>
                                <div class="font-bold text-gray-900">${transfer.user_name}</div>
                                <div class="text-sm text-gray-500 capitalize">${transfer.user_role}</div>
                            </div>
                        </div>
                        <div class="space-y-2 text-sm border-t border-gray-100 pt-4">
                            <div class="flex justify-between">
                                <span class="text-gray-500">Email:</span>
                                <a href="mailto:${transfer.user_email}" class="text-blue-600 hover:underline truncate max-w-[180px]">${transfer.user_email}</a>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Phone:</span>
                                <span class="text-gray-900">${transfer.user_phone || 'N/A'}</span>
                            </div>
                            <div class="mt-4 pt-2 text-center">
                                <a href="<?= BASE_PATH ?>/admin/user-detail?id=${transfer.user_id}" class="text-sm font-medium text-blue-600 hover:text-blue-800">
                                    View Full Profile →
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Current Location -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <h3 class="text-sm font-bold text-gray-500 uppercase mb-4">Current Position</h3>
                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs text-gray-400">Region</label>
                                <div class="font-medium text-gray-900">${transfer.current_region_name || 'Unknown Region'}</div>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-400">School</label>
                                <div class="font-medium text-gray-900">${transfer.current_school_name || 'Unknown School'}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Transfer Specifics -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Main Details -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <div class="flex justify-between items-start mb-6">
                            <div>
                                <h2 class="text-xl font-bold text-gray-900">Request #${transfer.id}</h2>
                                <p class="text-sm text-gray-500">Posted on ${new Date(transfer.created_at).toLocaleDateString()}</p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-sm font-semibold border ${statusClass} capitalize">
                                ${transfer.status}
                            </span>
                        </div>

                        <div class="grid md:grid-cols-2 gap-6 mb-6">
                            <!-- Destinations -->
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                                <h4 class="font-bold text-gray-700 mb-3 flex items-center gap-2">
                                    <i data-lucide="map-pin" class="w-4 h-4 text-blue-500"></i>
                                    Desired Destinations
                                </h4>
                                ${transfer.destinations && transfer.destinations.length > 0 ? 
                                    `<ul class="space-y-2">
                                        ${transfer.destinations.map(dest => `
                                            <li class="flex items-start gap-2 text-sm text-gray-700">
                                                <span class="text-blue-400">•</span>
                                                <span>
                                                    ${dest.school_name ? `<strong>${dest.school_name}</strong>` : ''} 
                                                    ${dest.circuit_name ? `(${dest.circuit_name})` : ''}
                                                    ${dest.region_name ? `<br><span class="text-gray-500 text-xs">${dest.region_name} Region</span>` : ''}
                                                </span>
                                            </li>
                                        `).join('')}
                                    </ul>` 
                                    : '<p class="text-sm text-gray-500 italic">No specific destinations listed.</p>'
                                }
                            </div>

                            <!-- Request Info -->
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                                <h4 class="font-bold text-gray-700 mb-3 flex items-center gap-2">
                                    <i data-lucide="info" class="w-4 h-4 text-blue-500"></i>
                                    Teaching Details
                                </h4>
                                <div class="space-y-3 text-sm">
                                    <div>
                                        <span class="text-gray-500">Grades:</span>
                                        <span class="text-gray-900 font-medium ml-1">${transfer.grades || 'Not specified'}</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-500">Subjects:</span>
                                        <span class="text-gray-900 font-medium ml-1">${transfer.subjects || 'Not specified'}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Notes Section -->
                        ${transfer.notes ? `
                            <div class="mt-6 pt-6 border-t border-gray-100">
                                <h4 class="font-bold text-gray-700 mb-2">Additional Notes</h4>
                                <p class="text-gray-600 text-sm leading-relaxed bg-yellow-50 p-3 rounded border border-yellow-100">
                                    "${transfer.notes}"
                                </p>
                            </div>
                        ` : ''}
                    </div>
                </div>
            </div>
        `;
        
        lucide.createIcons();
    } catch (error) {
        console.error('Error loading transfer:', error);
        document.getElementById('transferDetailContent').innerHTML = `
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                Failed to load details: ${error.message}
            </div>
        `;
    }
}

async function deleteTransfer() {
    if (!confirm('Are you sure you want to delete this transfer request? This cannot be undone.')) return;
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/transfer/delete.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ request_id: requestId })
        });
        
        const result = await response.json();
        if (result.success) {
            alert('Transfer request deleted.');
            window.location.href = '<?= BASE_PATH ?>/admin/transfers';
        } else {
            alert(result.message || 'Failed to delete');
        }
    } catch (error) {
        alert('Connection error');
    }
}

function openEditModal() {
    if (!currentTransfer) return;
    document.getElementById('editStatus').value = currentTransfer.status;
    document.getElementById('editNotes').value = currentTransfer.notes || '';
    document.getElementById('editModal').classList.remove('hidden');
    document.getElementById('editModal').classList.add('flex');
}

function closeEditModal() {
    document.getElementById('editModal').classList.add('hidden');
    document.getElementById('editModal').classList.remove('flex');
}

async function updateTransfer(e) {
    e.preventDefault();
    const status = document.getElementById('editStatus').value;
    const notes = document.getElementById('editNotes').value;

    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/transfers/update.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                id: requestId,
                status: status,
                notes: notes
            })
        });

        const result = await response.json();
        if (result.success) {
            alert('Transfer updated successfully');
            closeEditModal();
            loadTransferDetail(); // Reload to show changes
        } else {
            alert(result.message || 'Update failed');
        }
    } catch (error) {
        console.error('Error updating transfer:', error);
        alert('Connection error');
    }
}

// Initial load
loadTransferDetail();
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/admin_new.php';
?>
