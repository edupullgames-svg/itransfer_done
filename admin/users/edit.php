<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AdminLayout.php';

requireLogin();
$adminUser = requireAdminAccess();

$userId = (int)($_GET['id'] ?? 0);

if ($userId === 0) {
    header('Location: ' . BASE_PATH . '/admin/users/index.php');
    exit;
}

// Get user data
try {
    $stmt = $pdo->prepare("
        SELECT u.*, 
               r.name as region_name,
               c.name as circuit_name,
               s.name as school_name
        FROM users u
        LEFT JOIN regions r ON u.current_region_id = r.id
        LEFT JOIN circuits c ON u.current_circuit_id = c.id
        LEFT JOIN schools s ON u.current_school_id = s.id
        WHERE u.id = ?
    ");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        header('Location: ' . BASE_PATH . '/admin/users/index.php?error=User not found');
        exit;
    }
} catch (Exception $e) {
    error_log("Error fetching user: " . $e->getMessage());
    header('Location: ' . BASE_PATH . '/admin/users/index.php?error=Database error');
    exit;
}

// Get regions for dropdown
$regions = [];
try {
    $stmt = $pdo->query("SELECT id, name FROM regions ORDER BY name");
    $regions = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Error fetching regions: " . $e->getMessage());
}

$userDocuments = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM user_documents WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$userId]);
    $userDocuments = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Error fetching user documents: " . $e->getMessage());
}

// Get user's subscription history
$subscriptionHistory = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM subscriptions 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    $stmt->execute([$userId]);
    $subscriptionHistory = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Error fetching subscription history: " . $e->getMessage());
}

