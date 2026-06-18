-- ============================================
-- ITRANSFER DATA MIGRATION FIX - FINAL VERSION
-- ============================================
-- This script extracts real grades and subjects from transfer_requests
-- and populates user_grades and user_subjects tables correctly
-- ============================================

-- STEP 1: Backup existing data (optional but recommended)
CREATE TABLE IF NOT EXISTS user_grades_backup AS SELECT * FROM user_grades;
CREATE TABLE IF NOT EXISTS user_subjects_backup AS SELECT * FROM user_subjects;

-- STEP 2: Clear incorrect data
DELETE FROM user_grades;
DELETE FROM user_subjects;

-- STEP 3: Extract and insert GRADES from transfer_requests
-- Column 8 in transfer_requests is 'grades' (e.g., '4,7,8,9')
INSERT INTO user_grades (user_id, grade_level)
SELECT DISTINCT
    tr.user_id,
    CAST(TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(tr.grades, ',', numbers.n), ',', -1)) AS UNSIGNED) as grade_level
FROM transfer_requests tr
CROSS JOIN (
    SELECT 1 n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 
    UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10
) numbers
WHERE tr.grades IS NOT NULL 
AND tr.grades != ''
AND CHAR_LENGTH(tr.grades) - CHAR_LENGTH(REPLACE(tr.grades, ',', '')) >= numbers.n - 1
AND tr.status = 'active'
ORDER BY tr.user_id, grade_level;

-- STEP 4: Extract and insert SUBJECTS from transfer_requests
-- Column 7 in transfer_requests is 'subjects' (e.g., 'Mathematics,Accounting')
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
ORDER BY tr.user_id, s.name;

-- STEP 5: Verify the fix worked
SELECT 
    'Data Migration Complete' as status,
    (SELECT COUNT(*) FROM user_grades) as total_grades_inserted,
    (SELECT COUNT(*) FROM user_subjects) as total_subjects_inserted;
