-- =====================================================
-- STEP 6: VERIFY JUNIOR PRIMARY SUBJECTS (FIXED)
-- Purpose: Confirm all 31 Junior Primary teachers have complete subjects
-- Run this after Script 5
-- =====================================================

-- 1. Summary Report
SELECT 
    'SUMMARY REPORT' as report_section,
    COUNT(DISTINCT user_id) as total_jp_teachers,
    SUM(CASE WHEN has_english = 1 THEN 1 ELSE 0 END) as teachers_with_english,
    SUM(CASE WHEN has_math = 1 THEN 1 ELSE 0 END) as teachers_with_math,
    SUM(CASE WHEN has_language = 1 THEN 1 ELSE 0 END) as teachers_with_2nd_language,
    SUM(CASE WHEN subject_count >= 9 THEN 1 ELSE 0 END) as teachers_with_all_subjects
FROM (
    SELECT 
        u.id as user_id,
        COUNT(DISTINCT us.subject_id) as subject_count,
        MAX(CASE WHEN LOWER(s.name) = 'english' THEN 1 ELSE 0 END) as has_english,
        MAX(CASE WHEN LOWER(s.name) = 'mathematics' THEN 1 ELSE 0 END) as has_math,
        MAX(CASE WHEN LOWER(s.name) IN ('oshindonga', 'oshikwanyama', 'afrikaans', 'oshiwambo') THEN 1 ELSE 0 END) as has_language
    FROM users u
    INNER JOIN user_grades ug ON u.id = ug.user_id
    INNER JOIN user_subjects us ON u.id = us.user_id
    INNER JOIN subjects s ON us.subject_id = s.id
    WHERE ug.grade_level IN (1, 2, 3)
    GROUP BY u.id
) as teacher_summary;

-- 2. Detailed Report by Teacher
SELECT 
    u.id,
    u.name,
    u.email,
    GROUP_CONCAT(DISTINCT ug.grade_level ORDER BY ug.grade_level) as grades,
    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') as subjects,
    COUNT(DISTINCT us.subject_id) as subject_count
FROM users u
INNER JOIN user_grades ug ON u.id = ug.user_id
INNER JOIN user_subjects us ON u.id = us.user_id
INNER JOIN subjects s ON us.subject_id = s.id
WHERE ug.grade_level IN (1, 2, 3)
GROUP BY u.id, u.name, u.email
ORDER BY u.name;

-- 3. Language Distribution
SELECT 
    'LANGUAGE DISTRIBUTION' as report_section,
    s.name as second_language,
    COUNT(DISTINCT u.id) as teacher_count
FROM users u
INNER JOIN user_grades ug ON u.id = ug.user_id
INNER JOIN user_subjects us ON u.id = us.user_id
INNER JOIN subjects s ON us.subject_id = s.id
WHERE ug.grade_level IN (1, 2, 3)
AND LOWER(s.name) IN ('oshindonga', 'oshikwanyama', 'afrikaans', 'oshiwambo')
GROUP BY s.name
ORDER BY teacher_count DESC;

-- 4. Teachers Missing Core Subjects (should be 0)
SELECT 
    u.id,
    u.name,
    CASE WHEN english_count = 0 THEN 'Missing English' ELSE 'Has English' END as english_status,
    CASE WHEN math_count = 0 THEN 'Missing Math' ELSE 'Has Math' END as math_status,
    CASE WHEN language_count = 0 THEN 'Missing 2nd Language' ELSE 'Has 2nd Language' END as language_status
FROM users u
INNER JOIN user_grades ug ON u.id = ug.user_id
LEFT JOIN (
    SELECT us.user_id, COUNT(*) as english_count
    FROM user_subjects us
    INNER JOIN subjects s ON us.subject_id = s.id
    WHERE LOWER(s.name) = 'english'
    GROUP BY us.user_id
) eng ON u.id = eng.user_id
LEFT JOIN (
    SELECT us.user_id, COUNT(*) as math_count
    FROM user_subjects us
    INNER JOIN subjects s ON us.subject_id = s.id
    WHERE LOWER(s.name) = 'mathematics'
    GROUP BY us.user_id
) mth ON u.id = mth.user_id
LEFT JOIN (
    SELECT us.user_id, COUNT(*) as language_count
    FROM user_subjects us
    INNER JOIN subjects s ON us.subject_id = s.id
    WHERE LOWER(s.name) IN ('oshindonga', 'oshikwanyama', 'afrikaans', 'oshiwambo')
    GROUP BY us.user_id
) lng ON u.id = lng.user_id
WHERE ug.grade_level IN (1, 2, 3)
AND (COALESCE(english_count, 0) = 0 OR COALESCE(math_count, 0) = 0 OR COALESCE(language_count, 0) = 0)
GROUP BY u.id, u.name, english_count, math_count, language_count;
