-- Verify what data exists for Fredelika (user 609)

-- Check if profiles table exists
SHOW TABLES LIKE 'profiles';

-- Check user_phase_assignments (should have the new data)
SELECT 
    'user_phase_assignments' as source,
    upa.user_id,
    upa.phase,
    upa.grade_level,
    s.name as subject
FROM user_phase_assignments upa
LEFT JOIN subjects s ON upa.subject_id = s.id
WHERE upa.user_id = 609
ORDER BY upa.phase, upa.grade_level;

-- Check user_grades table (old data)
SELECT 
    'user_grades' as source,
    user_id,
    grade_level
FROM user_grades
WHERE user_id = 609
ORDER BY grade_level;

-- Check user_subjects table (old data)
SELECT 
    'user_subjects' as source,
    us.user_id,
    s.name as subject
FROM user_subjects us
LEFT JOIN subjects s ON us.subject_id = s.id
WHERE us.user_id = 609;

-- Check transfer_requests for actual phase data
SELECT 
    user_id,
    grades,
    subjects,
    phase,
    calculated_phases
FROM transfer_requests
WHERE user_id = 609;
