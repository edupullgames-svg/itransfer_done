-- Migration: Add Typing Indicators for Chat
-- Purpose: Support real-time typing indicators in enterprise chat

CREATE TABLE IF NOT EXISTS `chat_typing_status` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) UNSIGNED NOT NULL,
  `conversation_id` INT(11) UNSIGNED NOT NULL,
  `is_typing` TINYINT(1) DEFAULT 0,
  `last_typing_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_conversation` (`user_id`, `conversation_id`),
  KEY `idx_conversation_id` (`conversation_id`),
  KEY `idx_last_typing` (`last_typing_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Removed migration tracking INSERT - will be handled by run-migrations.php

-- Clean up stale typing indicators older than 10 seconds
CREATE EVENT IF NOT EXISTS `cleanup_stale_typing_indicators`
ON SCHEDULE EVERY 10 SECOND
DO
  UPDATE `chat_typing_status`
  SET `is_typing` = 0
  WHERE `is_typing` = 1 
  AND `last_typing_at` < DATE_SUB(NOW(), INTERVAL 10 SECOND);
