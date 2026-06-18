-- ========================================
-- VERIFY FREDELIKA'S CORRECTED DATA
-- User ID: 609
-- ========================================

-- 1. Check Fredelika's profile
SELECT 
    u.id,
    u.name,
    u.email,
    u.subscription_plan,
    GROUP_CONCAT(DISTINCT ug.grade_level ORDER BY ug.grade_level) as teaches_grades,
    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name) as teaches_subjects
FROM users u
LEFT JOIN user_grades ug ON u.id = ug.user_id
LEFT JOIN user_subjects us ON u.id = us.user_id
LEFT JOIN subjects s ON us.subject_id = s.id
WHERE u.id = 609
GROUP BY u.id;

-- 2. Check her match count (Premium threshold = 75)
SELECT 
    'Fredelika Match Count' as data_type,
    COUNT(*) as match_count
FROM match_scores ms
WHERE (ms.user_a_id = 609 OR ms.user_b_id = 609)
AND ms.total_score >= 75;

-- 3. Show her top 10 matches with details
SELECT 
    CASE 
        WHEN ms.user_a_id = 609 THEN u.name
        ELSE ua.name
    END as matched_user_name,
    ms.total_score,
    ms.phase_score,
    ms.subject_score,
    ms.grade_score,
    ms.match_quality
FROM match_scores ms
LEFT JOIN users u ON ms.user_b_id = u.id
LEFT JOIN users ua ON ms.user_a_id = ua.id
WHERE (ms.user_a_id = 609 OR ms.user_b_id = 609)
AND ms.total_score >= 75
ORDER BY ms.total_score DESC
LIMIT 10;

-- 4. Verify no more "Grade 8 + Oshindonga" garbage
SELECT 
    'Users still with Oshindonga only' as check_type,
    COUNT(DISTINCT us.user_id) as count
FROM user_subjects us
WHERE us.subject_id = 1
AND NOT EXISTS (
    SELECT 1 FROM user_subjects us2 
    WHERE us2.user_id = us.user_id 
    AND us2.subject_id != 1
);
