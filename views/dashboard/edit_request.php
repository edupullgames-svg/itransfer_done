<?php 
/**
 * Edit Transfer Request Page
 * Full CRUD support with destination editing, urgency, transfer_type, and reason
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

requireLogin();

$user = Auth::user();
$userId = $user['id'];
$requestId = $_GET['id'] ?? null;

if (!$requestId) {
    header('Location: ' . BASE_PATH . '/dashboard/requests');
    exit;
}

// Verify ownership
try {
    $stmt = $pdo->prepare("SELECT user_id FROM transfer_requests WHERE id = ?");
    $stmt->execute([$requestId]);
    $request = $stmt->fetch();
    
    if (!$request || $request['user_id'] != $userId) {
        header('Location: ' . BASE_PATH . '/dashboard/requests');
        exit;
    }
} catch (Exception $e) {
    header('Location: ' . BASE_PATH . '/dashboard/requests');
    exit;
}

require_once __DIR__ . '/../partials/header.php'; 
?>

<div class="min-h-screen bg-gray-50 pt-8 pb-24 lg:pb-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-8">
            <a href="<?= BASE_PATH ?>/dashboard/requests" class="text-gray-500 hover:text-gray-700 flex items-center gap-2 mb-4 group transition">
                <i data-lucide="arrow-left" class="w-4 h-4 group-hover:-translate-x-1 transition-transform"></i> 
                <span class="font-medium">Back to My Requests</span>
            </a>
            <h1 class="text-3xl font-bold text-gray-900">Edit Transfer Request</h1>
            <p class="text-gray-600 mt-2">Update your transfer request details</p>
        </div>

        <!-- Loading State -->
        <div id="loading-state" class="bg-white rounded-2xl shadow-lg border border-gray-100 p-12 text-center">
            <div class="animate-spin rounded-full h-10 w-10 border-b-2 border-blue-600 mx-auto mb-4"></div>
            <p class="text-gray-500">Loading request details...</p>
        </div>

        <!-- Edit Form (hidden until data loads) -->
        <div id="edit-form-container" class="hidden">
            <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
                <!-- Current Location Display -->
                <div class="bg-gradient-to-r from-blue-600 to-indigo-600 p-6 text-white">
                    <h2 class="text-lg font-bold mb-2">Current Position</h2>
                    <div class="grid grid-cols-3 gap-4 text-sm">
                        <div>
                            <p class="text-blue-200 text-xs uppercase">School</p>
                            <p id="current-school" class="font-semibold">-</p>
                        </div>
                        <div>
                            <p class="text-blue-200 text-xs uppercase">Circuit</p>
                            <p id="current-circuit" class="font-semibold">-</p>
                        </div>
                        <div>
                            <p class="text-blue-200 text-xs uppercase">Region</p>
                            <p id="current-region" class="font-semibold">-</p>
                        </div>
                    </div>
                </div>

                <form id="edit-request-form" class="p-8 space-y-8">
                    <input type="hidden" id="request_id" value="<?= htmlspecialchars($requestId) ?>">

                    <!-- Desired Destination -->
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                            <div class="bg-green-100 p-2 rounded-lg text-green-600">
                                <i data-lucide="navigation" class="w-5 h-5"></i>
                            </div>
                            Desired Destination
                        </h3>
                        <div class="grid md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Preferred Region <span class="text-red-500">*</span></label>
                                <select id="dest_region" name="destinations[0][region_id]" required
                                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-gray-50">
                                    <option value="">Select Region</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Preferred Circuit</label>
                                <select id="dest_circuit" name="destinations[0][circuit_id]" disabled
                                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-blue-500 focus:border-blue-500 bg-gray-50">
                                    <option value="">Select Region First</option>
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Destination School Name</label>
                                <input type="text" id="destination_school" name="destination_school" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-gray-50"
                                    placeholder="Enter preferred school name">
                            </div>
                        </div>
                    </div>

                    <!-- Urgency and Transfer Type section -->
                    <div class="border-t border-gray-100 pt-8">
                        <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                            <div class="bg-orange-100 p-2 rounded-lg text-orange-600">
                                <i data-lucide="zap" class="w-5 h-5"></i>
                            </div>
                            Transfer Preferences
                        </h3>
                        <div class="grid md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Urgency Level</label>
                                <select id="urgency" name="urgency"
                                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-gray-50">
                                    <option value="normal">Normal - No rush</option>
                                    <option value="urgent">Urgent - ASAP</option>
                                    <option value="flexible">Flexible - Anytime</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Transfer Type</label>
                                <select id="transfer_type" name="transfer_type"
                                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-gray-50">
                                    <option value="either">Either - Mutual or One-way</option>
                                    <option value="mutual">Mutual Exchange Only</option>
                                    <option value="one_way">One-way Only</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Subjects & Grades -->
                    <div class="border-t border-gray-100 pt-8">
                        <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                            <div class="bg-purple-100 p-2 rounded-lg text-purple-600">
                                <i data-lucide="book-open" class="w-5 h-5"></i>
                            </div>
                            Teaching Details
                        </h3>
                        <div class="grid md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Subjects</label>
                                <input type="text" id="subjects" name="subjects"
                                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-gray-50"
                                    placeholder="e.g., Mathematics, English">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Grades Taught</label>
                                <input type="text" id="grades" name="grades"
                                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-gray-50"
                                    placeholder="e.g., Grade 8-12">
                            </div>
                        </div>
                    </div>

                    <!-- Reason & Notes -->
                    <div class="border-t border-gray-100 pt-8">
                        <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                            <div class="bg-amber-100 p-2 rounded-lg text-amber-600">
                                <i data-lucide="file-text" class="w-5 h-5"></i>
                            </div>
                            Additional Information
                        </h3>
                        <div class="space-y-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Reason for Transfer <span class="text-red-500">*</span></label>
                                <textarea id="reason" name="reason" rows="3" required
                                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-gray-50 resize-none"
                                    placeholder="Explain why you want to transfer..."></textarea>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Additional Notes</label>
                                <textarea id="notes" name="notes" rows="3" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-gray-50 resize-none"
                                    placeholder="Any additional information..."></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="border-t border-gray-100 pt-8 flex flex-col sm:flex-row gap-4">
                        <button type="submit" id="save-btn" 
                            class="flex-1 px-6 py-4 bg-blue-600 text-white font-bold rounded-xl hover:bg-blue-700 transition flex items-center justify-center gap-2">
                            <i data-lucide="save" class="w-5 h-5"></i>
                            <span>Save Changes</span>
                        </button>
                        <button type="button" onclick="confirmDelete()" 
                            class="px-6 py-4 bg-red-50 text-red-600 font-bold rounded-xl hover:bg-red-100 transition flex items-center justify-center gap-2">
                            <i data-lucide="trash-2" class="w-5 h-5"></i>
                            <span>Delete Request</span>
                        </button>
                        <a href="<?= BASE_PATH ?>/dashboard/requests" 
                            class="px-6 py-4 bg-gray-100 text-gray-700 font-bold rounded-xl hover:bg-gray-200 transition text-center">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="delete-modal" class="fixed inset-0 z-50 hidden">
    <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" onclick="closeDeleteModal()"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-8 pointer-events-auto">
            <div class="text-center">
                <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="alert-triangle" class="w-8 h-8 text-red-600"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Delete Transfer Request?</h3>
                <p class="text-gray-600 mb-6">This action cannot be undone. Your transfer request will be permanently removed.</p>
                <div class="flex gap-3">
                    <button onclick="closeDeleteModal()" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 font-bold rounded-xl hover:bg-gray-200 transition">
                        Cancel
                    </button>
                    <button onclick="deleteRequest()" id="confirm-delete-btn" class="flex-1 px-4 py-3 bg-red-600 text-white font-bold rounded-xl hover:bg-red-700 transition">
                        Delete
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';
const requestId = '<?= htmlspecialchars($requestId) ?>';
let originalData = {};

document.addEventListener('DOMContentLoaded', async () => {
    await loadRegions();
    await loadRequestData();
    lucide.createIcons();
});

async function loadRegions() {
    try {
        const res = await fetch(`${BASE_PATH}/api/regions/all.php`);
        const data = await res.json();
        
        if (data.success) {
            const select = document.getElementById('dest_region');
            data.data.forEach(region => {
                const option = document.createElement('option');
                option.value = region.id;
                option.textContent = region.name;
                select.appendChild(option);
            });
        }
    } catch (error) {
        console.error('Error loading regions:', error);
    }
}

async function loadCircuits(regionId, selectedCircuitId = null) {
    const circuitSelect = document.getElementById('dest_circuit');
    circuitSelect.innerHTML = '<option value="">Loading...</option>';
    circuitSelect.disabled = true;
    
    if (!regionId) {
        circuitSelect.innerHTML = '<option value="">Select Region First</option>';
        return;
    }
    
    try {
        const res = await fetch(`${BASE_PATH}/api/circuits/by-region.php?region_id=${regionId}`);
        const data = await res.json();
        
        circuitSelect.innerHTML = '<option value="">Any Circuit</option>';
        
        if (data.success && data.data) {
            data.data.forEach(circuit => {
                const option = document.createElement('option');
                option.value = circuit.id;
                option.textContent = circuit.name;
                if (selectedCircuitId && circuit.id == selectedCircuitId) {
                    option.selected = true;
                }
                circuitSelect.appendChild(option);
            });
        }
        circuitSelect.disabled = false;
    } catch (error) {
        console.error('Error loading circuits:', error);
        circuitSelect.innerHTML = '<option value="">Failed to load</option>';
    }
}

async function loadRequestData() {
    try {
        const res = await fetch(`${BASE_PATH}/api/transfer/detail?id=${requestId}`);
        const data = await res.json();
        
        if (data.success && data.data) {
            const req = data.data;
            originalData = req;
            
            // Display current location
            document.getElementById('current-school').textContent = req.current_school || req.current_school_name || 'Not specified';
            document.getElementById('current-circuit').textContent = req.current_circuit || req.current_circuit_name || 'Not specified';
            document.getElementById('current-region').textContent = req.current_region || req.current_region_name || 'Not specified';
            
            document.getElementById('reason').value = req.reason || req.notes || '';
            document.getElementById('notes').value = req.notes || '';
            document.getElementById('grades').value = req.grades || '';
            document.getElementById('destination_school').value = req.desired_school || req.destination_school_name || '';
            document.getElementById('urgency').value = req.urgency || 'normal';
            document.getElementById('transfer_type').value = req.transfer_type || 'either';
            
            // Handle subjects
            if (req.subjects) {
                try {
                    const subjects = JSON.parse(req.subjects);
                    document.getElementById('subjects').value = Array.isArray(subjects) ? subjects.join(', ') : req.subjects;
                } catch (e) {
                    document.getElementById('subjects').value = req.subjects;
                }
            }
            
            const desiredRegionId = req.desired_region_id || 
                                   (req.destinations && req.destinations[0] ? req.destinations[0].region_id : null);
            const desiredCircuitId = req.desired_circuit_id ||
                                    (req.destinations && req.destinations[0] ? req.destinations[0].circuit_id : null);
            
            if (desiredRegionId) {
                document.getElementById('dest_region').value = desiredRegionId;
                await loadCircuits(desiredRegionId, desiredCircuitId);
            }
            
            // Show form, hide loading
            document.getElementById('loading-state').classList.add('hidden');
            document.getElementById('edit-form-container').classList.remove('hidden');
            lucide.createIcons();
        } else {
            showError('Failed to load request data');
        }
    } catch (error) {
        console.error('Error loading request:', error);
        showError('Failed to load request data');
    }
}

// Region change handler
document.getElementById('dest_region').addEventListener('change', function() {
    loadCircuits(this.value);
});

// Form submit handler
document.getElementById('edit-request-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const btn = document.getElementById('save-btn');
    const originalHTML = btn.innerHTML;
    btn.innerHTML = '<span class="animate-spin inline-block w-5 h-5 border-2 border-white border-t-transparent rounded-full"></span> Saving...';
    btn.disabled = true;
    
    const subjectsInput = document.getElementById('subjects').value;
    const subjects = subjectsInput ? subjectsInput.split(',').map(s => s.trim()) : [];
    
    const regionId = document.getElementById('dest_region').value;
    const circuitId = document.getElementById('dest_circuit').value;
    
    const data = {
        request_id: requestId,
        reason: document.getElementById('reason').value,
        notes: document.getElementById('notes').value,
        grades: document.getElementById('grades').value,
        subjects: subjects,
        urgency: document.getElementById('urgency').value,
        transfer_type: document.getElementById('transfer_type').value,
        destination_school: document.getElementById('destination_school').value,
        destinations: [{
            region_id: regionId || null,
            circuit_id: circuitId || null
        }]
    };
    
    try {
        const res = await fetch(`${BASE_PATH}/api/transfer/update.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        
        const result = await res.json();
        
        if (result.success) {
            showSuccess('Changes saved successfully!');
            setTimeout(() => {
                window.location.href = `${BASE_PATH}/dashboard/requests`;
            }, 1500);
        } else {
            showError(result.message || 'Failed to save changes');
            btn.innerHTML = originalHTML;
            btn.disabled = false;
        }
    } catch (error) {
        console.error('Save error:', error);
        showError('Failed to save changes. Please try again.');
        btn.innerHTML = originalHTML;
        btn.disabled = false;
    }
});

function confirmDelete() {
    document.getElementById('delete-modal').classList.remove('hidden');
    lucide.createIcons();
}

function closeDeleteModal() {
    document.getElementById('delete-modal').classList.add('hidden');
}

async function deleteRequest() {
    const btn = document.getElementById('confirm-delete-btn');
    btn.innerHTML = 'Deleting...';
    btn.disabled = true;
    
    try {
        const res = await fetch(`${BASE_PATH}/api/transfer/delete.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ request_id: requestId })
        });
        
        const result = await res.json();
        
        if (result.success) {
            showSuccess('Request deleted successfully');
            setTimeout(() => {
                window.location.href = `${BASE_PATH}/dashboard/requests`;
            }, 1500);
        } else {
            showError(result.message || 'Failed to delete request');
            btn.innerHTML = 'Delete';
            btn.disabled = false;
        }
    } catch (error) {
        console.error('Delete error:', error);
        showError('Failed to delete. Please try again.');
        btn.innerHTML = 'Delete';
        btn.disabled = false;
    }
}

function showSuccess(message) {
    const toast = document.createElement('div');
    toast.className = 'fixed bottom-4 right-4 z-50 px-6 py-4 bg-green-600 text-white rounded-xl shadow-lg font-medium';
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}

function showError(message) {
    const toast = document.createElement('div');
    toast.className = 'fixed bottom-4 right-4 z-50 px-6 py-4 bg-red-600 text-white rounded-xl shadow-lg font-medium';
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 5000);
}
</script>

<?php require_once __DIR__ . '/../partials/mobile-nav.php'; ?>
