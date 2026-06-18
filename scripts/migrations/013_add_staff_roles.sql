-- Migration: 013_add_staff_roles.sql
-- Purpose: Add new staff roles (Catering Matron, Chief Matron, Household Matron, Childcare Matron, Cleaner)
-- These roles follow the secretary pattern - they skip subject selection during onboarding

-- First, let's check and update the role ENUM to include new staff roles
-- We need to modify the users table to accept the new roles

-- Backup current roles (for verification)
SELECT COLUMN_TYPE 
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'users' 
  AND COLUMN_NAME = 'role';

-- Modify the role column to include new staff roles
-- Note: This preserves existing data while adding new allowed values
ALTER TABLE users MODIFY COLUMN role ENUM(
    'teacher',
    'hod',
    'principal',
    'deputy_principal',
    'secretary',
    'catering_matron',
    'chief_matron',
    'household_matron',
    'childcare_matron',
    'cleaner',
    'clerk',
    'sales_admin',
    'admin',
    'account_manager',
    'super_admin',
    'user'
) DEFAULT 'teacher';

-- Verify the migration
SELECT 'Migration 013 completed - Staff roles added successfully' AS status;

-- Show current role distribution
SELECT role, COUNT(*) as count 
FROM users 
GROUP BY role 
ORDER BY count DESC;
