-- Consolidate all profile picture columns into the main profile_picture column
-- This migration moves data from profile_picture_url and avatar_url into profile_picture

-- Step 1: Move data from profile_picture_url to profile_picture (if profile_picture is empty)
UPDATE users 
SET profile_picture = profile_picture_url
WHERE (profile_picture IS NULL OR profile_picture = '')
  AND profile_picture_url IS NOT NULL 
  AND profile_picture_url != '';

-- Step 2: Move data from avatar_url to profile_picture (if still empty)
UPDATE users 
SET profile_picture = avatar_url
WHERE (profile_picture IS NULL OR profile_picture = '')
  AND avatar_url IS NOT NULL 
  AND avatar_url != '';

-- Step 3: Verify the consolidation
SELECT 
    COUNT(*) as total_users,
    SUM(CASE WHEN profile_picture IS NOT NULL AND profile_picture != '' THEN 1 ELSE 0 END) as users_with_photos,
    SUM(CASE WHEN (profile_picture IS NULL OR profile_picture = '') AND gender = 'Male' THEN 1 ELSE 0 END) as males_using_default,
    SUM(CASE WHEN (profile_picture IS NULL OR profile_picture = '') AND gender = 'Female' THEN 1 ELSE 0 END) as females_using_default
FROM users;
