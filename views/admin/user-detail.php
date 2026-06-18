<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/SchoolService.php';

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$schoolService = new SchoolService($pdo);
$regions = $schoolService->getAllRegions();
$circuits = $schoolService->getAllCircuits();
$schools = $schoolService->getAllSchools();

$pageTitle = "User Details";
$pageSubtitle = "Manage user profile, documents, and subscription";
$pageActions = '
    <div class="flex gap-2">
        <a href="' . BASE_PATH . '/admin/users" class="flex items-center gap-2 px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Back
        </a>
        <button onclick="deleteUser()" class="flex items-center gap-2 px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
            <i data-lucide="trash-2" class="w-4 h-4"></i>
            Delete User
        </button>
    </div>
';

ob_start();
?>

<div id="userDetailContent">
    <div class="flex justify-center items-center py-12">
        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
    </div>
</div>

<!-- Document Preview Modal -->
<div id="documentModal" class="fixed inset-0 bg-black/70 hidden items-center justify-center z-50 backdrop-blur-sm">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-4xl mx-4 max-h-[90vh] overflow-hidden">
        <div class="p-4 border-b border-gray-100 flex justify-between items-center bg-gray-50">
            <h3 class="text-lg font-bold text-gray-900" id="docModalTitle">Document Preview</h3>
            <button onclick="closeDocModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        <div class="p-4 overflow-auto max-h-[70vh]" id="docModalContent">
            <!-- Document content -->
        </div>
        <div class="p-4 border-t border-gray-100 flex justify-between items-center bg-gray-50">
            <div class="flex gap-2">
                <button onclick="verifyDocument('approved')" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors font-medium flex items-center gap-2">
                    <i data-lucide="check" class="w-4 h-4"></i> Approve
                </button>
                <button onclick="verifyDocument('rejected')" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors font-medium flex items-center gap-2">
                    <i data-lucide="x" class="w-4 h-4"></i> Reject
                </button>
            </div>
            <a id="docDownloadLink" href="#" download class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-medium flex items-center gap-2">
                <i data-lucide="download" class="w-4 h-4"></i> Download
            </a>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div id="editUserModal" class="fixed inset-0 bg-black/70 hidden items-center justify-center z-50 backdrop-blur-sm">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-3xl mx-4 max-h-[90vh] overflow-hidden">
        <div class="p-4 border-b border-gray-100 flex justify-between items-center bg-gradient-to-r from-blue-600 to-indigo-600">
            <h3 class="text-lg font-bold text-white">Edit User Details</h3>
            <button onclick="closeEditModal()" class="text-white/80 hover:text-white transition-colors">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        <div class="p-6 overflow-auto max-h-[70vh]">
            <form id="editUserForm" class="space-y-6">
                <!-- Basic Info -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Full Name</label>
                        <input type="text" id="edit_name" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Email</label>
                        <input type="email" id="edit_email" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Phone</label>
                        <input type="text" id="edit_phone" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Gender</label>
                        <select id="edit_gender" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                            <option value="">Select...</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                        </select>
                    </div>
                </div>

                <!-- Current Position -->
                <div class="border-t pt-4">
                    <h4 class="font-bold text-gray-900 mb-3 flex items-center gap-2">
                        <i data-lucide="map-pin" class="w-4 h-4 text-blue-600"></i>
                        Current Position
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Region</label>
                            <select id="edit_region" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                                <option value="">Select region...</option>
                                <?php foreach ($regions as $region): ?>
                                <option value="<?= $region['id'] ?>"><?= htmlspecialchars($region['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Circuit</label>
                            <select id="edit_circuit" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                                <option value="">Select circuit...</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">School</label>
                            <select id="edit_school" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                                <option value="">Select school...</option>
                            </select>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Employer Code</label>
                        <input type="text" id="edit_employer_code" class="w-full md:w-1/2 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none" placeholder="e.g., U2705199200022">
                    </div>
                </div>

                <!-- Teaching Info -->
                <div class="border-t pt-4">
                    <h4 class="font-bold text-gray-900 mb-3 flex items-center gap-2">
                        <i data-lucide="book-open" class="w-4 h-4 text-purple-600"></i>
                        Teaching Information
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Subjects (comma separated)</label>
                            <input type="text" id="edit_subjects" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none" placeholder="Mathematics, English, Science">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Grades (comma separated)</label>
                            <input type="text" id="edit_grades" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none" placeholder="8, 9, 10">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Qualification</label>
                            <select id="edit_qualification" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                                <option value="">Select...</option>
                                <option value="Certificate">Certificate</option>
                                <option value="Diploma">Diploma</option>
                                <option value="Advanced Diploma">Advanced Diploma</option>
                                <option value="Bachelor's Degree">Bachelor's Degree</option>
                                <option value="Honours Degree">Honours Degree</option>
                                <option value="Master's Degree">Master's Degree</option>
                                <option value="Doctorate">Doctorate (PhD)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Years of Experience</label>
                            <input type="number" id="edit_experience" min="0" max="50" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <div class="p-4 border-t border-gray-100 flex justify-end gap-3 bg-gray-50">
            <button onclick="closeEditModal()" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-100 font-medium">Cancel</button>
            <button onclick="saveUserEdits()" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium flex items-center gap-2">
                <i data-lucide="save" class="w-4 h-4"></i> Save Changes
            </button>
        </div>
    </div>
</div>

<script>
const allCircuits = <?= json_encode($circuits) ?>;
const allSchools = <?= json_encode($schools) ?>;

let userId = new URLSearchParams(window.location.search).get('id');
let currentDocId = null;
let currentUserData = null;

async function loadUserDetail() {
    if (!userId) {
        document.getElementById('userDetailContent').innerHTML = `
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                Error: No user ID provided
            </div>
        `;
        return;
    }

    try {
        const response = await fetch(`<?= BASE_PATH ?>/api/admin/user-detail.php?id=${userId}&include=documents,profile`);
        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message || 'Failed to load user');
        }

        const user = result.data;
        currentUserData = user;
        const profile = user.profile || {};
        const documents = user.documents || [];
        
        // Group documents by type
        const docGroups = {
            'id_document': documents.filter(d => d.document_type === 'id_document'),
            'cv': documents.filter(d => d.document_type === 'cv'),
            'recommendation_regional': documents.filter(d => d.document_type === 'recommendation_regional'),
            'recommendation_school': documents.filter(d => d.document_type === 'recommendation_school'),
            'qualification': documents.filter(d => d.document_type === 'qualification'),
        };
        
        document.getElementById('userDetailContent').innerHTML = `
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left Column: Profile Card -->
                <div class="lg:col-span-1 space-y-6">
                    <!-- Profile Card -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 text-center">
                        <div class="relative inline-block mb-4">
                            <div class="h-24 w-24 rounded-full bg-gradient-to-br from-blue-100 to-indigo-100 flex items-center justify-center text-blue-600 text-3xl font-bold mx-auto border-4 border-white shadow-sm overflow-hidden">
                                ${user.profile_picture_url ? `<img src="${user.profile_picture_url}" class="w-full h-full object-cover">` : user.name.charAt(0)}
                            </div>
                            ${user.is_verified ? `
                                <div class="absolute bottom-0 right-0 bg-green-500 text-white p-1.5 rounded-full border-2 border-white" title="Verified User">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                </div>
                            ` : ''}
                        </div>
                        
                        <h2 class="text-xl font-bold text-gray-900 mb-1">${user.name}</h2>
                        <p class="text-gray-500 text-sm mb-3">${user.email}</p>
                        
                        <!-- Edit Profile Button -->
                        <button onclick="openEditModal()" class="mb-4 px-4 py-2 bg-blue-100 text-blue-700 rounded-lg text-sm font-medium hover:bg-blue-200 transition-colors flex items-center gap-2 mx-auto">
                            <i data-lucide="edit-2" class="w-4 h-4"></i> Edit Profile
                        </button>
                        
                        <div class="flex justify-center gap-2 mb-4 flex-wrap">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold border ${getRoleBadge(user.role)}">${capitalize(user.role)}</span>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold border ${getStatusBadge(user.approval_status)}">${capitalize(user.approval_status)}</span>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold border ${getPlanBadge(user.subscription_plan)}">${capitalize(user.subscription_plan || 'Free')}</span>
                        </div>

                        <div class="border-t border-gray-100 pt-4 text-left space-y-3">
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Phone</span>
                                <span class="text-sm font-medium text-gray-900">${user.phone || 'N/A'}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Gender</span>
                                <span class="text-sm font-medium text-gray-900">${capitalize(user.gender) || 'N/A'}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Joined</span>
                                <span class="text-sm font-medium text-gray-900">${new Date(user.created_at).toLocaleDateString()}</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Current Position -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <h3 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                            <i data-lucide="map-pin" class="w-5 h-5 text-blue-600"></i>
                            Current Position
                        </h3>
                        <div class="space-y-3">
                            <div class="flex justify-between items-start">
                                <span class="text-sm text-gray-600">School</span>
                                <span class="text-sm font-medium text-gray-900 text-right max-w-[180px]">${user.current_school_name || profile.current_school_name || 'Not set'}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Circuit</span>
                                <span class="text-sm font-medium text-gray-900">${user.current_circuit_name || profile.current_circuit_name || 'Not set'}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Region</span>
                                <span class="text-sm font-medium text-gray-900">${user.current_region_name || profile.current_region_name || 'Not set'}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Employer Code</span>
                                <span class="text-sm font-medium text-gray-900">${user.employer_code || profile.employer_code || 'Not set'}</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Teaching Info -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <h3 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                            <i data-lucide="book-open" class="w-5 h-5 text-purple-600"></i>
                            Teaching Information
                        </h3>
                        <div class="space-y-3">
                            <div>
                                <span class="text-sm text-gray-600 block mb-1">Subjects</span>
                                <div class="flex flex-wrap gap-1">
                                    ${(profile.subjects_taught || 'Not set').split(',').map(s => 
                                        `<span class="px-2 py-0.5 bg-purple-50 text-purple-700 rounded text-xs font-medium">${s.trim()}</span>`
                                    ).join('')}
                                </div>
                            </div>
                            <div>
                                <span class="text-sm text-gray-600 block mb-1">Grades</span>
                                <div class="flex flex-wrap gap-1">
                                    ${(profile.grades_taught || 'Not set').split(',').map(g => 
                                        `<span class="px-2 py-0.5 bg-blue-50 text-blue-700 rounded text-xs font-medium">${g.trim().includes('Grade') || g.trim() === 'Not set' ? g.trim() : 'Grade ' + g.trim()}</span>`
                                    ).join('')}
                                </div>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Qualification</span>
                                <span class="text-sm font-medium text-gray-900">${profile.qualification || 'Not set'}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Experience</span>
                                <span class="text-sm font-medium text-gray-900">${profile.years_experience || 0} years</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Account Management & Documents -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Account Management (existing code) -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                            <i data-lucide="settings" class="w-5 h-5 text-gray-400"></i>
                            Account Management
                        </h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="p-4 bg-gray-50 rounded-lg border border-gray-200">
                                <label class="block text-xs font-semibold text-gray-500 uppercase mb-2">User Role</label>
                                <div class="flex gap-2">
                                    <select id="userRole" class="flex-1 px-3 py-2 bg-white border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                                        <option value="teacher" ${user.role === 'teacher' ? 'selected' : ''}>Teacher</option>
                                        <option value="hod" ${user.role === 'hod' ? 'selected' : ''}>HOD</option>
                                        <option value="principal" ${user.role === 'principal' ? 'selected' : ''}>Principal</option>
                                        <option value="secretary" ${user.role === 'secretary' ? 'selected' : ''}>Secretary</option>
                                        <option value="sales_admin" ${user.role === 'sales_admin' ? 'selected' : ''}>Sales Admin</option>
                                    </select>
                                    <button onclick="updateRole()" class="px-3 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-100 text-sm font-medium">Save</button>
                                </div>
                            </div>

                            <div class="p-4 bg-gray-50 rounded-lg border border-gray-200">
                                <label class="block text-xs font-semibold text-gray-500 uppercase mb-2">Subscription Plan</label>
                                <div class="flex gap-2">
                                    <select id="subscriptionType" class="flex-1 px-3 py-2 bg-white border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                                        <option value="free" ${user.subscription_plan === 'free' ? 'selected' : ''}>Free</option>
                                        <option value="standard" ${user.subscription_plan === 'standard' ? 'selected' : ''}>Standard</option>
                                        <option value="premium" ${user.subscription_plan === 'premium' ? 'selected' : ''}>Premium</option>
                                        <option value="ultimate" ${user.subscription_plan === 'ultimate' ? 'selected' : ''}>Ultimate</option>
                                    </select>
                                    <button onclick="updateSubscription()" class="px-3 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-100 text-sm font-medium">Save</button>
                                </div>
                            </div>

                            <div class="p-4 bg-gray-50 rounded-lg border border-gray-200">
                                <label class="block text-xs font-semibold text-gray-500 uppercase mb-2">Verification</label>
                                <button onclick="toggleVerification()" class="w-full px-4 py-2 rounded-lg text-sm font-medium transition-colors ${
                                    user.is_verified 
                                    ? 'bg-yellow-100 text-yellow-700 hover:bg-yellow-200 border border-yellow-200' 
                                    : 'bg-green-600 text-white hover:bg-green-700'
                                }">
                                    ${user.is_verified ? 'Revoke Verification' : 'Mark as Verified'}
                                </button>
                            </div>

                            <div class="p-4 bg-gray-50 rounded-lg border border-gray-200">
                                <label class="block text-xs font-semibold text-gray-500 uppercase mb-2">Access Status</label>
                                <div class="flex gap-2">
                                    <select id="approvalStatus" class="flex-1 px-3 py-2 bg-white border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                                        <option value="pending" ${user.approval_status === 'pending' ? 'selected' : ''}>Pending</option>
                                        <option value="approved" ${user.approval_status === 'approved' ? 'selected' : ''}>Approved</option>
                                        <option value="rejected" ${user.approval_status === 'rejected' ? 'selected' : ''}>Rejected</option>
                                    </select>
                                    <button onclick="updateApprovalStatus()" class="px-3 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-100 text-sm font-medium">Save</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Documents Section (simplified) -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                            <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                                <i data-lucide="file-text" class="w-5 h-5 text-blue-600"></i>
                                Documents
                            </h3>
                            <button onclick="verifyAllDocuments()" class="px-4 py-2 bg-green-600 text-white rounded-lg text-sm font-medium hover:bg-green-700 transition-colors flex items-center gap-2">
                                <i data-lucide="check-circle" class="w-4 h-4"></i> Verify All
                            </button>
                        </div>
                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                ${renderDocumentCard('ID/Passport', 'id-card', docGroups.id_document)}
                                ${renderDocumentCard('CV/Resume', 'file-user', docGroups.cv)}
                                ${renderDocumentCard('Regional Recommendation', 'award', docGroups.recommendation_regional)}
                                ${renderDocumentCard('School Recommendation', 'school', docGroups.recommendation_school)}
                                ${renderDocumentCard('Qualifications', 'graduation-cap', docGroups.qualification)}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        lucide.createIcons();
    } catch (error) {
        console.error('Error loading user:', error);
        document.getElementById('userDetailContent').innerHTML = `
            <div class="p-4 bg-red-50 border border-red-200 rounded-lg">
                <h3 class="text-red-800 font-semibold">Failed to load user details</h3>
                <p class="text-red-600 text-sm mt-1">${error.message}</p>
                <button onclick="loadUserDetail()" class="mt-3 text-sm font-medium text-red-700 hover:text-red-900 underline">Try Again</button>
            </div>
        `;
    }
}

function renderDocumentCard(title, icon, docs) {
    const hasDoc = docs && docs.length > 0;
    const doc = hasDoc ? docs[0] : null;
    const isVerified = doc && doc.is_verified;
    
    return `
        <div class="border rounded-lg p-4 ${hasDoc ? (isVerified ? 'border-green-200 bg-green-50' : 'border-yellow-200 bg-yellow-50') : 'border-gray-200 bg-gray-50'}">
            <div class="flex items-center justify-between mb-2">
                <div class="flex items-center gap-2">
                    <i data-lucide="${icon}" class="w-5 h-5 ${hasDoc ? (isVerified ? 'text-green-600' : 'text-yellow-600') : 'text-gray-400'}"></i>
                    <span class="font-medium text-gray-900">${title}</span>
                </div>
                ${hasDoc 
                    ? `<span class="text-xs px-2 py-0.5 rounded-full ${isVerified ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700'}">${isVerified ? 'Verified' : 'Pending'}</span>`
                    : '<span class="text-xs text-gray-500">Not uploaded</span>'
                }
            </div>
            ${hasDoc ? `
                <button onclick="viewDocument(${doc.id}, '${doc.file_path}', '${title}')" class="text-sm text-blue-600 hover:underline flex items-center gap-1">
                    <i data-lucide="eye" class="w-3 h-3"></i> View Document
                </button>
            ` : ''}
        </div>
    `;
}

function openEditModal() {
    const user = currentUserData;
    const profile = user.profile || {};
    
    document.getElementById('edit_name').value = user.name || '';
    document.getElementById('edit_email').value = user.email || '';
    document.getElementById('edit_phone').value = user.phone || '';
    document.getElementById('edit_gender').value = user.gender || '';
    document.getElementById('edit_employer_code').value = user.employer_code || profile.employer_code || '';
    document.getElementById('edit_subjects').value = profile.subjects_taught || '';
    document.getElementById('edit_grades').value = profile.grades_taught || '';
    document.getElementById('edit_qualification').value = profile.qualification || '';
    document.getElementById('edit_experience').value = profile.years_experience || 0;
    
    // Set region and load circuits/schools
    const regionId = user.current_region_id || profile.current_region_id || '';
    document.getElementById('edit_region').value = regionId;
    if (regionId) {
        loadCircuitsForRegion(regionId, user.current_circuit_id || profile.current_circuit_id);
    }
    
    document.getElementById('editUserModal').classList.remove('hidden');
    document.getElementById('editUserModal').classList.add('flex');
    lucide.createIcons();
}

function closeEditModal() {
    document.getElementById('editUserModal').classList.add('hidden');
    document.getElementById('editUserModal').classList.remove('flex');
}

function loadCircuitsForRegion(regionId, selectedCircuitId = null) {
    const circuitSelect = document.getElementById('edit_circuit');
    const schoolSelect = document.getElementById('edit_school');
    
    circuitSelect.innerHTML = '<option value="">Select circuit...</option>';
    schoolSelect.innerHTML = '<option value="">Select school...</option>';
    
    if (regionId) {
        const filtered = allCircuits.filter(c => c.region_id == regionId);
        filtered.forEach(circuit => {
            const selected = circuit.id == selectedCircuitId ? 'selected' : '';
            circuitSelect.innerHTML += `<option value="${circuit.id}" ${selected}>${circuit.name}</option>`;
        });
        
        if (selectedCircuitId) {
            loadSchoolsForCircuitEdit(selectedCircuitId, currentUserData.current_school_id || (currentUserData.profile || {}).current_school_id);
        }
    }
}

function loadSchoolsForCircuitEdit(circuitId, selectedSchoolId = null) {
    const schoolSelect = document.getElementById('edit_school');
    schoolSelect.innerHTML = '<option value="">Select school...</option>';
    
    if (circuitId) {
        const filtered = allSchools.filter(s => s.circuit_id == circuitId);
        filtered.forEach(school => {
            const selected = school.id == selectedSchoolId ? 'selected' : '';
            schoolSelect.innerHTML += `<option value="${school.id}" ${selected}>${school.name}</option>`;
        });
    }
}

document.getElementById('edit_region').addEventListener('change', function() {
    loadCircuitsForRegion(this.value);
});

document.getElementById('edit_circuit').addEventListener('change', function() {
    loadSchoolsForCircuitEdit(this.value);
});

async function saveUserEdits() {
    const data = {
        id: userId,
        name: document.getElementById('edit_name').value,
        email: document.getElementById('edit_email').value,
        phone: document.getElementById('edit_phone').value,
        gender: document.getElementById('edit_gender').value,
        employer_code: document.getElementById('edit_employer_code').value,
        current_region_id: document.getElementById('edit_region').value,
        current_circuit_id: document.getElementById('edit_circuit').value,
        current_school_id: document.getElementById('edit_school').value,
        subjects_taught: document.getElementById('edit_subjects').value,
        grades_taught: document.getElementById('edit_grades').value,
        qualification: document.getElementById('edit_qualification').value,
        years_experience: document.getElementById('edit_experience').value
    };
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/update_user.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(data)
        });
        const result = await response.json();
        
        if (result.success) {
            showToast('User updated successfully', 'success');
            closeEditModal();
            loadUserDetail();
        } else {
            showToast(result.message || 'Update failed', 'error');
        }
    } catch (e) {
        showToast('Server connection error', 'error');
    }
}

function viewDocument(docId, filePath, title) {
    currentDocId = docId;
    const modal = document.getElementById('documentModal');
    const content = document.getElementById('docModalContent');
    const titleEl = document.getElementById('docModalTitle');
    const downloadLink = document.getElementById('docDownloadLink');
    
    titleEl.textContent = title;
    downloadLink.href = '<?= BASE_PATH ?>' + filePath;
    
    const ext = filePath.split('.').pop().toLowerCase();
    if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {
        content.innerHTML = `<img src="<?= BASE_PATH ?>${filePath}" class="max-w-full max-h-[60vh] mx-auto rounded-lg shadow-lg">`;
    } else if (ext === 'pdf') {
        content.innerHTML = `<iframe src="<?= BASE_PATH ?>${filePath}" class="w-full h-[60vh] rounded-lg border"></iframe>`;
    } else {
        content.innerHTML = `<div class="text-center py-10"><p class="text-gray-500">Preview not available.</p><a href="<?= BASE_PATH ?>${filePath}" download class="text-blue-600 hover:underline">Download to view</a></div>`;
    }
    
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeDocModal() {
    document.getElementById('documentModal').classList.add('hidden');
    document.getElementById('documentModal').classList.remove('flex');
    currentDocId = null;
}

async function verifyDocument(status) {
    if (!currentDocId) return;
    
    const notes = status === 'rejected' ? prompt('Reason for rejection:') : '';
    if (status === 'rejected' && notes === null) return;
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/verify-document.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ document_id: currentDocId, status, notes })
        });
        const result = await response.json();
        
        if (result.success) {
            showToast('Document ' + status, 'success');
            closeDocModal();
            loadUserDetail();
        } else {
            showToast(result.message || 'Failed to update document', 'error');
        }
    } catch (e) {
        showToast('Server connection error', 'error');
    }
}

async function verifyAllDocuments() {
    if (!confirm('Verify all documents and allow this user to post transfer requests?')) return;
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/verify-all-documents.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ user_id: userId })
        });
        const result = await response.json();
        
        if (result.success) {
            showToast('All documents verified successfully', 'success');
            loadUserDetail();
        } else {
            showToast(result.message || 'Failed to verify documents', 'error');
        }
    } catch (e) {
        showToast('Server connection error', 'error');
    }
}

// Action Functions
async function updateSubscription() {
    const val = document.getElementById('subscriptionType').value;
    await performUpdate({ subscription_plan: val }, 'Subscription updated successfully');
}

async function updateRole() {
    const val = document.getElementById('userRole').value;
    await performUpdate({ role: val }, 'Role updated successfully');
}

async function updateApprovalStatus() {
    const val = document.getElementById('approvalStatus').value;
    await performUpdate({ approval_status: val, status: val === 'approved' ? 'active' : 'pending' }, 'Status updated successfully');
}

async function toggleVerification() {
    await performUpdate({ toggle_verification: true }, 'Verification status toggled');
}

async function performUpdate(data, successMsg) {
    data.id = userId;
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/update_user.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(data)
        });
        const result = await response.json();
        
        if (result.success) {
            showToast(successMsg, 'success');
            loadUserDetail();
        } else {
            showToast(result.message || 'Update failed', 'error');
        }
    } catch (e) {
        showToast('Server connection error', 'error');
    }
}

async function deleteUser() {
    if (!confirm('Are you sure you want to DELETE this user? This action cannot be undone.')) return;
    
    try {
        const response = await fetch('<?= BASE_PATH ?>/api/admin/delete_user.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ id: userId })
        });
        const result = await response.json();
        
        if (result.success) {
            alert('User deleted successfully.');
            window.location.href = '<?= BASE_PATH ?>/admin/users';
        } else {
            showToast(result.message || 'Delete failed', 'error');
        }
    } catch (e) {
        showToast('Server connection error', 'error');
    }
}

// Utilities
function showToast(msg, type) {
    const toast = document.createElement('div');
    toast.className = `fixed top-20 right-4 px-6 py-3 rounded-lg shadow-xl text-white font-medium z-50 flex items-center gap-2 animate-fade-in-down ${
        type === 'success' ? 'bg-green-600' : 'bg-red-600'
    }`;
    toast.innerHTML = `<i data-lucide="${type === 'success' ? 'check-circle' : 'x-circle'}" class="w-5 h-5"></i>${msg}`;
    document.body.appendChild(toast);
    lucide.createIcons();
    setTimeout(() => toast.remove(), 3000);
}

function capitalize(str) {
    if (!str) return '';
    return str.charAt(0).toUpperCase() + str.slice(1);
}

function getRoleBadge(role) {
    const map = {
        'admin': 'bg-gray-800 text-white border-gray-700',
        'secretary': 'bg-pink-100 text-pink-700 border-pink-200',
        'principal': 'bg-purple-100 text-purple-700 border-purple-200',
        'hod': 'bg-indigo-100 text-indigo-700 border-indigo-200',
        'teacher': 'bg-blue-100 text-blue-700 border-blue-200',
        'sales_admin': 'bg-orange-100 text-orange-700 border-orange-200'
    };
    return map[role] || 'bg-gray-100 text-gray-700 border-gray-200';
}

function getStatusBadge(status) {
    const map = {
        'approved': 'bg-green-100 text-green-700 border-green-200',
        'pending': 'bg-yellow-100 text-yellow-700 border-yellow-200',
        'rejected': 'bg-red-100 text-red-700 border-red-200'
    };
    return map[status] || 'bg-gray-100 text-gray-700 border-gray-200';
}

function getPlanBadge(plan) {
    const map = {
        'premium': 'bg-amber-100 text-amber-700 border-amber-200',
        'ultimate': 'bg-purple-100 text-purple-700 border-purple-200',
        'standard': 'bg-blue-100 text-blue-700 border-blue-200',
        'free': 'bg-gray-100 text-gray-700 border-gray-200'
    };
    return map[plan] || 'bg-gray-100 text-gray-700 border-gray-200';
}

// Initial load
loadUserDetail();
</script>

<style>
    @keyframes fade-in-down {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in-down {
        animation: fade-in-down 0.3s ease-out;
    }
</style>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_new.php';
?>
