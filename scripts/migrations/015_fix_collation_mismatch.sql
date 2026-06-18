-- ============================================
-- MIGRATION 015: FIX COLLATION MISMATCH
-- Fixes: #1267 - Illegal mix of collations
-- ============================================
-- This error occurs when comparing strings with different collations
-- (utf8mb4_unicode_ci vs utf8mb4_0900_ai_ci)
-- ============================================

-- STEP 1: Drop the problematic function
DROP FUNCTION IF EXISTS get_role_display_name;

-- STEP 2: Recreate with explicit COLLATE clause
DELIMITER $$
CREATE FUNCTION get_role_display_name(p_role_code VARCHAR(50) CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci)
RETURNS VARCHAR(100) CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_name VARCHAR(100) CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci;
    
    SELECT role_name COLLATE utf8mb4_unicode_ci INTO v_name 
    FROM user_roles 
    WHERE role_code COLLATE utf8mb4_unicode_ci = p_role_code COLLATE utf8mb4_unicode_ci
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

-- STEP 3: Also fix the user_roles table collation if needed
ALTER TABLE user_roles CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- STEP 4: Fix the users table role column collation
ALTER TABLE users MODIFY COLUMN role VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'teacher';

-- STEP 5: Verify the fix works
SELECT 
    role,
    get_role_display_name(role) AS display_name,
    COUNT(*) AS user_count
FROM users 
GROUP BY role 
ORDER BY user_count DESC;

-- Migration complete
SELECT 'Migration 015 - Collation Fix completed successfully' AS status, NOW() AS completed_at;
