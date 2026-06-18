-- =====================================================
-- VERIFICATION SCRIPT - Check if fix worked
-- =====================================================

-- Check 1: Verify we have diverse grade levels (not all 8)
SELECT 
    grade_level,
    COUNT(*) as user_count
FROM user_grades
GROUP BY grade_level
ORDER BY grade_level;

-- Check 2: Verify we have diverse subjects (not all Oshindonga)
SELECT 
    s.name as subject_name,
    COUNT(*) as user_count
FROM user_subjects us
JOIN subjects s ON us.subject_id = s.id
GROUP BY s.name
ORDER BY COUNT(*) DESC
LIMIT 20;

-- Check 3: Fredelika's complete profile
SELECT 
    'Fredelika Uutsi (609)' as user_info,
    GROUP_CONCAT(DISTINCT g.grade_level ORDER BY g.grade_level) as grades,
    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') as subjects
FROM users u
LEFT JOIN user_grades g ON u.id = g.user_id
LEFT JOIN user_subjects us ON u.id = us.user_id
LEFT JOIN subjects s ON us.subject_id = s.id
WHERE u.id = 609
GROUP BY u.id, u.name;

-- Check 4: Sample of 10 random users to verify variety
SELECT 
    u.id,
    u.name,
    GROUP_CONCAT(DISTINCT g.grade_level ORDER BY g.grade_level) as grades,
    GROUP_CONCAT(DISTINCT s.name SEPARATOR ', ') as subjects
FROM users u
LEFT JOIN user_grades g ON u.id = g.user_id
LEFT JOIN user_subjects us ON u.id = us.user_id
LEFT JOIN subjects s ON us.subject_id = s.id
WHERE u.role = 'teacher'
GROUP BY u.id, u.name
ORDER BY RAND()
LIMIT 10;
