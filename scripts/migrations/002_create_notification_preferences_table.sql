-- MIGRATION 002: Ensure notification_preferences table exists with ALL required columns
-- Run this to enable notification settings functionality

CREATE TABLE IF NOT EXISTS `notification_preferences` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `email_matches` tinyint(1) DEFAULT '1',
  `email_messages` tinyint(1) DEFAULT '1',
  `email_promotions` tinyint(1) DEFAULT '1',
  `email_weekly_digest` tinyint(1) DEFAULT '1',
  `push_matches` tinyint(1) DEFAULT '1',
  `push_messages` tinyint(1) DEFAULT '1',
  `email_enabled` tinyint(1) DEFAULT '1',
  `push_enabled` tinyint(1) DEFAULT '1',
  `sms_enabled` tinyint(1) DEFAULT '0',
  `notification_frequency` varchar(20) DEFAULT 'instant',
  `sound_enabled` tinyint(1) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user` (`user_id`),
  KEY `idx_user_id` (`user_id`),
  CONSTRAINT `fk_notification_prefs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add comment
ALTER TABLE `notification_preferences` COMMENT = 'Stores user notification preference settings';