// Get user's payment history
$paymentHistory = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM payments 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    $stmt->execute([$userId]);
    $paymentHistory = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Error fetching payment history: " . $e->getMessage());
}

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('Edit User: ' . $user['name'])
       ->setPageDescription('Manage user account details and subscription')
       ->setSidebarActive('users')
       ->addBreadcrumb('Users', '/admin/users/index.php')
       ->addBreadcrumb('Edit User');

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<div class="space-y-6">
    <!-- User Header -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="flex items-start justify-between">
            <div class="flex items-center gap-4">
                <div class="w-20 h-20 bg-gray-200 rounded-full flex items-center justify-center overflow-hidden">
                    <?php if (!empty($user['profile_picture_url']) || !empty($user['avatar_url'])): ?>
                        <img src="<?= htmlspecialchars($user['profile_picture_url'] ?? $user['avatar_url']) ?>" 
                             alt="<?= htmlspecialchars($user['name']) ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <i data-lucide="user" class="w-10 h-10 text-gray-400"></i>
                    <?php endif; ?>
                </div>
                <div>
                    <h1 class="text-2xl font-bold text-gray-900"><?= htmlspecialchars($user['name']) ?></h1>
                    <p class="text-gray-600"><?= htmlspecialchars($user['email']) ?></p>
                    <div class="flex items-center gap-2 mt-2">
                        <span class="px-3 py-1 rounded-full text-xs font-semibold 
                            <?= $user['status'] === 'active' ? 'bg-green-100 text-green-800' : 
                               ($user['status'] === 'banned' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') ?>">
                            <?= ucfirst($user['status']) ?>
                        </span>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                            <?= ucfirst($user['role']) ?>
                        </span>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold 
                            <?= $user['selected_package'] === 'premium' ? 'bg-purple-100 text-purple-800' : 
                               ($user['selected_package'] === 'standard' ? 'bg-indigo-100 text-indigo-800' : 'bg-gray-100 text-gray-800') ?>">
                            <?= ucfirst($user['selected_package'] ?? 'free') ?> Plan
                        </span>
                    </div>
                </div>
            </div>
            <div class="flex gap-2">
                <a href="<?= BASE_PATH ?>/admin/users/detail.php?id=<?= $userId ?>" 
                   class="px-4 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors flex items-center gap-2">
                    <i data-lucide="eye" class="w-4 h-4"></i> View Profile
                </a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Edit Form -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Basic Information -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2">
                    <i data-lucide="user" class="w-5 h-5 text-gray-600"></i> Basic Information
                </h2>
                <form id="basic-info-form" class="space-y-4">
                    <input type="hidden" name="user_id" value="<?= $userId ?>">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Full Name</label>
                            <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Email</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Phone</label>
                            <input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">ID Number</label>
                            <input type="text" name="id_number" value="<?= htmlspecialchars($user['id_number'] ?? '') ?>" 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Role</label>
                            <select name="role" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                <option value="teacher" <?= $user['role'] === 'teacher' ? 'selected' : '' ?>>Teacher</option>
                                <option value="hod" <?= $user['role'] === 'hod' ? 'selected' : '' ?>>HOD</option>
                                <option value="principal" <?= $user['role'] === 'principal' ? 'selected' : '' ?>>Principal</option>
                                <?php if ($adminUser['role'] === 'super_admin'): ?>
                                <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                <option value="super_admin" <?= $user['role'] === 'super_admin' ? 'selected' : '' ?>>Super Admin</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Gender</label>
                            <select name="gender" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                <option value="Male" <?= $user['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
                                <option value="Female" <?= $user['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                                <option value="Other" <?= $user['gender'] === 'Other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex justify-end pt-4">
                        <button type="submit" class="px-6 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2">
                            <i data-lucide="save" class="w-4 h-4"></i> Save Basic Info
                        </button>
                    </div>
                </form>
            </div>

            <!-- Added Password Management Section -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2">
                    <i data-lucide="key" class="w-5 h-5 text-gray-600"></i> Password Management
                </h2>
                <div class="space-y-4">
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                        <p class="text-sm text-yellow-800">
                            <strong>Note:</strong> Setting a new password will immediately change the user's password. They will need to use the new password on their next login.
                        </p>
                    </div>
                    
                    <form id="password-form" class="space-y-4">
                        <input type="hidden" name="user_id" value="<?= $userId ?>">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">New Password</label>
                                <div class="relative">
                                    <input type="password" name="new_password" id="new_password" 
                                           placeholder="Enter new password"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent pr-10">
                                    <button type="button" onclick="togglePassword('new_password')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Confirm Password</label>
                                <div class="relative">
                                    <input type="password" name="confirm_password" id="confirm_password" 
                                           placeholder="Confirm new password"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent pr-10">
                                    <button type="button" onclick="togglePassword('confirm_password')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-4">
                            <button type="button" onclick="generatePassword()" class="px-4 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors flex items-center gap-2">
                                <i data-lucide="wand-2" class="w-4 h-4"></i> Generate Password
                            </button>
                            <div class="flex items-center gap-2">
                                <input type="checkbox" id="notify_user" name="notify_user" checked class="w-4 h-4 rounded border-gray-300 text-red-600 focus:ring-red-500">
                                <label for="notify_user" class="text-sm text-gray-700">Notify user via email</label>
                            </div>
                        </div>

                        <div class="flex justify-between pt-4 border-t border-gray-200">
                            <button type="button" onclick="sendResetEmail()" class="px-4 py-2 bg-orange-600 text-white font-semibold rounded-lg hover:bg-orange-700 transition-colors flex items-center gap-2">
                                <i data-lucide="mail" class="w-4 h-4"></i> Send Reset Link
                            </button>
                            <button type="submit" class="px-6 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2">
                                <i data-lucide="key" class="w-4 h-4"></i> Set New Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Added Document Management Section -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2">
                    <i data-lucide="folder" class="w-5 h-5 text-gray-600"></i> Document Management
                </h2>
                
                <!-- Upload New Document -->
                <div class="bg-gray-50 rounded-lg p-4 mb-6">
                    <h3 class="font-semibold text-gray-900 mb-4">Upload Document for User</h3>
                    <form id="document-upload-form" enctype="multipart/form-data" class="space-y-4">
                        <input type="hidden" name="user_id" value="<?= $userId ?>">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Document Type</label>
                                <select name="document_type" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                    <option value="">Select Type</option>
                                    <option value="id_document">ID Document</option>
                                    <option value="cv">CV / Resume</option>
                                    <option value="recommendation_red">RED Recommendation</option>
                                    <option value="recommendation_school">School Recommendation</option>
                                    <option value="qualification">Qualification Certificate</option>
                                    <option value="appointment_letter">Appointment Letter</option>
                                    <option value="release_letter">Release Letter</option>
                                    <option value="persal_slip">PERSAL Slip</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Select File</label>
                                <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent file:mr-4 file:py-1 file:px-4 file:rounded file:border-0 file:bg-red-50 file:text-red-700 hover:file:bg-red-100">
                            </div>
                        </div>
                        
                        <div class="flex justify-end">
                            <button type="submit" class="px-6 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                                <i data-lucide="upload" class="w-4 h-4"></i> Upload Document
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Existing Documents -->
                <div>
                    <h3 class="font-semibold text-gray-900 mb-4">User Documents</h3>
                    <?php if (empty($userDocuments)): ?>
                    <div class="text-center py-8 bg-gray-50 rounded-lg">
                        <i data-lucide="folder-open" class="w-12 h-12 text-gray-300 mx-auto mb-3"></i>
                        <p class="text-gray-500">No documents uploaded yet</p>
                    </div>
                    <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($userDocuments as $doc): ?>
                        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center">
                                    <i data-lucide="file-text" class="w-5 h-5 text-red-600"></i>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900"><?= ucfirst(str_replace('_', ' ', $doc['document_type'])) ?></p>
                                    <p class="text-xs text-gray-500">Uploaded <?= date('M j, Y', strtotime($doc['created_at'])) ?></p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-1 rounded text-xs font-semibold 
                                    <?= $doc['verification_status'] === 'approved' ? 'bg-green-100 text-green-800' : 
                                       ($doc['verification_status'] === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') ?>">
                                    <?= ucfirst($doc['verification_status'] ?? 'pending') ?>
                                </span>
                                <a href="<?= htmlspecialchars($doc['document_url']) ?>" target="_blank" 
                                   class="p-2 hover:bg-gray-200 rounded-lg transition-colors" title="View">
                                    <i data-lucide="external-link" class="w-4 h-4 text-gray-600"></i>
                                </a>
                                <a href="<?= htmlspecialchars($doc['document_url']) ?>" download 
                                   class="p-2 hover:bg-gray-200 rounded-lg transition-colors" title="Download">
                                    <i data-lucide="download" class="w-4 h-4 text-gray-600"></i>
                                </a>
                                <?php if ($doc['verification_status'] !== 'approved'): ?>
                                <button onclick="verifyDocument(<?= $doc['id'] ?>)" 
                                        class="p-2 hover:bg-green-100 rounded-lg transition-colors" title="Approve">
                                    <i data-lucide="check" class="w-4 h-4 text-green-600"></i>
                                </button>
                                <?php endif; ?>
                                <button onclick="deleteDocument(<?= $doc['id'] ?>)" 
                                        class="p-2 hover:bg-red-100 rounded-lg transition-colors" title="Delete">
                                    <i data-lucide="trash-2" class="w-4 h-4 text-red-600"></i>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- NEWLY ADDED: Teaching Details Section -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2">
                    <i data-lucide="graduation-cap" class="w-5 h-5 text-gray-600"></i> Teaching Details
                </h2>
                <form id="teaching-form" class="space-y-4">
                    <input type="hidden" name="user_id" value="<?= $userId ?>">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <!-- Replace free text input with dynamic subject checkboxes -->
                            <label class="block text-sm font-semibold text-gray-700 mb-2" id="subjects_label_edit">Subjects Taught <span class="text-red-600">*</span></label>
                            <div id="subjects_container_edit" class="min-h-[100px] max-h-[250px] overflow-y-auto border border-gray-300 rounded-lg p-3 bg-white">
                                <p class="text-xs text-gray-500 italic">Loading subjects...</p>
                            </div>
                            <input type="hidden" name="subjects" id="subjects_hidden_edit" value="<?= htmlspecialchars($user['subjects'] ?? '') ?>">
                            <p class="text-xs text-gray-500 mt-1">Select all subjects this teacher can teach</p>
                        </div>
                        <div>
                            <!-- Replace free text input with dynamic grade checkboxes -->
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Grade Levels <span class="text-red-600">*</span></label>
                            <div id="grades_container_edit" class="min-h-[100px] border border-gray-300 rounded-lg p-3 bg-white">
                                <p class="text-xs text-gray-500 italic">Loading grades...</p>
                            </div>
                            <input type="hidden" name="grade_level" id="grades_hidden_edit" value="<?= htmlspecialchars($user['grade_level'] ?? '') ?>">
                            <p class="text-xs text-gray-500 mt-1">Which grades can this teacher teach?</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <!-- Added Teaching Phase dropdown to admin user edit form -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Teaching Phase <span class="text-red-600">*</span></label>
                            <select name="teaching_phase" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                <option value="">Select Phase...</option>
                                <option value="junior-primary" <?= ($user['teaching_phase'] ?? '') === 'junior-primary' ? 'selected' : '' ?>>Junior Primary (Grades 0-3)</option>
                                <option value="upper-primary" <?= ($user['teaching_phase'] ?? '') === 'upper-primary' ? 'selected' : '' ?>>Upper Primary (Grades 4-7)</option>
                                <option value="junior-secondary" <?= ($user['teaching_phase'] ?? '') === 'junior-secondary' ? 'selected' : '' ?>>Junior Secondary (Grades 8-10)</option>
                                <option value="senior-secondary" <?= ($user['teaching_phase'] ?? '') === 'senior-secondary' ? 'selected' : '' ?>>Senior Secondary (Grades 11-12)</option>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Primary teaching phase for matching</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Qualification Level</label>
                            <select name="qualification_level" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                <option value="">Select...</option>
                                <option value="Certificate" <?= ($user['qualification_level'] ?? '') === 'Certificate' ? 'selected' : '' ?>>Certificate</option>
                                <option value="Diploma" <?= ($user['qualification_level'] ?? '') === 'Diploma' ? 'selected' : '' ?>>Diploma</option>
                                <option value="Degree" <?= ($user['qualification_level'] ?? '') === 'Degree' ? 'selected' : '' ?>>Degree (Bachelor's)</option>
                                <option value="Honours" <?= ($user['qualification_level'] ?? '') === 'Honours' ? 'selected' : '' ?>>Honours</option>
                                <option value="Masters" <?= ($user['qualification_level'] ?? '') === 'Masters' ? 'selected' : '' ?>>Master's Degree</option>
                                <option value="Doctorate" <?= ($user['qualification_level'] ?? '') === 'Doctorate' ? 'selected' : '' ?>>Doctorate (PhD)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Years of Service</label>
                            <input type="number" name="years_of_service" value="<?= htmlspecialchars($user['years_of_service'] ?? '') ?>" 
                                   min="0" max="50" placeholder="e.g., 5"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Specialization</label>
                            <input type="text" name="specialization" value="<?= htmlspecialchars($user['specialization'] ?? '') ?>" 
                                   placeholder="e.g., Special Education, STEM"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        </div>
                    </div>

                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                        <p class="text-sm text-yellow-800 flex items-start gap-2">
                            <i data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0 mt-0.5"></i>
                            <span><strong>Important:</strong> These fields are critical for matching teachers with appropriate transfer opportunities. Ensure accuracy when editing.</span>
                        </p>
                    </div>

                    <div class="flex justify-end pt-4">
                        <button type="submit" class="px-6 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2">
                            <i data-lucide="save" class="w-4 h-4"></i> Save Teaching Details
                        </button>
                    </div>
                </form>
            </div>

            <!-- Account Status -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2">
                    <i data-lucide="shield" class="w-5 h-5 text-gray-600"></i> Account Status
                </h2>
                <form id="status-form" class="space-y-4">
                    <input type="hidden" name="user_id" value="<?= $userId ?>">
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Account Status</label>
                            <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                <option value="active" <?= $user['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="pending" <?= $user['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="banned" <?= $user['status'] === 'banned' ? 'selected' : '' ?>>Banned</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Approval Status</label>
                            <select name="approval_status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                <option value="pending" <?= $user['approval_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="approved" <?= $user['approval_status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                                <option value="rejected" <?= $user['approval_status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Email Verified</label>
                            <select name="is_verified" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                <option value="1" <?= $user['is_verified'] ? 'selected' : '' ?>>Yes</option>
                                <option value="0" <?= !$user['is_verified'] ? 'selected' : '' ?>>No</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Documents Verified</label>
                            <select name="documents_verified" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                <option value="1" <?= $user['documents_verified'] ? 'selected' : '' ?>>Yes</option>
                                <option value="0" <?= !$user['documents_verified'] ? 'selected' : '' ?>>No</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Can Post Transfers</label>
                            <select name="can_post_transfers" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                <option value="1" <?= $user['can_post_transfers'] ? 'selected' : '' ?>>Yes</option>
                                <option value="0" <?= !$user['can_post_transfers'] ? 'selected' : '' ?>>No</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex justify-end pt-4">
                        <button type="submit" class="px-6 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2">
                            <i data-lucide="save" class="w-4 h-4"></i> Save Status
                        </button>
                    </div>
                </form>
            </div>

            <!-- Subscription / Plan Management -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2">
                    <i data-lucide="crown" class="w-5 h-5 text-yellow-600"></i> Subscription & Plan
                </h2>
                <form id="plan-form" class="space-y-4">
                    <input type="hidden" name="user_id" value="<?= $userId ?>">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Current Plan</label>
                            <select name="selected_package" id="selected_package" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                <option value="free" <?= ($user['selected_package'] ?? 'free') === 'free' ? 'selected' : '' ?>>Free (N$0)</option>
                                <option value="standard" <?= ($user['selected_package'] ?? '') === 'standard' ? 'selected' : '' ?>>Standard (N$100/month)</option>
                                <option value="premium" <?= ($user['selected_package'] ?? '') === 'premium' ? 'selected' : '' ?>>Premium (N$200/month)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Payment Status</label>
                            <select name="payment_status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                <option value="not_required" <?= ($user['payment_status'] ?? '') === 'not_required' ? 'selected' : '' ?>>Not Required (Free Plan)</option>
                                <option value="pending" <?= ($user['payment_status'] ?? '') === 'pending' ? 'selected' : '' ?>>Pending Payment</option>
                                <option value="submitted" <?= ($user['payment_status'] ?? '') === 'submitted' ? 'selected' : '' ?>>POP Submitted - Awaiting Approval</option>
                                <option value="approved" <?= ($user['payment_status'] ?? '') === 'approved' ? 'selected' : '' ?>>Approved / Paid</option>
                                <option value="rejected" <?= ($user['payment_status'] ?? '') === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                <option value="exempt" <?= ($user['payment_status'] ?? '') === 'exempt' ? 'selected' : '' ?>>Exempt (Admin Override)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Is Premium</label>
                            <select name="is_premium" id="is_premium" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                <option value="0" <?= !$user['is_premium'] ? 'selected' : '' ?>>No</option>
                                <option value="1" <?= $user['is_premium'] ? 'selected' : '' ?>>Yes</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Premium Expires At</label>
                            <input type="datetime-local" name="premium_expires_at" 
                                   value="<?= $user['premium_expires_at'] ? date('Y-m-d\TH:i', strtotime($user['premium_expires_at'])) : '' ?>" 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        </div>
                    </div>

                    <!-- Quick Plan Actions -->
                    <div class="bg-gray-50 rounded-lg p-4 mt-4">
                        <h3 class="text-sm font-semibold text-gray-700 mb-3">Quick Plan Actions</h3>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" onclick="upgradePlan('standard')" 
                                    class="px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-2">
                                <i data-lucide="arrow-up" class="w-4 h-4"></i> Standard (N$100)
                            </button>
                            <button type="button" onclick="upgradePlan('premium')" 
                                    class="px-4 py-2 bg-gradient-to-r from-amber-500 to-orange-500 text-white text-sm font-semibold rounded-lg hover:from-amber-600 hover:to-orange-600 transition-colors flex items-center gap-2">
                                <i data-lucide="crown" class="w-4 h-4"></i> Premium (N$200)
                            </button>
                            <button type="button" onclick="downgradePlan('free')" 
                                    class="px-4 py-2 bg-gray-600 text-white text-sm font-semibold rounded-lg hover:bg-gray-700 transition-colors flex items-center gap-2">
                                <i data-lucide="arrow-down" class="w-4 h-4"></i> Downgrade to Free
                            </button>
                            <button type="button" onclick="setPaymentExempt()" 
                                    class="px-4 py-2 bg-green-600 text-white text-sm font-semibold rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                                <i data-lucide="shield-check" class="w-4 h-4"></i> Mark as Exempt
                            </button>
                        </div>
                    </div>

                    <!-- Plan Features Reference -->
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mt-4">
                        <h3 class="text-sm font-semibold text-blue-900 mb-3 flex items-center gap-2">
                            <i data-lucide="info" class="w-4 h-4"></i> Plan Features Reference
                        </h3>
                        <div class="grid grid-cols-3 gap-4 text-xs">
                            <div>
                                <p class="font-bold text-gray-700 mb-2">Free (N$0)</p>
                                <ul class="text-gray-600 space-y-1">
                                    <li>• 1 transfer post (lifetime)</li>
                                    <li>• Browse all requests</li>
                                    <li>• Basic profile</li>
                                </ul>
                            </div>
                            <div>
                                <p class="font-bold text-blue-700 mb-2">Standard (N$100/mo)</p>
                                <ul class="text-gray-600 space-y-1">
                                    <li>• Unlimited posts</li>
                                    <li>• Direct messaging</li>
                                    <li>• Priority matching</li>
                                </ul>
                            </div>
                            <div>
                                <p class="font-bold text-amber-700 mb-2">Premium (N$200/mo)</p>
                                <ul class="text-gray-600 space-y-1">
                                    <li>• All Standard features</li>
                                    <li>• Featured listings</li>
                                    <li>• Advanced analytics</li>
                                    <li>• Priority support</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-4">
                        <button type="submit" class="px-6 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2">
                            <i data-lucide="save" class="w-4 h-4"></i> Save Plan Changes
                        </button>
                    </div>
                </form>
            </div>

            <!-- School Information -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2">
                    <i data-lucide="building" class="w-5 h-5 text-gray-600"></i> School Information
                </h2>
                <form id="school-form" class="space-y-4">
                    <input type="hidden" name="user_id" value="<?= $userId ?>">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Current School</label>
                            <input type="text" name="current_school" value="<?= htmlspecialchars($user['current_school'] ?? '') ?>" 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Employer Code</label>
                            <input type="text" name="employer_code" value="<?= htmlspecialchars($user['employer_code'] ?? '') ?>" 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Region</label>
                            <select name="current_region_id" id="current_region_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                <option value="">Select Region</option>
                                <?php foreach ($regions as $region): ?>
                                <option value="<?= $region['id'] ?>" <?= $user['current_region_id'] == $region['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($region['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Circuit</label>
                            <select name="current_circuit_id" id="current_circuit_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                <option value="">Select Circuit</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">School</label>
                            <select name="current_school_id" id="current_school_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                <option value="">Select School</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex justify-end pt-4">
                        <button type="submit" class="px-6 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2">
                            <i data-lucide="save" class="w-4 h-4"></i> Save School Info
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- User Stats -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Account Info</h3>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-600">User ID:</span>
                        <span class="font-semibold text-gray-900">#<?= $userId ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Joined:</span>
                        <span class="font-semibold text-gray-900"><?= date('M j, Y', strtotime($user['created_at'])) ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Last Login:</span>
                        <span class="font-semibold text-gray-900"><?= $user['last_login'] ? date('M j, Y H:i', strtotime($user['last_login'])) : 'Never' ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Region:</span>
                        <span class="font-semibold text-gray-900"><?= htmlspecialchars($user['region_name'] ?? 'N/A') ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Circuit:</span>
                        <span class="font-semibold text-gray-900"><?= htmlspecialchars($user['circuit_name'] ?? 'N/A') ?></span>
                    </div>
                </div>
            </div>

            <!-- Subscription History -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Subscription History</h3>
                <?php if (empty($subscriptionHistory)): ?>
                <p class="text-gray-500 text-sm">No subscription history</p>
                <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($subscriptionHistory as $sub): ?>
                    <div class="border-b border-gray-100 pb-3 last:border-0 last:pb-0">
                        <div class="flex justify-between items-center">
                            <span class="font-semibold text-gray-900 text-sm"><?= ucfirst($sub['plan_type'] ?? $sub['plan'] ?? 'Unknown') ?></span>
                            <span class="px-2 py-1 rounded text-xs font-semibold 
                                <?= ($sub['status'] ?? '') === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' ?>">
                                <?= ucfirst($sub['status'] ?? 'Unknown') ?>
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 mt-1"><?= date('M j, Y', strtotime($sub['created_at'])) ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Payment History -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Recent Payments</h3>
                <?php if (empty($paymentHistory)): ?>
                <p class="text-gray-500 text-sm">No payment history</p>
                <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($paymentHistory as $payment): ?>
                    <div class="border-b border-gray-100 pb-3 last:border-0 last:pb-0">
                        <div class="flex justify-between items-center">
                            <span class="font-semibold text-gray-900 text-sm">N$<?= number_format($payment['amount'], 2) ?></span>
                            <span class="px-2 py-1 rounded text-xs font-semibold 
                                <?= $payment['status'] === 'approved' ? 'bg-green-100 text-green-800' : 
                                   ($payment['status'] === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') ?>">
                                <?= ucfirst($payment['status']) ?>
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 mt-1"><?= date('M j, Y', strtotime($payment['created_at'])) ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Danger Zone -->
            <div class="bg-red-50 rounded-xl border border-red-200 p-6">
                <h3 class="text-lg font-bold text-red-800 mb-4">Danger Zone</h3>
                <div class="space-y-3">
                    <button onclick="banUser()" class="w-full px-4 py-2 bg-white border border-red-300 text-red-600 font-semibold rounded-lg hover:bg-red-100 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="ban" class="w-4 h-4"></i> Ban User
                    </button>
                    <?php if ($adminUser['role'] === 'super_admin'): ?>
                    <button onclick="deleteUser()" class="w-full px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="trash-2" class="w-4 h-4"></i> Delete User
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const userId = <?= $userId ?>;
const currentCircuitId = <?= $user['current_circuit_id'] ?? 'null' ?>;
const currentSchoolId = <?= $user['current_school_id'] ?? 'null' ?>;

// Toggle password visibility
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    field.type = field.type === 'password' ? 'text' : 'password';
}

// Generate random password
function generatePassword() {
    const chars = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789!@#$%';
    let password = '';
    for (let i = 0; i < 12; i++) {
        password += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    document.getElementById('new_password').value = password;
    document.getElementById('confirm_password').value = password;
    document.getElementById('new_password').type = 'text';
    document.getElementById('confirm_password').type = 'text';
}

// Send reset email
function sendResetEmail() {
    if (confirm('Send password reset email to this user?')) {
        fetch(`<?= BASE_PATH ?>/api/admin/users/reset-password.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_id: userId })
        })
        .then(r => r.json())
        .then(d => showToast(d.message, d.success ? 'success' : 'error'))
        .catch(e => showToast('Error sending reset email', 'error'));
    }
}

// Password form submission
document.getElementById('password-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const newPass = document.getElementById('new_password').value;
    const confirmPass = document.getElementById('confirm_password').value;
    const notifyUser = document.getElementById('notify_user').checked;
    
    if (!newPass) {
        showToast('Please enter a password', 'error');
        return;
    }
    
    if (newPass !== confirmPass) {
        showToast('Passwords do not match', 'error');
        return;
    }
    
    if (newPass.length < 8) {
        showToast('Password must be at least 8 characters', 'error');
        return;
    }
    
    if (confirm('Set this new password for the user?')) {
        fetch(`<?= BASE_PATH ?>/api/admin/users/set-password.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                user_id: userId, 
                password: newPass,
                notify_user: notifyUser
            })
        })
        .then(r => {
            if (!r.ok) {
                throw new Error(`HTTP ${r.status}: ${r.statusText}`);
            }
            return r.json();
        })
        .then(d => {
            if (d.success) {
                showToast(d.message || 'Password updated successfully', 'success');
                document.getElementById('new_password').value = '';
                document.getElementById('confirm_password').value = '';
            } else {
                showToast(d.message || 'Failed to update password', 'error');
            }
        })
        .catch(e => {
            console.error('[v0] Password update error:', e);
            showToast('Error setting password: ' + e.message, 'error');
        });
    }
});

// Document upload form
document.getElementById('document-upload-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    fetch(`<?= BASE_PATH ?>/api/admin/upload-user-document.php`, {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(d => {
        showToast(d.message, d.success ? 'success' : 'error');
        if (d.success) setTimeout(() => location.reload(), 1500);
    })
    .catch(e => showToast('Error uploading document', 'error'));
});

// Verify document
function verifyDocument(docId) {
    if (confirm('Approve this document?')) {
        fetch(`<?= BASE_PATH ?>/api/admin/documents/verify.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ document_id: docId, status: 'approved' })
        })
        .then(r => r.json())
        .then(d => {
            showToast(d.message, d.success ? 'success' : 'error');
            if (d.success) setTimeout(() => location.reload(), 1000);
        })
        .catch(e => showToast('Error verifying document', 'error'));
    }
}

// Delete document
function deleteDocument(docId) {
    if (confirm('Delete this document? This cannot be undone.')) {
        fetch(`<?= BASE_PATH ?>/api/admin/documents/delete.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.JSON.stringify({ document_id: docId })
        })
        .then(r => r.json())
        .then(d => {
            showToast(d.message, d.success ? 'success' : 'error');
            if (d.success) setTimeout(() => location.reload(), 1000);
        })
        .catch(e => showToast('Error deleting document', 'error'));
    }
}

