<?php
// Enable error tracking for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors directly, we'll handle them
ini_set('log_errors', 1);

// Custom error handler to capture errors
$pageErrors = [];
$pageWarnings = [];

set_error_handler(function($errno, $errstr, $errfile, $errline) use (&$pageErrors, &$pageWarnings) {
    $error = [
        'type' => $errno,
        'message' => $errstr,
        'file' => basename($errfile),
        'line' => $errline,
        'full_path' => $errfile
    ];
    
    if (in_array($errno, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR])) {
        $pageErrors[] = $error;
    } else {
        $pageWarnings[] = $error;
    }
    return false; // Continue with normal error handling
});

// Exception handler
set_exception_handler(function($e) use (&$pageErrors) {
    $pageErrors[] = [
        'type' => 'Exception',
        'message' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine(),
        'full_path' => $e->getFile(),
        'trace' => $e->getTraceAsString()
    ];
});

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';
require_once __DIR__ . '/../includes/EnterpriseEmptyState.php';

requireLogin();
$adminUser = requireAdminAccess();

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('User Management')
       ->setPageDescription('Manage and monitor all platform users')
       ->setSidebarActive('users')
       ->addBreadcrumb('Users');

// Helper functions for schema detection
function tableExistsCheck($pdo, $tableName) {
    try {
        $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$tableName]);
        return $stmt->rowCount() > 0;
    } catch (Exception $e) {
        return false;
    }
}

function columnExistsCheck($pdo, $tableName, $columnName) {
    try {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM `$tableName` LIKE ?");
        $stmt->execute([$columnName]);
        return $stmt->rowCount() > 0;
    } catch (Exception $e) {
        return false;
    }
}

// Check which tables exist for dynamic query building
$hasUserPhasesTable = tableExistsCheck($pdo, 'user_phase_assignments');
$hasUserSubjectsTable = tableExistsCheck($pdo, 'user_subjects');
$hasUserGradesTable = tableExistsCheck($pdo, 'user_grades');
$hasProfilesTable = tableExistsCheck($pdo, 'profiles');
$hasTransferRequestsTable = tableExistsCheck($pdo, 'transfer_requests');
$hasRegionsTable = tableExistsCheck($pdo, 'regions');
$hasSchoolsTable = tableExistsCheck($pdo, 'schools');
$hasSubjectsTable = tableExistsCheck($pdo, 'subjects');

// Pagination
$page = (int)($_GET['page'] ?? 1);
$limit = (int)($_GET['limit'] ?? 25);
$offset = ($page - 1) * $limit;

