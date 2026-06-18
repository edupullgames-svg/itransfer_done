-- ============================================================================
-- DIAGNOSTIC: Fredelika Phase Assignment Data (User ID: 609)
-- ============================================================================
-- This query reveals exactly what's in user_phase_assignments for Fredelika
-- to identify why both subjects are showing in both phases
-- ============================================================================

-- 1. Show ALL phase assignments for Fredelika
SELECT 
    upa.id,
    upa.user_id,
    upa.phase,
    upa.grade_level,
    upa.subject_id,
    s.name as subject_name,
    upa.created_at
FROM user_phase_assignments upa
LEFT JOIN subjects s ON upa.subject_id = s.id
WHERE upa.user_id = 609
ORDER BY upa.phase, upa.grade_level, s.name;

-- 2. Show how the API groups this data (exactly what the API sees)
SELECT 
    upa.phase,
    GROUP_CONCAT(DISTINCT upa.grade_level ORDER BY upa.grade_level SEPARATOR ', ') as grades,
    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') as subjects,
    COUNT(*) as assignment_count
FROM user_phase_assignments upa
JOIN subjects s ON upa.subject_id = s.id
WHERE upa.user_id = 609
GROUP BY upa.phase
ORDER BY 
    CASE upa.phase 
        WHEN 'Foundation Phase' THEN 1
        WHEN 'Lower Primary' THEN 2
        WHEN 'Upper Primary' THEN 3
        WHEN 'Junior Secondary' THEN 4
        WHEN 'Senior Secondary' THEN 5
    END;

-- 3. Show what SHOULD be there (expected result)
SELECT '=== EXPECTED DATA (for comparison) ===' as diagnostic;
SELECT 'Upper Primary' as phase, '4, 7' as grades, 'Mathematics' as subjects
UNION ALL
SELECT 'Junior Secondary' as phase, '8, 9' as grades, 'Accounting' as subjects;

-- 4. Show subject IDs for reference
SELECT id, name FROM subjects WHERE name IN ('Mathematics', 'Accounting') ORDER BY name;

-- 5. Count total assignments to identify duplicates
SELECT 
    phase,
    grade_level,
    subject_id,
    COUNT(*) as duplicate_count
FROM user_phase_assignments
WHERE user_id = 609
GROUP BY phase, grade_level, subject_id
HAVING COUNT(*) > 1;
