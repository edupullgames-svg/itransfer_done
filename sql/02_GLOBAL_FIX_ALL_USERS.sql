-- ============================================================================
-- GLOBAL FIX: Rebuild Phase Assignments for ALL Users
-- ============================================================================
-- Purpose: Clear incorrect data and rebuild from profiles.teaching_phases JSON
-- Author: Enterprise Database Fix
-- Date: 2026-01-03
-- IMPORTANT: Run 01_DIAGNOSTIC_ALL_USERS.sql first to understand current state
-- ============================================================================

SET @timestamp = NOW();
SET @fix_batch_id = CONCAT('FIX_', DATE_FORMAT(NOW(), '%Y%m%d_%H%i%s'));

START TRANSACTION;

-- ============================================================================
-- STEP 1: BACKUP EXISTING DATA
-- ============================================================================

SELECT CONCAT('Starting Global Fix: ', @fix_batch_id) as status;
SELECT 'STEP 1: Creating backups...' as step;

-- Create backup table with timestamp
SET @backup_table = CONCAT('user_phase_assignments_backup_', DATE_FORMAT(NOW(), '%Y%m%d_%H%i%s'));
SET @sql = CONCAT('CREATE TABLE ', @backup_table, ' AS SELECT * FROM user_phase_assignments');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SELECT CONCAT('✓ Backed up ', ROW_COUNT(), ' records to ', @backup_table) as status;

-- ============================================================================
-- STEP 2: CLEAR INCORRECT PHASE ASSIGNMENTS
-- ============================================================================

SELECT 'STEP 2: Clearing existing phase assignments...' as step;

DELETE FROM user_phase_assignments 
WHERE user_id IN (
    SELECT DISTINCT p.user_id 
    FROM profiles p
    INNER JOIN users u ON p.user_id = u.id
    WHERE u.role IN ('teacher', 'hod', 'principal')
    AND p.teaching_phases IS NOT NULL
    AND p.teaching_phases != ''
    AND p.teaching_phases != '{}'
    AND p.teaching_phases != 'null'
);

SELECT CONCAT('✓ Cleared ', ROW_COUNT(), ' existing assignments') as status;

-- ============================================================================
-- STEP 3: REBUILD FROM teaching_phases JSON
-- ============================================================================

SELECT 'STEP 3: Rebuilding phase assignments from JSON...' as step;

-- Create temporary table to parse JSON data
CREATE TEMPORARY TABLE temp_phase_rebuild (
    user_id INT,
    phase VARCHAR(50),
    grade_key VARCHAR(10),
    grade_level INT,
    subject_name VARCHAR(100),
    INDEX idx_user (user_id),
    INDEX idx_phase (phase)
);

-- ============================================================================
-- STEP 3A: Parse Junior Primary
-- ============================================================================

INSERT INTO temp_phase_rebuild (user_id, phase, grade_key, grade_level, subject_name)
SELECT 
    p.user_id,
    'Junior Primary' as phase,
    grade_keys.grade_key,
    CASE grade_keys.grade_key
        WHEN 'R' THEN 0
        WHEN '1' THEN 1
        WHEN '2' THEN 2
        WHEN '3' THEN 3
    END as grade_level,
    subject_data.subject_name
FROM profiles p
CROSS JOIN (
    SELECT 'R' as grade_key UNION ALL
    SELECT '1' UNION ALL
    SELECT '2' UNION ALL
    SELECT '3'
) grade_keys
CROSS JOIN (
    SELECT subject_name FROM (VALUES 
        ROW('English'),
        ROW('Mathematics'),
        ROW('Environmental Studies'),
        ROW('Religious & Moral Education'),
        ROW('Life Skills'),
        ROW('Physical Education'),
        ROW('Creative Arts'),
        ROW('Practical Activities')
    ) as subjects(subject_name)
) subject_data
INNER JOIN users u ON p.user_id = u.id
WHERE u.role IN ('teacher', 'hod', 'principal')
AND u.status = 'active'
AND p.teaching_phases IS NOT NULL
AND JSON_VALID(p.teaching_phases)
AND JSON_CONTAINS_PATH(p.teaching_phases, 'one', '$.\"Junior Primary\"');

