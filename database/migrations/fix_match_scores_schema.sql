-- ============================================================================
-- DATABASE SCHEMA FIX FOR MATCH_SCORES TABLE
-- ============================================================================
-- This migration adds missing columns that the PHP code expects
-- Run this to fix the "Unknown column 'ms.is_mutual_match'" error
-- ============================================================================

-- Using proper MySQL syntax without IF NOT EXISTS for older MySQL versions

-- Check if columns exist and add them
-- Note: If column already exists, you can comment out that specific ALTER statement

-- Add is_mutual_match column
ALTER TABLE `match_scores`
ADD COLUMN `is_mutual_match` TINYINT(1) DEFAULT 0 COMMENT 'Indicates if both users match each other';

-- Add match_status column
ALTER TABLE `match_scores`
ADD COLUMN `match_status` ENUM('potential', 'connected', 'archived') DEFAULT 'potential' COMMENT 'Current status of the match';

-- Add notified_at column
ALTER TABLE `match_scores`
ADD COLUMN `notified_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'When teachers were notified about this match';

-- Add last_calculated column
ALTER TABLE `match_scores`
ADD COLUMN `last_calculated` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'When match score was last calculated';

-- Copy existing is_mutual data to is_mutual_match for backward compatibility
UPDATE `match_scores` 
SET `is_mutual_match` = `is_mutual` 
WHERE `is_mutual` IS NOT NULL;

-- Add indexes for performance optimization
-- Removed idx_total_score as it already exists in the database
CREATE INDEX `idx_is_mutual_match` ON `match_scores`(`is_mutual_match`);
CREATE INDEX `idx_match_status` ON `match_scores`(`match_status`);
CREATE INDEX `idx_notified_at` ON `match_scores`(`notified_at`);
CREATE INDEX `idx_last_calculated` ON `match_scores`(`last_calculated`);

-- Add composite indexes for common queries
CREATE INDEX `idx_status_score` ON `match_scores`(`match_status`, `total_score` DESC);
CREATE INDEX `idx_mutual_score` ON `match_scores`(`is_mutual_match`, `total_score` DESC);
CREATE INDEX `idx_users_lookup` ON `match_scores`(`user_a_id`, `user_b_id`);

-- Verify the changes
SELECT 
    'Schema updated successfully' as message,
    COUNT(*) as total_matches,
    SUM(CASE WHEN is_mutual_match = 1 THEN 1 ELSE 0 END) as mutual_matches,
    SUM(CASE WHEN match_status = 'potential' THEN 1 ELSE 0 END) as potential_matches
FROM match_scores;
