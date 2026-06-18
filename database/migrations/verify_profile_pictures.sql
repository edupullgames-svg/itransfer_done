-- Verify current profile picture status in the database
-- This shows which users have photos and which will use gender-based defaults

SELECT 
    id,
    name,
    email,
    profile_picture,
    profile_picture_url,
    avatar_url,
    gender,
    CASE 
        WHEN profile_picture IS NOT NULL AND profile_picture != '' THEN 'Has custom photo (profile_picture)'
        WHEN avatar_url IS NOT NULL AND avatar_url != '' THEN 'Has custom photo (avatar_url)'
        WHEN profile_picture_url IS NOT NULL AND profile_picture_url != '' THEN 'Has custom photo (profile_picture_url)'
        WHEN gender = 'Male' THEN 'Will use male.webp'
        WHEN gender = 'Female' THEN 'Will use female.webp'
        ELSE 'Will use default male.webp'
    END as avatar_status
FROM users 
ORDER BY id DESC
LIMIT 20;
