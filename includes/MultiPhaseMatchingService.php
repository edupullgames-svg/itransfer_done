<?php
/**
 * Multi-Phase Matching Service
 * Handles teachers who teach across multiple phases
 * Matches multi-phase teachers with both single and multi-phase teachers
 */

class MultiPhaseMatchingService {
    private $pdo;
    
    // Phase hierarchy for scoring
    private $phaseHierarchy = [
        'Junior Primary' => 1,
        'Upper Primary' => 2,
        'Junior Secondary' => 3,
        'Senior Secondary' => 4
    ];
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Get all teaching phases for a user based on grades taught
     * Returns array like: ["Upper Primary", "Junior Secondary"]
     */
    public function getUserTeachingPhases($userId) {
        $stmt = $this->pdo->prepare("
            SELECT DISTINCT grade_level 
            FROM user_grades 
            WHERE user_id = ? 
            ORDER BY grade_level
        ");
        $stmt->execute([$userId]);
        $grades = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($grades)) {
            return ['Unknown'];
        }
        
        $phases = [];
        
        // Junior Primary: Grades 0-3
        if (count(array_filter($grades, fn($g) => $g >= 0 && $g <= 3)) > 0) {
            $phases[] = 'Junior Primary';
        }
        
        // Upper Primary: Grades 4-7
        if (count(array_filter($grades, fn($g) => $g >= 4 && $g <= 7)) > 0) {
            $phases[] = 'Upper Primary';
        }
        
        // Junior Secondary: Grades 8-10
        if (count(array_filter($grades, fn($g) => $g >= 8 && $g <= 10)) > 0) {
            $phases[] = 'Junior Secondary';
        }
        
        // Senior Secondary: Grades 11-12
        if (count(array_filter($grades, fn($g) => $g >= 11 && $g <= 12)) > 0) {
            $phases[] = 'Senior Secondary';
        }
        
        return empty($phases) ? ['Unknown'] : $phases;
    }
    
    /**
     * Calculate enhanced phase score for multi-phase teachers
     * 
     * Scoring Logic:
     * - Exact phase overlap: 100 points per phase
     * - Adjacent phase: 60 points per phase
     * - Multi-phase bonus: +20 if both teach multiple phases
     * - Subject + Grade alignment: Additional weight
     */
    public function calculateMultiPhaseScore($userAId, $userBId) {
        $phasesA = $this->getUserTeachingPhases($userAId);
        $phasesB = $this->getUserTeachingPhases($userBId);
        
        $isMultiPhaseA = count($phasesA) > 1;
        $isMultiPhaseB = count($phasesB) > 1;
        
        // Find overlapping phases
        $overlappingPhases = array_intersect($phasesA, $phasesB);
        $overlapCount = count($overlappingPhases);
        
        // Calculate base score
        $baseScore = 0;
        
        if ($overlapCount > 0) {
            // Perfect overlap - 100 points per overlapping phase
            $baseScore = min(100, $overlapCount * 50);
        } else {
            // Check for adjacent phases
            $adjacentScore = $this->calculateAdjacentPhaseScore($phasesA, $phasesB);
            $baseScore = $adjacentScore;
        }
        
        // Multi-phase bonus
        if ($isMultiPhaseA && $isMultiPhaseB) {
            $baseScore = min(100, $baseScore + 20);
        }
        
        // Get subject and grade alignment for additional weighting
        $subjectScore = $this->calculateSubjectAlignment($userAId, $userBId);
        $gradeScore = $this->calculateGradeAlignment($userAId, $userBId);
        
        // Weighted final score
        $finalScore = ($baseScore * 0.5) + ($subjectScore * 0.3) + ($gradeScore * 0.2);
        
        return [
            'phase_score' => round($finalScore),
            'phases_a' => $phasesA,
            'phases_b' => $phasesB,
            'overlapping_phases' => array_values($overlappingPhases),
            'overlap_count' => $overlapCount,
            'is_multi_phase_match' => $isMultiPhaseA && $isMultiPhaseB,
            'is_multi_phase_a' => $isMultiPhaseA,
            'is_multi_phase_b' => $isMultiPhaseB
        ];
    }
    
