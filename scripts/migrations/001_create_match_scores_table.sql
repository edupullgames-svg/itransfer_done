-- MIGRATION 001: Ensure match_scores table exists with proper structure
-- Run this first to enable match diagnostics

CREATE TABLE IF NOT EXISTS `match_scores` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_a_id` int NOT NULL,
  `user_b_id` int NOT NULL,
  `phase_score` decimal(5,2) DEFAULT '0.00',
  `subject_score` decimal(5,2) DEFAULT '0.00',
  `location_score` decimal(5,2) DEFAULT '0.00',
  `experience_score` decimal(5,2) DEFAULT '0.00',
  `total_score` decimal(5,2) DEFAULT '0.00',
  `quality_rating` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_match` (`user_a_id`,`user_b_id`),
  KEY `idx_user_a` (`user_a_id`),
  KEY `idx_user_b` (`user_b_id`),
  KEY `idx_score` (`total_score`),
  KEY `idx_quality` (`quality_rating`),
  KEY `idx_users_composite` (`user_a_id`, `user_b_id`, `total_score`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add comment
ALTER TABLE `match_scores` COMMENT = 'Stores calculated compatibility scores between users for transfer matching';