SELECT CONCAT('✓ Parsed ', ROW_COUNT(), ' Junior Primary core subject assignments') as status;

-- Add second language for Junior Primary (from teaching_phases JSON)
-- This requires custom parsing based on your JSON structure
-- Placeholder: You'll need to adapt this based on actual JSON format

-- ============================================================================
-- STEP 3B: Parse Upper Primary
-- ============================================================================

INSERT INTO temp_phase_rebuild (user_id, phase, grade_key, grade_level, subject_name)
SELECT DISTINCT
    p.user_id,
    'Upper Primary' as phase,
    TRIM(grade_item) as grade_key,
    CAST(TRIM(grade_item) AS UNSIGNED) as grade_level,
    TRIM(subject_item) as subject_name
FROM profiles p
INNER JOIN users u ON p.user_id = u.id
CROSS JOIN (
    SELECT 4 as n UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7
) grades
CROSS JOIN (
    SELECT 1 as n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL 
    SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
) subject_nums
CROSS APPLY (
    SELECT 
        CAST(grades.n AS CHAR) as grade_item,
        JSON_UNQUOTE(JSON_EXTRACT(
            JSON_EXTRACT(p.teaching_phases, '$.\"Upper Primary\".subjects'),
            CONCAT('$[', subject_nums.n - 1, ']')
        )) as subject_item
) extracted
WHERE u.role IN ('teacher', 'hod', 'principal')
AND u.status = 'active'
AND p.teaching_phases IS NOT NULL
AND JSON_VALID(p.teaching_phases)
AND JSON_CONTAINS_PATH(p.teaching_phases, 'one', '$.\"Upper Primary\"')
AND JSON_CONTAINS(
    JSON_EXTRACT(p.teaching_phases, '$.\"Upper Primary\".grades'),
    CAST(grades.n AS JSON)
)
AND subject_item IS NOT NULL
AND subject_item != 'null';

SELECT CONCAT('✓ Parsed ', ROW_COUNT(), ' Upper Primary assignments') as status;

-- ============================================================================
-- STEP 3C: Parse Junior Secondary
-- ============================================================================

INSERT INTO temp_phase_rebuild (user_id, phase, grade_key, grade_level, subject_name)
SELECT DISTINCT
    p.user_id,
    'Junior Secondary' as phase,
    TRIM(grade_item) as grade_key,
    CAST(TRIM(grade_item) AS UNSIGNED) as grade_level,
    TRIM(subject_item) as subject_name
FROM profiles p
INNER JOIN users u ON p.user_id = u.id
CROSS JOIN (
    SELECT 8 as n UNION ALL SELECT 9 UNION ALL SELECT 10
) grades
CROSS JOIN (
    SELECT 1 as n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL 
    SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
) subject_nums
CROSS APPLY (
    SELECT 
        CAST(grades.n AS CHAR) as grade_item,
        JSON_UNQUOTE(JSON_EXTRACT(
            JSON_EXTRACT(p.teaching_phases, '$.\"Junior Secondary\".subjects'),
            CONCAT('$[', subject_nums.n - 1, ']')
        )) as subject_item
) extracted
WHERE u.role IN ('teacher', 'hod', 'principal')
AND u.status = 'active'
AND p.teaching_phases IS NOT NULL
AND JSON_VALID(p.teaching_phases)
AND JSON_CONTAINS_PATH(p.teaching_phases, 'one', '$.\"Junior Secondary\"')
AND JSON_CONTAINS(
    JSON_EXTRACT(p.teaching_phases, '$.\"Junior Secondary\".grades'),
    CAST(grades.n AS JSON)
)
AND subject_item IS NOT NULL
AND subject_item != 'null';

