-- Check profiles table structure
DESCRIBE profiles;

-- Check if Fredelika has profile data
SELECT * FROM profiles WHERE user_id = 609;

-- If teaching_phases column exists, show it
SELECT user_id, teaching_phases FROM profiles WHERE user_id = 609;
