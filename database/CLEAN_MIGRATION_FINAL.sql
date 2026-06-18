-- ============================================================================
-- ITRANSFER NAMIBIA - FINAL DATABASE MIGRATION
-- Run this script once to add all missing tables and columns
-- SAFE TO RUN MULTIPLE TIMES - No duplicate errors
-- ============================================================================

SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;
SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO';

-- ============================================================================
-- CREATE MATCH_SCORES TABLE (Required by api/transfer/matches.php)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `match_scores` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL COMMENT 'User receiving the match',
  `match_id` INT UNSIGNED NOT NULL COMMENT 'Matched user ID',
  `total_score` DECIMAL(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Overall match score 0-100',
  `region_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Region compatibility 0-100',
  `circuit_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Circuit compatibility 0-100',
  `school_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'School compatibility 0-100',
  `subject_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Subject compatibility 0-100',
  `grade_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Grade compatibility 0-100',
  `phase_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Teaching phase compatibility 0-100',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_match_id` (`match_id`),
  INDEX `idx_total_score` (`total_score`),
  INDEX `idx_user_score` (`user_id`, `total_score`),
  INDEX `idx_updated_at` (`updated_at`),
  UNIQUE KEY `unique_match` (`user_id`, `match_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Calculated match scores between users';

-- ============================================================================
-- CREATE NOTIFICATIONS TABLE (Required by views/dashboard/notifications.php)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL COMMENT 'User receiving notification',
  `type` VARCHAR(50) NOT NULL DEFAULT 'info' COMMENT 'match, message, escrow, system, payment',
  `title` VARCHAR(255) NOT NULL COMMENT 'Notification title',
  `message` TEXT NOT NULL COMMENT 'Notification content',
  `link` VARCHAR(255) DEFAULT NULL COMMENT 'Action link',
  `related_user_id` INT UNSIGNED DEFAULT NULL COMMENT 'Related user',
  `related_item_id` INT UNSIGNED DEFAULT NULL COMMENT 'Related item ID',
  `is_read` TINYINT(1) DEFAULT 0 COMMENT '0=unread, 1=read',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `read_at` TIMESTAMP NULL DEFAULT NULL,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_type` (`type`),
  INDEX `idx_is_read` (`is_read`),
  INDEX `idx_created_at` (`created_at`),
  INDEX `idx_user_unread` (`user_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='User notifications system';

-- ============================================================================
-- CREATE MESSAGES TABLE (Required by messaging system)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `sender_id` INT UNSIGNED NOT NULL COMMENT 'User who sent message',
  `receiver_id` INT UNSIGNED NOT NULL COMMENT 'User receiving message',
  `content` TEXT NOT NULL COMMENT 'Message content',
  `is_read` TINYINT(1) DEFAULT 0 COMMENT '0=unread, 1=read',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `read_at` TIMESTAMP NULL DEFAULT NULL,
  `related_request_id` INT UNSIGNED DEFAULT NULL COMMENT 'Related transfer request',
  INDEX `idx_sender` (`sender_id`),
  INDEX `idx_receiver` (`receiver_id`),
  INDEX `idx_conversation` (`sender_id`, `receiver_id`),
  INDEX `idx_is_read` (`is_read`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='User-to-user messaging system';

-- ============================================================================
-- CREATE MATCH_VIEW_TRACKING TABLE (Required by plan limits)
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tracks match profile views for plan limits';

-- ============================================================================
-- CREATE TRANSFER_REQUEST_VIEWS TABLE (For analytics)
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Track transfer request views for analytics';

-- ============================================================================
-- CREATE SYSTEM_DIAGNOSTICS TABLE (For health monitoring)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `system_diagnostics` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `check_name` VARCHAR(100) NOT NULL COMMENT 'Name of diagnostic check',
  `status` ENUM('pass', 'warn', 'fail') NOT NULL DEFAULT 'pass',
  `message` TEXT COMMENT 'Diagnostic message',
  `details` JSON DEFAULT NULL COMMENT 'Additional details',
  `checked_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_check_name` (`check_name`),
  INDEX `idx_status` (`status`),
  INDEX `idx_checked_at` (`checked_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='System health monitoring logs';

-- ============================================================================
-- ADD MISSING COLUMNS TO TRANSFER_REQUESTS
-- Using dynamic SQL to avoid duplicate column errors
-- ============================================================================
DELIMITER //

CREATE PROCEDURE IF NOT EXISTS add_missing_columns()
BEGIN
    DECLARE CONTINUE HANDLER FOR SQLSTATE '42S21' BEGIN END;
    DECLARE CONTINUE HANDLER FOR SQLSTATE '42000' BEGIN END;
    
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'transfer_requests' 
        AND COLUMN_NAME = 'last_viewed_at'
    ) THEN
        ALTER TABLE `transfer_requests` 
        ADD COLUMN `last_viewed_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'Last profile view' 
        AFTER `view_count`;
    END IF;
    
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'transfer_requests' 
        AND COLUMN_NAME = 'is_featured'
    ) THEN
        ALTER TABLE `transfer_requests` 
        ADD COLUMN `is_featured` TINYINT(1) DEFAULT 0 COMMENT 'Featured listing' 
        AFTER `match_count`;
    END IF;
END //

DELIMITER ;

CALL add_missing_columns();
DROP PROCEDURE IF EXISTS add_missing_columns;

-- ============================================================================
-- ADD INDEXES TO USERS TABLE FOR PERFORMANCE
-- Using dynamic SQL to avoid duplicate index errors
-- ============================================================================
DELIMITER //

CREATE PROCEDURE IF NOT EXISTS add_user_indexes()
BEGIN
    DECLARE CONTINUE HANDLER FOR SQLSTATE '42000' BEGIN END;
    
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'users' 
        AND INDEX_NAME = 'idx_approval_status'
    ) THEN
        ALTER TABLE `users` ADD INDEX `idx_approval_status` (`approval_status`);
    END IF;
    
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'users' 
        AND INDEX_NAME = 'idx_subscription_plan'
    ) THEN
        ALTER TABLE `users` ADD INDEX `idx_subscription_plan` (`subscription_plan`);
    END IF;
    
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'users' 
        AND INDEX_NAME = 'idx_current_region'
    ) THEN
        ALTER TABLE `users` ADD INDEX `idx_current_region` (`current_region_id`);
    END IF;
    
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'users' 
        AND INDEX_NAME = 'idx_role'
    ) THEN
        ALTER TABLE `users` ADD INDEX `idx_role` (`role`);
    END IF;
END //

DELIMITER ;

CALL add_user_indexes();
DROP PROCEDURE IF EXISTS add_user_indexes;

-- ============================================================================
-- DATA INTEGRITY FIXES
-- ============================================================================

UPDATE `transfer_requests` 
SET `status` = 'active' 
WHERE `status` IS NULL OR `status` = '' OR `status` NOT IN ('active', 'closed', 'completed', 'cancelled');

UPDATE `transfer_requests` 
SET `view_count` = 0 
WHERE `view_count` IS NULL;

UPDATE `transfer_requests` 
SET `match_count` = 0 
WHERE `match_count` IS NULL;

UPDATE `users` 
SET `subscription_plan` = 'free' 
WHERE `subscription_plan` IS NULL OR `subscription_plan` = '';

-- ============================================================================
-- VERIFICATION QUERIES - Check what was created
-- ============================================================================

SELECT 'TABLES CREATED/VERIFIED:' as '';
SELECT 
    TABLE_NAME as 'Table Name',
    TABLE_ROWS as 'Row Count',
    CREATE_TIME as 'Created At'
FROM information_schema.TABLES 
WHERE TABLE_SCHEMA = DATABASE() 
AND TABLE_NAME IN ('match_scores', 'notifications', 'messages', 'match_view_tracking', 'transfer_request_views', 'system_diagnostics')
ORDER BY TABLE_NAME;

SELECT 'TRANSFER_REQUESTS COLUMNS:' as '';
SELECT 
    COLUMN_NAME as 'Column',
    COLUMN_TYPE as 'Type',
    IS_NULLABLE as 'Nullable',
    COLUMN_DEFAULT as 'Default'
FROM information_schema.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
AND TABLE_NAME = 'transfer_requests'
AND COLUMN_NAME IN ('view_count', 'match_count', 'last_viewed_at', 'is_featured')
ORDER BY ORDINAL_POSITION;

SELECT 'DATA INTEGRITY STATUS:' as '';
SELECT 
    'transfer_requests' as 'Table',
    COUNT(*) as 'Total Records',
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as 'Active',
    SUM(CASE WHEN view_count > 0 THEN 1 ELSE 0 END) as 'Has Views'
FROM transfer_requests
UNION ALL
SELECT 
    'users' as 'Table',
    COUNT(*) as 'Total Records',
    SUM(CASE WHEN approval_status = 'approved' THEN 1 ELSE 0 END) as 'Approved',
    SUM(CASE WHEN subscription_plan != 'free' THEN 1 ELSE 0 END) as 'Paid Plans'
FROM users;

SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
SET SQL_MODE=@OLD_SQL_MODE;

SELECT '✓ MIGRATION COMPLETED SUCCESSFULLY' as 'STATUS';
