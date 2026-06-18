-- ============================================================================
-- VERIFICATION SQL: Confirm Phase Assignments Are Correct
-- ============================================================================
-- Purpose: Visual verification after running the global fix
-- Author: Enterprise Database Audit
-- Date: 2026-01-03
-- Run Time: ~10 seconds
-- ============================================================================

SELECT '========================================' as '';
SELECT 'VERIFICATION REPORT: POST-FIX ANALYSIS' as '';
SELECT CONCAT('Timestamp: ', NOW()) as '';
SELECT '========================================' as '';

-- ============================================================================
-- TEST 1: Frederika (609) Should Match Magano (639) at 100%
-- ============================================================================

SELECT '1. TEST USERS (Frederika & Magano)' as section;

SELECT 
    u.id,
    u.name,
    upa.phase,
    GROUP_CONCAT(DISTINCT upa.grade_level ORDER BY upa.grade_level) as grades,
    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') as subjects,
    COUNT(DISTINCT s.id) as subject_count
FROM users u
INNER JOIN user_phase_assignments upa ON u.id = upa.user_id
INNER JOIN subjects s ON upa.subject_id = s.id
WHERE u.id IN (609, 639)
GROUP BY u.id, u.name, upa.phase
ORDER BY u.id, 
    CASE upa.phase
        WHEN 'Junior Primary' THEN 1
        WHEN 'Upper Primary' THEN 2
        WHEN 'Junior Secondary' THEN 3
        WHEN 'Senior Secondary' THEN 4
    END;

-- ============================================================================
-- TEST 2: Cross-Phase Contamination Check
-- ============================================================================

SELECT '2. CROSS-PHASE CONTAMINATION (Should be ZERO)' as section;

SELECT 
    upa.user_id,
    u.name,
    s.name as subject_name,
    GROUP_CONCAT(DISTINCT upa.phase ORDER BY upa.phase) as appears_in_phases,
    COUNT(DISTINCT upa.phase) as phase_count
FROM user_phase_assignments upa
INNER JOIN users u ON upa.user_id = u.id
INNER JOIN subjects s ON upa.subject_id = s.id
GROUP BY upa.user_id, s.name
HAVING COUNT(DISTINCT upa.phase) > 1
ORDER BY u.name, s.name
LIMIT 20;

-- If zero results, show success message
SELECT 
    CASE 
        WHEN COUNT(*) = 0 THEN '✓ NO CONTAMINATION DETECTED - FIX SUCCESSFUL'
        ELSE CONCAT('✗ ', COUNT(*), ' CONTAMINATION CASES STILL EXIST')
    END as status
FROM (
    SELECT user_id, subject_id
    FROM user_phase_assignments
    GROUP BY user_id, subject_id
    HAVING COUNT(DISTINCT phase) > 1
) contaminated;

-- ============================================================================
-- TEST 3: Phase-Grade Alignment Check
-- ============================================================================

SELECT '3. PHASE-GRADE ALIGNMENT (Should be ZERO mismatches)' as section;

SELECT 
    upa.user_id,
    u.name,
    upa.phase,
    upa.grade_level,
    CASE 
        WHEN upa.phase = 'Junior Primary' AND upa.grade_level NOT IN (0,1,2,3) THEN '✗ INVALID GRADE'
        WHEN upa.phase = 'Upper Primary' AND upa.grade_level NOT IN (4,5,6,7) THEN '✗ INVALID GRADE'
        WHEN upa.phase = 'Junior Secondary' AND upa.grade_level NOT IN (8,9,10) THEN '✗ INVALID GRADE'
        WHEN upa.phase = 'Senior Secondary' AND upa.grade_level NOT IN (11,12) THEN '✗ INVALID GRADE'
        ELSE '✓ Valid'
    END as status
