-- STEP 1: Check what's in the new phase assignments table for Fredelika
SELECT * FROM user_phase_assignments WHERE user_id = 609;

-- STEP 2: Check user_grades table structure and data
DESCRIBE user_grades;
SELECT * FROM user_grades WHERE user_id = 609;

-- STEP 3: Check user_subjects table structure and data  
DESCRIBE user_subjects;
SELECT * FROM user_subjects WHERE user_id = 609;

-- STEP 4: Check subjects table structure
DESCRIBE subjects;

-- STEP 5: Check what subjects Fredelika has (corrected join)
SELECT us.user_id, us.subject_id, s.* 
FROM user_subjects us 
JOIN subjects s ON us.subject_id = s.id 
WHERE us.user_id = 609;

-- STEP 6: Check transfer_requests table structure
DESCRIBE transfer_requests;

-- STEP 7: Check if there's a profiles table
SHOW TABLES LIKE 'profiles';

-- STEP 8: Check users table for any phase columns
DESCRIBE users;
