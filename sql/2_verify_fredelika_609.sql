-- ============================================
-- VERIFY FREDELIKA'S DATA (User ID: 609)
-- ============================================

-- Check Fredelika's grades (should show 4,7,8,9)
SELECT 
    'Fredelika Grades' as data_type,
    ug.user_id,
    GROUP_CONCAT(DISTINCT ug.grade_level ORDER BY ug.grade_level) as grades
FROM user_grades ug
WHERE ug.user_id = 609
GROUP BY ug.user_id;

-- Check Fredelika's subjects (should show Mathematics, Accounting)
SELECT 
    'Fredelika Subjects' as data_type,
    us.user_id,
    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name) as subjects
FROM user_subjects us
INNER JOIN subjects s ON us.subject_id = s.id
WHERE us.user_id = 609
GROUP BY us.user_id;

-- Check Fredelika's match count (should be 5-15, not 125)
SELECT 
    'Fredelika Match Count' as data_type,
    COUNT(*) as match_count
FROM match_scores ms
WHERE (ms.user_a_id = 609 OR ms.user_b_id = 609)
AND ms.score >= 75;

-- Show Fredelika's full profile summary
SELECT 
    u.id,
    u.name,
    u.email,
    u.subscription_plan,
    GROUP_CONCAT(DISTINCT ug.grade_level ORDER BY ug.grade_level) as teaches_grades,
    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') as teaches_subjects
FROM users u
LEFT JOIN user_grades ug ON u.id = ug.user_id
LEFT JOIN user_subjects us ON u.id = us.user_id
LEFT JOIN subjects s ON us.subject_id = s.id
WHERE u.id = 609
GROUP BY u.id;
