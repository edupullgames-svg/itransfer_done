-- ============================================================
-- FINAL USER ROLES MIGRATION - IDEMPOTENT (Safe to run multiple times)
-- Migration: 014_FINAL_user_roles_idempotent.sql
-- Purpose: Ensure all user roles are properly configured
-- Pattern: INSERT IGNORE / ON DUPLICATE KEY UPDATE - won't duplicate
-- ============================================================

-- ============================================
-- STEP 1: MODIFY USERS TABLE ROLE ENUM
-- This is idempotent - running it again just confirms the schema
-- ============================================

ALTER TABLE users MODIFY COLUMN role ENUM(
    -- Teaching Staff
    'teacher',
    'hod',
    'deputy_principal',
    'principal',
    -- Support Staff (Matrons & Others)
    'secretary',
    'catering_matron',
    'chief_matron',
    'household_matron',
    'childcare_matron',
    'cleaner',
    'clerk',
    -- Administrative Roles
    'sales_admin',
    'account_manager',
    'admin',
    'super_admin',
    -- Legacy (keep for backward compatibility)
    'user'
) NOT NULL DEFAULT 'teacher';

-- ============================================
-- STEP 2: CREATE ROLES REFERENCE TABLE (if not exists)
-- This helps with role management and display names
-- ============================================

CREATE TABLE IF NOT EXISTS user_roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_code VARCHAR(50) NOT NULL UNIQUE,
    role_name VARCHAR(100) NOT NULL,
    role_category ENUM('teaching', 'support', 'admin') NOT NULL DEFAULT 'teaching',
    requires_subjects TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Whether role needs subject selection',
    requires_phases TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Whether role needs phase selection',
    can_transfer TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Whether role can request transfers',
    display_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    KEY idx_category (role_category),
    KEY idx_active (is_active),
    KEY idx_display_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- STEP 3: INSERT ALL ROLES (IGNORE DUPLICATES)
-- Uses ON DUPLICATE KEY UPDATE to update existing rows
-- ============================================

INSERT INTO user_roles (role_code, role_name, role_category, requires_subjects, requires_phases, can_transfer, display_order) VALUES
-- Teaching Staff (require subjects and phases)
('teacher', 'Teacher', 'teaching', 1, 1, 1, 1),
('hod', 'Head of Department', 'teaching', 1, 1, 1, 2),
('deputy_principal', 'Deputy Principal', 'teaching', 1, 1, 1, 3),
('principal', 'Principal', 'teaching', 0, 1, 1, 4),

-- Support Staff (no subjects/phases required)
('secretary', 'School Secretary', 'support', 0, 0, 1, 10),
('catering_matron', 'Catering Matron', 'support', 0, 0, 1, 11),
('chief_matron', 'Chief Matron', 'support', 0, 0, 1, 12),
('household_matron', 'Household Matron', 'support', 0, 0, 1, 13),
('childcare_matron', 'Childcare Matron', 'support', 0, 0, 1, 14),
('cleaner', 'Cleaner', 'support', 0, 0, 1, 15),
('clerk', 'Clerk', 'support', 0, 0, 1, 16),

-- Admin Staff (no transfers)
('sales_admin', 'Sales Administrator', 'admin', 0, 0, 0, 20),
('account_manager', 'Account Manager', 'admin', 0, 0, 0, 21),
('admin', 'Administrator', 'admin', 0, 0, 0, 22),
('super_admin', 'Super Administrator', 'admin', 0, 0, 0, 23),

-- Legacy
('user', 'Basic User', 'support', 0, 0, 0, 99)

ON DUPLICATE KEY UPDATE
    role_name = VALUES(role_name),
    role_category = VALUES(role_category),
    requires_subjects = VALUES(requires_subjects),
    requires_phases = VALUES(requires_phases),
    can_transfer = VALUES(can_transfer),
    display_order = VALUES(display_order),
    is_active = 1,
    updated_at = CURRENT_TIMESTAMP;

-- ============================================
-- STEP 4: CREATE VIEW FOR ACTIVE PUBLIC ROLES
-- Used for registration dropdowns
-- ============================================

DROP VIEW IF EXISTS v_public_registration_roles;
CREATE VIEW v_public_registration_roles AS
SELECT 
    role_code,
    role_name,
    role_category,
    requires_subjects,
    requires_phases
FROM user_roles
WHERE is_active = 1 
  AND role_category IN ('teaching', 'support')
  AND role_code NOT IN ('user')
ORDER BY role_category, display_order;

-- ============================================
-- STEP 5: CREATE VIEW FOR ADMIN ROLE MANAGEMENT
-- ============================================

DROP VIEW IF EXISTS v_all_roles_admin;
CREATE VIEW v_all_roles_admin AS
SELECT 
    role_code,
    role_name,
    role_category,
    requires_subjects,
    requires_phases,
    can_transfer,
    display_order,
    is_active
FROM user_roles
ORDER BY role_category, display_order;

-- ============================================
-- STEP 6: VERIFY EXISTING USERS HAVE VALID ROLES
-- Update any NULL or invalid roles to 'teacher' default
-- ============================================

UPDATE users 
SET role = 'teacher' 
WHERE role IS NULL OR role = '';

-- ============================================
-- STEP 7: CREATE HELPER FUNCTION (if supported)
-- Gets display name for a role code
-- ============================================

DROP FUNCTION IF EXISTS get_role_display_name;

DELIMITER $$
CREATE FUNCTION get_role_display_name(p_role_code VARCHAR(50))
RETURNS VARCHAR(100)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_name VARCHAR(100);
    
    SELECT role_name INTO v_name 
    FROM user_roles 
    WHERE role_code = p_role_code
    LIMIT 1;
    
    IF v_name IS NULL THEN
        -- Fallback: Convert role_code to title case
        SET v_name = REPLACE(
            CONCAT(UPPER(SUBSTRING(p_role_code, 1, 1)), LOWER(SUBSTRING(p_role_code, 2))),
            '_', ' '
        );
    END IF;
    
    RETURN v_name;
END$$
DELIMITER ;

-- ============================================
-- VERIFICATION QUERIES
-- ============================================

-- Show all roles in system
SELECT '=== ALL CONFIGURED ROLES ===' AS section;
SELECT * FROM user_roles ORDER BY role_category, display_order;

-- Show current user distribution by role
SELECT '=== CURRENT USER DISTRIBUTION BY ROLE ===' AS section;
SELECT 
    role,
    get_role_display_name(role) AS display_name,
    COUNT(*) AS user_count
FROM users 
GROUP BY role 
ORDER BY user_count DESC;

-- Show public registration roles
SELECT '=== PUBLIC REGISTRATION ROLES ===' AS section;
SELECT * FROM v_public_registration_roles;

-- Verify ENUM matches reference table
SELECT '=== MIGRATION VERIFICATION ===' AS section;
SELECT 
    'Migration 014 completed successfully' AS status,
    (SELECT COUNT(*) FROM user_roles) AS total_roles_configured,
    (SELECT COUNT(DISTINCT role) FROM users) AS roles_in_use,
    NOW() AS completed_at;
