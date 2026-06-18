-- =================================================================
-- Migration: Unified Teaching Profiles
-- Description: Creates user_teaching_profiles as single source of truth
--              for all phase/grade/subject data
-- Date: 2025-01-05
-- =================================================================

-- Create user_teaching_profiles table
CREATE TABLE IF NOT EXISTS `user_teaching_profiles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `primary_phase` VARCHAR(50) NOT NULL,
  `secondary_phases` JSON DEFAULT NULL COMMENT 'Array of additional phases beyond primary',
  `profile_status` ENUM('draft', 'complete', 'verified', 'needs_review') DEFAULT 'draft',
  `last_admin_edit` TIMESTAMP NULL DEFAULT NULL,
  `last_user_edit` TIMESTAMP NULL DEFAULT NULL,
  `edited_by_admin_id` INT NULL DEFAULT NULL,
  `version` INT DEFAULT 1 COMMENT 'For optimistic locking',
  `notes` TEXT DEFAULT NULL COMMENT 'Admin notes about this profile',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`edited_by_admin_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_primary_phase` (`primary_phase`),
  INDEX `idx_status` (`profile_status`),
  INDEX `idx_last_edit` (`last_user_edit`, `last_admin_edit`),
  INDEX `idx_version` (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Unified teaching profiles - single source of truth for phase data';

-- Migrate existing data from profiles table
INSERT INTO `user_teaching_profiles` 
  (`user_id`, `primary_phase`, `secondary_phases`, `profile_status`, `last_user_edit`, `version`)
SELECT 
  p.user_id,
  COALESCE(p.primary_teaching_phase, p.teaching_phase, 'Upper Primary') as primary_phase,
  p.teaching_phases as secondary_phases,
  CASE 
    WHEN p.teaching_phases IS NOT NULL AND p.teaching_phases != '{}' THEN 'complete'
    ELSE 'draft'
  END as profile_status,
  p.updated_at as last_user_edit,
  1 as version
FROM profiles p
INNER JOIN users u ON p.user_id = u.id
WHERE u.role IN ('teacher', 'hod', 'principal')
ON DUPLICATE KEY UPDATE
  primary_phase = VALUES(primary_phase),
  secondary_phases = VALUES(secondary_phases),
  profile_status = VALUES(profile_status);

-- Fix ADD COLUMN syntax - MySQL doesn't support IF NOT EXISTS for columns
-- Check and add profile_version column
SET @col_exists = (
  SELECT COUNT(*) 
  FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'user_phase_assignments' 
  AND COLUMN_NAME = 'profile_version'
);

SET @sql = IF(@col_exists = 0,
  'ALTER TABLE user_phase_assignments ADD COLUMN profile_version INT DEFAULT 1 COMMENT "Tracks which profile version created this"',
  'SELECT "Column profile_version already exists" as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and add sync_status column
SET @col_exists = (
  SELECT COUNT(*) 
  FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'user_phase_assignments' 
  AND COLUMN_NAME = 'sync_status'
);

SET @sql = IF(@col_exists = 0,
  'ALTER TABLE user_phase_assignments ADD COLUMN sync_status ENUM("synced", "pending", "conflict") DEFAULT "synced"',
  'SELECT "Column sync_status already exists" as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add index for sync status
SET @idx_exists = (
  SELECT COUNT(*) 
  FROM INFORMATION_SCHEMA.STATISTICS 
  WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'user_phase_assignments' 
  AND INDEX_NAME = 'idx_sync_status'
);

SET @sql = IF(@idx_exists = 0,
  'ALTER TABLE user_phase_assignments ADD INDEX idx_sync_status (sync_status)',
  'SELECT "Index idx_sync_status already exists" as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Verification
SELECT '✓ user_teaching_profiles table created' as status;
SELECT CONCAT('✓ Migrated ', COUNT(*), ' teaching profiles') as status 
FROM user_teaching_profiles;

SELECT 
  profile_status,
  COUNT(*) as count
FROM user_teaching_profiles
GROUP BY profile_status;
