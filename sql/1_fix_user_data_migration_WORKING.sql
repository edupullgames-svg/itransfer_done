-- ==============================================================
-- WORKING FIX: User Data Migration (No JSON_TABLE Issues)
-- ==============================================================
-- This script extracts real teaching data from transfer_requests
-- and populates user_grades and user_subjects tables correctly
-- ==============================================================

-- BACKUP: Create backup tables first
CREATE TABLE IF NOT EXISTS user_grades_backup AS SELECT * FROM user_grades;
CREATE TABLE IF NOT EXISTS user_subjects_backup AS SELECT * FROM user_subjects;

-- STEP 1: Clear garbage data
DELETE FROM user_grades WHERE user_id IN (SELECT user_id FROM transfer_requests);
DELETE FROM user_subjects WHERE user_id IN (SELECT user_id FROM transfer_requests);

-- STEP 2: Create temporary table for parsing
CREATE TEMPORARY TABLE IF NOT EXISTS temp_user_teaching_data (
    user_id INT,
    grade_level INT,
    subject_name VARCHAR(255),
    INDEX idx_user (user_id),
    INDEX idx_subject (subject_name)
);

-- STEP 3: Extract grades from transfer_requests
-- This handles comma-separated grade values
INSERT INTO user_grades (user_id, grade_level, created_at, updated_at)
SELECT DISTINCT
    tr.user_id,
    CAST(TRIM(grades_split.grade) AS UNSIGNED) as grade_level,
    NOW(),
    NOW()
FROM transfer_requests tr
JOIN (
    SELECT 1 as n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 
    UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10
) numbers
JOIN (
    SELECT 
        user_id,
        SUBSTRING_INDEX(SUBSTRING_INDEX(grades, ',', numbers.n), ',', -1) as grade
    FROM transfer_requests tr
    CROSS JOIN (
        SELECT 1 as n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 
        UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10
    ) numbers
    WHERE CHAR_LENGTH(grades) - CHAR_LENGTH(REPLACE(grades, ',', '')) >= numbers.n - 1
      AND grades IS NOT NULL 
      AND grades != ''
) grades_split ON tr.user_id = grades_split.user_id
WHERE tr.user_id IS NOT NULL
  AND TRIM(grades_split.grade) REGEXP '^[0-9]+$'
  AND CAST(TRIM(grades_split.grade) AS UNSIGNED) BETWEEN 1 AND 12
ORDER BY tr.user_id, grade_level;

-- STEP 4: Extract subjects from transfer_requests
-- This handles comma-separated subject values
INSERT INTO user_subjects (user_id, subject_id, proficiency_level, years_teaching, is_primary, created_at, updated_at)
SELECT DISTINCT
    subjects_split.user_id,
    s.id as subject_id,
    'intermediate' as proficiency_level,
    0 as years_teaching,
    1 as is_primary,
    NOW(),
    NOW()
FROM (
    SELECT 
        tr.user_id,
        TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(tr.subjects, ',', numbers.n), ',', -1)) as subject_name
    FROM transfer_requests tr
    CROSS JOIN (
        SELECT 1 as n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 
        UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10
    ) numbers
    WHERE CHAR_LENGTH(tr.subjects) - CHAR_LENGTH(REPLACE(tr.subjects, ',', '')) >= numbers.n - 1
      AND tr.subjects IS NOT NULL 
      AND tr.subjects != ''
      AND tr.user_id IS NOT NULL
) subjects_split
INNER JOIN subjects s ON subjects_split.subject_name = s.name
ORDER BY subjects_split.user_id, s.id;

-- STEP 5: Verify the fix for user 609 (Fredelika)
SELECT 
    'USER 609 GRADES:' as info,
    GROUP_CONCAT(DISTINCT grade_level ORDER BY grade_level) as grades
FROM user_grades 
WHERE user_id = 609;

SELECT 
    'USER 609 SUBJECTS:' as info,
    GROUP_CONCAT(s.name ORDER BY s.name) as subjects
FROM user_subjects us
INNER JOIN subjects s ON us.subject_id = s.id
WHERE us.user_id = 609;

-- STEP 6: Show statistics
SELECT 
    'TOTAL USERS WITH GRADES:' as metric,
    COUNT(DISTINCT user_id) as count
FROM user_grades;

SELECT 
    'TOTAL USERS WITH SUBJECTS:' as metric,
    COUNT(DISTINCT user_id) as count
FROM user_subjects;

-- Drop temporary table
DROP TEMPORARY TABLE IF EXISTS temp_user_teaching_data;

-- Success message
SELECT 'Migration completed successfully! Run 2_recalculate_matches.sql next.' as status;
