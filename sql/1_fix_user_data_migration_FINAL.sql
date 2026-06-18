-- STEP 1: Fix User Data Migration
-- This extracts real grades and subjects from transfer_requests JSON
-- and populates user_grades and user_subjects tables correctly

-- Backup current data (just in case)
CREATE TABLE IF NOT EXISTS user_grades_backup_20250118 AS SELECT * FROM user_grades;
CREATE TABLE IF NOT EXISTS user_subjects_backup_20250118 AS SELECT * FROM user_subjects;

-- Clear incorrect data
DELETE FROM user_grades;
DELETE FROM user_subjects;

-- Extract and insert GRADES from transfer_requests
INSERT INTO user_grades (user_id, grade_level)
SELECT DISTINCT
    tr.user_id,
    CAST(TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(tr.grade_levels, ',', numbers.n), ',', -1)) AS UNSIGNED) as grade_level
FROM transfer_requests tr
CROSS JOIN (
    SELECT 1 n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 
    UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10
) numbers
WHERE tr.grade_levels IS NOT NULL 
AND tr.grade_levels != ''
AND CHAR_LENGTH(tr.grade_levels) - CHAR_LENGTH(REPLACE(tr.grade_levels, ',', '')) >= numbers.n - 1
AND tr.status = 'active'
ORDER BY tr.user_id, grade_level;

-- Extract and insert SUBJECTS from transfer_requests
INSERT INTO user_subjects (user_id, subject_id)
SELECT DISTINCT
    tr.user_id,
    s.id as subject_id
FROM transfer_requests tr
CROSS JOIN (
    SELECT 1 n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 
    UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10
) numbers
INNER JOIN subjects s ON s.name = TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(tr.subjects, ',', numbers.n), ',', -1))
WHERE tr.subjects IS NOT NULL 
AND tr.subjects != ''
AND CHAR_LENGTH(tr.subjects) - CHAR_LENGTH(REPLACE(tr.subjects, ',', '')) >= numbers.n - 1
AND tr.status = 'active'
ORDER BY tr.user_id, s.id;

-- Verify the fix worked
SELECT 
    'Migration Complete' as status,
    (SELECT COUNT(DISTINCT user_id) FROM user_grades) as users_with_grades,
    (SELECT COUNT(DISTINCT user_id) FROM user_subjects) as users_with_subjects,
    (SELECT COUNT(*) FROM user_grades) as total_grade_records,
    (SELECT COUNT(*) FROM user_subjects) as total_subject_records;