// Load circuits when region changes
document.getElementById('current_region_id').addEventListener('change', function() {
    loadCircuits(this.value);
});

document.getElementById('current_circuit_id').addEventListener('change', function() {
    loadSchools(this.value);
});

if (document.getElementById('current_region_id').value) {
    loadCircuits(document.getElementById('current_region_id').value, currentCircuitId);
}

function loadCircuits(regionId, selectedCircuitId = null) {
    const circuitSelect = document.getElementById('current_circuit_id');
    circuitSelect.innerHTML = '<option value="">Loading...</option>';
    
    if (!regionId) {
        circuitSelect.innerHTML = '<option value="">Select Circuit</option>';
        return;
    }
    
    fetch(`<?= BASE_PATH ?>/api/admin/circuits.php?region_id=${regionId}`)
        .then(r => r.json())
        .then(data => {
            circuitSelect.innerHTML = '<option value="">Select Circuit</option>';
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
                
                if (selectedCircuitId) {
                    loadSchools(selectedCircuitId, currentSchoolId);
                }
            }
        })
        .catch(e => {
            circuitSelect.innerHTML = '<option value="">Error loading circuits</option>';
        });
}

function loadSchools(circuitId, selectedSchoolId = null) {
    const schoolSelect = document.getElementById('current_school_id');
    schoolSelect.innerHTML = '<option value="">Loading...</option>';
    
    if (!circuitId) {
        schoolSelect.innerHTML = '<option value="">Select School</option>';
        return;
    }
    
    fetch(`<?= BASE_PATH ?>/api/admin/schools.php?circuit_id=${circuitId}`)
        .then(r => r.json())
        .then(data => {
            schoolSelect.innerHTML = '<option value="">Select School</option>';
            if (data.success && data.data) {
                data.data.forEach(school => {
                    const option = document.createElement('option');
                    option.value = school.id;
                    option.textContent = school.name;
                    if (selectedSchoolId && school.id == selectedSchoolId) {
                        option.selected = true;
                    }
                    schoolSelect.appendChild(option);
                });
            }
        })
        .catch(e => {
            schoolSelect.innerHTML = '<option value="">Error loading schools</option>';
        });
}

