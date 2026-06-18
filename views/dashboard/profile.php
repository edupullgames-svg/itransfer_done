<?php
/**
 * User Profile Page - Full Data from Onboarding
 * Updated to use CDN avatar URLs and improved mobile responsiveness
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/AvatarHelper.php'; // 

if (!Auth::check()) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$user = Auth::user();
$userId = $user['id'];
$userPlan = PlanHelper::getUserPlan($pdo, $userId);
$isPremium = PlanHelper::isPremium($userPlan);
$isStandard = PlanHelper::isStandardOrHigher($userPlan) && !$isPremium;

// Theme classes
$themeBg = $isPremium ? 'bg-gray-950' : 'bg-gray-50';
$themeCard = $isPremium ? 'bg-gray-900/90 border-white/10' : 'bg-white border-gray-200';
$themeText = $isPremium ? 'text-white' : 'text-gray-900';
$themeTextMuted = $isPremium ? 'text-gray-400' : 'text-gray-600';
$themeInput = $isPremium ? 'bg-gray-800 border-gray-700 text-white' : 'bg-white border-gray-300 text-gray-900';
$themeBtnPrimary = $isPremium ? 'bg-amber-500 hover:bg-amber-400 text-black' : 'bg-blue-600 hover:bg-blue-700 text-white';

try {
    $stmt = $pdo->prepare("
        SELECT 
            u.*,
            p.bio,
            p.employer_code as profile_employer_code,
            p.id_number as profile_id_number,
            p.subjects_taught,
            p.grades_taught,
            p.qualification,
            p.years_experience,
            p.experience_years,
            p.employment_status,
            p.preferred_regions,
            p.preferred_schools,
            p.academic_background,
            p.profile_visibility,
            p.teaching_phase,
            p.primary_teaching_phase,
            p.teaching_phases,
            s.name as school_name,
            s.id as school_id,
            c.name as circuit_name,
            c.id as circuit_id,
            r.name as region_name,
            r.id as region_id
        FROM users u
        LEFT JOIN profiles p ON u.id = p.user_id
        LEFT JOIN schools s ON COALESCE(p.current_school_id, u.current_school_id) = s.id
        LEFT JOIN circuits c ON COALESCE(s.circuit_id, p.current_circuit_id, u.current_circuit_id) = c.id
        LEFT JOIN regions r ON COALESCE(c.region_id, p.current_region_id, u.current_region_id) = r.id
        WHERE u.id = ?
    ");
    $stmt->execute([$userId]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$profile) {
        $profile = $user;
    }
} catch (Exception $e) {
    error_log("Profile fetch error: " . $e->getMessage());
    $profile = $user;
}

// Get all regions for dropdown
$regions = [];
try {
    $regions = $pdo->query("SELECT id, name FROM regions ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Get subjects for dropdown
$allSubjects = [];
try {
    $allSubjects = $pdo->query("SELECT id, name FROM subjects ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Get documents
$documents = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM documents WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$userId]);
    $docs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($docs as $doc) {
        $documents[$doc['document_type']] = $doc;
    }
} catch (Exception $e) {
    // Try user_documents table as fallback
    try {
        $stmt = $pdo->prepare("SELECT * FROM user_documents WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
        $docs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($docs as $doc) {
            $documents[$doc['document_type']] = $doc;
        }
    } catch (Exception $e2) {}
}

// Required documents
$requiredDocs = [
    'id_document' => ['label' => 'ID Document / Passport', 'icon' => 'id-card', 'required' => true],
    'proof_of_residence' => ['label' => 'Proof of Residence', 'icon' => 'home', 'required' => true],
    'teaching_certificate' => ['label' => 'Teaching Certificate', 'icon' => 'award', 'required' => true],
    'appointment_letter' => ['label' => 'Appointment Letter', 'icon' => 'file-text', 'required' => true],
    'transfer_letter' => ['label' => 'Transfer Request Letter', 'icon' => 'send', 'required' => false],
];

// Profile strength calculation
$strengthFields = [
    'name' => !empty($profile['name']),
    'email' => !empty($profile['email']),
    'phone' => !empty($profile['phone']),
    'gender' => !empty($profile['gender']),
    'id_number' => !empty($profile['id_number']) || !empty($profile['profile_id_number']),
    'employer_code' => !empty($profile['employer_code']) || !empty($profile['profile_employer_code']),
    'school' => !empty($profile['school_name']),
    'subjects' => !empty($profile['subjects_taught']),
    'bio' => !empty($profile['bio']),
];
$profileStrength = round((array_sum($strengthFields) / count($strengthFields)) * 100);

$avatarPath = AvatarHelper::getAvatarUrl($profile);
$defaultAvatar = AvatarHelper::getDefaultAvatar($profile);

require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen <?= $themeBg ?> pb-24 lg:pb-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-6"> <!-- py-4 sm:py-6 -->
        <div class="flex flex-col lg:flex-row gap-6">
            
            <!-- Sidebar -->
            <div class="hidden lg:block w-64 shrink-0">
                <div class="sticky top-24">
                    <?php require_once __DIR__ . '/../partials/sidebar.php'; ?>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="flex-1 min-w-0 lg:pl-6 space-y-4 sm:space-y-6"> <!-- space-y-4 sm:space-y-6 -->
                
                <!-- Profile Header -->
                <div class="<?= $themeCard ?> border rounded-2xl p-4 sm:p-6 relative overflow-hidden"> <!-- p-4 sm:p-6 -->
                    <?php if ($isPremium): ?>
                    <div class="absolute inset-0 bg-gradient-to-br from-amber-500/10 to-orange-500/5"></div>
                    <?php endif; ?>
                    
                    <div class="relative z-10 flex flex-col sm:flex-row items-center gap-4 sm:gap-6"> <!-- sm:flex-row, gap-4 sm:gap-6 -->
                        <!-- Avatar -->
                        <!-- Avatar with real-time upload capability -->
                        <div class="relative group">
                            <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-full p-1 <?= $isPremium ? 'bg-gradient-to-tr from-amber-400 to-orange-500' : 'bg-gradient-to-tr from-blue-500 to-purple-600' ?>">
                                <img src="<?= htmlspecialchars($avatarPath) ?>" alt="Profile" 
                                     class="w-full h-full rounded-full object-cover border-4 <?= $isPremium ? 'border-gray-900' : 'border-white' ?> bg-gray-200"
                                     id="profile-avatar"
                                     onerror="this.onerror=null; this.src='<?= htmlspecialchars($defaultAvatar) ?>';"> <!-- onerror with defaultAvatar -->
                            </div>
                            <label class="absolute inset-0 flex items-center justify-center bg-black/50 rounded-full opacity-0 group-hover:opacity-100 transition cursor-pointer">
                                <i data-lucide="camera" class="w-8 h-8 text-white"></i>
                                <input type="file" class="hidden" accept="image/*" onchange="uploadAvatar(this)" id="avatar-input">
                            </label>
                            <?php if ($isPremium): ?>
                            <div class="absolute -bottom-1 -right-1 bg-gradient-to-r from-amber-400 to-orange-500 text-black text-xs font-bold px-2 py-1 rounded-full flex items-center gap-1">
                                <i data-lucide="crown" class="w-3 h-3"></i> ELITE
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="flex-1 text-center sm:text-left"> <!-- sm:text-left -->
                            <h1 class="text-xl sm:text-2xl font-bold <?= $themeText ?>"><?= htmlspecialchars($profile['name'] ?? 'User') ?></h1>
                            <p class="<?= $themeTextMuted ?> capitalize text-sm sm:text-base"><?= htmlspecialchars($profile['role'] ?? 'Teacher') ?></p> <!-- text-sm sm:text-base -->
                            <p class="text-xs sm:text-sm <?= $themeTextMuted ?> mt-1"><?= htmlspecialchars($profile['email'] ?? '') ?></p> <!-- text-xs sm:text-sm -->
                            
                            <!-- Profile Strength -->
                            <div class="mt-4 max-w-xs mx-auto sm:mx-0"> <!-- mx-auto sm:mx-0 -->
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="<?= $themeTextMuted ?>">Profile Strength</span>
                                    <span class="font-bold <?= $profileStrength >= 80 ? 'text-green-500' : ($profileStrength >= 50 ? 'text-amber-500' : 'text-red-500') ?>"><?= $profileStrength ?>%</span>
                                </div>
                                <div class="h-2 bg-gray-200 rounded-full overflow-hidden <?= $isPremium ? 'bg-gray-800' : '' ?>">
                                    <div class="h-full rounded-full <?= $profileStrength >= 80 ? 'bg-green-500' : ($profileStrength >= 50 ? 'bg-amber-500' : 'bg-red-500') ?>" style="width: <?= $profileStrength ?>%"></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex gap-4 text-center">
                            <div class="<?= $isPremium ? 'bg-gray-800' : 'bg-gray-50' ?> px-4 py-2 rounded-xl">
                                <p class="text-xl font-bold <?= $isPremium ? 'text-amber-400' : 'text-blue-600' ?>">
                                    <?php
                                    $reqCount = 0;
                                    try {
                                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM transfer_requests WHERE user_id = ?");
                                        $stmt->execute([$userId]);
                                        $reqCount = (int)$stmt->fetchColumn();
                                    } catch (Exception $e) {}
                                    echo $reqCount;
                                    ?>
                                </p>
                                <p class="text-xs <?= $themeTextMuted ?>">Requests</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Personal Information -->
                <div class="<?= $themeCard ?> border rounded-2xl p-4 sm:p-6"> <!-- p-4 sm:p-6 -->
                    <div class="flex items-center justify-between mb-4 sm:mb-6"> <!-- mb-4 sm:mb-6 -->
                        <h2 class="text-base sm:text-lg font-bold <?= $themeText ?> flex items-center gap-2"> <!-- text-base sm:text-lg -->
                            <i data-lucide="user" class="w-4 h-4 sm:w-5 sm:h-5 <?= $isPremium ? 'text-amber-400' : 'text-blue-500' ?>"></i> <!-- w-4 h-4 sm:w-5 sm:h-5 -->
                            Personal Information
                        </h2>
                        <button onclick="toggleEdit('personal')" class="text-sm <?= $isPremium ? 'text-amber-400' : 'text-blue-600' ?> font-medium hover:underline">Edit</button>
                    </div>
                    
                    <form id="personal-form" class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4"> <!-- sm:grid-cols-2, gap-3 sm:gap-4 -->
                        <div>
                            <label class="block text-xs sm:text-sm font-medium <?= $themeTextMuted ?> mb-1">Full Name</label> <!-- text-xs sm:text-sm -->
                            <input type="text" name="name" value="<?= htmlspecialchars($profile['name'] ?? '') ?>" 
                                   class="w-full px-3 sm:px-4 py-2 sm:py-2.5 text-sm <?= $themeInput ?> border rounded-xl" readonly> <!-- px-3 sm:px-4 py-2 sm:py-2.5 text-sm -->
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-medium <?= $themeTextMuted ?> mb-1">Email</label> <!-- text-xs sm:text-sm -->
                            <input type="email" name="email" value="<?= htmlspecialchars($profile['email'] ?? '') ?>" 
                                   class="w-full px-3 sm:px-4 py-2 sm:py-2.5 text-sm <?= $themeInput ?> border rounded-xl" readonly> <!-- px-3 sm:px-4 py-2 sm:py-2.5 text-sm -->
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-medium <?= $themeTextMuted ?> mb-1">Phone</label> <!-- text-xs sm:text-sm -->
                            <input type="tel" name="phone" value="<?= htmlspecialchars($profile['phone'] ?? '') ?>" 
                                   class="w-full px-3 sm:px-4 py-2 sm:py-2.5 text-sm <?= $themeInput ?> border rounded-xl" readonly> <!-- px-3 sm:px-4 py-2 sm:py-2.5 text-sm -->
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-medium <?= $themeTextMuted ?> mb-1">Gender</label> <!-- text-xs sm:text-sm -->
                            <select name="gender" id="gender-select" class="w-full px-3 sm:px-4 py-2 sm:py-2.5 text-sm <?= $themeInput ?> border rounded-xl" disabled> <!-- id="gender-select", px-3 sm:px-4 py-2 sm:py-2.5 text-sm -->
                                <option value="">Select Gender</option>
                                <option value="male" <?= ($profile['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                                <option value="female" <?= ($profile['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                                <option value="other" <?= ($profile['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                        <!-- Enhanced teaching phase display with better visual hierarchy -->
                        <div class="sm:col-span-2">
                            <label class="block text-xs sm:text-sm font-medium <?= $themeTextMuted ?> mb-2">Teaching Phase</label>
                            <div class="flex items-center justify-between gap-4">
                                <div class="flex-1 px-4 py-3 text-sm <?= $themeInput ?> border rounded-xl bg-gradient-to-r from-gray-50 to-white flex items-center gap-3">
                                    <?php
                                    $teachingPhase = $profile['primary_teaching_phase'] ?? $profile['teaching_phase'] ?? 'Not set';
                                    $phaseIcons = [
                                        'junior-primary' => 'baby',
                                        'upper-primary' => 'book-open',
                                        'junior-secondary' => 'school',
                                        'senior-secondary' => 'award'
                                    ];
                                    $phaseColors = [
                                        'junior-primary' => 'text-pink-600',
                                        'upper-primary' => 'text-blue-600',
                                        'junior-secondary' => 'text-green-600',
                                        'senior-secondary' => 'text-orange-600'
                                    ];
                                    $icon = $phaseIcons[$teachingPhase] ?? 'graduation-cap';
                                    $color = $phaseColors[$teachingPhase] ?? 'text-blue-500';
                                    ?>
                                    <i data-lucide="<?= $icon ?>" class="w-5 h-5 <?= $color ?>"></i>
                                    <span class="font-semibold text-gray-900 capitalize">
                                        <?= htmlspecialchars(str_replace('-', ' ', ucfirst($teachingPhase))) ?>
                                    </span>
                                    
                                    <?php
                                    if (!empty($profile['teaching_phases'])) {
                                        $phases = json_decode($profile['teaching_phases'], true);
                                        if (is_array($phases) && count($phases) > 1) {
                                            $otherPhases = array_diff(array_keys($phases), [$teachingPhase]);
                                            if (!empty($otherPhases)) {
                                                echo '<button onclick="toggleMultiPhaseDetails()" class="ml-auto px-3 py-1.5 text-xs font-medium bg-indigo-100 text-indigo-700 rounded-full hover:bg-indigo-200 transition flex items-center gap-1">
                                                    <i data-lucide="layers" class="w-3 h-3"></i>
                                                    +' . count($otherPhases) . ' more phases
                                                </button>';
                                            }
                                        }
                                    }
                                    ?>
                                </div>
                                <?php if (in_array(strtolower($user['role']), ['teacher', 'hod', 'principal'])): ?>
                                <a href="<?= BASE_PATH ?>/dashboard/edit-phases" 
                                   class="px-4 py-2.5 <?= $isPremium ? 'bg-blue-600 hover:bg-blue-700' : 'bg-slate-900 hover:bg-slate-800' ?> text-white rounded-lg text-sm font-medium transition shadow-sm">
                                    <span class="inline-flex items-center gap-1.5">
                                        <i data-lucide="edit-2" class="w-4 h-4"></i>
                                        Edit Phases
                                    </span>
                                </a>
                                <?php endif; ?>
                            </div>
                            <p class="text-xs <?= $themeTextMuted ?> mt-1.5">Your primary teaching phase for matching. You can teach multiple phases.</p>
                            
                            <?php
                            if (!empty($profile['teaching_phases'])) {
                                $phases = json_decode($profile['teaching_phases'], true);
                                if (is_array($phases) && count($phases) > 1) {
                                    echo '<div id="multiPhaseDetails" class="hidden mt-4 space-y-3 border-t pt-4">';
                                    
                                    foreach ($phases as $phaseName => $phaseData) {
                                        if ($phaseName === $teachingPhase) continue; // Skip primary phase
                                        
                                        $phaseIcon = $phaseIcons[$phaseName] ?? 'graduation-cap';
                                        $phaseColor = $phaseColors[$phaseName] ?? 'text-gray-600';
                                        $phaseLabel = str_replace('-', ' ', ucwords($phaseName));
                                        
                                        $subjects = is_array($phaseData['subjects']) ? $phaseData['subjects'] : [];
                                        $grades = is_array($phaseData['grades']) ? $phaseData['grades'] : [];
                                        
                                        echo '<div class="bg-gradient-to-r from-gray-50 to-white border border-gray-200 rounded-xl p-4">';
                                        echo '<div class="flex items-center gap-2 mb-3">';
                                        echo '<i data-lucide="' . $phaseIcon . '" class="w-5 h-5 ' . $phaseColor . '"></i>';
                                        echo '<h4 class="font-semibold text-gray-900">' . $phaseLabel . '</h4>';
                                        echo '</div>';
                                        
                                        echo '<div class="grid grid-cols-1 md:grid-cols-2 gap-4">';
                                        
                                        // Subjects
                                        echo '<div>';
                                        echo '<label class="block text-xs font-medium text-gray-600 mb-2">Subjects:</label>';
                                        if (!empty($subjects)) {
                                            echo '<div class="flex flex-wrap gap-1.5">';
                                            foreach ($subjects as $subject) {
                                                echo '<span class="px-2.5 py-1 text-xs font-medium bg-blue-100 text-blue-700 rounded-full">' . htmlspecialchars($subject) . '</span>';
                                            }
                                            echo '</div>';
                                        } else {
                                            echo '<p class="text-sm text-gray-500 italic">No subjects specified</p>';
                                        }
                                        echo '</div>';
                                        
                                        // Grades
                                        echo '<div>';
                                        echo '<label class="block text-xs font-medium text-gray-600 mb-2">Grades:</label>';
                                        if (!empty($grades)) {
                                            echo '<div class="flex flex-wrap gap-1.5">';
                                            foreach ($grades as $grade) {
                                                echo '<span class="px-2.5 py-1 text-xs font-medium bg-green-100 text-green-700 rounded-full">Grade ' . htmlspecialchars($grade) . '</span>';
                                            }
                                            echo '</div>';
                                        } else {
                                            echo '<p class="text-sm text-gray-500 italic">No grades specified</p>';
                                        }
                                        echo '</div>';
                                        
                                        echo '</div>';
                                        echo '</div>';
                                    }
                                    
                                    echo '</div>';
                                }
                            }
                            ?>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs sm:text-sm font-medium <?= $themeTextMuted ?> mb-1">ID Number</label>
                            <input type="text" name="id_number" value="<?= htmlspecialchars($profile['id_number'] ?? $profile['profile_id_number'] ?? '') ?>" 
                                   class="w-full px-3 sm:px-4 py-2 sm:py-2.5 text-sm <?= $themeInput ?> border rounded-xl" readonly> <!-- px-3 sm:px-4 py-2 sm:py-2.5 text-sm -->
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs sm:text-sm font-medium <?= $themeTextMuted ?> mb-1">Bio</label>
                            <textarea name="bio" rows="3" class="w-full px-3 sm:px-4 py-2 sm:py-2.5 text-sm <?= $themeInput ?> border rounded-xl resize-none" readonly><?= htmlspecialchars($profile['bio'] ?? '') ?></textarea>
                        </div>
                        <div class="sm:col-span-2 hidden" id="personal-save-btn">
                            <button type="button" onclick="saveSection('personal')" class="w-full sm:w-auto <?= $themeBtnPrimary ?> px-6 py-2.5 rounded-xl font-bold text-sm">Save Changes</button> <!-- w-full sm:w-auto, text-sm -->
                        </div>
                    </form>
                </div>

                <!-- Work Information -->
                <div class="<?= $themeCard ?> border rounded-2xl p-4 sm:p-6"> <!-- p-4 sm:p-6 -->
                    <div class="flex items-center justify-between mb-4 sm:mb-6"> <!-- mb-4 sm:mb-6 -->
                        <h2 class="text-base sm:text-lg font-bold <?= $themeText ?> flex items-center gap-2"> <!-- text-base sm:text-lg -->
                            <i data-lucide="briefcase" class="w-4 h-4 sm:w-5 sm:h-5 <?= $isPremium ? 'text-amber-400' : 'text-blue-500' ?>"></i> <!-- w-4 h-4 sm:w-5 sm:h-5 -->
                            Work Information
                        </h2>
                        <button onclick="toggleEdit('work')" class="text-sm <?= $isPremium ? 'text-amber-400' : 'text-blue-600' ?> font-medium hover:underline">Edit</button>
                    </div>
                    
                    <form id="work-form" class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4"> <!-- sm:grid-cols-2, gap-3 sm:gap-4 -->
                        <div>
                            <label class="block text-xs sm:text-sm font-medium <?= $themeTextMuted ?> mb-1">Role</label> <!-- text-xs sm:text-sm -->
                            <select name="role" class="w-full px-3 sm:px-4 py-2 sm:py-2.5 text-sm <?= $themeInput ?> border rounded-xl" disabled> <!-- px-3 sm:px-4 py-2 sm:py-2.5 text-sm -->
                                <option value="teacher" <?= ($profile['role'] ?? '') === 'teacher' ? 'selected' : '' ?>>Teacher</option>
                                <option value="hod" <?= ($profile['role'] ?? '') === 'hod' ? 'selected' : '' ?>>HOD</option>
                                <option value="principal" <?= ($profile['role'] ?? '') === 'principal' ? 'selected' : '' ?>>Principal</option>
                                <option value="secretary" <?= ($profile['role'] ?? '') === 'secretary' ? 'selected' : '' ?>>Secretary</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-medium <?= $themeTextMuted ?> mb-1">Qualification</label> <!-- text-xs sm:text-sm -->
                            <select name="qualification" class="w-full px-3 sm:px-4 py-2 sm:py-2.5 text-sm <?= $themeInput ?> border rounded-xl" disabled> <!-- px-3 sm:px-4 py-2 sm:py-2.5 text-sm -->
                                <option value="">Select</option>
                                <option value="Certificate" <?= ($profile['qualification'] ?? '') === 'Certificate' ? 'selected' : '' ?>>Certificate</option>
                                <option value="Diploma" <?= ($profile['qualification'] ?? '') === 'Diploma' ? 'selected' : '' ?>>Diploma</option>
                                <option value="Bachelor's Degree" <?= ($profile['qualification'] ?? '') === "Bachelor's Degree" ? 'selected' : '' ?>>Bachelor's Degree</option>
                                <option value="Honours Degree" <?= ($profile['qualification'] ?? '') === 'Honours Degree' ? 'selected' : '' ?>>Honours Degree</option>
                                <option value="Master's Degree" <?= ($profile['qualification'] ?? '') === "Master's Degree" ? 'selected' : '' ?>>Master's Degree</option>
                                <option value="Doctorate" <?= ($profile['qualification'] ?? '') === 'Doctorate' ? 'selected' : '' ?>>Doctorate</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-medium <?= $themeTextMuted ?> mb-1">Years of Experience</label> <!-- text-xs sm:text-sm -->
                            <input type="number" name="years_experience" value="<?= htmlspecialchars($profile['years_experience'] ?? $profile['experience_years'] ?? '') ?>" 
                                   class="w-full px-3 sm:px-4 py-2 sm:py-2.5 text-sm <?= $themeInput ?> border rounded-xl" readonly> <!-- px-3 sm:px-4 py-2 sm:py-2.5 text-sm -->
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-medium <?= $themeTextMuted ?> mb-1">Employment Status</label> <!-- text-xs sm:text-sm -->
                            <select name="employment_status" class="w-full px-3 sm:px-4 py-2 sm:py-2.5 text-sm <?= $themeInput ?> border rounded-xl" disabled> <!-- px-3 sm:px-4 py-2 sm:py-2.5 text-sm -->
                                <option value="permanent" <?= ($profile['employment_status'] ?? '') === 'permanent' ? 'selected' : '' ?>>Permanent</option>
                                <option value="contract" <?= ($profile['employment_status'] ?? '') === 'contract' ? 'selected' : '' ?>>Contract</option>
                                <option value="temporary" <?= ($profile['employment_status'] ?? '') === 'temporary' ? 'selected' : '' ?>>Temporary</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2 hidden" id="work-save-btn"> <!-- sm:col-span-2 -->
                            <button type="button" onclick="saveSection('work')" class="w-full sm:w-auto <?= $themeBtnPrimary ?> px-6 py-2.5 rounded-xl font-bold text-sm">Save Changes</button> <!-- w-full sm:w-auto, text-sm -->
                        </div>
                    </form>
                </div>

                <!-- Current Location -->
                <div class="<?= $themeCard ?> border rounded-2xl p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-lg font-bold <?= $themeText ?> flex items-center gap-2">
                            <i data-lucide="map-pin" class="w-5 h-5 text-red-500"></i>
                            Current Location
                        </h2>
                        <button onclick="toggleEdit('location')" class="text-sm <?= $isPremium ? 'text-amber-400' : 'text-blue-600' ?> font-medium hover:underline">Edit</button>
                    </div>
                    
                    <form id="location-form" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium <?= $themeTextMuted ?> mb-1">Region</label>
                            <select name="current_region_id" id="current_region" class="w-full px-4 py-2.5 <?= $themeInput ?> border rounded-xl" disabled>
                                <option value="">Select Region</option>
                                <?php foreach ($regions as $r): ?>
                                <option value="<?= $r['id'] ?>" <?= ($profile['region_id'] ?? '') == $r['id'] ? 'selected' : '' ?>><?= htmlspecialchars($r['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium <?= $themeTextMuted ?> mb-1">Circuit</label>
                            <select name="current_circuit_id" id="current_circuit" class="w-full px-4 py-2.5 <?= $themeInput ?> border rounded-xl" disabled>
                                <option value="<?= $profile['circuit_id'] ?? '' ?>"><?= htmlspecialchars($profile['circuit_name'] ?? 'Select Circuit') ?></option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium <?= $themeTextMuted ?> mb-1">School</label>
                            <select name="current_school_id" id="current_school" class="w-full px-4 py-2.5 <?= $themeInput ?> border rounded-xl" disabled>
                                <option value="<?= $profile['school_id'] ?? '' ?>"><?= htmlspecialchars($profile['school_name'] ?? 'Select School') ?></option>
                            </select>
                        </div>
                        <div class="md:col-span-3 hidden" id="location-save-btn">
                            <button type="button" onclick="saveSection('location')" class="<?= $themeBtnPrimary ?> px-6 py-2.5 rounded-xl font-bold">Save Changes</button>
                        </div>
                    </form>
                </div>

                <!-- Subjects & Grades -->
                <div class="<?= $themeCard ?> border rounded-2xl p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-lg font-bold <?= $themeText ?> flex items-center gap-2">
                            <i data-lucide="book-open" class="w-5 h-5 <?= $isPremium ? 'text-amber-400' : 'text-blue-500' ?>"></i>
                            Subjects & Grades Taught
                        </h2>
                        <button onclick="toggleEdit('subjects')" class="text-sm <?= $isPremium ? 'text-amber-400' : 'text-blue-600' ?> font-medium hover:underline">Edit</button>
                    </div>
                    
                    <form id="subjects-form" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium <?= $themeTextMuted ?> mb-1">Subjects Taught</label>
                            <textarea name="subjects_taught" rows="3" class="w-full px-4 py-2.5 <?= $themeInput ?> border rounded-xl resize-none" readonly><?= htmlspecialchars($profile['subjects_taught'] ?? '') ?></textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-medium <?= $themeTextMuted ?> mb-1">Grades Taught</label>
                            <textarea name="grades_taught" rows="3" class="w-full px-4 py-2.5 <?= $themeInput ?> border rounded-xl resize-none" readonly><?= htmlspecialchars($profile['grades_taught'] ?? '') ?></textarea>
                        </div>
                        <div class="md:col-span-2 hidden" id="subjects-save-btn">
                            <button type="button" onclick="saveSection('subjects')" class="<?= $themeBtnPrimary ?> px-6 py-2.5 rounded-xl font-bold">Save Changes</button>
                        </div>
                    </form>
                </div>

                <!-- Documents -->
                <div class="<?= $themeCard ?> border rounded-2xl p-6">
                    <h2 class="text-lg font-bold <?= $themeText ?> flex items-center gap-2 mb-6">
                        <i data-lucide="folder" class="w-5 h-5 <?= $isPremium ? 'text-amber-400' : 'text-blue-500' ?>"></i>
                        Documents
                        <span class="text-sm font-normal <?= $themeTextMuted ?>">(5 Required for Verification)</span>
                    </h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <?php foreach ($requiredDocs as $docType => $docInfo): 
                            $hasDoc = isset($documents[$docType]);
                            $isVerified = $hasDoc && !empty($documents[$docType]['is_verified']);
                        ?>
                        <div class="<?= $isPremium ? 'bg-gray-800' : 'bg-gray-50' ?> rounded-xl p-4 border <?= $hasDoc ? ($isVerified ? 'border-green-500' : 'border-amber-500') : 'border-dashed border-gray-300' ?>">
                            <div class="flex items-start justify-between mb-3">
                                <div class="flex items-center gap-2">
                                    <div class="w-10 h-10 rounded-lg <?= $hasDoc ? ($isVerified ? 'bg-green-500/20' : 'bg-amber-500/20') : ($isPremium ? 'bg-gray-700' : 'bg-gray-200') ?> flex items-center justify-center">
                                        <i data-lucide="<?= $docInfo['icon'] ?>" class="w-5 h-5 <?= $hasDoc ? ($isVerified ? 'text-green-500' : 'text-amber-500') : $themeTextMuted ?>"></i>
                                    </div>
                                    <div>
                                        <p class="font-medium text-sm <?= $themeText ?>"><?= $docInfo['label'] ?></p>
                                        <?php if ($docInfo['required']): ?>
                                        <p class="text-xs text-red-500">Required</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if ($hasDoc): ?>
                                <span class="text-xs px-2 py-1 rounded-full <?= $isVerified ? 'bg-green-500/20 text-green-500' : 'bg-amber-500/20 text-amber-500' ?>">
                                    <?= $isVerified ? 'Verified' : 'Pending' ?>
                                </span>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($hasDoc): ?>
                            <div class="flex gap-2">
                                <a href="<?= BASE_PATH ?>/api/documents/view.php?id=<?= $documents[$docType]['id'] ?>" target="_blank" 
                                   class="flex-1 text-center py-2 text-sm <?= $isPremium ? 'bg-gray-700 text-white' : 'bg-white text-gray-700' ?> border <?= $isPremium ? 'border-gray-600' : 'border-gray-300' ?> rounded-lg hover:opacity-80">
                                    View
                                </a>
                                <label class="flex-1 text-center py-2 text-sm <?= $themeBtnPrimary ?> rounded-lg cursor-pointer hover:opacity-90">
                                    Replace
                                    <input type="file" class="hidden" accept=".pdf,.jpg,.jpeg,.png" onchange="uploadDocument('<?= $docType ?>', this)">
                                </label>
                            </div>
                            <?php else: ?>
                            <label class="block w-full text-center py-3 border-2 border-dashed <?= $isPremium ? 'border-gray-600 hover:border-amber-500' : 'border-gray-300 hover:border-blue-500' ?> rounded-lg cursor-pointer transition">
                                <i data-lucide="upload" class="w-5 h-5 mx-auto mb-1 <?= $themeTextMuted ?>"></i>
                                <span class="text-sm <?= $themeTextMuted ?>">Upload Document</span>
                                <input type="file" class="hidden" accept=".pdf,.jpg,.jpeg,.png" onchange="uploadDocument('<?= $docType ?>', this)">
                            </label>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../partials/mobile-nav.php'; ?>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';
const CONFIG = {
    basePath: BASE_PATH,
    isPremium: <?= $isPremium ? 'true' : 'false' ?>
};

let editingSections = {
    personal: false,
    work: false,
    location: false,
    subjects: false
};


async function saveSection(section) {
    const form = document.getElementById(section + '-form');
    if (!form) {
        console.error('[v0] Form not found:', section + '-form');
        return;
    }
    
    const formData = new FormData(form);
    formData.append('section', section);
    
    const saveBtn = form.querySelector('button[onclick*="saveSection"]');
    const originalText = saveBtn ? saveBtn.innerHTML : '';
    if (saveBtn) {
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<div class="inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin mr-2"></div>Saving...';
    }
    
    try {
        const response = await fetch(`${BASE_PATH}/api/profile/update.php`, {
            method: 'POST',
            body: formData
        });
        
        console.log('[v0] Profile update response status:', response.status);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const data = await response.json();
        console.log('[v0] Profile update data:', data);
        
        if (data.success) {
            toggleEdit(section);
            showToast('Profile updated successfully!', 'success');
            
            if (section === 'personal' && data.avatar_url) {
                const avatarImg = document.getElementById('profile-avatar');
                if (avatarImg) {
                    avatarImg.src = data.avatar_url;
                }
            }
        } else {
            showToast(data.message || 'Failed to update profile', 'error');
        }
    } catch (error) {
        console.error('[v0] Profile update error:', error);
        showToast('Connection error: ' + error.message, 'error');
    } finally {
        if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.innerHTML = originalText;
        }
    }
}

// Re-initialize editingSections on DOMContentLoaded
// let editingSections = {}; // This line is commented out as it's already defined above

// Toggle edit mode for sections
function toggleEdit(section) {
    const form = document.getElementById(section + '-form');
    const saveBtn = document.getElementById(section + '-save-btn');
    
    if (!form) return;
    
    editingSections[section] = !editingSections[section];
    
    const inputs = form.querySelectorAll('input, select, textarea');
    inputs.forEach(input => {
        // Ensure all inputs are properly toggled
        if (editingSections[section]) {
            input.removeAttribute('readonly');
            input.removeAttribute('disabled');
        } else {
            if (input.tagName === 'SELECT') {
                input.setAttribute('disabled', true);
            } else {
                input.setAttribute('readonly', true);
            }
        }
    });
    
    if (saveBtn) {
        if (editingSections[section]) {
            saveBtn.classList.remove('hidden');
        } else {
            saveBtn.classList.add('hidden');
        }
    }
}

// Save section data - This function is now replaced by the enhanced saveSection above.
// async function saveSection(section) { ... } // Removed to avoid duplication

async function uploadAvatar(input) {
    if (!input.files || !input.files[0]) return;
    
    const file = input.files[0];
    
    // Validate file size (5MB max)
    if (file.size > 5 * 1024 * 1024) {
        showToast('File too large. Maximum size is 5MB', 'error');
        input.value = ''; // Clear input
        return;
    }
    
    // Validate file type
    if (!file.type.startsWith('image/')) {
        showToast('Please select an image file', 'error');
        input.value = ''; // Clear input
        return;
    }
    
    // Show preview immediately
    const reader = new FileReader();
    const profileAvatar = document.getElementById('profile-avatar');
    const originalSrc = profileAvatar.src; // Store original in case of error
    
    reader.onload = function(e) {
        profileAvatar.src = e.target.result;
        profileAvatar.style.opacity = '0.7'; // Show loading state
    };
    reader.readAsDataURL(file);
    
    // Upload to server
    const formData = new FormData();
    formData.append('avatar', file);
    
    try {
        showToast('Uploading profile picture...', 'info');
        
        const response = await fetch(`${BASE_PATH}/api/user/upload-avatar.php`, {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('Profile picture updated successfully!', 'success');
            
            if (data.avatar_url) {
                profileAvatar.src = data.avatar_url;
                profileAvatar.style.opacity = '1';
                
                // Update any other avatar instances
                document.querySelectorAll('img[alt="Profile"]').forEach(img => {
                    img.src = data.avatar_url;
                });
            }
            
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showToast(data.message || 'Failed to upload profile picture', 'error');
            profileAvatar.src = originalSrc;
            profileAvatar.style.opacity = '1';
        }
    } catch (error) {
        console.error('[v0] Avatar upload error:', error);
        showToast('Failed to upload profile picture. Please try again.', 'error');
        profileAvatar.src = originalSrc;
        profileAvatar.style.opacity = '1';
    } finally {
        input.value = '';
    }
}

// Upload document
async function uploadDocument(docType, input) {
    const file = input.files[0];
    if (!file) return;
    
    const formData = new FormData();
    formData.append('document', file);
    formData.append('document_type', docType);
    
    try {
        showToast('Uploading...', 'info');
        
        const response = await fetch(`${BASE_PATH}/api/documents/upload.php`, {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast('Document uploaded successfully!', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast(result.message || 'Failed to upload', 'error');
        }
    } catch (error) {
        showToast('Upload failed. Please try again.', 'error');
    }
}

// Load circuits for region
async function loadCircuits(regionId, targetSelect) {
    if (!regionId) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/circuits/search.php?region_id=${regionId}`);
        const result = await response.json();
        
        if (result.success) {
            targetSelect.innerHTML = '<option value="">Select Circuit</option>';
            result.data.forEach(circuit => {
                targetSelect.innerHTML += `<option value="${circuit.id}">${circuit.name}</option>`;
            });
        }
    } catch (error) {
        console.error('Failed to load circuits:', error);
    }
}

// Load schools for circuit
async function loadSchools(circuitId, targetSelect) {
    if (!circuitId) return;
    
    try {
        const response = await fetch(`${BASE_PATH}/api/schools/search.php?circuit_id=${circuitId}`);
        const result = await response.json();
        
        if (result.success) {
            targetSelect.innerHTML = '<option value="">Select School</option>';
            result.data.forEach(school => {
                targetSelect.innerHTML += `<option value="${school.id}">${school.name}</option>`;
            });
        }
    } catch (error) {
        console.error('Failed to load schools:', error);
    }
}

// Event listeners for cascading dropdowns
document.getElementById('current_region')?.addEventListener('change', function() {
    loadCircuits(this.value, document.getElementById('current_circuit'));
});

document.getElementById('current_circuit')?.addEventListener('change', function() {
    loadSchools(this.value, document.getElementById('current_school'));
});

// Toast notification
// Improved toast notification styling and positioning
function showToast(message, type = 'info') {
    const colors = {
        success: 'bg-emerald-600',
        error: 'bg-red-600',
        info: 'bg-blue-600'
    };
    
    const toast = document.createElement('div');
    toast.className = `fixed top-4 right-4 z-50 px-6 py-4 rounded-xl shadow-2xl text-white font-medium transform transition-all duration-300 ${colors[type] || colors.info}`;
    toast.innerHTML = `<div class="flex items-center gap-2"><i data-lucide="${type === 'success' ? 'check-circle' : type === 'error' ? 'x-circle' : 'info'}" class="w-5 h-5"></i>${message}</div>`;
    document.body.appendChild(toast);
    if (typeof lucide !== 'undefined') lucide.createIcons();
    
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

function toggleMultiPhaseDetails() {
    const detailsDiv = document.getElementById('multiPhaseDetails');
    if (detailsDiv) {
        if (detailsDiv.classList.contains('hidden')) {
            detailsDiv.classList.remove('hidden');
            detailsDiv.classList.add('animate-fade-in'); // Assuming animate-fade-in is defined elsewhere or will be added
        } else {
            detailsDiv.classList.add('hidden');
            detailsDiv.classList.remove('animate-fade-in');
        }
        // Refresh icons after DOM update
        setTimeout(() => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }, 50);
    }
}
</script>
