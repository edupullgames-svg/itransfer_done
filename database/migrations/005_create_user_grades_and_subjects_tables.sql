-- =================================================================
-- Migration: Create user_grades and user_subjects tables
-- Description: Creates tables needed for sophisticated match calculation algorithm
-- Author: System Expert Analysis  
-- Date: 2025-12-31
-- =================================================================

-- Create user_grades table for tracking which grades each user teaches
CREATE TABLE IF NOT EXISTS `user_grades` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `grade_level` INT(11) NOT NULL COMMENT 'Grade level 1-12',
  `is_primary` TINYINT(1) DEFAULT 1 COMMENT 'Is this a primary teaching grade',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_grade` (`user_id`, `grade_level`),
  KEY `idx_user` (`user_id`),
  KEY `idx_grade` (`grade_level`),
  CONSTRAINT `fk_user_grades_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='User teaching grade levels';

-- Create user_subjects table with proper foreign key to subjects table
CREATE TABLE IF NOT EXISTS `user_subjects` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `subject_id` INT(11) NOT NULL,
  `is_primary` TINYINT(1) DEFAULT 1 COMMENT 'Is this a primary teaching subject',
  `proficiency_level` ENUM('beginner','intermediate','advanced','expert') DEFAULT 'intermediate',
  `years_teaching` INT(11) DEFAULT NULL COMMENT 'Years teaching this subject',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_subject` (`user_id`, `subject_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_subject` (`subject_id`),
  CONSTRAINT `fk_user_subjects_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_user_subjects_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='User teaching subjects';

-- Populate from existing profiles data if available
INSERT IGNORE INTO user_grades (user_id, grade_level, is_primary)
SELECT DISTINCT 
  p.user_id, 
  8 as grade_level,
  1 as is_primary
FROM profiles p
INNER JOIN users u ON p.user_id = u.id
WHERE u.role IN ('teacher', 'hod', 'principal')
  AND u.status = 'active'
  AND NOT EXISTS (SELECT 1 FROM user_grades WHERE user_id = p.user_id);

-- Populate user_subjects from profiles.subjects_taught if available
-- Assumes subjects_taught contains comma-separated subject IDs
INSERT IGNORE INTO user_subjects (user_id, subject_id, is_primary)
SELECT DISTINCT 
  p.user_id,
  CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(p.subjects_taught, ',', numbers.n), ',', -1) AS UNSIGNED) as subject_id,
  1 as is_primary
FROM profiles p
INNER JOIN users u ON p.user_id = u.id
CROSS JOIN (
  SELECT 1 n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL 
  SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
) numbers
WHERE u.role IN ('teacher', 'hod', 'principal')
  AND u.status = 'active'
  AND p.subjects_taught IS NOT NULL
  AND CHAR_LENGTH(p.subjects_taught) - CHAR_LENGTH(REPLACE(p.subjects_taught, ',', '')) >= numbers.n - 1
  AND CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(p.subjects_taught, ',', numbers.n), ',', -1) AS UNSIGNED) > 0
  AND NOT EXISTS (
    SELECT 1 FROM user_subjects 
    WHERE user_id = p.user_id 
    AND subject_id = CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(p.subjects_taught, ',', numbers.n), ',', -1) AS UNSIGNED)
  )
LIMIT 500;

-- Add default subject only for users with no subjects at all
INSERT IGNORE INTO user_subjects (user_id, subject_id, is_primary)
SELECT DISTINCT u.id, 1, 1
FROM users u
WHERE u.role IN ('teacher', 'hod', 'principal')
  AND u.status = 'active'
  AND NOT EXISTS (SELECT 1 FROM user_subjects WHERE user_id = u.id)
LIMIT 100;

-- Verification queries
SELECT '✓ Created user_grades and user_subjects tables' as status;
SELECT CONCAT('✓ Added ', COUNT(*), ' grade records') as status FROM user_grades;
SELECT CONCAT('✓ Added ', COUNT(*), ' subject records') as status FROM user_subjects;
SELECT '⚠ IMPORTANT: Verify data populated correctly, adjust as needed' as warning;
