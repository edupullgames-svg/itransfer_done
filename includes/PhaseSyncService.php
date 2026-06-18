<?php
/**
 * PhaseSyncService
 * ----------------------------------------------------------------------------
 * Single canonical routine that rebuilds the normalized teaching tables from a
 * user's profiles.teaching_phases JSON. This is the ONE place that knows how to
 * turn the onboarding JSON into matchable records, so onboarding, profile edits
 * and the bulk repair tool all stay perfectly consistent.
 *
 * It rebuilds, for a single user:
 *   - user_phase_assignments  (phase -> grade -> subject, the source of truth)
 *   - user_subjects           (flat subject list, derived from the assignments)
 *   - user_grades             (flat grade list, derived from the assignments)
 *
 * teaching_phases JSON shape (subjects are NAMES, grades are KEYS "R","1".."12"):
 *   {
 *     "Upper Primary":    { "subjects": ["Mathematics"],            "grades": ["4","5","6","7"] },
 *     "Junior Secondary": { "subjects": ["Mathematics","Accounting"], "grades": ["8","9"] }
 *   }
 *
 * Grade "R" (Reception) is stored as integer 0.
 */
class PhaseSyncService
{
    private $pdo;

    /** Canonical phase names and their valid grade ranges (R = 0). */
    private const PHASE_GRADE_RANGES = [
        'Junior Primary'   => [0, 1, 2, 3],
        'Upper Primary'    => [4, 5, 6, 7],
        'Junior Secondary' => [8, 9, 10],
        'Senior Secondary' => [11, 12],
    ];

    /** Cache of lowercased subject-name => subjects.id */
    private $subjectMap = null;

    /** Cache of which optional columns exist on user_phase_assignments. */
    private $upaColumns = null;
    private $userSubjectsColumns = null;
    private $userGradesColumns = null;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Rebuild normalized tables for a user from their stored profiles.teaching_phases.
     * Returns a stats array (see syncFromJson()).
     */
    public function syncUser($userId)
    {
        $stmt = $this->pdo->prepare("
            SELECT teaching_phases, primary_teaching_phase
            FROM profiles
            WHERE user_id = ?
        ");
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || empty($row['teaching_phases'])) {
            return $this->emptyStats($userId, 'no_teaching_phases_json');
        }

        return $this->syncFromJson($userId, $row['teaching_phases'], $row['primary_teaching_phase'] ?? null);
    }

