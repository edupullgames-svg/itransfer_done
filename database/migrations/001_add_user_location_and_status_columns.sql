-- Migration: Add missing columns to users table
-- Description: Adds location tracking, approval status, subscription plan, and teaching phase columns
-- Author: System Diagnostic Fix
-- Date: 2025-12-31
-- IMPORTANT: This script is idempotent - it checks before making changes

-- Removed hardcoded USE statement to work with current database connection

-- Check and add columns to users table
SET @dbname = DATABASE();
SET @tablename = "users";

-- Add current_region_id column if it doesn't exist
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE (TABLE_NAME = @tablename)
    AND (TABLE_SCHEMA = @dbname)
    AND (COLUMN_NAME = 'current_region_id')) > 0,
  "SELECT 1",
  "ALTER TABLE users ADD COLUMN current_region_id INT(11) DEFAULT NULL AFTER phone"
));
PREPARE alterStatement FROM @preparedStatement;
EXECUTE alterStatement;
DEALLOCATE PREPARE alterStatement;

-- Add current_circuit_id column if it doesn't exist
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE (TABLE_NAME = @tablename)
    AND (TABLE_SCHEMA = @dbname)
    AND (COLUMN_NAME = 'current_circuit_id')) > 0,
  "SELECT 1",
  "ALTER TABLE users ADD COLUMN current_circuit_id INT(11) DEFAULT NULL AFTER current_region_id"
));
PREPARE alterStatement FROM @preparedStatement;
EXECUTE alterStatement;
DEALLOCATE PREPARE alterStatement;

-- Add current_school_id column if it doesn't exist
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE (TABLE_NAME = @tablename)
    AND (TABLE_SCHEMA = @dbname)
    AND (COLUMN_NAME = 'current_school_id')) > 0,
  "SELECT 1",
  "ALTER TABLE users ADD COLUMN current_school_id INT(11) DEFAULT NULL AFTER current_circuit_id"
));
PREPARE alterStatement FROM @preparedStatement;
EXECUTE alterStatement;
DEALLOCATE PREPARE alterStatement;

-- Add primary_teaching_phase column if it doesn't exist
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE (TABLE_NAME = @tablename)
    AND (TABLE_SCHEMA = @dbname)
    AND (COLUMN_NAME = 'primary_teaching_phase')) > 0,
  "SELECT 1",
  "ALTER TABLE users ADD COLUMN primary_teaching_phase VARCHAR(100) DEFAULT NULL AFTER current_school_id"
));
PREPARE alterStatement FROM @preparedStatement;
EXECUTE alterStatement;
DEALLOCATE PREPARE alterStatement;

-- Add approval_status column if it doesn't exist
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE (TABLE_NAME = @tablename)
    AND (TABLE_SCHEMA = @dbname)
    AND (COLUMN_NAME = 'approval_status')) > 0,
  "SELECT 1",
  "ALTER TABLE users ADD COLUMN approval_status ENUM('pending','approved','rejected') DEFAULT 'pending' AFTER status"
));
PREPARE alterStatement FROM @preparedStatement;
EXECUTE alterStatement;
DEALLOCATE PREPARE alterStatement;

-- Add subscription_plan column if it doesn't exist
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE (TABLE_NAME = @tablename)
    AND (TABLE_SCHEMA = @dbname)
    AND (COLUMN_NAME = 'subscription_plan')) > 0,
  "SELECT 1",
  "ALTER TABLE users ADD COLUMN subscription_plan VARCHAR(50) DEFAULT 'free' AFTER approval_status"
));
PREPARE alterStatement FROM @preparedStatement;
EXECUTE alterStatement;
DEALLOCATE PREPARE alterStatement;

-- Add approved_at column if it doesn't exist
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE (TABLE_NAME = @tablename)
    AND (TABLE_SCHEMA = @dbname)
    AND (COLUMN_NAME = 'approved_at')) > 0,
  "SELECT 1",
  "ALTER TABLE users ADD COLUMN approved_at TIMESTAMP NULL DEFAULT NULL AFTER subscription_plan"
));
PREPARE alterStatement FROM @preparedStatement;
EXECUTE alterStatement;
DEALLOCATE PREPARE alterStatement;

-- Add approved_by column if it doesn't exist
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE (TABLE_NAME = @tablename)
    AND (TABLE_SCHEMA = @dbname)
    AND (COLUMN_NAME = 'approved_by')) > 0,
  "SELECT 1",
  "ALTER TABLE users ADD COLUMN approved_by INT(11) DEFAULT NULL AFTER approved_at"
));
PREPARE alterStatement FROM @preparedStatement;
EXECUTE alterStatement;
DEALLOCATE PREPARE alterStatement;

