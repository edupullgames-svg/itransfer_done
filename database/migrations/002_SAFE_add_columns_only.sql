-- ============================================================================
-- SAFE MIGRATION: Only adds columns if they don't exist
-- Run this FIRST if you get "column already exists" errors
-- ============================================================================

-- Check and add columns to transfer_requests
SET @dbname = DATABASE();
SET @tablename = 'transfer_requests';

-- Add view_count if not exists
SET @col_exists = (
  SELECT COUNT(*) 
  FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = @dbname 
    AND TABLE_NAME = @tablename 
    AND COLUMN_NAME = 'view_count'
);

SET @query = IF(
  @col_exists = 0,
  'ALTER TABLE transfer_requests ADD COLUMN view_count INT UNSIGNED DEFAULT 0 COMMENT "Total profile views" AFTER notes',
  'SELECT "Column view_count already exists" AS message'
);

PREPARE stmt FROM @query;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add last_viewed_at if not exists
SET @col_exists = (
  SELECT COUNT(*) 
  FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = @dbname 
    AND TABLE_NAME = @tablename 
    AND COLUMN_NAME = 'last_viewed_at'
);

SET @query = IF(
  @col_exists = 0,
  'ALTER TABLE transfer_requests ADD COLUMN last_viewed_at TIMESTAMP NULL DEFAULT NULL COMMENT "Last time profile was viewed"',
  'SELECT "Column last_viewed_at already exists" AS message'
);

PREPARE stmt FROM @query;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add match_count if not exists
SET @col_exists = (
  SELECT COUNT(*) 
  FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = @dbname 
    AND TABLE_NAME = @tablename 
    AND COLUMN_NAME = 'match_count'
);

SET @query = IF(
  @col_exists = 0,
  'ALTER TABLE transfer_requests ADD COLUMN match_count INT UNSIGNED DEFAULT 0 COMMENT "Number of matches found"',
  'SELECT "Column match_count already exists" AS message'
);

PREPARE stmt FROM @query;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add is_featured if not exists
SET @col_exists = (
  SELECT COUNT(*) 
  FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = @dbname 
    AND TABLE_NAME = @tablename 
    AND COLUMN_NAME = 'is_featured'
);

SET @query = IF(
  @col_exists = 0,
  'ALTER TABLE transfer_requests ADD COLUMN is_featured TINYINT(1) DEFAULT 0 COMMENT "Featured listing flag"',
  'SELECT "Column is_featured already exists" AS message'
);

PREPARE stmt FROM @query;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================================================
-- Safe column addition complete
-- ============================================================================
