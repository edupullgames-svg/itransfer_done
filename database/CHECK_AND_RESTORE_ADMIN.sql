-- ============================================================
-- CHECK ADMIN STATUS AND RESTORE SUPER ADMIN PRIVILEGES
-- Run this to see your current role and restore super_admin
-- ============================================================

-- STEP 1: Check current admin user status
SELECT 
    id,
    name,
    email,
    role,
    status,
    is_verified,
    created_at
FROM users 
WHERE email = 'admin@itransfernamibia.com';

-- STEP 2: Check what role values are currently allowed
SELECT 
    COLUMN_TYPE 
FROM information_schema.COLUMNS 
WHERE 
    TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'users' 
    AND COLUMN_NAME = 'role';

-- STEP 3: Update role ENUM to include super_admin if missing
ALTER TABLE `users` 
MODIFY COLUMN `role` ENUM(
    'teacher',
    'hod',
    'principal',
    'secretary',
    'sales_admin',
    'admin',
    'super_admin',
    'account_manager'
) NOT NULL DEFAULT 'teacher';

-- STEP 4: Restore your super admin privileges
UPDATE users 
SET 
    role = 'super_admin',
    status = 'active',
    is_verified = 1,
    approval_status = 'approved',
    onboarding_completed = 1
WHERE email = 'admin@itransfernamibia.com';

-- STEP 5: Verify the update worked
SELECT 
    id,
    name,
    email,
    role,
    status,
    is_verified,
    'SUCCESSFULLY RESTORED!' as message
FROM users 
WHERE email = 'admin@itransfernamibia.com';

-- ============================================================
-- IMPORTANT NOTE:
-- The password 'freedom21' hash is:
-- $2y$10$[your_hash_here]
-- 
-- If you need to reset the password to 'freedom21', run:
-- UPDATE users 
-- SET password = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
-- WHERE email = 'admin@itransfernamibia.com';
-- 
-- (Note: That hash is for 'password' - you'll need to generate
-- a proper bcrypt hash for 'freedom21' from PHP)
-- ============================================================
