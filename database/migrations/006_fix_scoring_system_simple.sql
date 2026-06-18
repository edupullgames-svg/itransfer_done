-- ============================================================
-- SIMPLE MIGRATION: Remove Experience & Reset Scoring
-- Run this in phpMyAdmin SQL tab
-- ============================================================

-- Step 1: Try to drop experience_score column (ignore error if doesn't exist)
ALTER TABLE `match_scores` DROP COLUMN `experience_score`;

-- Step 2: Clear all match scores (they have wrong values)
TRUNCATE TABLE `match_scores`;

-- Step 3: Verify tables are ready
SELECT 
    'Data Coverage Check' as status,
    (SELECT COUNT(*) FROM user_grades) as grades_count,
    (SELECT COUNT(*) FROM user_subjects) as subjects_count,
    (SELECT COUNT(*) FROM users WHERE role = 'teacher') as teacher_count;

-- ============================================================
-- DONE! Now run the match calculation:
-- Option A: Use Nuclear Fix button on match-forensics.php
-- Option B: Run from command line: php /home/itransfe/public_html/scripts/calculate-matches.php
-- ============================================================
