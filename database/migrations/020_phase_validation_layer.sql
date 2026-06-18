-- =================================================================
-- Migration: Phase Validation Layer
-- Description: Creates validation tables and adds proper constraints
--              to prevent invalid phase/grade/subject combinations
-- Author: System Expert Analysis  
-- Date: 2025-01-05
-- Priority: CRITICAL - Foundational fix for phase management
-- =================================================================

-- =========================================
-- PART 1: PHASE-GRADE VALIDATION REFERENCE
-- =========================================

-- Create phase_grade_mapping validation table
CREATE TABLE IF NOT EXISTS `phase_grade_mapping` (
  `phase` VARCHAR(50) NOT NULL,
  `grade_level` INT NOT NULL,
  `grade_label` VARCHAR(20) NOT NULL COMMENT 'Display label like "Grade 8", "Reception"',
  `sort_order` INT DEFAULT 0 COMMENT 'For ordered display',
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`phase`, `grade_level`),
  INDEX `idx_phase` (`phase`),
  INDEX `idx_grade` (`grade_level`),
  INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Valid phase-grade combinations for Namibian education system';

-- Populate with valid Namibian education phase/grade combinations
INSERT INTO `phase_grade_mapping` (`phase`, `grade_level`, `grade_label`, `sort_order`) VALUES
-- Junior Primary: Reception (Pre-primary) to Grade 3
('Junior Primary', 0, 'Reception', 0),
('Junior Primary', 1, 'Grade 1', 1),
('Junior Primary', 2, 'Grade 2', 2),
('Junior Primary', 3, 'Grade 3', 3),

-- Upper Primary: Grades 4-7
('Upper Primary', 4, 'Grade 4', 4),
('Upper Primary', 5, 'Grade 5', 5),
('Upper Primary', 6, 'Grade 6', 6),
('Upper Primary', 7, 'Grade 7', 7),

-- Junior Secondary: Grades 8-10
('Junior Secondary', 8, 'Grade 8', 8),
('Junior Secondary', 9, 'Grade 9', 9),
('Junior Secondary', 10, 'Grade 10', 10),

-- Senior Secondary: Grades 11-12
('Senior Secondary', 11, 'Grade 11', 11),
('Senior Secondary', 12, 'Grade 12', 12)

ON DUPLICATE KEY UPDATE 
  grade_label = VALUES(grade_label),
  sort_order = VALUES(sort_order);

-- =========================================
-- PART 2: CREATE USER_PHASE_ASSIGNMENTS TABLE IF NOT EXISTS
-- =========================================

