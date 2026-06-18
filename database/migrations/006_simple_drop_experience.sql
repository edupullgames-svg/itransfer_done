-- =====================================================
-- Simple Migration: Drop Experience Score Column
-- =====================================================
-- If you just want to drop the column without checks:

-- Backup first
CREATE TABLE IF NOT EXISTS match_scores_backup_20260101 AS 
SELECT * FROM match_scores;

-- Drop the column (will error if doesn't exist, which is fine)
ALTER TABLE match_scores DROP COLUMN experience_score;

-- Recalculate totals without experience
UPDATE match_scores
SET total_score = phase_score + subject_score + location_score,
    updated_at = NOW();

-- Verify
SELECT 
    COUNT(*) as total_matches,
    AVG(phase_score) as avg_phase,
    AVG(subject_score) as avg_subject,
    AVG(location_score) as avg_location,
    AVG(total_score) as avg_total
FROM match_scores;
