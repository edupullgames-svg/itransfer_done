-- Verify the migration worked - Run this last
SELECT 
    id,
    name,
    email,
    profile_picture,
    gender,
    CASE 
        WHEN profile_picture IS NOT NULL AND profile_picture != '' THEN 'Custom photo'
        WHEN gender = 'male' THEN 'Will use male.webp'
        WHEN gender = 'female' THEN 'Will use female.webp'
        ELSE 'Default male.webp'
    END as avatar_status
FROM users 
LIMIT 20;
