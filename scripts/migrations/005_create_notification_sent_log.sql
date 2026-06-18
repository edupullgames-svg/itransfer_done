-- MIGRATION 005: Ensure notification_sent_log table exists for deduplication
-- Run this to enable notification rate limiting and deduplication

CREATE TABLE IF NOT EXISTS `notification_sent_log` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `notification_type` varchar(50) NOT NULL,
  `related_id` int DEFAULT NULL,
  `notification_hash` varchar(64) NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_type` (`user_id`,`notification_type`),
  KEY `idx_hash` (`notification_hash`),
  KEY `idx_sent_at` (`sent_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add comment
ALTER TABLE `notification_sent_log` COMMENT = 'Tracks sent notifications for deduplication and rate limiting';

-- Create cleanup event to delete logs older than 30 days
CREATE EVENT IF NOT EXISTS `cleanup_notification_log`
ON SCHEDULE EVERY 1 DAY
DO
  DELETE FROM notification_sent_log WHERE sent_at < DATE_SUB(NOW(), INTERVAL 30 DAY);
