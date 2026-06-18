-- ============================================
-- CHECK ADMIN USERS
-- Run these queries to verify admin access
-- ============================================

-- Query 1: Show ALL users with their roles
SELECT 
    id,
    name,
    email,
    role,
    status,
    approval_status,
    created_at,
    last_login
FROM users
ORDER BY 
    FIELD(role, 'admin', 'principal', 'hod', 'teacher'),
    created_at DESC;

-- Query 2: Show ONLY admin users
SELECT 
    id,
    name,
    email,
    role,
    status,
    approval_status,
    is_verified,
    created_at
FROM users
WHERE role = 'admin'
ORDER BY created_at DESC;

-- Query 3: Count users by role
SELECT 
    role,
    COUNT(*) as user_count,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
    SUM(CASE WHEN status = 'banned' THEN 1 ELSE 0 END) as banned_count
FROM users
GROUP BY role
ORDER BY FIELD(role, 'admin', 'principal', 'hod', 'teacher');

-- ============================================
-- FIX YOUR ADMIN ACCESS (if needed)
-- ============================================

-- Option A: Make a specific user an admin by email
-- REPLACE 'your-email@example.com' with your actual email
UPDATE users 
SET 
    role = 'admin',
    status = 'active',
    approval_status = 'approved',
    is_verified = 1
WHERE email = 'your-email@example.com';

-- Option B: Make a specific user an admin by ID
-- REPLACE 1 with your actual user ID
UPDATE users 
SET 
    role = 'admin',
    status = 'active',
    approval_status = 'approved',
    is_verified = 1
WHERE id = 1;

-- Option C: Show user details to identify which account to make admin
SELECT 
    id,
    name,
    email,
    role,
    status,
    created_at
FROM users
WHERE email LIKE '%your-partial-email%'  -- Replace with part of your email
ORDER BY created_at DESC;

-- ============================================
-- VERIFY THE FIX
-- ============================================

-- After running the UPDATE, check your admin status:
SELECT 
    id,
    name,
    email,
    role,
    status,
    approval_status,
    is_verified,
    'STATUS: ' || CASE 
        WHEN role = 'admin' AND status = 'active' THEN '✓ ADMIN ACCESS GRANTED'
        WHEN role = 'admin' AND status != 'active' THEN '⚠ ADMIN BUT NOT ACTIVE'
        ELSE '✗ NOT AN ADMIN'
    END as access_status
FROM users
WHERE email = 'your-email@example.com';  -- Replace with your email

-- ============================================
-- SECURITY CHECK
-- ============================================

-- Show who has admin access
SELECT 
    id,
    name,
    email,
    phone,
    status,
    created_at,
    last_login
FROM users
WHERE role = 'admin'
ORDER BY created_at;

-- ============================================
-- MY CODE DID NOT TOUCH USER ROLES
-- ============================================
-- The adverts system overhaul I did was completely separate:
-- - Created new tables: adverts, advert_pricing, advert_transactions, etc.
-- - Created PricingService, EmailService classes
-- - Created advert APIs under /api/admin/adverts/
-- - Enhanced /admin/adverts/index.php interface
-- 
-- I DID NOT:
-- - Modify the users table structure
-- - Change any user roles
-- - Touch user authentication or permissions
-- 
-- If your admin role was changed, it happened outside my work scope.
-- ============================================
