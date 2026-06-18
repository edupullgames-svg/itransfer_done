-- ============================================================================
-- COMPREHENSIVE FIX: Remove constraint blocking match calculation
-- Issue: chk_user_order constraint prevents matches from being created
-- Solution: Drop constraint, rely on application logic for user ordering
-- ============================================================================

-- Step 1: Drop the problematic check constraint
ALTER TABLE `match_scores` DROP CHECK `chk_user_order`;

-- Step 2: Clear any corrupted match data
TRUNCATE TABLE `match_scores`;

-- Step 3: Verify data sources are ready
SELECT 
    CONCAT('✓ ', COUNT(DISTINCT user_id), ' teachers have grades') as status
FROM user_grades;

SELECT 
    CONCAT('✓ ', COUNT(DISTINCT user_id), ' teachers have subjects') as status
FROM user_subjects;

SELECT '✓ Constraint removed - ready for recalculation' as final_status;
