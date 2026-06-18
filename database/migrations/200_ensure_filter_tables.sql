-- ============================================================
-- ENSURE FILTER TABLES EXIST
-- Run this migration to fix "Database error occurred" issues
-- in the admin users filter functionality
-- ============================================================

-- Create regions table if not exists
CREATE TABLE IF NOT EXISTS `regions` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `code` VARCHAR(10) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_region_name` (`name`),
    KEY `idx_region_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert Namibian regions if table is empty
INSERT IGNORE INTO `regions` (`name`, `code`) VALUES
('Erongo', 'ER'),
('Hardap', 'HA'),
('Karas', 'KA'),
('Kavango East', 'KE'),
('Kavango West', 'KW'),
('Khomas', 'KH'),
('Kunene', 'KU'),
('Ohangwena', 'OH'),
('Omaheke', 'OM'),
('Omusati', 'OS'),
('Oshana', 'ON'),
('Oshikoto', 'OT'),
('Otjozondjupa', 'OJ'),
('Zambezi', 'ZA');

-- Create circuits table if not exists
CREATE TABLE IF NOT EXISTS `circuits` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `region_id` INT(11) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_region_id` (`region_id`),
    KEY `idx_circuit_name` (`name`),
    CONSTRAINT `fk_circuits_region` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create schools table if not exists
CREATE TABLE IF NOT EXISTS `schools` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `circuit_id` INT(11) DEFAULT NULL,
    `address` TEXT DEFAULT NULL,
    `phone` VARCHAR(50) DEFAULT NULL,
    `email` VARCHAR(255) DEFAULT NULL,
    `type` ENUM('primary', 'secondary', 'combined') DEFAULT 'combined',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_circuit_id` (`circuit_id`),
    KEY `idx_school_name` (`name`),
    CONSTRAINT `fk_schools_circuit` FOREIGN KEY (`circuit_id`) REFERENCES `circuits` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create user_phases table if not exists
CREATE TABLE IF NOT EXISTS `user_phases` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `phase` VARCHAR(100) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_user_phase` (`user_id`, `phase`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_phase` (`phase`),
    CONSTRAINT `fk_user_phases_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create user_grades table if not exists
CREATE TABLE IF NOT EXISTS `user_grades` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `grade` VARCHAR(50) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_user_grade` (`user_id`, `grade`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_grade` (`grade`),
    CONSTRAINT `fk_user_grades_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create user_subjects table if not exists
CREATE TABLE IF NOT EXISTS `user_subjects` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `subject_name` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_user_subject` (`user_id`, `subject_name`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_subject_name` (`subject_name`),
    CONSTRAINT `fk_user_subjects_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create profiles table if not exists
CREATE TABLE IF NOT EXISTS `profiles` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `bio` TEXT DEFAULT NULL,
    `current_school` VARCHAR(255) DEFAULT NULL,
    `current_school_id` INT(11) DEFAULT NULL,
    `current_circuit_id` INT(11) DEFAULT NULL,
    `current_region_id` INT(11) DEFAULT NULL,
    `years_experience` INT(11) DEFAULT NULL,
    `teaching_phases` JSON DEFAULT NULL,
    `teaching_grades` JSON DEFAULT NULL,
    `subjects` JSON DEFAULT NULL,
    `qualifications` JSON DEFAULT NULL,
    `avatar_url` VARCHAR(500) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_user_profile` (`user_id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_current_school_id` (`current_school_id`),
    KEY `idx_current_region_id` (`current_region_id`),
    CONSTRAINT `fk_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_profiles_school` FOREIGN KEY (`current_school_id`) REFERENCES `schools` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_profiles_region` FOREIGN KEY (`current_region_id`) REFERENCES `regions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create transfer_requests table if not exists
CREATE TABLE IF NOT EXISTS `transfer_requests` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `status` ENUM('draft', 'active', 'completed', 'cancelled', 'expired') DEFAULT 'draft',
    `current_school_id` INT(11) DEFAULT NULL,
    `current_region_id` INT(11) DEFAULT NULL,
    `reason` TEXT DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_status` (`status`),
    KEY `idx_user_status` (`user_id`, `status`),
    CONSTRAINT `fk_transfer_requests_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create subject_catalog table if not exists
CREATE TABLE IF NOT EXISTS `subject_catalog` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `subject_name` VARCHAR(255) NOT NULL,
    `phase` VARCHAR(100) DEFAULT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_subject_phase` (`subject_name`, `phase`),
    KEY `idx_subject_name` (`subject_name`),
    KEY `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add region columns to users table if they don't exist
-- Using stored procedure for safe column addition
DELIMITER $$

CREATE PROCEDURE IF NOT EXISTS AddColumnIfNotExists_Filter(
    IN tableName VARCHAR(128),
    IN columnName VARCHAR(128),
    IN columnDefinition TEXT
)
BEGIN
    DECLARE columnCount INT;
    
    SELECT COUNT(*) INTO columnCount
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = tableName
        AND COLUMN_NAME = columnName;
    
    IF columnCount = 0 THEN
        SET @sql = CONCAT('ALTER TABLE `', tableName, '` ADD COLUMN `', columnName, '` ', columnDefinition);
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$

DELIMITER ;

-- Add region-related columns to users table
CALL AddColumnIfNotExists_Filter('users', 'current_region', 'VARCHAR(255) DEFAULT NULL');
CALL AddColumnIfNotExists_Filter('users', 'current_region_id', 'INT(11) DEFAULT NULL');
CALL AddColumnIfNotExists_Filter('users', 'current_school_id', 'INT(11) DEFAULT NULL');
CALL AddColumnIfNotExists_Filter('users', 'current_circuit_id', 'INT(11) DEFAULT NULL');

-- Clean up stored procedure
DROP PROCEDURE IF EXISTS AddColumnIfNotExists_Filter;

-- Add indexes for better filter performance
CREATE INDEX IF NOT EXISTS idx_users_current_region ON users(current_region);
CREATE INDEX IF NOT EXISTS idx_users_current_region_id ON users(current_region_id);

-- Verification
SELECT 
    'Filter Tables Migration Complete' as status,
    (SELECT COUNT(*) FROM regions) as regions_count,
    (SELECT COUNT(*) FROM information_schema.TABLES 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME IN ('regions', 'circuits', 'schools', 'user_phases', 'user_grades', 'user_subjects', 'profiles', 'transfer_requests', 'subject_catalog')) as required_tables_count;
