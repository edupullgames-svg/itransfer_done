-- =====================================================
-- VERIFY ALL JUNIOR PRIMARY TEACHERS HAVE CORE SUBJECTS
-- =====================================================

-- Show all 31 Junior Primary teachers with complete subject list
SELECT 
    u.id,
    u.name,
    u.email,
    u.position,
    GROUP_CONCAT(DISTINCT ug.grade_level ORDER BY ug.grade_level) as grades,
    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') as subjects,
    -- Count core subjects
    SUM(CASE WHEN LOWER(s.name) = 'english' THEN 1 ELSE 0 END) as has_english,
    SUM(CASE WHEN LOWER(s.name) = 'mathematics' THEN 1 ELSE 0 END) as has_math,
    SUM(CASE WHEN LOWER(s.name) = 'environmental studies' THEN 1 ELSE 0 END) as has_env,
    SUM(CASE WHEN LOWER(s.name) = 'life skills' THEN 1 ELSE 0 END) as has_life,
    SUM(CASE WHEN LOWER(s.name) IN ('arts', 'art') THEN 1 ELSE 0 END) as has_arts,
    SUM(CASE WHEN LOWER(s.name) = 'physical education' THEN 1 ELSE 0 END) as has_pe,
    SUM(CASE WHEN LOWER(s.name) IN ('oshindonga', 'oshikwanyama', 'afrikaans', 'oshiwambo') THEN 1 ELSE 0 END) as has_language
FROM users u
INNER JOIN user_grades ug ON u.id = ug.user_id
LEFT JOIN user_subjects us ON u.id = us.user_id
LEFT JOIN subjects s ON us.subject_id = s.id
WHERE ug.grade_level IN (1, 2, 3)
GROUP BY u.id, u.name, u.email, u.position
ORDER BY u.name;

-- Summary count
SELECT 
    'SUMMARY' as report,
    COUNT(DISTINCT u.id) as total_teachers,
    SUM(CASE WHEN has_english > 0 THEN 1 ELSE 0 END) as have_english,
    SUM(CASE WHEN has_math > 0 THEN 1 ELSE 0 END) as have_math,
    SUM(CASE WHEN has_language > 0 THEN 1 ELSE 0 END) as have_language
FROM (
    SELECT 
        u.id,
        SUM(CASE WHEN LOWER(s.name) = 'english' THEN 1 ELSE 0 END) as has_english,
        SUM(CASE WHEN LOWER(s.name) = 'mathematics' THEN 1 ELSE 0 END) as has_math,
        SUM(CASE WHEN LOWER(s.name) IN ('oshindonga', 'oshikwanyama', 'afrikaans', 'oshiwambo') THEN 1 ELSE 0 END) as has_language
    FROM users u
    INNER JOIN user_grades ug ON u.id = ug.user_id
    LEFT JOIN user_subjects us ON u.id = us.user_id
    LEFT JOIN subjects s ON us.subject_id = s.id
    WHERE ug.grade_level IN (1, 2, 3)
    GROUP BY u.id
) as summary;