// Filters
$search = $_GET['search'] ?? '';
$roleFilter = $_GET['role'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$approvalFilter = $_GET['approval'] ?? '';
$transferFilter = $_GET['transfer_status'] ?? '';
$phaseFilter = $_GET['phase'] ?? '';
$subjectFilter = $_GET['subject'] ?? '';
// Support multiple subjects (comma-separated or array)
$subjectFilters = !empty($_GET['subjects']) ? (is_array($_GET['subjects']) ? $_GET['subjects'] : explode(',', $_GET['subjects'])) : [];
// Support multiple phases
$phaseFilters = !empty($_GET['phases']) ? (is_array($_GET['phases']) ? $_GET['phases'] : explode(',', $_GET['phases'])) : [];
// Support grade filtering
$gradeFilter = $_GET['grade'] ?? '';
$gradeFilters = !empty($_GET['grades']) ? (is_array($_GET['grades']) ? $_GET['grades'] : explode(',', $_GET['grades'])) : [];
// Date range filter
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
// School filter
$schoolFilter = $_GET['school'] ?? '';
// Region filter
$regionFilter = $_GET['region'] ?? '';
$regionFilters = !empty($_GET['regions']) ? (is_array($_GET['regions']) ? $_GET['regions'] : explode(',', $_GET['regions'])) : [];

// Build WHERE clause - DO NOT exclude all matrons and support staff!
$whereConditions = ["u.role NOT IN ('admin', 'super_admin')"];
$params = [];

if (!empty($search)) {
    // TOKENISED, ORDER-INDEPENDENT SEARCH (matches the real-time filter API).
    // Split the query into words and require EVERY word to match name/email/phone
    // somewhere, in any order, so "Smith John" finds "John Smith" and partial /
    // multi-word searches no longer return a blank table.
    $tokens = preg_split('/\s+/', trim($search), -1, PREG_SPLIT_NO_EMPTY);
    if (empty($tokens)) {
        $tokens = [$search];
    }
    foreach ($tokens as $token) {
        $tokenLike = "%{$token}%";
        $whereConditions[] = "(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
        $params[] = $tokenLike;
        $params[] = $tokenLike;
        $params[] = $tokenLike;
    }
}

if (!empty($roleFilter)) {
    $whereConditions[] = "u.role = ?";
    $params[] = $roleFilter;
}

if (!empty($statusFilter)) {
    $whereConditions[] = "u.status = ?";
    $params[] = $statusFilter;
}

if (!empty($approvalFilter)) {
    $whereConditions[] = "u.approval_status = ?";
    $params[] = $approvalFilter;
}

// Transfer status filter - FIXED: Use table existence checks
if (!empty($transferFilter) && $hasTransferRequestsTable) {
    if ($transferFilter === 'has_active') {
        $whereConditions[] = "EXISTS (SELECT 1 FROM transfer_requests tr WHERE tr.user_id = u.id AND tr.status = 'active')";
    } elseif ($transferFilter === 'no_active') {
        $whereConditions[] = "NOT EXISTS (SELECT 1 FROM transfer_requests tr WHERE tr.user_id = u.id AND tr.status = 'active')";
    }
}

// Phase filter - find users who teach in this phase (check user_phase_assignments table OR profiles table)
// FIXED: Use table existence checks to prevent errors on missing tables
if (!empty($phaseFilter)) {
    $phaseConditions = [];
    
    if ($hasUserPhasesTable) {
        $phaseConditions[] = "EXISTS (SELECT 1 FROM user_phase_assignments upa WHERE upa.user_id = u.id AND upa.phase = ?)";
        $params[] = $phaseFilter;
    }
    
    if ($hasProfilesTable) {
        if (columnExistsCheck($pdo, 'profiles', 'primary_teaching_phase')) {
            $phaseConditions[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND p.primary_teaching_phase = ?)";
            $params[] = $phaseFilter;
        }
        if (columnExistsCheck($pdo, 'profiles', 'teaching_phases')) {
            $phaseConditions[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND p.teaching_phases LIKE ?)";
            $params[] = '%"' . $phaseFilter . '"%';
        }
    }
    
    if (!empty($phaseConditions)) {
        $whereConditions[] = "(" . implode(' OR ', $phaseConditions) . ")";
    }
}

// Subject filter - find users who teach this subject (single subject)
// FIXED: Use table existence checks to prevent errors on missing tables
if (!empty($subjectFilter)) {
    $subjectConditions = [];
    
    if ($hasUserSubjectsTable && $hasSubjectsTable) {
        $subjectConditions[] = "EXISTS (SELECT 1 FROM user_subjects us JOIN subjects s ON us.subject_id = s.id WHERE us.user_id = u.id AND s.name LIKE ?)";
        $params[] = '%' . $subjectFilter . '%';
    }
    
    if ($hasUserPhasesTable && $hasSubjectsTable) {
        $subjectConditions[] = "EXISTS (SELECT 1 FROM user_phase_assignments upa JOIN subjects s ON upa.subject_id = s.id WHERE upa.user_id = u.id AND s.name LIKE ?)";
        $params[] = '%' . $subjectFilter . '%';
    }
    
    if ($hasProfilesTable) {
        if (columnExistsCheck($pdo, 'profiles', 'subjects_taught')) {
            $subjectConditions[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND p.subjects_taught LIKE ?)";
            $params[] = '%' . $subjectFilter . '%';
        }
        if (columnExistsCheck($pdo, 'profiles', 'teaching_phases')) {
            $subjectConditions[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND p.teaching_phases LIKE ?)";
            $params[] = '%' . $subjectFilter . '%';
        }
    }
    
    if (!empty($subjectConditions)) {
        $whereConditions[] = "(" . implode(' OR ', $subjectConditions) . ")";
    }
}

// Multiple subjects filter (tick all subjects matching)
// FIXED: Use table existence checks to prevent errors on missing tables
if (!empty($subjectFilters)) {
    $allSubjectConditions = [];
    foreach ($subjectFilters as $subject) {
        $subject = trim($subject);
        if (empty($subject)) continue;
        
        $subjectCond = [];
        
        if ($hasUserSubjectsTable && $hasSubjectsTable) {
            $subjectCond[] = "EXISTS (SELECT 1 FROM user_subjects us JOIN subjects s ON us.subject_id = s.id WHERE us.user_id = u.id AND s.name LIKE ?)";
            $params[] = '%' . $subject . '%';
        }
        
        if ($hasUserPhasesTable && $hasSubjectsTable) {
            $subjectCond[] = "EXISTS (SELECT 1 FROM user_phase_assignments upa JOIN subjects s ON upa.subject_id = s.id WHERE upa.user_id = u.id AND s.name LIKE ?)";
            $params[] = '%' . $subject . '%';
        }
        
        if ($hasProfilesTable) {
            if (columnExistsCheck($pdo, 'profiles', 'subjects_taught')) {
                $subjectCond[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND p.subjects_taught LIKE ?)";
                $params[] = '%' . $subject . '%';
            }
            if (columnExistsCheck($pdo, 'profiles', 'teaching_phases')) {
                $subjectCond[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND p.teaching_phases LIKE ?)";
                $params[] = '%' . $subject . '%';
            }
        }
        
        if (!empty($subjectCond)) {
            $allSubjectConditions[] = "(" . implode(' OR ', $subjectCond) . ")";
        }
    }
    if (!empty($allSubjectConditions)) {
        // Use OR to show teachers who teach ANY of the selected subjects
        $whereConditions[] = "(" . implode(' OR ', $allSubjectConditions) . ")";
    }
}

// Multiple phases filter
// FIXED: Use table existence checks to prevent errors on missing tables
if (!empty($phaseFilters)) {
    $allPhaseConditions = [];
    foreach ($phaseFilters as $phase) {
        $phase = trim($phase);
        if (empty($phase)) continue;
        
        $phaseCond = [];
        
        if ($hasUserPhasesTable) {
            $phaseCond[] = "EXISTS (SELECT 1 FROM user_phase_assignments upa WHERE upa.user_id = u.id AND upa.phase = ?)";
            $params[] = $phase;
        }
        
        if ($hasProfilesTable) {
            if (columnExistsCheck($pdo, 'profiles', 'primary_teaching_phase')) {
                $phaseCond[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND p.primary_teaching_phase = ?)";
                $params[] = $phase;
            }
            if (columnExistsCheck($pdo, 'profiles', 'teaching_phases')) {
                $phaseCond[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND p.teaching_phases LIKE ?)";
                $params[] = '%"' . $phase . '"%';
            }
        }
        
        if (!empty($phaseCond)) {
            $allPhaseConditions[] = "(" . implode(' OR ', $phaseCond) . ")";
        }
    }
    if (!empty($allPhaseConditions)) {
        $whereConditions[] = "(" . implode(' OR ', $allPhaseConditions) . ")";
    }
}

// Single grade filter
// FIXED: Use table existence checks to prevent errors on missing tables
if (!empty($gradeFilter)) {
    $gradeConditions = [];
    $gradeNum = preg_replace('/\D/', '', $gradeFilter);
    
    if ($hasUserGradesTable) {
        $gradeConditions[] = "EXISTS (SELECT 1 FROM user_grades ug WHERE ug.user_id = u.id AND (ug.grade_level = ? OR ug.grade_level = ?))";
        $params[] = $gradeFilter;
        $params[] = $gradeNum;
    }
    
    if ($hasProfilesTable) {
        if (columnExistsCheck($pdo, 'profiles', 'grades_taught')) {
            $gradeConditions[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND p.grades_taught LIKE ?)";
            $params[] = '%' . $gradeFilter . '%';
        }
        if (columnExistsCheck($pdo, 'profiles', 'teaching_grades')) {
            $gradeConditions[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND p.teaching_grades LIKE ?)";
            $params[] = '%"' . $gradeFilter . '"%';
        }
    }
    
    if (!empty($gradeConditions)) {
        $whereConditions[] = "(" . implode(' OR ', $gradeConditions) . ")";
    }
}

// Multiple grades filter
// FIXED: Use table existence checks to prevent errors on missing tables
if (!empty($gradeFilters)) {
    $allGradeConditions = [];
    foreach ($gradeFilters as $grade) {
        $grade = trim($grade);
        if (empty($grade)) continue;
        
        $gradeCond = [];
        $gradeNum = preg_replace('/\D/', '', $grade);
        
        if ($hasUserGradesTable) {
            $gradeCond[] = "EXISTS (SELECT 1 FROM user_grades ug WHERE ug.user_id = u.id AND (ug.grade_level = ? OR ug.grade_level = ?))";
            $params[] = $grade;
            $params[] = $gradeNum;
        }
        
        if ($hasProfilesTable) {
            if (columnExistsCheck($pdo, 'profiles', 'grades_taught')) {
                $gradeCond[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND p.grades_taught LIKE ?)";
                $params[] = '%' . $grade . '%';
            }
            if (columnExistsCheck($pdo, 'profiles', 'teaching_grades')) {
                $gradeCond[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND p.teaching_grades LIKE ?)";
                $params[] = '%"' . $grade . '"%';
            }
        }
        
        if (!empty($gradeCond)) {
            $allGradeConditions[] = "(" . implode(' OR ', $gradeCond) . ")";
        }
    }
    if (!empty($allGradeConditions)) {
        $whereConditions[] = "(" . implode(' OR ', $allGradeConditions) . ")";
    }
}

// Date range filter (registration date)
if (!empty($dateFrom)) {
    $whereConditions[] = "DATE(u.created_at) >= ?";
    $params[] = $dateFrom;
}
if (!empty($dateTo)) {
    $whereConditions[] = "DATE(u.created_at) <= ?";
    $params[] = $dateTo;
}

// School filter - FIXED: Use table existence checks
if (!empty($schoolFilter)) {
    $schoolConditions = [];
    
    if ($hasProfilesTable) {
        if (columnExistsCheck($pdo, 'profiles', 'current_school')) {
            $schoolConditions[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND p.current_school LIKE ?)";
            $params[] = '%' . $schoolFilter . '%';
        }
        if ($hasSchoolsTable && columnExistsCheck($pdo, 'profiles', 'current_school_id')) {
            $schoolConditions[] = "EXISTS (SELECT 1 FROM profiles p JOIN schools s ON p.current_school_id = s.id WHERE p.user_id = u.id AND s.name LIKE ?)";
            $params[] = '%' . $schoolFilter . '%';
        }
    }
    
    // CRITICAL FIX: the school is authoritatively stored on transfer_requests
    // (current_school_id -> schools.name, plus a denormalised current_school text
    // column on some generations). Without these, filtering by an existing school
    // returned zero users - and combining it with any other facet zeroed out the
    // whole multi-filter result.
    if ($hasTransferRequestsTable) {
        if ($hasSchoolsTable && columnExistsCheck($pdo, 'transfer_requests', 'current_school_id')) {
            $schoolConditions[] = "EXISTS (SELECT 1 FROM transfer_requests tr JOIN schools s ON tr.current_school_id = s.id WHERE tr.user_id = u.id AND s.name LIKE ?)";
            $params[] = '%' . $schoolFilter . '%';
        }
        if (columnExistsCheck($pdo, 'transfer_requests', 'current_school')) {
            $schoolConditions[] = "EXISTS (SELECT 1 FROM transfer_requests tr WHERE tr.user_id = u.id AND tr.current_school LIKE ?)";
            $params[] = '%' . $schoolFilter . '%';
        }
    }
    
    // Denormalised school column directly on users
    if (columnExistsCheck($pdo, 'users', 'current_school')) {
        $schoolConditions[] = "u.current_school LIKE ?";
        $params[] = '%' . $schoolFilter . '%';
    }
    
    if (!empty($schoolConditions)) {
        $whereConditions[] = "(" . implode(' OR ', $schoolConditions) . ")";
    }
}

// Region filter - FIXED: Use table existence checks
if (!empty($regionFilter) || !empty($regionFilters)) {
    $regionsToFilter = !empty($regionFilters) ? $regionFilters : [$regionFilter];
    $regionConditions = [];
    
    foreach ($regionsToFilter as $region) {
        $region = trim($region);
        if (empty($region)) continue;
        
        $regionSubCond = [];
        
        // Support filtering by region ID (most reliable) via transfer_requests
        if ($hasTransferRequestsTable) {
            if (is_numeric($region)) {
                $regionSubCond[] = "EXISTS (SELECT 1 FROM transfer_requests tr WHERE tr.user_id = u.id AND tr.status = 'active' AND tr.current_region_id = ?)";
                $params[] = $region;
                $regionSubCond[] = "EXISTS (SELECT 1 FROM transfer_requests tr WHERE tr.user_id = u.id AND tr.status = 'active' AND tr.desired_region_id = ?)";
                $params[] = $region;
            } else {
                // Support filtering by region name - use JOIN to regions table
                if ($hasRegionsTable) {
                    $regionSubCond[] = "EXISTS (SELECT 1 FROM transfer_requests tr JOIN regions r ON tr.current_region_id = r.id WHERE tr.user_id = u.id AND tr.status = 'active' AND r.name LIKE ?)";
                    $params[] = '%' . $region . '%';
                    $regionSubCond[] = "EXISTS (SELECT 1 FROM transfer_requests tr JOIN regions r ON tr.desired_region_id = r.id WHERE tr.user_id = u.id AND tr.status = 'active' AND r.name LIKE ?)";
                    $params[] = '%' . $region . '%';
                }
            }
        }
        
        // Also check users table for direct region columns
        if (columnExistsCheck($pdo, 'users', 'current_region_id')) {
            if (is_numeric($region)) {
                $regionSubCond[] = "u.current_region_id = ?";
                $params[] = $region;
            }
        }
        if (columnExistsCheck($pdo, 'users', 'current_region')) {
            $regionSubCond[] = "u.current_region LIKE ?";
            $params[] = '%' . $region . '%';
        }
        
        if (!empty($regionSubCond)) {
            $regionConditions[] = "(" . implode(' OR ', $regionSubCond) . ")";
        }
    }
    
    if (!empty($regionConditions)) {
        $whereConditions[] = "(" . implode(' OR ', $regionConditions) . ")";
    }
}

// Get unique subjects for the filter dropdown (from multiple sources with fallback)
$availableSubjects = [];
try {
    // Try subject_catalog first (preferred)
    $subjectsStmt = $pdo->query("SELECT DISTINCT subject_name FROM subject_catalog WHERE is_active = 1 ORDER BY subject_name");
    $availableSubjects = $subjectsStmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    // subject_catalog doesn't exist, ignore
}

// If no subjects from catalog, try the subjects table
if (empty($availableSubjects)) {
    try {
        $subjectsStmt = $pdo->query("SELECT DISTINCT name FROM subjects WHERE name IS NOT NULL AND name != '' ORDER BY name");
        $availableSubjects = $subjectsStmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        // subjects table doesn't exist, ignore
    }
}

// If still no subjects, try user_subjects with join
if (empty($availableSubjects)) {
    try {
        $subjectsStmt = $pdo->query("
            SELECT DISTINCT s.name 
            FROM user_subjects us 
            JOIN subjects s ON us.subject_id = s.id 
            WHERE s.name IS NOT NULL AND s.name != ''
            ORDER BY s.name
        ");
        $availableSubjects = $subjectsStmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        // Fallback failed, ignore
    }
}

// Final fallback - extract from profiles.subjects_taught
if (empty($availableSubjects)) {
    try {
        $subjectsStmt = $pdo->query("SELECT DISTINCT subjects_taught FROM profiles WHERE subjects_taught IS NOT NULL AND subjects_taught != ''");
        $rawSubjects = $subjectsStmt->fetchAll(PDO::FETCH_COLUMN);
        $allSubjects = [];
        foreach ($rawSubjects as $subjectStr) {
            $subjects = array_filter(array_map('trim', explode(',', $subjectStr)));
            $allSubjects = array_merge($allSubjects, $subjects);
        }
        $availableSubjects = array_unique($allSubjects);
        sort($availableSubjects);
    } catch (Exception $e) {
        // All fallbacks failed
        $availableSubjects = [];
    }
}

// Get unique schools for filter - FIXED: Use table existence check.
// Prefer the canonical `schools` table (this is what transfer_requests reference),
// then fall back to profiles/users text columns, so the suggestions list is never
// empty just because schools are stored as IDs on transfer_requests.
$availableSchools = [];
if ($hasSchoolsTable) {
    try {
        $schoolsStmt = $pdo->query("SELECT DISTINCT name FROM schools WHERE name IS NOT NULL AND name != '' ORDER BY name LIMIT 500");
        $availableSchools = $schoolsStmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        // Table might not exist
    }
}
if (empty($availableSchools) && $hasProfilesTable && columnExistsCheck($pdo, 'profiles', 'current_school')) {
    try {
        $schoolsStmt = $pdo->query("SELECT DISTINCT current_school FROM profiles WHERE current_school IS NOT NULL AND current_school != '' ORDER BY current_school LIMIT 500");
        $availableSchools = $schoolsStmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        // Table might not exist
    }
}
if (empty($availableSchools) && $hasTransferRequestsTable && columnExistsCheck($pdo, 'transfer_requests', 'current_school')) {
    try {
        $schoolsStmt = $pdo->query("SELECT DISTINCT current_school FROM transfer_requests WHERE current_school IS NOT NULL AND current_school != '' ORDER BY current_school LIMIT 500");
        $availableSchools = $schoolsStmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        // Table might not exist
    }
}

// Get all regions for the filter dropdown - FIXED: Use table existence check
$availableRegions = [];
if ($hasRegionsTable) {
    try {
        $regionsStmt = $pdo->query("SELECT id, name FROM regions ORDER BY name ASC");
        $availableRegions = $regionsStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // Table might not exist - try alternative
        error_log("Regions fetch error: " . $e->getMessage());
    }
}

// Define phases and grades
$availablePhases = ['Junior Primary', 'Upper Primary', 'Junior Secondary', 'Senior Secondary'];
$phaseGrades = [
    'Junior Primary' => ['Grade R', 'Grade 1', 'Grade 2', 'Grade 3'],
    'Upper Primary' => ['Grade 4', 'Grade 5', 'Grade 6', 'Grade 7'],
    'Junior Secondary' => ['Grade 8', 'Grade 9', 'Grade 10'],
    'Senior Secondary' => ['Grade 11', 'Grade 12']
];
$allGrades = ['Grade R', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6', 'Grade 7', 'Grade 8', 'Grade 9', 'Grade 10', 'Grade 11', 'Grade 12'];

$whereSQL = implode(' AND ', $whereConditions);

// Get total count
$countStmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM users u WHERE $whereSQL");
$countStmt->execute($params);
$totalUsers = $countStmt->fetch()['cnt'] ?? 0;
$totalPages = ceil($totalUsers / $limit);

// Build transfer count subquery only if table exists
$transferCountSQL = $hasTransferRequestsTable 
    ? "(SELECT COUNT(*) FROM transfer_requests tr WHERE tr.user_id = u.id AND tr.status = 'active') as active_transfers_count"
    : "0 as active_transfers_count";

// Adaptive optional columns - some DB generations use `selected_package`, others
// `subscription_plan`, and some have neither. Selecting a non-existent column made
// the ENTIRE listing query throw and render a blank table, so resolve it safely.
if (columnExistsCheck($pdo, 'users', 'selected_package')) {
    $packageSQL = "u.selected_package";
} elseif (columnExistsCheck($pdo, 'users', 'subscription_plan')) {
    $packageSQL = "u.subscription_plan as selected_package";
} else {
    $packageSQL = "'free' as selected_package";
}
$phoneSQL = columnExistsCheck($pdo, 'users', 'phone') ? "u.phone" : "NULL as phone";
$lastLoginSQL = columnExistsCheck($pdo, 'users', 'last_login') ? "u.last_login" : "NULL as last_login";

$users = [];
try {
    // NOTE: LIMIT/OFFSET are interpolated as integers (not bound as `?`) because
    // the PDO connection runs with ATTR_EMULATE_PREPARES => false. Native MySQL
    // prepared statements reject LIMIT/OFFSET placeholders bound as strings
    // (error 1064), which previously made the query fail and return ZERO users.
    // $limit and $offset are guaranteed integers above, so this is injection-safe.
    $limit  = (int)$limit;
    $offset = (int)$offset;
    $stmt = $pdo->prepare("
        SELECT 
            u.id, u.name, u.email, $phoneSQL, u.role, u.status, u.approval_status, 
            $packageSQL, u.created_at, $lastLoginSQL,
            $transferCountSQL
        FROM users u
        WHERE $whereSQL 
        ORDER BY u.created_at DESC 
        LIMIT $limit OFFSET $offset
    ");
    $stmt->execute($params);
    $users = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("User list error: " . $e->getMessage());
}

$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>

<!-- Error Tracker Panel -->
<?php if (!empty($pageErrors) || !empty($pageWarnings)): ?>
<div id="errorTrackerPanel" class="mb-6 space-y-3">
    <?php if (!empty($pageErrors)): ?>
    <div class="bg-red-50 border border-red-200 rounded-xl p-4">
        <div class="flex items-start gap-3">
            <div class="w-8 h-8 rounded-lg bg-red-100 flex items-center justify-center flex-shrink-0">
                <i data-lucide="alert-circle" class="w-4 h-4 text-red-600"></i>
            </div>
            <div class="flex-1 min-w-0">
                <h4 class="text-sm font-bold text-red-800 mb-2">PHP Errors Detected (<?= count($pageErrors) ?>)</h4>
                <div class="space-y-2">
                    <?php foreach ($pageErrors as $error): ?>
                    <div class="bg-white rounded-lg p-3 border border-red-100">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-mono text-red-700 break-all"><?= htmlspecialchars($error['message']) ?></p>
                                <p class="text-xs text-red-500 mt-1">
                                    <span class="font-semibold">File:</span> <?= htmlspecialchars($error['file']) ?> 
                                    <span class="font-semibold ml-2">Line:</span> <?= $error['line'] ?>
                                </p>
                                <?php if (!empty($error['trace'])): ?>
                                <details class="mt-2">
                                    <summary class="text-xs text-red-600 cursor-pointer hover:text-red-800">Show Stack Trace</summary>
                                    <pre class="text-xs text-red-600 mt-1 p-2 bg-red-50 rounded overflow-x-auto"><?= htmlspecialchars($error['trace']) ?></pre>
                                </details>
                                <?php endif; ?>
                            </div>
                            <button type="button" onclick="copyErrorToClipboard(this)" data-error="<?= htmlspecialchars(json_encode($error)) ?>" class="px-2 py-1 text-xs bg-red-100 text-red-700 rounded hover:bg-red-200 transition-colors flex-shrink-0">
                                Copy
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($pageWarnings)): ?>
    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4">
        <div class="flex items-start gap-3">
            <div class="w-8 h-8 rounded-lg bg-amber-100 flex items-center justify-center flex-shrink-0">
                <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600"></i>
            </div>
            <div class="flex-1 min-w-0">
                <details>
                    <summary class="text-sm font-bold text-amber-800 cursor-pointer hover:text-amber-900">
                        PHP Warnings (<?= count($pageWarnings) ?>) - Click to expand
                    </summary>
                    <div class="space-y-2 mt-2">
                        <?php foreach ($pageWarnings as $warning): ?>
                        <div class="bg-white rounded-lg p-3 border border-amber-100">
                            <p class="text-xs font-mono text-amber-700 break-all"><?= htmlspecialchars($warning['message']) ?></p>
                            <p class="text-xs text-amber-500 mt-1">
                                <span class="font-semibold">File:</span> <?= htmlspecialchars($warning['file']) ?> 
                                <span class="font-semibold ml-2">Line:</span> <?= $warning['line'] ?>
                            </p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </details>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- JavaScript Error Tracker -->
<div id="jsErrorPanel" class="mb-6 hidden">
    <div class="bg-purple-50 border border-purple-200 rounded-xl p-4">
        <div class="flex items-start gap-3">
            <div class="w-8 h-8 rounded-lg bg-purple-100 flex items-center justify-center flex-shrink-0">
                <i data-lucide="code" class="w-4 h-4 text-purple-600"></i>
            </div>
            <div class="flex-1 min-w-0">
                <h4 class="text-sm font-bold text-purple-800 mb-2">JavaScript Errors <span id="jsErrorCount">(0)</span></h4>
                <div id="jsErrorList" class="space-y-2"></div>
            </div>
            <button type="button" onclick="clearJsErrors()" class="px-2 py-1 text-xs bg-purple-100 text-purple-700 rounded hover:bg-purple-200 transition-colors">
                Clear
            </button>
        </div>
    </div>
</div>

<!-- AJAX Error Tracker -->
<div id="ajaxErrorPanel" class="mb-6 hidden">
    <div class="bg-blue-50 border border-blue-200 rounded-xl p-4">
        <div class="flex items-start gap-3">
            <div class="w-8 h-8 rounded-lg bg-blue-100 flex items-center justify-center flex-shrink-0">
                <i data-lucide="wifi-off" class="w-4 h-4 text-blue-600"></i>
            </div>
            <div class="flex-1 min-w-0">
                <h4 class="text-sm font-bold text-blue-800 mb-2">AJAX/Filter Errors <span id="ajaxErrorCount">(0)</span></h4>
                <div id="ajaxErrorList" class="space-y-2"></div>
            </div>
            <button type="button" onclick="clearAjaxErrors()" class="px-2 py-1 text-xs bg-blue-100 text-blue-700 rounded hover:bg-blue-200 transition-colors">
                Clear
            </button>
        </div>
    </div>
</div>

<div class="space-y-6">
    <!-- Enterprise Filter Section -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <!-- Filter Header with Toggle -->
        <div class="px-6 py-4 bg-gradient-to-r from-gray-50 to-white border-b border-gray-200">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-red-100 flex items-center justify-center">
                        <i data-lucide="filter" class="w-5 h-5 text-red-600"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Enterprise Filter</h3>
                        <p class="text-xs text-gray-500">Filter by role, phase, grade, subject, school, and date</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="toggleEnterpriseFilters()" class="px-3 py-1.5 text-xs font-semibold text-red-600 bg-red-50 rounded-lg hover:bg-red-100 transition-colors flex items-center gap-1">
                        <i data-lucide="sliders" class="w-3 h-3"></i>
                        <span id="toggleEnterpriseText">Show Advanced</span>
                    </button>
                    <a href="<?= BASE_PATH ?>/admin/users.php" class="px-3 py-1.5 text-xs font-semibold text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                        Reset All
                    </a>
                </div>
            </div>
        </div>
        
        <form method="GET" class="p-6 space-y-4" id="filterForm">
            <!-- Primary Filters Row -->
            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-3">
                <!-- Search -->
                <div class="lg:col-span-2">
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5 uppercase tracking-wider">Search</label>
                    <div class="relative">
                        <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="text" name="search" id="searchInput" value="<?= htmlspecialchars($search) ?>" 
                               placeholder="Name, email, phone..." 
                               class="w-full pl-10 pr-4 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                    </div>
                </div>

                <!-- Role -->
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5 uppercase tracking-wider">Role</label>
                    <select name="role" id="roleFilter" class="w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="">All Roles</option>
                        <optgroup label="Teaching Staff">
                            <option value="teacher" <?= $roleFilter === 'teacher' ? 'selected' : '' ?>>Teacher</option>
                            <option value="hod" <?= $roleFilter === 'hod' ? 'selected' : '' ?>>HOD</option>
                            <option value="deputy_principal" <?= $roleFilter === 'deputy_principal' ? 'selected' : '' ?>>Deputy Principal</option>
                            <option value="principal" <?= $roleFilter === 'principal' ? 'selected' : '' ?>>Principal</option>
                        </optgroup>
                        <optgroup label="Support Staff">
                            <option value="secretary" <?= $roleFilter === 'secretary' ? 'selected' : '' ?>>Secretary</option>
                            <option value="catering_matron" <?= $roleFilter === 'catering_matron' ? 'selected' : '' ?>>Catering Matron</option>
                            <option value="chief_matron" <?= $roleFilter === 'chief_matron' ? 'selected' : '' ?>>Chief Matron</option>
                            <option value="household_matron" <?= $roleFilter === 'household_matron' ? 'selected' : '' ?>>Household Matron</option>
                            <option value="childcare_matron" <?= $roleFilter === 'childcare_matron' ? 'selected' : '' ?>>Childcare Matron</option>
                            <option value="cleaner" <?= $roleFilter === 'cleaner' ? 'selected' : '' ?>>Cleaner</option>
                            <option value="clerk" <?= $roleFilter === 'clerk' ? 'selected' : '' ?>>Clerk</option>
                        </optgroup>
                    </select>
                </div>

                <!-- Status -->
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5 uppercase tracking-wider">Status</label>
                    <select name="status" id="statusFilter" class="w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="">All</option>
                        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        <option value="banned" <?= $statusFilter === 'banned' ? 'selected' : '' ?>>Banned</option>
                    </select>
                </div>

                <!-- Approval -->
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5 uppercase tracking-wider">Approval</label>
                    <select name="approval" id="approvalFilter" class="w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="">All</option>
                        <option value="approved" <?= $approvalFilter === 'approved' ? 'selected' : '' ?>>Approved</option>
                        <option value="pending" <?= $approvalFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="rejected" <?= $approvalFilter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                    </select>
                </div>

                <!-- Transfer -->
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5 uppercase tracking-wider">Transfer</label>
                    <select name="transfer_status" id="transferFilter" class="w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="">All</option>
                        <option value="has_active" <?= $transferFilter === 'has_active' ? 'selected' : '' ?>>Has Active</option>
                        <option value="no_active" <?= $transferFilter === 'no_active' ? 'selected' : '' ?>>No Active</option>
                    </select>
                </div>
            </div>
            
            <!-- Advanced Filters (Hidden by Default) -->
            <div id="advancedFiltersPanel" class="hidden border-t border-gray-200 pt-4 mt-4 space-y-4">
                <!-- Region Filter Row - PROMINENT PLACEMENT -->
                <?php if (!empty($availableRegions)): ?>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 p-4 bg-gradient-to-r from-amber-50 to-orange-50 rounded-xl border border-amber-200">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-amber-800 mb-1.5 uppercase tracking-wider flex items-center gap-1">
                            <i data-lucide="map-pin" class="w-3 h-3"></i>Region (Location)
                        </label>
                        <select name="region" id="regionFilter" class="w-full px-3 py-2.5 text-sm border border-amber-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-transparent bg-white">
                            <option value="">All Regions</option>
                            <?php foreach ($availableRegions as $region): ?>
                            <option value="<?= $region['id'] ?>" <?= $regionFilter == $region['id'] ? 'selected' : '' ?>><?= htmlspecialchars($region['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button type="button" onclick="toggleMultiRegionPanel()" class="w-full px-3 py-2.5 text-xs font-semibold text-amber-700 bg-amber-100 rounded-lg hover:bg-amber-200 transition-colors flex items-center justify-center gap-1 border border-amber-300">
                            <i data-lucide="map" class="w-3 h-3"></i>
                            Multi-Region Select
                        </button>
                    </div>
                </div>
                
                <!-- Multi-Region Selection Panel -->
                <div id="multiRegionPanel" class="hidden p-4 bg-amber-50 rounded-lg border border-amber-200">
                    <div class="flex items-center justify-between mb-3">
                        <label class="text-xs font-bold text-amber-800 uppercase tracking-wider">Select Multiple Regions (<span id="selectedRegionCount">0</span> selected)</label>
                        <div class="flex gap-2">
                            <button type="button" onclick="selectAllRegions()" class="text-xs px-2 py-1 bg-amber-200 text-amber-800 rounded hover:bg-amber-300 font-semibold">All</button>
                            <button type="button" onclick="clearAllRegions()" class="text-xs px-2 py-1 bg-white text-amber-700 rounded hover:bg-amber-100 font-semibold">Clear</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-2 max-h-48 overflow-y-auto">
                        <?php foreach ($availableRegions as $region): ?>
                        <label class="flex items-center gap-2 text-xs p-2 bg-white rounded border border-amber-200 hover:border-amber-400 cursor-pointer">
                            <input type="checkbox" name="regions[]" value="<?= $region['id'] ?>" 
                                   class="region-checkbox rounded text-amber-600 focus:ring-amber-500"
                                   <?= in_array($region['id'], $regionFilters) ? 'checked' : '' ?>>
                            <span class="truncate"><?= htmlspecialchars($region['name']) ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Phase, Grade, Subject Row -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <!-- Phase Filter -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1.5 uppercase tracking-wider">
                            <i data-lucide="layers" class="w-3 h-3 inline mr-1"></i>Phase
                        </label>
                        <select name="phase" id="phaseFilter" class="w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent" onchange="updateGradesForPhase(this.value); loadSubjectsForPhase(this.value);">
                            <option value="">All Phases</option>
                            <?php foreach ($availablePhases as $phase): ?>
                            <option value="<?= $phase ?>" <?= $phaseFilter === $phase ? 'selected' : '' ?>><?= $phase ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Grade Filter -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1.5 uppercase tracking-wider">
                            <i data-lucide="hash" class="w-3 h-3 inline mr-1"></i>Grade
                        </label>
                        <select name="grade" id="gradeFilter" class="w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                            <option value="">All Grades</option>
                            <?php foreach ($allGrades as $grade): ?>
                            <option value="<?= $grade ?>" <?= $gradeFilter === $grade ? 'selected' : '' ?>><?= $grade ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Subject Filter -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1.5 uppercase tracking-wider">
                            <i data-lucide="book-open" class="w-3 h-3 inline mr-1"></i>Subject
                        </label>
                        <select name="subject" id="subjectDropdown" class="w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                            <option value="">All Subjects</option>
                            <?php foreach ($availableSubjects as $subj): ?>
                            <option value="<?= htmlspecialchars($subj) ?>" <?= $subjectFilter === $subj ? 'selected' : '' ?>><?= htmlspecialchars($subj) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- School Filter -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1.5 uppercase tracking-wider">
                            <i data-lucide="building" class="w-3 h-3 inline mr-1"></i>School
                        </label>
                        <input type="text" name="school" id="schoolFilter" value="<?= htmlspecialchars($schoolFilter) ?>" 
                               placeholder="Search school..." list="schoolsList"
                               class="w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <datalist id="schoolsList">
                            <?php foreach ($availableSchools as $school): ?>
                            <option value="<?= htmlspecialchars($school) ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                </div>

                <!-- Date Range & Multi-Select Toggles -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <!-- Date From -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1.5 uppercase tracking-wider">
                            <i data-lucide="calendar" class="w-3 h-3 inline mr-1"></i>Registered From
                        </label>
                        <input type="date" name="date_from" id="dateFromFilter" value="<?= htmlspecialchars($dateFrom) ?>" 
                               class="w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                    </div>

                    <!-- Date To -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1.5 uppercase tracking-wider">
                            <i data-lucide="calendar" class="w-3 h-3 inline mr-1"></i>Registered To
                        </label>
                        <input type="date" name="date_to" id="dateToFilter" value="<?= htmlspecialchars($dateTo) ?>" 
                               class="w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                    </div>

                    <!-- Multi-Select Buttons -->
                    <div class="md:col-span-2 flex items-end gap-2">
                        <button type="button" onclick="toggleMultiPhasePanel()" class="px-3 py-2.5 text-xs font-semibold text-purple-700 bg-purple-50 rounded-lg hover:bg-purple-100 transition-colors flex items-center gap-1">
                            <i data-lucide="layers" class="w-3 h-3"></i>
                            Multi-Phase
                        </button>
                        <button type="button" onclick="toggleMultiGradePanel()" class="px-3 py-2.5 text-xs font-semibold text-blue-700 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors flex items-center gap-1">
                            <i data-lucide="hash" class="w-3 h-3"></i>
                            Multi-Grade
                        </button>
                        <button type="button" onclick="toggleMultiSubjectPanel()" class="px-3 py-2.5 text-xs font-semibold text-green-700 bg-green-50 rounded-lg hover:bg-green-100 transition-colors flex items-center gap-1">
                            <i data-lucide="book-open" class="w-3 h-3"></i>
                            Multi-Subject
                        </button>
                    </div>
                </div>

                <!-- Multi-Phase Selection Panel -->
                <div id="multiPhasePanel" class="hidden p-4 bg-purple-50 rounded-lg border border-purple-200">
                    <div class="flex items-center justify-between mb-3">
                        <label class="text-xs font-bold text-purple-800 uppercase tracking-wider">Select Multiple Phases</label>
                        <div class="flex gap-2">
                            <button type="button" onclick="selectAllPhases()" class="text-xs px-2 py-1 bg-purple-200 text-purple-800 rounded hover:bg-purple-300 font-semibold">All</button>
                            <button type="button" onclick="clearAllPhases()" class="text-xs px-2 py-1 bg-white text-purple-700 rounded hover:bg-purple-100 font-semibold">Clear</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                        <?php foreach ($availablePhases as $phase): ?>
                        <label class="flex items-center gap-2 text-xs p-2 bg-white rounded border border-purple-200 hover:border-purple-400 cursor-pointer">
                            <input type="checkbox" name="phases[]" value="<?= $phase ?>" class="phase-checkbox rounded text-purple-600 focus:ring-purple-500" <?= in_array($phase, $phaseFilters) ? 'checked' : '' ?>>
                            <span><?= $phase ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Multi-Grade Selection Panel -->
                <div id="multiGradePanel" class="hidden p-4 bg-blue-50 rounded-lg border border-blue-200">
                    <div class="flex items-center justify-between mb-3">
                        <label class="text-xs font-bold text-blue-800 uppercase tracking-wider">Select Multiple Grades</label>
                        <div class="flex gap-2">
                            <button type="button" onclick="selectAllGrades()" class="text-xs px-2 py-1 bg-blue-200 text-blue-800 rounded hover:bg-blue-300 font-semibold">All</button>
                            <button type="button" onclick="clearAllGrades()" class="text-xs px-2 py-1 bg-white text-blue-700 rounded hover:bg-blue-100 font-semibold">Clear</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 md:grid-cols-6 lg:grid-cols-13 gap-2">
                        <?php foreach ($allGrades as $grade): ?>
                        <label class="flex items-center gap-2 text-xs p-2 bg-white rounded border border-blue-200 hover:border-blue-400 cursor-pointer whitespace-nowrap">
                            <input type="checkbox" name="grades[]" value="<?= $grade ?>" class="grade-checkbox rounded text-blue-600 focus:ring-blue-500" <?= in_array($grade, $gradeFilters) ? 'checked' : '' ?>>
                            <span><?= str_replace('Grade ', 'G', $grade) ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Multi-Subject Selection Panel -->
                <div id="multiSubjectPanel" class="hidden p-4 bg-green-50 rounded-lg border border-green-200">
                    <div class="flex items-center justify-between mb-3">
                        <label class="text-xs font-bold text-green-800 uppercase tracking-wider">Select Multiple Subjects (<span id="selectedSubjectCount">0</span> selected)</label>
                        <div class="flex gap-2">
                            <button type="button" onclick="selectAllSubjects()" class="text-xs px-2 py-1 bg-green-200 text-green-800 rounded hover:bg-green-300 font-semibold">All</button>
                            <button type="button" onclick="clearAllSubjects()" class="text-xs px-2 py-1 bg-white text-green-700 rounded hover:bg-green-100 font-semibold">Clear</button>
                        </div>
                    </div>
                    <div id="subjectCheckboxes" class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-2 max-h-48 overflow-y-auto">
                        <?php foreach ($availableSubjects as $subj): ?>
                        <label class="flex items-center gap-2 text-xs p-2 bg-white rounded border border-green-200 hover:border-green-400 cursor-pointer">
                            <input type="checkbox" name="subjects[]" value="<?= htmlspecialchars($subj) ?>" 
                                   class="subject-checkbox rounded text-green-600 focus:ring-green-500"
                                   <?= in_array($subj, $subjectFilters) ? 'checked' : '' ?>>
                            <span class="truncate"><?= htmlspecialchars($subj) ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Filter Actions -->
            <div class="flex items-center justify-between pt-4 border-t border-gray-200">
                <div class="flex items-center gap-2 text-xs text-gray-500">
                    <i data-lucide="info" class="w-3 h-3"></i>
                    <span>Use advanced filters to find teachers by phase, grade, subject, school, or registration date</span>
                </div>
                <div class="flex gap-2 items-center">
                    <!-- Real-time Search Toggle -->
                    <label class="flex items-center gap-2 text-xs text-gray-600 cursor-pointer">
                        <input type="checkbox" id="realtimeToggle" class="rounded text-red-600 focus:ring-red-500" checked>
                        <span class="font-semibold">Real-time Search</span>
                    </label>
                    <button type="submit" id="applyFiltersBtn" class="px-6 py-2.5 bg-red-600 text-white text-sm font-semibold rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2">
                        <i data-lucide="search" class="w-4 h-4"></i>
                        Apply Filters
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Active Filters Display -->
    <?php 
    $activeFilters = [];
    if (!empty($search)) $activeFilters[] = ['label' => 'Search', 'value' => $search, 'param' => 'search'];
    if (!empty($roleFilter)) $activeFilters[] = ['label' => 'Role', 'value' => ucfirst(str_replace('_', ' ', $roleFilter)), 'param' => 'role'];
    if (!empty($statusFilter)) $activeFilters[] = ['label' => 'Status', 'value' => ucfirst($statusFilter), 'param' => 'status'];
    if (!empty($approvalFilter)) $activeFilters[] = ['label' => 'Approval', 'value' => ucfirst($approvalFilter), 'param' => 'approval'];
    if (!empty($phaseFilter)) $activeFilters[] = ['label' => 'Phase', 'value' => $phaseFilter, 'param' => 'phase'];
    if (!empty($gradeFilter)) $activeFilters[] = ['label' => 'Grade', 'value' => $gradeFilter, 'param' => 'grade'];
    if (!empty($subjectFilter)) $activeFilters[] = ['label' => 'Subject', 'value' => $subjectFilter, 'param' => 'subject'];
    if (!empty($schoolFilter)) $activeFilters[] = ['label' => 'School', 'value' => $schoolFilter, 'param' => 'school'];
    if (!empty($regionFilter)) {
        // Find region name by ID
        $regionName = $regionFilter;
        foreach ($availableRegions as $r) {
            if ($r['id'] == $regionFilter) {
                $regionName = $r['name'];
                break;
            }
        }
        $activeFilters[] = ['label' => 'Region', 'value' => $regionName, 'param' => 'region'];
    }
    if (!empty($dateFrom)) $activeFilters[] = ['label' => 'From', 'value' => $dateFrom, 'param' => 'date_from'];
    if (!empty($dateTo)) $activeFilters[] = ['label' => 'To', 'value' => $dateTo, 'param' => 'date_to'];
    if (!empty($phaseFilters)) $activeFilters[] = ['label' => 'Phases', 'value' => count($phaseFilters) . ' selected', 'param' => 'phases'];
    if (!empty($gradeFilters)) $activeFilters[] = ['label' => 'Grades', 'value' => count($gradeFilters) . ' selected', 'param' => 'grades'];
    if (!empty($subjectFilters)) $activeFilters[] = ['label' => 'Subjects', 'value' => count($subjectFilters) . ' selected', 'param' => 'subjects'];
    if (!empty($regionFilters)) $activeFilters[] = ['label' => 'Regions', 'value' => count($regionFilters) . ' selected', 'param' => 'regions'];
    ?>
    <?php if (!empty($activeFilters)): ?>
    <div class="bg-amber-50 border border-amber-200 rounded-lg px-4 py-3 flex items-center gap-3 flex-wrap">
        <span class="text-xs font-semibold text-amber-800 uppercase tracking-wider">Active Filters:</span>
        <?php foreach ($activeFilters as $filter): ?>
        <span class="inline-flex items-center gap-1 px-2 py-1 bg-white border border-amber-300 rounded text-xs font-medium text-amber-800">
            <?= $filter['label'] ?>: <?= htmlspecialchars($filter['value']) ?>
        </span>
        <?php endforeach; ?>
        <a href="<?= BASE_PATH ?>/admin/users.php" class="text-xs text-amber-700 hover:text-amber-900 font-semibold underline ml-auto">Clear All</a>
    </div>
    <?php endif; ?>

    <!-- Enhanced users table with transfer indicators -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                        Users List
                        <span id="loadingIndicator" class="hidden">
                            <svg class="animate-spin h-4 w-4 text-red-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </span>
                    </h2>
                    <p class="text-sm text-gray-500 mt-1" id="usersCountDisplay">Showing <span id="showingCount"><?= count($users) ?></span> of <span id="totalCount"><?= number_format($totalUsers) ?></span> users</p>
                </div>
                <div class="flex items-center gap-3">
                    <!-- Bulk actions for selected users -->
                    <button onclick="toggleBulkActions()" class="px-4 py-2 bg-gray-100 text-gray-700 font-semibold rounded-lg hover:bg-gray-200 transition-colors flex items-center gap-2">
                        <i data-lucide="check-square" class="w-4 h-4"></i> Bulk Actions
                    </button>
                    <a href="<?= BASE_PATH ?>/admin/users/create.php" class="px-4 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                        <i data-lucide="user-plus" class="w-4 h-4"></i> Add User
                    </a>
                </div>
            </div>
        </div>

        <!-- Bulk actions bar (hidden by default) -->
        <div id="bulk-actions-bar" class="hidden bg-blue-50 border-b border-blue-200 px-6 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <span class="text-sm font-semibold text-gray-700">
                        <span id="selected-count">0</span> users selected
                    </span>
                    <div class="flex gap-2">
                        <button onclick="bulkApprove()" class="px-3 py-1 bg-green-600 text-white text-sm font-semibold rounded-lg hover:bg-green-700 transition-colors">
                            Approve Selected
                        </button>
                        <button onclick="bulkExport()" class="px-3 py-1 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 transition-colors">
                            Export Selected
                        </button>
                        <button onclick="bulkEmail()" class="px-3 py-1 bg-purple-600 text-white text-sm font-semibold rounded-lg hover:bg-purple-700 transition-colors">
                            Send Email
                        </button>
                    </div>
                </div>
                <button onclick="clearSelection()" class="text-gray-600 hover:text-gray-800 font-semibold text-sm">
                    Clear Selection
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">
                            <input type="checkbox" id="select-all" class="rounded" onchange="toggleSelectAll(this)">
                        </th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Name</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Email</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Role</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Package</th>
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">Status</th>
                        <!-- NEW COLUMN: Transfer Request Indicator -->
                        <th class="px-6 py-4 text-left font-semibold text-gray-700">
                            <i data-lucide="arrow-right-left" class="w-4 h-4 inline mr-1"></i>
                            Transfer
                        </th>
                        <th class="px-6 py-4 text-right font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody id="usersTableBody">
                    <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="8" class="p-0">
                            <?php
                            $hasFilters = !empty($_GET['search']) || !empty($_GET['role']) || 
                                         !empty($_GET['status']) || !empty($_GET['approval']) || 
                                         !empty($_GET['transfer_status']);
                            echo EnterpriseEmptyState::noUsers($hasFilters);
                            ?>
                        </td>
                    </tr>
                    <?php else: foreach ($users as $user): ?>
                    <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4">
                            <input type="checkbox" class="user-checkbox rounded" value="<?= $user['id'] ?>" onchange="updateBulkActionsBar()">
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($user['name']) ?></div>
                            <div class="text-xs text-gray-500">ID: <?= $user['id'] ?></div>
                        </td>
                        <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($user['email']) ?></td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                <?= ucfirst(str_replace('_', ' ', $user['role'])) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">
                                <?= ucfirst($user['selected_package']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $user['status'] === 'active' ? 'bg-green-100 text-green-800' : ($user['status'] === 'banned' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') ?>">
                                <?= ucfirst($user['status']) ?>
                            </span>
                        </td>
                        <!-- NEW: Transfer request status indicator with count -->
                        <td class="px-6 py-4">
                            <?php if ($user['active_transfers_count'] > 0): ?>
                            <div class="flex items-center gap-2">
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-orange-100 text-orange-800 flex items-center gap-1">
                                    <i data-lucide="file-check" class="w-3 h-3"></i>
                                    <?= $user['active_transfers_count'] ?> Active
                                </span>
                            </div>
                            <?php else: ?>
                            <span class="text-xs text-gray-400 flex items-center gap-1">
                                <i data-lucide="file-x" class="w-3 h-3"></i>
                                None
                            </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <!-- Quick Action Buttons -->
                                <a href="<?= BASE_PATH ?>/admin/user-detail.php?id=<?= $user['id'] ?>" 
                                   title="View Details"
                                   class="p-2 text-gray-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </a>
                                <a href="<?= BASE_PATH ?>/admin/users/edit.php?id=<?= $user['id'] ?>" 
                                   title="Edit User"
                                   class="p-2 text-gray-500 hover:text-amber-600 hover:bg-amber-50 rounded-lg transition-colors">
                                    <i data-lucide="pencil" class="w-4 h-4"></i>
                                </a>
                                <a href="<?= BASE_PATH ?>/admin/user-detail.php?id=<?= $user['id'] ?>" 
                                   target="_blank"
                                   title="Open in New Tab"
                                   class="p-2 text-gray-500 hover:text-green-600 hover:bg-green-50 rounded-lg transition-colors">
                                    <i data-lucide="external-link" class="w-4 h-4"></i>
                                </a>
                                
                                <!-- More Actions Dropdown -->
                                <div class="relative">
                                    <button onclick="openUserMenu(<?= $user['id'] ?>)" class="p-2 text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors">
                                        <i data-lucide="more-vertical" class="w-4 h-4"></i>
                                    </button>
                                    <div id="menu-<?= $user['id'] ?>" class="hidden absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-xl border border-gray-200 z-50 overflow-hidden">
                                        <div class="px-4 py-2 bg-gray-50 border-b border-gray-200">
                                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</p>
                                        </div>
                                        <a href="<?= BASE_PATH ?>/admin/user-detail.php?id=<?= $user['id'] ?>" class="flex items-center gap-3 px-4 py-3 hover:bg-gray-50 text-gray-700 font-medium border-b border-gray-100">
                                            <i data-lucide="eye" class="w-4 h-4 text-gray-400"></i>
                                            View Details
                                        </a>
                                        <a href="<?= BASE_PATH ?>/admin/user-detail.php?id=<?= $user['id'] ?>" target="_blank" class="flex items-center gap-3 px-4 py-3 hover:bg-blue-50 text-blue-700 font-medium border-b border-gray-100">
                                            <i data-lucide="external-link" class="w-4 h-4"></i>
                                            View in New Tab
                                        </a>
                                        <a href="<?= BASE_PATH ?>/admin/users/edit.php?id=<?= $user['id'] ?>" class="flex items-center gap-3 px-4 py-3 hover:bg-gray-50 text-gray-700 font-medium border-b border-gray-100">
                                            <i data-lucide="pencil" class="w-4 h-4 text-gray-400"></i>
                                            Edit User
                                        </a>
                                        <a href="<?= BASE_PATH ?>/admin/users/edit.php?id=<?= $user['id'] ?>" target="_blank" class="flex items-center gap-3 px-4 py-3 hover:bg-amber-50 text-amber-700 font-medium border-b border-gray-100">
                                            <i data-lucide="external-link" class="w-4 h-4"></i>
                                            Edit in New Tab
                                        </a>
                                        <?php if ($user['approval_status'] === 'pending'): ?>
                                        <div class="px-4 py-2 bg-gray-50 border-b border-gray-200 border-t">
                                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Approval</p>
                                        </div>
                                        <button onclick="approveUser(<?= $user['id'] ?>)" class="w-full flex items-center gap-3 px-4 py-3 hover:bg-green-50 text-green-700 font-medium border-b border-gray-100">
                                            <i data-lucide="check-circle" class="w-4 h-4"></i>
                                            Approve User
                                        </button>
                                        <button onclick="rejectUser(<?= $user['id'] ?>)" class="w-full flex items-center gap-3 px-4 py-3 hover:bg-red-50 text-red-700 font-medium">
                                            <i data-lucide="x-circle" class="w-4 h-4"></i>
                                            Reject User
                                        </button>
                                        <?php else: ?>
                                        <div class="px-4 py-2 bg-gray-50 border-b border-gray-200 border-t">
                                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Account</p>
                                        </div>
                                        <?php if ($user['status'] === 'banned'): ?>
                                        <button onclick="unbanUser(<?= $user['id'] ?>)" class="w-full flex items-center gap-3 px-4 py-3 hover:bg-green-50 text-green-700 font-medium">
                                            <i data-lucide="unlock" class="w-4 h-4"></i>
                                            Unban User
                                        </button>
                                        <?php else: ?>
                                        <button onclick="banUser(<?= $user['id'] ?>)" class="w-full flex items-center gap-3 px-4 py-3 hover:bg-red-50 text-red-700 font-medium">
                                            <i data-lucide="ban" class="w-4 h-4"></i>
                                            Ban User
                                        </button>
                                        <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-between">
            <div class="text-sm text-gray-600">
                Page <?= $page ?> of <?= $totalPages ?>
            </div>
            <div class="flex gap-2">
                <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&role=<?= $roleFilter ?>&status=<?= $statusFilter ?>&approval=<?= $approvalFilter ?>&transfer_status=<?= $transferFilter ?>&phase=<?= urlencode($phaseFilter) ?>&subject=<?= urlencode($subjectFilter) ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">Previous</a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= min($totalPages, 5); $i++): ?>
                <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&role=<?= $roleFilter ?>&status=<?= $statusFilter ?>&approval=<?= $approvalFilter ?>&transfer_status=<?= $transferFilter ?>&phase=<?= urlencode($phaseFilter) ?>&subject=<?= urlencode($subjectFilter) ?>" 
                   class="px-4 py-2 rounded-lg transition-colors <?= $page === $i ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
                    <?= $i ?>
                </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&role=<?= $roleFilter ?>&status=<?= $statusFilter ?>&approval=<?= $approvalFilter ?>&transfer_status=<?= $transferFilter ?>&phase=<?= urlencode($phaseFilter) ?>&subject=<?= urlencode($subjectFilter) ?>" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">Next</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// ============================================
// ERROR TRACKING SYSTEM
// ============================================

const jsErrors = [];
const ajaxErrors = [];

// Global JavaScript error handler
window.onerror = function(message, source, lineno, colno, error) {
    const errorObj = {
        type: 'JS Error',
        message: message,
        source: source ? source.split('/').pop() : 'unknown',
        line: lineno,
        column: colno,
        stack: error ? error.stack : null,
        timestamp: new Date().toISOString()
    };
    jsErrors.push(errorObj);
    displayJsError(errorObj);
    return false;
};

// Promise rejection handler
window.onunhandledrejection = function(event) {
    const errorObj = {
        type: 'Promise Rejection',
        message: event.reason ? (event.reason.message || String(event.reason)) : 'Unknown promise rejection',
        stack: event.reason ? event.reason.stack : null,
        timestamp: new Date().toISOString()
    };
    jsErrors.push(errorObj);
    displayJsError(errorObj);
};

// Function to track AJAX/filter errors
function trackAjaxError(error, context = {}) {
    const errorObj = {
        type: 'AJAX Error',
        message: error.message || String(error),
        status: context.status || null,
        url: context.url || null,
        response: context.response || null,
        filters: context.filters || null,
        timestamp: new Date().toISOString()
    };
    ajaxErrors.push(errorObj);
    displayAjaxError(errorObj);
}

// Display JS error in panel
function displayJsError(error) {
    const panel = document.getElementById('jsErrorPanel');
    const list = document.getElementById('jsErrorList');
    const count = document.getElementById('jsErrorCount');
    
    if (!panel || !list) return;
    
    panel.classList.remove('hidden');
    count.textContent = `(${jsErrors.length})`;
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'bg-white rounded-lg p-3 border border-purple-100';
    errorDiv.innerHTML = `
        <div class="flex items-start justify-between gap-2">
            <div class="flex-1 min-w-0">
                <p class="text-xs font-semibold text-purple-800">${error.type}</p>
                <p class="text-xs font-mono text-purple-700 break-all mt-1">${escapeHtml(error.message)}</p>
                ${error.source ? `<p class="text-xs text-purple-500 mt-1"><span class="font-semibold">Source:</span> ${escapeHtml(error.source)} ${error.line ? `Line: ${error.line}` : ''}</p>` : ''}
                ${error.stack ? `<details class="mt-2"><summary class="text-xs text-purple-600 cursor-pointer">Stack Trace</summary><pre class="text-xs text-purple-600 mt-1 p-2 bg-purple-50 rounded overflow-x-auto whitespace-pre-wrap">${escapeHtml(error.stack)}</pre></details>` : ''}
                <p class="text-xs text-purple-400 mt-1">${error.timestamp}</p>
            </div>
            <button type="button" onclick="copyToClipboard('${escapeHtml(JSON.stringify(error))}')" class="px-2 py-1 text-xs bg-purple-100 text-purple-700 rounded hover:bg-purple-200 transition-colors flex-shrink-0">Copy</button>
        </div>
    `;
    list.appendChild(errorDiv);
}

// Display AJAX error in panel
function displayAjaxError(error) {
    const panel = document.getElementById('ajaxErrorPanel');
    const list = document.getElementById('ajaxErrorList');
    const count = document.getElementById('ajaxErrorCount');
    
    if (!panel || !list) return;
    
    panel.classList.remove('hidden');
    count.textContent = `(${ajaxErrors.length})`;
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'bg-white rounded-lg p-3 border border-blue-100';
    errorDiv.innerHTML = `
        <div class="flex-1 min-w-0">
            <p class="text-xs font-semibold text-blue-800">${error.type} ${error.status ? `(HTTP ${error.status})` : ''}</p>
            <p class="text-xs font-mono text-blue-700 break-all mt-1">${escapeHtml(error.message)}</p>
            ${error.url ? `<p class="text-xs text-blue-500 mt-1"><span class="font-semibold">URL:</span> ${escapeHtml(error.url)}</p>` : ''}
            ${error.response ? `<details class="mt-2"><summary class="text-xs text-blue-600 cursor-pointer">Response Data</summary><pre class="text-xs text-blue-600 mt-1 p-2 bg-blue-50 rounded overflow-x-auto whitespace-pre-wrap">${escapeHtml(typeof error.response === 'string' ? error.response : JSON.stringify(error.response, null, 2))}</pre></details>` : ''}
            ${error.filters ? `<details class="mt-2"><summary class="text-xs text-blue-600 cursor-pointer">Filter Values</summary><pre class="text-xs text-blue-600 mt-1 p-2 bg-blue-50 rounded overflow-x-auto whitespace-pre-wrap">${escapeHtml(JSON.stringify(error.filters, null, 2))}</pre></details>` : ''}
            <p class="text-xs text-blue-400 mt-1">${error.timestamp}</p>
        </div>
    `;
    list.appendChild(errorDiv);
}

// Helper functions
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = String(text);
    return div.innerHTML;
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showToast('Error details copied to clipboard', 'success');
    }).catch(() => {
        showToast('Failed to copy to clipboard', 'error');
    });
}

function copyErrorToClipboard(btn) {
    const errorData = btn.getAttribute('data-error');
    navigator.clipboard.writeText(errorData).then(() => {
        showToast('Error details copied to clipboard', 'success');
    }).catch(() => {
        showToast('Failed to copy to clipboard', 'error');
    });
}

function clearJsErrors() {
    jsErrors.length = 0;
    const panel = document.getElementById('jsErrorPanel');
    const list = document.getElementById('jsErrorList');
    const count = document.getElementById('jsErrorCount');
    if (list) list.innerHTML = '';
    if (count) count.textContent = '(0)';
    if (panel) panel.classList.add('hidden');
}

function clearAjaxErrors() {
    ajaxErrors.length = 0;
    const panel = document.getElementById('ajaxErrorPanel');
    const list = document.getElementById('ajaxErrorList');
    const count = document.getElementById('ajaxErrorCount');
    if (list) list.innerHTML = '';
    if (count) count.textContent = '(0)';
    if (panel) panel.classList.add('hidden');
}

// ============================================
// END ERROR TRACKING SYSTEM
// ============================================

let currentOpenMenu = null;

function openUserMenu(userId) {
    const menu = document.getElementById(`menu-${userId}`);
    
    // Close previously opened menu
    if (currentOpenMenu && currentOpenMenu !== menu) {
        currentOpenMenu.classList.add('hidden');
    }
    
    menu.classList.toggle('hidden');
    currentOpenMenu = menu.classList.contains('hidden') ? null : menu;
}

// Close menu when clicking outside
document.addEventListener('click', (e) => {
    if (!e.target.closest('[onclick^="openUserMenu"]') && currentOpenMenu) {
        currentOpenMenu.classList.add('hidden');
        currentOpenMenu = null;
    }
});

function toggleSelectAll(checkbox) {
    const checkboxes = document.querySelectorAll('.user-checkbox');
    checkboxes.forEach(cb => {
        cb.checked = checkbox.checked;
    });
    updateBulkActionsBar();
}

function updateBulkActionsBar() {
    const checkboxes = document.querySelectorAll('.user-checkbox:checked');
    const count = checkboxes.length;
    const bar = document.getElementById('bulk-actions-bar');
    const countDisplay = document.getElementById('selected-count');
    
    if (count > 0) {
        bar.classList.remove('hidden');
        countDisplay.textContent = count;
    } else {
        bar.classList.add('hidden');
    }
}

function toggleBulkActions() {
    const bar = document.getElementById('bulk-actions-bar');
    bar.classList.toggle('hidden');
}

function clearSelection() {
    document.querySelectorAll('.user-checkbox').forEach(cb => cb.checked = false);
    document.getElementById('select-all').checked = false;
    updateBulkActionsBar();
}

function getSelectedUserIds() {
    return Array.from(document.querySelectorAll('.user-checkbox:checked')).map(cb => cb.value);
}

function bulkApprove() {
    const userIds = getSelectedUserIds();
    if (userIds.length === 0) return;
    
    if (confirm(`Approve ${userIds.length} selected user(s)?`)) {
        fetch(`<?= BASE_PATH ?>/api/admin/users/bulk-approve.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_ids: userIds })
        })
        .then(r => r.json())
        .then(d => {
            showToast(d.message, d.success ? 'success' : 'error');
            if (d.success) setTimeout(() => location.reload(), 1500);
        })
        .catch(e => showToast('Error performing bulk action', 'error'));
    }
}

function bulkExport() {
    const userIds = getSelectedUserIds();
    if (userIds.length === 0) return;
    
    window.location.href = `<?= BASE_PATH ?>/api/admin/users/export.php?ids=${userIds.join(',')}`;
}

function bulkEmail() {
    const userIds = getSelectedUserIds();
    if (userIds.length === 0) return;
    
    window.location.href = `<?= BASE_PATH ?>/admin/email-campaigns/create.php?user_ids=${userIds.join(',')}`;
}

function approveUser(userId) {
    if (confirm('Approve this user?')) {
        fetch(`<?= BASE_PATH ?>/api/admin/users/approve.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_id: userId })
        })
        .then(r => r.json())
        .then(d => {
            showToast(d.message, d.success ? 'success' : 'error');
            if (d.success) setTimeout(() => location.reload(), 1500);
        })
        .catch(e => showError('Error approving user'));
    }
}

function rejectUser(userId) {
    const reason = prompt('Reason for rejection:');
    if (reason !== null) {
        fetch(`<?= BASE_PATH ?>/api/admin/users/reject.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_id: userId, reason })
        })
        .then(r => r.json())
        .then(d => {
            showToast(d.message, d.success ? 'success' : 'error');
            if (d.success) setTimeout(() => location.reload(), 1500);
        })
        .catch(e => showError('Error rejecting user'));
    }
}

function banUser(userId) {
    if (confirm('Ban this user? They will not be able to login.')) {
        fetch(`<?= BASE_PATH ?>/api/admin/users/ban.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_id: userId })
        })
        .then(r => r.json())
        .then(d => {
            showToast(d.message, d.success ? 'success' : 'error');
            if (d.success) setTimeout(() => location.reload(), 1500);
        })
        .catch(e => showError('Error banning user'));
    }
}