SELECT CONCAT('✓ Parsed ', ROW_COUNT(), ' Junior Secondary assignments') as status;

-- ============================================================================
-- STEP 3D: Parse Senior Secondary
-- ============================================================================

INSERT INTO temp_phase_rebuild (user_id, phase, grade_key, grade_level, subject_name)
SELECT DISTINCT
    p.user_id,
    'Senior Secondary' as phase,
    TRIM(grade_item) as grade_key,
    CAST(TRIM(grade_item) AS UNSIGNED) as grade_level,
    TRIM(subject_item) as subject_name
FROM profiles p
INNER JOIN users u ON p.user_id = u.id
CROSS JOIN (
    SELECT 11 as n UNION ALL SELECT 12
) grades
CROSS JOIN (
    SELECT 1 as n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL 
    SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
) subject_nums
CROSS APPLY (
    SELECT 
        CAST(grades.n AS CHAR) as grade_item,
        JSON_UNQUOTE(JSON_EXTRACT(
            JSON_EXTRACT(p.teaching_phases, '$.\"Senior Secondary\".subjects'),
            CONCAT('$[', subject_nums.n - 1, ']')
        )) as subject_item
) extracted
WHERE u.role IN ('teacher', 'hod', 'principal')
AND u.status = 'active'
AND p.teaching_phases IS NOT NULL
AND JSON_VALID(p.teaching_phases)
AND JSON_CONTAINS_PATH(p.teaching_phases, 'one', '$.\"Senior Secondary\"')
AND JSON_CONTAINS(
    JSON_EXTRACT(p.teaching_phases, '$.\"Senior Secondary\".grades'),
    CAST(grades.n AS JSON)
)
AND subject_item IS NOT NULL
AND subject_item != 'null';

SELECT CONCAT('✓ Parsed ', ROW_COUNT(), ' Senior Secondary assignments') as status;

-- ============================================================================
-- STEP 4: INSERT CLEANED DATA INTO user_phase_assignments
-- ============================================================================

SELECT 'STEP 4: Inserting cleaned data...' as step;

INSERT INTO user_phase_assignments (user_id, phase, grade_level, subject_id)
SELECT DISTINCT
    tpr.user_id,
    tpr.phase,
    tpr.grade_level,
    s.id as subject_id
FROM temp_phase_rebuild tpr
INNER JOIN subjects s ON LOWER(TRIM(s.name)) = LOWER(TRIM(tpr.subject_name))
WHERE tpr.grade_level IS NOT NULL
AND s.id IS NOT NULL
ON DUPLICATE KEY UPDATE updated_at = NOW();

SELECT CONCAT('✓ Inserted ', ROW_COUNT(), ' clean phase assignments') as status;

-- ============================================================================
-- STEP 5: VERIFICATION
-- ============================================================================

SELECT 'STEP 5: Verification...' as step;

-- Check for remaining contamination
SELECT 
    COUNT(*) as remaining_contamination_cases
FROM (
    SELECT user_id, subject_id
    FROM user_phase_assignments
    GROUP BY user_id, subject_id
    HAVING COUNT(DISTINCT phase) > 1
) contaminated;

-- Show summary
SELECT 
    phase,
    COUNT(DISTINCT user_id) as users_count,
    COUNT(*) as total_assignments
FROM user_phase_assignments
GROUP BY phase
ORDER BY 
    CASE phase
        WHEN 'Junior Primary' THEN 1
        WHEN 'Upper Primary' THEN 2
        WHEN 'Junior Secondary' THEN 3
        WHEN 'Senior Secondary' THEN 4
    END;

-- Drop temporary table
DROP TEMPORARY TABLE temp_phase_rebuild;

COMMIT;

SELECT '========================================' as '';
SELECT 'GLOBAL FIX COMPLETED SUCCESSFULLY' as '';
SELECT CONCAT('Batch ID: ', @fix_batch_id) as '';
SELECT CONCAT('Backup table: ', @backup_table) as '';
SELECT '========================================' as '';
