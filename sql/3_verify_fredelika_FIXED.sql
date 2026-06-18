-- Verify Fredelika's profile (User ID: 609)
-- This shows what she actually teaches after the fix

SELECT 
    u.id,
    u.name,  -- Changed from full_name to name
    u.email,
    u.subscription_plan,  -- Changed from subscription_type to subscription_plan
    GROUP_CONCAT(DISTINCT ug.grade_level ORDER BY ug.grade_level) as teaches_grades,
    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name) as teaches_subjects
FROM users u
LEFT JOIN user_grades ug ON u.id = ug.user_id
LEFT JOIN user_subjects us ON u.id = us.user_id
LEFT JOIN subjects s ON us.subject_id = s.id
WHERE u.id = 609
GROUP BY u.id;

-- Expected Result for Fredelika:
-- teaches_grades: 4,7,8,9
-- teaches_subjects: Accounting,Mathematics

-- Show her matches count
SELECT COUNT(*) as match_count
FROM match_scores
WHERE user_id = 609
AND score >= 75;  -- Premium plan threshold

-- Show sample of her matches with details
SELECT 
    ms.match_user_id,
    u.name as match_name,
    ms.score,
    GROUP_CONCAT(DISTINCT ug.grade_level) as their_grades,
    GROUP_CONCAT(DISTINCT s.name) as their_subjects
FROM match_scores ms
JOIN users u ON ms.match_user_id = u.id
LEFT JOIN user_grades ug ON u.id = ug.user_id
LEFT JOIN user_subjects us ON u.id = us.user_id
LEFT JOIN subjects s ON us.subject_id = s.id
WHERE ms.user_id = 609
AND ms.score >= 75
GROUP BY ms.match_user_id, u.name, ms.score
ORDER BY ms.score DESC
LIMIT 10;
