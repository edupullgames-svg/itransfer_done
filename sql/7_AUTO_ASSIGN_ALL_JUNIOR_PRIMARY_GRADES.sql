-- =====================================================
-- SCRIPT 7: AUTO-ASSIGN ALL JUNIOR PRIMARY GRADES
-- Purpose: If teacher has ANY grade (1, 2, or 3), assign ALL three grades
-- Reason: Junior Primary is one phase - teachers teach all grades 1-3
-- =====================================================

-- STEP 1: Identify teachers who have at least one Junior Primary grade
SELECT 
    'BEFORE FIX' as status,
    u.id,
    u.name,
    GROUP_CONCAT(DISTINCT ug.grade_level ORDER BY ug.grade_level) as current_grades,
    CASE 
        WHEN GROUP_CONCAT(DISTINCT ug.grade_level ORDER BY ug.grade_level) = '1,2,3' THEN 'COMPLETE'
        ELSE 'INCOMPLETE'
    END as grade_status
FROM users u
INNER JOIN user_grades ug ON u.id = ug.user_id
WHERE ug.grade_level IN (1, 2, 3)
GROUP BY u.id, u.name
ORDER BY grade_status DESC, u.name;

-- STEP 2: Add missing grades to Junior Primary teachers
-- For each teacher with any JP grade, ensure they have grades 1, 2, AND 3

INSERT IGNORE INTO user_grades (user_id, grade_level, created_at)
SELECT DISTINCT
    ug.user_id,
    jp_grades.grade_level,
    NOW()
FROM user_grades ug
CROSS JOIN (
    SELECT 1 as grade_level
    UNION SELECT 2
    UNION SELECT 3
) jp_grades
WHERE ug.grade_level IN (1, 2, 3)  -- Teacher has at least one JP grade
AND NOT EXISTS (
    -- Don't insert if they already have this grade
    SELECT 1 
    FROM user_grades ug2 
    WHERE ug2.user_id = ug.user_id 
    AND ug2.grade_level = jp_grades.grade_level
);

-- STEP 3: Verify the fix
SELECT 
    'AFTER FIX' as status,
    u.id,
    u.name,
    GROUP_CONCAT(DISTINCT ug.grade_level ORDER BY ug.grade_level) as current_grades,
    CASE 
        WHEN GROUP_CONCAT(DISTINCT ug.grade_level ORDER BY ug.grade_level) LIKE '%1%' 
         AND GROUP_CONCAT(DISTINCT ug.grade_level ORDER BY ug.grade_level) LIKE '%2%'
         AND GROUP_CONCAT(DISTINCT ug.grade_level ORDER BY ug.grade_level) LIKE '%3%'
        THEN 'COMPLETE ✓'
        ELSE 'INCOMPLETE ✗'
    END as grade_status
FROM users u
INNER JOIN user_grades ug ON u.id = ug.user_id
WHERE ug.grade_level IN (1, 2, 3)
GROUP BY u.id, u.name
ORDER BY u.name;

-- STEP 4: Summary Report
SELECT 
    'SUMMARY' as report_type,
    COUNT(DISTINCT user_id) as total_jp_teachers,
    SUM(CASE WHEN has_all_grades = 1 THEN 1 ELSE 0 END) as teachers_with_complete_grades,
    SUM(CASE WHEN has_all_grades = 0 THEN 1 ELSE 0 END) as teachers_with_incomplete_grades
FROM (
    SELECT 
        ug.user_id,
        CASE 
            WHEN COUNT(DISTINCT CASE WHEN ug.grade_level IN (1,2,3) THEN ug.grade_level END) = 3 
            THEN 1 
            ELSE 0 
        END as has_all_grades
    FROM user_grades ug
    WHERE ug.grade_level IN (1, 2, 3)
    GROUP BY ug.user_id
) grade_check;
