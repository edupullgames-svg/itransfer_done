-- MIGRATION 003: Add missing columns to notification_preferences if they don't exist
-- Run this if notification_preferences table exists but is missing new columns

SET @dbname = DATABASE();

-- Add notification_frequency if missing
SET @s = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA=@dbname
     AND TABLE_NAME='notification_preferences'
     AND COLUMN_NAME='notification_frequency') = 0,
    "ALTER TABLE notification_preferences ADD COLUMN notification_frequency VARCHAR(20) DEFAULT 'instant' AFTER sms_enabled",
    "SELECT 'Column notification_frequency already exists' AS message"
));
PREPARE stmt FROM @s;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add sound_enabled if missing
SET @s = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA=@dbname
     AND TABLE_NAME='notification_preferences'
     AND COLUMN_NAME='sound_enabled') = 0,
    "ALTER TABLE notification_preferences ADD COLUMN sound_enabled TINYINT(1) DEFAULT '1' AFTER notification_frequency",
    "SELECT 'Column sound_enabled already exists' AS message"
));
PREPARE stmt FROM @s;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