    /**
     * Rebuild normalized tables for a user from a teaching_phases JSON payload.
     *
     * @param int          $userId
     * @param string|array $teachingPhases  JSON string or already-decoded array
     * @param string|null  $primaryPhase    Optional primary phase (any casing/format)
     * @param bool         $manageTransaction  When true the method opens/commits its own
     *                                          transaction. Pass false when the caller is
     *                                          already inside a transaction.
     * @return array stats
     */
    public function syncFromJson($userId, $teachingPhases, $primaryPhase = null, $manageTransaction = true)
    {
        $userId = (int) $userId;

        $phases = is_string($teachingPhases)
            ? json_decode($teachingPhases, true)
            : $teachingPhases;

        if (!is_array($phases) || empty($phases)) {
            return $this->emptyStats($userId, 'invalid_or_empty_json');
        }

        $primaryPhaseCanonical = $primaryPhase ? $this->normalizePhaseName($primaryPhase) : null;

        // Build the list of (phase, grade_level, subject_id) tuples we intend to insert.
        $assignments = [];          // each: [phase, gradeLevel, subjectId]
        $subjectIds = [];           // unique subjects.id
        $gradeLevels = [];          // unique grade ints
        $unmatchedSubjects = [];    // names we could not resolve to subjects.id
        $skippedGrades = [];        // "Phase: gradeKey" outside the valid range

        $subjectMap = $this->getSubjectMap();

        foreach ($phases as $phaseNameRaw => $phaseData) {
            $phaseName = $this->normalizePhaseName($phaseNameRaw);
            if (!isset(self::PHASE_GRADE_RANGES[$phaseName])) {
                // Unknown phase label – skip but record nothing matchable for it.
                continue;
            }
            if (!is_array($phaseData)) {
                continue;
            }

            $validRange = self::PHASE_GRADE_RANGES[$phaseName];

            $rawGrades = isset($phaseData['grades'])
                ? (is_array($phaseData['grades']) ? $phaseData['grades'] : [$phaseData['grades']])
                : [];
            $rawSubjects = isset($phaseData['subjects'])
                ? (is_array($phaseData['subjects']) ? $phaseData['subjects'] : [$phaseData['subjects']])
                : [];

            // Resolve grade keys -> integers, constrained to the phase's valid range.
            $phaseGradeInts = [];
            foreach ($rawGrades as $g) {
                $gradeInt = $this->normalizeGrade($g);
                if ($gradeInt === null) {
                    continue;
                }
                if (!in_array($gradeInt, $validRange, true)) {
                    $skippedGrades[] = $phaseName . ': ' . (string) $g;
                    continue;
                }
                $phaseGradeInts[$gradeInt] = $gradeInt;
            }

            // Resolve subject names -> subjects.id.
            $phaseSubjectIds = [];
            foreach ($rawSubjects as $subjectName) {
                $key = strtolower(trim((string) $subjectName));
                if ($key === '') {
                    continue;
                }
                if (isset($subjectMap[$key])) {
                    $sid = (int) $subjectMap[$key];
                    $phaseSubjectIds[$sid] = $sid;
                } else {
                    $unmatchedSubjects[$key] = (string) $subjectName;
                }
            }

            // Build the cartesian product within THIS phase only (preserves grouping).
            foreach ($phaseGradeInts as $gradeInt) {
                $gradeLevels[$gradeInt] = $gradeInt;
                foreach ($phaseSubjectIds as $sid) {
                    $subjectIds[$sid] = $sid;
                    $assignments[] = [
                        'phase'      => $phaseName,
                        'grade'      => $gradeInt,
                        'subject_id' => $sid,
                        'is_primary' => ($primaryPhaseCanonical !== null && $phaseName === $primaryPhaseCanonical) ? 1 : 0,
                    ];
                }
            }
        }

        // If primary phase was not provided/matched, treat the first phase as primary.
        if ($primaryPhaseCanonical === null && !empty($assignments)) {
            $firstPhase = $assignments[0]['phase'];
            foreach ($assignments as &$a) {
                $a['is_primary'] = ($a['phase'] === $firstPhase) ? 1 : 0;
            }
            unset($a);
        }

        $ownTransaction = false;
        if ($manageTransaction && !$this->pdo->inTransaction()) {
            $this->pdo->beginTransaction();
            $ownTransaction = true;
        }

        try {
            $this->writeAssignments($userId, $assignments);
            $this->writeSubjects($userId, array_values($subjectIds));
            $this->writeGrades($userId, array_values($gradeLevels));

            if ($ownTransaction) {
                $this->pdo->commit();
            }
        } catch (Throwable $e) {
            if ($ownTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log("PhaseSyncService::syncFromJson failed for user {$userId}: " . $e->getMessage());
            throw $e;
        }

        return [
            'user_id'             => $userId,
            'status'              => 'ok',
            'phase_assignments'   => count($assignments),
            'subjects'            => count($subjectIds),
            'grades'              => count($gradeLevels),
            'unmatched_subjects'  => array_values($unmatchedSubjects),
            'skipped_grades'      => $skippedGrades,
        ];
    }

    // ------------------------------------------------------------------ writers

    private function writeAssignments($userId, array $assignments)
    {
        $this->pdo->prepare("DELETE FROM user_phase_assignments WHERE user_id = ?")->execute([$userId]);

        if (empty($assignments)) {
            return;
        }

        $cols = $this->getUpaColumns();
        $hasPrimary = in_array('is_primary_assignment', $cols, true);
        $hasSyncStatus = in_array('sync_status', $cols, true);
        $hasProfileVersion = in_array('profile_version', $cols, true);

        $fields = ['user_id', 'phase', 'grade_level', 'subject_id'];
        $placeholders = ['?', '?', '?', '?'];
        if ($hasPrimary)        { $fields[] = 'is_primary_assignment'; $placeholders[] = '?'; }
        if ($hasProfileVersion) { $fields[] = 'profile_version';       $placeholders[] = '1'; }
        if ($hasSyncStatus)     { $fields[] = 'sync_status';           $placeholders[] = "'synced'"; }

        $sql = "INSERT INTO user_phase_assignments (" . implode(', ', $fields) . ")
                VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $this->pdo->prepare($sql);

        foreach ($assignments as $a) {
            $params = [$userId, $a['phase'], $a['grade'], $a['subject_id']];
            if ($hasPrimary) {
                $params[] = $a['is_primary'];
            }
            try {
                $stmt->execute($params);
            } catch (PDOException $e) {
                // Ignore duplicate-key collisions (unique constraint on the tuple).
                error_log("PhaseSyncService: skipped assignment for user {$userId}: " . $e->getMessage());
            }
        }
    }

    private function writeSubjects($userId, array $subjectIds)
    {
        $this->pdo->prepare("DELETE FROM user_subjects WHERE user_id = ?")->execute([$userId]);

        if (empty($subjectIds)) {
            return;
        }

        $cols = $this->getUserSubjectsColumns();
        $hasPrimary = in_array('is_primary', $cols, true);

        $fields = ['user_id', 'subject_id'];
        $placeholders = ['?', '?'];
        if ($hasPrimary) { $fields[] = 'is_primary'; $placeholders[] = '1'; }

        $sql = "INSERT INTO user_subjects (" . implode(', ', $fields) . ")
                VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $this->pdo->prepare($sql);

        foreach ($subjectIds as $sid) {
            try {
                $stmt->execute([$userId, (int) $sid]);
            } catch (PDOException $e) {
                error_log("PhaseSyncService: skipped subject {$sid} for user {$userId}: " . $e->getMessage());
            }
        }
    }

    private function writeGrades($userId, array $gradeLevels)
    {
        $this->pdo->prepare("DELETE FROM user_grades WHERE user_id = ?")->execute([$userId]);

        if (empty($gradeLevels)) {
            return;
        }

        $cols = $this->getUserGradesColumns();
        $hasPrimary = in_array('is_primary', $cols, true);

        $fields = ['user_id', 'grade_level'];
        $placeholders = ['?', '?'];
        if ($hasPrimary) { $fields[] = 'is_primary'; $placeholders[] = '1'; }

        $sql = "INSERT INTO user_grades (" . implode(', ', $fields) . ")
                VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $this->pdo->prepare($sql);

        foreach ($gradeLevels as $grade) {
            try {
                $stmt->execute([$userId, (int) $grade]);
            } catch (PDOException $e) {
                error_log("PhaseSyncService: skipped grade {$grade} for user {$userId}: " . $e->getMessage());
            }
        }
    }

    // --------------------------------------------------------------- normalizers

    /**
     * Normalize a phase label from any source (kebab-case, snake_case, lower/upper)
     * into the canonical "Title Case" form used everywhere else.
     */
    public function normalizePhaseName($phase)
    {
        $clean = strtolower(trim(str_replace(['-', '_'], ' ', (string) $phase)));
        $clean = preg_replace('/\s+/', ' ', $clean);
        return ucwords($clean);
    }

    /**
     * Convert a grade key ("R", "1".."12", "Grade 8", 8) to an integer.
     * Reception ("R") becomes 0. Returns null when nothing usable is found.
     */
    private function normalizeGrade($grade)
    {
        if (is_int($grade)) {
            return ($grade >= 0 && $grade <= 12) ? $grade : null;
        }

        $g = strtoupper(trim((string) $grade));
        if ($g === '') {
            return null;
        }
        if ($g === 'R' || $g === 'GRADE R' || $g === 'RECEPTION') {
            return 0;
        }

        $digits = preg_replace('/[^0-9]/', '', $g);
        if ($digits === '') {
            return null;
        }
        $int = (int) $digits;
        return ($int >= 0 && $int <= 12) ? $int : null;
    }

    // ------------------------------------------------------------------ helpers

    private function getSubjectMap()
    {
        if ($this->subjectMap === null) {
            $this->subjectMap = [];
            $stmt = $this->pdo->query("SELECT id, name FROM subjects");
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $this->subjectMap[strtolower(trim($r['name']))] = (int) $r['id'];
            }
        }
        return $this->subjectMap;
    }

