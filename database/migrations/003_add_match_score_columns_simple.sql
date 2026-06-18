-- Migration: Add missing scoring dimension columns (Simple version - ignores errors if columns exist)
-- Description: Adds region_score, circuit_score, and grade_score for complete match analysis
-- Author: System Diagnostic Fix
-- Date: 2025-12-31
-- Severity: CRITICAL
-- Note: Use this version if the stored procedure version fails

-- Check current database
SELECT 
    DATABASE() as current_database,
    'Adding missing columns to match_scores table' as operation;

-- Add region_score (will error if exists, that's OK)
ALTER TABLE `match_scores` 
ADD COLUMN `region_score` INT DEFAULT 0 COMMENT 'Score based on regional proximity (0-20 points)' AFTER `role_score`;

-- Add circuit_score (will error if exists, that's OK)
ALTER TABLE `match_scores` 
ADD COLUMN `circuit_score` INT DEFAULT 0 COMMENT 'Score based on circuit proximity (0-15 points)' AFTER `region_score`;

-- Add grade_score (will error if exists, that's OK)
ALTER TABLE `match_scores` 
ADD COLUMN `grade_score` INT DEFAULT 0 COMMENT 'Score based on grade level compatibility (0-10 points)' AFTER `subject_score`;

-- Add indexes (will error if exists, that's OK)
ALTER TABLE `match_scores` ADD INDEX `idx_region_score` (`region_score`);
ALTER TABLE `match_scores` ADD INDEX `idx_circuit_score` (`circuit_score`);
ALTER TABLE `match_scores` ADD INDEX `idx_grade_score` (`grade_score`);

-- Verify columns were added
SHOW COLUMNS FROM `match_scores`;

SELECT '✓ Migration 003 completed - Ignore "Duplicate column" errors if they appear' as status;
