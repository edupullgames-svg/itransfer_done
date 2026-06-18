-- Migration to add all missing columns and tables for iTransfer Namibia
-- Run this after the base schema.sql

-- ========================================
-- ADD MISSING COLUMNS TO EXISTING TABLES
-- ========================================

-- Add missing columns to users table
ALTER TABLE `users` 
ADD COLUMN `approval_status` ENUM('pending','approved','rejected') DEFAULT 'pending',
ADD COLUMN `selected_package` VARCHAR(50) DEFAULT NULL,
ADD COLUMN `current_school` VARCHAR(255) DEFAULT NULL,
ADD COLUMN `desired_schools` TEXT DEFAULT NULL,
ADD COLUMN `subjects_grades` TEXT DEFAULT NULL,
ADD COLUMN `payment_status` ENUM('unpaid','paid','pending') DEFAULT 'unpaid',
ADD COLUMN `id_number` VARCHAR(50) DEFAULT NULL,
ADD COLUMN `user_type` ENUM('teacher','hod','principal') DEFAULT NULL,
ADD COLUMN `gender` ENUM('male','female','other') DEFAULT NULL,
ADD COLUMN `verification_status` ENUM('unverified','verified','pending') DEFAULT 'unverified',
ADD COLUMN `onboarding_completed` TINYINT(1) DEFAULT 0,
ADD COLUMN `approved_at` TIMESTAMP NULL DEFAULT NULL,
ADD COLUMN `approved_by` INT(11) DEFAULT NULL,
ADD COLUMN `profile_picture_url` VARCHAR(500) DEFAULT NULL,
ADD COLUMN `current_hod_post` VARCHAR(255) DEFAULT NULL,
ADD COLUMN `principal_post` VARCHAR(255) DEFAULT NULL,
ADD COLUMN `is_premium` TINYINT(1) DEFAULT 0;

-- Add missing columns to transfer_requests table
ALTER TABLE `transfer_requests`
ADD COLUMN IF NOT EXISTS `from_school_id` INT(11) DEFAULT NULL AFTER `user_id`,
ADD COLUMN IF NOT EXISTS `to_school_id` INT(11) DEFAULT NULL AFTER `from_school_id`,
ADD COLUMN IF NOT EXISTS `expires_at` TIMESTAMP NULL DEFAULT NULL AFTER `is_featured`,
ADD COLUMN IF NOT EXISTS `view_count` INT(11) DEFAULT 0 AFTER `expires_at`,
ADD COLUMN IF NOT EXISTS `current_school_id` INT(11) DEFAULT NULL AFTER `user_id`,
ADD COLUMN IF NOT EXISTS `current_region_id` INT(11) DEFAULT NULL AFTER `current_school_id`,
ADD COLUMN IF NOT EXISTS `latitude` DECIMAL(10, 8) DEFAULT NULL AFTER `view_count`,
ADD COLUMN IF NOT EXISTS `longitude` DECIMAL(11, 8) DEFAULT NULL AFTER `latitude`,
ADD COLUMN IF NOT EXISTS `preferred_regions` TEXT DEFAULT NULL AFTER `longitude`;

-- Add missing columns to subscriptions table
ALTER TABLE `subscriptions`
ADD COLUMN IF NOT EXISTS `expires_at` TIMESTAMP NULL DEFAULT NULL AFTER `end_date`,
ADD COLUMN IF NOT EXISTS `payment_status` ENUM('unpaid','paid','pending') DEFAULT 'unpaid' AFTER `status`,
ADD COLUMN IF NOT EXISTS `amount_paid` DECIMAL(10, 2) DEFAULT 0.00 AFTER `payment_status`,
ADD COLUMN IF NOT EXISTS `posts_used_this_month` INT(11) DEFAULT 0 AFTER `amount_paid`,
ADD COLUMN IF NOT EXISTS `posts_limit` INT(11) DEFAULT 1 AFTER `posts_used_this_month`,
ADD COLUMN IF NOT EXISTS `starts_at` TIMESTAMP NULL DEFAULT NULL AFTER `start_date`;

-- Add missing columns to profiles table
ALTER TABLE `profiles`
ADD COLUMN IF NOT EXISTS `id_number` VARCHAR(50) DEFAULT NULL AFTER `user_id`,
ADD COLUMN IF NOT EXISTS `employment_status` ENUM('employed','unemployed','retired') DEFAULT 'employed' AFTER `bio`;

-- Add region_id to schools for direct queries
ALTER TABLE `schools`
ADD COLUMN IF NOT EXISTS `region_id` INT(11) DEFAULT NULL AFTER `circuit_id`,
ADD KEY IF NOT EXISTS `region_id` (`region_id`);

-- ========================================
-- CREATE MISSING TABLES
-- ========================================

