-- =====================================================
-- RECALCULATION: Truncate and Recalculate All Matches
-- =====================================================
-- This script clears all existing matches and prepares
-- the system for fresh recalculation with the new
-- scoring algorithm (no experience factor)
-- =====================================================

-- Step 1: Create backup before truncation
CREATE TABLE IF NOT EXISTS match_scores_backup_before_recalc AS 
SELECT * FROM match_scores;

-- Step 2: Truncate match_scores table
TRUNCATE TABLE match_scores;

-- Step 3: Verify truncation
SELECT COUNT(*) as remaining_matches FROM match_scores;
-- Should return 0

-- Step 4: Verify data sources are ready
SELECT 
    'user_grades' as table_name,
    COUNT(*) as total_rows,
    COUNT(DISTINCT user_id) as unique_users
FROM user_grades
UNION ALL
SELECT 
    'user_subjects' as table_name,
    COUNT(*) as total_rows,
    COUNT(DISTINCT user_id) as unique_users
FROM user_subjects
UNION ALL
SELECT 
    'users' as table_name,
    COUNT(*) as total_rows,
    COUNT(CASE WHEN role = 'teacher' THEN 1 END) as teachers
FROM users;

-- Step 5: Ready for recalculation
-- Run: php /path/to/scripts/calculate-matches.php
-- Or use the Nuclear Fix button in admin panel