// Form submissions
document.getElementById('basic-info-form').addEventListener('submit', function(e) {
    e.preventDefault();
    submitForm(this, 'basic');
});

document.getElementById('status-form').addEventListener('submit', function(e) {
    e.preventDefault();
    submitForm(this, 'status');
});

document.getElementById('plan-form').addEventListener('submit', function(e) {
    e.preventDefault();
    submitForm(this, 'plan');
});

document.getElementById('school-form').addEventListener('submit', function(e) {
    e.preventDefault();
    submitForm(this, 'school');
});

// NEWLY ADDED: Teaching Details Section form handler
document.getElementById('teaching-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    const data = Object.fromEntries(formData);
    data.update_type = 'teaching'; // Add a specific type for teaching details
    
    try {
        const response = await fetch(`${BASE_PATH}/api/admin/users/update.php`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast('Teaching details updated successfully!', 'success');
        } else {
            showError(result.message || 'Failed to update teaching details');
        }
    } catch (error) {
        console.error('[v0] Error:', error);
        showError('An error occurred while updating teaching details');
    }
});


function submitForm(form, type) {
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());
    data.update_type = type;
    
    fetch(`<?= BASE_PATH ?>/api/admin/users/update.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(r => r.json())
    .then(d => {
        showToast(d.message, d.success ? 'success' : 'error');
    })
    .catch(e => {
        showToast('Error saving changes', 'error');
    });
}

function upgradePlan(plan) {
    if (confirm(`Upgrade user to ${plan.charAt(0).toUpperCase() + plan.slice(1)} plan?`)) {
        fetch(`<?= BASE_PATH ?>/api/admin/users/update-plan.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                user_id: userId, 
                plan: plan,
                action: 'upgrade'
            })
        })
        .then(r => r.json())
        .then(d => {
            showToast(d.message, d.success ? 'success' : 'error');
            if (d.success) {
                document.getElementById('selected_package').value = plan;
                if (plan !== 'free') {
                    document.getElementById('is_premium').value = '1';
                }
                // Update payment status if upgrading to a paid plan
                if (plan !== 'free') {
                    document.getElementById('payment_status').value = 'pending'; // Default to pending
                } else {
                     document.getElementById('payment_status').value = 'not_required';
                }
            }
        })
        .catch(e => showToast('Error upgrading plan', 'error'));
    }
}

