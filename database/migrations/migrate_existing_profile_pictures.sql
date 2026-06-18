-- This script migrates any existing profile picture data
-- Run this ONLY if you have profile_picture_url column with data

-- First, check if you have any data in profile_picture_url column
-- If this query returns rows, then run the UPDATE below
-- SELECT id, username, profile_picture_url FROM users WHERE profile_picture_url IS NOT NULL AND profile_picture_url != '';

-- Migrate data from profile_picture_url to profile_picture (if column exists)
UPDATE users 
SET profile_picture = profile_picture_url 
WHERE (profile_picture IS NULL OR profile_picture = '') 
  AND profile_picture_url IS NOT NULL 
  AND profile_picture_url != '';

-- Verify migration
SELECT 
    id, 
    username, 
    profile_picture,
    gender,
    CASE 
        WHEN profile_picture IS NOT NULL AND profile_picture != '' THEN 'Has custom photo'
        WHEN gender = 'male' THEN 'Will use male.webp'
        WHEN gender = 'female' THEN 'Will use female.webp'
        ELSE 'Will use default male.webp'
    END as avatar_status
FROM users 
LIMIT 10;
