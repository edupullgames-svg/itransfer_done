-- Simple verification query - Run this first to see current state
SELECT 
    id,
    name,
    email,
    profile_picture,
    profile_picture_url,
    avatar_url,
    gender,
    CASE 
        WHEN profile_picture IS NOT NULL AND profile_picture != '' THEN 'Has profile_picture'
        WHEN profile_picture_url IS NOT NULL AND profile_picture_url != '' THEN 'Has profile_picture_url'
        WHEN avatar_url IS NOT NULL AND avatar_url != '' THEN 'Has avatar_url'
        ELSE 'No photo'
    END as current_status
FROM users 
LIMIT 20;
