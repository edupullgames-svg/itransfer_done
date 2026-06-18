-- Verify avatar data integrity
-- Run this to check what's in your database

-- Check users table structure
SHOW COLUMNS FROM users LIKE '%picture%';
SHOW COLUMNS FROM users LIKE 'gender';

-- Check actual data for profile pictures and gender
SELECT 
    id,
    name,
    gender,
    profile_picture,
    profile_picture_url,
    avatar_url,
    CASE 
        WHEN profile_picture IS NOT NULL AND profile_picture != '' THEN 'Has profile_picture'
        WHEN profile_picture_url IS NOT NULL AND profile_picture_url != '' THEN 'Has profile_picture_url (OLD)'
        WHEN avatar_url IS NOT NULL AND avatar_url != '' THEN 'Has avatar_url (OLD)'
        WHEN gender = 'female' THEN 'Will use female.webp'
        WHEN gender = 'male' THEN 'Will use male.webp'
        ELSE 'Will use default (male.webp)'
    END as avatar_status
FROM users
LIMIT 20;

-- Count gender distribution
SELECT 
    gender,
    COUNT(*) as count
FROM users
GROUP BY gender;

-- Find users with mismatched avatar columns
SELECT 
    id,
    name,
    gender,
    CASE WHEN profile_picture IS NOT NULL THEN '✓ profile_picture' ELSE '✗' END as has_profile_picture,
    CASE WHEN profile_picture_url IS NOT NULL THEN '✓ profile_picture_url' ELSE '✗' END as has_profile_picture_url,
    CASE WHEN avatar_url IS NOT NULL THEN '✓ avatar_url' ELSE '✗' END as has_avatar_url
FROM users
WHERE profile_picture_url IS NOT NULL OR avatar_url IS NOT NULL
LIMIT 10;
