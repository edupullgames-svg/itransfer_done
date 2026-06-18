-- Gender-Based Avatar System - Data Cleanup Script
-- This script cleans up existing gender and photo data
-- Safe to run multiple times - only updates invalid data

-- Clean up invalid 'null' string values in photo columns
UPDATE users 
SET profile_picture = NULL 
WHERE profile_picture IN ('null', 'NULL', 'undefined', '');

UPDATE users 
SET profile_picture_url = NULL 
WHERE profile_picture_url IN ('null', 'NULL', 'undefined', '');

UPDATE users 
SET avatar_url = NULL 
WHERE avatar_url IN ('null', 'NULL', 'undefined', '');

-- Set default gender for any users with NULL or empty gender
UPDATE users 
SET gender = 'Male' 
WHERE gender IS NULL OR gender = '';

-- Show gender distribution
SELECT 
    'Gender Distribution' as report_type,
    gender,
    COUNT(*) as user_count
FROM users
GROUP BY gender;

-- Show profile picture status
SELECT 
    'Profile Picture Status' as report_type,
    CASE 
        WHEN profile_picture IS NOT NULL THEN 'Has Custom Photo'
        WHEN profile_picture_url IS NOT NULL THEN 'Has Photo URL'
        WHEN avatar_url IS NOT NULL THEN 'Has Avatar URL'
        ELSE 'Using Default Gender-Based Avatar'
    END as status,
    COUNT(*) as user_count
FROM users
GROUP BY status;
