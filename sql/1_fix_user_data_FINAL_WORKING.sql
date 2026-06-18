-- ========================================
-- STEP 1: FIX USER DATA MIGRATION
-- Extract real grades and subjects from transfer_requests
-- ========================================

-- Clean out the garbage default data
DELETE FROM user_grades WHERE user_id IN (SELECT DISTINCT user_id FROM transfer_requests WHERE status = 'active');
DELETE FROM user_subjects WHERE user_id IN (SELECT DISTINCT user_id FROM transfer_requests WHERE status = 'active');

-- Extract and insert GRADES from transfer_requests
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

-- Success message
SELECT 'Data migration completed successfully!' as status;
