-- Update Schema v9: Gamification, Mapping, and Subscription Logs

-- 1. Add Mapping Coordinates to Transfer Requests
ALTER TABLE `transfer_requests` 
ADD COLUMN `latitude` DECIMAL(10, 8) DEFAULT NULL,
ADD COLUMN `longitude` DECIMAL(11, 8) DEFAULT NULL;

-- 2. Create Gamification Tables
CREATE TABLE IF NOT EXISTS `gamification_points` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `points` INT(11) NOT NULL DEFAULT 0,
    `action_type` VARCHAR(50) NOT NULL, -- e.g., 'login', 'profile_complete', 'referral'
    `description` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `user_id` (`user_id`),
    CONSTRAINT `gp_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gamification_badges` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `badge_name` VARCHAR(100) NOT NULL, -- e.g., 'Early Adopter', 'Profile Master'
    `badge_icon` VARCHAR(50) DEFAULT 'award', -- Lucide icon name
    `awarded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `user_id` (`user_id`),
    CONSTRAINT `gb_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Create Subscription Logs
CREATE TABLE IF NOT EXISTS `subscription_logs` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `admin_id` INT(11) DEFAULT NULL, -- If changed by admin
    `old_plan` ENUM('free', 'premium') NOT NULL,
    `new_plan` ENUM('free', 'premium') NOT NULL,
    `reason` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `user_id` (`user_id`),
    CONSTRAINT `sl_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Create Audit Logs (if not exists, as it was referenced in code but missing in schema)
CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) DEFAULT NULL, -- Who performed the action
    `action` VARCHAR(100) NOT NULL,
    `details` TEXT,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Seed Initial Badges for Existing Users
INSERT INTO `gamification_badges` (`user_id`, `badge_name`, `badge_icon`)
SELECT id, 'Early Adopter', 'star' FROM users WHERE created_at < '2024-01-01';

INSERT INTO `gamification_badges` (`user_id`, `badge_name`, `badge_icon`)
SELECT id, 'Verified Teacher', 'shield-check' FROM users WHERE is_verified = 1;

-- 6. Seed Initial Points
INSERT INTO `gamification_points` (`user_id`, `points`, `action_type`, `description`)
SELECT id, 50, 'registration', 'Welcome Bonus' FROM users;
