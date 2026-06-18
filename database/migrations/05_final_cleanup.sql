-- Final cleanup: Ensure all avatar data is in the correct column
-- This consolidates all profile picture data into profile_picture column

-- Fix gender case sensitivity (Female -> female, Male -> male)
UPDATE users 
SET gender = LOWER(TRIM(gender))
WHERE gender IS NOT NULL;

-- Ensure all old profile picture data is moved to profile_picture column
UPDATE users 
SET profile_picture = COALESCE(
    NULLIF(profile_picture, ''),
    NULLIF(profile_picture_url, ''),
    NULLIF(avatar_url, '')
)
WHERE profile_picture IS NULL OR profile_picture = ''
  AND (profile_picture_url IS NOT NULL OR avatar_url IS NOT NULL);

-- Verify the fix
SELECT 
    'Total users' as metric,
    COUNT(*) as value
FROM users
UNION ALL
SELECT 
    'Users with custom avatars',
    COUNT(*)
FROM users
WHERE profile_picture IS NOT NULL AND profile_picture != ''
UNION ALL
SELECT 
    'Female users',
    COUNT(*)
FROM users
WHERE gender = 'female'
UNION ALL
SELECT 
    'Male users',
    COUNT(*)
FROM users
WHERE gender = 'male'
UNION ALL
SELECT 
    'Users with NULL gender',
    COUNT(*)
FROM users
WHERE gender IS NULL OR gender = '';
