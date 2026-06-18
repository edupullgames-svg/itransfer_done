-- =====================================================
-- FIX USER DATA MIGRATION - BRUTAL HONEST FIX
-- =====================================================
-- This script fixes the corrupted user_grades and user_subjects data
-- by extracting the REAL data from transfer_requests table
-- =====================================================

-- STEP 1: Backup current data (just in case)
CREATE TABLE IF NOT EXISTS user_grades_backup_20260101 AS SELECT * FROM user_grades;
CREATE TABLE IF NOT EXISTS user_subjects_backup_20260101 AS SELECT * FROM user_subjects;

-- STEP 2: Clear corrupted default data
TRUNCATE TABLE user_grades;
TRUNCATE TABLE user_subjects;

-- STEP 3: Populate user_grades with REAL data from transfer_requests
INSERT INTO user_grades (user_id, grade_level, is_primary, created_at, updated_at)
SELECT 
    tr.user_id,
    CAST(TRIM(grade_val) AS UNSIGNED) as grade_level,
    1 as is_primary,
    NOW(),
    NOW()
FROM transfer_requests tr
CROSS JOIN JSON_TABLE(
    CONCAT('["', REPLACE(REPLACE(tr.grades, ' ', ''), ',', '","'), '"]'),
    '$[*]' COLUMNS (grade_val VARCHAR(10) PATH '$')
) as grades_json
WHERE tr.user_id IS NOT NULL 
  AND tr.grades IS NOT NULL 
  AND tr.grades != ''
  AND TRIM(grade_val) REGEXP '^[0-9]+$'
GROUP BY tr.user_id, CAST(TRIM(grade_val) AS UNSIGNED)
ORDER BY tr.user_id, grade_level;

-- STEP 4: Populate user_subjects with REAL data from transfer_requests
INSERT INTO user_subjects (user_id, subject_id, proficiency_level, years_teaching, is_primary, created_at, updated_at)
SELECT 
    tr.user_id,
    s.id as subject_id,
    'intermediate' as proficiency_level,
    0 as years_teaching,
    1 as is_primary,
    NOW(),
    NOW()
FROM transfer_requests tr
CROSS JOIN JSON_TABLE(
    CONCAT('["', REPLACE(tr.subjects, ',', '","'), '"]'),
    '$[*]' COLUMNS (subject_name VARCHAR(255) PATH '$')
) as subjects_json
INNER JOIN subjects s ON TRIM(subjects_json.subject_name) = s.name
WHERE tr.user_id IS NOT NULL 
  AND tr.subjects IS NOT NULL 
  AND tr.subjects != ''
GROUP BY tr.user_id, s.id
ORDER BY tr.user_id, s.id;

-- STEP 5: Verify the fix
SELECT 
    'user_grades' as table_name,
    COUNT(*) as total_rows,
    COUNT(DISTINCT user_id) as unique_users,
    COUNT(DISTINCT grade_level) as unique_grades
FROM user_grades
UNION ALL
SELECT 
    'user_subjects' as table_name,
    COUNT(*) as total_rows,
    COUNT(DISTINCT user_id) as unique_users,
    COUNT(DISTINCT subject_id) as unique_subjects
FROM user_subjects;

-- STEP 6: Check Fredelika specifically (user_id = 609)
SELECT 
    'Fredelika Grades' as info,
    GROUP_CONCAT(DISTINCT grade_level ORDER BY grade_level) as grades
FROM user_grades 
WHERE user_id = 609
UNION ALL
SELECT 
    'Fredelika Subjects' as info,
    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name) as subjects
FROM user_subjects us
JOIN subjects s ON us.subject_id = s.id
WHERE us.user_id = 609;