-- Create the table with proper structure if it doesn't exist
CREATE TABLE IF NOT EXISTS `user_phase_assignments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `phase` VARCHAR(50) NOT NULL,
  `grade_level` INT NOT NULL,
  `subject_id` INT NOT NULL,
  `is_primary_assignment` TINYINT(1) DEFAULT 0 COMMENT 'Is this the user primary teaching phase',
  `assigned_by_admin` TINYINT(1) DEFAULT 0 COMMENT 'Was this assigned by admin or user',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  INDEX `idx_user_phase` (`user_id`, `phase`),
  INDEX `idx_phase_grade` (`phase`, `grade_level`),
  INDEX `idx_subject` (`subject_id`),
  INDEX `idx_primary` (`is_primary_assignment`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='User phase/grade/subject assignments with validation';

-- =========================================
-- PART 3: ADD FOREIGN KEY CONSTRAINTS
-- =========================================

-- Drop existing constraints if they exist (idempotent)
SET @constraint_user = (
  SELECT CONSTRAINT_NAME 
  FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
  WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'user_phase_assignments' 
  AND CONSTRAINT_NAME = 'fk_upa_user'
);

SET @sql = IF(@constraint_user IS NOT NULL,
  'ALTER TABLE user_phase_assignments DROP FOREIGN KEY fk_upa_user',
  'SELECT "Constraint fk_upa_user does not exist" as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @constraint_phase_grade = (
  SELECT CONSTRAINT_NAME 
  FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
  WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'user_phase_assignments' 
  AND CONSTRAINT_NAME = 'fk_upa_phase_grade'
);

SET @sql = IF(@constraint_phase_grade IS NOT NULL,
  'ALTER TABLE user_phase_assignments DROP FOREIGN KEY fk_upa_phase_grade',
  'SELECT "Constraint fk_upa_phase_grade does not exist" as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @constraint_subject = (
  SELECT CONSTRAINT_NAME 
  FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
  WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'user_phase_assignments' 
  AND CONSTRAINT_NAME = 'fk_upa_subject'
);

SET @sql = IF(@constraint_subject IS NOT NULL,
  'ALTER TABLE user_phase_assignments DROP FOREIGN KEY fk_upa_subject',
  'SELECT "Constraint fk_upa_subject does not exist" as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add foreign key constraints with proper error handling
-- 1. User reference
ALTER TABLE `user_phase_assignments`
  ADD CONSTRAINT `fk_upa_user` 
  FOREIGN KEY (`user_id`) 
  REFERENCES `users`(`id`) 
  ON DELETE CASCADE
  ON UPDATE CASCADE;

-- 2. Phase-Grade validation reference
ALTER TABLE `user_phase_assignments`
  ADD CONSTRAINT `fk_upa_phase_grade` 
  FOREIGN KEY (`phase`, `grade_level`) 
  REFERENCES `phase_grade_mapping`(`phase`, `grade_level`)
  ON DELETE RESTRICT
  ON UPDATE CASCADE;

-- 3. Subject reference
ALTER TABLE `user_phase_assignments`
  ADD CONSTRAINT `fk_upa_subject` 
  FOREIGN KEY (`subject_id`) 
  REFERENCES `subjects`(`id`) 
  ON DELETE RESTRICT
  ON UPDATE CASCADE;

-- =========================================
-- PART 4: ADD UNIQUE CONSTRAINT
-- =========================================

-- Remove old unique key if exists
SET @unique_exists = (
  SELECT CONSTRAINT_NAME 
  FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
  WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'user_phase_assignments' 
  AND CONSTRAINT_NAME = 'unique_assignment'
);

SET @sql = IF(@unique_exists IS NOT NULL,
  'ALTER TABLE user_phase_assignments DROP INDEX unique_assignment',
  'SELECT "Index unique_assignment does not exist" as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add unique constraint to prevent duplicate assignments
ALTER TABLE `user_phase_assignments`
  ADD UNIQUE KEY `unique_assignment` (`user_id`, `phase`, `grade_level`, `subject_id`);

-- =========================================
-- PART 5: CLEAN INVALID DATA BEFORE CONSTRAINTS ACTIVATE
-- =========================================

-- Log invalid phase-grade combinations before deletion
CREATE TEMPORARY TABLE IF NOT EXISTS invalid_phase_assignments AS
SELECT upa.*, u.name as user_name
FROM user_phase_assignments upa
JOIN users u ON upa.user_id = u.id
LEFT JOIN phase_grade_mapping pgm ON upa.phase = pgm.phase AND upa.grade_level = pgm.grade_level
WHERE pgm.phase IS NULL;

-- Show count of invalid records
SELECT COUNT(*) as invalid_count, 
       'Invalid phase-grade combinations found (will be deleted)' as message
FROM invalid_phase_assignments;

-- Delete invalid phase-grade combinations
DELETE upa FROM user_phase_assignments upa
LEFT JOIN phase_grade_mapping pgm ON upa.phase = pgm.phase AND upa.grade_level = pgm.grade_level
WHERE pgm.phase IS NULL;

-- Log invalid subject references
CREATE TEMPORARY TABLE IF NOT EXISTS invalid_subject_assignments AS
SELECT upa.*, u.name as user_name
FROM user_phase_assignments upa
JOIN users u ON upa.user_id = u.id
LEFT JOIN subjects s ON upa.subject_id = s.id
WHERE s.id IS NULL;

SELECT COUNT(*) as invalid_subject_count,
       'Invalid subject references found (will be deleted)' as message
FROM invalid_subject_assignments;

-- Delete invalid subject references
DELETE upa FROM user_phase_assignments upa
LEFT JOIN subjects s ON upa.subject_id = s.id
WHERE s.id IS NULL;

-- =========================================
-- PART 6: VERIFICATION & REPORTING
-- =========================================

SELECT '✓ Phase validation layer created successfully!' as status;
SELECT CONCAT('✓ ', COUNT(*), ' valid phase-grade combinations defined') as status 
FROM phase_grade_mapping;
SELECT CONCAT('✓ ', COUNT(*), ' phase assignments validated') as status 
FROM user_phase_assignments;

-- Show distribution by phase
SELECT 
  phase,
  COUNT(DISTINCT user_id) as users,
  COUNT(*) as total_assignments
FROM user_phase_assignments
GROUP BY phase
ORDER BY phase;

SELECT '⚠ IMPORTANT: Foreign key constraints are now active!' as warning;
SELECT '  → Invalid phase-grade combinations will be rejected' as info;
SELECT '  → Invalid subject IDs will be rejected' as info;
SELECT '  → User deletions will cascade to assignments' as info;
