<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode([
        'success' => false, 
        'message' => 'Unauthorized',
        'debug' => 'User not logged in'
    ]);
    exit;
}

$userId = $_SESSION['user_id'];
$userPlan = PlanHelper::getUserPlan($pdo, $userId);
$isPremium = PlanHelper::isPremium($userPlan);
$isStandard = PlanHelper::isStandard($userPlan);

$requestIdFilter = isset($_GET['request_id']) ? (int)$_GET['request_id'] : null;

try {
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'match_scores'")->fetch();
    if (!$tableCheck) {
        echo json_encode([
            'success' => false,
            'message' => 'Match system not initialized',
            'debug' => 'match_scores table does not exist',
            'data' => [],
            'system_status' => 'table_missing'
        ]);
        exit;
    }
    
    $monthlyLimit = PlanHelper::getMonthlyMatchViewLimit($userPlan);
    $viewStats = [
        'limit' => $monthlyLimit,
        'used' => 0,
        'remaining' => $monthlyLimit
    ];
    
    if ($monthlyLimit > 0) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as views FROM match_view_tracking
            WHERE user_id = ? 
            AND viewed_at >= DATE_FORMAT(NOW(), '%Y-%m-01 00:00:00')
        ");
        $stmt->execute([$userId]);
        $result = $stmt->fetch();
        $viewStats['used'] = (int)($result['views'] ?? 0);
        $viewStats['remaining'] = max(0, $monthlyLimit - $viewStats['used']);
    }
    
    // This fixes the issue where matches weren't showing because request_id filtering was too strict
    
    // v3.2.0: All plans see 65%+ matches
    // Premium value = contact access (phone, WhatsApp, escrow), not fewer matches
    require_once __DIR__ . '/../../includes/UnifiedMatchingEngine.php';
    $minScore = UnifiedMatchingEngine::getMinScoreForPlan($userPlan);
    
    // Log for debugging - all plans should now see 65%
    error_log("Match threshold for plan '{$userPlan}': {$minScore}% (v3.2.0 - same for all)");

    // v3.2.0 REAL-TIME CALCULATION:
    // Recalculate THIS user's matches on the fly so the dashboard always reflects the
    // current v3.2.0 formula without waiting for the admin "Recalculate All" tool.
    // This runs BEFORE we read stored scores, so even a brand-new/empty match_scores
    // table is populated for the current user on first load. It is cheap (one user vs.
    // same-role candidates), unlike the full system recalc. A short freshness guard
    // prevents recomputing on every poll/refresh.
    $realtimeCalculated = false;
    try {
        $freshStmt = $pdo->prepare("
            SELECT MAX(updated_at) AS last_updated, COUNT(*) AS cnt
            FROM match_scores
            WHERE user_a_id = ? OR user_b_id = ?
        ");
        $freshStmt->execute([$userId, $userId]);
        $freshRow = $freshStmt->fetch(PDO::FETCH_ASSOC);

        $lastUpdated = $freshRow['last_updated'] ?? null;
        $hasMatches = (int)($freshRow['cnt'] ?? 0) > 0;
        // Recompute if there are no stored matches, or the freshest one is older than 60s.
        $isStale = !$hasMatches || $lastUpdated === null
            || (time() - strtotime($lastUpdated)) > 60;

        // Allow clients to force a recompute (e.g. after editing a transfer request).
        if (isset($_GET['refresh']) && $_GET['refresh'] === '1') {
            $isStale = true;
        }

        if ($isStale) {
            // Keep the per-request work bounded so the endpoint always responds quickly.
            @set_time_limit(45);
            $engine = new UnifiedMatchingEngine($pdo);
            $engine->calculateMatchesForUser($userId, 500);
            $realtimeCalculated = true;
        }
    } catch (\Throwable $e) {
        // Never break the dashboard if real-time calc fails - fall back to stored scores.
        error_log("Matches API real-time recalc skipped for user {$userId}: " . $e->getMessage());
    }

    // After the real-time calc, check whether THIS user now has any matches at all.
    $userMatchCountStmt = $pdo->prepare("
        SELECT COUNT(*) FROM match_scores WHERE user_a_id = ? OR user_b_id = ?
    ");
    $userMatchCountStmt->execute([$userId, $userId]);
    $matchCount = (int)$userMatchCountStmt->fetchColumn();
    
    if ($matchCount === 0) {
        echo json_encode([
            'success' => true,
            'data' => [],
            'is_teaser' => !PlanHelper::canViewFullMatch($userPlan),
            'total_matches' => 0,
            'can_view_full' => PlanHelper::canViewFullMatch($userPlan),
            'plan' => $userPlan,
            'view_stats' => $viewStats,
            'realtime_calculated' => $realtimeCalculated,
            'message' => 'No matches found yet. We will keep checking as more teachers join and update their transfer requests.',
            'system_status' => 'no_matches',
            'debug' => 'no matches for this user after real-time calculation'
        ]);
        exit;
    }
    
    // Get user's phases for filtering
    $userPhasesStmt = $pdo->prepare("
        SELECT DISTINCT phase FROM user_phase_assignments WHERE user_id = ?
    ");
    $userPhasesStmt->execute([$userId]);
    $userPhases = $userPhasesStmt->fetchAll(PDO::FETCH_COLUMN);
    
    // v2.9.0: CRITICAL FIX for multi-request users
    // Simplified query that properly handles users with multiple transfer requests
    // The key issue was overly strict request_id matching - now we just verify both users have ANY active request
    $sql = "
        SELECT 
            ms.id,
            ms.user_a_id,
            ms.user_b_id,
            ms.request_a_id,
            ms.request_b_id,
            ms.total_score,
            ms.phase_score,
            ms.subject_score,
            ms.location_score,
            ms.grade_score,
            ms.match_quality,
            ms.phase_breakdown,
            CASE WHEN ms.total_score >= 85 THEN 1 ELSE 0 END as is_perfect_match,
            ms.created_at,
            ua.name as user_a_name,
            ua.profile_picture_url as user_a_avatar,
            ua.role as user_a_role,
            ua.gender as user_a_gender,
            ua.phone as user_a_phone,
            ub.name as user_b_name,
            ub.profile_picture_url as user_b_avatar,
            ub.role as user_b_role,
            ub.gender as user_b_gender,
            ub.phone as user_b_phone,
            -- Get location data from any active transfer request for each user
            -- Using COALESCE with stored request first, then fallback to any active
            COALESCE(tra_stored.current_region, tra_any.current_region) as user_a_current_region,
            COALESCE(tra_stored.current_circuit, tra_any.current_circuit) as user_a_current_circuit,
            COALESCE(tra_stored.current_school, tra_any.current_school) as user_a_current_school,
            COALESCE(tra_stored.desired_region, tra_any.desired_region) as user_a_desired_region,
            COALESCE(tra_stored.desired_circuit, tra_any.desired_circuit) as user_a_desired_circuit,
            COALESCE(tra_stored.desired_school, tra_any.desired_school) as user_a_desired_school,
            COALESCE(trb_stored.current_region, trb_any.current_region) as user_b_current_region,
            COALESCE(trb_stored.current_circuit, trb_any.current_circuit) as user_b_current_circuit,
            COALESCE(trb_stored.current_school, trb_any.current_school) as user_b_current_school,
            COALESCE(trb_stored.desired_region, trb_any.desired_region) as user_b_desired_region,
            COALESCE(trb_stored.desired_circuit, trb_any.desired_circuit) as user_b_desired_circuit,
            COALESCE(trb_stored.desired_school, trb_any.desired_school) as user_b_desired_school
        FROM match_scores ms
        INNER JOIN users ua ON ms.user_a_id = ua.id
        INNER JOIN users ub ON ms.user_b_id = ub.id
        -- Try to get the stored request first (for backward compatibility)
        LEFT JOIN transfer_requests tra_stored ON ms.request_a_id = tra_stored.id
        LEFT JOIN transfer_requests trb_stored ON ms.request_b_id = trb_stored.id
        -- Always join with the user's most recent active request as fallback
        LEFT JOIN transfer_requests tra_any ON tra_any.user_id = ms.user_a_id 
            AND tra_any.status = 'active'
            AND tra_any.id = (
                SELECT id FROM transfer_requests 
                WHERE user_id = ms.user_a_id AND status = 'active' 
                ORDER BY created_at DESC LIMIT 1
            )
        LEFT JOIN transfer_requests trb_any ON trb_any.user_id = ms.user_b_id 
            AND trb_any.status = 'active'
            AND trb_any.id = (
                SELECT id FROM transfer_requests 
                WHERE user_id = ms.user_b_id AND status = 'active' 
                ORDER BY created_at DESC LIMIT 1
            )
        WHERE (ms.user_a_id = ? OR ms.user_b_id = ?)
        AND ua.approval_status = 'approved'
        AND ub.approval_status = 'approved'
        AND ua.status = 'active'
        AND ub.status = 'active'
        AND UPPER(TRIM(ua.role)) = UPPER(TRIM(ub.role))
        AND ms.total_score >= ?
        -- v2.9.0 FIX: Simplified condition - just check that BOTH users have at least one active request
        -- This properly supports multi-request users (user with requests to multiple regions)
        AND EXISTS (SELECT 1 FROM transfer_requests WHERE user_id = ms.user_a_id AND status = 'active')
        AND EXISTS (SELECT 1 FROM transfer_requests WHERE user_id = ms.user_b_id AND status = 'active')
        -- v3.3.0 SCHOOL EXCLUSION: never display a match where both educators currently
        -- work at the SAME school. This protects against stale match_scores rows created
        -- before the engine fix until the next recalculation removes them.
        AND NOT EXISTS (
            SELECT 1
            FROM transfer_requests tra_same
            JOIN transfer_requests trb_same
                ON (
                    (tra_same.current_school_id IS NOT NULL
                        AND tra_same.current_school_id = trb_same.current_school_id)
                    OR (tra_same.current_school IS NOT NULL AND tra_same.current_school <> ''
                        AND LOWER(TRIM(tra_same.current_school)) = LOWER(TRIM(trb_same.current_school)))
                )
            WHERE tra_same.user_id = ms.user_a_id AND tra_same.status = 'active'
              AND trb_same.user_id = ms.user_b_id AND trb_same.status = 'active'
        )
        ORDER BY ms.total_score DESC, ms.created_at DESC
        LIMIT 200
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId, $userId, $minScore]);
    $matches = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $uniqueMatches = [];
    $seenMatchUsers = [];
    
    // Adjacent phases are educationally compatible
    $phaseAdjacency = [
        'Junior Primary' => ['Upper Primary'],
        'Upper Primary' => ['Junior Primary', 'Junior Secondary'],
        'Junior Secondary' => ['Upper Primary', 'Senior Secondary'],
        'Senior Secondary' => ['Junior Secondary']
    ];
    
    foreach ($matches as $match) {
        // Determine which user is the match (not the current user)
        $isUserA = ($match['user_a_id'] == $userId);
        $matchUserId = $isUserA ? $match['user_b_id'] : $match['user_a_id'];
        
        // Skip if we've already seen this match user with a higher score
        if (isset($seenMatchUsers[$matchUserId])) {
            continue;
        }
        
        // ────────────────────────────────────────────────────────────────────
        // CANONICAL PHASE DERIVATION (v3.4.0)
        // The matches card must reflect EXACTLY what the matching engine scored, so
        // phases/grades/subjects are derived from the canonical user_phase_assignments
        // table - the same source of truth PhaseSyncService writes and the engine
        // reads. This keeps each subject and each grade grouped under the phase it
        // actually belongs to (e.g. "Mathematics Grades 4-7" in Upper Primary and
        // "Accounting Grades 8-9" in Junior Secondary), instead of re-deriving phases
        // from a flat grade list with hard-coded ranges that disagreed with the
        // engine (the old code mis-binned grade 10 and dropped Reception).
        $canonical = derivePhaseDataFromCanonical($pdo, $matchUserId);
        $calculatedPhases = $canonical['calculated_phases'];
        $phaseGrades       = $canonical['phase_grades'];
        $phaseSubjects     = $canonical['phase_subjects'];
        $gradesData        = $canonical['grades'];
        $subjectsData      = $canonical['subjects'];

        // FALLBACK (legacy users with no canonical assignments yet): infer everything
        // from the flat grade/subject sources, BUT using the SAME canonical phase
        // ranges as PhaseSyncService so the display never contradicts the engine.
        if (empty($calculatedPhases)) {
            $gradesData = getGradesFallback($pdo, $matchUserId);
            $subjectsData = getSubjectsFallback($pdo, $matchUserId);

            if (!empty($gradesData)) {
                $grades = array_map('intval', $gradesData);
                foreach (canonicalPhaseRanges() as $phaseName => $range) {
                    $inPhase = array_values(array_intersect($grades, $range));
                    if (!empty($inPhase)) {
                        $calculatedPhases[] = $phaseName;
                        $phaseGrades[$phaseName] = $inPhase;
                    }
                }
            }
        }
        
        // Exclude matches who ONLY teach incompatible phases
        if ($isPremium && !empty($userPhases) && !empty($calculatedPhases)) {
            $hasRelevantPhase = false;
            
            foreach ($userPhases as $userPhase) {
                // Check direct phase match
                if (in_array($userPhase, $calculatedPhases)) {
                    $hasRelevantPhase = true;
                    break;
                }
                
                // Check adjacent phase match (educationally compatible)
                $adjacentPhases = $phaseAdjacency[$userPhase] ?? [];
                foreach ($adjacentPhases as $adjacentPhase) {
                    if (in_array($adjacentPhase, $calculatedPhases)) {
                        $hasRelevantPhase = true;
                        break 2;
                    }
                }
            }
            
            // Skip this match if no relevant phase found
            if (!$hasRelevantPhase) {
                continue;
            }
        }
        
        // Mark as seen AFTER phase filtering passes
        $seenMatchUsers[$matchUserId] = true;

        // $phaseSubjects was already built from the canonical user_phase_assignments
        // table by derivePhaseDataFromCanonical(). Just make sure every calculated
        // phase has an entry so the card never references a missing key.
        foreach ($calculatedPhases as $phase) {
            if (!isset($phaseSubjects[$phase])) {
                $phaseSubjects[$phase] = [];
            }
        }

        // FALLBACK: if user_phase_assignments produced no per-phase subjects but we
        // DID resolve a flat subject list (from user_subjects or profiles), attach
        // those subjects to the user's calculated phases so the card still shows
        // "Phase -> Subjects" instead of an empty section. Without this, premium
        // cards for legacy-profile users rendered with no subjects at all.
        $hasAnyPhaseSubjects = false;
        foreach ($phaseSubjects as $subs) {
            if (!empty($subs)) { $hasAnyPhaseSubjects = true; break; }
        }
        if (!$hasAnyPhaseSubjects && !empty($subjectsData)) {
            if (!empty($calculatedPhases)) {
                foreach ($calculatedPhases as $phase) {
                    $phaseSubjects[$phase] = $subjectsData;
                }
            } else {
                // No phase context at all - expose subjects under a generic group so
                // they are still visible on the card.
                $phaseSubjects['Subjects Taught'] = $subjectsData;
            }
        }
        
        // Build avatar URL
        $avatar = $isUserA ? $match['user_b_avatar'] : $match['user_a_avatar'];
        if (empty($avatar) || !file_exists($_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($avatar, '/'))) {
            $gender = strtolower($isUserA ? $match['user_b_gender'] : $match['user_a_gender']);
            $avatar = APP_URL . '/assets/images/avatars/' . ($gender === 'female' ? 'female.webp' : 'male.webp');
        } elseif (substr($avatar, 0, 4) !== 'http') {
            $avatar = APP_URL . '/' . ltrim($avatar, '/');
        }
        
        $matchData = [
            'id' => $match['id'],
            'match_id' => $matchUserId,
            'request_id' => $isUserA ? $match['request_b_id'] : $match['request_a_id'],
            'user_request_id' => $isUserA ? $match['request_a_id'] : $match['request_b_id'],
            'user_name' => $isUserA ? $match['user_b_name'] : $match['user_a_name'],
            'profile_picture_url' => $avatar,
            'role' => strtoupper($isUserA ? $match['user_b_role'] : $match['user_a_role']),
            'gender' => $isUserA ? $match['user_b_gender'] : $match['user_a_gender'],
            'phone' => $isUserA ? $match['user_b_phone'] : $match['user_a_phone'],
            'current_region' => $isUserA ? $match['user_b_current_region'] : $match['user_a_current_region'],
            'current_circuit' => $isUserA ? $match['user_b_current_circuit'] : $match['user_a_current_circuit'],
            'current_school' => $isUserA ? $match['user_b_current_school'] : $match['user_a_current_school'],
            'desired_region' => $isUserA ? $match['user_b_desired_region'] : $match['user_a_desired_region'],
            'desired_circuit' => $isUserA ? $match['user_b_desired_circuit'] : $match['user_a_desired_circuit'],
            'desired_school' => $isUserA ? $match['user_b_desired_school'] : $match['user_a_desired_school'],
            'match_score' => (int)$match['total_score'],
            'phase_score' => (int)$match['phase_score'],
            'subject_score' => (int)$match['subject_score'],
            'location_score' => (int)$match['location_score'],
            'grade_score' => (int)$match['grade_score'],
            'match_quality' => $match['match_quality'],
            'is_perfect_match' => (int)$match['is_perfect_match'],
            'time_posted' => timeAgo($match['created_at']),
            'calculated_phases' => $calculatedPhases,
            'phase_grades' => $phaseGrades,
            'phase_subjects' => $phaseSubjects,
            'subjects' => implode(', ', $subjectsData),
            'grades' => implode(', ', $gradesData)
        ];
        
        $uniqueMatches[] = $matchData;
    }
    
    $canViewFull = PlanHelper::canViewFullMatch($userPlan);
    $isTeaser = !$canViewFull;
    
    // v3.1.1: Get threshold info for all plans (for upgrade messaging)
    $planThresholds = UnifiedMatchingEngine::getPlanThresholdInfo();
    
    echo json_encode([
        'success' => true,
        'data' => $uniqueMatches,
        'is_teaser' => $isTeaser,
        'total_matches' => count($uniqueMatches),
        'can_view_full' => $canViewFull,
        'plan' => $userPlan,
        'minimum_score' => $minScore,
        'view_stats' => $viewStats,
        'realtime_calculated' => $realtimeCalculated,
        'upgrade_required' => $isTeaser || ($viewStats['remaining'] === 0 && $viewStats['limit'] > 0),
        'system_status' => 'ok',
        'plan_thresholds' => $planThresholds,
        'threshold_info' => [
            'current_plan' => $userPlan,
            'current_threshold' => $minScore,
            'threshold_label' => $planThresholds[$userPlan]['label'] ?? "Matches ({$minScore}%+)",
            'upgrade_benefit' => $userPlan === 'free' 
                ? "Upgrade to unlock full profiles, messaging, and contact details"
                : ($userPlan === 'standard' ? "Upgrade to Premium for phone, WhatsApp, and escrow protection" : null)
        ],
        'debug_info' => [
            'user_id' => $userId,
            'user_phases' => $userPhases,
            'raw_matches_found' => count($matches),
            'filtered_matches' => count($uniqueMatches),
            'min_score_threshold' => $minScore
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Matches API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load matches',
        'error' => $e->getMessage(),
        'debug_trace' => $e->getTraceAsString(),
        'data' => [],
        'system_status' => 'error'
    ]);
}

/**
 * Canonical phase => valid grade range, IDENTICAL to PhaseSyncService::PHASE_GRADE_RANGES.
 * Reception ("R") is grade 0. This is the single source of truth for grade->phase
 * binning and MUST match the engine so the dashboard never contradicts the score.
 */
function canonicalPhaseRanges() {
    return [
        'Junior Primary'   => [0, 1, 2, 3],
        'Upper Primary'    => [4, 5, 6, 7],
        'Junior Secondary' => [8, 9, 10],
        'Senior Secondary' => [11, 12],
    ];
}

/** Fixed display order for the four teaching phases. */
function canonicalPhaseOrder($phase) {
    $order = [
        'junior primary'   => 1,
        'upper primary'    => 2,
        'junior secondary' => 3,
        'senior secondary' => 4,
    ];
    return $order[strtolower(trim($phase))] ?? 5;
}

/** Normalize any phase label (kebab/snake/case) to canonical Title Case. */
function canonicalPhaseLabel($phase) {
    $clean = strtolower(trim(str_replace(['-', '_'], ' ', (string)$phase)));
    $clean = preg_replace('/\s+/', ' ', $clean);
    return $clean === '' ? '' : ucwords($clean);
}

/**
 * Build phase-grouped teaching data for a user STRICTLY from the canonical
 * user_phase_assignments table - the same source the matching engine scores from.
 *
 * Returns:
 *   calculated_phases : ordered list of phase labels the user teaches
 *   phase_grades      : [phase => [int grades]]  (grouped, not flattened across phases)
 *   phase_subjects    : [phase => [subject names]]
 *   grades            : flat sorted distinct grade list (for the summary line)
 *   subjects          : flat sorted distinct subject list (for the summary line)
 */
function derivePhaseDataFromCanonical(PDO $pdo, $userId) {
    $result = [
        'calculated_phases' => [],
        'phase_grades'      => [],
        'phase_subjects'    => [],
        'grades'            => [],
        'subjects'          => [],
    ];

    try {
        $stmt = $pdo->prepare("
            SELECT upa.phase, upa.grade_level, s.name AS subject_name
            FROM user_phase_assignments upa
            LEFT JOIN subjects s ON upa.subject_id = s.id
            WHERE upa.user_id = ?
        ");
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return $result;
    }

    if (empty($rows)) {
        return $result;
    }

    $grades = [];       // phase => [int => int]
    $subjects = [];     // phase => [lowerName => DisplayName]
    $allGrades = [];
    $allSubjects = [];

    foreach ($rows as $r) {
        $phase = canonicalPhaseLabel($r['phase']);
        if ($phase === '') {
            continue;
        }
        if (!isset($grades[$phase]))   { $grades[$phase] = []; }
        if (!isset($subjects[$phase])) { $subjects[$phase] = []; }

        if ($r['grade_level'] !== null && $r['grade_level'] !== '') {
            $g = (int)$r['grade_level'];
            $grades[$phase][$g] = $g;
            $allGrades[$g] = $g;
        }
        $name = trim((string)($r['subject_name'] ?? ''));
        if ($name !== '') {
            $subjects[$phase][strtolower($name)] = $name;
            $allSubjects[strtolower($name)] = $name;
        }
    }

    // Order phases canonically (Junior Primary -> Senior Secondary).
    $phases = array_keys($grades + $subjects);
    usort($phases, function ($a, $b) {
        return canonicalPhaseOrder($a) <=> canonicalPhaseOrder($b);
    });

    foreach ($phases as $phase) {
        $result['calculated_phases'][] = $phase;
        $g = array_values($grades[$phase] ?? []);
        sort($g, SORT_NUMERIC);
        $result['phase_grades'][$phase] = $g;
        $s = array_values($subjects[$phase] ?? []);
        sort($s, SORT_NATURAL | SORT_FLAG_CASE);
        $result['phase_subjects'][$phase] = $s;
    }

    $flatGrades = array_values($allGrades);
    sort($flatGrades, SORT_NUMERIC);
    $result['grades'] = $flatGrades;

    $flatSubjects = array_values($allSubjects);
    sort($flatSubjects, SORT_NATURAL | SORT_FLAG_CASE);
    $result['subjects'] = $flatSubjects;

    return $result;
}

function timeAgo($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    return date('M j, Y', $time);
}

/**
 * Lightweight cached column-existence check so fallback queries never reference
 * a column that does not exist on this particular database generation.
 */
function matchColumnExists($pdo, $table, $column) {
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    try {
        $stmt = $pdo->prepare(
            "SELECT 1 FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1"
        );
        $stmt->execute([$table, $column]);
        return $cache[$key] = ($stmt->fetchColumn() !== false);
    } catch (Exception $e) {
        return $cache[$key] = false;
    }
}

function matchTableExists($pdo, $table) {
    static $cache = [];
    if (array_key_exists($table, $cache)) {
        return $cache[$table];
    }
    try {
        $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        return $cache[$table] = ($stmt->rowCount() > 0);
    } catch (Exception $e) {
        return $cache[$table] = false;
    }
}

/**
 * Resolve a user's teaching grades from every available source.
 * Order: user_phase_assignments.grade_level -> profiles.grades_taught /
 * teaching_grades. Returns a sorted list of distinct numeric grade levels.
 */
function getGradesFallback($pdo, $userId) {
    $grades = [];

    // 1) Canonical user_phase_assignments carries grade_level.
    if (matchTableExists($pdo, 'user_phase_assignments') && matchColumnExists($pdo, 'user_phase_assignments', 'grade_level')) {
        try {
            $stmt = $pdo->prepare("SELECT DISTINCT grade_level FROM user_phase_assignments WHERE user_id = ? AND grade_level IS NOT NULL ORDER BY grade_level");
            $stmt->execute([$userId]);
            $grades = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (Exception $e) { /* ignore */ }
    }

    // 2) Legacy profiles columns (grades_taught / teaching_grades) - typically a
    //    comma list or JSON array of grade numbers.
    if (empty($grades) && matchTableExists($pdo, 'profiles')) {
        $col = null;
        if (matchColumnExists($pdo, 'profiles', 'grades_taught')) {
            $col = 'grades_taught';
        } elseif (matchColumnExists($pdo, 'profiles', 'teaching_grades')) {
            $col = 'teaching_grades';
        }
        if ($col) {
            try {
                $stmt = $pdo->prepare("SELECT `$col` FROM profiles WHERE user_id = ? LIMIT 1");
                $stmt->execute([$userId]);
                $raw = (string)$stmt->fetchColumn();
                if ($raw !== '') {
                    preg_match_all('/\d+/', $raw, $m);
                    $grades = array_values(array_unique(array_map('intval', $m[0] ?? [])));
                    sort($grades);
                }
            } catch (Exception $e) { /* ignore */ }
        }
    }

    return $grades;
}

/**
 * Resolve a user's subjects from every available source.
 * Order: user_phase_assignments (subject_id -> subjects.name) ->
 * profiles.subjects (names) -> profiles.subjects_taught (names or comma IDs).
 * Returns a sorted list of distinct subject names.
 */
function getSubjectsFallback($pdo, $userId) {
    $subjects = [];

    // 1) user_phase_assignments joined to subjects.
    if (matchTableExists($pdo, 'user_phase_assignments') && matchColumnExists($pdo, 'user_phase_assignments', 'subject_id') && matchTableExists($pdo, 'subjects')) {
        try {
            $stmt = $pdo->prepare("
                SELECT DISTINCT s.name
                FROM user_phase_assignments upa
                JOIN subjects s ON upa.subject_id = s.id
                WHERE upa.user_id = ?
                ORDER BY s.name
            ");
            $stmt->execute([$userId]);
            $subjects = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (Exception $e) { /* ignore */ }
    }

    // 2) Legacy profiles columns.
    if (empty($subjects) && matchTableExists($pdo, 'profiles')) {
        $col = null;
        if (matchColumnExists($pdo, 'profiles', 'subjects')) {
            $col = 'subjects';
        } elseif (matchColumnExists($pdo, 'profiles', 'subjects_taught')) {
            $col = 'subjects_taught';
        }
        if ($col) {
            try {
                $stmt = $pdo->prepare("SELECT `$col` FROM profiles WHERE user_id = ? LIMIT 1");
                $stmt->execute([$userId]);
                $raw = trim((string)$stmt->fetchColumn());
                if ($raw !== '') {
                    // Could be JSON (["Maths","English"]), a comma list of names, or
                    // a comma list of numeric subject IDs that map to subjects.name.
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded)) {
                        $parts = $decoded;
                    } else {
                        $parts = array_map('trim', explode(',', $raw));
                    }
                    $parts = array_values(array_filter($parts, function ($v) { return $v !== '' && $v !== null; }));

                    // If the values are purely numeric, treat them as subject IDs.
                    $allNumeric = !empty($parts);
                    foreach ($parts as $p) {
                        if (!is_numeric($p)) { $allNumeric = false; break; }
                    }
                    if ($allNumeric && matchTableExists($pdo, 'subjects')) {
                        $ids = array_map('intval', $parts);
                        $placeholders = implode(',', array_fill(0, count($ids), '?'));
                        $stmt2 = $pdo->prepare("SELECT name FROM subjects WHERE id IN ($placeholders) ORDER BY name");
                        $stmt2->execute($ids);
                        $subjects = $stmt2->fetchAll(PDO::FETCH_COLUMN);
                    } else {
                        $subjects = $parts;
                    }
                }
            } catch (Exception $e) { /* ignore */ }
        }
    }

    return $subjects;
}