    private function getColumns($table)
    {
        $stmt = $this->pdo->query("DESCRIBE `{$table}`");
        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
    }

    private function getUpaColumns()
    {
        if ($this->upaColumns === null) {
            try {
                $this->upaColumns = $this->getColumns('user_phase_assignments');
            } catch (Throwable $e) {
                $this->upaColumns = ['user_id', 'phase', 'grade_level', 'subject_id'];
            }
        }
        return $this->upaColumns;
    }

    private function getUserSubjectsColumns()
    {
        if ($this->userSubjectsColumns === null) {
            try {
                $this->userSubjectsColumns = $this->getColumns('user_subjects');
            } catch (Throwable $e) {
                $this->userSubjectsColumns = ['user_id', 'subject_id'];
            }
        }
        return $this->userSubjectsColumns;
    }

    private function getUserGradesColumns()
    {
        if ($this->userGradesColumns === null) {
            try {
                $this->userGradesColumns = $this->getColumns('user_grades');
            } catch (Throwable $e) {
                $this->userGradesColumns = ['user_id', 'grade_level'];
            }
        }
        return $this->userGradesColumns;
    }

    private function emptyStats($userId, $status)
    {
        return [
            'user_id'            => (int) $userId,
            'status'             => $status,
            'phase_assignments'  => 0,
            'subjects'           => 0,
            'grades'             => 0,
            'unmatched_subjects' => [],
            'skipped_grades'     => [],
        ];
    }
}
