-- Migration: Fix match_scores table for v3.2.0 matching engine
-- Adds missing columns needed by UnifiedMatchingEngine
-- Run this migration BEFORE using the match recalculation tool

-- Add missing columns to match_scores if they don't exist
-- request_a_id and request_b_id store which specific transfer request produced this match
-- (important for users with multiple active transfer requests)

-- Add request_a_id column
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'match_scores' AND COLUMN_NAME = 'request_a_id') = 0,
    'ALTER TABLE match_scores ADD COLUMN request_a_id INT NULL AFTER user_b_id',
    'SELECT 1'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add request_b_id column
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'match_scores' AND COLUMN_NAME = 'request_b_id') = 0,
    'ALTER TABLE match_scores ADD COLUMN request_b_id INT NULL AFTER request_a_id',
    'SELECT 1'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add location_score column (different from region_score)
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'match_scores' AND COLUMN_NAME = 'location_score') = 0,
    'ALTER TABLE match_scores ADD COLUMN location_score DECIMAL(5,2) DEFAULT 0.00 AFTER total_score',
    'SELECT 1'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add phase_score column
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'match_scores' AND COLUMN_NAME = 'phase_score') = 0,
    'ALTER TABLE match_scores ADD COLUMN phase_score DECIMAL(5,2) DEFAULT 0.00 AFTER location_score',
    'SELECT 1'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add is_mutual_match column
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'match_scores' AND COLUMN_NAME = 'is_mutual_match') = 0,
    'ALTER TABLE match_scores ADD COLUMN is_mutual_match TINYINT(1) DEFAULT 0 AFTER subject_score',
    'SELECT 1'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add match_quality column
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'match_scores' AND COLUMN_NAME = 'match_quality') = 0,
    'ALTER TABLE match_scores ADD COLUMN match_quality VARCHAR(50) DEFAULT NULL AFTER is_mutual_match',
    'SELECT 1'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add last_calculated column (alias for calculated_at for consistency)
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'match_scores' AND COLUMN_NAME = 'last_calculated') = 0,
    'ALTER TABLE match_scores ADD COLUMN last_calculated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER match_quality',
    'SELECT 1'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add foreign key indexes for request IDs (optional, improves query performance)
CREATE INDEX IF NOT EXISTS idx_match_request_a ON match_scores(request_a_id);
CREATE INDEX IF NOT EXISTS idx_match_request_b ON match_scores(request_b_id);
CREATE INDEX IF NOT EXISTS idx_match_quality ON match_scores(match_quality);
CREATE INDEX IF NOT EXISTS idx_is_mutual ON match_scores(is_mutual_match);

-- Create subject_catalog table if it doesn't exist (needed for admin user filters)
CREATE TABLE IF NOT EXISTS subject_catalog (
    id INT PRIMARY KEY AUTO_INCREMENT,
    subject_name VARCHAR(255) NOT NULL,
    phase VARCHAR(100) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_subject_phase (subject_name, phase),
    KEY idx_active (is_active),
    KEY idx_subject_name (subject_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Populate subject_catalog from existing subjects table if empty
INSERT IGNORE INTO subject_catalog (subject_name, is_active)
SELECT DISTINCT name, 1 FROM subjects WHERE name IS NOT NULL AND name != '';

-- Ensure the unique constraint on match_scores for user pairs
-- This prevents duplicate matches for the same pair of users
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'match_scores' AND INDEX_NAME = 'unique_user_pair') = 0,
    'ALTER TABLE match_scores ADD UNIQUE INDEX unique_user_pair (user_a_id, user_b_id)',
    'SELECT 1'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SELECT 'Migration completed successfully' AS status;
