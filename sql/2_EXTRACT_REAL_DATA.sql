-- EXTRACT REAL DATA: Pull actual grades and subjects from transfer_requests
-- This clears garbage data and populates with real user data

-- Step 1: Clear ALL garbage data
DELETE FROM user_grades;
DELETE FROM user_subjects;

-- Step 2: Extract GRADES from transfer_requests
-- Parses comma-separated grade values like "4,7,8,9"
INSERT INTO user_grades (user_id, grade_level, created_at)
SELECT DISTINCT
    tr.user_id,
    CAST(TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(tr.grades, ',', numbers.n), ',', -1)) AS UNSIGNED) as grade_level,
    NOW()
FROM transfer_requests tr
CROSS JOIN (
    SELECT 1 n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 
    UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10
    UNION SELECT 11 UNION SELECT 12 UNION SELECT 13
) numbers
WHERE tr.grades IS NOT NULL 
AND tr.grades != ''
AND tr.grades != '0'
AND CHAR_LENGTH(tr.grades) - CHAR_LENGTH(REPLACE(tr.grades, ',', '')) >= numbers.n - 1
AND TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(tr.grades, ',', numbers.n), ',', -1)) != ''
AND TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(tr.grades, ',', numbers.n), ',', -1)) != '0'
ORDER BY tr.user_id, grade_level;

-- Step 3: Extract SUBJECTS from transfer_requests and match to subjects.id
-- Parses comma-separated subject names like "Mathematics,Accounting"
INSERT INTO user_subjects (user_id, subject_id, created_at)
SELECT DISTINCT
    tr.user_id,
    s.id as subject_id,
    NOW()
FROM transfer_requests tr
CROSS JOIN (
    SELECT 1 n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 
    UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10
) numbers
INNER JOIN subjects s ON LOWER(TRIM(s.name)) = LOWER(TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(tr.subjects, ',', numbers.n), ',', -1)))
WHERE tr.subjects IS NOT NULL 
AND tr.subjects != ''
AND CHAR_LENGTH(tr.subjects) - CHAR_LENGTH(REPLACE(tr.subjects, ',', '')) >= numbers.n - 1
AND TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(tr.subjects, ',', numbers.n), ',', -1)) != ''
ORDER BY tr.user_id, s.id;

-- Verification queries
SELECT 'Grades extracted' as status, COUNT(*) as total_rows, COUNT(DISTINCT user_id) as unique_users FROM user_grades;
SELECT 'Subjects extracted' as status, COUNT(*) as total_rows, COUNT(DISTINCT user_id) as unique_users FROM user_subjects;
