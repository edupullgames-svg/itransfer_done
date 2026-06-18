-- Migration: Create complete match_scores table (if missing)
-- Description: Full table definition with all 8 scoring dimensions
-- Author: System Diagnostic Fix
-- Date: 2025-12-31
-- Note: Safe to run - uses IF NOT EXISTS

CREATE TABLE IF NOT EXISTS `match_scores` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_a_id` INT(11) NOT NULL COMMENT 'First user in match pair',
  `user_b_id` INT(11) NOT NULL COMMENT 'Second user in match pair',
  `request_a_id` INT(11) DEFAULT NULL COMMENT 'Transfer request for user A',
  `request_b_id` INT(11) DEFAULT NULL COMMENT 'Transfer request for user B',
  
  -- Scoring dimensions (8 total)
  `phase_score` INT DEFAULT 0 COMMENT 'Teaching phase compatibility (0-20 points)',
  `role_score` INT DEFAULT 0 COMMENT 'Role compatibility (0-15 points)',
  `region_score` INT DEFAULT 0 COMMENT 'Regional proximity (0-20 points)',
  `circuit_score` INT DEFAULT 0 COMMENT 'Circuit proximity (0-15 points)',
  `subject_score` INT DEFAULT 0 COMMENT 'Subject overlap (0-20 points)',
  `grade_score` INT DEFAULT 0 COMMENT 'Grade level compatibility (0-10 points)',
  `location_score` INT DEFAULT 0 COMMENT 'Overall location score (0-10 points)',
  `experience_score` INT DEFAULT 0 COMMENT 'Experience level match (0-10 points)',
  
  -- Aggregate scores
  `total_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Combined score (0-100 scale)',
  `match_quality` ENUM('excellent','good','fair','poor') DEFAULT 'fair' COMMENT 'Quality classification',
  `is_mutual` TINYINT(1) DEFAULT 0 COMMENT 'Both users want each other locations',
  
  -- Metadata
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  
  -- Foreign keys
  CONSTRAINT `fk_match_user_a` FOREIGN KEY (`user_a_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_match_user_b` FOREIGN KEY (`user_b_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_match_request_a` FOREIGN KEY (`request_a_id`) REFERENCES `transfer_requests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_match_request_b` FOREIGN KEY (`request_b_id`) REFERENCES `transfer_requests` (`id`) ON DELETE SET NULL,
  
  -- Indexes for performance
  KEY `idx_user_a` (`user_a_id`),
  KEY `idx_user_b` (`user_b_id`),
  KEY `idx_total_score` (`total_score`),
  KEY `idx_match_quality` (`match_quality`),
  KEY `idx_is_mutual` (`is_mutual`),
  KEY `idx_region_score` (`region_score`),
  KEY `idx_circuit_score` (`circuit_score`),
  KEY `idx_created` (`created_at`),
  
  -- Composite indexes for common queries
  KEY `idx_user_pair` (`user_a_id`, `user_b_id`),
  KEY `idx_quality_score` (`match_quality`, `total_score`),
  
  -- Unique constraint: one match per user pair
  UNIQUE KEY `unique_match_pair` (`user_a_id`, `user_b_id`)
  
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Teacher transfer match scores and compatibility analysis';

-- Verify table structure
SHOW CREATE TABLE `match_scores`;

SELECT '✓ Migration 004 completed - match_scores table ready' as status;
