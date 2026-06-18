-- Add missing columns to match_scores table for manual matches
-- Fixed SQL syntax - removed IF NOT EXISTS which is not supported in ALTER TABLE

-- First, add columns one by one (will show warnings if they exist, but won't error)
ALTER TABLE match_scores ADD COLUMN match_type ENUM('auto', 'manual', 'suggested') DEFAULT 'auto';
ALTER TABLE match_scores ADD COLUMN match_status ENUM('pending', 'active', 'connected', 'expired') DEFAULT 'pending';
ALTER TABLE match_scores ADD COLUMN admin_notes TEXT NULL;
ALTER TABLE match_scores ADD COLUMN created_by_admin INT NULL;
ALTER TABLE match_scores ADD COLUMN is_mutual_match TINYINT(1) DEFAULT 0;

-- Add indexes (will show warnings if they exist)
ALTER TABLE match_scores ADD INDEX idx_match_type (match_type);
ALTER TABLE match_scores ADD INDEX idx_match_status (match_status);
