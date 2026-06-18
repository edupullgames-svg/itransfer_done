-- ==============================================================
-- STEP 3: Verify Fredelika's Profile is Fixed
-- ==============================================================

-- Check Fredelika's teaching profile
SELECT 
    u.id,
    u.full_name,
    u.email,
    u.subscription_type,
    GROUP_CONCAT(DISTINCT ug.grade_level ORDER BY ug.grade_level) as teaches_grades,
    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name) as teaches_subjects
FROM users u
LEFT JOIN user_grades ug ON u.id = ug.user_id
LEFT JOIN user_subjects us ON u.id = us.user_id
LEFT JOIN subjects s ON us.subject_id = s.id
WHERE u.id = 609
GROUP BY u.id;

-- Check her matches count
SELECT 
    COUNT(DISTINCT ms.match_user_id) as total_matches,
    AVG(ms.score) as avg_score,
    MAX(ms.score) as max_score
FROM match_scores ms
WHERE ms.user_id = 609
  AND ms.score >= CASE 
    WHEN (SELECT subscription_type FROM users WHERE id = 609) = 'premium' THEN 75
    WHEN (SELECT subscription_type FROM users WHERE id = 609) = 'standard' THEN 70
    ELSE 60
  END;

-- Show sample of her top matches
SELECT 
    u.full_name,
    u.current_region,
    u.current_circuit,
    ms.score,
    GROUP_CONCAT(DISTINCT s.name) as their_subjects,
    GROUP_CONCAT(DISTINCT ug.grade_level) as their_grades
FROM match_scores ms
INNER JOIN users u ON ms.match_user_id = u.id
LEFT JOIN user_subjects us ON u.id = us.user_id
LEFT JOIN subjects s ON us.subject_id = s.id
LEFT JOIN user_grades ug ON u.id = ug.user_id
WHERE ms.user_id = 609
  AND ms.score >= 75
GROUP BY u.id, u.full_name, u.current_region, u.current_circuit, ms.score
ORDER BY ms.score DESC
LIMIT 10;
