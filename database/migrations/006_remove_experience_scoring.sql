-- =====================================================
-- MIGRATION: Remove Experience Scoring from Match System
-- =====================================================
-- This migration removes experience_score from the match 
-- calculation algorithm and updates the scoring to:
-- - Phase: 40 points (was 30)
-- - Subject: 30 points (was 25)
-- - Location: 30 points (was 25)
-- - Experience: REMOVED (was 20)
-- - Total: 100 points
-- =====================================================

-- Step 1: Backup existing match_scores data
CREATE TABLE IF NOT EXISTS match_scores_backup_exp_removal AS 
SELECT * FROM match_scores;

-- Step 2: Drop experience_score column if it exists
ALTER TABLE match_scores 
DROP COLUMN IF EXISTS experience_score;

-- Step 3: Verify remaining columns
-- match_scores should now have:
-- - phase_score (0-40)
-- - subject_score (0-30)
-- - location_score (0-30)
-- - total_score (0-100)

-- Step 4: Update existing match scores to remove experience component
-- This recalculates total_score without experience
UPDATE match_scores 
SET total_score = COALESCE(phase_score, 0) + COALESCE(subject_score, 0) + COALESCE(location_score, 0)
WHERE total_score != (COALESCE(phase_score, 0) + COALESCE(subject_score, 0) + COALESCE(location_score, 0));

-- Step 5: Add check constraints for new max values
ALTER TABLE match_scores DROP CONSTRAINT IF EXISTS chk_phase_score_range;
ALTER TABLE match_scores DROP CONSTRAINT IF EXISTS chk_subject_score_range;
ALTER TABLE match_scores DROP CONSTRAINT IF EXISTS chk_location_score_range;
ALTER TABLE match_scores DROP CONSTRAINT IF EXISTS chk_total_score_range;

ALTER TABLE match_scores 
ADD CONSTRAINT chk_phase_score_range CHECK (phase_score >= 0 AND phase_score <= 40);

ALTER TABLE match_scores 
ADD CONSTRAINT chk_subject_score_range CHECK (subject_score >= 0 AND subject_score <= 30);

ALTER TABLE match_scores 
ADD CONSTRAINT chk_location_score_range CHECK (location_score >= 0 AND location_score <= 30);

ALTER TABLE match_scores 
ADD CONSTRAINT chk_total_score_range CHECK (total_score >= 0 AND total_score <= 100);

-- Step 6: Add comment to table documenting new scoring system
ALTER TABLE match_scores COMMENT = 'Match scores without experience factor. Phase: 40pts, Subject: 30pts, Location: 30pts. Total: 100pts';

-- Step 7: Verify data integrity
SELECT 
    COUNT(*) as total_matches,
    COUNT(CASE WHEN phase_score > 40 THEN 1 END) as invalid_phase,
    COUNT(CASE WHEN subject_score > 30 THEN 1 END) as invalid_subject,
    COUNT(CASE WHEN location_score > 30 THEN 1 END) as invalid_location,
    COUNT(CASE WHEN total_score > 100 THEN 1 END) as invalid_total,
    AVG(phase_score) as avg_phase,
    AVG(subject_score) as avg_subject,
    AVG(location_score) as avg_location,
    AVG(total_score) as avg_total
FROM match_scores;

-- Step 8: Log migration
INSERT INTO migration_log (migration_name, executed_at, description) 
VALUES (
    '006_remove_experience_scoring',
    NOW(),
    'Removed experience_score from match algorithm. New scoring: Phase 40pts, Subject 30pts, Location 30pts.'
) ON DUPLICATE KEY UPDATE executed_at = NOW();
