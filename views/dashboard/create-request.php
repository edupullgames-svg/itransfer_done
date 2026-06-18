<?php
/**
 * Create Transfer Request Page V2
 * Role-aware form for creating transfer requests
 * Non-teaching roles (secretary, matrons, cleaner, clerk) have simplified forms
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/RoleHelper.php';

requireLogin();

$user = getCurrentUser();
$userId = $user['id'];

// Plan detection
$userPlan = PlanHelper::getUserPlan($pdo, $userId);
$planDisplayName = PlanHelper::getDisplayName($userPlan);
$isPremium = PlanHelper::isPremium($userPlan);
$isStandard = PlanHelper::isStandardOrHigher($userPlan) && !$isPremium;
$isFree = !PlanHelper::isStandardOrHigher($userPlan);
$planType = $isPremium ? 'premium' : ($isStandard ? 'standard' : 'free');
$isEscrowEnabled = PlanHelper::hasFeatureAccess($userPlan, 'escrow');

$userRole = strtolower($user['role'] ?? 'teacher');
// Use RoleHelper to check for all non-teaching roles (secretary, matrons, cleaner, clerk)
$isNonTeachingRole = RoleHelper::isNonTeachingRole($userRole);
$isSecretary = $isNonTeachingRole; // Backward compatibility
$unreadMessages = 0;

// Check if this is a required first transfer (redirected from onboarding)
$isRequiredTransfer = isset($_GET['required']) && $_GET['required'] == '1';
$roleDisplayName = RoleHelper::getDisplayName($userRole);

// Fetch dropdown data
$regions = [];
$schools = [];
$circuits = [];
$subjectsList = ['Mathematics', 'English', 'Science', 'Social Studies', 'ICT', 'French', 'Ghanaian Language', 'Religious & Moral Education', 'Creative Arts', 'Physical Education'];

try {
    $stmt = $pdo->query("SELECT id, name FROM regions ORDER BY name ASC");
    $regions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->query("SELECT id, name, region_id FROM circuits ORDER BY name ASC");
    $circuits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->query("SELECT id, name, circuit_id FROM schools ORDER BY name ASC LIMIT 500");
    $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Handle form submission
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate inputs
    $currentSchoolId = intval($_POST['current_school_id'] ?? 0);
    $desiredRegionId = intval($_POST['desired_region_id'] ?? 0);
    $desiredCircuitId = intval($_POST['desired_circuit_id'] ?? 0);
    $desiredSchoolId = intval($_POST['desired_school_id'] ?? 0);
    $desiredSchoolText = trim($_POST['desired_school_text'] ?? '');
    $subjects = $_POST['subjects'] ?? [];
    $grades = trim($_POST['grades'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    
    // Validation
    if (!$currentSchoolId && !$isSecretary) {
        $errors[] = 'Please select your current school';
    }
    
    if (!$desiredRegionId) {
        $errors[] = 'Please select a desired region';
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO transfer_requests 
                (user_id, current_school_id, desired_region_id, desired_circuit_id, desired_school_id, desired_school, subjects, grades, notes, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())
            ");
            
            $subjectsStr = !$isSecretary ? implode(', ', $subjects) : null;
            
            $stmt->execute([
                $userId,
                $currentSchoolId ?: null,
                $desiredRegionId,
                $desiredCircuitId ?: null,
                $desiredSchoolId ?: null,
                $desiredSchoolText ?: null,
                $subjectsStr,
                $grades ?: null,
                $notes
            ]);
            
            $success = true;
            
            // Redirect after success
            header('Location: ' . BASE_PATH . '/dashboard?created=1');
            exit;
            
        } catch (Exception $e) {
            $errors[] = 'Failed to create request. Please try again.';
            error_log("Create Request Error: " . $e->getMessage());
        }
    }
}

$pageTitle = 'Create Transfer Request';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - <?= APP_NAME ?></title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="<?= BASE_PATH ?>/assets/css/dashboard-v2.css">
    
    <style>
        .form-container {
            max-width: 700px;
            margin: 0 auto;
        }
        
        .form-header {
            margin-bottom: 24px;
        }
        
        .form-title {
            font-size: 24px;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 8px;
        }
        
        .form-subtitle {
            font-size: 14px;
            color: var(--text-muted);
        }
        
        .form-card {
            background: var(--bg-surface);
            border: 1px solid var(--border-default);
            border-radius: var(--radius-2xl);
            padding: 32px;
        }
        
        .form-section {
            margin-bottom: 32px;
            padding-bottom: 24px;
            border-bottom: 1px solid var(--border-muted);
        }
        
        .form-section:last-of-type {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        
        .form-section-title {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-section-title svg {
            color: var(--accent-primary);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            margin-bottom: 16px;
        }
        
        @media (max-width: 640px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        
        .form-row:last-child {
            margin-bottom: 0;
        }
        
        .form-group {
            margin-bottom: 0;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 8px;
        }
        
        .form-label .required {
            color: var(--status-error);
        }
        
        .form-input,
        .form-select,
        .form-textarea {
            width: 100%;
            padding: 12px 16px;
            background: var(--bg-surface);
            border: 1px solid var(--border-default);
            border-radius: var(--radius-lg);
            color: var(--text-primary);
            font-size: 14px;
            font-family: inherit;
            transition: all var(--transition-fast);
        }
        
        .form-input:focus,
        .form-select:focus,
        .form-textarea:focus {
            outline: none;
            border-color: var(--accent-primary);
            box-shadow: 0 0 0 3px var(--accent-primary-bg);
        }
        
        [data-theme="premium"] .form-input:focus,
        [data-theme="premium"] .form-select:focus,
        [data-theme="premium"] .form-textarea:focus {
            border-color: #FACC15;
            box-shadow: 0 0 0 3px rgba(250, 204, 21, 0.15);
        }
        
        .form-textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        .subjects-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 10px;
        }
        
        .subject-checkbox {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            background: var(--bg-muted);
            border: 1px solid var(--border-default);
            border-radius: var(--radius-lg);
            cursor: pointer;
            transition: all var(--transition-fast);
        }
        
        .subject-checkbox:hover {
            border-color: var(--accent-primary);
        }
        
        .subject-checkbox input {
            width: 18px;
            height: 18px;
            accent-color: var(--accent-primary);
        }
        
        .subject-checkbox span {
            font-size: 14px;
            color: var(--text-primary);
        }
        
        .subject-checkbox.selected {
            background: var(--accent-primary-bg);
            border-color: var(--accent-primary);
        }
        
        [data-theme="premium"] .subject-checkbox {
            background: rgba(255, 255, 255, 0.05);
        }
        
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid var(--border-muted);
        }
        
        .error-list {
            background: var(--status-error-bg);
            border: 1px solid rgba(239, 68, 68, 0.2);
            border-radius: var(--radius-xl);
            padding: 16px 20px;
            margin-bottom: 24px;
        }
        
        .error-list-title {
            font-size: 14px;
            font-weight: 600;
            color: var(--status-error);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .error-list ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .error-list li {
            font-size: 14px;
            color: var(--text-secondary);
            padding-left: 20px;
            position: relative;
            margin-bottom: 4px;
        }
        
        .error-list li::before {
            content: '•';
            position: absolute;
            left: 8px;
            color: var(--status-error);
        }
        
        .secretary-notice {
            background: var(--status-info-bg);
            border: 1px solid rgba(59, 130, 246, 0.2);
            border-radius: var(--radius-xl);
            padding: 16px 20px;
            margin-bottom: 24px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }
        
        .secretary-notice svg {
            color: var(--status-info);
            flex-shrink: 0;
            margin-top: 2px;
        }
        
        .secretary-notice-text {
            font-size: 14px;
            color: var(--text-secondary);
            line-height: 1.5;
        }
        
        .secretary-notice-text strong {
            color: var(--text-primary);
        }
    </style>
</head>
<body class="dashboard-v2" data-theme="<?= $planType ?>" data-role="<?= $userRole ?>">

<div class="dash-layout">
    <?php include __DIR__ . '/../../components/dashboard/sidebar.php'; ?>
    
    <main class="dash-main">
        <?php include __DIR__ . '/../../components/dashboard/header.php'; ?>
        
        <div class="dash-content">
            <div class="form-container">
                <div class="form-header">
                    <h1 class="form-title">Create Transfer Request</h1>
                    <p class="form-subtitle">Fill out the form below to create a new transfer request</p>
                </div>
                
                <?php if (!empty($errors)): ?>
                <div class="error-list">
                    <div class="error-list-title">
                        <i data-lucide="alert-circle" style="width:18px;height:18px;"></i>
                        Please fix the following errors:
                    </div>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <?php if ($isRequiredTransfer): ?>
                <div class="secretary-notice" style="background: rgba(251, 191, 36, 0.1); border-color: rgba(251, 191, 36, 0.3);">
                    <i data-lucide="alert-circle" style="width:20px;height:20px;color:#f59e0b;"></i>
                    <div class="secretary-notice-text">
                        <strong style="color:#d97706;">Complete Your Registration</strong><br>
                        Please create your first transfer request to finish setting up your account. This step is required before you can access your dashboard.
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($isNonTeachingRole): ?>
                <div class="secretary-notice">
                    <i data-lucide="info" style="width:20px;height:20px;"></i>
                    <div class="secretary-notice-text">
                        <strong><?= htmlspecialchars($roleDisplayName) ?> Form</strong><br>
                        As a <?= strtolower(htmlspecialchars($roleDisplayName)) ?>, you only need to fill out your preferred transfer location. Subject and grade information is not required.
                    </div>
                </div>
                <?php endif; ?>
                
                <form method="POST" class="form-card">
                    <!-- Current Location Section -->
                    <?php if (!$isSecretary): ?>
                    <div class="form-section">
                        <h2 class="form-section-title">
                            <i data-lucide="map-pin" style="width:20px;height:20px;"></i>
                            Current Location
                        </h2>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Region</label>
                                <select name="current_region_id" id="currentRegion" class="form-select" onchange="filterCurrentCircuits()">
                                    <option value="">Select Region</option>
                                    <?php foreach ($regions as $region): ?>
                                        <option value="<?= $region['id'] ?>"><?= htmlspecialchars($region['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Circuit</label>
                                <select name="current_circuit_id" id="currentCircuit" class="form-select" onchange="filterCurrentSchools()">
                                    <option value="">Select Circuit</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group full-width">
                                <label class="form-label">Current School <span class="required">*</span></label>
                                <select name="current_school_id" id="currentSchool" class="form-select" required>
                                    <option value="">Select School</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Desired Location Section -->
                    <div class="form-section">
                        <h2 class="form-section-title">
                            <i data-lucide="navigation" style="width:20px;height:20px;"></i>
                            Desired Location
                        </h2>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Preferred Region <span class="required">*</span></label>
                                <select name="desired_region_id" id="desiredRegion" class="form-select" required onchange="filterDesiredCircuits()">
                                    <option value="">Select Region</option>
                                    <?php foreach ($regions as $region): ?>
                                        <option value="<?= $region['id'] ?>"><?= htmlspecialchars($region['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Preferred Circuit</label>
                                <select name="desired_circuit_id" id="desiredCircuit" class="form-select" onchange="filterDesiredSchools()">
                                    <option value="">Any Circuit</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Preferred School</label>
                                <select name="desired_school_id" id="desiredSchool" class="form-select">
                                    <option value="">Any School</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Or specify school name</label>
                                <input type="text" name="desired_school_text" class="form-input" placeholder="Type school name if not in list">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Subjects Section (Not for Secretary) -->
                    <?php if (!$isSecretary): ?>
                    <div class="form-section">
                        <h2 class="form-section-title">
                            <i data-lucide="book" style="width:20px;height:20px;"></i>
                            Subjects & Grades
                        </h2>
                        
                        <div class="form-group full-width" style="margin-bottom:16px;">
                            <label class="form-label">Subjects You Teach</label>
                            <div class="subjects-grid">
                                <?php foreach ($subjectsList as $subject): ?>
                                <label class="subject-checkbox">
                                    <input type="checkbox" name="subjects[]" value="<?= htmlspecialchars($subject) ?>">
                                    <span><?= htmlspecialchars($subject) ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group full-width">
                                <label class="form-label">Grades/Levels Taught</label>
                                <input type="text" name="grades" class="form-input" placeholder="e.g., JHS 1-3, SHS 1-2">
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Notes Section -->
                    <div class="form-section">
                        <h2 class="form-section-title">
                            <i data-lucide="file-text" style="width:20px;height:20px;"></i>
                            Additional Information
                        </h2>
                        
                        <div class="form-group full-width">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-textarea" placeholder="Add any additional details about your transfer request..."></textarea>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <?php if (!$isRequiredTransfer): ?>
                        <a href="<?= BASE_PATH ?>/dashboard" class="btn btn-secondary">Cancel</a>
                        <?php else: ?>
                        <span class="text-muted text-sm" style="display:flex;align-items:center;color:#6b7280;font-size:13px;">
                            <i data-lucide="lock" style="width:14px;height:14px;margin-right:6px;"></i>
                            Required to continue
                        </span>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary">
                            <i data-lucide="plus" style="width:18px;height:18px;"></i>
                            Create Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

<?php 
$activePage = 'home';
include __DIR__ . '/../../components/dashboard/mobile-nav.php'; 
include __DIR__ . '/../../components/dashboard/toast.php';
?>

<script>
lucide.createIcons();

// Data for cascading dropdowns
const circuits = <?= json_encode($circuits) ?>;
const schools = <?= json_encode($schools) ?>;

// Sidebar toggle
const sidebar = document.getElementById('sidebar');
const sidebarOverlay = document.getElementById('sidebarOverlay');
const mobileMenuBtn = document.getElementById('mobileMenuBtn');
const closeSidebarBtn = document.getElementById('closeSidebar');

function openSidebar() {
    sidebar.classList.add('open');
    sidebarOverlay.style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeSidebar() {
    sidebar.classList.remove('open');
    sidebarOverlay.style.display = 'none';
    document.body.style.overflow = '';
}

mobileMenuBtn?.addEventListener('click', openSidebar);
closeSidebarBtn?.addEventListener('click', closeSidebar);
sidebarOverlay?.addEventListener('click', closeSidebar);

// Cascading dropdowns - Current Location
function filterCurrentCircuits() {
    const regionId = document.getElementById('currentRegion')?.value;
    const circuitSelect = document.getElementById('currentCircuit');
    const schoolSelect = document.getElementById('currentSchool');
    
    if (!circuitSelect) return;
    
    circuitSelect.innerHTML = '<option value="">Select Circuit</option>';
    schoolSelect.innerHTML = '<option value="">Select School</option>';
    
    if (regionId) {
        const filtered = circuits.filter(c => c.region_id == regionId);
        filtered.forEach(c => {
            circuitSelect.innerHTML += `<option value="${c.id}">${c.name}</option>`;
        });
    }
}

function filterCurrentSchools() {
    const circuitId = document.getElementById('currentCircuit')?.value;
    const schoolSelect = document.getElementById('currentSchool');
    
    if (!schoolSelect) return;
    
    schoolSelect.innerHTML = '<option value="">Select School</option>';
    
    if (circuitId) {
        const filtered = schools.filter(s => s.circuit_id == circuitId);
        filtered.forEach(s => {
            schoolSelect.innerHTML += `<option value="${s.id}">${s.name}</option>`;
        });
    }
}

// Cascading dropdowns - Desired Location
function filterDesiredCircuits() {
    const regionId = document.getElementById('desiredRegion').value;
    const circuitSelect = document.getElementById('desiredCircuit');
    const schoolSelect = document.getElementById('desiredSchool');
    
    circuitSelect.innerHTML = '<option value="">Any Circuit</option>';
    schoolSelect.innerHTML = '<option value="">Any School</option>';
    
    if (regionId) {
        const filtered = circuits.filter(c => c.region_id == regionId);
        filtered.forEach(c => {
            circuitSelect.innerHTML += `<option value="${c.id}">${c.name}</option>`;
        });
    }
}

function filterDesiredSchools() {
    const circuitId = document.getElementById('desiredCircuit').value;
    const schoolSelect = document.getElementById('desiredSchool');
    
    schoolSelect.innerHTML = '<option value="">Any School</option>';
    
    if (circuitId) {
        const filtered = schools.filter(s => s.circuit_id == circuitId);
        filtered.forEach(s => {
            schoolSelect.innerHTML += `<option value="${s.id}">${s.name}</option>`;
        });
    }
}

// Subject checkbox styling
document.querySelectorAll('.subject-checkbox input').forEach(checkbox => {
    checkbox.addEventListener('change', function() {
        this.closest('.subject-checkbox').classList.toggle('selected', this.checked);
    });
});
</script>

</body>
</html>
