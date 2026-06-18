-- =====================================================
-- Migration 006: Remove Experience Scoring (MySQL Compatible)
-- =====================================================
-- Purpose: Remove experience_score from match calculation
-- New Scoring: Phase (40), Subject (30), Location (30) = 100 total
-- Date: 2026-01-01
-- =====================================================

-- Step 1: Backup existing match_scores
CREATE TABLE IF NOT EXISTS match_scores_backup_no_exp AS 
SELECT * FROM match_scores;

-- Step 2: Check if experience_score column exists and drop it
SET @dbname = DATABASE();
SET @tablename = 'match_scores';
SET @columnname = 'experience_score';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      TABLE_SCHEMA = @dbname
      AND TABLE_NAME = @tablename
      AND COLUMN_NAME = @columnname
  ) > 0,
  'ALTER TABLE match_scores DROP COLUMN experience_score;',
  'SELECT 1;'
));

PREPARE alterIfExists FROM @preparedStatement;
EXECUTE alterIfExists;
DEALLOCATE PREPARE alterIfExists;

-- Step 3: Update existing match scores to reflect new algorithm
-- Recalculate total_score without experience component
-- Old: phase(30) + subject(25) + location(25) + experience(20) = 100
-- New: phase(40) + subject(30) + location(30) = 100
-- 
-- Strategy: Proportionally scale existing scores
UPDATE match_scores
SET 
  phase_score = ROUND((phase_score / 30) * 40, 2),
  subject_score = ROUND((subject_score / 25) * 30, 2),
  location_score = ROUND((location_score / 25) * 30, 2),
  total_score = ROUND((phase_score / 30) * 40 + (subject_score / 25) * 30 + (location_score / 25) * 30, 2),
  updated_at = NOW()
WHERE total_score IS NOT NULL;

-- Step 4: Update constraints for new max values
-- Drop existing check constraints
ALTER TABLE match_scores DROP CHECK IF EXISTS chk_phase_score;
ALTER TABLE match_scores DROP CHECK IF EXISTS chk_subject_score;
ALTER TABLE match_scores DROP CHECK IF EXISTS chk_location_score;
ALTER TABLE match_scores DROP CHECK IF EXISTS chk_total_score;

-- Add new constraints with updated max values
ALTER TABLE match_scores 
ADD CONSTRAINT chk_phase_score CHECK (phase_score BETWEEN 0 AND 40);

ALTER TABLE match_scores 
ADD CONSTRAINT chk_subject_score CHECK (subject_score BETWEEN 0 AND 30);

ALTER TABLE match_scores 
ADD CONSTRAINT chk_location_score CHECK (location_score BETWEEN 0 AND 30);

ALTER TABLE match_scores 
ADD CONSTRAINT chk_total_score CHECK (total_score BETWEEN 0 AND 100);

-- Step 5: Verification queries
SELECT 
    'Score Distribution After Migration' AS check_name,
    COUNT(*) as total_matches,
    MIN(phase_score) as min_phase,
    MAX(phase_score) as max_phase,
    AVG(phase_score) as avg_phase,
    MIN(subject_score) as min_subject,
    MAX(subject_score) as max_subject,
    AVG(subject_score) as avg_subject,
    MIN(location_score) as min_location,
    MAX(location_score) as max_location,
    AVG(location_score) as avg_location,
    MIN(total_score) as min_total,
    MAX(total_score) as max_total,
    AVG(total_score) as avg_total
FROM match_scores;

-- Step 6: Show sample matches with new scores
SELECT 
    user_a_id,
    user_b_id,
    phase_score,
    subject_score,
    location_score,
    total_score,
    updated_at
FROM match_scores
ORDER BY RAND()
LIMIT 10;

-- =====================================================
-- IMPORTANT: After running this migration, you should
-- run the match recalculation script to generate fresh
-- matches with the new algorithm:
-- 
-- Option 1: Use Nuclear Fix button on match-forensics.php
-- Option 2: Run: php scripts/calculate-matches.php
-- =====================================================
