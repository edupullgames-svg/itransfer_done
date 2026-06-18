<?php
/**
 * User Profile Viewing Page
 * Displays another user's profile with restrictions
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/DashboardTheme.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';

requireLogin();
$viewer = Auth::user();
$viewerId = $viewer['id'];

if (!isset($_GET['user_id'])) {
    header('Location: ' . BASE_PATH . '/dashboard');
    exit;
}

$userId = (int)$_GET['user_id'];
$source = $_GET['source'] ?? 'direct';

$userPlan = PlanHelper::getUserPlan($pdo, $viewerId);
$isPremium = PlanHelper::isPremium($userPlan);
$isStandard = PlanHelper::isStandardOrHigher($userPlan) && !$isPremium;

$theme = DashboardTheme::getTheme($isPremium, $isStandard);

require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen <?= $theme['bg'] ?> py-8">
    <div class="max-w-4xl mx-auto px-4">
        <!-- Back Button -->
        <button onclick="history.back()" class="mb-6 flex items-center gap-2 <?= $theme['text'] ?> hover:opacity-70 transition">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
            <span class="font-medium">Back</span>
        </button>
        
        <!-- Profile Loading State -->
        <div id="profile-loading" class="<?= $theme['card'] ?> rounded-2xl p-8 text-center border">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 <?= $isPremium ? 'border-purple-500' : 'border-blue-600' ?> mx-auto"></div>
            <p class="<?= $theme['textMuted'] ?> mt-4">Loading profile...</p>
        </div>
        
        <!-- Profile Content (hidden initially) -->
        <div id="profile-content" class="hidden space-y-6"></div>
        
        <!-- Error State -->
        <div id="profile-error" class="hidden <?= $theme['card'] ?> rounded-2xl p-8 text-center border">
            <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i data-lucide="alert-circle" class="w-8 h-8 text-red-600"></i>
            </div>
            <h3 class="text-xl font-bold <?= $theme['text'] ?> mb-2">Unable to Load Profile</h3>
            <p class="<?= $theme['textMuted'] ?> mb-6" id="error-message">This profile is not accessible.</p>
            <button onclick="history.back()" class="px-6 py-3 <?= $isPremium ? 'bg-purple-600 hover:bg-purple-700' : 'bg-blue-600 hover:bg-blue-700' ?> text-white rounded-xl font-bold transition">
                Go Back
            </button>
        </div>
    </div>
</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';
const userId = <?= $userId ?>;
const source = '<?= $source ?>';
const isPremium = <?= $isPremium ? 'true' : 'false' ?>;
const theme = <?= json_encode($theme) ?>;

async function loadProfile() {
    try {
        const response = await fetch(`${BASE_PATH}/api/profile/view.php?user_id=${userId}&source=${source}`);
        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.message || 'Failed to load profile');
        }
        
        const user = data.user;
        renderProfile(user);
        
    } catch (error) {
        console.error('[v0] Error loading profile:', error);
        document.getElementById('profile-loading').classList.add('hidden');
        document.getElementById('profile-error').classList.remove('hidden');
        document.getElementById('error-message').textContent = error.message;
    }
}

function renderProfile(user) {
    const avatar = user.profile_picture_url || user.avatar_url || `${BASE_PATH}/assets/images/avatars/${(user.gender || 'male').toLowerCase()}.webp`;
    const roleColors = {
        'teacher': 'bg-blue-100 text-blue-700 border-blue-200',
        'hod': 'bg-indigo-100 text-indigo-700 border-indigo-200',
        'principal': 'bg-purple-100 text-purple-700 border-purple-200'
    };
    const roleBadge = roleColors[user.role] || 'bg-gray-100 text-gray-700 border-gray-200';
    
    const html = `
        <div class="${theme.card} rounded-3xl shadow-xl border overflow-hidden">
            <!-- Header -->
            <div class="bg-gradient-to-r ${isPremium ? 'from-purple-600 to-indigo-600' : 'from-blue-600 to-indigo-600'} p-8 text-center">
                <div class="inline-block relative">
                    <img src="${avatar}" alt="${user.name}" class="w-32 h-32 rounded-full border-4 border-white shadow-xl object-cover">
                    <div class="absolute bottom-0 right-0 w-10 h-10 bg-green-500 rounded-full border-4 border-white"></div>
                </div>
                <h1 class="text-3xl font-bold text-white mt-4">${user.name}</h1>
                <p class="text-white/80 mt-1">${user.email}</p>
                <div class="mt-4">
                    <span class="inline-block px-4 py-2 ${roleBadge} rounded-full text-sm font-bold border uppercase">
                        ${user.role}
                    </span>
                </div>
            </div>
            
            <!-- Content -->
            <div class="p-8 space-y-6">
                ${user.bio ? `
                <div>
                    <h3 class="text-lg font-bold ${theme.text} mb-2">About</h3>
                    <p class="${theme.textMuted}">${user.bio}</p>
                </div>
                ` : ''}
                
                <div class="grid md:grid-cols-2 gap-6">
                    ${user.current_school ? `
                    <div>
                        <h4 class="text-sm font-medium ${theme.textMuted} mb-1">Current School</h4>
                        <p class="${theme.text} font-semibold">${user.current_school}</p>
                    </div>
                    ` : ''}
                    
                    ${user.current_circuit ? `
                    <div>
                        <h4 class="text-sm font-medium ${theme.textMuted} mb-1">Circuit</h4>
                        <p class="${theme.text} font-semibold">${user.current_circuit}</p>
                    </div>
                    ` : ''}
                    
                    ${user.current_region ? `
                    <div>
                        <h4 class="text-sm font-medium ${theme.textMuted} mb-1">Region</h4>
                        <p class="${theme.text} font-semibold">${user.current_region}</p>
                    </div>
                    ` : ''}
                    
                    ${user.years_of_service ? `
                    <div>
                        <h4 class="text-sm font-medium ${theme.textMuted} mb-1">Years of Service</h4>
                        <p class="${theme.text} font-semibold">${user.years_of_service} years</p>
                    </div>
                    ` : ''}
                    
                    ${user.qualification_level ? `
                    <div>
                        <h4 class="text-sm font-medium ${theme.textMuted} mb-1">Qualification</h4>
                        <p class="${theme.text} font-semibold">${user.qualification_level}</p>
                    </div>
                    ` : ''}
                    
                    ${user.specialization ? `
                    <div>
                        <h4 class="text-sm font-medium ${theme.textMuted} mb-1">Specialization</h4>
                        <p class="${theme.text} font-semibold">${user.specialization}</p>
                    </div>
                    ` : ''}
                </div>
                
                ${user.teaching_phases ? `
                <div>
                    <h4 class="text-sm font-medium ${theme.textMuted} mb-2">Teaching Phases</h4>
                    <div class="flex flex-wrap gap-2">
                        ${renderTeachingPhases(user.teaching_phases, user.primary_teaching_phase)}
                    </div>
                </div>
                ` : ''}
                
                ${user.subjects_taught ? `
                <div>
                    <h4 class="text-sm font-medium ${theme.textMuted} mb-2">Subjects</h4>
                    <p class="${theme.text}">${user.subjects_taught}</p>
                </div>
                ` : ''}
                
                ${user.grades_taught ? `
                <div>
                    <h4 class="text-sm font-medium ${theme.textMuted} mb-2">Grades</h4>
                    <p class="${theme.text}">${user.grades_taught}</p>
                </div>
                ` : ''}
                
                <!-- Contact Actions -->
                <div class="pt-6 border-t flex gap-4">
                    <button onclick="openMessageModal(${user.id}, '${user.name}')" class="flex-1 px-6 py-3 ${isPremium ? 'bg-purple-600 hover:bg-purple-700' : 'bg-blue-600 hover:bg-blue-700'} text-white rounded-xl font-bold transition flex items-center justify-center gap-2">
                        <i data-lucide="message-circle" class="w-5 h-5"></i>
                        Send Message
                    </button>
                </div>
            </div>
        </div>
    `;
    
    document.getElementById('profile-loading').classList.add('hidden');
    document.getElementById('profile-content').innerHTML = html;
    document.getElementById('profile-content').classList.remove('hidden');
    
    if (typeof lucide !== 'undefined') lucide.createIcons();
}

function renderTeachingPhases(phasesJSON, primaryPhase) {
    try {
        const phases = typeof phasesJSON === 'string' ? JSON.parse(phasesJSON) : phasesJSON;
        const phaseColors = {
            'Junior Primary': 'bg-green-100 text-green-700 border-green-300',
            'Upper Primary': 'bg-blue-100 text-blue-700 border-blue-300',
            'Junior Secondary': 'bg-purple-100 text-purple-700 border-purple-300',
            'Senior Secondary': 'bg-indigo-100 text-indigo-700 border-indigo-300'
        };
        
        return Object.keys(phases).map(phase => {
            const isPrimary = phase === primaryPhase;
            const color = phaseColors[phase] || 'bg-gray-100 text-gray-700 border-gray-300';
            return `
                <span class="px-3 py-1.5 ${color} rounded-lg text-sm font-semibold border ${isPrimary ? 'ring-2 ring-offset-2 ring-current' : ''}">
                    ${phase}${isPrimary ? ' (Primary)' : ''}
                </span>
            `;
        }).join('');
    } catch (e) {
        return '';
    }
}

function openMessageModal(userId, userName) {
    if (typeof DashboardUtils !== 'undefined' && DashboardUtils.openMessageModal) {
        DashboardUtils.openMessageModal(userId, userName);
    } else {
        window.location.href = `${BASE_PATH}/dashboard/chat?user_id=${userId}`;
    }
}

document.addEventListener('DOMContentLoaded', loadProfile);
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
