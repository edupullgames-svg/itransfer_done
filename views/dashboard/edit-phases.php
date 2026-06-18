<?php
/**
 * Multi-Phase Teaching Configuration Page
 * Creative UI for selecting multiple teaching phases with subjects/grades
 * UPDATED: Now uses database-driven subject selection matching onboarding Step 3
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if (!Auth::check()) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

$user = Auth::user();
$userId = $user['id'];

$stmt = $pdo->prepare("
    SELECT teaching_phases, primary_teaching_phase, teaching_phase,
           subjects_taught, grades_taught
    FROM profiles WHERE user_id = ?
");
$stmt->execute([$userId]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

$teachingPhases = $profile['teaching_phases'] ? json_decode($profile['teaching_phases'], true) : [];
$primaryPhase = $profile['primary_teaching_phase'] ?? $profile['teaching_phase'] ?? null;

require_once __DIR__ . '/../partials/header.php';
?>

<script>
window.CONFIG = window.CONFIG || {};
window.CONFIG.basePath = '<?= BASE_PATH ?>';
window.CONFIG.primaryPhase = '<?= htmlspecialchars($primaryPhase) ?>';
window.CONFIG.existingPhases = <?php echo json_encode($teachingPhases); ?>;
</script>

<style>
.phase-card {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}
.phase-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 20px 40px -12px rgba(0, 0, 0, 0.25);
}
.phase-card.selected {
    border-width: 3px;
}
.phase-section {
    border-left: 4px solid #6366f1;
}
.subject-checkbox-label.selected,
.grade-chip.selected {
    border-color: #6366f1 !important;
    background-color: #eef2ff !important;
}
.language-chip.selected {
    border-color: #6366f1 !important;
    background-color: #eef2ff !important;
}
.chip {
    transition: all 0.2s ease;
}

/* Enhanced completion badge styles with icon support */
.completion-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    padding: 0.25rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 600;
    transition: all 0.2s ease;
}
.completion-badge.complete {
    background-color: #dcfce7;
    color: #166534;
    border: 1px solid #86efac;
}
.completion-badge.incomplete {
    background-color: #fef3c7;
    color: #92400e;
    border: 1px solid #fcd34d;
}
.completion-badge.partial {
    background-color: #fef3c7;
    color: #92400e;
    border: 1px solid #fcd34d;
}
.completion-badge.empty {
    background-color: #f1f5f9;
    color: #64748b;
    border: 1px solid #cbd5e1;
}

/* Improved mobile touch targets with larger minimum sizes */
@media (max-width: 768px) {
    .subject-checkbox-label {
        min-height: 52px;
        padding: 1rem !important;
        touch-action: manipulation;
    }
    .grade-chip, .language-chip {
        min-height: 52px;
        padding: 1rem 1.25rem !important;
        touch-action: manipulation;
    }
    .phase-card {
        padding: 1.5rem !important;
        margin-bottom: 1rem;
    }
    .phase-checkbox {
        width: 2rem !important;
        height: 2rem !important;
    }
    
    /* Better spacing for mobile phase sections */
    #phaseSectionsContainer {
        gap: 1.5rem;
    }
}

