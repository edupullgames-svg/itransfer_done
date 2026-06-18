-- Consolidate all profile photos into profile_picture column
-- Run this after reviewing the verification results

UPDATE users 
SET profile_picture = COALESCE(
    NULLIF(profile_picture, ''),
    NULLIF(profile_picture_url, ''),
    NULLIF(avatar_url, '')
)
WHERE profile_picture IS NULL OR profile_picture = '';