-- Audit Logs Table
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) DEFAULT NULL,
  `action` VARCHAR(255) NOT NULL,
  `details` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(500) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Activity Logs Table
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `action` VARCHAR(255) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin Notifications Table
CREATE TABLE IF NOT EXISTS `admin_notifications` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('new_user','payment_proof','transfer_request','urgent','system') DEFAULT 'system',
  `action_url` VARCHAR(500) DEFAULT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `is_read` (`is_read`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Subscription Logs Table
CREATE TABLE IF NOT EXISTS `subscription_logs` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `admin_id` INT(11) DEFAULT NULL,
  `old_plan` VARCHAR(50) DEFAULT NULL,
  `new_plan` VARCHAR(50) NOT NULL,
  `reason` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `admin_id` (`admin_id`),
  CONSTRAINT `subscription_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subscription_logs_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payments Table
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `amount` DECIMAL(10, 2) NOT NULL,
  `plan_type` VARCHAR(50) NOT NULL,
  `proof_url` VARCHAR(500) DEFAULT NULL,
  `status` ENUM('pending','approved','rejected') DEFAULT 'pending',
  `admin_notes` TEXT DEFAULT NULL,
  `processed_by` INT(11) DEFAULT NULL,
  `processed_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `status` (`status`),
  CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Featured Listings Table
CREATE TABLE IF NOT EXISTS `featured_listings` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `request_id` INT(11) NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `amount_paid` DECIMAL(10, 2) NOT NULL,
  `payment_method` VARCHAR(50) DEFAULT NULL,
  `status` ENUM('active','expired','cancelled') DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `request_id` (`request_id`),
  KEY `status` (`status`),
  CONSTRAINT `featured_listings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `featured_listings_ibfk_2` FOREIGN KEY (`request_id`) REFERENCES `transfer_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Transfer Interests Table
CREATE TABLE IF NOT EXISTS `transfer_interests` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `request_id` INT(11) NOT NULL,
  `interested_user_id` INT(11) NOT NULL,
  `message` TEXT DEFAULT NULL,
  `status` ENUM('pending','accepted','rejected') DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `request_id` (`request_id`),
  KEY `interested_user_id` (`interested_user_id`),
  CONSTRAINT `transfer_interests_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `transfer_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transfer_interests_ibfk_2` FOREIGN KEY (`interested_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Transfer Destinations Table (for multiple desired locations)
CREATE TABLE IF NOT EXISTS `transfer_destinations` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `transfer_request_id` INT(11) NOT NULL,
  `region_id` INT(11) DEFAULT NULL,
  `circuit_id` INT(11) DEFAULT NULL,
  `school_id` INT(11) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `transfer_request_id` (`transfer_request_id`),
  KEY `region_id` (`region_id`),
  KEY `circuit_id` (`circuit_id`),
  KEY `school_id` (`school_id`),
  CONSTRAINT `transfer_destinations_ibfk_1` FOREIGN KEY (`transfer_request_id`) REFERENCES `transfer_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transfer_destinations_ibfk_2` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transfer_destinations_ibfk_3` FOREIGN KEY (`circuit_id`) REFERENCES `circuits` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transfer_destinations_ibfk_4` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Messages Table
CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `sender_id` INT(11) NOT NULL,
  `receiver_id` INT(11) NOT NULL,
  `subject` VARCHAR(255) DEFAULT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `sender_id` (`sender_id`),
  KEY `receiver_id` (`receiver_id`),
  CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fixed Settings Table - now includes description column
-- Settings Table
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `key_name` VARCHAR(100) NOT NULL,
  `value` TEXT DEFAULT NULL,
  `description` VARCHAR(500) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `key_name` (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- System Settings Table
CREATE TABLE IF NOT EXISTS `system_settings` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `description` VARCHAR(500) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Error Logs Table
CREATE TABLE IF NOT EXISTS `error_logs` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `error_type` VARCHAR(100) DEFAULT NULL,
  `error_message` TEXT NOT NULL,
  `file_path` VARCHAR(500) DEFAULT NULL,
  `line_number` INT(11) DEFAULT NULL,
  `stack_trace` TEXT DEFAULT NULL,
  `user_id` INT(11) DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contact Messages Table (for contact form)
CREATE TABLE IF NOT EXISTS `contact_messages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `is_read` TINYINT(1) DEFAULT 0,
    `replied_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_is_read` (`is_read`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- UPDATE EXISTING DATA
-- ========================================

-- Set default approval_status for existing users
UPDATE `users` SET `approval_status` = 'approved' WHERE `approval_status` IS NULL AND `role` != 'admin';
UPDATE `users` SET `approval_status` = 'approved' WHERE `role` = 'admin';

-- Set region_id for schools based on their circuit
UPDATE `schools` s
INNER JOIN `circuits` c ON s.circuit_id = c.id
SET s.region_id = c.region_id
WHERE s.region_id IS NULL;

-- ========================================
-- INSERT DEFAULT SETTINGS
-- ========================================

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`) VALUES
('site_name', 'iTransfer Namibia', 'Platform name'),
('site_email', 'info@itransfernamibia.com', 'Platform contact email'),
('contact_email', 'info@itransfernamibia.com', 'Contact form recipient'),
('free_post_limit', '1', 'Free plan post limit'),
('premium_post_limit', '5', 'Premium plan post limit'),
('premium_price', '500', 'Premium plan price'),
('featured_price', '200', 'Featured listing price'),
('maintenance_mode', '0', 'Maintenance mode flag')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

COMMIT;