    /**
     * Calculate score for adjacent phases
     */
    private function calculateAdjacentPhaseScore($phasesA, $phasesB) {
        $adjacentPairs = [
            ['Junior Primary', 'Upper Primary'],
            ['Upper Primary', 'Junior Secondary'],
            ['Junior Secondary', 'Senior Secondary']
        ];
        
        $score = 0;
        
        foreach ($phasesA as $phaseA) {
            foreach ($phasesB as $phaseB) {
                foreach ($adjacentPairs as $pair) {
                    if (($phaseA === $pair[0] && $phaseB === $pair[1]) ||
                        ($phaseA === $pair[1] && $phaseB === $pair[0])) {
                        $score += 30;
                    }
                }
            }
        }
        
        return min(60, $score);
    }
    
    /**
     * Calculate subject alignment between two teachers
     */
    private function calculateSubjectAlignment($userAId, $userBId) {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT sa.subject_id) as common,
                   (SELECT COUNT(DISTINCT subject_id) FROM user_subjects WHERE user_id = ?) as total_a,
                   (SELECT COUNT(DISTINCT subject_id) FROM user_subjects WHERE user_id = ?) as total_b
            FROM user_subjects sa
            INNER JOIN user_subjects sb ON sa.subject_id = sb.subject_id
            WHERE sa.user_id = ? AND sb.user_id = ?
        ");
        $stmt->execute([$userAId, $userBId, $userAId, $userBId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$result || $result['total_a'] == 0) return 40;
        
        $overlapPercent = ($result['common'] / max($result['total_a'], $result['total_b'])) * 100;
        return round($overlapPercent);
    }
    
    /**
     * Calculate grade alignment
     */
    private function calculateGradeAlignment($userAId, $userBId) {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT ga.grade_level) as common,
                   (SELECT COUNT(DISTINCT grade_level) FROM user_grades WHERE user_id = ?) as total_a
            FROM user_grades ga
            INNER JOIN user_grades gb ON ga.grade_level = gb.grade_level
            WHERE ga.user_id = ? AND gb.user_id = ?
        ");
        $stmt->execute([$userAId, $userAId, $userBId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$result || $result['total_a'] == 0) return 50;
        
        $overlapPercent = ($result['common'] / $result['total_a']) * 100;
        return round($overlapPercent);
    }
    
    /**
     * Get formatted phase display for UI
     */
    public function getPhaseDisplay($phases) {
        if (empty($phases)) return 'Unknown';
        
        if (count($phases) === 1) {
            return $phases[0];
        }
        
        // Multi-phase display
        return implode(' + ', $phases);
    }
    
    /**
     * Get phase badge HTML for UI
     */
    public function getPhaseBadgeHTML($phases, $size = 'normal') {
        if (empty($phases)) {
            return '<span class="phase-badge phase-unknown">Unknown</span>';
        }
        
        $html = '';
        $sizeClass = $size === 'small' ? 'phase-badge-small' : '';
        
        foreach ($phases as $phase) {
            $class = $this->getPhaseClass($phase);
            $html .= sprintf(
                '<span class="phase-badge %s %s" title="%s">%s</span>',
                $class,
                $sizeClass,
                htmlspecialchars($phase),
                $this->getPhaseShortName($phase)
            );
        }
        
        return $html;
    }
    
    /**
     * Get CSS class for phase
     */
    private function getPhaseClass($phase) {
        $classMap = [
            'Junior Primary' => 'phase-junior-primary',
            'Upper Primary' => 'phase-upper-primary',
            'Junior Secondary' => 'phase-junior-secondary',
            'Senior Secondary' => 'phase-senior-secondary'
        ];
        
        return $classMap[$phase] ?? 'phase-unknown';
    }
    
    /**
     * Get short name for phase badges
     */
    private function getPhaseShortName($phase) {
        $shortNames = [
            'Junior Primary' => 'JP',
            'Upper Primary' => 'UP',
            'Junior Secondary' => 'JS',
            'Senior Secondary' => 'SS'
        ];
        
        return $shortNames[$phase] ?? '??';
    }
}