function unbanUser(userId) {
    if (confirm('Unban this user?')) {
        fetch(`<?= BASE_PATH ?>/api/admin/users/unban.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_id: userId })
        })
        .then(r => r.json())
        .then(d => {
            showToast(d.message, d.success ? 'success' : 'error');
            if (d.success) setTimeout(() => location.reload(), 1500);
        })
        .catch(e => showError('Error unbanning user'));
    }
}

function showToast(message, type = 'info') {
    // Remove existing toasts
    const existingToast = document.getElementById('filterToast');
    if (existingToast) existingToast.remove();
    
    // Create toast element
    const toast = document.createElement('div');
    toast.id = 'filterToast';
    toast.className = `fixed top-4 right-4 z-50 px-6 py-4 rounded-lg shadow-lg transform transition-all duration-300 translate-x-full flex items-center gap-3 max-w-md`;
    
    // Set colors based on type
    if (type === 'success') {
        toast.classList.add('bg-green-600', 'text-white');
    } else if (type === 'error') {
        toast.classList.add('bg-red-600', 'text-white');
    } else {
        toast.classList.add('bg-gray-800', 'text-white');
    }
    
    // Icon based on type
    const iconName = type === 'success' ? 'check-circle' : type === 'error' ? 'alert-circle' : 'info';
    
    toast.innerHTML = `
        <i data-lucide="${iconName}" class="w-5 h-5 flex-shrink-0"></i>
        <span class="text-sm font-medium">${message}</span>
        <button onclick="this.parentElement.remove()" class="ml-2 p-1 hover:bg-white/20 rounded">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
    `;
    
    document.body.appendChild(toast);
    lucide.createIcons();
    
    // Animate in
    requestAnimationFrame(() => {
        toast.classList.remove('translate-x-full');
    });
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (toast.parentElement) {
            toast.classList.add('translate-x-full');
            setTimeout(() => toast.remove(), 300);
        }
    }, 5000);
}

function showError(message) {
    showToast(message, 'error');
}

// ============================================
// ENTERPRISE FILTER FUNCTIONS
// ============================================

// Toggle enterprise advanced filters panel
let enterpriseFiltersVisible = false;
function toggleEnterpriseFilters() {
    enterpriseFiltersVisible = !enterpriseFiltersVisible;
    const panel = document.getElementById('advancedFiltersPanel');
    const toggleText = document.getElementById('toggleEnterpriseText');
    
    if (enterpriseFiltersVisible) {
        panel.classList.remove('hidden');
        toggleText.textContent = 'Hide Advanced';
    } else {
        panel.classList.add('hidden');
        toggleText.textContent = 'Show Advanced';
    }
}

// Toggle multi-phase selection panel
function toggleMultiPhasePanel() {
    document.getElementById('multiPhasePanel').classList.toggle('hidden');
}

// Toggle multi-grade selection panel
function toggleMultiGradePanel() {
    document.getElementById('multiGradePanel').classList.toggle('hidden');
}

// Toggle multi-subject selection panel
function toggleMultiSubjectPanel() {
    document.getElementById('multiSubjectPanel').classList.toggle('hidden');
}

// Toggle multi-region selection panel
function toggleMultiRegionPanel() {
    const panel = document.getElementById('multiRegionPanel');
    if (panel) panel.classList.toggle('hidden');
}

// Region selection helpers
function selectAllRegions() {
    document.querySelectorAll('.region-checkbox').forEach(cb => cb.checked = true);
    updateRegionCount();
    // Direct search call instead of debounced for "select all" actions
    if (isRealtimeEnabled) {
        currentPage = 1;
        performRealtimeSearch();
    }
}
function clearAllRegions() {
    document.querySelectorAll('.region-checkbox').forEach(cb => cb.checked = false);
    updateRegionCount();
    if (isRealtimeEnabled) {
        currentPage = 1;
        performRealtimeSearch();
    }
}
function updateRegionCount() {
    const count = document.querySelectorAll('.region-checkbox:checked').length;
    const el = document.getElementById('selectedRegionCount');
    if (el) el.textContent = count;
}

// Phase selection helpers
function selectAllPhases() {
    document.querySelectorAll('.phase-checkbox').forEach(cb => cb.checked = true);
    updatePhaseCount();
    if (isRealtimeEnabled) {
        currentPage = 1;
        performRealtimeSearch();
    }
}
function clearAllPhases() {
    document.querySelectorAll('.phase-checkbox').forEach(cb => cb.checked = false);
    updatePhaseCount();
    if (isRealtimeEnabled) {
        currentPage = 1;
        performRealtimeSearch();
    }
}
function updatePhaseCount() {
    const count = document.querySelectorAll('.phase-checkbox:checked').length;
    const el = document.getElementById('selectedPhaseCount');
    if (el) el.textContent = count;
}

// Grade selection helpers
function selectAllGrades() {
    document.querySelectorAll('.grade-checkbox').forEach(cb => cb.checked = true);
    updateGradeCount();
    if (isRealtimeEnabled) {
        currentPage = 1;
        performRealtimeSearch();
    }
}
function clearAllGrades() {
    document.querySelectorAll('.grade-checkbox').forEach(cb => cb.checked = false);
    updateGradeCount();
    if (isRealtimeEnabled) {
        currentPage = 1;
        performRealtimeSearch();
    }
}
function updateGradeCount() {
    const count = document.querySelectorAll('.grade-checkbox:checked').length;
    const el = document.getElementById('selectedGradeCount');
    if (el) el.textContent = count;
}

// Subject selection helpers
function selectAllSubjects() {
    document.querySelectorAll('.subject-checkbox').forEach(cb => cb.checked = true);
    updateSelectedCount();
    if (isRealtimeEnabled) {
        currentPage = 1;
        performRealtimeSearch();
    }
}
function clearAllSubjects() {
    document.querySelectorAll('.subject-checkbox').forEach(cb => cb.checked = false);
    updateSelectedCount();
    if (isRealtimeEnabled) {
        currentPage = 1;
        performRealtimeSearch();
    }
}

// Update selected subject count
function updateSelectedCount() {
    const count = document.querySelectorAll('.subject-checkbox:checked').length;
    const el = document.getElementById('selectedSubjectCount');
    if (el) el.textContent = count;
}

// Phase-to-Grade mapping
const phaseGrades = {
    'Junior Primary': ['Grade R', 'Grade 1', 'Grade 2', 'Grade 3'],
    'Upper Primary': ['Grade 4', 'Grade 5', 'Grade 6', 'Grade 7'],
    'Junior Secondary': ['Grade 8', 'Grade 9', 'Grade 10'],
    'Senior Secondary': ['Grade 11', 'Grade 12']
};

// Update grade dropdown based on selected phase
function updateGradesForPhase(phase) {
    const gradeSelect = document.getElementById('gradeFilter');
    if (!gradeSelect) return;
    
    // Store current value
    const currentValue = gradeSelect.value;
    
    // Reset options
    gradeSelect.innerHTML = '<option value="">All Grades</option>';
    
    if (phase && phaseGrades[phase]) {
        // Add grades for selected phase
        phaseGrades[phase].forEach(grade => {
            const option = document.createElement('option');
            option.value = grade;
            option.textContent = grade;
            if (grade === currentValue) option.selected = true;
            gradeSelect.appendChild(option);
        });
    } else {
        // Add all grades
        const allGrades = ['Grade R', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6', 'Grade 7', 'Grade 8', 'Grade 9', 'Grade 10', 'Grade 11', 'Grade 12'];
        allGrades.forEach(grade => {
            const option = document.createElement('option');
            option.value = grade;
            option.textContent = grade;
            if (grade === currentValue) option.selected = true;
            gradeSelect.appendChild(option);
        });
    }
    
    // Also highlight matching grades in multi-select
    document.querySelectorAll('.grade-checkbox').forEach(cb => {
        const label = cb.closest('label');
        if (phase && phaseGrades[phase]) {
            if (phaseGrades[phase].includes(cb.value)) {
                label.classList.add('border-blue-400', 'bg-blue-100');
            } else {
                label.classList.remove('border-blue-400', 'bg-blue-100');
            }
        } else {
            label.classList.remove('border-blue-400', 'bg-blue-100');
        }
    });
}

// Dynamic subject loading based on phase selection
async function loadSubjectsForPhase(phase) {
    const subjectSelect = document.getElementById('subjectDropdown');
    
    if (!phase || !subjectSelect) {
        return;
    }
    
    try {
        const response = await fetch(`<?= BASE_PATH ?>/api/admin/subjects/get-by-phase.php?phase=${encodeURIComponent(phase)}`);
        const data = await response.json();
        
        if (data.success && data.subjects) {
            // Update single select dropdown
            subjectSelect.innerHTML = '<option value="">All Subjects for ' + phase + '</option>';
            data.subjects.forEach(subject => {
                const selected = '<?= htmlspecialchars($subjectFilter) ?>' === subject.subject_name ? 'selected' : '';
                const option = document.createElement('option');
                option.value = subject.subject_name;
                option.textContent = subject.subject_name;
                if (selected) option.selected = true;
                subjectSelect.appendChild(option);
            });
            
            // Update checkboxes - highlight matching subjects
            document.querySelectorAll('.subject-checkbox').forEach(cb => {
                const label = cb.closest('label');
                const subjectName = cb.value;
                const matches = data.subjects.some(s => s.subject_name === subjectName);
                if (matches) {
                    label.classList.add('border-red-400', 'bg-red-50');
                } else {
                    label.classList.remove('border-red-400', 'bg-red-50');
                }
            });
        }
    } catch (error) {
        console.error('Failed to load subjects:', error);
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Initialize real-time filtering FIRST (this sets up event delegation)
    initializeRealtimeFiltering();
    
    // Initialize all multi-select counts
    updateSelectedCount();
    updatePhaseCount();
    updateGradeCount();
    updateRegionCount();
    
    // Check if any advanced filters are active - if so, show the panel
    const hasAdvancedFilters = '<?= (!empty($phaseFilter) || !empty($gradeFilter) || !empty($subjectFilter) || !empty($schoolFilter) || !empty($dateFrom) || !empty($dateTo) || !empty($phaseFilters) || !empty($gradeFilters) || !empty($subjectFilters) || !empty($regionFilter) || !empty($regionFilters)) ? '1' : '' ?>';
    if (hasAdvancedFilters) {
        toggleEnterpriseFilters();
    }
    
    // Show multi-select panels if they have selections
    if (document.querySelectorAll('.phase-checkbox:checked').length > 0) {
        const phasePanel = document.getElementById('multiPhasePanel');
        if (phasePanel) phasePanel.classList.remove('hidden');
    }
    if (document.querySelectorAll('.grade-checkbox:checked').length > 0) {
        const gradePanel = document.getElementById('multiGradePanel');
        if (gradePanel) gradePanel.classList.remove('hidden');
    }
    if (document.querySelectorAll('.subject-checkbox:checked').length > 0) {
        const subjectPanel = document.getElementById('multiSubjectPanel');
        if (subjectPanel) subjectPanel.classList.remove('hidden');
    }
    if (document.querySelectorAll('.region-checkbox:checked').length > 0) {
        const regionPanel = document.getElementById('multiRegionPanel');
        if (regionPanel) regionPanel.classList.remove('hidden');
    }
    
    // Load subjects if phase is selected
    const phase = '<?= htmlspecialchars($phaseFilter) ?>';
    if (phase) {
        updateGradesForPhase(phase);
        loadSubjectsForPhase(phase);
    }
    
    // Show advanced panel if subjects were selected
    const hasSelectedSubjects = document.querySelectorAll('.subject-checkbox:checked').length > 0;
    if (hasSelectedSubjects && typeof toggleAdvancedFilters === 'function') {
        toggleAdvancedFilters();
    }
});

// ============================================
// REAL-TIME AJAX FILTERING SYSTEM (FIXED)
// ============================================

let searchDebounceTimer = null;
let isRealtimeEnabled = true;
let currentPage = <?= $page ?>;
const DEBOUNCE_DELAY = 300; // milliseconds
let isInitialized = false; // Prevent duplicate initialization
let isSearching = false; // Prevent concurrent searches

/**
 * Initialize real-time filtering event listeners
 * FIXED: Properly prevents form submission and handles all filter changes
 */
function initializeRealtimeFiltering() {
    // Prevent duplicate initialization
    if (isInitialized) return;
    isInitialized = true;
    
    const filterForm = document.getElementById('filterForm');
    const realtimeToggle = document.getElementById('realtimeToggle');
    const searchInput = document.getElementById('searchInput');
    const applyFiltersBtn = document.getElementById('applyFiltersBtn');
    
    // CRITICAL FIX: Always prevent default form submission and use AJAX
    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            if (isRealtimeEnabled) {
                currentPage = 1;
                performRealtimeSearch();
            } else {
                // Manual mode: still use AJAX to prevent blank page
                currentPage = 1;
                performRealtimeSearch();
            }
            return false;
        });
    }
    
    // Toggle real-time mode
    if (realtimeToggle) {
        realtimeToggle.addEventListener('change', function(e) {
            e.stopPropagation(); // Prevent event from bubbling to form change handler
            isRealtimeEnabled = this.checked;
            if (applyFiltersBtn) {
                applyFiltersBtn.style.display = isRealtimeEnabled ? 'none' : 'flex';
            }
            // Perform immediate search when toggling to real-time mode
            if (isRealtimeEnabled) {
                performRealtimeSearch();
            }
        });
        // Initially hide apply button if real-time is enabled
        if (isRealtimeEnabled && applyFiltersBtn) {
            applyFiltersBtn.style.display = 'none';
        }
    }
    
    // Get all filter elements
    const roleFilter = document.getElementById('roleFilter');
    const statusFilterEl = document.getElementById('statusFilter');
    const approvalFilterEl = document.getElementById('approvalFilter');
    const transferFilterEl = document.getElementById('transferFilter');
    const phaseFilterEl = document.getElementById('phaseFilter');
    const gradeFilterEl = document.getElementById('gradeFilter');
    const subjectDropdownEl = document.getElementById('subjectDropdown');
    const schoolFilterEl = document.getElementById('schoolFilter');
    const dateFromEl = document.getElementById('dateFromFilter');
    const dateToEl = document.getElementById('dateToFilter');
    const regionFilterEl = document.getElementById('regionFilter');
    
    // Search input with debounce
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            if (!isRealtimeEnabled) return;
            clearTimeout(searchDebounceTimer);
            searchDebounceTimer = setTimeout(() => {
                currentPage = 1;
                performRealtimeSearch();
            }, DEBOUNCE_DELAY);
        });
        
        // Also handle Enter key press
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                currentPage = 1;
                performRealtimeSearch();
            }
        });
    }
    
    // Dropdown filters - immediate search on change
    const dropdownFilters = [roleFilter, statusFilterEl, approvalFilterEl, transferFilterEl, phaseFilterEl, gradeFilterEl, subjectDropdownEl, regionFilterEl];
    dropdownFilters.forEach(el => {
        if (el) {
            el.addEventListener('change', function(e) {
                e.stopPropagation(); // Prevent bubbling
                if (!isRealtimeEnabled) return;
                currentPage = 1;
                performRealtimeSearch();
            });
        }
    });
    
    // Text input filters with debounce
    if (schoolFilterEl) {
        schoolFilterEl.addEventListener('input', function() {
            if (!isRealtimeEnabled) return;
            clearTimeout(searchDebounceTimer);
            searchDebounceTimer = setTimeout(() => {
                currentPage = 1;
                performRealtimeSearch();
            }, DEBOUNCE_DELAY);
        });
    }
    
    // Date filters - immediate on change
    [dateFromEl, dateToEl].forEach(el => {
        if (el) {
            el.addEventListener('change', function(e) {
                e.stopPropagation(); // Prevent bubbling
                if (!isRealtimeEnabled) return;
                currentPage = 1;
                performRealtimeSearch();
            });
        }
    });
    
    // Bind multi-select checkbox listeners using event delegation for better performance
    bindMultiSelectCheckboxListeners();
    
}

/**
 * Debounce timer for checkbox changes (prevents rapid-fire API calls)
 */
let checkboxDebounceTimer = null;
const CHECKBOX_DEBOUNCE_DELAY = 150; // Shorter delay for checkboxes

/**
 * Debounced search trigger for checkbox changes
 */
function triggerDebouncedSearch() {
    if (!isRealtimeEnabled) return;
    
    clearTimeout(checkboxDebounceTimer);
    checkboxDebounceTimer = setTimeout(() => {
        currentPage = 1;
        performRealtimeSearch();
    }, CHECKBOX_DEBOUNCE_DELAY);
}

/**
 * Bind event listeners to multi-select checkboxes
 * FIXED: Uses specific selectors to avoid conflicts with realtimeToggle
 */
function bindMultiSelectCheckboxListeners() {
    // FIXED: Directly attach listeners to specific checkbox groups instead of form-level delegation
    // This prevents conflicts with the realtimeToggle checkbox
    
    // Phase checkboxes
    document.querySelectorAll('.phase-checkbox').forEach(cb => {
        cb.addEventListener('change', function(e) {
            e.stopPropagation();
            updatePhaseCount();
            triggerDebouncedSearch();
        });
    });
    
    // Grade checkboxes
    document.querySelectorAll('.grade-checkbox').forEach(cb => {
        cb.addEventListener('change', function(e) {
            e.stopPropagation();
            updateGradeCount();
            triggerDebouncedSearch();
        });
    });
    
    // Subject checkboxes
    document.querySelectorAll('.subject-checkbox').forEach(cb => {
        cb.addEventListener('change', function(e) {
            e.stopPropagation();
            updateSelectedCount();
            triggerDebouncedSearch();
        });
    });
    
    // Region checkboxes
    document.querySelectorAll('.region-checkbox').forEach(cb => {
        cb.addEventListener('change', function(e) {
            e.stopPropagation();
            updateRegionCount();
            triggerDebouncedSearch();
        });
    });
    
}

/**
 * Collect all filter values from the form
 */
function collectFilterValues() {
    const filters = {
        search: document.getElementById('searchInput')?.value || '',
        role: document.getElementById('roleFilter')?.value || '',
        status: document.getElementById('statusFilter')?.value || '',
        approval: document.getElementById('approvalFilter')?.value || '',
        transfer_status: document.getElementById('transferFilter')?.value || '',
        phase: document.getElementById('phaseFilter')?.value || '',
        grade: document.getElementById('gradeFilter')?.value || '',
        subject: document.getElementById('subjectDropdown')?.value || '',
        school: document.getElementById('schoolFilter')?.value || '',
        region: document.getElementById('regionFilter')?.value || '',
        date_from: document.getElementById('dateFromFilter')?.value || '',
        date_to: document.getElementById('dateToFilter')?.value || '',
        page: currentPage,
        limit: 25
    };
    
    // Collect multi-select values
    filters.phases = Array.from(document.querySelectorAll('.phase-checkbox:checked')).map(cb => cb.value);
    filters.grades = Array.from(document.querySelectorAll('.grade-checkbox:checked')).map(cb => cb.value);
    filters.subjects = Array.from(document.querySelectorAll('.subject-checkbox:checked')).map(cb => cb.value);
    filters.regions = Array.from(document.querySelectorAll('.region-checkbox:checked')).map(cb => cb.value);
    
    return filters;
}

/**
 * Build query string from filter values
 */
function buildQueryString(filters) {
    const params = new URLSearchParams();
    
    Object.entries(filters).forEach(([key, value]) => {
        if (Array.isArray(value)) {
            if (value.length > 0) {
                params.append(key, value.join(','));
            }
        } else if (value !== '' && value !== null && value !== undefined) {
            params.append(key, value);
        }
    });
    
    return params.toString();
}

/**
 * Perform the AJAX search request
 * FIXED: Added concurrency protection and better error handling
 */
async function performRealtimeSearch() {
    // Prevent concurrent searches
    if (isSearching) {
        return;
    }
    
    isSearching = true;
    const loadingIndicator = document.getElementById('loadingIndicator');
    const tableBody = document.getElementById('usersTableBody');
    
    // Show loading indicator
    if (loadingIndicator) {
        loadingIndicator.classList.remove('hidden');
    }
    
    const filters = collectFilterValues();
    const queryString = buildQueryString(filters);
    const apiUrl = `<?= BASE_PATH ?>/api/admin/users/filter.php?${queryString}`;
    
    try {
        const response = await fetch(apiUrl, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        });
        
        // Get raw response text first to check for PHP errors
        const responseText = await response.text();
        
        if (!response.ok) {
            // Track the error with full context
            trackAjaxError(new Error(`HTTP ${response.status}: ${response.statusText}`), {
                status: response.status,
                url: apiUrl,
                response: responseText.substring(0, 2000), // First 2000 chars
                filters: filters
            });
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        // Try to parse as JSON
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (parseError) {
            // JSON parse failed - likely PHP error output
            trackAjaxError(new Error('Invalid JSON response - possible PHP error'), {
                status: response.status,
                url: apiUrl,
                response: responseText.substring(0, 3000), // Show more for debugging
                filters: filters
            });
            throw new Error('Server returned invalid JSON. Check AJAX Error panel for details.');
        }
        
        if (data.success) {
            renderUsersTable(data.data);
            updatePagination(data.pagination);
            updateActiveFiltersDisplay(filters);
            updateUrlWithFilters(filters);
        } else {
            // Track API-level errors
            trackAjaxError(new Error(data.message || 'API returned error'), {
                status: response.status,
                url: apiUrl,
                response: data,
                filters: filters
            });
            
            let errorMessage = data.message || 'Error filtering users';
            if (data.debug && data.debug.suggestion) {
                errorMessage += '. ' + data.debug.suggestion;
            }
            showToast(errorMessage, 'error');
        }
    } catch (error) {
        // Only track if not already tracked above
        if (!error.message.includes('Check AJAX Error panel')) {
            trackAjaxError(error, {
                url: apiUrl,
                filters: filters
            });
        }
        
        let errorMsg = 'Error performing search.';
        if (error.message) {
            errorMsg += ' ' + error.message;
        }
        showToast(errorMsg, 'error');
    } finally {
        isSearching = false;
        // Hide loading indicator
        if (loadingIndicator) {
            loadingIndicator.classList.add('hidden');
        }
    }
}

/**
 * Render the users table with new data
 */
function renderUsersTable(users) {
    const tableBody = document.getElementById('usersTableBody');
    if (!tableBody) return;
    
    if (users.length === 0) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="8" class="px-6 py-12 text-center">
                    <div class="flex flex-col items-center">
                        <i data-lucide="user-x" class="w-12 h-12 text-gray-300 mb-3"></i>
                        <p class="text-gray-500 font-medium">No users found matching your criteria</p>
                        <p class="text-gray-400 text-sm mt-1">Try adjusting your filters or search terms</p>
                    </div>
                </td>
            </tr>
        `;
        lucide.createIcons();
        return;
    }
    
    tableBody.innerHTML = users.map(user => `
        <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
            <td class="px-6 py-4">
                <input type="checkbox" class="user-checkbox rounded" value="${user.id}" onchange="updateBulkActionsBar()">
            </td>
            <td class="px-6 py-4">
                <div class="font-semibold text-gray-900">${escapeHtml(user.name)}</div>
                <div class="text-xs text-gray-500">ID: ${user.id}</div>
            </td>
            <td class="px-6 py-4 text-gray-600">${escapeHtml(user.email)}</td>
            <td class="px-6 py-4">
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                    ${user.role_formatted}
                </span>
            </td>
            <td class="px-6 py-4">
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">
                    ${user.package_formatted}
                </span>
            </td>
            <td class="px-6 py-4">
                <span class="px-3 py-1 rounded-full text-xs font-semibold ${getStatusClass(user.status)}">
                    ${capitalize(user.status)}
                </span>
            </td>
            <td class="px-6 py-4">
                ${user.active_transfers_count > 0 ? `
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-orange-100 text-orange-800 flex items-center gap-1 w-fit">
                        <i data-lucide="file-check" class="w-3 h-3"></i>
                        ${user.active_transfers_count} Active
                    </span>
                ` : `
                    <span class="text-xs text-gray-400 flex items-center gap-1">
                        <i data-lucide="file-x" class="w-3 h-3"></i>
                        None
                    </span>
                `}
            </td>
            <td class="px-6 py-4 text-right">
                <div class="flex items-center justify-end gap-1">
                    <a href="<?= BASE_PATH ?>/admin/user-detail.php?id=${user.id}" 
                       title="View Details"
                       class="p-2 text-gray-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors">
                        <i data-lucide="eye" class="w-4 h-4"></i>
                    </a>
                    <a href="<?= BASE_PATH ?>/admin/users/edit.php?id=${user.id}" 
                       title="Edit User"
                       class="p-2 text-gray-500 hover:text-amber-600 hover:bg-amber-50 rounded-lg transition-colors">
                        <i data-lucide="pencil" class="w-4 h-4"></i>
                    </a>
                    <a href="<?= BASE_PATH ?>/admin/user-detail.php?id=${user.id}" 
                       target="_blank"
                       title="Open in New Tab"
                       class="p-2 text-gray-500 hover:text-green-600 hover:bg-green-50 rounded-lg transition-colors">
                        <i data-lucide="external-link" class="w-4 h-4"></i>
                    </a>
                </div>
            </td>
        </tr>
    `).join('');
    
    // Reinitialize Lucide icons
    lucide.createIcons();
}

/**
 * Update pagination display
 */
function updatePagination(pagination) {
    const showingCount = document.getElementById('showingCount');
    const totalCount = document.getElementById('totalCount');
    
    if (showingCount) showingCount.textContent = pagination.showing || 0;
    if (totalCount) totalCount.textContent = (pagination.total || 0).toLocaleString();
    
    // Update page indicator if exists
    const pageIndicator = document.querySelector('.text-sm.text-gray-600');
    if (pageIndicator && pagination.total_pages) {
        const pageText = `Page ${pagination.page || 1} of ${pagination.total_pages}`;
        if (pageIndicator.textContent.includes('Page')) {
            pageIndicator.textContent = pageText;
        }
    }
}

/**
 * Update URL without reloading page (for bookmarking/sharing)
 */
function updateUrlWithFilters(filters) {
    const queryString = buildQueryString(filters);
    const newUrl = `${window.location.pathname}${queryString ? '?' + queryString : ''}`;
    window.history.replaceState(null, '', newUrl);
}

/**
 * Update active filters display dynamically
 */
function updateActiveFiltersDisplay(filters) {
    // Find or create the active filters container
    let container = document.getElementById('activeFiltersContainer');
    
    // Build active filters array
    const activeFilters = [];
    
    if (filters.search) activeFilters.push({ label: 'Search', value: filters.search });
    if (filters.role) activeFilters.push({ label: 'Role', value: capitalize(filters.role.replace('_', ' ')) });
    if (filters.status) activeFilters.push({ label: 'Status', value: capitalize(filters.status) });
    if (filters.approval) activeFilters.push({ label: 'Approval', value: capitalize(filters.approval) });
    if (filters.transfer_status) activeFilters.push({ label: 'Transfer', value: filters.transfer_status === 'has_active' ? 'Has Active' : 'No Active' });
    if (filters.phase) activeFilters.push({ label: 'Phase', value: filters.phase });
    if (filters.grade) activeFilters.push({ label: 'Grade', value: filters.grade });
    if (filters.subject) activeFilters.push({ label: 'Subject', value: filters.subject });
    if (filters.school) activeFilters.push({ label: 'School', value: filters.school });
    if (filters.region) activeFilters.push({ label: 'Region', value: filters.region });
    if (filters.date_from) activeFilters.push({ label: 'From', value: filters.date_from });
    if (filters.date_to) activeFilters.push({ label: 'To', value: filters.date_to });
    if (filters.phases && filters.phases.length > 0) activeFilters.push({ label: 'Phases', value: `${filters.phases.length} selected` });
    if (filters.grades && filters.grades.length > 0) activeFilters.push({ label: 'Grades', value: `${filters.grades.length} selected` });
    if (filters.subjects && filters.subjects.length > 0) activeFilters.push({ label: 'Subjects', value: `${filters.subjects.length} selected` });
    if (filters.regions && filters.regions.length > 0) activeFilters.push({ label: 'Regions', value: `${filters.regions.length} selected` });
    
    // If no container exists, create one after the filter form
    if (!container) {
        const filterSection = document.querySelector('.bg-white.rounded-xl.shadow-sm');
        if (filterSection) {
            container = document.createElement('div');
            container.id = 'activeFiltersContainer';
            filterSection.parentElement.insertBefore(container, filterSection.nextSibling);
        }
    }
    
    if (container) {
        if (activeFilters.length === 0) {
            container.innerHTML = '';
            container.className = '';
        } else {
            container.className = 'bg-amber-50 border border-amber-200 rounded-lg px-4 py-3 flex items-center gap-3 flex-wrap mt-4';
            container.innerHTML = `
                <span class="text-xs font-semibold text-amber-800 uppercase tracking-wider">Active Filters:</span>
                ${activeFilters.map(f => `
                    <span class="inline-flex items-center gap-1 px-2 py-1 bg-white border border-amber-300 rounded text-xs font-medium text-amber-800">
                        ${escapeHtml(f.label)}: ${escapeHtml(f.value)}
                    </span>
                `).join('')}
                <button type="button" onclick="clearAllFilters()" class="text-xs text-amber-700 hover:text-amber-900 font-semibold underline ml-auto">Clear All</button>
            `;
        }
    }
}

/**
 * Clear all filters and refresh
 */
function clearAllFilters() {
    // Clear all form inputs
    document.getElementById('searchInput').value = '';
    document.getElementById('roleFilter').value = '';
    document.getElementById('statusFilter').value = '';
    document.getElementById('approvalFilter').value = '';
    document.getElementById('transferFilter').value = '';
    
    const phaseFilter = document.getElementById('phaseFilter');
    if (phaseFilter) phaseFilter.value = '';
    
    const gradeFilter = document.getElementById('gradeFilter');
    if (gradeFilter) gradeFilter.value = '';
    
    const subjectDropdown = document.getElementById('subjectDropdown');
    if (subjectDropdown) subjectDropdown.value = '';
    
    const schoolFilter = document.getElementById('schoolFilter');
    if (schoolFilter) schoolFilter.value = '';
    
    const regionFilter = document.getElementById('regionFilter');
    if (regionFilter) regionFilter.value = '';
    
    const dateFromFilter = document.getElementById('dateFromFilter');
    if (dateFromFilter) dateFromFilter.value = '';
    
    const dateToFilter = document.getElementById('dateToFilter');
    if (dateToFilter) dateToFilter.value = '';
    
    // Clear all checkboxes
    document.querySelectorAll('.phase-checkbox, .grade-checkbox, .subject-checkbox, .region-checkbox').forEach(cb => {
        cb.checked = false;
    });
    
    // Update counts
    updateSelectedCount();
    updatePhaseCount();
    updateGradeCount();
    updateRegionCount();
    
    // Reset page and perform search
    currentPage = 1;
    performRealtimeSearch();
}

/**
 * Handle pagination clicks via AJAX
 */
function goToPage(page) {
    currentPage = page;
    performRealtimeSearch();
}

// Helper functions
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function capitalize(str) {
    if (!str) return '';
    return str.charAt(0).toUpperCase() + str.slice(1);
}

function getStatusClass(status) {
    switch(status) {
        case 'active': return 'bg-green-100 text-green-800';
        case 'banned': return 'bg-red-100 text-red-800';
        default: return 'bg-yellow-100 text-yellow-800';
    }
}
</script>

<?php $layout->renderFooter(); ?>
