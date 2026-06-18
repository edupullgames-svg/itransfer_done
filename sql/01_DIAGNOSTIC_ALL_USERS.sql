-- ============================================================================
-- DIAGNOSTIC SQL: Identify Phase/Grade/Subject Data Issues - ALL USERS
-- ============================================================================
-- Purpose: Read-only analysis showing ALL 358 users and their phase status
-- Author: Enterprise Database Audit
-- Date: 2026-01-03
-- Run Time: ~10 seconds
-- ============================================================================

SET @timestamp = NOW();

-- ============================================================================
-- SECTION 1: OVERALL SYSTEM STATISTICS
-- ============================================================================

SELECT '1. SYSTEM OVERVIEW - ALL USERS' as section;

SELECT 
    (SELECT COUNT(*) FROM users WHERE role IN ('teacher', 'hod', 'principal')) as total_teaching_staff,
    (SELECT COUNT(DISTINCT user_id) FROM user_phase_assignments) as users_with_phase_assignments,
    (SELECT COUNT(*) FROM users WHERE role IN ('teacher', 'hod', 'principal')
     AND id NOT IN (SELECT DISTINCT user_id FROM user_phase_assignments)) as users_missing_assignments,
    (SELECT COUNT(DISTINCT user_id) FROM user_grades) as users_with_grades,
    (SELECT COUNT(DISTINCT user_id) FROM user_subjects) as users_with_subjects,
    (SELECT COUNT(*) FROM user_phase_assignments) as total_phase_assignment_records;

-- ============================================================================
-- SECTION 2: Users WITHOUT Phase Assignments (Need Fixing)
-- ============================================================================

SELECT '2. USERS MISSING PHASE ASSIGNMENTS (Sample 20)' as section;

SELECT 
    u.id,
    u.name,
    u.email,
    u.role,
    (SELECT COUNT(*) FROM user_grades ug WHERE ug.user_id = u.id) as has_grades,
    (SELECT COUNT(*) FROM user_subjects us WHERE us.user_id = u.id) as has_subjects,
    'NEEDS PHASE ASSIGNMENT' as status
FROM users u
WHERE u.role IN ('teacher', 'hod', 'principal')
AND u.id NOT IN (SELECT DISTINCT user_id FROM user_phase_assignments)
ORDER BY u.id
LIMIT 20;

-- ============================================================================
-- SECTION 3: Cross-Phase Subject Contamination
-- ============================================================================

SELECT '3. CROSS-PHASE CONTAMINATION (Users with same subject in multiple phases)' as section;

SELECT 
    upa.user_id,
    u.name,
    s.name as subject_name,
    GROUP_CONCAT(DISTINCT upa.phase ORDER BY upa.phase SEPARATOR ', ') as appears_in_phases,
    COUNT(DISTINCT upa.phase) as phase_count,
    'CONTAMINATION' as issue
FROM user_phase_assignments upa
INNER JOIN users u ON upa.user_id = u.id
INNER JOIN subjects s ON upa.subject_id = s.id
GROUP BY upa.user_id, upa.subject_id, u.name, s.name
HAVING COUNT(DISTINCT upa.phase) > 1
ORDER BY u.name, s.name
LIMIT 50;

-- ============================================================================
-- SECTION 4: Phase-Grade Alignment Issues
-- ============================================================================

SELECT '4. PHASE-GRADE MISALIGNMENT' as section;

SELECT 
    upa.user_id,
    u.name,
    upa.phase,
    GROUP_CONCAT(DISTINCT upa.grade_level ORDER BY upa.grade_level) as assigned_grades,
    CASE upa.phase
        WHEN 'Junior Primary' THEN '0-3'
        WHEN 'Upper Primary' THEN '4-7'
        WHEN 'Junior Secondary' THEN '8-10'
        WHEN 'Senior Secondary' THEN '11-12'
        ELSE 'Unknown'
    END as expected_grades,
    'MISALIGNED' as issue
FROM user_phase_assignments upa
INNER JOIN users u ON upa.user_id = u.id
WHERE 
    (upa.phase = 'Junior Primary' AND upa.grade_level NOT IN (0,1,2,3)) OR
    (upa.phase = 'Upper Primary' AND upa.grade_level NOT IN (4,5,6,7)) OR
    (upa.phase = 'Junior Secondary' AND upa.grade_level NOT IN (8,9,10)) OR
    (upa.phase = 'Senior Secondary' AND upa.grade_level NOT IN (11,12))