function downgradePlan(plan) {
    if (confirm(`Downgrade user to ${plan.charAt(0).toUpperCase() + plan.slice(1)} plan?`)) {
        fetch(`<?= BASE_PATH ?>/api/admin/users/update-plan.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                user_id: userId, 
                plan: plan,
                action: 'downgrade'
            })
        })
        .then(r => r.json())
        .then(d => {
            showToast(d.message, d.success ? 'success' : 'error');
            if (d.success) {
                document.getElementById('selected_package').value = plan;
                if (plan === 'free') {
                    document.getElementById('is_premium').value = '0';
                    document.getElementById('payment_status').value = 'not_required';
                } else {
                    document.getElementById('payment_status').value = 'pending'; // Or adjust as needed
                }
            }
        })
        .catch(e => showToast('Error downgrading plan', 'error'));
    }
}

function setPaymentExempt() {
    if (confirm('Mark this user\'s payment status as Exempt (Admin Override)?')) {
        fetch(`<?= BASE_PATH ?>/api/admin/users/update.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                user_id: userId, 
                payment_status: 'exempt',
                update_type: 'plan'
            })
        })
        .then(r => r.json())
        .then(d => {
            showToast(d.message, d.success ? 'success' : 'error');
            if (d.success) {
                document.getElementById('payment_status').value = 'exempt';
            }
        })
        .catch(e => showToast('Error marking payment as exempt', 'error'));
    }
}


