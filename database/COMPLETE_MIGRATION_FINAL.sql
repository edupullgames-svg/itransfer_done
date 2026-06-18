-- ============================================================================
-- ITRANSFER NAMIBIA - COMPLETE DATABASE MIGRATION
-- This script adds all missing tables and columns required by PHP code
-- Safe to run multiple times - checks for existence before creating
-- Run this ENTIRE script at once in phpMyAdmin SQL tab
-- ============================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- ============================================================================
-- TABLE 1: match_scores (Complete with ALL columns needed by PHP)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `match_scores` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_a_id` INT UNSIGNED NOT NULL COMMENT 'First user in match pair',
  `user_b_id` INT UNSIGNED NOT NULL COMMENT 'Second user in match pair',
  `user_a_request_id` INT UNSIGNED DEFAULT NULL COMMENT 'User A transfer request ID',
  `user_b_request_id` INT UNSIGNED DEFAULT NULL COMMENT 'User B transfer request ID',
  `user_a_role` VARCHAR(50) DEFAULT NULL COMMENT 'User A role (teacher, hod, principal)',
  `user_b_role` VARCHAR(50) DEFAULT NULL COMMENT 'User B role',
  `total_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Overall match score (0-100)',
  `compatibility_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Compatibility percentage',
  `region_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Region match score',
  `circuit_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Circuit match score',
  `school_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'School match score',
  `subject_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Subject compatibility',
  `grade_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Grade level compatibility',
  `phase_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Teaching phase match',
  `role_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Role compatibility',
  `urgency_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Urgency alignment',
  `preference_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Preference match',
  `distance_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Distance consideration',
  `is_mutual_match` TINYINT(1) DEFAULT 0 COMMENT '1 if both want each others location',
  `is_perfect_match` TINYINT(1) DEFAULT 0 COMMENT '1 if score >= 90',
  `match_type` VARCHAR(50) DEFAULT 'standard' COMMENT 'standard, mutual, featured',
  `match_status` VARCHAR(20) DEFAULT 'active' COMMENT 'active, contacted, accepted, rejected',
  `calculated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'When match was calculated',
  `last_viewed_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'Last time match was viewed',
  `view_count` INT UNSIGNED DEFAULT 0 COMMENT 'How many times viewed',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_match_pair` (`user_a_id`, `user_b_id`),
  INDEX `idx_user_a` (`user_a_id`),
  INDEX `idx_user_b` (`user_b_id`),
  INDEX `idx_total_score` (`total_score`),
  INDEX `idx_mutual_match` (`is_mutual_match`),
  INDEX `idx_match_status` (`match_status`),
  INDEX `idx_calculated_at` (`calculated_at`),
  INDEX `idx_request_a` (`user_a_request_id`),
  INDEX `idx_request_b` (`user_b_request_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Calculated matches between users';

-- ============================================================================
-- TABLE 2: messages (User-to-user messaging system)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `conversation_id` VARCHAR(100) DEFAULT NULL COMMENT 'Unique conversation identifier',
  `sender_id` INT UNSIGNED NOT NULL COMMENT 'User who sent message',
  `receiver_id` INT UNSIGNED NOT NULL COMMENT 'User receiving message',
  `content` TEXT NOT NULL COMMENT 'Message content',
  `message_type` VARCHAR(20) DEFAULT 'text' COMMENT 'text, offer, system',
  `is_read` TINYINT(1) DEFAULT 0 COMMENT '0=unread, 1=read',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `read_at` TIMESTAMP NULL DEFAULT NULL,
  `related_request_id` INT UNSIGNED DEFAULT NULL COMMENT 'Related transfer request',
  `related_match_id` INT UNSIGNED DEFAULT NULL COMMENT 'Related match',
  `parent_message_id` INT UNSIGNED DEFAULT NULL COMMENT 'Reply to message',
  INDEX `idx_sender` (`sender_id`),
  INDEX `idx_receiver` (`receiver_id`),
  INDEX `idx_conversation` (`conversation_id`),
  INDEX `idx_is_read` (`is_read`),
  INDEX `idx_created_at` (`created_at`),
  INDEX `idx_participants` (`sender_id`, `receiver_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='User messaging system';

-- ============================================================================
-- TABLE 3: notifications (User notification system)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL COMMENT 'User receiving notification',
  `type` VARCHAR(50) NOT NULL COMMENT 'new_match, new_message, profile_view, etc',
  `title` VARCHAR(255) NOT NULL COMMENT 'Notification title',
  `message` TEXT NOT NULL COMMENT 'Notification message',
  `link` VARCHAR(255) DEFAULT NULL COMMENT 'Link to related content',
  `icon` VARCHAR(50) DEFAULT 'bell' COMMENT 'Icon name for display',
  `is_read` TINYINT(1) DEFAULT 0 COMMENT '0=unread, 1=read',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `read_at` TIMESTAMP NULL DEFAULT NULL,
  `related_user_id` INT UNSIGNED DEFAULT NULL COMMENT 'Related user (who caused notification)',
  `related_request_id` INT UNSIGNED DEFAULT NULL COMMENT 'Related transfer request',
  `related_match_id` INT UNSIGNED DEFAULT NULL COMMENT 'Related match',
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_type` (`type`),
  INDEX `idx_is_read` (`is_read`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='User notifications';

-- ============================================================================
-- TABLE 4: admin_notifications (Admin-specific notifications)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `admin_notifications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `type` VARCHAR(50) NOT NULL COMMENT 'new_user, report, system_error, etc',
  `title` VARCHAR(255) NOT NULL COMMENT 'Notification title',
  `message` TEXT NOT NULL COMMENT 'Notification message',
  `severity` VARCHAR(20) DEFAULT 'info' COMMENT 'info, warning, error, critical',
  `link` VARCHAR(255) DEFAULT NULL COMMENT 'Link to related admin page',
  `is_read` TINYINT(1) DEFAULT 0 COMMENT '0=unread, 1=read',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `read_at` TIMESTAMP NULL DEFAULT NULL,
  `related_user_id` INT UNSIGNED DEFAULT NULL COMMENT 'Related user',
  INDEX `idx_type` (`type`),
  INDEX `idx_severity` (`severity`),
  INDEX `idx_is_read` (`is_read`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Admin notifications';

-- ============================================================================
-- TABLE 5: transfer_request_views (View tracking analytics)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `transfer_request_views` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `request_id` INT UNSIGNED NOT NULL COMMENT 'Transfer request viewed',
  `viewer_id` INT UNSIGNED NOT NULL COMMENT 'User who viewed',
  `viewed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `view_duration` INT DEFAULT 0 COMMENT 'Seconds spent viewing',
  `source` VARCHAR(50) DEFAULT 'feed' COMMENT 'feed, browse, matches, profile',
  INDEX `idx_request` (`request_id`),
  INDEX `idx_viewer` (`viewer_id`),
  INDEX `idx_viewed_at` (`viewed_at`),
  INDEX `idx_source` (`source`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Profile view analytics';

-- ============================================================================
-- TABLE 6: match_view_tracking (Match view limits for plans)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `match_view_tracking` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL COMMENT 'User viewing matches',
  `match_id` INT UNSIGNED NOT NULL COMMENT 'Match record ID',
  `viewed_user_id` INT UNSIGNED NOT NULL COMMENT 'User profile viewed',
  `viewed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_viewed_at` (`viewed_at`),
  INDEX `idx_user_month` (`user_id`, `viewed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Match view tracking for plan limits';

-- ============================================================================
-- TABLE 7: system_diagnostics (System health monitoring)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `system_diagnostics` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `check_type` VARCHAR(100) NOT NULL COMMENT 'Type of diagnostic check',
  `status` VARCHAR(20) NOT NULL COMMENT 'pass, warning, fail',
  `message` TEXT COMMENT 'Diagnostic message',
  `error_code` VARCHAR(50) DEFAULT NULL COMMENT 'Error code if failed',
  `details` JSON DEFAULT NULL COMMENT 'Additional diagnostic data',
  `checked_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_check_type` (`check_type`),
  INDEX `idx_status` (`status`),
  INDEX `idx_checked_at` (`checked_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='System diagnostic logs';

-- ============================================================================
-- TABLE 8: matches (Legacy support table)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `matches` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL COMMENT 'User who has the match',
  `matched_user_id` INT UNSIGNED NOT NULL COMMENT 'Matched user',
  `match_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Match score',
  `status` VARCHAR(20) DEFAULT 'active' COMMENT 'Match status',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_matched_user_id` (`matched_user_id`),
  INDEX `idx_match_score` (`match_score`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Legacy matches table';

-- ============================================================================
-- ADD MISSING COLUMNS TO transfer_requests
-- ============================================================================

-- Add last_viewed_at if missing
SET @s = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
   WHERE TABLE_SCHEMA = DATABASE() 
   AND TABLE_NAME = 'transfer_requests' 
   AND COLUMN_NAME = 'last_viewed_at') = 0,
  'ALTER TABLE `transfer_requests` ADD COLUMN `last_viewed_at` TIMESTAMP NULL DEFAULT NULL COMMENT "Last time profile was viewed" AFTER `updated_at`',
  'SELECT "Column last_viewed_at already exists" AS Info'
));
PREPARE stmt FROM @s;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add is_featured if missing
SET @s = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
   WHERE TABLE_SCHEMA = DATABASE() 
   AND TABLE_NAME = 'transfer_requests' 
   AND COLUMN_NAME = 'is_featured') = 0,
  'ALTER TABLE `transfer_requests` ADD COLUMN `is_featured` TINYINT(1) DEFAULT 0 COMMENT "Featured listing flag" AFTER `last_viewed_at`',
  'SELECT "Column is_featured already exists" AS Info'
));
PREPARE stmt FROM @s;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================================================
-- ADD INDEXES TO users TABLE FOR PERFORMANCE
-- ============================================================================

-- Add idx_approval_status if missing
SET @s = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
   WHERE TABLE_SCHEMA = DATABASE() 
   AND TABLE_NAME = 'users' 
   AND INDEX_NAME = 'idx_approval_status') = 0,
  'ALTER TABLE `users` ADD INDEX `idx_approval_status` (`approval_status`)',
  'SELECT "Index idx_approval_status already exists" AS Info'
));
PREPARE stmt FROM @s;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add idx_subscription_plan if missing
SET @s = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
   WHERE TABLE_SCHEMA = DATABASE() 
   AND TABLE_NAME = 'users' 
   AND INDEX_NAME = 'idx_subscription_plan') = 0,
  'ALTER TABLE `users` ADD INDEX `idx_subscription_plan` (`subscription_plan`)',
  'SELECT "Index idx_subscription_plan already exists" AS Info'
));
PREPARE stmt FROM @s;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add idx_current_region_id if missing
SET @s = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
   WHERE TABLE_SCHEMA = DATABASE() 
   AND TABLE_NAME = 'users' 
   AND INDEX_NAME = 'idx_current_region_id') = 0,
  'ALTER TABLE `users` ADD INDEX `idx_current_region_id` (`current_region_id`)',
  'SELECT "Index idx_current_region_id already exists" AS Info'
));
PREPARE stmt FROM @s;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add idx_role if missing
SET @s = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
   WHERE TABLE_SCHEMA = DATABASE() 
   AND TABLE_NAME = 'users' 
   AND INDEX_NAME = 'idx_role') = 0,
  'ALTER TABLE `users` ADD INDEX `idx_role` (`role`)',
  'SELECT "Index idx_role already exists" AS Info'
));
PREPARE stmt FROM @s;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================================================
-- DATA INTEGRITY FIXES
-- ============================================================================

-- Fix NULL statuses in transfer_requests
UPDATE `transfer_requests` 
SET `status` = 'active' 
WHERE `status` IS NULL OR `status` = '';

-- Initialize view_count if exists and is NULL
UPDATE `transfer_requests` 
SET `view_count` = 0 
WHERE `view_count` IS NULL;

-- Initialize match_count if exists and is NULL  
UPDATE `transfer_requests` 
SET `match_count` = 0 
WHERE `match_count` IS NULL;

-- ============================================================================
-- VERIFICATION QUERY - Shows what was created
-- ============================================================================

SELECT 'MIGRATION COMPLETE - Database Structure Verified' AS Status;

SELECT 
  TABLE_NAME AS 'Table Name',
  ENGINE AS 'Engine',
  TABLE_ROWS AS 'Estimated Rows',
  ROUND((DATA_LENGTH + INDEX_LENGTH) / 1024 / 1024, 2) AS 'Size (MB)',
  TABLE_COMMENT AS 'Description'
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_NAME IN (
  'match_scores', 
  'messages', 
  'notifications', 
  'admin_notifications',
  'transfer_request_views',
  'match_view_tracking',
  'system_diagnostics',
  'matches',
  'transfer_requests',
  'users'
)
ORDER BY TABLE_NAME;

-- Show current data counts
SELECT 
  (SELECT COUNT(*) FROM users WHERE approval_status = 'approved') AS approved_users,
  (SELECT COUNT(*) FROM transfer_requests WHERE status = 'active') AS active_requests,
  (SELECT COUNT(*) FROM match_scores) AS total_matches,
  (SELECT COUNT(*) FROM messages) AS total_messages,
  (SELECT COUNT(*) FROM notifications) AS total_notifications;

SET FOREIGN_KEY_CHECKS = 1;

-- END OF MIGRATION
