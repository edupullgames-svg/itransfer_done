-- Verify Fredelika's Profile After Fix
-- Run this after the migration to confirm data is correct

-- 1. Check Fredelika's basic info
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

-- 2. Check her detailed grades and subjects
SELECT 
    'Grades' as data_type,
    ug.grade_level as value
FROM user_grades ug
WHERE ug.user_id = 609
ORDER BY ug.grade_level

UNION ALL

SELECT 
    'Subjects' as data_type,
    s.name as value
FROM user_subjects us
JOIN subjects s ON us.subject_id = s.id
WHERE us.user_id = 609
ORDER BY s.name;

-- 3. Check her match count (Premium users: score >= 75)
SELECT 
    COUNT(DISTINCT CASE 
        WHEN ms.user_a_id = 609 THEN ms.user_b_id 
        WHEN ms.user_b_id = 609 THEN ms.user_a_id 
    END) as match_count
FROM match_scores ms
WHERE (ms.user_a_id = 609 OR ms.user_b_id = 609)
AND ms.total_score >= 75;

-- 4. Show top 5 matches for Fredelika
SELECT 
    CASE 
        WHEN ms.user_a_id = 609 THEN ms.user_b_id 
        ELSE ms.user_a_id 
    END as matched_user_id,
    u.name as matched_user_name,
    ms.total_score,
    ms.match_quality,
    GROUP_CONCAT(DISTINCT ug.grade_level ORDER BY ug.grade_level) as their_grades,
    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') as their_subjects
FROM match_scores ms
JOIN users u ON (CASE 
    WHEN ms.user_a_id = 609 THEN ms.user_b_id 
    ELSE ms.user_a_id 
END) = u.id
LEFT JOIN user_grades ug ON u.id = ug.user_id
LEFT JOIN user_subjects us ON u.id = us.user_id
LEFT JOIN subjects s ON us.subject_id = s.id
WHERE (ms.user_a_id = 609 OR ms.user_b_id = 609)
AND ms.total_score >= 75
GROUP BY matched_user_id, u.name, ms.total_score, ms.match_quality
ORDER BY ms.total_score DESC
LIMIT 5;
