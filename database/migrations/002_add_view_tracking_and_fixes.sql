-- ============================================================================
-- COMPREHENSIVE DATABASE FIXES AND ENHANCEMENTS
-- Purpose: Add view tracking, ensure messaging, fix match system
-- Version: 2.1 - MySQL Compatible (No IF NOT EXISTS for ALTER TABLE)
-- Date: 2025
-- ============================================================================

-- Part 1: Add view tracking to transfer_requests
-- ============================================================================

-- Use conditional column addition compatible with MySQL
SET @dbname = DATABASE();

-- Check and add view_count column
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'transfer_requests' AND COLUMN_NAME = 'view_count');
SET @sql = IF(@col_exists = 0, 
  'ALTER TABLE transfer_requests ADD COLUMN view_count INT UNSIGNED DEFAULT 0 COMMENT ''Total profile views'' AFTER notes', 
  'SELECT ''view_count already exists'' as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and add last_viewed_at column
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'transfer_requests' AND COLUMN_NAME = 'last_viewed_at');
SET @sql = IF(@col_exists = 0, 
  'ALTER TABLE transfer_requests ADD COLUMN last_viewed_at TIMESTAMP NULL DEFAULT NULL COMMENT ''Last time profile was viewed'' AFTER view_count', 
  'SELECT ''last_viewed_at already exists'' as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and add match_count column
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'transfer_requests' AND COLUMN_NAME = 'match_count');
SET @sql = IF(@col_exists = 0, 
  'ALTER TABLE transfer_requests ADD COLUMN match_count INT UNSIGNED DEFAULT 0 COMMENT ''Number of matches found'' AFTER last_viewed_at', 
  'SELECT ''match_count already exists'' as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and add is_featured column
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'transfer_requests' AND COLUMN_NAME = 'is_featured');
SET @sql = IF(@col_exists = 0, 
  'ALTER TABLE transfer_requests ADD COLUMN is_featured TINYINT(1) DEFAULT 0 COMMENT ''Featured listing flag'' AFTER match_count', 
  'SELECT ''is_featured already exists'' as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add indexes conditionally using procedure
DELIMITER $$
CREATE PROCEDURE IF NOT EXISTS AddIndexIfNotExists(
  IN tableName VARCHAR(128),
  IN indexName VARCHAR(128),
  IN indexColumns VARCHAR(255)
)
BEGIN
  DECLARE indexExists INT DEFAULT 0;
  
  SELECT COUNT(*) INTO indexExists
  FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = tableName
    AND INDEX_NAME = indexName;
  
  IF indexExists = 0 THEN
    SET @sql = CONCAT('ALTER TABLE ', tableName, ' ADD INDEX ', indexName, ' (', indexColumns, ')');
    PREPARE stmt FROM @sql;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
  END IF;
END$$
DELIMITER ;

-- Add indexes for transfer_requests
CALL AddIndexIfNotExists('transfer_requests', 'idx_view_count', 'view_count');
CALL AddIndexIfNotExists('transfer_requests', 'idx_last_viewed', 'last_viewed_at');
CALL AddIndexIfNotExists('transfer_requests', 'idx_is_featured', 'is_featured');
CALL AddIndexIfNotExists('transfer_requests', 'idx_status_featured', 'status, is_featured');

-- Part 2: Create transfer_request_views table for detailed analytics
-- ============================================================================
CREATE TABLE IF NOT EXISTS transfer_request_views (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL COMMENT 'Transfer request that was viewed',
  viewer_id INT UNSIGNED NOT NULL COMMENT 'User who viewed the request',
  viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'When it was viewed',
  view_duration INT DEFAULT 0 COMMENT 'Seconds spent viewing (if tracked)',
  source VARCHAR(50) DEFAULT 'feed' COMMENT 'Where view came from: feed, browse, matches, profile',
  FOREIGN KEY (request_id) REFERENCES transfer_requests(id) ON DELETE CASCADE,
  FOREIGN KEY (viewer_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_request (request_id),
  INDEX idx_viewer (viewer_id),
  INDEX idx_viewed_at (viewed_at),
  INDEX idx_source (source)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Tracks who views which transfer requests for analytics';

-- Add unique constraint separately to avoid syntax error
SET @constraint_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
  WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'transfer_request_views' AND CONSTRAINT_NAME = 'unique_view_per_day');
SET @sql = IF(@constraint_exists = 0,
  'ALTER TABLE transfer_request_views ADD UNIQUE KEY unique_view_per_day (request_id, viewer_id, viewed_at)',
  'SELECT ''unique_view_per_day already exists'' as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Part 3: Ensure messages table exists with proper structure
-- ============================================================================
CREATE TABLE IF NOT EXISTS messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sender_id INT UNSIGNED NOT NULL COMMENT 'User who sent the message',
  receiver_id INT UNSIGNED NOT NULL COMMENT 'User who receives the message',
  content TEXT NOT NULL COMMENT 'Message content',
  is_read TINYINT(1) DEFAULT 0 COMMENT '0=unread, 1=read',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'When message was sent',
  read_at TIMESTAMP NULL DEFAULT NULL COMMENT 'When message was read',
  related_request_id INT UNSIGNED NULL COMMENT 'Related transfer request if applicable',
  FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (related_request_id) REFERENCES transfer_requests(id) ON DELETE SET NULL,
  INDEX idx_sender (sender_id),
  INDEX idx_receiver (receiver_id),
  INDEX idx_conversation (sender_id, receiver_id),
  INDEX idx_is_read (is_read),
  INDEX idx_created (created_at),
  INDEX idx_related_request (related_request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='User-to-user messaging system';

-- Part 4: Create notifications table if not exists
-- ============================================================================
CREATE TABLE IF NOT EXISTS notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL COMMENT 'User receiving notification',
  type VARCHAR(50) NOT NULL COMMENT 'notification type: match, message, request_viewed, etc',
  title VARCHAR(255) NOT NULL COMMENT 'Notification title',
  message TEXT COMMENT 'Notification content',
  related_user_id INT UNSIGNED NULL COMMENT 'Related user (who sent message, who matched, etc)',
  related_item_id INT UNSIGNED NULL COMMENT 'Related item ID (message_id, request_id, etc)',
  is_read TINYINT(1) DEFAULT 0 COMMENT '0=unread, 1=read',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  read_at TIMESTAMP NULL DEFAULT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (related_user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user (user_id),
  INDEX idx_type (type),
  INDEX idx_is_read (is_read),
  INDEX idx_created (created_at),
  INDEX idx_user_unread (user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='User notifications system';

-- Part 5: Ensure match_scores table has correct structure
-- ============================================================================
CREATE TABLE IF NOT EXISTS match_scores (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_a_id INT UNSIGNED NOT NULL COMMENT 'First user in match pair',
  user_b_id INT UNSIGNED NOT NULL COMMENT 'Second user in match pair',
  region_score DECIMAL(5,2) DEFAULT 0 COMMENT 'Region compatibility score',
  circuit_score DECIMAL(5,2) DEFAULT 0 COMMENT 'Circuit compatibility score',
  school_score DECIMAL(5,2) DEFAULT 0 COMMENT 'School compatibility score',
  subject_score DECIMAL(5,2) DEFAULT 0 COMMENT 'Subject compatibility score',
  grade_score DECIMAL(5,2) DEFAULT 0 COMMENT 'Grade level compatibility score',
  phase_score DECIMAL(5,2) DEFAULT 0 COMMENT 'Teaching phase compatibility score',
  role_score DECIMAL(5,2) DEFAULT 0 COMMENT 'Role compatibility score',
  total_score DECIMAL(5,2) DEFAULT 0 COMMENT 'Overall match score (0-100)',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_a_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (user_b_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY unique_match_pair (user_a_id, user_b_id),
  INDEX idx_user_a (user_a_id),
  INDEX idx_user_b (user_b_id),
  INDEX idx_total_score (total_score),
  INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Calculated compatibility scores between users';

-- Add missing columns to match_scores if they don't exist
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'match_scores' AND COLUMN_NAME = 'phase_score');
SET @sql = IF(@col_exists = 0, 
  'ALTER TABLE match_scores ADD COLUMN phase_score DECIMAL(5,2) DEFAULT 0 COMMENT ''Teaching phase compatibility score'' AFTER grade_score', 
  'SELECT ''phase_score already exists'' as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'match_scores' AND COLUMN_NAME = 'role_score');
SET @sql = IF(@col_exists = 0, 
  'ALTER TABLE match_scores ADD COLUMN role_score DECIMAL(5,2) DEFAULT 0 COMMENT ''Role compatibility score'' AFTER phase_score', 
  'SELECT ''role_score already exists'' as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Part 6: Create match_view_tracking table (for plan limits)
-- ============================================================================
CREATE TABLE IF NOT EXISTS match_view_tracking (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL COMMENT 'User viewing matches',
  match_id INT UNSIGNED NULL COMMENT 'Specific match viewed',
  viewed_user_id INT UNSIGNED NULL COMMENT 'User profile that was viewed',
  viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  source VARCHAR(50) DEFAULT 'matches_page' COMMENT 'Where view occurred',
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (match_id) REFERENCES match_scores(id) ON DELETE SET NULL,
  FOREIGN KEY (viewed_user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user (user_id),
  INDEX idx_viewed_at (viewed_at),
  INDEX idx_month_user (user_id, viewed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Tracks match views for plan limit enforcement';

-- Part 7: Add useful indexes for performance
-- ============================================================================
CALL AddIndexIfNotExists('users', 'idx_approval_status', 'approval_status');
CALL AddIndexIfNotExists('users', 'idx_subscription_plan', 'subscription_plan');
CALL AddIndexIfNotExists('users', 'idx_current_region', 'current_region_id');
CALL AddIndexIfNotExists('users', 'idx_role', 'role');

CALL AddIndexIfNotExists('transfer_requests', 'idx_user_status', 'user_id, status');
CALL AddIndexIfNotExists('transfer_requests', 'idx_status_created', 'status, created_at');
CALL AddIndexIfNotExists('transfer_requests', 'idx_urgency', 'urgency');

-- Part 8: Data integrity check and fix
-- ============================================================================
-- Ensure all transfer_requests have proper status
UPDATE transfer_requests 
SET status = 'active' 
WHERE status IS NULL OR status = '';

-- Ensure all users have a valid role
UPDATE users 
SET role = 'teacher' 
WHERE role IS NULL OR role = '' OR role NOT IN ('teacher', 'hod', 'principal', 'secretary');

-- Part 9: Create system_diagnostics table for health monitoring
-- ============================================================================
CREATE TABLE IF NOT EXISTS system_diagnostics (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  check_type VARCHAR(100) NOT NULL COMMENT 'Type of diagnostic check',
  status ENUM('pass', 'warn', 'fail') NOT NULL,
  message TEXT COMMENT 'Diagnostic message or error details',
  details JSON COMMENT 'Additional diagnostic data',
  checked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_check_type (check_type),
  INDEX idx_status (status),
  INDEX idx_checked_at (checked_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='System health and diagnostic checks history';

-- Clean up the helper procedure
DROP PROCEDURE IF EXISTS AddIndexIfNotExists;

-- ============================================================================
-- END OF MIGRATION
-- ============================================================================

-- Verification queries (run these after migration to confirm success)
SELECT 'VERIFICATION RESULTS' as '';
SELECT COUNT(*) as transfer_requests_count FROM transfer_requests;
SELECT COUNT(*) as messages_count FROM messages;
SELECT COUNT(*) as match_scores_count FROM match_scores;
SELECT COUNT(*) as notifications_count FROM notifications;
SELECT COUNT(*) as transfer_request_views_count FROM transfer_request_views;
SELECT COUNT(*) as match_view_tracking_count FROM match_view_tracking;
SELECT COUNT(*) as system_diagnostics_count FROM system_diagnostics;

-- Check new columns were added
SELECT 'NEW COLUMNS CHECK' as '';
SELECT COLUMN_NAME, COLUMN_TYPE, COLUMN_COMMENT 
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'transfer_requests' 
  AND COLUMN_NAME IN ('view_count', 'last_viewed_at', 'match_count', 'is_featured');

-- Check indexes were created
SELECT 'INDEXES CHECK' as '';
SELECT DISTINCT INDEX_NAME, TABLE_NAME 
FROM INFORMATION_SCHEMA.STATISTICS 
WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME IN ('transfer_requests', 'users', 'match_scores')
  AND INDEX_NAME LIKE 'idx_%'
ORDER BY TABLE_NAME, INDEX_NAME;