GROUP BY upa.user_id, upa.phase, u.name
ORDER BY u.name
LIMIT 50;

-- ============================================================================
-- SECTION 5: Test Users (Frederika 609 & Magano 639)
-- ============================================================================

SELECT '5. TEST USERS - Frederika 609 & Magano 639' as section;

SELECT 
    u.id,
    u.name,
    u.email,
    COALESCE(upa.phase, 'NO PHASE') as phase,
    COALESCE(GROUP_CONCAT(DISTINCT upa.grade_level ORDER BY upa.grade_level), 'NO GRADES') as grades,
    COALESCE(GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', '), 'NO SUBJECTS') as subjects
FROM users u
LEFT JOIN user_phase_assignments upa ON u.id = upa.user_id
LEFT JOIN subjects s ON upa.subject_id = s.id AND upa.phase = upa.phase
WHERE u.id IN (609, 639)
GROUP BY u.id, u.name, u.email, upa.phase
ORDER BY u.id, 
    CASE upa.phase
        WHEN 'Junior Primary' THEN 1
        WHEN 'Upper Primary' THEN 2
        WHEN 'Junior Secondary' THEN 3
        WHEN 'Senior Secondary' THEN 4
        ELSE 5
    END;

-- ============================================================================
-- SECTION 6: Users WITH Phase Assignments (Working Correctly - Sample 10)
-- ============================================================================

SELECT '6. SAMPLE USERS WITH ASSIGNMENTS (First 10)' as section;

SELECT 
    u.id,
    u.name,
    upa.phase,
    GROUP_CONCAT(DISTINCT upa.grade_level ORDER BY upa.grade_level) as grades,
    COUNT(DISTINCT upa.subject_id) as subject_count,
    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') as subjects
FROM users u
INNER JOIN user_phase_assignments upa ON u.id = upa.user_id
INNER JOIN subjects s ON upa.subject_id = s.id
WHERE u.role IN ('teacher', 'hod', 'principal')
GROUP BY u.id, u.name, upa.phase
ORDER BY u.id, 
    CASE upa.phase
        WHEN 'Junior Primary' THEN 1
        WHEN 'Upper Primary' THEN 2
        WHEN 'Junior Secondary' THEN 3
        WHEN 'Senior Secondary' THEN 4
        ELSE 5
    END
LIMIT 10;

-- ============================================================================
-- SECTION 7: FINAL SUMMARY
-- ============================================================================

SELECT '7. DIAGNOSTIC SUMMARY' as section;

SELECT 
    'Total Teaching Staff' as metric,
    COUNT(*) as count
FROM users WHERE role IN ('teacher', 'hod', 'principal')
UNION ALL
SELECT 
    'Users WITH Phase Assignments' as metric,
    COUNT(DISTINCT user_id) as count
FROM user_phase_assignments
UNION ALL
SELECT 
    'Users MISSING Phase Assignments' as metric,
    COUNT(*) as count
FROM users WHERE role IN ('teacher', 'hod', 'principal')
AND id NOT IN (SELECT DISTINCT user_id FROM user_phase_assignments)
UNION ALL
SELECT 
    'Total Phase Assignment Records' as metric,
    COUNT(*) as count
FROM user_phase_assignments
UNION ALL
SELECT 
    'Contamination Cases (Same subject in multiple phases)' as metric,
    COUNT(*) as count
FROM (
    SELECT user_id, subject_id
    FROM user_phase_assignments
    GROUP BY user_id, subject_id
    HAVING COUNT(DISTINCT phase) > 1
) contaminated
UNION ALL
SELECT 
    'Misaligned Grade Cases' as metric,
    COUNT(*) as count
FROM (
    SELECT DISTINCT user_id
    FROM user_phase_assignments
    WHERE 
        (phase = 'Junior Primary' AND grade_level NOT IN (0,1,2,3)) OR
        (phase = 'Upper Primary' AND grade_level NOT IN (4,5,6,7)) OR
        (phase = 'Junior Secondary' AND grade_level NOT IN (8,9,10)) OR
        (phase = 'Senior Secondary' AND grade_level NOT IN (11,12))
) misaligned;
