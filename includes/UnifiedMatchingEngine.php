<?php
/**
 * UnifiedMatchingEngine - Single Source of Truth for Match Scoring
 * 
 * STANDARDIZED FORMULA v3.2.0:
 * 
 * REQUIREMENTS:
 * - Step 1: Role Match (EXACT - different roles = disqualified)
 * - Step 2: Subject Match (EXACT - Accounting=Accounting, Math=Math)
 * - Step 3: Phase Match (Exact = full, Adjacent = partial, Different = low)
 * - Step 4: Grade Match (Overlap scoring)
 * - Step 5: Location (Mutual = full, One-way = partial, None = low)
 * 
 * SCORING (graduated - NO disqualification except role mismatch):
 * - Subject Match: 40 points max (40%) - EXACT subject matching
 * - Phase Match: 25 points max (25%) - exact/adjacent/different
 * - Location: 20 points max (20%) - mutual/one-way/none
 * - Grade Match: 15 points max (15%)
 * 
 * TOTAL: 100 points maximum
 * MINIMUM STORAGE THRESHOLD: 50% (store more matches for discovery)
 * MINIMUM DISPLAY THRESHOLD: 65% (all plans see 65%+ matches)
 * 
 * KEY v3.2.0 FIX:
 * - NO MORE EARLY DISQUALIFICATION for subject/phase/grade/location
 * - Each factor contributes its score to the total
 * - Matches now appear based on TOTAL score, not individual criteria
 * - With 900 teachers, users will now see relevant matches
 * - All plans see 65%+ matches (Premium value = contact access)
 * 
 * @version 3.2.0
 * @author iTransfer System
 */

class UnifiedMatchingEngine {
    private $pdo;
    
    // Version identifier for API compatibility
    const FORMULA_VERSION = '3.2.0';
    
    // v3.1.0: STRICT Scoring weights per user requirements
    // Subject = 40%, Phase = 25%, Grade = 15%, Location = 20%
    const SUBJECT_MAX = 40;
    const PHASE_MAX = 25;
    const GRADE_MAX = 15;
    const LOCATION_MAX = 20;
    const TOTAL_MAX = 100;
    
    // Location sub-scores (within 20 points max)
    const MUTUAL_REGION_SWAP = 15;  // A wants B's region AND B wants A's region
    const CIRCUIT_MATCH_BONUS = 5;   // Same circuit within region
    const ONE_WAY_REGION_MATCH = 0;  // v3.1.0: One-way matches are NOT allowed anymore
    
    // v3.2.0: Fixed thresholds - Premium users should see MORE matches, not fewer
    // Store matches from 50% to support broader discovery
    const MIN_SCORE_TO_STORE = 50;
    
    // Plan-specific display thresholds - All plans see 55%+ minimum
    // v3.2.2 FIX: Lowered from 65% to 55% so legitimate "Good" matches (55-69%) are
    // visible. The badge counter previously used 40% while the dashboard list used 65%,
    // which caused the live bug where a user's badge showed matches (e.g. 4) but the
    // matches page was empty because their real matches scored 60% and 59%.
    // 55% aligns with the "good" quality classification floor (see getMatchQuality()).
    // Premium users get VALUE by seeing contact details, not by seeing fewer matches.
    const MIN_SCORE_FREE = 55;      // Free users see matches 55%+
    const MIN_SCORE_STANDARD = 55;  // Standard users see matches 55%+
    const MIN_SCORE_PREMIUM = 55;   // Premium users see matches 55%+ (PLUS contact details)
    
    // Default display threshold (for backward compatibility)
    const MIN_SCORE_TO_DISPLAY = 55;
    
    /**
     * Get the minimum score threshold for a given plan
     * @param string $plan User's subscription plan (free, standard, premium)
     * @return int Minimum score threshold for displaying matches
     */
    public static function getMinScoreForPlan($plan) {
        $plan = strtolower(trim($plan ?? 'free'));
        
        // v3.2.0: All plans now use 65% threshold - Premium value is contact access
        switch ($plan) {
            case 'premium':
            case 'enterprise':
                return self::MIN_SCORE_PREMIUM;  // 65%
            case 'standard':
            case 'basic':
                return self::MIN_SCORE_STANDARD; // 65%
            case 'free':
            default:
                return self::MIN_SCORE_FREE;     // 65%
        }
    }
    
    /**
     * Get display info for plan thresholds (for UI)
     * v3.2.0: All plans see 65%+ matches. Premium value is contact access, not fewer matches.
     */
    public static function getPlanThresholdInfo() {
        return [
            'free' => [
                'min_score' => self::MIN_SCORE_FREE,
                'label' => 'Matches (55%+)',
                'description' => 'See potential matches - upgrade to view contact details'
            ],
            'standard' => [
                'min_score' => self::MIN_SCORE_STANDARD,
                'label' => 'Matches (55%+)',
                'description' => 'See matches with messaging access'
            ],
            'premium' => [
                'min_score' => self::MIN_SCORE_PREMIUM,
                'label' => 'All Matches (55%+)',
                'description' => 'Full access with phone, WhatsApp, and escrow protection'
            ]
        ];
    }
    
    // Phase adjacency map - for partial scoring on adjacent phases
    private $adjacentPhases = [
        'junior primary' => ['upper primary'],
        'upper primary' => ['junior primary', 'junior secondary'],
        'junior secondary' => ['upper primary', 'senior secondary'],
        'senior secondary' => ['junior secondary']
    ];
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Normalize circuit name for comparison
     * Removes suffixes like "circuit", "cluster", "area" and normalizes whitespace
     */
    private function normalizeCircuitName($circuit) {
        if (empty($circuit)) return '';
        $circuit = strtolower(trim($circuit));
        $circuit = preg_replace('/\s+(circuit|cluster|area)$/i', '', $circuit);
        $circuit = preg_replace('/\s+/', ' ', $circuit);
        return trim($circuit);
    }
    