FROM user_phase_assignments upa
INNER JOIN users u ON upa.user_id = u.id
WHERE 
    (upa.phase = 'Junior Primary' AND upa.grade_level NOT IN (0,1,2,3)) OR
    (upa.phase = 'Upper Primary' AND upa.grade_level NOT IN (4,5,6,7)) OR
    (upa.phase = 'Junior Secondary' AND upa.grade_level NOT IN (8,9,10)) OR
    (upa.phase = 'Senior Secondary' AND upa.grade_level NOT IN (11,12))
ORDER BY u.name
LIMIT 20;

-- If zero results, show success
SELECT 
    CASE 
        WHEN COUNT(*) = 0 THEN '✓ ALL GRADES CORRECTLY ALIGNED - FIX SUCCESSFUL'
        ELSE CONCAT('✗ ', COUNT(*), ' GRADE MISMATCHES STILL EXIST')
    END as status
FROM user_phase_assignments upa
WHERE 
    (upa.phase = 'Junior Primary' AND upa.grade_level NOT IN (0,1,2,3)) OR
    (upa.phase = 'Upper Primary' AND upa.grade_level NOT IN (4,5,6,7)) OR
    (upa.phase = 'Junior Secondary' AND upa.grade_level NOT IN (8,9,10)) OR
    (upa.phase = 'Senior Secondary' AND upa.grade_level NOT IN (11,12));

-- ============================================================================
-- TEST 4: Junior Primary Core Subjects Check
-- ============================================================================

SELECT '4. JUNIOR PRIMARY CORE SUBJECTS' as section;

SELECT 
    u.id,
    u.name,
    COUNT(DISTINCT upa.subject_id) as total_subjects,
    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') as subjects,
    CASE 
        WHEN COUNT(DISTINCT upa.subject_id) < 8 THEN '⚠ MISSING CORE SUBJECTS'
        ELSE '✓ Complete'
    END as status
FROM users u
INNER JOIN user_phase_assignments upa ON u.id = upa.user_id
INNER JOIN subjects s ON upa.subject_id = s.id
WHERE upa.phase = 'Junior Primary'
GROUP BY u.id, u.name
ORDER BY total_subjects ASC
LIMIT 10;

-- ============================================================================
-- TEST 5: Overall Statistics
-- ============================================================================

SELECT '5. OVERALL STATISTICS' as section;

SELECT 
    'Total Users with Assignments' as metric,
    COUNT(DISTINCT user_id) as value
FROM user_phase_assignments
UNION ALL
SELECT 
    'Total Phase Assignments' as metric,
    COUNT(*) as value
FROM user_phase_assignments
UNION ALL
SELECT 
    'Users Teaching Multiple Phases' as metric,
    COUNT(*) as value
FROM (
    SELECT user_id
    FROM user_phase_assignments
    GROUP BY user_id
    HAVING COUNT(DISTINCT phase) > 1
) multi_phase
UNION ALL
SELECT 
    CONCAT('Users Teaching ', phase) as metric,
    COUNT(DISTINCT user_id) as value
FROM user_phase_assignments
GROUP BY phase
ORDER BY metric;

-- ============================================================================
-- TEST 6: Random Sample (10 Users)
-- ============================================================================

SELECT '6. RANDOM USER SAMPLE' as section;

SELECT 
    u.id,
    u.name,
    upa.phase,
    GROUP_CONCAT(DISTINCT upa.grade_level ORDER BY upa.grade_level) as grades,
    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') as subjects
FROM users u
INNER JOIN user_phase_assignments upa ON u.id = upa.user_id
INNER JOIN subjects s ON upa.subject_id = s.id
WHERE u.role IN ('teacher', 'hod', 'principal')
GROUP BY u.id, u.name, upa.phase
ORDER BY RAND()
LIMIT 30;

SELECT '========================================' as '';
SELECT 'END OF VERIFICATION REPORT' as '';
SELECT 'If all tests pass, the fix was successful!' as '';
SELECT '========================================' as '';
