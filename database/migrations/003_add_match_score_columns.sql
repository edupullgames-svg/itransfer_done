-- Migration: Add missing scoring dimension columns to match_scores table
-- Description: Adds region_score, circuit_score, and grade_score for complete match analysis
-- Author: System Diagnostic Fix
-- Date: 2025-12-31
-- Severity: CRITICAL

-- Check current database
SELECT 
    DATABASE() as current_database,
    'Adding missing columns to match_scores table' as operation;

-- Replaced IF NOT EXISTS with proper MySQL syntax using stored procedure
DELIMITER $$

CREATE PROCEDURE AddMatchScoreColumns()
BEGIN
    -- Add region_score if it doesn't exist
    IF NOT EXISTS (
        SELECT * FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'match_scores' 
        AND COLUMN_NAME = 'region_score'
    ) THEN
        ALTER TABLE `match_scores` 
        ADD COLUMN `region_score` INT DEFAULT 0 COMMENT 'Score based on regional proximity (0-20 points)' AFTER `role_score`;
    END IF;
    
    -- Add circuit_score if it doesn't exist
    IF NOT EXISTS (
        SELECT * FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'match_scores' 
        AND COLUMN_NAME = 'circuit_score'
    ) THEN
        ALTER TABLE `match_scores` 
        ADD COLUMN `circuit_score` INT DEFAULT 0 COMMENT 'Score based on circuit proximity (0-15 points)' AFTER `region_score`;
    END IF;
    
    -- Add grade_score if it doesn't exist
    IF NOT EXISTS (
        SELECT * FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'match_scores' 
        AND COLUMN_NAME = 'grade_score'
    ) THEN
        ALTER TABLE `match_scores` 
        ADD COLUMN `grade_score` INT DEFAULT 0 COMMENT 'Score based on grade level compatibility (0-10 points)' AFTER `subject_score`;
    END IF;
    
    -- Add indexes for query performance
    SET @idx_check = (SELECT COUNT(*) FROM information_schema.STATISTICS 
                      WHERE TABLE_SCHEMA = DATABASE() 
                      AND TABLE_NAME = 'match_scores' 
                      AND INDEX_NAME = 'idx_region_score');
    IF @idx_check = 0 THEN
        ALTER TABLE `match_scores` ADD INDEX `idx_region_score` (`region_score`);
    END IF;
    
    SET @idx_check = (SELECT COUNT(*) FROM information_schema.STATISTICS 
                      WHERE TABLE_SCHEMA = DATABASE() 
                      AND TABLE_NAME = 'match_scores' 
                      AND INDEX_NAME = 'idx_circuit_score');
    IF @idx_check = 0 THEN
        ALTER TABLE `match_scores` ADD INDEX `idx_circuit_score` (`circuit_score`);
    END IF;
    
    SET @idx_check = (SELECT COUNT(*) FROM information_schema.STATISTICS 
                      WHERE TABLE_SCHEMA = DATABASE() 
                      AND TABLE_NAME = 'match_scores' 
                      AND INDEX_NAME = 'idx_grade_score');
    IF @idx_check = 0 THEN
        ALTER TABLE `match_scores` ADD INDEX `idx_grade_score` (`grade_score`);
    END IF;
END$$

DELIMITER ;

-- Execute the procedure
CALL AddMatchScoreColumns();

-- Clean up
DROP PROCEDURE IF EXISTS AddMatchScoreColumns;

-- Verify columns were added
SHOW COLUMNS FROM `match_scores`;

-- Show current score distribution to identify calculation issues
SELECT 
    COUNT(*) as total_matches,
    MIN(total_score) as min_score,
    MAX(total_score) as max_score,
    AVG(total_score) as avg_score,
    STDDEV(total_score) as score_stddev,
    COUNT(CASE WHEN total_score >= 90 THEN 1 END) as perfect_matches,
    COUNT(CASE WHEN total_score < 50 THEN 1 END) as poor_matches,
    COUNT(CASE WHEN region_score = 0 AND circuit_score = 0 AND grade_score = 0 THEN 1 END) as records_needing_recalculation
FROM `match_scores`;

SELECT '✓ Migration 003 completed successfully' as status;
