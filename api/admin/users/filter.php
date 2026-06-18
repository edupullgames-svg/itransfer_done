<?php
/**
 * Admin Users Filter API - Real-time Search Endpoint (Enterprise, schema-adaptive)
 *
 * Supports every enterprise filter parameter coming from admin/users.php:
 *   search, role, status, approval, transfer_status,
 *   region/regions[], phase/phases[], grade/grades[], subject/subjects[],
 *   school, date_from, date_to, page, limit
 *
 * v4.0.0 - FULLY SCHEMA-ADAPTIVE
 *   The Namibian iTransfer database has gone through several migration
 *   generations that produced DIFFERENT physical schemas for the same logical
 *   data (e.g. user_grades.grade_level vs user_grades.grade, user_subjects.subject_id
 *   vs user_subjects.subject_name, user_phase_assignments vs user_phases).
 *   Previous versions hard-coded ONE variant, so on a live DB that used the other
 *   variant every filtered query threw "Unknown column" and returned no results.
 *
 *   This version inspects the ACTUAL tables and columns at runtime and builds
 *   the WHERE clause only from sources that truly exist, prioritising the
 *   canonical `user_phase_assignments` table (phase + grade_level + subject_id)
 *   and falling back to user_grades / user_subjects / profiles JSON / denormalised
 *   users columns. Filtering therefore works regardless of which migration set
 *   the live database happens to have.
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);
$apiErrors = [];
$apiWarnings = [];

set_error_handler(function ($errno, $errstr, $errfile, $errline) use (&$apiErrors, &$apiWarnings) {
    $error = [
        'code' => $errno,
        'message' => $errstr,
        'file' => basename($errfile),
        'line' => $errline,
    ];
    if (in_array($errno, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR])) {
        $apiErrors[] = $error;
    } else {
        $apiWarnings[] = $error;
    }
    return false;
});

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');
header('Access-Control-Allow-Origin: *');

if (!defined('IS_PRODUCTION')) {
    define('IS_PRODUCTION', false);
}

ob_start();

function sendJson($data, $code = 200) {
    global $apiErrors, $apiWarnings;
    while (ob_get_level()) {
        ob_end_clean();
    }
    http_response_code($code);
    if (!empty($apiErrors) || !empty($apiWarnings)) {
        $data['_debug'] = [
            'errors' => $apiErrors,
            'warnings' => $apiWarnings,
        ];
    }
    echo json_encode($data, JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}

/* ------------------------------------------------------------------ *
 *  Schema introspection helpers (with static caching for performance)
 * ------------------------------------------------------------------ */

function tableExists($pdo, $tableName) {
    static $cache = [];
    if (array_key_exists($tableName, $cache)) {
        return $cache[$tableName];
    }
    try {
        $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$tableName]);
        return $cache[$tableName] = ($stmt->rowCount() > 0);
    } catch (Exception $e) {
        return $cache[$tableName] = false;
    }
}

function columnExists($pdo, $tableName, $columnName) {
    static $cache = [];
    $key = $tableName . '.' . $columnName;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    try {
        // Table name cannot be parameterised - it is validated against the
        // information_schema rather than interpolated from user input.
        $stmt = $pdo->prepare(
            "SELECT 1 FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1"
        );
        $stmt->execute([$tableName, $columnName]);
        return $cache[$key] = ($stmt->fetchColumn() !== false);
    } catch (Exception $e) {
        return $cache[$key] = false;
    }
}

