-- STEP 1: Check what's in user_phase_assignments now
SELECT 
    user_id,
    phase,
    grade_level,
    subject_id,
    COUNT(*) as records
FROM user_phase_assignments
WHERE user_id = 609
GROUP BY user_id, phase, grade_level, subject_id;

-- STEP 2: Check what columns transfer_requests actually has
SHOW COLUMNS FROM transfer_requests;

-- STEP 3: Check if profiles table exists
SHOW TABLES LIKE 'profiles';

-- STEP 4: Check user_grades for Fredelika
SELECT ug.user_id, ug.grade_level
FROM user_grades ug
WHERE ug.user_id = 609
ORDER BY ug.grade_level;

-- STEP 5: Check user_subjects for Fredelika
SELECT us.user_id, s.subject_name
FROM user_subjects us
JOIN subjects s ON us.subject_id = s.id
WHERE us.user_id = 609
ORDER BY s.subject_name;

-- STEP 6: Check users table for any JSON phase data
SHOW COLUMNS FROM users LIKE '%phase%';

-- STEP 7: Get Fredelika's full user record to see what data exists
SELECT * FROM users WHERE id = 609;