function banUser() {
    const reason = prompt('Reason for banning this user:');
    if (reason !== null) {
        fetch(`<?= BASE_PATH ?>/api/admin/users/ban.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_id: userId, reason: reason })
        })
        .then(r => r.json())
        .then(d => {
            showToast(d.message, d.success ? 'success' : 'error');
            if (d.success) location.reload();
        })
        .catch(e => showToast('Error banning user', 'error'));
    }
}

function deleteUser() {
    if (confirm('Are you sure you want to permanently delete this user?')) {
        if (confirm('This will delete ALL user data. Continue?')) {
            fetch(`<?= BASE_PATH ?>/api/admin/users/delete.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: userId })
            })
            .then(r => r.json())
            .then(d => {
                showToast(d.message, d.success ? 'success' : 'error');
                if (d.success) {
                    window.location.href = '<?= BASE_PATH ?>/admin/users/index.php';
                }
            })
            .catch(e => showToast('Error deleting user', 'error'));
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const phaseSelect = document.querySelector('select[name="teaching_phase"]');
    const currentPhase = phaseSelect.value;
    
    if (currentPhase) {
        loadSubjectsForPhase(currentPhase);
    }
    
    phaseSelect.addEventListener('change', function() {
        loadSubjectsForPhase(this.value);
    });
});