try {
    require_once __DIR__ . '/../../../config.php';
    require_once __DIR__ . '/../../../includes/Auth.php';

    if (!Auth::check()) {
        sendJson(['success' => false, 'message' => 'Unauthorized'], 401);
    }

    $currentUser = Auth::user();
    if (!in_array($currentUser['role'], ['admin', 'sales_admin', 'super_admin'])) {
        sendJson(['success' => false, 'message' => 'Forbidden'], 403);
    }

    /* -------------------------------------------------------------- *
     *  Detect what actually exists in THIS database
     * -------------------------------------------------------------- */
    $hasProfiles            = tableExists($pdo, 'profiles');
    $hasTransferRequests    = tableExists($pdo, 'transfer_requests');
    $hasRegions             = tableExists($pdo, 'regions');
    $hasCircuits            = tableExists($pdo, 'circuits');
    $hasSchools             = tableExists($pdo, 'schools');
    $hasSubjects            = tableExists($pdo, 'subjects');
    $hasTeachingProfiles    = tableExists($pdo, 'user_teaching_profiles');

    // Phase table: prefer canonical user_phase_assignments, fall back to user_phases
    $phaseTable = null;
    $phaseCol   = null;
    if (tableExists($pdo, 'user_phase_assignments') && columnExists($pdo, 'user_phase_assignments', 'phase')) {
        $phaseTable = 'user_phase_assignments';
        $phaseCol   = 'phase';
    } elseif (tableExists($pdo, 'user_phases') && columnExists($pdo, 'user_phases', 'phase')) {
        $phaseTable = 'user_phases';
        $phaseCol   = 'phase';
    }
    // user_phase_assignments also carries grade_level + subject_id (canonical source)
    $upaHasGrade   = tableExists($pdo, 'user_phase_assignments') && columnExists($pdo, 'user_phase_assignments', 'grade_level');
    $upaHasSubject = tableExists($pdo, 'user_phase_assignments') && columnExists($pdo, 'user_phase_assignments', 'subject_id') && $hasSubjects;

    // Dedicated grade table: detect which column name it uses
    $gradeTable = null;
    $gradeCol   = null;
    if (tableExists($pdo, 'user_grades')) {
        $gradeTable = 'user_grades';
        if (columnExists($pdo, 'user_grades', 'grade_level')) {
            $gradeCol = 'grade_level';
        } elseif (columnExists($pdo, 'user_grades', 'grade')) {
            $gradeCol = 'grade';
        } else {
            $gradeTable = null; // unknown shape - ignore
        }
    }

    // Dedicated subject table: id-based (join subjects) or name-based (direct)
    $hasUserSubjects = tableExists($pdo, 'user_subjects');
    $userSubjMode = null; // 'id' | 'name'
    if ($hasUserSubjects) {
        if (columnExists($pdo, 'user_subjects', 'subject_id') && $hasSubjects) {
            $userSubjMode = 'id';
        } elseif (columnExists($pdo, 'user_subjects', 'subject_name')) {
            $userSubjMode = 'name';
        } elseif (columnExists($pdo, 'user_subjects', 'subject')) {
            $userSubjMode = 'name_alt';
        }
    }

    // Relevant profiles columns (only checked if profiles table exists)
    $pCol = [];
    foreach (['teaching_phases', 'primary_teaching_phase', 'teaching_phase', 'teaching_grades',
              'grades_taught', 'subjects', 'subjects_taught', 'current_school',
              'current_school_id', 'current_region_id'] as $c) {
        $pCol[$c] = $hasProfiles ? columnExists($pdo, 'profiles', $c) : false;
    }

    // Denormalised columns that may live directly on the users table
    $uCol = [];
    foreach (['current_school', 'current_region', 'current_region_id', 'subjects_grades', 'phone', 'last_login', 'selected_package'] as $c) {
        $uCol[$c] = columnExists($pdo, 'users', $c);
    }

    /* -------------------------------------------------------------- *
     *  Parse request parameters
     * -------------------------------------------------------------- */
    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = min(100, max(1, (int)($_GET['limit'] ?? 25)));
    $offset = ($page - 1) * $limit;

    $search          = trim($_GET['search'] ?? '');
    $roleFilter      = trim($_GET['role'] ?? '');
    $statusFilter    = trim($_GET['status'] ?? '');
    $approvalFilter  = trim($_GET['approval'] ?? '');
    $transferFilter  = trim($_GET['transfer_status'] ?? '');
    $phaseFilter     = trim($_GET['phase'] ?? '');
    $subjectFilter   = trim($_GET['subject'] ?? '');
    $gradeFilter     = trim($_GET['grade'] ?? '');
    $dateFrom        = trim($_GET['date_from'] ?? '');
    $dateTo          = trim($_GET['date_to'] ?? '');
    $schoolFilter    = trim($_GET['school'] ?? '');
    $regionFilter    = trim($_GET['region'] ?? '');

    $toList = function ($key) {
        if (empty($_GET[$key])) {
            return [];
        }
        $raw = is_array($_GET[$key]) ? $_GET[$key] : explode(',', $_GET[$key]);
        return array_values(array_filter(array_map('trim', $raw), function ($v) {
            return $v !== '';
        }));
    };
    $subjectFilters = $toList('subjects');
    $phaseFilters   = $toList('phases');
    $gradeFilters   = $toList('grades');
    $regionFilters  = $toList('regions');

    // Merge single + multi selections into one de-duplicated list per facet
    $allPhases   = array_values(array_unique(array_merge($phaseFilters,   $phaseFilter   !== '' ? [$phaseFilter]   : [])));
    $allGrades   = array_values(array_unique(array_merge($gradeFilters,   $gradeFilter   !== '' ? [$gradeFilter]   : [])));
    $allSubjects = array_values(array_unique(array_merge($subjectFilters, $subjectFilter !== '' ? [$subjectFilter] : [])));
    $allRegions  = array_values(array_unique(array_merge($regionFilters,  $regionFilter  !== '' ? [$regionFilter]  : [])));

    /* -------------------------------------------------------------- *
     *  WHERE clause construction
     * -------------------------------------------------------------- */
    $whereConditions = ["u.role NOT IN ('admin', 'super_admin')"];
    $params = [];

    // --- Search (name / email / phone / school / region) ---
    // TOKENISED, ORDER-INDEPENDENT SEARCH.
    //   Previously this did a single whole-string LIKE "%term%" against name/email/
    //   phone only. That meant searching "Smith John" found nothing when the record
    //   was stored "John Smith", multi-word/extra-space queries failed, and searching
    //   by school or region never worked - giving admins the false impression the
    //   user did not exist. We now split the query into individual words and require
    //   EVERY word to match SOMEWHERE (name OR email OR phone OR school OR region),
    //   regardless of order, so "john smith", "smith john" and "joh smi" all match.
    if ($search !== '') {
        // Normalise whitespace, then split into non-empty tokens.
        $tokens = preg_split('/\s+/', trim($search), -1, PREG_SPLIT_NO_EMPTY);
        if (empty($tokens)) {
            $tokens = [$search];
        }

        // Build the list of searchable column expressions that actually exist.
        $searchFields = ["u.name", "u.email"];
        if ($uCol['phone']) {
            $searchFields[] = "u.phone";
        }
        if ($uCol['current_school']) {
            $searchFields[] = "u.current_school";
        }
        if ($uCol['current_region']) {
            $searchFields[] = "u.current_region";
        }
        // Profile-based school name (covers users whose school lives on profiles).
        $profileSchoolExpr = null;
        if ($hasProfiles && $pCol['current_school']) {
            $profileSchoolExpr = "(SELECT GROUP_CONCAT(p.current_school) FROM profiles p WHERE p.user_id = u.id)";
        }
        // Transfer-request-based school name (authoritative for many users) so that
        // typing a school into the search box also finds people by their school.
        $transferSchoolExpr = null;
        if ($hasTransferRequests && $hasSchools && columnExists($pdo, 'transfer_requests', 'current_school_id')) {
            $transferSchoolExpr = "(SELECT GROUP_CONCAT(s.name) FROM transfer_requests tr JOIN schools s ON tr.current_school_id = s.id WHERE tr.user_id = u.id)";
        } elseif ($hasTransferRequests && columnExists($pdo, 'transfer_requests', 'current_school')) {
            $transferSchoolExpr = "(SELECT GROUP_CONCAT(tr.current_school) FROM transfer_requests tr WHERE tr.user_id = u.id)";
        }

        foreach ($tokens as $token) {
            $like = '%' . $token . '%';
            $tokenParts = [];
            foreach ($searchFields as $field) {
                $tokenParts[] = "$field LIKE ?";
                $params[] = $like;
            }
            if ($profileSchoolExpr !== null) {
                $tokenParts[] = "$profileSchoolExpr LIKE ?";
                $params[] = $like;
            }
            if ($transferSchoolExpr !== null) {
                $tokenParts[] = "$transferSchoolExpr LIKE ?";
                $params[] = $like;
            }
            // Each token must match at least one field (OR), and tokens are
            // combined with AND (every word must be found somewhere).
            $whereConditions[] = '(' . implode(' OR ', $tokenParts) . ')';
        }
    }

    // --- Role / Status / Approval (always present on users) ---
    if ($roleFilter !== '') {
        $whereConditions[] = "u.role = ?";
        $params[] = $roleFilter;
    }
    if ($statusFilter !== '') {
        $whereConditions[] = "u.status = ?";
        $params[] = $statusFilter;
    }
    if ($approvalFilter !== '') {
        $whereConditions[] = "u.approval_status = ?";
        $params[] = $approvalFilter;
    }

    // --- Transfer status ---
    if ($transferFilter !== '' && $hasTransferRequests) {
        if ($transferFilter === 'has_active') {
            $whereConditions[] = "EXISTS (SELECT 1 FROM transfer_requests tr WHERE tr.user_id = u.id AND tr.status = 'active')";
        } elseif ($transferFilter === 'no_active') {
            $whereConditions[] = "NOT EXISTS (SELECT 1 FROM transfer_requests tr WHERE tr.user_id = u.id AND tr.status = 'active')";
        } elseif ($transferFilter === 'completed') {
            $whereConditions[] = "EXISTS (SELECT 1 FROM transfer_requests tr WHERE tr.user_id = u.id AND tr.status = 'completed')";
        }
    }

    /* ---- Reusable per-value condition builders (append to $params) ---- */

    $buildRegion = function ($region) use (
        $uCol, $hasProfiles, $pCol, $hasSchools, $hasCircuits, $hasRegions,
        $hasTransferRequests, $pdo, &$params
    ) {
        $or = [];
        $numeric = is_numeric($region);

        if ($uCol['current_region_id'] && $numeric) {
            $or[] = "u.current_region_id = ?";
            $params[] = $region;
        }
        if ($uCol['current_region']) {
            $or[] = "u.current_region = ?";
            $params[] = $region;
            $or[] = "u.current_region LIKE ?";
            $params[] = '%' . $region . '%';
        }
        if ($hasProfiles && $pCol['current_region_id'] && $numeric) {
            $or[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND p.current_region_id = ?)";
            $params[] = $region;
        }
        if ($hasProfiles && $hasSchools && $hasCircuits && $hasRegions && $pCol['current_school_id'] && $numeric) {
            $or[] = "EXISTS (
                SELECT 1 FROM profiles p
                JOIN schools s ON p.current_school_id = s.id
                JOIN circuits c ON s.circuit_id = c.id
                WHERE p.user_id = u.id AND c.region_id = ?
            )";
            $params[] = $region;
        }
        if ($hasTransferRequests) {
            if ($numeric) {
                $or[] = "EXISTS (SELECT 1 FROM transfer_requests tr WHERE tr.user_id = u.id AND (tr.current_region_id = ? OR tr.desired_region_id = ?))";
                $params[] = $region;
                $params[] = $region;
            }
            if (columnExists($pdo, 'transfer_requests', 'current_region')) {
                $or[] = "EXISTS (SELECT 1 FROM transfer_requests tr WHERE tr.user_id = u.id AND (tr.current_region LIKE ? OR tr.desired_region LIKE ?))";
                $params[] = '%' . $region . '%';
                $params[] = '%' . $region . '%';
            }
            if ($hasRegions) {
                $or[] = "EXISTS (SELECT 1 FROM transfer_requests tr JOIN regions r ON (tr.current_region_id = r.id OR tr.desired_region_id = r.id) WHERE tr.user_id = u.id AND (r.name = ? OR r.name LIKE ?))";
                $params[] = $region;
                $params[] = '%' . $region . '%';
            }
        }
        return !empty($or) ? '(' . implode(' OR ', $or) . ')' : null;
    };

    // Normalise a SQL text expression for tolerant comparison: lower-cases and
    // strips spaces/underscores so "Upper Primary", "upper_primary" and
    // "upperprimary" all compare equal. Different write paths in this codebase
    // store the phase in different cases/formats, which previously caused exact
    // "= ?" matches to fail and the whole filter to return zero rows.
    $normExpr = function ($expr) {
        return "REPLACE(REPLACE(LOWER($expr), ' ', ''), '_', '')";
    };

    $buildPhase = function ($phase) use (
        $phaseTable, $phaseCol, $hasProfiles, $pCol, $hasTeachingProfiles, $normExpr, &$params
    ) {
        $pn = strtolower(str_replace([' ', '_'], '', $phase)); // normalised needle
        $or = [];
        if ($phaseTable) {
            $or[] = "EXISTS (SELECT 1 FROM `{$phaseTable}` xpa WHERE xpa.user_id = u.id AND " . $normExpr("xpa.`{$phaseCol}`") . " = ?)";
            $params[] = $pn;
        }
        if ($hasProfiles && $pCol['teaching_phases']) {
            // teaching_phases JSON may carry the phase as a key or value in any format
            $or[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND " . $normExpr("p.teaching_phases") . " LIKE ?)";
            $params[] = '%' . $pn . '%';
        }
        if ($hasProfiles && $pCol['primary_teaching_phase']) {
            $or[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND " . $normExpr("p.primary_teaching_phase") . " = ?)";
            $params[] = $pn;
        }
        if ($hasProfiles && $pCol['teaching_phase']) {
            $or[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND " . $normExpr("p.teaching_phase") . " = ?)";
            $params[] = $pn;
        }
        if ($hasTeachingProfiles) {
            $or[] = "EXISTS (SELECT 1 FROM user_teaching_profiles tp WHERE tp.user_id = u.id AND (" . $normExpr("tp.primary_phase") . " = ? OR " . $normExpr("tp.secondary_phases") . " LIKE ?))";
            $params[] = $pn;
            $params[] = '%' . $pn . '%';
        }
        return !empty($or) ? '(' . implode(' OR ', $or) . ')' : null;
    };

    $buildGrade = function ($grade) use (
        $gradeTable, $gradeCol, $upaHasGrade, $hasProfiles, $pCol, &$params
    ) {
        $num = preg_replace('/\D/', '', $grade);
        $or = [];
        if ($gradeTable && $gradeCol) {
            $or[] = "EXISTS (SELECT 1 FROM `{$gradeTable}` ug WHERE ug.user_id = u.id AND (ug.`{$gradeCol}` = ? OR ug.`{$gradeCol}` = ?))";
            $params[] = $grade;
            $params[] = ($num !== '' ? $num : $grade);
        }
        if ($upaHasGrade) {
            $or[] = "EXISTS (SELECT 1 FROM user_phase_assignments xpa WHERE xpa.user_id = u.id AND (xpa.grade_level = ? OR xpa.grade_level = ?))";
            $params[] = $grade;
            $params[] = ($num !== '' ? $num : $grade);
        }
        if ($hasProfiles && $pCol['teaching_grades'] && $num !== '') {
            // Strip JSON punctuation then comma-wrap so a grade matches at ANY
            // position, whether stored as ["4","5"] or [4,5,6].
            $or[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND CONCAT(',', REPLACE(REPLACE(REPLACE(REPLACE(p.teaching_grades, '[', ''), ']', ''), '\"', ''), ' ', ''), ',') LIKE ?)";
            $params[] = '%,' . $num . ',%';
        }
        if ($hasProfiles && $pCol['grades_taught']) {
            $or[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND CONCAT(',', REPLACE(p.grades_taught, ' ', ''), ',') LIKE ?)";
            $params[] = '%,' . ($num !== '' ? $num : $grade) . ',%';
        }
        return !empty($or) ? '(' . implode(' OR ', $or) . ')' : null;
    };

    $buildSubject = function ($subject) use (
        $upaHasSubject, $hasUserSubjects, $userSubjMode, $hasSubjects,
        $hasProfiles, $pCol, $uCol, &$params
    ) {
        $like = '%' . $subject . '%';
        $or = [];
        if ($upaHasSubject) {
            $or[] = "EXISTS (SELECT 1 FROM user_phase_assignments xpa JOIN subjects s ON xpa.subject_id = s.id WHERE xpa.user_id = u.id AND s.name LIKE ?)";
            $params[] = $like;
        }
        if ($hasUserSubjects && $userSubjMode === 'id' && $hasSubjects) {
            $or[] = "EXISTS (SELECT 1 FROM user_subjects us JOIN subjects s ON us.subject_id = s.id WHERE us.user_id = u.id AND s.name LIKE ?)";
            $params[] = $like;
        }
        if ($hasUserSubjects && $userSubjMode === 'name') {
            $or[] = "EXISTS (SELECT 1 FROM user_subjects us WHERE us.user_id = u.id AND us.subject_name LIKE ?)";
            $params[] = $like;
        }
        if ($hasUserSubjects && $userSubjMode === 'name_alt') {
            $or[] = "EXISTS (SELECT 1 FROM user_subjects us WHERE us.user_id = u.id AND us.subject LIKE ?)";
            $params[] = $like;
        }
        if ($hasProfiles && $pCol['subjects']) {
            $or[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND p.subjects LIKE ?)";
            $params[] = $like;
        }
        if ($hasProfiles && $pCol['subjects_taught']) {
            $or[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND p.subjects_taught LIKE ?)";
            $params[] = $like;
        }
        if ($hasProfiles && $pCol['teaching_phases']) {
            // Legacy dashboard nests subject names inside the teaching_phases JSON
            $or[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND p.teaching_phases LIKE ?)";
            $params[] = $like;
        }
        if ($uCol['subjects_grades']) {
            $or[] = "u.subjects_grades LIKE ?";
            $params[] = $like;
        }
        return !empty($or) ? '(' . implode(' OR ', $or) . ')' : null;
    };

    $buildSchool = function ($school) use (
        $hasProfiles, $pCol, $hasSchools, $hasTransferRequests, $uCol, $pdo, &$params
    ) {
        $like = '%' . $school . '%';
        $or = [];
        if ($hasProfiles && $pCol['current_school']) {
            $or[] = "EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND p.current_school LIKE ?)";
            $params[] = $like;
        }
        if ($hasProfiles && $hasSchools && $pCol['current_school_id']) {
            $or[] = "EXISTS (SELECT 1 FROM profiles p JOIN schools s ON p.current_school_id = s.id WHERE p.user_id = u.id AND s.name LIKE ?)";
            $params[] = $like;
        }
        if ($uCol['current_school']) {
            $or[] = "u.current_school LIKE ?";
            $params[] = $like;
        }
        // CRITICAL FIX: the school a teacher works at is captured on the
        // transfer_requests row (current_school_id -> schools.name, and on some
        // generations a denormalised current_school text column). The matching
        // engine treats transfer_requests as the authoritative source for school,
        // but this filter previously ignored it entirely - so filtering by a school
        // that genuinely exists returned ZERO users. Mirror the region builder and
        // search transfer_requests as well.
        if ($hasTransferRequests) {
            if ($hasSchools && columnExists($pdo, 'transfer_requests', 'current_school_id')) {
                $or[] = "EXISTS (SELECT 1 FROM transfer_requests tr JOIN schools s ON tr.current_school_id = s.id WHERE tr.user_id = u.id AND s.name LIKE ?)";
                $params[] = $like;
            }
            if (columnExists($pdo, 'transfer_requests', 'current_school')) {
                $or[] = "EXISTS (SELECT 1 FROM transfer_requests tr WHERE tr.user_id = u.id AND tr.current_school LIKE ?)";
                $params[] = $like;
            }
            if ($hasSchools && columnExists($pdo, 'transfer_requests', 'desired_school_id')) {
                $or[] = "EXISTS (SELECT 1 FROM transfer_requests tr JOIN schools s ON tr.desired_school_id = s.id WHERE tr.user_id = u.id AND s.name LIKE ?)";
                $params[] = $like;
            }
        }
        return !empty($or) ? '(' . implode(' OR ', $or) . ')' : null;
    };

    // Helper: combine a list of values through a builder with OR (a user matching
    // ANY of the selected values in a facet is included).
    $applyMulti = function (array $values, callable $builder) use (&$whereConditions) {
        $group = [];
        foreach ($values as $v) {
            $cond = $builder($v);
            if ($cond !== null) {
                $group[] = $cond;
            }
        }
        if (!empty($group)) {
            $whereConditions[] = '(' . implode(' OR ', $group) . ')';
        }
    };

    if (!empty($allRegions))  { $applyMulti($allRegions,  $buildRegion); }
    if (!empty($allPhases))   { $applyMulti($allPhases,   $buildPhase); }
    if (!empty($allGrades))   { $applyMulti($allGrades,   $buildGrade); }
    if (!empty($allSubjects)) { $applyMulti($allSubjects, $buildSubject); }
    if ($schoolFilter !== '') {
        $cond = $buildSchool($schoolFilter);
        if ($cond !== null) {
            $whereConditions[] = $cond;
        }
    }

    // --- Registration date range ---
    if ($dateFrom !== '') {
        $whereConditions[] = "DATE(u.created_at) >= ?";
        $params[] = $dateFrom;
    }
    if ($dateTo !== '') {
        $whereConditions[] = "DATE(u.created_at) <= ?";
        $params[] = $dateTo;
    }

    $whereSQL = implode(' AND ', $whereConditions);

    /* -------------------------------------------------------------- *
     *  Display sub-queries (adaptive)
     * -------------------------------------------------------------- */
    $transferCountSQL = $hasTransferRequests
        ? "(SELECT COUNT(*) FROM transfer_requests tr WHERE tr.user_id = u.id AND tr.status = 'active') as active_transfers_count"
        : "0 as active_transfers_count";

    // Region display name
    if ($uCol['current_region']) {
        $regionSQL = "u.current_region as region_name";
    } elseif ($uCol['current_region_id'] && $hasRegions) {
        $regionSQL = "(SELECT r.name FROM regions r WHERE r.id = u.current_region_id LIMIT 1) as region_name";
    } elseif ($hasProfiles && $pCol['current_region_id'] && $hasRegions) {
        $regionSQL = "(SELECT r.name FROM regions r JOIN profiles p ON p.current_region_id = r.id WHERE p.user_id = u.id LIMIT 1) as region_name";
    } elseif ($hasTransferRequests && $hasRegions) {
        $regionSQL = "(SELECT r.name FROM transfer_requests tr JOIN regions r ON tr.current_region_id = r.id WHERE tr.user_id = u.id AND tr.status = 'active' LIMIT 1) as region_name";
    } else {
        $regionSQL = "NULL as region_name";
    }

    // Phase display list
    if ($phaseTable) {
        $phasesSQL = "(SELECT GROUP_CONCAT(DISTINCT xpa.`{$phaseCol}` SEPARATOR ', ') FROM `{$phaseTable}` xpa WHERE xpa.user_id = u.id) as teaching_phases_list";
    } elseif ($hasTeachingProfiles) {
        $phasesSQL = "(SELECT tp.primary_phase FROM user_teaching_profiles tp WHERE tp.user_id = u.id LIMIT 1) as teaching_phases_list";
    } elseif ($hasProfiles && $pCol['primary_teaching_phase']) {
        $phasesSQL = "(SELECT p.primary_teaching_phase FROM profiles p WHERE p.user_id = u.id LIMIT 1) as teaching_phases_list";
    } else {
        $phasesSQL = "NULL as teaching_phases_list";
    }

    // Grade display list
    if ($upaHasGrade) {
        $gradesSQL = "(SELECT GROUP_CONCAT(DISTINCT xpa.grade_level ORDER BY xpa.grade_level SEPARATOR ', ') FROM user_phase_assignments xpa WHERE xpa.user_id = u.id) as teaching_grades_list";
    } elseif ($gradeTable && $gradeCol) {
        $gradesSQL = "(SELECT GROUP_CONCAT(DISTINCT ug.`{$gradeCol}` ORDER BY ug.`{$gradeCol}` SEPARATOR ', ') FROM `{$gradeTable}` ug WHERE ug.user_id = u.id) as teaching_grades_list";
    } else {
        $gradesSQL = "NULL as teaching_grades_list";
    }

    // Subject display list
    if ($upaHasSubject) {
        $subjectsSQL = "(SELECT GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') FROM user_phase_assignments xpa JOIN subjects s ON xpa.subject_id = s.id WHERE xpa.user_id = u.id) as teaching_subjects_list";
    } elseif ($hasUserSubjects && $userSubjMode === 'id' && $hasSubjects) {
        $subjectsSQL = "(SELECT GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') FROM user_subjects us JOIN subjects s ON us.subject_id = s.id WHERE us.user_id = u.id) as teaching_subjects_list";
    } elseif ($hasUserSubjects && $userSubjMode === 'name') {
        $subjectsSQL = "(SELECT GROUP_CONCAT(DISTINCT us.subject_name SEPARATOR ', ') FROM user_subjects us WHERE us.user_id = u.id) as teaching_subjects_list";
    } elseif ($hasUserSubjects && $userSubjMode === 'name_alt') {
        $subjectsSQL = "(SELECT GROUP_CONCAT(DISTINCT us.subject SEPARATOR ', ') FROM user_subjects us WHERE us.user_id = u.id) as teaching_subjects_list";
    } elseif ($hasProfiles && $pCol['subjects']) {
        $subjectsSQL = "(SELECT p.subjects FROM profiles p WHERE p.user_id = u.id LIMIT 1) as teaching_subjects_list";
    } else {
        $subjectsSQL = "NULL as teaching_subjects_list";
    }

    // School display name. Prefer profiles, then the denormalised users column,
    // then fall back to the transfer_requests row (authoritative for many users
    // whose school is only recorded against their transfer request).
    if ($hasProfiles && $hasSchools && $pCol['current_school_id']) {
        $schoolSQL = "(SELECT s.name FROM profiles p JOIN schools s ON p.current_school_id = s.id WHERE p.user_id = u.id LIMIT 1) as school_name";
    } elseif ($hasProfiles && $pCol['current_school']) {
        $schoolSQL = "(SELECT p.current_school FROM profiles p WHERE p.user_id = u.id LIMIT 1) as school_name";
    } elseif ($uCol['current_school']) {
        $schoolSQL = "u.current_school as school_name";
    } elseif ($hasTransferRequests && $hasSchools && columnExists($pdo, 'transfer_requests', 'current_school_id')) {
        $schoolSQL = "(SELECT s.name FROM transfer_requests tr JOIN schools s ON tr.current_school_id = s.id WHERE tr.user_id = u.id ORDER BY (tr.status = 'active') DESC LIMIT 1) as school_name";
    } elseif ($hasTransferRequests && columnExists($pdo, 'transfer_requests', 'current_school')) {
        $schoolSQL = "(SELECT tr.current_school FROM transfer_requests tr WHERE tr.user_id = u.id ORDER BY (tr.status = 'active') DESC LIMIT 1) as school_name";
    } else {
        $schoolSQL = "NULL as school_name";
    }

    /* -------------------------------------------------------------- *
     *  Count + fetch
     * -------------------------------------------------------------- */
    $countStmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM users u WHERE $whereSQL");
    $countStmt->execute($params);
    $totalUsers = (int)($countStmt->fetch()['cnt'] ?? 0);
    $totalPages = $limit > 0 ? (int)ceil($totalUsers / $limit) : 0;

    $selectColumns = [
        "u.id", "u.name", "u.email",
        ($uCol['phone'] ? "u.phone" : "NULL as phone"),
        "u.role", "u.status", "u.approval_status",
        ($uCol['selected_package'] ? "u.selected_package" : "'free' as selected_package"),
        "u.created_at",
        ($uCol['last_login'] ? "u.last_login" : "NULL as last_login"),
        $transferCountSQL,
        $regionSQL,
        $phasesSQL,
        $gradesSQL,
        $subjectsSQL,
        $schoolSQL,
    ];
    $selectSQL = implode(",\n            ", $selectColumns);

    // NOTE: LIMIT/OFFSET are interpolated as integers (not bound as `?`) because
    // the PDO connection runs with ATTR_EMULATE_PREPARES => false. Native MySQL
    // prepared statements reject LIMIT/OFFSET placeholders bound as strings
    // (error 1064), which previously made every filtered query fail and return
    // an empty/"Database error" response. $limit and $offset are sanitised to
    // integers above, so direct interpolation is injection-safe.
    $limitInt  = (int)$limit;
    $offsetInt = (int)$offset;
    $stmt = $pdo->prepare("
        SELECT
            $selectSQL
        FROM users u
        WHERE $whereSQL
        ORDER BY u.created_at DESC
        LIMIT $limitInt OFFSET $offsetInt
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $formattedUsers = array_map(function ($user) {
        return [
            'id' => (int)($user['id'] ?? 0),
            'name' => $user['name'] ?? '',
            'email' => $user['email'] ?? '',
            'phone' => $user['phone'] ?? '',
            'role' => $user['role'] ?? 'unknown',
            'role_formatted' => ucwords(str_replace('_', ' ', $user['role'] ?? 'Unknown')),
            'status' => $user['status'] ?? 'inactive',
            'approval_status' => $user['approval_status'] ?? 'pending',
            'selected_package' => $user['selected_package'] ?? 'free',
            'package_formatted' => ucfirst($user['selected_package'] ?? 'Free'),
            'created_at' => $user['created_at'] ?? null,
            'last_login' => $user['last_login'] ?? null,
            'active_transfers_count' => (int)($user['active_transfers_count'] ?? 0),
            'region_name' => $user['region_name'] ?? null,
            'school_name' => $user['school_name'] ?? null,
            'teaching_phases' => $user['teaching_phases_list'] ?? null,
            'teaching_grades' => $user['teaching_grades_list'] ?? null,
            'teaching_subjects' => $user['teaching_subjects_list'] ?? null,
        ];
    }, $rows);

    sendJson([
        'success' => true,
        'data' => $formattedUsers,
        'pagination' => [
            'total' => $totalUsers,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => $totalPages,
            'showing' => count($rows),
            'has_more' => $page < $totalPages,
        ],
        'filters_applied' => array_filter([
            'search' => $search,
            'role' => $roleFilter,
            'status' => $statusFilter,
            'approval' => $approvalFilter,
            'transfer_status' => $transferFilter,
            'school' => $schoolFilter,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'regions' => $allRegions,
            'phases' => $allPhases,
            'grades' => $allGrades,
            'subjects' => $allSubjects,
        ], function ($v) {
            return $v !== '' && $v !== [] && $v !== null;
        }),
        'schema_info' => [
            'phase_table' => $phaseTable,
            'grade_table' => $gradeTable,
            'grade_column' => $gradeCol,
            'user_subjects_mode' => $userSubjMode,
            'upa_grade' => $upaHasGrade,
            'upa_subject' => $upaHasSubject,
            'has_profiles' => $hasProfiles,
            'has_regions' => $hasRegions,
            'has_transfer_requests' => $hasTransferRequests,
        ],
    ]);

} catch (PDOException $e) {
    $errorMessage = $e->getMessage();
    error_log("Users filter API database error: " . $errorMessage . "\nStack: " . $e->getTraceAsString());

    $debugInfo = [];
    if (strpos($errorMessage, "doesn't exist") !== false) {
        preg_match("/Table '([^']+)' doesn't exist/", $errorMessage, $m);
        $debugInfo['missing_table'] = $m[1] ?? 'unknown';
        $debugInfo['suggestion'] = 'Run database migrations to create missing tables';
    } elseif (strpos($errorMessage, 'Unknown column') !== false) {
        preg_match("/Unknown column '([^']+)'/", $errorMessage, $m);
        $debugInfo['missing_column'] = $m[1] ?? 'unknown';
        $debugInfo['suggestion'] = 'Run database migrations to add missing columns';
    }

    sendJson([
        'success' => false,
        'message' => 'Database error: ' . (IS_PRODUCTION ? 'Query failed' : $errorMessage),
        'debug' => IS_PRODUCTION ? null : $debugInfo,
    ], 500);
} catch (Exception $e) {
    error_log("Users filter API error: " . $e->getMessage() . "\nStack: " . $e->getTraceAsString());
    sendJson([
        'success' => false,
        'message' => 'Server error: ' . (IS_PRODUCTION ? 'An error occurred' : $e->getMessage()),
        'debug' => IS_PRODUCTION ? null : [
            'exception' => get_class($e),
            'message' => $e->getMessage(),
            'file' => basename($e->getFile()),
            'line' => $e->getLine(),
            'received_params' => $_GET,
        ],
    ], 500);
}