    /**
     * Get full user profile for matching
     * Enhanced to load phase data from multiple sources
     *
     * Fixed column names to use _id suffix (current_region_id instead of current_region)
     *
     * v2.3.2: ALWAYS extract grades/subjects from teaching_phases JSON first (authoritative source)
     * v2.4.0: Now fetches ALL active transfer requests to support multiple desired locations
     */
    public function getUserMatchProfile($userId) {
        try {
            // First get user and profile data
            $stmt = $this->pdo->prepare("
                SELECT
                    u.id,
                    u.name,
                    u.email,
                    u.role,
                    u.status,
                    u.approval_status,
                    p.primary_teaching_phase,
                    p.teaching_phases,
                    p.subjects_taught,
                    p.grades_taught
                FROM users u
                LEFT JOIN profiles p ON u.id = p.user_id
                WHERE u.id = ?
            ");
            $stmt->execute([$userId]);
            $profile = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$profile) {
                return null;
            }
            
            // Now get ALL active transfer requests for this user
            $stmt = $this->pdo->prepare("
                SELECT
                    tr.id as transfer_request_id,
                    tr.status as transfer_status,
                    tr.current_region_id as current_region,
                    tr.current_circuit_id as current_circuit,
                    tr.current_school_id as current_school,
                    tr.desired_region_id as desired_region,
                    tr.desired_circuit_id as desired_circuit,
                    tr.desired_school_id as desired_school,
                    cr.name as current_region_name,
                    dr.name as desired_region_name,
                    cc.name as current_circuit_name,
                    dc.name as desired_circuit_name,
                    cs.name as current_school_name,
                    ds.name as desired_school_name
                FROM transfer_requests tr
                LEFT JOIN regions cr ON tr.current_region_id = cr.id
                LEFT JOIN regions dr ON tr.desired_region_id = dr.id
                LEFT JOIN circuits cc ON tr.current_circuit_id = cc.id
                LEFT JOIN circuits dc ON tr.desired_circuit_id = dc.id
                LEFT JOIN schools cs ON tr.current_school_id = cs.id
                LEFT JOIN schools ds ON tr.desired_school_id = ds.id
                WHERE tr.user_id = ? AND tr.status = 'active'
                ORDER BY tr.created_at DESC
            ");
            $stmt->execute([$userId]);
            $transferRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Store all transfer requests for multi-location matching
            $profile['all_transfer_requests'] = $transferRequests;
            
            // For backward compatibility, also set the primary transfer request fields
            // Use the first (most recent) transfer request as the primary one
            if (!empty($transferRequests)) {
                $primary = $transferRequests[0];
                $profile['transfer_request_id'] = $primary['transfer_request_id'];
                $profile['transfer_status'] = $primary['transfer_status'];
                $profile['current_region'] = $primary['current_region'];
                $profile['current_circuit'] = $primary['current_circuit'];
                $profile['current_school'] = $primary['current_school'];
                $profile['desired_region'] = $primary['desired_region'];
                $profile['desired_circuit'] = $primary['desired_circuit'];
                $profile['desired_school'] = $primary['desired_school'];
                $profile['current_region_name'] = $primary['current_region_name'];
                $profile['desired_region_name'] = $primary['desired_region_name'];
                $profile['current_circuit_name'] = $primary['current_circuit_name'];
                $profile['desired_circuit_name'] = $primary['desired_circuit_name'];
                $profile['current_school_name'] = $primary['current_school_name'];
                $profile['desired_school_name'] = $primary['desired_school_name'];
                
                // Build arrays of all desired locations for matching
                $profile['all_desired_regions'] = array_unique(array_filter(array_column($transferRequests, 'desired_region')));
                $profile['all_desired_circuits'] = array_unique(array_filter(array_column($transferRequests, 'desired_circuit')));
                $profile['all_desired_region_names'] = array_unique(array_filter(array_column($transferRequests, 'desired_region_name')));
                $profile['all_desired_circuit_names'] = array_unique(array_filter(array_column($transferRequests, 'desired_circuit_name')));
            } else {
                $profile['transfer_request_id'] = null;
                $profile['transfer_status'] = null;
                $profile['current_region'] = null;
                $profile['current_circuit'] = null;
                $profile['current_school'] = null;
                $profile['desired_region'] = null;
                $profile['desired_circuit'] = null;
                $profile['desired_school'] = null;
                $profile['current_region_name'] = null;
                $profile['desired_region_name'] = null;
                $profile['current_circuit_name'] = null;
                $profile['desired_circuit_name'] = null;
                $profile['current_school_name'] = null;
                $profile['desired_school_name'] = null;
                $profile['all_desired_regions'] = [];
                $profile['all_desired_circuits'] = [];
                $profile['all_desired_region_names'] = [];
                $profile['all_desired_circuit_names'] = [];
            }
            
            // v2.5.1: CRITICAL FIX - Normalized tables are now the AUTHORITATIVE source
            // The teaching_phases JSON is often stale/corrupted and causes wrong matches
            // Always use user_grades, user_subjects tables for accurate data
            $this->enrichProfileFromNormalizedTables($profile, $userId);
            
            // Only fall back to JSON if normalized tables have no data (legacy users)
            if (empty($profile['subjects_taught']) || empty($profile['grades_taught'])) {
                $this->extractFromTeachingPhasesJSON($profile);
            }
            
            return $profile;
        } catch (Exception $e) {
            error_log("UnifiedMatchingEngine::getUserMatchProfile error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Extract grades and subjects from teaching_phases JSON
     * v2.5.1: This is now a FALLBACK only - normalized tables are authoritative
     * Only used for legacy users who don't have data in user_grades/user_subjects
     */
    private function extractFromTeachingPhasesJSON(&$profile) {
        if (empty($profile['teaching_phases'])) {
            return;
        }
        
        $teachingPhases = @json_decode($profile['teaching_phases'], true);
        if (!is_array($teachingPhases) || empty($teachingPhases)) {
            return;
        }
        
        // Set primary teaching phase if not set
        if (empty($profile['primary_teaching_phase'])) {
            $phaseNames = array_keys($teachingPhases);
            $profile['primary_teaching_phase'] = $phaseNames[0] ?? null;
        }
        
        // Extract ALL subjects and grades from the JSON structure
        $allSubjects = [];
        $allGrades = [];
        
        foreach ($teachingPhases as $phaseName => $phaseData) {
            if (isset($phaseData['subjects']) && is_array($phaseData['subjects'])) {
                $allSubjects = array_merge($allSubjects, $phaseData['subjects']);
            }
            if (isset($phaseData['grades']) && is_array($phaseData['grades'])) {
                $allGrades = array_merge($allGrades, $phaseData['grades']);
            }
        }
        
        // ALWAYS override flat fields with JSON data (JSON is authoritative)
        if (!empty($allSubjects)) {
            $profile['subjects_taught'] = implode(',', array_unique($allSubjects));
        }
        if (!empty($allGrades)) {
            // Sort grades numerically for consistency
            $uniqueGrades = array_unique($allGrades);
            sort($uniqueGrades, SORT_NUMERIC);
            $profile['grades_taught'] = implode(',', $uniqueGrades);
        }
    }
    
    /**
     * Enrich profile data from normalized tables (user_phase_assignments, user_subjects, user_grades)
     * v2.6.0 CRITICAL FIX: Normalized tables are the AUTHORITATIVE source
     * ALWAYS use data from user_subjects and user_grades - NEVER use stale profiles table data
     */
    private function enrichProfileFromNormalizedTables(&$profile, $userId) {
        try {
            // Get phases from user_phase_assignments
            $stmt = $this->pdo->prepare("
                SELECT DISTINCT upa.phase 
                FROM user_phase_assignments upa 
                WHERE upa.user_id = ? 
                ORDER BY upa.is_primary_assignment DESC
            ");
            $stmt->execute([$userId]);
            $phases = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            if (!empty($phases)) {
                $profile['primary_teaching_phase'] = $phases[0]; // First is primary
                $profile['all_phases'] = $phases; // Store all phases for matching
            }

            // v3.4.0 PHASE-GROUPED source of truth.
            // Build phase => { subjects:[names], grades:[ints] } directly from
            // user_phase_assignments so each subject/grade stays associated with the
            // phase it belongs to. This is what lets the engine treat
            // "Mathematics in Upper Primary" and "Accounting in Junior Secondary" as
            // distinct, instead of flattening everything into one global set.
            $profile['phase_groups'] = $this->loadPhaseGroups($userId);
            
            // v2.6.0: ALWAYS get subjects from user_subjects - this is the AUTHORITATIVE source
            // The profiles.subjects_taught column is often stale/incorrect
            $stmt = $this->pdo->prepare("
                SELECT DISTINCT s.name 
                FROM user_subjects us 
                JOIN subjects s ON us.subject_id = s.id 
                WHERE us.user_id = ?
                ORDER BY s.name
            ");
            $stmt->execute([$userId]);
            $subjects = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            if (!empty($subjects)) {
                // ALWAYS override - normalized tables are authoritative
                $profile['subjects_taught'] = implode(',', $subjects);
            } else {
                // No subjects in normalized table - clear any stale data
                $profile['subjects_taught'] = '';
            }
            
            // v2.6.0: ALWAYS get grades from user_grades - this is the AUTHORITATIVE source
            // The profiles.grades_taught column is often stale/incorrect
            $stmt = $this->pdo->prepare("
                SELECT DISTINCT ug.grade_level 
                FROM user_grades ug 
                WHERE ug.user_id = ?
                ORDER BY ug.grade_level
            ");
            $stmt->execute([$userId]);
            $grades = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            if (!empty($grades)) {
                // ALWAYS override - normalized tables are authoritative
                $profile['grades_taught'] = implode(',', $grades);
            } else {
                // No grades in normalized table - clear any stale data
                $profile['grades_taught'] = '';
            }
            
        } catch (Exception $e) {
            error_log("UnifiedMatchingEngine::enrichProfileFromNormalizedTables error for user $userId: " . $e->getMessage());
        }
    }
    
    /**
     * Calculate match score between two users
     * v3.1.0: STRICT matching - Subject, Phase, Grade, and Location ALL must match
     * Returns detailed breakdown with all scoring components
     */
    public function calculateMatchScore($userA, $userB, $returnDebug = false) {
        $debug = [
            'formula_version' => '3.2.0 - Proportional Overlap (Subject 40% + Phase 25% + Grade 15% + Location 20%)',
            'timestamp' => date('Y-m-d H:i:s'),
            'max_scores' => [
                'subject' => self::SUBJECT_MAX,
                'phase' => self::PHASE_MAX,
                'grade' => self::GRADE_MAX,
                'location' => self::LOCATION_MAX,
                'total' => self::TOTAL_MAX
            ]
        ];
        
        // STEP 1: Role Check (REQUIRED - EXACT match)
        $roleA = strtolower(trim($userA['role'] ?? ''));
        $roleB = strtolower(trim($userB['role'] ?? ''));
        $roleMatch = ($roleA === $roleB);
        
        $debug['step_1_role_check'] = [
            'user_a_role' => $roleA,
            'user_b_role' => $roleB,
            'passed' => $roleMatch
        ];
        
        if (!$roleMatch) {
            return [
                'total_score' => 0,
                'location_score' => 0,
                'phase_score' => 0,
                'grade_score' => 0,
                'subject_score' => 0,
                'is_mutual' => false,
                'match_quality' => 'disqualified',
                'disqualified' => true,
                'disqualified_reason' => "Role mismatch: {$userA['role']} vs {$userB['role']}",
                'debug' => $returnDebug ? $debug : null
            ];
        }
        
        // STEP 1.5: SCHOOL EXCLUSION RULE (v3.3.0)
        // Two educators who CURRENTLY work at the SAME school are not a meaningful
        // transfer opportunity - they are already colleagues at the same institution.
        // This applies regardless of how well subjects/grades/phases align, because the
        // purpose of the platform is to help educators move BETWEEN schools, not to pair
        // up people who are already at the same school. Matching within the same region
        // (different schools) is still allowed - the restriction is school-level only.
        $schoolA = trim((string)($userA['current_school'] ?? ''));
        $schoolB = trim((string)($userB['current_school'] ?? ''));
        $sameSchool = ($schoolA !== '' && $schoolB !== '' && $schoolA === $schoolB);
        $debug['step_1_5_school_exclusion'] = [
            'user_a_current_school' => $schoolA,
            'user_b_current_school' => $schoolB,
            'same_school' => $sameSchool
        ];
        if ($sameSchool) {
            return [
                'total_score' => 0,
                'location_score' => 0,
                'phase_score' => 0,
                'grade_score' => 0,
                'subject_score' => 0,
                'is_mutual' => false,
                'match_quality' => 'disqualified',
                'disqualified' => true,
                'disqualified_reason' => "Same school: both educators currently work at the same school (id {$schoolA}) - not a valid transfer opportunity",
                'debug' => $returnDebug ? $debug : null
            ];
        }
        
        // Check if this is a support staff role (subjects/phase/grades don't apply)
        $supportStaffRoles = ['secretary', 'cleaner', 'clerk', 'catering_matron', 'chief_matron', 'household_matron', 'childcare_matron'];
        $isSupportStaff = in_array($roleA, $supportStaffRoles);
        
        // v3.4.0 PHASE-GROUPED PATH (primary, source-of-truth):
        // When BOTH educators have normalized phase assignments, score subjects and
        // grades WITHIN their shared phase(s) and pick the strongest valid
        // phase-subject-grade combination. This is the matching path the platform must
        // use so multi-phase teachers are compared correctly and subjects/grades are
        // never matched across different phases.
        $groupsA = $userA['phase_groups'] ?? [];
        $groupsB = $userB['phase_groups'] ?? [];
        $usePhaseGrouped = !$isSupportStaff
            && is_array($groupsA) && is_array($groupsB)
            && !empty($groupsA) && !empty($groupsB);

        $phaseBreakdown = null;
        $bestPhase = null;

        if ($usePhaseGrouped) {
            $grouped = $this->calculatePhaseGroupedScore($groupsA, $groupsB);
            $phaseBreakdown = $grouped['phase_breakdown'];
            $bestPhase = $grouped['best_phase'];

            $subjectResult = [
                'score' => $grouped['subject_score'],
                'explanation' => $grouped['explanation'],
                'disqualified' => false,
                'debug' => ['method' => 'phase_grouped', 'phase_breakdown' => $grouped['phase_breakdown']]
            ];
            $phaseResult = [
                'score' => $grouped['phase_score'],
                'explanation' => $grouped['explanation'],
                'disqualified' => false,
                'debug' => ['method' => 'phase_grouped', 'best_phase' => $grouped['best_phase']]
            ];
            $gradeResult = [
                'score' => $grouped['grade_score'],
                'explanation' => $grouped['explanation'],
                'disqualified' => false,
                'debug' => ['method' => 'phase_grouped']
            ];

            $debug['step_2_subjects'] = $subjectResult['debug'];
            $debug['step_3_phase'] = $phaseResult['debug'];
            $debug['step_4_grades'] = $gradeResult['debug'];
            $debug['phase_grouped'] = $grouped;
        } else {
            // FALLBACK PATH (legacy users without normalized phase assignments):
            // use the flattened subjects_taught / grades_taught fields. This keeps
            // legacy/support-staff profiles working until the repair tool rebuilds
            // their phase assignments.

            // STEP 2: Subject Check - v3.2.0: EXACT subject matching with graduated scoring
            $subjectResult = $this->calculateSubjectScoreStrict(
                $userA['subjects_taught'], 
                $userB['subjects_taught'],
                $isSupportStaff
            );
            $debug['step_2_subjects'] = $subjectResult['debug'];
            
            // STEP 3: Phase Check - evaluate ALL phases the educators teach
            $phasesA = !empty($userA['all_phases']) ? $userA['all_phases'] : array_filter([$userA['primary_teaching_phase'] ?? null]);
            $phasesB = !empty($userB['all_phases']) ? $userB['all_phases'] : array_filter([$userB['primary_teaching_phase'] ?? null]);
            $phaseResult = $this->calculatePhaseScoreStrict(
                $phasesA, 
                $phasesB,
                $isSupportStaff
            );
            $debug['step_3_phase'] = $phaseResult['debug'];
            
            // STEP 4: Grade Check - v3.2.0: Graduated scoring for grade overlap
            $gradeResult = $this->calculateGradeScoreStrict(
                $userA['grades_taught'], 
                $userB['grades_taught'],
                $isSupportStaff
            );
            $debug['step_4_grades'] = $gradeResult['debug'];
        }
        
        // STEP 5: Location Check - v3.2.0: Mutual, one-way, and no-match all get scores
        $locationResult = $this->calculateLocationScoreStrict($userA, $userB);
        $debug['step_5_location'] = $locationResult['debug'];
        // v3.2.0: No early disqualification
        // ALL CHECKS PASSED - Calculate total score
        // v3.1.0: Subject 40% + Phase 25% + Grade 15% + Location 20% = 100%
        $totalScore = $subjectResult['score'] + $phaseResult['score'] + 
                      $gradeResult['score'] + $locationResult['score'];
        
        // Determine match quality
        $matchQuality = $this->getMatchQuality($totalScore);
        
        $debug['final_result'] = [
            'subject_score' => $subjectResult['score'],
            'phase_score' => $phaseResult['score'],
            'grade_score' => $gradeResult['score'],
            'location_score' => $locationResult['score'],
            'total_score' => $totalScore,
            'match_quality' => $matchQuality,
            'is_mutual' => $locationResult['is_mutual'],
            'meets_threshold' => $totalScore >= self::MIN_SCORE_TO_DISPLAY
        ];
        
        return [
            'total_score' => $totalScore,
            'subject_score' => $subjectResult['score'],
            'phase_score' => $phaseResult['score'],
            'grade_score' => $gradeResult['score'],
            'location_score' => $locationResult['score'],
            'is_mutual' => $locationResult['is_mutual'],
            'match_quality' => $matchQuality,
            'disqualified' => false,
            'meets_display_threshold' => $totalScore >= self::MIN_SCORE_TO_DISPLAY,
            'phase_grouped' => $usePhaseGrouped,
            'best_phase' => $bestPhase,
            'phase_breakdown' => $phaseBreakdown,
            'explanation' => [
                'role' => "PASSED: Same role ({$userA['role']})",
                'subject' => $subjectResult['explanation'],
                'phase' => $phaseResult['explanation'],
                'grade' => $gradeResult['explanation'],
                'location' => $locationResult['explanation']
            ],
            'debug' => $returnDebug ? $debug : null
        ];
    }
    
    /**
     * v3.2.0: EXACT Subject Score (40 points max)
     * EXACT matching only - Accounting matches Accounting, Math matches Math
     * No related subject matching - but does NOT disqualify, just gives low score
     */
    private function calculateSubjectScoreStrict($subjectsA, $subjectsB, $isSupportStaff = false) {
        // Support staff don't need subject matching
        if ($isSupportStaff) {
            return [
                'score' => self::SUBJECT_MAX,
                'explanation' => 'Support staff - subjects N/A (full points)',
                'disqualified' => false,
                'debug' => ['reason' => 'support_staff', 'max_points' => self::SUBJECT_MAX]
            ];
        }
        
        // v3.2.0 ACCURACY FIX: Missing/unverifiable subject data scores 0 (no inflation).
        // We cannot claim compatibility for data we don't have.
        if (empty($subjectsA) || empty($subjectsB)) {
            return [
                'score' => 0,
                'explanation' => 'Subject data incomplete - cannot verify compatibility',
                'disqualified' => false,
                'debug' => ['max_points' => self::SUBJECT_MAX, 'score' => 0, 'reason' => 'missing_data']
            ];
        }
        
        // Normalize subjects (case-insensitive, de-duplicated)
        $subjectsArrayA = array_values(array_unique(array_map('strtolower', array_filter(array_map('trim', explode(',', $subjectsA))))));
        $subjectsArrayB = array_values(array_unique(array_map('strtolower', array_filter(array_map('trim', explode(',', $subjectsB))))));
        
        if (empty($subjectsArrayA) || empty($subjectsArrayB)) {
            return [
                'score' => 0,
                'explanation' => 'Subject data incomplete - cannot verify compatibility',
                'disqualified' => false,
                'debug' => ['max_points' => self::SUBJECT_MAX, 'score' => 0, 'reason' => 'empty_arrays']
            ];
        }
        
        // Find EXACT common subjects (Accounting=Accounting, Math=Math)
        $commonSubjects = array_values(array_intersect($subjectsArrayA, $subjectsArrayB));
        
        // v3.2.0 ACCURACY FIX: Mathematical overlap (Jaccard index) instead of fixed tiers.
        // overlap = |A ∩ B| / |A ∪ B|  -> prevents inflated scores when only 1 of many subjects is shared.
        $unionCount = count(array_unique(array_merge($subjectsArrayA, $subjectsArrayB)));
        $overlapRatio = $unionCount > 0 ? (count($commonSubjects) / $unionCount) : 0;
        $score = (int) round(self::SUBJECT_MAX * $overlapRatio);
        
        if (count($commonSubjects) === 0) {
            $explanation = 'No common subjects taught';
        } else {
            $explanation = "Subject overlap " . round($overlapRatio * 100, 1) . "%: " . implode(', ', $commonSubjects);
        }
        
        return [
            'score' => $score,
            'explanation' => $explanation,
            'disqualified' => false,
            'debug' => [
                'max_points' => self::SUBJECT_MAX,
                'score' => $score,
                'subjects_a' => $subjectsArrayA,
                'subjects_b' => $subjectsArrayB,
                'common_subjects' => $commonSubjects,
                'union_count' => $unionCount,
                'overlap_ratio' => round($overlapRatio, 3),
                'method' => 'jaccard (intersection / union)'
            ]
        ];
    }
    
    /**
     * v3.2.0 ACCURACY FIX: Multi-phase aware Phase Score (25 points max)
     * Accepts arrays of phases (a teacher may teach across several phases).
     * - Any shared phase => proportional score based on overlap (Jaccard).
     * - No shared phase but adjacent phases exist => partial score.
     * - No relationship => 0.
     * NEVER disqualifies - just contributes its weighted score.
     */
    private function calculatePhaseScoreStrict($phasesA, $phasesB, $isSupportStaff = false) {
        // Support staff don't need phase matching
        if ($isSupportStaff) {
            return [
                'score' => self::PHASE_MAX,
                'explanation' => 'Support staff - phase N/A (full points)',
                'disqualified' => false,
                'debug' => ['reason' => 'support_staff', 'max_points' => self::PHASE_MAX]
            ];
        }
        
        // Normalize to arrays (accept legacy string input as well)
        if (!is_array($phasesA)) { $phasesA = $phasesA !== null && $phasesA !== '' ? [$phasesA] : []; }
        if (!is_array($phasesB)) { $phasesB = $phasesB !== null && $phasesB !== '' ? [$phasesB] : []; }
        
        $normalize = function($p) {
            return strtolower(trim(str_replace('-', ' ', (string)$p)));
        };
        $phasesA = array_values(array_unique(array_filter(array_map($normalize, $phasesA))));
        $phasesB = array_values(array_unique(array_filter(array_map($normalize, $phasesB))));
        
        // v3.2.0 ACCURACY FIX: Missing phase data scores 0 (no inflation)
        if (empty($phasesA) || empty($phasesB)) {
            return [
                'score' => 0,
                'explanation' => 'Phase data incomplete - cannot verify compatibility',
                'disqualified' => false,
                'debug' => ['max_points' => self::PHASE_MAX, 'score' => 0, 'reason' => 'missing_data']
            ];
        }
        
        // Direct overlap of phases taught
        $commonPhases = array_values(array_intersect($phasesA, $phasesB));
        
        if (!empty($commonPhases)) {
            // Proportional to how much the two phase-sets overlap (Jaccard index)
            $unionCount = count(array_unique(array_merge($phasesA, $phasesB)));
            $overlapRatio = $unionCount > 0 ? (count($commonPhases) / $unionCount) : 0;
            $score = (int) round(self::PHASE_MAX * $overlapRatio);
            // Guarantee a meaningful floor when at least one phase is genuinely shared
            if ($score < 15) { $score = 15; }
            return [
                'score' => $score,
                'explanation' => "Shared phase(s): " . implode(', ', array_map('ucwords', $commonPhases)),
                'disqualified' => false,
                'debug' => [
                    'max_points' => self::PHASE_MAX,
                    'score' => $score,
                    'phases_a' => $phasesA,
                    'phases_b' => $phasesB,
                    'common_phases' => $commonPhases,
                    'overlap_ratio' => round($overlapRatio, 3),
                    'match_type' => 'shared'
                ]
            ];
        }
        
        // No direct overlap - check for adjacency between any phase pair
        foreach ($phasesA as $pa) {
            $adjacent = $this->adjacentPhases[$pa] ?? [];
            foreach ($phasesB as $pb) {
                if (in_array($pb, $adjacent)) {
                    return [
                        'score' => 10,
                        'explanation' => "Adjacent phases: " . ucwords($pa) . " & " . ucwords($pb),
                        'disqualified' => false,
                        'debug' => [
                            'max_points' => self::PHASE_MAX,
                            'score' => 10,
                            'phases_a' => $phasesA,
                            'phases_b' => $phasesB,
                            'match_type' => 'adjacent'
                        ]
                    ];
                }
            }
        }
        
        // No shared or adjacent phases
        return [
            'score' => 0,
            'explanation' => "Different phases: [" . implode(', ', $phasesA) . "] vs [" . implode(', ', $phasesB) . "]",
            'disqualified' => false,
            'debug' => [
                'max_points' => self::PHASE_MAX,
                'score' => 0,
                'phases_a' => $phasesA,
                'phases_b' => $phasesB,
                'match_type' => 'different'
            ]
        ];
    }
    
    /**
     * v3.2.0: Enhanced Grade Score (15 points max)
     * v3.2.0: NO LONGER DISQUALIFIES - gives reduced score instead
     */
    private function calculateGradeScoreStrict($gradesA, $gradesB, $isSupportStaff = false) {
        // Support staff don't need grade matching
        if ($isSupportStaff) {
            return [
                'score' => self::GRADE_MAX,
                'explanation' => 'Support staff - grades N/A (full points)',
                'disqualified' => false,
                'debug' => ['reason' => 'support_staff', 'max_points' => self::GRADE_MAX]
            ];
        }
        
        // v3.2.0 ACCURACY FIX: Missing grade data scores 0 (no inflation)
        if (empty($gradesA) || empty($gradesB)) {
            return [
                'score' => 0,
                'explanation' => 'Grade data incomplete - cannot verify compatibility',
                'disqualified' => false,
                'debug' => ['max_points' => self::GRADE_MAX, 'score' => 0, 'reason' => 'missing_data']
            ];
        }
        
        $gradesArrayA = array_values(array_unique(array_filter(array_map('trim', explode(',', $gradesA)))));
        $gradesArrayB = array_values(array_unique(array_filter(array_map('trim', explode(',', $gradesB)))));
        
        if (empty($gradesArrayA) || empty($gradesArrayB)) {
            return [
                'score' => 0,
                'explanation' => 'Grade data incomplete - cannot verify compatibility',
                'disqualified' => false,
                'debug' => ['max_points' => self::GRADE_MAX, 'score' => 0, 'reason' => 'empty_arrays']
            ];
        }
        
        $commonGrades = array_values(array_intersect($gradesArrayA, $gradesArrayB));
        
        // v3.2.0 ACCURACY FIX: Mathematical overlap (Jaccard) = |A ∩ B| / |A ∪ B|
        $unionCount = count(array_unique(array_merge($gradesArrayA, $gradesArrayB)));
        $overlapRatio = $unionCount > 0 ? (count($commonGrades) / $unionCount) : 0;
        $score = (int) round(self::GRADE_MAX * $overlapRatio);
        
        if (count($commonGrades) === 0) {
            $explanation = 'No common grades taught';
        } else {
            $explanation = "Grade overlap " . round($overlapRatio * 100, 1) . "%: " . implode(', ', $commonGrades);
        }
        
        return [
            'score' => $score,
            'explanation' => $explanation,
            'disqualified' => false,
            'debug' => [
                'max_points' => self::GRADE_MAX,
                'score' => $score,
                'grades_a' => $gradesArrayA,
                'grades_b' => $gradesArrayB,
                'common_grades' => $commonGrades,
                'union_count' => $unionCount,
                'overlap_ratio' => round($overlapRatio, 3),
                'method' => 'jaccard (intersection / union)'
            ]
        ];
    }
    
    /**
     * v3.4.0: Normalize a phase label to canonical Title Case ("upper-primary" -> "Upper Primary").
     */
    private function canonicalPhase($phase) {
        $clean = strtolower(trim(str_replace(['-', '_'], ' ', (string)$phase)));
        $clean = preg_replace('/\s+/', ' ', $clean);
        return $clean === '' ? '' : ucwords($clean);
    }

    /**
     * v3.4.0: Load a user's phase-grouped teaching profile from user_phase_assignments.
     * Returns [ 'Upper Primary' => ['subjects' => ['mathematics'], 'grades' => [4,5,6,7]], ... ].
     * Subjects are lowercased for matching; grades are integers (Reception = 0).
     */
    private function loadPhaseGroups($userId) {
        $groups = [];
        try {
            $stmt = $this->pdo->prepare("
                SELECT upa.phase, s.name AS subject_name, upa.grade_level
                FROM user_phase_assignments upa
                LEFT JOIN subjects s ON upa.subject_id = s.id
                WHERE upa.user_id = ?
            ");
            $stmt->execute([$userId]);
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $phase = $this->canonicalPhase($r['phase']);
                if ($phase === '') {
                    continue;
                }
                if (!isset($groups[$phase])) {
                    $groups[$phase] = ['subjects' => [], 'grades' => []];
                }
                $subj = strtolower(trim((string)($r['subject_name'] ?? '')));
                if ($subj !== '') {
                    $groups[$phase]['subjects'][$subj] = $subj;
                }
                if ($r['grade_level'] !== null && $r['grade_level'] !== '') {
                    $g = (int)$r['grade_level'];
                    $groups[$phase]['grades'][$g] = $g;
                }
            }
            foreach ($groups as $p => &$g) {
                $g['subjects'] = array_values($g['subjects']);
                sort($g['grades']);
                $g['grades'] = array_values($g['grades']);
            }
            unset($g);
        } catch (Exception $e) {
            error_log("UnifiedMatchingEngine::loadPhaseGroups error for user $userId: " . $e->getMessage());
        }
        return $groups;
    }

    /**
     * v3.4.0 PHASE-GROUPED scoring (Subject 40 + Phase 25 + Grade 15 of the 100).
     *
     * Evaluates subjects and grades WITHIN the same phase, and for multi-phase
     * educators selects the strongest shared phase-subject-grade combination.
     * Subjects/grades can NEVER match across different phases, which prevents the
     * platform from assuming e.g. that teaching Accounting in Junior Secondary
     * makes someone compatible with Accounting in Senior Secondary.
     *
     * @param array $groupsA phase => ['subjects'=>[names], 'grades'=>[ints]]
     * @param array $groupsB same shape
     * @return array { subject_score, phase_score, grade_score, best_phase, phase_breakdown, explanation }
     */
    private function calculatePhaseGroupedScore($groupsA, $groupsB) {
        $phasesA = array_keys($groupsA);
        $phasesB = array_keys($groupsB);

        $lcA = array_map('strtolower', $phasesA);
        $lcB = array_map('strtolower', $phasesB);
        $sharedLc = array_values(array_intersect($lcA, $lcB));
        $unionLc  = array_values(array_unique(array_merge($lcA, $lcB)));

        $breakdown = [];
        $best = null; // strongest shared phase combination

        foreach ($groupsA as $phaseLabelA => $dataA) {
            $lc = strtolower($phaseLabelA);
            if (!in_array($lc, $sharedLc, true)) {
                continue;
            }

            // Resolve the matching B group for the same phase (case-insensitive).
            $dataB = null;
            foreach ($groupsB as $phaseLabelB => $gb) {
                if (strtolower($phaseLabelB) === $lc) { $dataB = $gb; break; }
            }
            if ($dataB === null) {
                continue;
            }

            $subjA = array_map('strtolower', $dataA['subjects'] ?? []);
            $subjB = array_map('strtolower', $dataB['subjects'] ?? []);
            $commonSubjects = array_values(array_intersect($subjA, $subjB));
            $subjUnion = count(array_unique(array_merge($subjA, $subjB)));
            $subjectOverlap = $subjUnion > 0 ? (count($commonSubjects) / $subjUnion) : 0;

            $gradeA = array_map('intval', $dataA['grades'] ?? []);
            $gradeB = array_map('intval', $dataB['grades'] ?? []);
            $commonGrades = array_values(array_intersect($gradeA, $gradeB));
            $gradeUnion = count(array_unique(array_merge($gradeA, $gradeB)));
            $gradeOverlap = $gradeUnion > 0 ? (count($commonGrades) / $gradeUnion) : 0;

            $breakdown[] = [
                'phase'           => $phaseLabelA,
                'common_subjects' => $commonSubjects,
                'subject_overlap' => round($subjectOverlap, 3),
                'common_grades'   => $commonGrades,
                'grade_overlap'   => round($gradeOverlap, 3),
            ];

            // Pick the best combination: subject overlap weighted above grade overlap.
            $rank = ($subjectOverlap * 2) + $gradeOverlap;
            if ($best === null || $rank > $best['rank']) {
                $best = [
                    'rank'            => $rank,
                    'phase'           => $phaseLabelA,
                    'subject_overlap' => $subjectOverlap,
                    'grade_overlap'   => $gradeOverlap,
                    'common_subjects' => $commonSubjects,
                    'common_grades'   => $commonGrades,
                ];
            }
        }

        // Phase score: Jaccard of the phase SETS, with a meaningful floor when shared.
        $phaseScore = 0;
        if (!empty($sharedLc)) {
            $phaseScore = (int) round(self::PHASE_MAX * (count($sharedLc) / max(1, count($unionLc))));
            if ($phaseScore < 15) { $phaseScore = 15; }
        } else {
            // No shared phase: give a small adjacency credit only. Subjects and grades
            // remain 0 because they cannot legitimately match across different phases.
            foreach ($lcA as $pa) {
                $adjacent = $this->adjacentPhases[$pa] ?? [];
                foreach ($lcB as $pb) {
                    if (in_array($pb, $adjacent, true)) { $phaseScore = 10; break 2; }
                }
            }
        }

        $subjectScore = $best ? (int) round(self::SUBJECT_MAX * $best['subject_overlap']) : 0;
        $gradeScore   = $best ? (int) round(self::GRADE_MAX * $best['grade_overlap'])   : 0;

        if ($best && !empty($best['common_subjects'])) {
            $explanation = "Best shared phase: {$best['phase']} - subjects [" . implode(', ', $best['common_subjects']) . "]";
            if (!empty($best['common_grades'])) {
                $explanation .= ", grades [" . implode(', ', $best['common_grades']) . "]";
            }
        } elseif (!empty($sharedLc)) {
            $explanation = "Shared phase(s) but no common subject within the same phase";
        } else {
            $explanation = "No shared teaching phase - subjects/grades cannot match across phases";
        }

        return [
            'subject_score'   => $subjectScore,
            'phase_score'     => $phaseScore,
            'grade_score'     => $gradeScore,
            'best_phase'      => $best['phase'] ?? null,
            'phase_breakdown' => $breakdown,
            'explanation'     => $explanation,
        ];
    }

    /**
     * v3.2.0: Enhanced Location Score (20 points max)
     * - Perfect mutual swap: 20 points
     * - One-way match: 10 points
     * - No match: 5 points (still allows match with strong other factors)
     * v3.2.0: NO LONGER DISQUALIFIES - one-way matches are valid
     */
    private function calculateLocationScoreStrict($userA, $userB) {
        // Get all desired regions for both users (supports multiple transfer requests)
        $aDesiredRegions = $userA['all_desired_regions'] ?? [$userA['desired_region']];
        $bDesiredRegions = $userB['all_desired_regions'] ?? [$userB['desired_region']];
        
        // Filter out null/empty values
        $aDesiredRegions = array_filter($aDesiredRegions);
        $bDesiredRegions = array_filter($bDesiredRegions);
        
        // Check for perfect mutual swap (A wants B's region AND B wants A's region)
        $aWantsBRegion = in_array($userB['current_region'], $aDesiredRegions);
        $bWantsARegion = in_array($userA['current_region'], $bDesiredRegions);
        
        // Check for circuit-level precision
        $aDesiredCircuits = $userA['all_desired_circuits'] ?? [$userA['desired_circuit']];
        $bDesiredCircuits = $userB['all_desired_circuits'] ?? [$userB['desired_circuit']];
        $aDesiredCircuits = array_filter($aDesiredCircuits);
        $bDesiredCircuits = array_filter($bDesiredCircuits);
        
        $aWantsBCircuit = !empty($userB['current_circuit']) && in_array($userB['current_circuit'], $aDesiredCircuits);
        $bWantsACircuit = !empty($userA['current_circuit']) && in_array($userA['current_circuit'], $bDesiredCircuits);
        
        // v3.2.0: Calculate score based on match quality (no disqualification)
        $score = 0;
        $explanation = '';
        $isMutual = false;
        
        if ($aWantsBRegion && $bWantsARegion) {
            // v3.2.0 ACCURACY FIX: Perfect mutual region swap = FULL location points (20).
            // A mutual transfer is the strongest possible location match.
            $score = self::LOCATION_MAX; // 20 points
            $isMutual = true;
            $explanation = "Perfect mutual swap: {$userA['current_region_name']} ↔ {$userB['current_region_name']}";
            
            if ($aWantsBCircuit && $bWantsACircuit) {
                $explanation .= " (exact circuit match)";
            }
        } elseif ($aWantsBRegion || $bWantsARegion) {
            // One-way match - partial score (v3.2.0: NO LONGER DISQUALIFIES)
            $score = 10;
            if ($aWantsBRegion) {
                $explanation = "One-way: {$userA['name']} wants {$userB['current_region_name']}";
            } else {
                $explanation = "One-way: {$userB['name']} wants {$userA['current_region_name']}";
            }
            
            // Partial circuit bonus for one-way
            if ($aWantsBCircuit || $bWantsACircuit) {
                $score += 3;
                $explanation .= " + partial circuit";
            }
        } else {
            // v3.2.0 ACCURACY FIX: No location compatibility = 0 points (no inflation).
            $score = 0;
            $explanation = "No mutual location compatibility";
        }
        
        return [
            'score' => min($score, self::LOCATION_MAX),
            'explanation' => $explanation,
            'is_mutual' => $isMutual,
            'disqualified' => false, // v3.2.0: NEVER DISQUALIFIES
            'debug' => [
                'max_points' => self::LOCATION_MAX,
                'score' => min($score, self::LOCATION_MAX),
                'a_current_region' => $userA['current_region_name'] ?? 'Unknown',
                'a_desired_regions' => $userA['all_desired_region_names'] ?? [$userA['desired_region_name'] ?? 'Unknown'],
                'b_current_region' => $userB['current_region_name'] ?? 'Unknown',
                'b_desired_regions' => $userB['all_desired_region_names'] ?? [$userB['desired_region_name'] ?? 'Unknown'],
                'a_wants_b_region' => $aWantsBRegion,
                'b_wants_a_region' => $bWantsARegion,
                'a_wants_b_circuit' => $aWantsBCircuit,
                'b_wants_a_circuit' => $bWantsACircuit,
                'is_mutual' => $isMutual
            ]
        ];
    }
    
    /**
     * Calculate Location Score (50 points max)
     * - Perfect mutual region swap: 35 points
     * - Circuit match bonus: +15 points
     * - One-way region match: 15 points
     * 
     * v2.4.0: Now considers ALL active transfer requests (multiple desired locations)
     */
    private function calculateLocationScore($userA, $userB) {
        $score = 0;
        $explanation = '';
        $isMutual = false;
        
        // Get all desired regions for both users (supports multiple transfer requests)
        $aDesiredRegions = $userA['all_desired_regions'] ?? [$userA['desired_region']];
        $bDesiredRegions = $userB['all_desired_regions'] ?? [$userB['desired_region']];
        $aDesiredCircuits = $userA['all_desired_circuits'] ?? [$userA['desired_circuit']];
        $bDesiredCircuits = $userB['all_desired_circuits'] ?? [$userB['desired_circuit']];
        
        // Filter out null/empty values
        $aDesiredRegions = array_filter($aDesiredRegions);
        $bDesiredRegions = array_filter($bDesiredRegions);
        $aDesiredCircuits = array_filter($aDesiredCircuits);
        $bDesiredCircuits = array_filter($bDesiredCircuits);
        
        // Check for perfect mutual swap (A wants B's region AND B wants A's region)
        // Now checks if ANY of A's desired regions match B's current region, and vice versa
        $aWantsBRegion = in_array($userB['current_region'], $aDesiredRegions);
        $bWantsARegion = in_array($userA['current_region'], $bDesiredRegions);
        
        // Find which specific desired region names match (for explanation)
        $aMatchingRegionName = null;
        $bMatchingRegionName = null;
        if ($aWantsBRegion && !empty($userA['all_transfer_requests'])) {
            foreach ($userA['all_transfer_requests'] as $tr) {
                if ($tr['desired_region'] == $userB['current_region']) {
                    $aMatchingRegionName = $tr['desired_region_name'];
                    break;
                }
            }
        }
        if ($bWantsARegion && !empty($userB['all_transfer_requests'])) {
            foreach ($userB['all_transfer_requests'] as $tr) {
                if ($tr['desired_region'] == $userA['current_region']) {
                    $bMatchingRegionName = $tr['desired_region_name'];
                    break;
                }
            }
        }
        
        // Check circuit matches - now checks ALL desired circuits
        $aWantsBCircuit = !empty($userB['current_circuit']) && 
                          in_array($userB['current_circuit'], $aDesiredCircuits);
        $bWantsACircuit = !empty($userA['current_circuit']) && 
                          in_array($userA['current_circuit'], $bDesiredCircuits);
        
        // Also check by normalized circuit names if IDs don't match
        if (!$aWantsBCircuit) {
            $bCurrentCircuitNorm = $this->normalizeCircuitName($userB['current_circuit_name'] ?? '');
            if (!empty($bCurrentCircuitNorm) && !empty($userA['all_transfer_requests'])) {
                foreach ($userA['all_transfer_requests'] as $tr) {
                    $aDesiredCircuitNorm = $this->normalizeCircuitName($tr['desired_circuit_name'] ?? '');
                    if (!empty($aDesiredCircuitNorm) && $aDesiredCircuitNorm === $bCurrentCircuitNorm) {
                        $aWantsBCircuit = true;
                        break;
                    }
                }
            }
        }
        if (!$bWantsACircuit) {
            $aCurrentCircuitNorm = $this->normalizeCircuitName($userA['current_circuit_name'] ?? '');
            if (!empty($aCurrentCircuitNorm) && !empty($userB['all_transfer_requests'])) {
                foreach ($userB['all_transfer_requests'] as $tr) {
                    $bDesiredCircuitNorm = $this->normalizeCircuitName($tr['desired_circuit_name'] ?? '');
                    if (!empty($bDesiredCircuitNorm) && $bDesiredCircuitNorm === $aCurrentCircuitNorm) {
                        $bWantsACircuit = true;
                        break;
                    }
                }
            }
        }
        
        if ($aWantsBRegion && $bWantsARegion) {
            // Perfect mutual region swap
            $score = self::MUTUAL_REGION_SWAP; // 35 points
            $isMutual = true;
            $explanation = "Perfect mutual region swap: {$userA['current_region_name']} ↔ {$userB['current_region_name']}";
            
            // Show multiple transfer requests info if applicable
            $aReqCount = count($userA['all_transfer_requests'] ?? []);
            $bReqCount = count($userB['all_transfer_requests'] ?? []);
            if ($aReqCount > 1 || $bReqCount > 1) {
                $explanation .= " (multi-request match)";
            }
            
            // Bonus for circuit-level match
            if ($aWantsBCircuit && $bWantsACircuit) {
                $score += self::CIRCUIT_MATCH_BONUS; // +15 points
                $explanation .= " + circuit match bonus";
            }
        } elseif ($aWantsBRegion || $bWantsARegion) {
            // One-way match - v2.7.0: Enhanced scoring for multi-request flexibility
            $score = self::ONE_WAY_REGION_MATCH; // 15 points base
            
            // v2.7.0: MULTI-REQUEST FLEXIBILITY BONUS
            // If the matching user has multiple transfer requests, they're more flexible
            // Award up to 10 extra points for users with 2+ active requests (max 25 for one-way)
            $aReqCount = count($userA['all_transfer_requests'] ?? []);
            $bReqCount = count($userB['all_transfer_requests'] ?? []);
            $flexibilityBonus = 0;
            
            if ($aWantsBRegion && $aReqCount > 1) {
                $flexibilityBonus = min(10, ($aReqCount - 1) * 5); // +5 per extra request, max +10
                $explanation = "One-way match: {$userA['name']} wants {$userB['current_region_name']} (multi-request: +{$flexibilityBonus} flexibility)";
            } elseif ($bWantsARegion && $bReqCount > 1) {
                $flexibilityBonus = min(10, ($bReqCount - 1) * 5);
                $explanation = "One-way match: {$userB['name']} wants {$userA['current_region_name']} (multi-request: +{$flexibilityBonus} flexibility)";
            } else {
                if ($aWantsBRegion) {
                    $explanation = "One-way match: {$userA['name']} wants {$userB['current_region_name']}";
                } else {
                    $explanation = "One-way match: {$userB['name']} wants {$userA['current_region_name']}";
                }
            }
            
            $score += $flexibilityBonus;
            
            // Circuit match can still add bonus for one-way matches
            if ($aWantsBCircuit || $bWantsACircuit) {
                $score += 5; // Partial circuit bonus for one-way
                $explanation .= " + partial circuit match";
            }
        } else {
            $explanation = "No location compatibility";
        }
        
        return [
            'score' => min($score, self::LOCATION_MAX),
            'explanation' => $explanation,
            'is_mutual' => $isMutual,
            'debug' => [
                'max_points' => self::LOCATION_MAX,
                'score' => min($score, self::LOCATION_MAX),
                'a_wants_b_region' => $aWantsBRegion,
                'b_wants_a_region' => $bWantsARegion,
                'a_wants_b_circuit' => $aWantsBCircuit,
                'b_wants_a_circuit' => $bWantsACircuit,
                'is_mutual' => $isMutual,
                'explanation' => $explanation
            ]
        ];
    }
    
    /**
     * Calculate Phase Score (20 points max)
     * - Same phase: 20 points
     * - Adjacent phases: 10 points
     * - Different phases: 0 points
     */
    private function calculatePhaseScore($phaseA, $phaseB) {
        if (empty($phaseA) || empty($phaseB)) {
            return [
                'score' => 0,
                'explanation' => 'No phase data available',
                'debug' => ['max_points' => self::PHASE_MAX, 'score' => 0, 'reason' => 'missing_data']
            ];
        }
        
        $phaseA = strtolower(trim($phaseA));
        $phaseB = strtolower(trim($phaseB));
        
        $phaseA = str_replace('-', ' ', $phaseA);
        $phaseB = str_replace('-', ' ', $phaseB);
        
        if ($phaseA === $phaseB) {
            return [
                'score' => self::PHASE_MAX, // 20 points
                'explanation' => "Same phase: " . ucwords($phaseA),
                'debug' => [
                    'max_points' => self::PHASE_MAX,
                    'score' => self::PHASE_MAX,
                    'phase_a' => $phaseA,
                    'phase_b' => $phaseB,
                    'match_type' => 'exact'
                ]
            ];
        }
        
        // Check for adjacent phases
        if (isset($this->adjacentPhases[$phaseA]) && in_array($phaseB, $this->adjacentPhases[$phaseA])) {
            return [
                'score' => 10,
                'explanation' => "Adjacent phases: " . ucwords($phaseA) . " & " . ucwords($phaseB),
                'debug' => [
                    'max_points' => self::PHASE_MAX,
                    'score' => 10,
                    'phase_a' => $phaseA,
                    'phase_b' => $phaseB,
                    'match_type' => 'adjacent'
                ]
            ];
        }
        
        return [
            'score' => 0,
            'explanation' => "Different phases: " . ucwords($phaseA) . " vs " . ucwords($phaseB),
            'debug' => [
                'max_points' => self::PHASE_MAX,
                'score' => 0,
                'phase_a' => $phaseA,
                'phase_b' => $phaseB,
                'match_type' => 'none'
            ]
        ];
    }
    
    /**
     * Calculate Grade Score (15 points max)
     * v2.7.0 FIX: Use INTERSECTION-based calculation instead of UNION
     * Formula: (common grades / min(grades_a, grades_b)) * 100
     * A teacher matching ALL grades of the smaller set = 100% overlap
     */
    private function calculateGradeScore($gradesA, $gradesB) {
        if (empty($gradesA) || empty($gradesB)) {
            return [
                'score' => 0,
                'explanation' => 'No grade data available',
                'debug' => ['max_points' => self::GRADE_MAX, 'score' => 0, 'reason' => 'missing_data']
            ];
        }
        
        $gradesArrayA = array_filter(array_map('trim', explode(',', $gradesA)));
        $gradesArrayB = array_filter(array_map('trim', explode(',', $gradesB)));
        
        if (empty($gradesArrayA) || empty($gradesArrayB)) {
            return [
                'score' => 0,
                'explanation' => 'No valid grades',
                'debug' => ['max_points' => self::GRADE_MAX, 'score' => 0, 'reason' => 'empty_arrays']
            ];
        }
        
        $commonGrades = array_intersect($gradesArrayA, $gradesArrayB);
        
        // v2.7.0 FIX: Use minimum set size for fairer overlap calculation
        $smallerSetSize = min(count($gradesArrayA), count($gradesArrayB));
        
        if ($smallerSetSize === 0) {
            return [
                'score' => 0,
                'explanation' => 'No grades to compare',
                'debug' => ['max_points' => self::GRADE_MAX, 'score' => 0, 'reason' => 'no_grades']
            ];
        }
        
        // Calculate overlap based on how many of the smaller set's grades are matched
        $overlapPercent = (count($commonGrades) / $smallerSetSize) * 100;
        $score = 0;
        $tier = '';
        
        if ($overlapPercent >= 100) {
            $score = 15;
            $tier = 'perfect (100%)';
        } elseif ($overlapPercent >= 80) {
            $score = 14;
            $tier = 'excellent (80%+)';
        } elseif ($overlapPercent >= 60) {
            $score = 12;
            $tier = 'good (60%+)';
        } elseif ($overlapPercent >= 40) {
            $score = 9;
            $tier = 'moderate (40%+)';
        } elseif ($overlapPercent >= 20) {
            $score = 6;
            $tier = 'some (20%+)';
        } elseif (count($commonGrades) > 0) {
            // Has some overlap but less than 20%
            $score = 3;
            $tier = 'minimal (<20%)';
        } else {
            // ZERO overlap - teachers teach completely different grades
            $score = 0;
            $tier = 'none (0%)';
        }
        
        $commonGradesList = implode(', ', array_values($commonGrades));
        
        return [
            'score' => $score,
            'explanation' => ucfirst($tier) . " grade overlap: " . ($commonGradesList ?: 'None'),
            'debug' => [
                'max_points' => self::GRADE_MAX,
                'score' => $score,
                'grades_a' => $gradesArrayA,
                'grades_b' => $gradesArrayB,
                'common_grades' => array_values($commonGrades),
                'overlap_percent' => round($overlapPercent, 1),
                'smaller_set_size' => $smallerSetSize,
                'tier' => $tier
            ]
        ];
    }
    
    /**
     * Calculate Subject Score (15 points max)
     * v2.7.0 FIX: Use INTERSECTION-based calculation instead of UNION
     * This ensures teachers with more subjects aren't penalized
     * Formula: (common subjects / min(subjects_a, subjects_b)) * 100
     * A teacher matching ALL subjects of the smaller set = 100% overlap
     */
    private function calculateSubjectScore($subjectsA, $subjectsB) {
        if (empty($subjectsA) || empty($subjectsB)) {
            return [
                'score' => 0,
                'explanation' => 'No subject data available',
                'debug' => ['max_points' => self::SUBJECT_MAX, 'score' => 0, 'reason' => 'missing_data']
            ];
        }
        
        $subjectsArrayA = array_filter(array_map('trim', explode(',', $subjectsA)));
        $subjectsArrayB = array_filter(array_map('trim', explode(',', $subjectsB)));
        
        if (empty($subjectsArrayA) || empty($subjectsArrayB)) {
            return [
                'score' => 0,
                'explanation' => 'No valid subjects',
                'debug' => ['max_points' => self::SUBJECT_MAX, 'score' => 0, 'reason' => 'empty_arrays']
            ];
        }
        
        $subjectsArrayA = array_map('strtolower', $subjectsArrayA);
        $subjectsArrayB = array_map('strtolower', $subjectsArrayB);
        
        $commonSubjects = array_intersect($subjectsArrayA, $subjectsArrayB);
        
        // v2.7.0 FIX: Use minimum set size for fairer overlap calculation
        // This ensures a teacher matching all subjects of the smaller set gets 100%
        $smallerSetSize = min(count($subjectsArrayA), count($subjectsArrayB));
        
        if ($smallerSetSize === 0) {
            return [
                'score' => 0,
                'explanation' => 'No subjects to compare',
                'debug' => ['max_points' => self::SUBJECT_MAX, 'score' => 0, 'reason' => 'no_subjects']
            ];
        }
        
        // Calculate overlap based on how many of the smaller set's subjects are matched
        $overlapPercent = (count($commonSubjects) / $smallerSetSize) * 100;
        $score = 0;
        $tier = '';
        
        if ($overlapPercent >= 100) {
            $score = 15;
            $tier = 'perfect (100%)';
        } elseif ($overlapPercent >= 80) {
            $score = 14;
            $tier = 'excellent (80%+)';
        } elseif ($overlapPercent >= 60) {
            $score = 12;
            $tier = 'good (60%+)';
        } elseif ($overlapPercent >= 40) {
            $score = 9;
            $tier = 'moderate (40%+)';
        } elseif ($overlapPercent >= 20) {
            $score = 6;
            $tier = 'some (20%+)';
        } elseif (count($commonSubjects) > 0) {
            // Has some overlap but less than 20%
            $score = 3;
            $tier = 'minimal (<20%)';
        } else {
            // ZERO overlap - teachers teach completely different subjects
            // Cannot be interchangeable positions - disqualifying factor
            $score = 0;
            $tier = 'none (0%)';
        }
        
        $commonSubjectsList = implode(', ', array_values($commonSubjects));
        
        return [
            'score' => $score,
            'explanation' => ucfirst($tier) . " subject match: " . ($commonSubjectsList ?: 'None'),
            'debug' => [
                'max_points' => self::SUBJECT_MAX,
                'score' => $score,
                'subjects_a' => $subjectsArrayA,
                'subjects_b' => $subjectsArrayB,
                'common_subjects' => array_values($commonSubjects),
                'overlap_percent' => round($overlapPercent, 1),
                'smaller_set_size' => $smallerSetSize,
                'tier' => $tier
            ]
        ];
    }
    
    /**
     * Determine match quality based on total score
     * v3.2.0: Aligned with official classification bands:
     *   85-100 Perfect | 70-84 Excellent | 55-69 Good | <55 Fair/Low
     */
    private function getMatchQuality($score) {
        if ($score >= 85) return 'perfect';     // 85-100 Perfect Match
        if ($score >= 70) return 'excellent';   // 70-84  Excellent Match
        if ($score >= 55) return 'good';         // 55-69  Good Match
        return 'fair';                           // <55    Fair / Low Match
    }
    
    /**
     * Save match score to database
     * v2.5.0: Enhanced to find the BEST matching request pair for multi-request users
     * v3.2.1: Made more resilient - handles column name variations dynamically
     */
    public function saveMatchScore($userAId, $userBId, $scores) {
        try {
            // v2.5.0: Get ALL active transfer requests for both users to find best pair
            $stmtA = $this->pdo->prepare("
                SELECT id, desired_region_id, desired_circuit_id, current_region_id, current_circuit_id 
                FROM transfer_requests 
                WHERE user_id = ? AND status = 'active' 
                ORDER BY created_at DESC
            ");
            $stmtA->execute([$userAId]);
            $requestsA = $stmtA->fetchAll(PDO::FETCH_ASSOC);
            
            $stmtB = $this->pdo->prepare("
                SELECT id, desired_region_id, desired_circuit_id, current_region_id, current_circuit_id 
                FROM transfer_requests 
                WHERE user_id = ? AND status = 'active' 
                ORDER BY created_at DESC
            ");
            $stmtB->execute([$userBId]);
            $requestsB = $stmtB->fetchAll(PDO::FETCH_ASSOC);
            
            // Skip if either user lacks active transfer request
            if (empty($requestsA) || empty($requestsB)) {
                error_log("UnifiedMatchingEngine::saveMatchScore - Skipping: missing active transfer request for users $userAId or $userBId");
                return false;
            }
            
            // Find the BEST matching request pair (mutual location swap preferred)
            $bestPair = $this->findBestRequestPair($requestsA, $requestsB);
            $requestAId = $bestPair['request_a_id'];
            $requestBId = $bestPair['request_b_id'];
            
            // Use the robust save method that handles column variations
            return $this->saveMatchScoreWithRequests($userAId, $userBId, $requestAId, $requestBId, $scores);
        } catch (Exception $e) {
            error_log("UnifiedMatchingEngine::saveMatchScore error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Calculate and save match for a pair of user IDs
     */
    public function calculateAndSaveMatch($userAId, $userBId) {
        $userA = $this->getUserMatchProfile($userAId);
        $userB = $this->getUserMatchProfile($userBId);
        
        if (!$userA || !$userB) {
            return null;
        }
        
        $scores = $this->calculateMatchScore($userA, $userB);
        
        if (!$scores['disqualified'] && $scores['total_score'] >= self::MIN_SCORE_TO_STORE) {
            $this->saveMatchScore($userAId, $userBId, $scores);
        }
        
        return $scores;
    }
    
    /**
     * Batch calculate matches for a user against all potential candidates
     * v2.8.0: FIXED to process ALL active transfer requests, not just the first one
     * Each transfer request represents a different desired location the user wants
     */
    public function calculateMatchesForUser($userId, $limit = 500) {
        try {
            $user = $this->getUserMatchProfile($userId);
            // v2.8.0 FIX: Check for ANY active transfer requests, not just the first one
            if (!$user || empty($user['all_transfer_requests'])) {
                return [];
            }
            
            $stmt = $this->pdo->prepare("
                SELECT DISTINCT u.id
                FROM users u
                JOIN transfer_requests tr ON u.id = tr.user_id AND tr.status = 'active'
                WHERE u.id != ?
                AND u.status = 'active'
                AND u.approval_status = 'approved'
                AND u.role = ?
                LIMIT ?
            ");
            $stmt->execute([$userId, $user['role'], $limit]);
            $candidateIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $matches = [];
            $bestMatchPerCandidate = []; // Track best match per candidate across all requests
            
            foreach ($candidateIds as $candidateId) {
                $candidate = $this->getUserMatchProfile($candidateId);
                if (!$candidate || empty($candidate['all_transfer_requests'])) {
                    continue;
                }
                
                // v2.8.0 FIX: For multi-request users, try ALL combinations of transfer requests
                // to find the best matching pair (highest score)
                $bestScore = null;
                $bestUserRequest = null;
                $bestCandidateRequest = null;
                
                foreach ($user['all_transfer_requests'] as $userRequest) {
                    foreach ($candidate['all_transfer_requests'] as $candidateRequest) {
                        // Create temporary profiles with specific request data for scoring
                        $userWithRequest = $this->applyTransferRequestToProfile($user, $userRequest);
                        $candidateWithRequest = $this->applyTransferRequestToProfile($candidate, $candidateRequest);
                        
                        $score = $this->calculateMatchScore($userWithRequest, $candidateWithRequest);
                        
                        // Track the best match across all request combinations
                        if (!$score['disqualified'] && 
                            $score['total_score'] >= self::MIN_SCORE_TO_STORE &&
                            ($bestScore === null || $score['total_score'] > $bestScore['total_score'])) {
                            $bestScore = $score;
                            $bestUserRequest = $userRequest;
                            $bestCandidateRequest = $candidateRequest;
                        }
                    }
                }
                
                // Save the best match found for this candidate
                if ($bestScore !== null) {
                    // Save with the specific request IDs that produced the best match
                    $this->saveMatchScoreWithRequests(
                        $userId, 
                        $candidateId, 
                        $bestUserRequest['transfer_request_id'],
                        $bestCandidateRequest['transfer_request_id'],
                        $bestScore
                    );
                    
                    $matches[] = [
                        'user_id' => $candidateId,
                        'name' => $candidate['name'],
                        'score' => $bestScore,
                        'user_request_id' => $bestUserRequest['transfer_request_id'],
                        'candidate_request_id' => $bestCandidateRequest['transfer_request_id']
                    ];
                }
            }
            
            // Sort by score descending
            usort($matches, function($a, $b) {
                return $b['score']['total_score'] - $a['score']['total_score'];
            });
            
            return $matches;
        } catch (Exception $e) {
            error_log("UnifiedMatchingEngine::calculateMatchesForUser error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * v2.8.0: Helper to apply specific transfer request data to a user profile
     * Used for multi-request match scoring
     */
    private function applyTransferRequestToProfile($profile, $request) {
        $modified = $profile;
        $modified['transfer_request_id'] = $request['transfer_request_id'];
        $modified['current_region'] = $request['current_region'];
        $modified['current_circuit'] = $request['current_circuit'];
        $modified['current_school'] = $request['current_school'];
        $modified['desired_region'] = $request['desired_region'];
        $modified['desired_circuit'] = $request['desired_circuit'];
        $modified['desired_school'] = $request['desired_school'];
        $modified['current_region_name'] = $request['current_region_name'];
        $modified['desired_region_name'] = $request['desired_region_name'];
        $modified['current_circuit_name'] = $request['current_circuit_name'];
        $modified['desired_circuit_name'] = $request['desired_circuit_name'];
        return $modified;
    }
    
    /**
     * v2.8.0: Save match score with explicit request IDs
     * Used when we know exactly which request pair produced the best match
     * v3.2.1: Added robust column handling - works with both old and new schema
     */
    private function saveMatchScoreWithRequests($userAId, $userBId, $requestAId, $requestBId, $scores) {
        try {
            // Ensure consistent ordering (user_a_id < user_b_id)
            if ($userAId > $userBId) {
                list($userAId, $userBId) = [$userBId, $userAId];
                list($requestAId, $requestBId) = [$requestBId, $requestAId];
            }
            
            // Delete any existing match for this user pair
            $stmt = $this->pdo->prepare("
                DELETE FROM match_scores 
                WHERE (user_a_id = ? AND user_b_id = ?) 
                   OR (user_a_id = ? AND user_b_id = ?)
            ");
            $stmt->execute([$userAId, $userBId, $userBId, $userAId]);
            
            // Check which columns exist in the table to build dynamic INSERT
            $columns = $this->getMatchScoresColumns();
            
            // Build the INSERT statement based on available columns
            $insertCols = ['user_a_id', 'user_b_id'];
            $insertVals = [$userAId, $userBId];
            $placeholders = ['?', '?'];
            
            // Add request IDs if columns exist
            if (in_array('request_a_id', $columns)) {
                $insertCols[] = 'request_a_id';
                $insertVals[] = $requestAId;
                $placeholders[] = '?';
            }
            if (in_array('request_b_id', $columns)) {
                $insertCols[] = 'request_b_id';
                $insertVals[] = $requestBId;
                $placeholders[] = '?';
            }
            
            // Add score columns
            if (in_array('location_score', $columns)) {
                $insertCols[] = 'location_score';
                $insertVals[] = $scores['location_score'];
                $placeholders[] = '?';
            } elseif (in_array('region_score', $columns)) {
                // Fallback to region_score for older schema
                $insertCols[] = 'region_score';
                $insertVals[] = $scores['location_score'];
                $placeholders[] = '?';
            }
            
            if (in_array('phase_score', $columns)) {
                $insertCols[] = 'phase_score';
                $insertVals[] = $scores['phase_score'];
                $placeholders[] = '?';
            }
            
            if (in_array('grade_score', $columns)) {
                $insertCols[] = 'grade_score';
                $insertVals[] = $scores['grade_score'];
                $placeholders[] = '?';
            }
            
            if (in_array('subject_score', $columns)) {
                $insertCols[] = 'subject_score';
                $insertVals[] = $scores['subject_score'];
                $placeholders[] = '?';
            }
            
            // Total score (always required)
            $insertCols[] = 'total_score';
            $insertVals[] = $scores['total_score'];
            $placeholders[] = '?';
            
            if (in_array('is_mutual_match', $columns)) {
                $insertCols[] = 'is_mutual_match';
                $insertVals[] = $scores['is_mutual'] ? 1 : 0;
                $placeholders[] = '?';
            }
            
            if (in_array('match_quality', $columns)) {
                $insertCols[] = 'match_quality';
                $insertVals[] = $scores['match_quality'];
                $placeholders[] = '?';
            }

            // v3.4.0: Persist the phase-grouped breakdown (which subjects/grades matched
            // within which shared phase) when the column exists. Stored as JSON so the
            // dashboard can show an accurate per-phase explanation of the match.
            if (in_array('phase_breakdown', $columns)) {
                $insertCols[] = 'phase_breakdown';
                $insertVals[] = isset($scores['phase_breakdown']) && $scores['phase_breakdown'] !== null
                    ? json_encode($scores['phase_breakdown'])
                    : null;
                $placeholders[] = '?';
            }
            
            // Handle timestamp columns
            if (in_array('last_calculated', $columns)) {
                $insertCols[] = 'last_calculated';
                $insertVals[] = date('Y-m-d H:i:s');
                $placeholders[] = '?';
            } elseif (in_array('calculated_at', $columns)) {
                $insertCols[] = 'calculated_at';
                $insertVals[] = date('Y-m-d H:i:s');
                $placeholders[] = '?';
            }
            
            $sql = "INSERT INTO match_scores (" . implode(', ', $insertCols) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($insertVals);
            
            return true;
        } catch (Exception $e) {
            error_log("UnifiedMatchingEngine::saveMatchScoreWithRequests error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get available columns in match_scores table
     * Caches result for performance
     */
    private $matchScoresColumns = null;
    private function getMatchScoresColumns() {
        if ($this->matchScoresColumns === null) {
            try {
                $stmt = $this->pdo->query("DESCRIBE match_scores");
                $this->matchScoresColumns = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
            } catch (Exception $e) {
                // Default columns for fallback
                $this->matchScoresColumns = ['user_a_id', 'user_b_id', 'total_score', 'calculated_at'];
            }
        }
        return $this->matchScoresColumns;
    }
    
    /**
     * v2.5.0: Find the best matching request pair for multi-request users
     * Prioritizes mutual location swaps (A wants where B is, B wants where A is)
     */
    private function findBestRequestPair($requestsA, $requestsB) {
        $bestScore = -1;
        $bestPair = [
            'request_a_id' => $requestsA[0]['id'],
            'request_b_id' => $requestsB[0]['id']
        ];
        
        foreach ($requestsA as $reqA) {
            foreach ($requestsB as $reqB) {
                $score = 0;
                
                // Perfect mutual swap: A wants B's region AND B wants A's region
                $aWantsBRegion = ($reqA['desired_region_id'] == $reqB['current_region_id']);
                $bWantsARegion = ($reqB['desired_region_id'] == $reqA['current_region_id']);
                
                if ($aWantsBRegion && $bWantsARegion) {
                    $score += 100; // Perfect mutual swap
                } elseif ($aWantsBRegion || $bWantsARegion) {
                    $score += 50; // One-way match
                }
                
                // Circuit match bonus
                $aWantsBCircuit = ($reqA['desired_circuit_id'] == $reqB['current_circuit_id']);
                $bWantsACircuit = ($reqB['desired_circuit_id'] == $reqA['current_circuit_id']);
                
                if ($aWantsBCircuit && $bWantsACircuit) {
                    $score += 30; // Perfect circuit swap
                } elseif ($aWantsBCircuit || $bWantsACircuit) {
                    $score += 15; // One-way circuit match
                }
                
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestPair = [
                        'request_a_id' => $reqA['id'],
                        'request_b_id' => $reqB['id']
                    ];
                }
            }
        }
        
        return $bestPair;
    }
    
    /**
     * Batch recalculate all matches in the system
     * Main entry point for admin match recalculation
     * 
     * @return array Results with created, updated, skipped counts
     */
    public function batchRecalculateAllMatches() {
        $startTime = microtime(true);
        $stats = [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'errors' => 0,
            'total_users' => 0,
            'total_pairs' => 0
        ];
        
        try {
            // Increase PHP execution time for large batches
            set_time_limit(300); // 5 minutes
            
            // Get all users with active transfer requests
            $stmt = $this->pdo->prepare("
                SELECT DISTINCT u.id, u.role
                FROM users u
                INNER JOIN transfer_requests tr ON u.id = tr.user_id
                WHERE tr.status = 'active'
                  AND u.approval_status = 'approved'
                  AND u.status = 'active'
                ORDER BY u.id
            ");
            $stmt->execute();
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $stats['total_users'] = count($users);
            
            if (count($users) < 2) {
                return $stats;
            }
            
            // Group users by role for efficient matching (only same-role users match)
            $usersByRole = [];
            foreach ($users as $user) {
                $role = strtolower($user['role']);
                if (!isset($usersByRole[$role])) {
                    $usersByRole[$role] = [];
                }
                $usersByRole[$role][] = $user['id'];
            }
            
            // Calculate matches within each role group
            // v2.8.0: Use multi-request matching to find best match across all request combinations
            foreach ($usersByRole as $role => $userIds) {
                $count = count($userIds);
                if ($count < 2) continue;
                
                // Calculate matches between all pairs in this role
                for ($i = 0; $i < $count; $i++) {
                    for ($j = $i + 1; $j < $count; $j++) {
                        $stats['total_pairs']++;
                        
                        try {
                            $userA = $this->getUserMatchProfile($userIds[$i]);
                            $userB = $this->getUserMatchProfile($userIds[$j]);
                            
                            if (!$userA || !$userB) {
                                $stats['skipped']++;
                                continue;
                            }
                            
                            // v2.8.0 FIX: Check for ANY active transfer requests, not just the first one
                            if (empty($userA['all_transfer_requests']) || empty($userB['all_transfer_requests'])) {
                                $stats['skipped']++;
                                continue;
                            }
                            
                            // v2.8.0: Find the best match across ALL request combinations
                            $bestScore = null;
                            $bestUserARequest = null;
                            $bestUserBRequest = null;
                            
                            foreach ($userA['all_transfer_requests'] as $userARequest) {
                                foreach ($userB['all_transfer_requests'] as $userBRequest) {
                                    // Create temporary profiles with specific request data for scoring
                                    $userAWithRequest = $this->applyTransferRequestToProfile($userA, $userARequest);
                                    $userBWithRequest = $this->applyTransferRequestToProfile($userB, $userBRequest);
                                    
                                    $scores = $this->calculateMatchScore($userAWithRequest, $userBWithRequest);
                                    
                                    // Track the best match across all request combinations
                                    if (!$scores['disqualified'] && 
                                        $scores['total_score'] >= self::MIN_SCORE_TO_STORE &&
                                        ($bestScore === null || $scores['total_score'] > $bestScore['total_score'])) {
                                        $bestScore = $scores;
                                        $bestUserARequest = $userARequest;
                                        $bestUserBRequest = $userBRequest;
                                    }
                                }
                            }
                            
                            // Save the best match found
                            if ($bestScore !== null) {
                                $saved = $this->saveMatchScoreWithRequests(
                                    $userIds[$i], 
                                    $userIds[$j],
                                    $bestUserARequest['transfer_request_id'],
                                    $bestUserBRequest['transfer_request_id'],
                                    $bestScore
                                );
                                if ($saved) {
                                    $stats['created']++;
                                } else {
                                    $stats['skipped']++;
                                }
                            } else {
                                $stats['skipped']++;
                            }
                            
                        } catch (Exception $e) {
                            $stats['errors']++;
                            error_log("UnifiedMatchingEngine::batchRecalculateAllMatches pair error: " . $e->getMessage());
                        }
                    }
                }
            }
            
            // Clean up obsolete matches (where one or both users no longer have active requests)
            $cleanupStmt = $this->pdo->prepare("
                DELETE ms FROM match_scores ms
                LEFT JOIN transfer_requests tr_a ON ms.user_a_id = tr_a.user_id AND tr_a.status = 'active'
                LEFT JOIN transfer_requests tr_b ON ms.user_b_id = tr_b.user_id AND tr_b.status = 'active'
                WHERE tr_a.id IS NULL OR tr_b.id IS NULL
            ");
            $cleanupStmt->execute();
            $stats['deleted'] = $cleanupStmt->rowCount();
            
        } catch (Exception $e) {
            error_log("UnifiedMatchingEngine::batchRecalculateAllMatches error: " . $e->getMessage());
            $stats['error_message'] = $e->getMessage();
        }
        
        $stats['duration'] = round(microtime(true) - $startTime, 2);
        
        return $stats;
    }
    
    /**
     * Debug match calculation for a specific user pair
     * 
     * @param int $userAId First user ID
     * @param int $userBId Second user ID
     * @return array Debug information
     */
    public function debugMatchPair($userAId, $userBId) {
        $userA = $this->getUserMatchProfile($userAId);
        $userB = $this->getUserMatchProfile($userBId);
        
        if (!$userA || !$userB) {
            return [
                'error' => 'One or both users not found',
                'user_a' => $userA ? ['id' => $userA['id'], 'name' => $userA['name']] : null,
                'user_b' => $userB ? ['id' => $userB['id'], 'name' => $userB['name']] : null
            ];
        }
        
        $scores = $this->calculateMatchScore($userA, $userB, true);
        
        return [
            'user_a' => [
                'id' => $userA['id'],
                'name' => $userA['name'],
                'role' => $userA['role'],
                'current_region' => $userA['current_region_name'],
                'desired_region' => $userA['desired_region_name'],
                'subjects' => $userA['subjects_taught'],
                'grades' => $userA['grades_taught'],
                'phase' => $userA['primary_teaching_phase']
            ],
            'user_b' => [
                'id' => $userB['id'],
                'name' => $userB['name'],
                'role' => $userB['role'],
                'current_region' => $userB['current_region_name'],
                'desired_region' => $userB['desired_region_name'],
                'subjects' => $userB['subjects_taught'],
                'grades' => $userB['grades_taught'],
                'phase' => $userB['primary_teaching_phase']
            ],
            'match_result' => $scores,
            'breakdown' => $scores['debug'] ?? null
        ];
    }
    
    /**
     * Get formula information for display
     * v3.2.0: Proportional (mathematical) overlap scoring + multi-phase awareness
     */
    public static function getFormulaInfo() {
        return [
            'version' => self::FORMULA_VERSION,
            'name' => 'Unified Matching Engine - Proportional Overlap Scoring',
            'description' => 'Namibia Education Structure compliant matching using mathematical overlap across the complete educator profile',
            'requirements' => [
                'role' => ['type' => 'REQUIRED', 'description' => 'Must match exactly or DISQUALIFIED'],
                'subject' => ['type' => 'SCORED', 'max' => self::SUBJECT_MAX, 'description' => 'Proportional overlap of ALL subjects taught (40% weight)'],
                'phase' => ['type' => 'SCORED', 'max' => self::PHASE_MAX, 'description' => 'Overlap of ALL phases taught - multi-phase aware (25% weight)'],
                'grade' => ['type' => 'SCORED', 'max' => self::GRADE_MAX, 'description' => 'Proportional overlap of ALL grades taught (15% weight)'],
                'location' => ['type' => 'SCORED', 'max' => self::LOCATION_MAX, 'description' => 'Mutual swap = full points, one-way = partial (20% weight)']
            ],
            'components' => [
                'subject' => ['max' => 40, 'weight' => '40%'],
                'phase' => ['max' => 25, 'weight' => '25%'],
                'grade' => ['max' => 15, 'weight' => '15%'],
                'location' => ['max' => 20, 'weight' => '20%']
            ],
            'total_max' => self::TOTAL_MAX,
            'quality_thresholds' => [
                'perfect' => 85,    // 85-100 Perfect Match
                'excellent' => 70,  // 70-84  Excellent Match
                'good' => 55,       // 55-69  Good Match
                'fair' => 0         // <55    Fair / Low Match
            ],
            'plan_thresholds' => [
                'premium' => self::MIN_SCORE_PREMIUM,
                'standard' => self::MIN_SCORE_STANDARD,
                'free' => self::MIN_SCORE_FREE
            ],
            'min_score_to_store' => self::MIN_SCORE_TO_STORE,
            'key_changes_v3_2_0' => [
                'Subjects scored by mathematical overlap (intersection / union) - no inflated tiers',
                'Grades scored by mathematical overlap (intersection / union)',
                'Phase matching evaluates ALL phases taught, not just the primary phase',
                'Perfect mutual location swap now awards full 20 points',
                'Missing subject/phase/grade data scores 0 instead of inflating the total',
                'Classifications: 85+ Perfect, 70-84 Excellent, 55-69 Good, <55 Fair/Low'
            ]
        ];
    }
}
