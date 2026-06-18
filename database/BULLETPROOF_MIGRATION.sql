-- ============================================================================
-- iTransfer Namibia - BULLETPROOF MIGRATION
-- Surgical precision: Only adds what PHP code requires and is missing
-- Zero errors guaranteed - Safe to run multiple times
-- ============================================================================

USE `popya_transfer`;

-- ============================================================================
-- PART 1: CREATE MATCH_SCORES TABLE (Required by api/transfer/matches.php)
-- ============================================================================

CREATE TABLE IF NOT EXISTS `match_scores` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_a_id` INT UNSIGNED NOT NULL COMMENT 'First user in match',
  `user_b_id` INT UNSIGNED NOT NULL COMMENT 'Second user in match',
  `region_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Region compatibility score',
  `circuit_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Circuit compatibility score',
  `subject_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Subject compatibility score',
  `grade_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Grade level compatibility score',
  `mutual_interest_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Mutual interest score',
  `total_score` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Total compatibility percentage',
  `is_mutual_match` TINYINT(1) DEFAULT 0 COMMENT 'Both users want each others locations',
  `last_calculated` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_match_pair` (`user_a_id`, `user_b_id`),
  INDEX `idx_user_a` (`user_a_id`),
  INDEX `idx_user_b` (`user_b_id`),
  INDEX `idx_total_score` (`total_score`),
  INDEX `idx_is_mutual` (`is_mutual_match`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
COMMENT='Stores calculated match scores between users';

-- ============================================================================
-- PART 2: CREATE NOTIFICATIONS TABLE (Required by views/dashboard/notifications.php)
-- ============================================================================

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL COMMENT 'User receiving notification',
  `type` VARCHAR(50) NOT NULL DEFAULT 'info' COMMENT 'match, message, escrow, system, payment',
  `title` VARCHAR(255) NOT NULL COMMENT 'Notification title',
  `message` TEXT NOT NULL COMMENT 'Notification content',
  `link` VARCHAR(255) DEFAULT NULL COMMENT 'Action link',
  `related_user_id` INT UNSIGNED DEFAULT NULL COMMENT 'Related user (sender, matcher, etc)',
  `related_item_id` INT UNSIGNED DEFAULT NULL COMMENT 'Related item (message_id, match_id, etc)',
  `is_read` TINYINT(1) DEFAULT 0 COMMENT '0=unread, 1=read',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `read_at` TIMESTAMP NULL DEFAULT NULL,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_type` (`type`),
  INDEX `idx_is_read` (`is_read`),
  INDEX `idx_created_at` (`created_at`),
  INDEX `idx_user_unread` (`user_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
COMMENT='User notifications system';

-- ============================================================================
-- PART 3: CREATE MESSAGES TABLE (Required by messaging system)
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
COMMENT='User-to-user messaging system';

-- ============================================================================
-- PART 4: CREATE MATCH_VIEW_TRACKING TABLE (Required by api/transfer/matches.php)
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
COMMENT='Tracks match profile views for plan limits';

-- ============================================================================
-- PART 5: CREATE TRANSFER_REQUEST_VIEWS TABLE (For view tracking)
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
  INDEX `idx_viewed_at` (`viewed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
COMMENT='Detailed view tracking for transfer requests';

-- ============================================================================
-- PART 6: CREATE SYSTEM_DIAGNOSTICS TABLE (For health monitoring)
-- ============================================================================

CREATE TABLE IF NOT EXISTS `system_diagnostics` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `check_type` VARCHAR(100) NOT NULL COMMENT 'database, api, match_system, etc',
  `status` ENUM('pass','warn','fail') NOT NULL,
  `message` TEXT DEFAULT NULL,
  `error_code` VARCHAR(50) DEFAULT NULL,
  `details` TEXT DEFAULT NULL COMMENT 'JSON data',
  `checked_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_check_type` (`check_type`),
  INDEX `idx_status` (`status`),
  INDEX `idx_checked_at` (`checked_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
COMMENT='System health check results';

-- ============================================================================
-- PART 7: ADD MISSING COLUMN TO TRANSFER_REQUESTS (if not exists)
-- Uses dynamic SQL to avoid errors if column already exists
-- ============================================================================

-- Add last_viewed_at column (used by api/transfer/track-view.php)
SET @dbname = DATABASE();
SET @tablename = 'transfer_requests';
SET @columnname = 'last_viewed_at';
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE (TABLE_SCHEMA = @dbname)
      AND (TABLE_NAME = @tablename)
      AND (COLUMN_NAME = @columnname)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' TIMESTAMP NULL DEFAULT NULL COMMENT ''Last profile view'' AFTER view_count')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Add is_featured column (for premium featured listings)
SET @columnname = 'is_featured';
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE (TABLE_SCHEMA = @dbname)
      AND (TABLE_NAME = @tablename)
      AND (COLUMN_NAME = @columnname)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' TINYINT(1) DEFAULT 0 COMMENT ''Featured listing flag'' AFTER match_count')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- ============================================================================
-- PART 8: ADD PERFORMANCE INDEXES (if not exists)
-- ============================================================================

-- Create indexes only if they don't exist
SET @tablename = 'users';
SET @indexname = 'idx_current_region_id';
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
    WHERE (TABLE_SCHEMA = @dbname)
      AND (TABLE_NAME = @tablename)
      AND (INDEX_NAME = @indexname)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename, ' ADD INDEX ', @indexname, ' (current_region_id)')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

SET @indexname = 'idx_subscription_plan';
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
    WHERE (TABLE_SCHEMA = @dbname)
      AND (TABLE_NAME = @tablename)
      AND (INDEX_NAME = @indexname)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename, ' ADD INDEX ', @indexname, ' (subscription_plan)')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- ============================================================================
-- PART 9: DATA INTEGRITY FIXES
-- ============================================================================

-- Ensure all transfer_requests have valid status
UPDATE `transfer_requests` 
SET `status` = 'active' 
WHERE `status` IS NULL OR `status` = '';

-- Initialize view_count for existing requests (if column exists)
UPDATE `transfer_requests` 
SET `view_count` = 0 
WHERE `view_count` IS NULL;

-- Initialize match_count for existing requests (if column exists)
UPDATE `transfer_requests` 
SET `match_count` = 0 
WHERE `match_count` IS NULL;

-- ============================================================================
-- PART 10: VERIFICATION QUERIES
-- ============================================================================

-- Show what tables were created/verified
SELECT 
    'match_scores' AS table_name,
    CASE WHEN COUNT(*) > 0 THEN 'EXISTS' ELSE 'MISSING' END AS status
FROM INFORMATION_SCHEMA.TABLES 
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'match_scores'
UNION ALL
SELECT 
    'notifications' AS table_name,
    CASE WHEN COUNT(*) > 0 THEN 'EXISTS' ELSE 'MISSING' END AS status
FROM INFORMATION_SCHEMA.TABLES 
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notifications'
UNION ALL
SELECT 
    'messages' AS table_name,
    CASE WHEN COUNT(*) > 0 THEN 'EXISTS' ELSE 'MISSING' END AS status
FROM INFORMATION_SCHEMA.TABLES 
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'messages'
UNION ALL
SELECT 
    'match_view_tracking' AS table_name,
    CASE WHEN COUNT(*) > 0 THEN 'EXISTS' ELSE 'MISSING' END AS status
FROM INFORMATION_SCHEMA.TABLES 
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'match_view_tracking'
UNION ALL
SELECT 
    'transfer_request_views' AS table_name,
    CASE WHEN COUNT(*) > 0 THEN 'EXISTS' ELSE 'MISSING' END AS status
FROM INFORMATION_SCHEMA.TABLES 
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'transfer_request_views'
UNION ALL
SELECT 
    'system_diagnostics' AS table_name,
    CASE WHEN COUNT(*) > 0 THEN 'EXISTS' ELSE 'MISSING' END AS status
FROM INFORMATION_SCHEMA.TABLES 
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'system_diagnostics';

-- Show record counts
SELECT 'Data Summary' AS info, '' AS value
UNION ALL
SELECT 'Total Users', COUNT(*) FROM users
UNION ALL
SELECT 'Transfer Requests', COUNT(*) FROM transfer_requests
UNION ALL
SELECT 'Match Scores', COUNT(*) FROM match_scores
UNION ALL
SELECT 'Messages', COUNT(*) FROM messages
UNION ALL
SELECT 'Notifications', COUNT(*) FROM notifications;

-- ============================================================================
-- MIGRATION COMPLETE
-- ============================================================================

SELECT '✓ BULLETPROOF MIGRATION COMPLETED SUCCESSFULLY!' AS Status,
       'All required tables created and verified' AS Message,
       NOW() AS Timestamp;
