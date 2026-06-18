-- Creating missing tables and adding performance indexes

-- Create matches table if it doesn't exist
CREATE TABLE IF NOT EXISTS `matches` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_a_id` INT(11) UNSIGNED NOT NULL,
    `user_b_id` INT(11) UNSIGNED NOT NULL,
    `status` ENUM('pending', 'active', 'completed', 'cancelled') DEFAULT 'pending',
    `match_score` DECIMAL(5,2) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_a` (`user_a_id`),
    KEY `idx_user_b` (`user_b_id`),
    KEY `idx_status` (`status`),
    KEY `idx_created` (`created_at`),
    CONSTRAINT `fk_match_user_a` FOREIGN KEY (`user_a_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_match_user_b` FOREIGN KEY (`user_b_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create match_scores table if it doesn't exist
CREATE TABLE IF NOT EXISTS `match_scores` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_a_id` INT(11) UNSIGNED NOT NULL,
    `user_b_id` INT(11) UNSIGNED NOT NULL,
    `compatibility_score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `location_score` DECIMAL(5,2) DEFAULT 0.00,
    `preference_score` DECIMAL(5,2) DEFAULT 0.00,
    `experience_score` DECIMAL(5,2) DEFAULT 0.00,
    `total_score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `calculated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_match` (`user_a_id`, `user_b_id`),
    KEY `idx_total_score` (`total_score`),
    KEY `idx_user_a` (`user_a_id`),
    KEY `idx_user_b` (`user_b_id`),
    CONSTRAINT `fk_score_user_a` FOREIGN KEY (`user_a_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_score_user_b` FOREIGN KEY (`user_b_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add performance indexes to existing tables
ALTER TABLE `users` 
ADD INDEX IF NOT EXISTS `idx_approval_status` (`approval_status`),
ADD INDEX IF NOT EXISTS `idx_role` (`role`),
ADD INDEX IF NOT EXISTS `idx_created_at` (`created_at`),
ADD INDEX IF NOT EXISTS `idx_email` (`email`);

ALTER TABLE `payments` 
ADD INDEX IF NOT EXISTS `idx_user_id` (`user_id`),
ADD INDEX IF NOT EXISTS `idx_status` (`status`),
ADD INDEX IF NOT EXISTS `idx_created_at` (`created_at`),
ADD INDEX IF NOT EXISTS `idx_status_created` (`status`, `created_at`);

ALTER TABLE `transfer_requests` 
ADD INDEX IF NOT EXISTS `idx_user_id` (`user_id`),
ADD INDEX IF NOT EXISTS `idx_status` (`status`),
ADD INDEX IF NOT EXISTS `idx_created_at` (`created_at`),
ADD INDEX IF NOT EXISTS `idx_status_created` (`status`, `created_at`);

ALTER TABLE `subscriptions`
ADD INDEX IF NOT EXISTS `idx_user_id_created` (`user_id`, `created_at`),
ADD INDEX IF NOT EXISTS `idx_status` (`status`),
ADD INDEX IF NOT EXISTS `idx_expires_at` (`expires_at`);

ALTER TABLE `escrow_offers`
ADD INDEX IF NOT EXISTS `idx_buyer_id` (`buyer_id`),
ADD INDEX IF NOT EXISTS `idx_seller_id` (`seller_id`),
ADD INDEX IF NOT EXISTS `idx_status` (`status`),
ADD INDEX IF NOT EXISTS `idx_created_at` (`created_at`);

-- Add composite indexes for common queries
ALTER TABLE `users`
ADD INDEX IF NOT EXISTS `idx_role_status` (`role`, `approval_status`);

ALTER TABLE `payments`
ADD INDEX IF NOT EXISTS `idx_user_status` (`user_id`, `status`);

ALTER TABLE `transfer_requests`
ADD INDEX IF NOT EXISTS `idx_user_status` (`user_id`, `status`);

-- Add session management column if not exists
ALTER TABLE `users`
ADD COLUMN IF NOT EXISTS `last_activity` TIMESTAMP NULL DEFAULT NULL AFTER `last_login`,
ADD INDEX IF NOT EXISTS `idx_last_activity` (`last_activity`);

-- Create audit_logs table if it doesn't exist
CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NULL DEFAULT NULL,
    `action` VARCHAR(100) NOT NULL,
    `entity_type` VARCHAR(50) NULL DEFAULT NULL,
    `entity_id` INT(11) UNSIGNED NULL DEFAULT NULL,
    `old_values` JSON NULL DEFAULT NULL,
    `new_values` JSON NULL DEFAULT NULL,
    `ip_address` VARCHAR(45) NULL DEFAULT NULL,
    `user_agent` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_action` (`action`),
    KEY `idx_entity` (`entity_type`, `entity_id`),
    KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
