-- ============================================================
-- MIGRATION: Improve notification deduplication
-- Purpose: Prevent duplicate notifications more effectively
-- Date: 2025-12-31
-- ============================================================

-- Create a generated column for date part of sent_at to use in unique constraint
-- MySQL doesn't allow functions in UNIQUE KEY, so we add a virtual column
ALTER TABLE `notification_sent_log` 
ADD COLUMN `sent_date` DATE AS (DATE(`sent_at`)) STORED;

-- Add unique constraint using the new date column
SET @constraint_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'notification_sent_log' 
    AND CONSTRAINT_NAME = 'unique_daily_notification');

SET @sql_unique = IF(@constraint_exists = 0,
    'ALTER TABLE `notification_sent_log` ADD UNIQUE KEY `unique_daily_notification` (`user_id`, `notification_type`, `related_id`, `sent_date`)',
    'SELECT "Constraint unique_daily_notification already exists" AS message');
PREPARE stmt FROM @sql_unique;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add index for efficient lookups using the date column
SET @index_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'notification_sent_log' 
    AND INDEX_NAME = 'idx_user_type_date');

SET @sql_idx = IF(@index_exists = 0,
    'ALTER TABLE `notification_sent_log` ADD INDEX `idx_user_type_date` (`user_id`, `notification_type`, `sent_date`)',
    'SELECT "Index idx_user_type_date already exists" AS message');
PREPARE stmt FROM @sql_idx;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
