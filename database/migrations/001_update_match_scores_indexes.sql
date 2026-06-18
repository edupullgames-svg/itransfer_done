-- ============================================================
-- MIGRATION: Update match_scores table with proper indexes
-- Purpose: Add indexes and constraints to prevent duplicates
-- Date: 2025-12-31
-- ============================================================

-- Check if unique constraint exists before adding
SET @constraint_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'match_scores' 
    AND CONSTRAINT_NAME = 'unique_match_pair');

SET @sql_unique = IF(@constraint_exists = 0,
    'ALTER TABLE `match_scores` ADD UNIQUE KEY `unique_match_pair` (`user_a_id`, `user_b_id`)',
    'SELECT "Constraint unique_match_pair already exists" AS message');
PREPARE stmt FROM @sql_unique;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add indexes one by one with existence checks to prevent duplicate key errors
SET @index_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'match_scores' 
    AND INDEX_NAME = 'idx_total_score');

SET @sql_idx1 = IF(@index_exists = 0,
    'ALTER TABLE `match_scores` ADD INDEX `idx_total_score` (`total_score` DESC)',
    'SELECT "Index idx_total_score already exists" AS message');
PREPARE stmt FROM @sql_idx1;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add match_quality index
SET @index_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'match_scores' 
    AND INDEX_NAME = 'idx_match_quality');

SET @sql_idx2 = IF(@index_exists = 0,
    'ALTER TABLE `match_scores` ADD INDEX `idx_match_quality` (`match_quality`)',
    'SELECT "Index idx_match_quality already exists" AS message');
PREPARE stmt FROM @sql_idx2;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add is_mutual index
SET @index_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'match_scores' 
    AND INDEX_NAME = 'idx_is_mutual');

SET @sql_idx3 = IF(@index_exists = 0,
    'ALTER TABLE `match_scores` ADD INDEX `idx_is_mutual` (`is_mutual`)',
    'SELECT "Index idx_is_mutual already exists" AS message');
PREPARE stmt FROM @sql_idx3;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add created_at index
SET @index_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'match_scores' 
    AND INDEX_NAME = 'idx_created_at');

SET @sql_idx4 = IF(@index_exists = 0,
    'ALTER TABLE `match_scores` ADD INDEX `idx_created_at` (`created_at`)',
    'SELECT "Index idx_created_at already exists" AS message');
PREPARE stmt FROM @sql_idx4;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add foreign key constraints with existence checks
SET @fk_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'match_scores' 
    AND CONSTRAINT_NAME = 'fk_match_user_a');

SET @sql_fk1 = IF(@fk_exists = 0,
    'ALTER TABLE `match_scores` ADD CONSTRAINT `fk_match_user_a` FOREIGN KEY (`user_a_id`) REFERENCES `users` (`id`) ON DELETE CASCADE',
    'SELECT "Foreign key fk_match_user_a already exists" AS message');
PREPARE stmt FROM @sql_fk1;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @fk_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'match_scores' 
    AND CONSTRAINT_NAME = 'fk_match_user_b');

SET @sql_fk2 = IF(@fk_exists = 0,
    'ALTER TABLE `match_scores` ADD CONSTRAINT `fk_match_user_b` FOREIGN KEY (`user_b_id`) REFERENCES `users` (`id`) ON DELETE CASCADE',
    'SELECT "Foreign key fk_match_user_b already exists" AS message');
PREPARE stmt FROM @sql_fk2;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @fk_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'match_scores' 
    AND CONSTRAINT_NAME = 'fk_match_request_a');

SET @sql_fk3 = IF(@fk_exists = 0,
    'ALTER TABLE `match_scores` ADD CONSTRAINT `fk_match_request_a` FOREIGN KEY (`request_a_id`) REFERENCES `transfer_requests` (`id`) ON DELETE CASCADE',
    'SELECT "Foreign key fk_match_request_a already exists" AS message');
PREPARE stmt FROM @sql_fk3;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @fk_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'match_scores' 
    AND CONSTRAINT_NAME = 'fk_match_request_b');

SET @sql_fk4 = IF(@fk_exists = 0,
    'ALTER TABLE `match_scores` ADD CONSTRAINT `fk_match_request_b` FOREIGN KEY (`request_b_id`) REFERENCES `transfer_requests` (`id`) ON DELETE CASCADE',
    'SELECT "Foreign key fk_match_request_b already exists" AS message');
PREPARE stmt FROM @sql_fk4;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add check constraint with existence check (if MySQL version supports it)
SET @chk_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'match_scores' 
    AND CONSTRAINT_NAME = 'chk_user_order');

SET @sql_chk = IF(@chk_exists = 0,
    'ALTER TABLE `match_scores` ADD CONSTRAINT `chk_user_order` CHECK (`user_a_id` < `user_b_id`)',
    'SELECT "Check constraint chk_user_order already exists" AS message');
PREPARE stmt FROM @sql_chk;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
