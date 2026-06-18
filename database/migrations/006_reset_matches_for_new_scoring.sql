-- =====================================================
-- RESET MATCH SCORES FOR NEW SCORING SYSTEM
-- New Scoring: Phase (40), Subject (30), Location (30)
-- Total: 100 points (no experience)
-- =====================================================

-- Step 1: Backup existing matches (optional, for safety)
CREATE TABLE IF NOT EXISTS match_scores_backup_before_reset AS 
SELECT * FROM match_scores;

-- Step 2: Clear all match scores for fresh recalculation
TRUNCATE TABLE match_scores;

-- Step 3: Verify data sources are ready
-- Check that we have grade data
SELECT 
    'Grade Data Status' as check_name,
    COUNT(*) as total_records,
    COUNT(DISTINCT user_id) as unique_users
FROM user_grades;

-- Check that we have subject data
SELECT 
    'Subject Data Status' as check_name,
    COUNT(*) as total_records,
    COUNT(DISTINCT user_id) as unique_users
FROM user_subjects;

-- Check that we have active teachers
SELECT 
    'Active Teachers' as check_name,
    COUNT(*) as teacher_count
FROM users 
WHERE role = 'teacher' 
AND status = 'active';

-- Step 4: Ready for recalculation
-- Now run the match calculation script with the new algorithm
-- Use the Nuclear Fix button in match-forensics.php
-- OR run: php /path/to/scripts/calculate-matches.php

SELECT 'Migration complete. Ready to recalculate matches with new scoring system.' as status;