async function loadSubjectsForPhase(phase) {
    const subjectsContainer = document.getElementById('subjects_container_edit');
    const gradesContainer = document.getElementById('grades_container_edit');
    
    if (!phase) {
        subjectsContainer.innerHTML = '<p class="text-xs text-gray-500 italic">Select a teaching phase first</p>';
        gradesContainer.innerHTML = '<p class="text-xs text-gray-500 italic">Select a teaching phase first</p>';
        return;
    }
    
    try {
        const response = await fetch(`${BASE_PATH}/api/subjects/get-by-phase.php?phase=${encodeURIComponent(phase.replace(/-/g, ' ').replace(/\b\w/g, l => l.toUpperCase()))}`);
        const data = await response.json();
        
        if (!data.success) {
            console.error('[v0] Failed to load subjects:', data.message);
            return;
        }
        
        // Render subjects with grouping
        const subjectsByType = {};
        data.subjects.forEach(subject => {
            const type = subject.subject_type || 'Other';
            if (!subjectsByType[type]) subjectsByType[type] = [];
            subjectsByType[type].push(subject);
        });
        
        let subjectsHTML = '<div class="space-y-2">';
        const typeOrder = ['Compulsory', 'Core', 'Language', 'Elective', 'Practical', 'Other'];
        
        typeOrder.forEach(type => {
            if (subjectsByType[type] && subjectsByType[type].length > 0) {
                subjectsHTML += `
                    <div class="border-b border-gray-200 pb-2 mb-2">
                        <div class="text-xs font-semibold text-gray-600 mb-1">${type}</div>
                        ${subjectsByType[type].map(subject => `
                            <div class="flex items-center p-1.5 hover:bg-gray-50 rounded">
                                <input type="checkbox" id="subject_edit_${subject.id}" value="${subject.subject_name}" class="mr-2 subject-checkbox-edit" onchange="updateSubjectsHidden()">
                                <label for="subject_edit_${subject.id}" class="text-sm text-gray-700">${subject.subject_name}</label>
                            </div>
                        `).join('')}
                    </div>
                `;
            }
        });
        subjectsHTML += '</div>';
        subjectsContainer.innerHTML = subjectsHTML;
        
        // Render grades
        const gradesList = Object.values(data.grades);
        gradesContainer.innerHTML = `
            <div class="space-y-2">
                ${gradesList.map(grade => `
                    <div class="flex items-center p-2 hover:bg-gray-50 rounded">
                        <input type="checkbox" id="grade_edit_${grade.replace(/\s+/g, '_')}" value="${grade}" class="mr-2 grade-checkbox-edit" onchange="updateGradesHidden()">
                        <label for="grade_edit_${grade.replace(/\s+/g, '_')}" class="text-sm text-gray-700">${grade}</label>
                    </div>
                `).join('')}
            </div>
        `;
        
        // Restore previously selected subjects and grades
        restoreSelections();
        
    } catch (error) {
        console.error('[v0] Error loading subjects:', error);
    }
}

function updateSubjectsHidden() {
    const selected = Array.from(document.querySelectorAll('.subject-checkbox-edit:checked')).map(cb => cb.value);
    document.getElementById('subjects_hidden_edit').value = selected.join(',');
}

function updateGradesHidden() {
    const selected = Array.from(document.querySelectorAll('.grade-checkbox-edit:checked')).map(cb => cb.value);
    document.getElementById('grades_hidden_edit').value = selected.join(',');
}

function restoreSelections() {
    const currentSubjects = document.getElementById('subjects_hidden_edit').value.split(',').map(s => s.trim()).filter(s => s);
    const currentGrades = document.getElementById('grades_hidden_edit').value.split(',').map(g => g.trim()).filter(g => g);
    
    currentSubjects.forEach(subject => {
        const checkbox = Array.from(document.querySelectorAll('.subject-checkbox-edit')).find(cb => cb.value === subject);
        if (checkbox) checkbox.checked = true;
    });
    
    currentGrades.forEach(grade => {
        const checkbox = Array.from(document.querySelectorAll('.grade-checkbox-edit')).find(cb => cb.value === grade);
        if (checkbox) checkbox.checked = true;
    });
}

</script>

<?php $layout->renderFooter(); ?>
