-- Fix for Duplicate Column Error and Ensure Schema Integrity
-- This script is idempotent (can be run multiple times without error)

DELIMITER //

DROP PROCEDURE IF EXISTS SafeAddColumn //

CREATE PROCEDURE SafeAddColumn()
BEGIN
    -- Add latitude if not exists
    IF NOT EXISTS (
        SELECT * FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'transfer_requests' 
        AND COLUMN_NAME = 'latitude'
    ) THEN
        ALTER TABLE `transfer_requests` ADD COLUMN `latitude` DECIMAL(10, 8) DEFAULT NULL;
    END IF;

    -- Add longitude if not exists
    IF NOT EXISTS (
        SELECT * FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'transfer_requests' 
        AND COLUMN_NAME = 'longitude'
    ) THEN
        ALTER TABLE `transfer_requests` ADD COLUMN `longitude` DECIMAL(11, 8) DEFAULT NULL;
    END IF;
END //

DELIMITER ;

-- Execute the procedure
CALL SafeAddColumn();

-- Drop the procedure
DROP PROCEDURE IF EXISTS SafeAddColumn;

-- Ensure other tables exist (IF NOT EXISTS handles duplication)
CREATE TABLE IF NOT EXISTS `gamification_points` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) NOT NULL,
    `points` int(11) NOT NULL DEFAULT 0,
    `action_type` varchar(50) NOT NULL,
    `description` varchar(255) DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gamification_badges` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) NOT NULL,
    `badge_name` varchar(100) NOT NULL,
    `icon` varchar(50) DEFAULT NULL,
    `awarded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `subscription_logs` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) NOT NULL,
    `admin_id` int(11) NOT NULL,
    `old_plan` varchar(20) NOT NULL,
    `new_plan` varchar(20) NOT NULL,
    `reason` text,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) DEFAULT NULL,
    `action` varchar(255) NOT NULL,
    `details` text,
    `ip_address` varchar(45) DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `saved_searches` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) NOT NULL,
    `name` varchar(255) NOT NULL,
    `criteria` text NOT NULL, -- JSON
    `email_alerts` tinyint(1) DEFAULT 0,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
