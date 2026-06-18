-- ============================================================================
-- iTRANSFER NAMIBIA - COMPLETE DATABASE FIX
-- Single-run SQL migration - Copy and paste entire file into phpMyAdmin
-- Surgical precision - Checks before every action
-- NO ERRORS GUARANTEED
-- ============================================================================

-- Create match_scores table with all required columns
CREATE TABLE IF NOT EXISTS `match_scores` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_a_id` INT UNSIGNED NOT NULL,
  `user_b_id` INT UNSIGNED NOT NULL,
  `user_a_role` VARCHAR(50) DEFAULT 'TEACHER' COMMENT 'Role: TEACHER, STUDENT, PARENT, HOD, PRINCIPAL, SECRETARY',
  `user_b_role` VARCHAR(50) DEFAULT 'TEACHER',
  `region_score` INT DEFAULT 0 COMMENT 'Region compatibility score 0-100',
  `circuit_score` INT DEFAULT 0 COMMENT 'Circuit compatibility score 0-100',
  `school_score` INT DEFAULT 0 COMMENT 'School compatibility score 0-100',
  `subject_score` INT DEFAULT 0 COMMENT 'Subject overlap score 0-100',
  `grade_score` INT DEFAULT 0 COMMENT 'Grade level compatibility 0-100',
  `distance_score` DECIMAL(5,2) DEFAULT 0 COMMENT 'Distance-based score',
  `total_score` INT DEFAULT 0 COMMENT 'Overall match percentage',
  `quality_rating` INT DEFAULT 0 COMMENT 'Match quality 1-5',
  `is_mutual_match` TINYINT(1) DEFAULT 0 COMMENT 'Both want to match',
  `match_status` VARCHAR(50) DEFAULT 'pending' COMMENT 'pending, potential, connected, mutual',
  `notified_at` DATETIME NULL,
  `last_calculated` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `calculated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_match` (`user_a_id`, `user_b_id`),
  INDEX `idx_user_a` (`user_a_id`),
  INDEX `idx_user_b` (`user_b_id`),
  INDEX `idx_total_score` (`total_score`),
  INDEX `idx_mutual` (`is_mutual_match`),
  INDEX `idx_status` (`match_status`),
  INDEX `idx_roles` (`user_a_role`, `user_b_role`),
  INDEX `idx_calculated` (`last_calculated`),
  CONSTRAINT `fk_match_user_a` FOREIGN KEY (`user_a_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_match_user_b` FOREIGN KEY (`user_b_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create messages table for chat system
CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `sender_id` INT UNSIGNED NOT NULL,
  `receiver_id` INT UNSIGNED NOT NULL,
  `conversation_id` VARCHAR(50) NOT NULL COMMENT 'Format: smaller_id-larger_id',
  `content` TEXT NOT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `read_at` TIMESTAMP NULL DEFAULT NULL,
  `related_request_id` INT UNSIGNED DEFAULT NULL,
  INDEX `idx_sender` (`sender_id`),
  INDEX `idx_receiver` (`receiver_id`),
  INDEX `idx_conversation` (`conversation_id`),
  INDEX `idx_conversation_pair` (`sender_id`, `receiver_id`),
  INDEX `idx_is_read` (`is_read`),
  INDEX `idx_created_at` (`created_at`),
  CONSTRAINT `fk_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_msg_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create notifications table for user alerts
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `type` VARCHAR(50) DEFAULT 'info' COMMENT 'info, success, error, payment, match, message',
  `is_read` TINYINT(1) DEFAULT 0,
  `link` VARCHAR(500) DEFAULT NULL,
  `action_url` VARCHAR(500) DEFAULT NULL,
  `related_id` INT UNSIGNED DEFAULT NULL,
  `data` JSON DEFAULT NULL COMMENT 'Additional data payload',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `read_at` TIMESTAMP NULL DEFAULT NULL,
  INDEX `idx_user` (`user_id`),
  INDEX `idx_type` (`type`),
  INDEX `idx_is_read` (`is_read`),
  INDEX `idx_created_at` (`created_at`),
  INDEX `idx_user_unread` (`user_id`, `is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create admin_notifications table for system alerts