/* Loading skeleton for phase sections */
.skeleton-loader {
    background: linear-gradient(90deg, #f0f0f0 0%, #e8e8e8 20%, #f0f0f0 40%, #e8e8e8 100%);
    background-size: 300% 100%;
    animation: loading 1.8s ease-in-out infinite;
    border-radius: 0.5rem;
}
@keyframes loading {
    0% { background-position: 100% 0; }
    100% { background-position: -100% 0; }
}

/* Enhanced real-time validation with better visibility */
.validation-warning {
    display: flex;
    align-items: start;
    gap: 0.75rem;
    padding: 1rem;
    background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
    border: 2px solid #f59e0b;
    border-radius: 0.875rem;
    margin-top: 0.75rem;
    box-shadow: 0 4px 12px rgba(245, 158, 11, 0.15);
    animation: slideInShake 0.4s ease-out;
}
@keyframes slideInShake {
    0% { 
        transform: translateY(-10px) translateX(0);
        opacity: 0;
    }
    60% { 
        transform: translateY(0) translateX(-4px);
        opacity: 1;
    }
    80% { 
        transform: translateX(4px);
    }
    100% { 
        transform: translateX(0);
    }
}
.validation-warning.hidden {
    display: none;
}

/* Smooth notification transitions */
.toast-notification, .match-update-notification {
    transition: transform 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
}
</style>

<div class="min-h-screen bg-gradient-to-br from-slate-50 via-white to-slate-50 pb-24">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Header -->
        <div class="mb-8">
            <a href="<?= BASE_PATH ?>/dashboard/profile" class="inline-flex items-center gap-2 text-slate-600 hover:text-slate-900 mb-4">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Back to Profile
            </a>
            <div class="flex items-center gap-4">
                <div class="p-3 bg-gradient-to-br from-purple-500 to-indigo-600 rounded-2xl shadow-lg">
                    <i data-lucide="graduation-cap" class="w-8 h-8 text-white"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-black text-slate-900">Teaching Phases</h1>
                    <p class="text-slate-600">Select multiple phases you can teach and expand your opportunities</p>
                </div>
            </div>
        </div>
        
        <!-- Success/Error Messages -->
        <div id="message-container" class="mb-6 hidden"></div>
        
        <!-- Info Banner -->
        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border-2 border-blue-200 rounded-2xl p-6 mb-8">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 bg-blue-500 rounded-xl flex items-center justify-center flex-shrink-0">
                    <i data-lucide="lightbulb" class="w-6 h-6 text-white"></i>
                </div>
                <div class="flex-1">
                    <h3 class="font-bold text-slate-900 mb-2">Stand Out with Multi-Phase Teaching</h3>
                    <p class="text-slate-700 text-sm leading-relaxed mb-3">
                        Teachers who teach Junior Secondary can also teach Upper Primary. Select all phases you're qualified for to increase your match opportunities and stand out to potential transfer partners.
                    </p>
                    <ul class="space-y-1 text-sm text-slate-600">
                        <li class="flex items-center gap-2">
                            <i data-lucide="check-circle" class="w-4 h-4 text-green-500"></i>
                            Select your primary teaching phase
                        </li>
                        <li class="flex items-center gap-2">
                            <i data-lucide="check-circle" class="w-4 h-4 text-green-500"></i>
                            Add additional phases you can teach
                        </li>
                        <li class="flex items-center gap-2">
                            <i data-lucide="check-circle" class="w-4 h-4 text-green-500"></i>
                            Specify subjects and grades for each phase
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Phase Selection Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            
            <!-- Junior Primary -->
            <div class="phase-card bg-white rounded-2xl border-2 border-slate-200 p-6 cursor-pointer" 
                 data-phase="Junior Primary"
                 onclick="togglePhaseCard('Junior Primary', event)">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 bg-gradient-to-br from-pink-400 to-rose-500 rounded-xl flex items-center justify-center">
                            <i data-lucide="baby" class="w-6 h-6 text-white"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-900">Junior Primary</h3>
                            <p class="text-xs text-slate-500">Grades R-3</p>
                        </div>
                    </div>
                    <input type="checkbox" class="phase-checkbox w-6 h-6 text-purple-600 rounded-lg" data-phase="Junior Primary">
                </div>
                <!-- Added completion badge placeholder -->
                <div class="phase-status mt-2" data-phase="Junior Primary"></div>
            </div>
            
            <!-- Upper Primary -->
            <div class="phase-card bg-white rounded-2xl border-2 border-slate-200 p-6 cursor-pointer" 
                 data-phase="Upper Primary"
                 onclick="togglePhaseCard('Upper Primary', event)">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 bg-gradient-to-br from-blue-400 to-cyan-500 rounded-xl flex items-center justify-center">
                            <i data-lucide="book-open" class="w-6 h-6 text-white"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-900">Upper Primary</h3>
                            <p class="text-xs text-slate-500">Grades 4-7</p>
                        </div>
                    </div>
                    <input type="checkbox" class="phase-checkbox w-6 h-6 text-purple-600 rounded-lg" data-phase="Upper Primary">
                </div>
                <!-- Added completion badge placeholder -->
                <div class="phase-status mt-2" data-phase="Upper Primary"></div>
            </div>
            
            <!-- Junior Secondary -->
            <div class="phase-card bg-white rounded-2xl border-2 border-slate-200 p-6 cursor-pointer" 
                 data-phase="Junior Secondary"
                 onclick="togglePhaseCard('Junior Secondary', event)">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 bg-gradient-to-br from-green-400 to-emerald-500 rounded-xl flex items-center justify-center">
                            <i data-lucide="school" class="w-6 h-6 text-white"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-900">Junior Secondary</h3>
                            <p class="text-xs text-slate-500">Grades 8-10</p>
                        </div>
                    </div>
                    <input type="checkbox" class="phase-checkbox w-6 h-6 text-purple-600 rounded-lg" data-phase="Junior Secondary">
                </div>
                <!-- Added completion badge placeholder -->
                <div class="phase-status mt-2" data-phase="Junior Secondary"></div>
            </div>
            
            <!-- Senior Secondary -->
            <div class="phase-card bg-white rounded-2xl border-2 border-slate-200 p-6 cursor-pointer" 
                 data-phase="Senior Secondary"
                 onclick="togglePhaseCard('Senior Secondary', event)">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 bg-gradient-to-br from-orange-400 to-red-500 rounded-xl flex items-center justify-center">
                            <i data-lucide="award" class="w-6 h-6 text-white"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-900">Senior Secondary</h3>
                            <p class="text-xs text-slate-500">Grades 11-12</p>
                        </div>
                    </div>
                    <input type="checkbox" class="phase-checkbox w-6 h-6 text-purple-600 rounded-lg" data-phase="Senior Secondary">
                </div>
                <!-- Added completion badge placeholder -->
                <div class="phase-status mt-2" data-phase="Senior Secondary"></div>
            </div>
            
        </div>
        
        <!-- Dynamic phase sections container - replaces manual input fields -->
        <div id="phaseSectionsContainer" class="space-y-6 mb-8">
            <!-- Phase sections will be dynamically loaded from database with checkboxes -->
        </div>
        
        <!-- Primary Phase Selection -->
        <div class="bg-white rounded-2xl border-2 border-purple-200 p-6 mb-8">
            <h3 class="font-bold text-slate-900 mb-4 flex items-center gap-2">
                <i data-lucide="star" class="w-5 h-5 text-purple-600"></i>
                Primary Teaching Phase
            </h3>
            <p class="text-sm text-slate-600 mb-4">Select your main teaching phase (this will be displayed prominently on your profile)</p>
            <select id="primary-phase" class="w-full px-4 py-3 border-2 border-slate-200 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                <option value="">Select primary phase...</option>
                <option value="Junior Primary">Junior Primary</option>
                <option value="Upper Primary">Upper Primary</option>
                <option value="Junior Secondary">Junior Secondary</option>
                <option value="Senior Secondary">Senior Secondary</option>
            </select>
        </div>
        
        <!-- Save Button -->
        <div class="flex items-center justify-between">
            <button onclick="history.back()" class="px-6 py-3 border-2 border-slate-300 text-slate-700 rounded-xl font-bold hover:bg-slate-50 transition">
                Cancel
            </button>
            <button onclick="savePhases()" id="save-btn" class="px-8 py-3 bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 text-white rounded-xl font-bold transition shadow-lg flex items-center gap-2">
                <i data-lucide="save" class="w-5 h-5"></i>
                Save Teaching Phases
            </button>
        </div>
        
    </div>
</div>

<script>
(function() {
    let selectedPhases = [];
    let phaseData = {};
    let primaryPhase = null;
    
    function updatePhaseCompletionStatus(phase) {
        const statusContainer = document.querySelector('.phase-status[data-phase="' + phase + '"]');
        if (!statusContainer) return;
        
        const data = phaseData[phase];
        let badge = '';
        
        if (!data) {
            badge = '<span class="completion-badge empty"><i data-lucide="circle" class="w-3 h-3"></i>Not configured</span>';
        } else {
            const hasSubjects = data.subjects && data.subjects.length > 0;
            const hasGrades = data.grades && data.grades.length > 0;
            
            if (hasSubjects && hasGrades) {
                const subjectCount = data.subjects.length;
                const gradeCount = data.grades.length;
                badge = '<span class="completion-badge complete"><i data-lucide="check-circle" class="w-3 h-3"></i>' + subjectCount + ' subject' + (subjectCount !== 1 ? 's' : '') + ', ' + gradeCount + ' grade' + (gradeCount !== 1 ? 's' : '') + '</span>';
            } else if (hasSubjects || hasGrades) {
                badge = '<span class="completion-badge partial"><i data-lucide="alert-triangle" class="w-3 h-3"></i>Incomplete</span>';
            } else {
                badge = '<span class="completion-badge empty"><i data-lucide="circle" class="w-3 h-3"></i>Not configured</span>';
            }
        }
        
        statusContainer.innerHTML = badge;
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }
    
    function validateJuniorPrimaryLanguage(section, phase) {
        let warningDiv = section.querySelector('.validation-warning');
        const selectedLanguage = section.querySelector('.language-chip.selected');
        
        if (!selectedLanguage) {
            if (!warningDiv) {
                warningDiv = document.createElement('div');
                warningDiv.className = 'validation-warning';
                warningDiv.innerHTML = `
                    <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-700 flex-shrink-0 mt-0.5"></i>
                    <div class="flex-1">
                        <p class="text-sm font-bold text-amber-900 mb-1">Language Selection Required</p>
                        <p class="text-sm text-amber-800">Please select ONE additional language to teach alongside English (which is already included by default).</p>
                    </div>
                `;
                
                const languageSection = section.querySelector('.language-chip');
                if (languageSection) {
                    const languageContainer = languageSection.closest('div').closest('div');
                    if (languageContainer) {
                        languageContainer.appendChild(warningDiv);
                        if (typeof lucide !== 'undefined') {
                            lucide.createIcons();
                        }
                    }
                }
            } else {
                warningDiv.classList.remove('hidden');
            }
            return false;
        } else {
            if (warningDiv) {
                warningDiv.classList.add('hidden');
            }
            return true;
        }
    }
    
    document.addEventListener('DOMContentLoaded', function() {
        // Set primary phase
        if (window.CONFIG.primaryPhase) {
            document.getElementById('primary-phase').value = window.CONFIG.primaryPhase;
            primaryPhase = window.CONFIG.primaryPhase;
        }
        
        if (window.CONFIG.existingPhases && Object.keys(window.CONFIG.existingPhases).length > 0) {
            Object.keys(window.CONFIG.existingPhases).forEach(function(phase) {
                selectedPhases.push(phase);
                phaseData[phase] = window.CONFIG.existingPhases[phase];
                
                // Check the phase checkbox
                const checkbox = document.querySelector('.phase-checkbox[data-phase="' + phase + '"]');
                if (checkbox) {
                    checkbox.checked = true;
                    const card = checkbox.closest('.phase-card');
                    card.classList.add('selected', 'border-purple-500', 'bg-purple-50');
                }
                
                // Create the dynamic section with database subjects
                createPhaseSection(phase, window.CONFIG.existingPhases[phase]);
            });
        }
        
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });
    
    window.togglePhaseCard = function(phase, event) {
        // Prevent double-toggle if clicking checkbox directly
        if (event && event.target.type === 'checkbox') {
            return;
        }
        
        const checkbox = document.querySelector('.phase-checkbox[data-phase="' + phase + '"]');
        const card = checkbox.closest('.phase-card');
        
        checkbox.checked = !checkbox.checked;
        
        if (checkbox.checked) {
            card.classList.add('selected', 'border-purple-500', 'bg-purple-50');
            selectedPhases.push(phase);
            
            // First checked phase becomes primary
            if (!primaryPhase) {
                primaryPhase = phase;
                document.getElementById('primary-phase').value = phase;
            }
            
            // Initialize phase data
            if (!phaseData[phase]) {
                phaseData[phase] = { subjects: [], grades: [] };
            }
            
            // Create dynamic section
            createPhaseSection(phase, null);
        } else {
            card.classList.remove('selected', 'border-purple-500', 'bg-purple-50');
            selectedPhases = selectedPhases.filter(p => p !== phase);
            
            // If unchecking primary phase, set new primary
            if (primaryPhase === phase) {
                primaryPhase = selectedPhases[0] || null;
                document.getElementById('primary-phase').value = primaryPhase || '';
            }
            
            // Remove phase data and section
            delete phaseData[phase];
            removePhaseSection(phase);
            updatePhaseCompletionStatus(phase);
        }
    };
    
    async function createPhaseSection(phase, existingData) {
        const container = document.getElementById('phaseSectionsContainer');
        const sectionId = 'phase-section-' + phase.replace(/\s+/g, '-');
        
        // Remove existing section if present
        const existingSection = document.getElementById(sectionId);
        if (existingSection) {
            existingSection.remove();
        }
        
        const section = document.createElement('div');
        section.id = sectionId;
        section.className = 'phase-section bg-white rounded-2xl border-2 border-slate-200 p-6';
        
        section.innerHTML = `
            <div class="animate-pulse">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 skeleton-loader rounded-xl"></div>
                    <div class="flex-1">
                        <div class="h-5 skeleton-loader rounded w-32 mb-2"></div>
                        <div class="h-3 skeleton-loader rounded w-20"></div>
                    </div>
                </div>
                <div class="space-y-3">
                    <div class="h-12 skeleton-loader rounded"></div>
                    <div class="h-12 skeleton-loader rounded"></div>
                    <div class="h-12 skeleton-loader rounded"></div>
                </div>
            </div>
        `;
        
        container.appendChild(section);
        
        const apiData = await fetchSubjectsByPhase(phase);
        const subjects = apiData.subjects || [];
        const grades = apiData.grades || {};
        const isJuniorPrimary = apiData.is_junior_primary || false;
        
        if (isJuniorPrimary) {
            const languages = subjects.filter(s => s.subject_type === 'Language');
            const coreSubjects = subjects.filter(s => s.subject_type === 'Core');
            const gradesList = Object.entries(grades).map(([key, value]) => ({ key, value }));
            
            section.innerHTML = `
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 ${getPhaseColors(phase).bg} rounded-xl flex items-center justify-center border-2 ${getPhaseColors(phase).border}">
                            <i data-lucide="book" class="w-5 h-5 ${getPhaseColors(phase).icon}"></i>
                        </div>
                        <div>
                            <h3 class="font-bold ${getPhaseColors(phase).text} text-lg">${phase}</h3>
                            ${phase === primaryPhase ? '<span class="text-xs bg-indigo-600 text-white px-2 py-1 rounded-full ml-2">Primary Phase</span>' : ''}
                        </div>
                    </div>
                </div>
                
                <!-- Junior Primary Special Instructions -->
                <div class="bg-blue-100 border-2 border-blue-300 rounded-xl p-4 mb-4">
                    <div class="flex items-start gap-3">
                        <i data-lucide="info" class="w-5 h-5 text-blue-700 flex-shrink-0 mt-0.5"></i>
                        <div class="text-sm text-blue-900">
                            <strong>Junior Primary (Grades R-3):</strong> All core subjects are automatically included.
                            <br><strong>Language:</strong> English is your default language. Please select ONE additional language you can teach.
                            <br><strong>Grades:</strong> All grades (R-3) are automatically included.
                        </div>
                    </div>
                </div>
                
                <!-- Auto-selected Core Subjects (Read-only) -->
                <div class="mb-4">
                    <label class="flex items-center gap-2 text-sm font-bold ${getPhaseColors(phase).text} mb-3">
                        <i data-lucide="check-circle" class="w-4 h-4"></i>
                        Core Subjects (Auto-Selected)
                    </label>
                    <div class="bg-green-50 border border-green-200 rounded-lg p-3 space-y-1">
                        ${coreSubjects.map(subject => `
                            <div class="flex items-center gap-2 text-sm text-gray-700">
                                <i data-lucide="check" class="w-3 h-3 text-green-600"></i>
                                <span>${subject.subject_name}</span>
                            </div>
                        `).join('')}
                        <input type="hidden" class="auto-selected-subjects" data-phase="${phase}" value="${coreSubjects.map(s => s.subject_name).join(',')}">
                    </div>
                </div>
                
                <!-- Language Selection -->
                <div class="mb-4">
                    <label class="flex items-center gap-2 text-sm font-bold ${getPhaseColors(phase).text} mb-3">
                        <i data-lucide="languages" class="w-4 h-4"></i>
                        Teaching Languages * (English + 1 Additional)
                    </label>
                    <div class="space-y-2">
                        <div class="bg-green-50 border-2 border-green-300 rounded-lg p-3 flex items-center gap-2">
                            <i data-lucide="check-circle" class="w-5 h-5 text-green-600"></i>
                            <span class="font-semibold text-green-900">English (Default)</span>
                        </div>
                        ${languages.filter(lang => lang.subject_name !== 'English').map(lang => `
                            <div class="language-chip chip px-4 py-3 border-2 border-slate-200 rounded-lg cursor-pointer hover:border-indigo-400 transition-all bg-white flex items-center gap-2" data-phase="${phase}" data-value="${lang.subject_name}">
                                <span class="font-medium text-sm">${lang.subject_name}</span>
                            </div>
                        `).join('')}
                    </div>
                    <input type="hidden" class="selected-languages" data-phase="${phase}" value="English">
                </div>
                
                <!-- Auto-selected Grades (Read-only) -->
                <div>
                    <label class="flex items-center gap-2 text-sm font-bold ${getPhaseColors(phase).text} mb-3">
                        <i data-lucide="award" class="w-4 h-4"></i>
                        Grades (Auto-Selected)
                    </label>
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                        <div class="flex flex-wrap gap-2">
                            ${gradesList.map(grade => `
                                <div class="px-3 py-1 bg-blue-200 text-blue-900 rounded-full text-sm font-medium">
                                    ${grade.value}
                                </div>
                            `).join('')}
                        </div>
                        <input type="hidden" class="auto-selected-grades" data-phase="${phase}" value="${gradesList.map(g => g.key).join(',')}">
                    </div>
                </div>
            `;
            
            container.appendChild(section);
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
            
            section.querySelectorAll('.language-chip').forEach(chip => {
                chip.addEventListener('click', function() {
                    // Deselect all other language chips
                    section.querySelectorAll('.language-chip').forEach(c => c.classList.remove('selected'));
                    // Select this one
                    this.classList.add('selected');
                    
                    const selectedLang = this.dataset.value;
                    const languagesInput = section.querySelector('.selected-languages');
                    languagesInput.value = 'English,' + selectedLang;
                    
                    // Update phase data with all subjects (core + languages)
                    const coreSubjectsValue = section.querySelector('.auto-selected-subjects').value;
                    const allSubjects = (coreSubjectsValue + ',English,' + selectedLang).split(',').filter(Boolean);
                    const allGrades = section.querySelector('.auto-selected-grades').value.split(',').filter(Boolean);
                    
                    phaseData[phase] = {
                        subjects: allSubjects,
                        grades: allGrades
                    };
                    
                    updatePhaseCompletionStatus(phase);
                    validateJuniorPrimaryLanguage(section, phase);
                });
            });
            
            if (existingData && existingData.subjects) {
                const existingSubjects = existingData.subjects;
                const selectedLanguage = existingSubjects.find(s => 
                    languages.some(lang => lang.subject_name === s && s !== 'English')
                );
                
                if (selectedLanguage) {
                    const languageChip = section.querySelector('.language-chip[data-value="' + selectedLanguage + '"]');
                    if (languageChip) {
                        languageChip.classList.add('selected');
                        section.querySelector('.selected-languages').value = 'English,' + selectedLanguage;
                    }
                }
                
                // Update phase data
                const coreSubjectsValue = section.querySelector('.auto-selected-subjects').value;
                const allSubjects = (coreSubjectsValue + ',English,' + (selectedLanguage || '')).split(',').filter(Boolean);
                const allGrades = section.querySelector('.auto-selected-grades').value.split(',').filter(Boolean);
                
                phaseData[phase] = {
                    subjects: allSubjects,
                    grades: allGrades
                };
                
                updatePhaseCompletionStatus(phase);
            } else {
                setTimeout(function() {
                    validateJuniorPrimaryLanguage(section, phase);
                }, 300);
            }
            
        } else {
            const gradesList = Object.entries(grades).map(([key, value]) => ({ key, value }));
            
            section.innerHTML = `
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 ${getPhaseColors(phase).bg} rounded-xl flex items-center justify-center border-2 ${getPhaseColors(phase).border}">
                            <i data-lucide="book" class="w-5 h-5 ${getPhaseColors(phase).icon}"></i>
                        </div>
                        <div>
                            <h3 class="font-bold ${getPhaseColors(phase).text} text-lg">${phase}</h3>
                            ${phase === primaryPhase ? '<span class="text-xs bg-indigo-600 text-white px-2 py-1 rounded-full ml-2">Primary Phase</span>' : ''}
                        </div>
                    </div>
                </div>
                
                <!-- Database-driven Subject Checkboxes -->
                <div class="mb-4">
                    <label class="flex items-center gap-2 text-sm font-bold ${getPhaseColors(phase).text} mb-3">
                        <i data-lucide="book-open" class="w-4 h-4"></i>
                        Subjects * <span class="text-xs text-slate-400 font-normal">(select all that apply)</span>
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        ${subjects.map(subject => `
                            <label class="subject-checkbox-label flex items-center gap-3 p-3 border-2 border-slate-200 rounded-lg cursor-pointer hover:border-indigo-400 transition-all bg-white">
                                <input type="checkbox" class="subject-checkbox w-5 h-5 text-indigo-600 rounded" data-phase="${phase}" data-value="${subject.subject_name}">
                                <span class="font-medium text-sm text-slate-900">${subject.subject_name}</span>
                            </label>
                        `).join('')}
                    </div>
                </div>
                
                <!-- Grade Chips -->
                <div>
                    <label class="flex items-center gap-2 text-sm font-bold ${getPhaseColors(phase).text} mb-3">
                        <i data-lucide="award" class="w-4 h-4"></i>
                        Grades * <span class="text-xs text-slate-400 font-normal">(select all that apply)</span>
                    </label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        ${gradesList.map(grade => `
                            <div class="grade-chip chip px-4 py-3 border-2 border-slate-200 rounded-lg text-center bg-white hover:border-indigo-400 cursor-pointer transition-all" data-phase="${phase}" data-value="${grade.key}">
                                <span class="font-medium text-sm">${grade.value}</span>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;
            
            container.appendChild(section);
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
            
            section.querySelectorAll('.subject-checkbox').forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    const label = this.closest('.subject-checkbox-label');
                    if (this.checked) {
                        label.classList.add('selected');
                    } else {
                        label.classList.remove('selected');
                    }
                    updatePhaseData(phase);
                    updatePhaseCompletionStatus(phase);
                });
            });
            
            section.querySelectorAll('.grade-chip').forEach(chip => {
                chip.addEventListener('click', function() {
                    this.classList.toggle('selected');
                    updatePhaseData(phase);
                    updatePhaseCompletionStatus(phase);
                });
            });
            
            if (existingData) {
                if (existingData.subjects) {
                    existingData.subjects.forEach(subjectName => {
                        const checkbox = section.querySelector('.subject-checkbox[data-value="' + subjectName + '"]');
                        if (checkbox) {
                            checkbox.checked = true;
                            checkbox.closest('.subject-checkbox-label').classList.add('selected');
                        }
                    });
                }
                
                if (existingData.grades) {
                    existingData.grades.forEach(grade => {
                        // Extract grade number/key
                        const gradeKey = grade.toString().replace(/[^0-9R]/g, '');
                        const chip = section.querySelector('.grade-chip[data-value="' + gradeKey + '"]');
                        if (chip) {
                            chip.classList.add('selected');
                        }
                    });
                }
                
                updatePhaseData(phase);
                updatePhaseCompletionStatus(phase);
            }
        }
    }
    
    function removePhaseSection(phase) {
        const sectionId = 'phase-section-' + phase.replace(/\s+/g, '-');
        const section = document.getElementById(sectionId);
        if (section) {
            section.remove();
        }
    }
    
    function updatePhaseData(phase) {
        const sectionId = 'phase-section-' + phase.replace(/\s+/g, '-');
        const section = document.getElementById(sectionId);
        if (!section) return;
        
        // Check if it's Junior Primary by looking for the language-chip element
        const hasLanguageChips = section.querySelector('.language-chip') !== null;
        
        if (hasLanguageChips) {
            const autoSubjectsInput = section.querySelector('.auto-selected-subjects');
            const coreSubjects = autoSubjectsInput ? autoSubjectsInput.value.split(',').filter(s => s.trim()) : [];
            
            const selectedLanguageChip = section.querySelector('.language-chip.selected');
            const additionalLanguage = selectedLanguageChip ? selectedLanguageChip.dataset.value : '';
            
            // Ensure 'English' is always included and no duplicates
            const allSubjects = Array.from(new Set(['English', additionalLanguage, ...coreSubjects])).filter(Boolean);
            
            const autoGradesInput = section.querySelector('.auto-selected-grades');
            const allGrades = autoGradesInput ? autoGradesInput.value.split(',').filter(Boolean) : [];
            
            phaseData[phase] = { subjects: allSubjects, grades: allGrades };
        } else {
            const subjectCheckboxes = section.querySelectorAll('.subject-checkbox:checked');
            const subjects = Array.from(subjectCheckboxes).map(cb => cb.dataset.value);
            
            const gradeChips = section.querySelectorAll('.grade-chip.selected');
            const grades = Array.from(gradeChips).map(chip => chip.dataset.value);
            
            phaseData[phase] = { subjects, grades };
        }
    }
    
    async function fetchSubjectsByPhase(phase) {
        try {
            const response = await fetch(window.CONFIG.basePath + '/api/subjects/get-by-phase.php?phase=' + encodeURIComponent(phase));
            
            if (!response.ok) {
                throw new Error('HTTP ' + response.status + ': ' + response.statusText);
            }
            
            const data = await response.json();
            
            if (!data.success) {
                console.error('API returned error:', data.message);
                alert('Failed to load subjects for ' + phase + ': ' + data.message);
                return { subjects: [], grades: {}, is_junior_primary: false };
            }
            
            return data;
        } catch (error) {
            console.error('Error fetching subjects:', error);
            alert('Failed to load subjects. Please refresh and try again.');
            return { subjects: [], grades: {}, is_junior_primary: false };
        }
    }
    
    function getPhaseColors(phase) {
        const colorMap = {
            'Junior Primary': { bg: 'bg-pink-100', border: 'border-pink-300', text: 'text-pink-700', icon: 'text-pink-600' },
            'Upper Primary': { bg: 'bg-blue-100', border: 'border-blue-300', text: 'text-blue-700', icon: 'text-blue-600' },
            'Junior Secondary': { bg: 'bg-green-100', border: 'border-green-300', text: 'text-green-700', icon: 'text-green-600' },
            'Senior Secondary': { bg: 'bg-orange-100', border: 'border-orange-300', text: 'text-orange-700', icon: 'text-orange-600' }
        };
        return colorMap[phase] || { bg: 'bg-slate-100', border: 'border-slate-300', text: 'text-slate-700', icon: 'text-slate-600' };
    }
    
    window.savePhases = function() {
        const saveBtn = document.getElementById('save-btn');
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<i data-lucide="loader" class="w-5 h-5 animate-spin"></i> Saving...';
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        primaryPhase = document.getElementById('primary-phase').value;
        
        // Validation
        if (!primaryPhase) {
            showToast('error', 'Please select your primary teaching phase');
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<i data-lucide="save" class="w-5 h-5"></i> Save Teaching Phases';
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
            return;
        }
        
        if (selectedPhases.length === 0) {
            showToast('error', 'Please select at least one teaching phase');
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<i data-lucide="save" class="w-5 h-5"></i> Save Teaching Phases';
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
            return;
        }
        
        for (const phase of selectedPhases) {
            if (!phaseData[phase] || phaseData[phase].subjects.length === 0) {
                showToast('error', 'Please select at least one subject for ' + phase);
                saveBtn.disabled = false;
                saveBtn.innerHTML = '<i data-lucide="save" class="w-5 h-5"></i> Save Teaching Phases';
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
                return;
            }
            if (!phaseData[phase] || phaseData[phase].grades.length === 0) {
                showToast('error', 'Please select at least one grade for ' + phase);
                saveBtn.disabled = false;
                saveBtn.innerHTML = '<i data-lucide="save" class="w-5 h-5"></i> Save Teaching Phases';
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
                return;
            }
            
            const sectionId = 'phase-section-' + phase.replace(/\s+/g, '-');
            const section = document.getElementById(sectionId);
            if (section && section.querySelector('.language-chip')) {
                const selectedLanguage = section.querySelector('.language-chip.selected');
                if (!selectedLanguage) {
                    showToast('error', 'Junior Primary: Please select ONE additional language (English is already included)');
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = '<i data-lucide="save" class="w-5 h-5"></i> Save Teaching Phases';
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                    return;
                }
            }
        }
        
        const allGrades = [];
        Object.values(phaseData).forEach(function(data) {
            if (data.grades) {
                data.grades.forEach(function(g) {
                    // Extract numeric part for consistent storage and comparison
                    const gradeNumMatch = g.toString().match(/\d+/);
                    if (gradeNumMatch) {
                        const gradeNum = parseInt(gradeNumMatch[0]);
                        if (gradeNum && !allGrades.includes(gradeNum)) {
                            allGrades.push(gradeNum);
                        }
                    }
                });
            }
        });
        
        const formData = new URLSearchParams({
            'primary_phase': primaryPhase,
            'teaching_phases': JSON.stringify(phaseData),
            'grades': JSON.stringify(allGrades)
        });
        
        fetch(window.CONFIG.basePath + '/api/user/update-phases.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: formData
        })
        .then(function(response) {
            return response.text().then(function(text) {
                try {
                    return JSON.parse(text);
                } catch (e) {
                    console.error('Failed to parse JSON:', e);
                    console.error('Raw response:', text);
                    throw new Error('Server returned invalid response. Please check browser console for details.');
                }
            });
        })
        .then(function(data) {
            if (data.success) {
                showToast('success', 'Teaching phases updated successfully!');
                
                setTimeout(function() {
                    const matchNotification = document.createElement('div');
                    matchNotification.className = 'match-update-notification fixed top-20 right-4 z-50 max-w-md transform transition-all duration-500 ease-out translate-x-full';
                    matchNotification.innerHTML = `
                        <div class="bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-xl shadow-2xl p-5 border-2 border-indigo-400">
                            <div class="flex items-start gap-3">
                                <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center flex-shrink-0">
                                    <i data-lucide="refresh-cw" class="w-5 h-5 animate-spin"></i>
                                </div>
                                <div class="flex-1">
                                    <p class="font-bold mb-1.5">Recalculating Your Matches</p>
                                    <p class="text-sm opacity-95 leading-relaxed mb-2">We're updating your match scores based on your new teaching phases and subjects. This process takes approximately 30 seconds.</p>
                                    <p class="text-xs opacity-85 bg-white/10 rounded px-2 py-1 inline-block">💡 Tip: Refresh your profile page to see updated matches</p>
                                </div>
                            </div>
                        </div>
                    `;
                    document.body.appendChild(matchNotification);
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                    
                    // Slide in with bounce effect
                    setTimeout(function() {
                        matchNotification.classList.remove('translate-x-full');
                        matchNotification.classList.add('translate-x-0');
                    }, 10);
                    
                    // Auto-hide after 5 seconds (increased from 4)
                    setTimeout(function() {
                        matchNotification.classList.add('translate-x-full');
                        setTimeout(function() { matchNotification.remove(); }, 500);
                    }, 5000);
                }, 800);
                
                setTimeout(function() {
                    window.location.href = window.CONFIG.basePath + '/dashboard/profile';
                }, 2500);
            } else {
                console.error('API returned error:', data);
                const errorMsg = data.message || data.error || 'Failed to update phases';
                showToast('error', errorMsg);
                
                if (data.debug) {
                    console.error('Debug info:', data.debug);
                }
                
                saveBtn.disabled = false;
                saveBtn.innerHTML = '<i data-lucide="save" class="w-5 h-5"></i> Save Teaching Phases';
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            }
        })
        .catch(function(error) {
            console.error('Save error:', error);
            showToast('error', error.message || 'Network error occurred. Please try again.');
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<i data-lucide="save" class="w-5 h-5"></i> Save Teaching Phases';
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    };
    
    function showToast(type, message) {
        // Remove existing toasts
        const existingToasts = document.querySelectorAll('.toast-notification');
        existingToasts.forEach(function(toast) { toast.remove(); });
        
        const toast = document.createElement('div');
        toast.className = 'toast-notification fixed top-4 right-4 z-50 max-w-md transform transition-all duration-500 ease-out translate-x-full';
        
        const bgColor = type === 'success' ? 'bg-green-600' : 'bg-red-600';
        const icon = type === 'success' ? 'check-circle' : 'alert-circle';
        
        toast.innerHTML = `
            <div class="${bgColor} text-white rounded-xl shadow-2xl p-4 flex items-start gap-3">
                <i data-lucide="${icon}" class="w-6 h-6 flex-shrink-0"></i>
                <div class="flex-1">
                    <p class="font-semibold mb-1">${type === 'success' ? 'Success!' : 'Error'}</p>
                    <p class="text-sm opacity-95">${message}</p>
                </div>
                <button onclick="this.closest('.toast-notification').remove()" class="text-white/80 hover:text-white transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
        `;
        
        document.body.appendChild(toast);
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        // Slide in with bounce effect
        setTimeout(function() {
            toast.classList.remove('translate-x-full');
            toast.classList.add('translate-x-0');
        }, 10);
        
        // Auto remove after 5 seconds
        setTimeout(function() {
            toast.classList.add('translate-x-full');
            setTimeout(function() { toast.remove(); }, 500);
        }, 5000);
    }
    
    function showMessage(type, message) {
        // Fallback to old system for backward compatibility
        showToast(type, message);
    }

})();
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