-- Add foreign key constraints (check if they don't already exist)
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE (TABLE_NAME = @tablename)
    AND (TABLE_SCHEMA = @dbname)
    AND (CONSTRAINT_NAME = 'fk_users_current_region')) > 0,
  "SELECT 1",
  "ALTER TABLE users ADD CONSTRAINT fk_users_current_region 
   FOREIGN KEY (current_region_id) REFERENCES regions(id) ON DELETE SET NULL"
));
PREPARE alterStatement FROM @preparedStatement;
EXECUTE alterStatement;
DEALLOCATE PREPARE alterStatement;

SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE (TABLE_NAME = @tablename)
    AND (TABLE_SCHEMA = @dbname)
    AND (CONSTRAINT_NAME = 'fk_users_current_circuit')) > 0,
  "SELECT 1",
  "ALTER TABLE users ADD CONSTRAINT fk_users_current_circuit 
   FOREIGN KEY (current_circuit_id) REFERENCES circuits(id) ON DELETE SET NULL"
));
PREPARE alterStatement FROM @preparedStatement;
EXECUTE alterStatement;
DEALLOCATE PREPARE alterStatement;

SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE (TABLE_NAME = @tablename)
    AND (TABLE_SCHEMA = @dbname)
    AND (CONSTRAINT_NAME = 'fk_users_current_school')) > 0,
  "SELECT 1",
  "ALTER TABLE users ADD CONSTRAINT fk_users_current_school 
   FOREIGN KEY (current_school_id) REFERENCES schools(id) ON DELETE SET NULL"
));
PREPARE alterStatement FROM @preparedStatement;
EXECUTE alterStatement;
DEALLOCATE PREPARE alterStatement;

-- Add indexes for performance
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
    WHERE (TABLE_NAME = @tablename)
    AND (TABLE_SCHEMA = @dbname)
    AND (INDEX_NAME = 'idx_current_region')) > 0,
  "SELECT 1",
  "ALTER TABLE users ADD INDEX idx_current_region (current_region_id)"
));
PREPARE alterStatement FROM @preparedStatement;
EXECUTE alterStatement;
DEALLOCATE PREPARE alterStatement;

SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
    WHERE (TABLE_NAME = @tablename)
    AND (TABLE_SCHEMA = @dbname)
    AND (INDEX_NAME = 'idx_current_circuit')) > 0,
  "SELECT 1",
  "ALTER TABLE users ADD INDEX idx_current_circuit (current_circuit_id)"
));
PREPARE alterStatement FROM @preparedStatement;
EXECUTE alterStatement;
DEALLOCATE PREPARE alterStatement;

SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
    WHERE (TABLE_NAME = @tablename)
    AND (TABLE_SCHEMA = @dbname)
    AND (INDEX_NAME = 'idx_current_school')) > 0,
  "SELECT 1",
  "ALTER TABLE users ADD INDEX idx_current_school (current_school_id)"
));
PREPARE alterStatement FROM @preparedStatement;
EXECUTE alterStatement;
DEALLOCATE PREPARE alterStatement;

SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
    WHERE (TABLE_NAME = @tablename)
    AND (TABLE_SCHEMA = @dbname)
    AND (INDEX_NAME = 'idx_approval_status')) > 0,
  "SELECT 1",
  "ALTER TABLE users ADD INDEX idx_approval_status (approval_status)"
));
PREPARE alterStatement FROM @preparedStatement;
EXECUTE alterStatement;
DEALLOCATE PREPARE alterStatement;

-- Migrate existing location data from profiles table to users table
UPDATE users u
INNER JOIN profiles p ON u.id = p.user_id
INNER JOIN schools s ON p.current_school_id = s.id
INNER JOIN circuits c ON s.circuit_id = c.id
INNER JOIN regions r ON c.region_id = r.id
SET 
    u.current_school_id = p.current_school_id,
    u.current_circuit_id = c.id,
    u.current_region_id = r.id
WHERE u.current_school_id IS NULL;

-- Set existing active users to approved status
UPDATE users 
SET approval_status = 'approved', 
    approved_at = NOW(), 
    approved_by = 1
WHERE status = 'active' 
AND approval_status = 'pending';

-- Sync subscription plans from subscriptions table
UPDATE users u
INNER JOIN subscriptions s ON u.id = s.user_id
SET u.subscription_plan = s.plan
WHERE s.status = 'active'
AND u.subscription_plan = 'free';

SELECT 
    'Migration completed successfully!' as message,
    COUNT(*) as total_users,
    SUM(CASE WHEN current_school_id IS NOT NULL THEN 1 ELSE 0 END) as users_with_location,
    SUM(CASE WHEN approval_status = 'approved' THEN 1 ELSE 0 END) as approved_users
FROM users;