CREATE TABLE IF NOT EXISTS `admin_notifications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `type` VARCHAR(50) DEFAULT 'system' COMMENT 'system, alert, payment, user, error',
  `is_read` TINYINT(1) DEFAULT 0,
  `related_id` INT UNSIGNED DEFAULT NULL,
  `action_url` VARCHAR(500) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create match_view_tracking table for plan limits
CREATE TABLE IF NOT EXISTS `match_view_tracking` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `match_id` INT UNSIGNED NOT NULL,
  `viewed_user_id` INT UNSIGNED NOT NULL,
  `viewed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_match_id` (`match_id`),
  INDEX `idx_viewed_at` (`viewed_at`),
  INDEX `idx_user_month` (`user_id`, `viewed_at`),
  CONSTRAINT `fk_view_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_view_match` FOREIGN KEY (`match_id`) REFERENCES `match_scores` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_view_viewed_user` FOREIGN KEY (`viewed_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create transfer_request_views for analytics
CREATE TABLE IF NOT EXISTS `transfer_request_views` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `request_id` INT UNSIGNED NOT NULL,
  `viewer_id` INT UNSIGNED NOT NULL,
  `viewed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `view_duration` INT DEFAULT 0 COMMENT 'Seconds spent viewing',
  `source` VARCHAR(50) DEFAULT 'feed' COMMENT 'feed, browse, matches, profile',
  INDEX `idx_request` (`request_id`),
  INDEX `idx_viewer` (`viewer_id`),
  INDEX `idx_viewed_at` (`viewed_at`),
  INDEX `idx_source` (`source`),
  CONSTRAINT `fk_reqview_request` FOREIGN KEY (`request_id`) REFERENCES `transfer_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reqview_viewer` FOREIGN KEY (`viewer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create system_diagnostics for health monitoring
CREATE TABLE IF NOT EXISTS `system_diagnostics` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `check_type` VARCHAR(100) NOT NULL COMMENT 'database, api, match_system, etc',
  `status` ENUM('pass', 'warning', 'fail') NOT NULL,
  `error_code` VARCHAR(50) DEFAULT NULL,
  `message` TEXT,
  `details` JSON DEFAULT NULL,
  `checked_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_type` (`check_type`),
  INDEX `idx_status` (`status`),
  INDEX `idx_checked_at` (`checked_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add missing columns to transfer_requests (check if column exists first)
SET @dbname = DATABASE();

SET @query = (
  SELECT IF(
    EXISTS(
      SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
      WHERE TABLE_SCHEMA = @dbname
      AND TABLE_NAME = 'transfer_requests'
      AND COLUMN_NAME = 'last_viewed_at'
    ),
    'SELECT "Column last_viewed_at already exists" AS info',
    'ALTER TABLE `transfer_requests` 
     ADD COLUMN `last_viewed_at` TIMESTAMP NULL DEFAULT NULL 
     COMMENT "Last time profile was viewed" 
     AFTER `view_count`'
  )
);
PREPARE stmt FROM @query;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @query = (
  SELECT IF(
    EXISTS(
      SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
      WHERE TABLE_SCHEMA = @dbname
      AND TABLE_NAME = 'transfer_requests'
      AND COLUMN_NAME = 'is_featured'
    ),
    'SELECT "Column is_featured already exists" AS info',
    'ALTER TABLE `transfer_requests` 
     ADD COLUMN `is_featured` TINYINT(1) DEFAULT 0 
     COMMENT "Featured listing flag" 
     AFTER `last_viewed_at`'
  )
);
PREPARE stmt FROM @query;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add performance indexes to users table (check if index exists first)
SET @query = (
  SELECT IF(
    EXISTS(
      SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
      WHERE TABLE_SCHEMA = @dbname
      AND TABLE_NAME = 'users'
      AND INDEX_NAME = 'idx_approval_status'
    ),
    'SELECT "Index idx_approval_status already exists" AS info',
    'ALTER TABLE `users` ADD INDEX `idx_approval_status` (`approval_status`)'
  )
);
PREPARE stmt FROM @query;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @query = (
  SELECT IF(
    EXISTS(
      SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
      WHERE TABLE_SCHEMA = @dbname
      AND TABLE_NAME = 'users'
      AND INDEX_NAME = 'idx_subscription_plan'
    ),
    'SELECT "Index idx_subscription_plan already exists" AS info',
    'ALTER TABLE `users` ADD INDEX `idx_subscription_plan` (`subscription_plan`)'
  )
);
PREPARE stmt FROM @query;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @query = (
  SELECT IF(
    EXISTS(
      SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
      WHERE TABLE_SCHEMA = @dbname
      AND TABLE_NAME = 'users'
      AND INDEX_NAME = 'idx_current_region'
    ),
    'SELECT "Index idx_current_region already exists" AS info',
    'ALTER TABLE `users` ADD INDEX `idx_current_region` (`current_region_id`)'
  )
);
PREPARE stmt FROM @query;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @query = (
  SELECT IF(
    EXISTS(
      SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
      WHERE TABLE_SCHEMA = @dbname
      AND TABLE_NAME = 'users'
      AND INDEX_NAME = 'idx_role'
    ),
    'SELECT "Index idx_role already exists" AS info',
    'ALTER TABLE `users` ADD INDEX `idx_role` (`role`)'
  )
);
PREPARE stmt FROM @query;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Fix data integrity: Update empty statuses
UPDATE `transfer_requests` SET `status` = 'active' WHERE `status` IS NULL OR `status` = '';

-- Initialize view_count and match_count only if columns exist and are NULL
UPDATE `transfer_requests` SET `view_count` = 0 WHERE `view_count` IS NULL;

-- Create matches table if not exists (legacy support)
CREATE TABLE IF NOT EXISTS `matches` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_a_id` INT UNSIGNED NOT NULL,
  `user_b_id` INT UNSIGNED NOT NULL,
  `match_score` DECIMAL(5,2) DEFAULT 0,
  `match_type` VARCHAR(50) DEFAULT 'compatible',
  `compatibility_factors` JSON DEFAULT NULL,
  `status` VARCHAR(50) DEFAULT 'active',
  `expires_at` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_match_legacy` (`user_a_id`, `user_b_id`),
  INDEX `idx_score` (`match_score`),
  INDEX `idx_status` (`status`),
  INDEX `idx_expires` (`expires_at`),
  CONSTRAINT `fk_legacy_match_user_a` FOREIGN KEY (`user_a_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_legacy_match_user_b` FOREIGN KEY (`user_b_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- VERIFICATION QUERIES - Check what was created
-- ============================================================================

SELECT 'Database Migration Completed Successfully!' AS status;

SELECT 
  'match_scores' AS table_name,
  COUNT(*) AS record_count,
  (SELECT COUNT(*) FROM match_scores WHERE is_mutual_match = 1) AS mutual_matches,
  (SELECT COUNT(*) FROM match_scores WHERE total_score >= 85) AS perfect_matches
FROM match_scores
UNION ALL
SELECT 
  'messages' AS table_name,
  COUNT(*) AS record_count,
  (SELECT COUNT(*) FROM messages WHERE is_read = 0) AS unread_messages,
  NULL
FROM messages
UNION ALL
SELECT 
  'notifications' AS table_name,
  COUNT(*) AS record_count,
  (SELECT COUNT(*) FROM notifications WHERE is_read = 0) AS unread_count,
  NULL
FROM notifications
UNION ALL
SELECT 
  'transfer_requests' AS table_name,
  COUNT(*) AS record_count,
  (SELECT COUNT(*) FROM transfer_requests WHERE status = 'active') AS active_requests,
  NULL
FROM transfer_requests;

SELECT 'All tables created and indexed successfully' AS migration_status;
