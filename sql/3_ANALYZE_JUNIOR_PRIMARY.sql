-- ANALYSIS: Report on Junior Primary teachers and their language choices
-- Run this AFTER extraction to see the results

-- Find all Junior Primary teachers (grades 1, 2, or 3)
SELECT 
    'Junior Primary Teachers' as category,
    COUNT(DISTINCT ug.user_id) as total_teachers
FROM user_grades ug
WHERE ug.grade_level IN (1, 2, 3);

-- Junior Primary teachers with Oshindonga
SELECT 
    'Has Oshindonga' as language_status,
    COUNT(DISTINCT us.user_id) as teacher_count
FROM user_subjects us
INNER JOIN subjects s ON us.subject_id = s.id
INNER JOIN user_grades ug ON us.user_id = ug.user_id
WHERE ug.grade_level IN (1, 2, 3)
AND LOWER(s.name) = 'oshindonga';

-- Junior Primary teachers with Oshikwanyama
SELECT 
    'Has Oshikwanyama' as language_status,
    COUNT(DISTINCT us.user_id) as teacher_count
FROM user_subjects us
INNER JOIN subjects s ON us.subject_id = s.id
INNER JOIN user_grades ug ON us.user_id = ug.user_id
WHERE ug.grade_level IN (1, 2, 3)
AND LOWER(s.name) = 'oshikwanyama';

-- Junior Primary teachers with Afrikaans
SELECT 
    'Has Afrikaans' as language_status,
    COUNT(DISTINCT us.user_id) as teacher_count
FROM user_subjects us
INNER JOIN subjects s ON us.subject_id = s.id
INNER JOIN user_grades ug ON us.user_id = ug.user_id
WHERE ug.grade_level IN (1, 2, 3)
AND LOWER(s.name) = 'afrikaans';

-- Junior Primary teachers with NO language subject
SELECT 
    'NO Language Subject' as language_status,
    COUNT(DISTINCT ug.user_id) as teacher_count
FROM user_grades ug
WHERE ug.grade_level IN (1, 2, 3)
AND ug.user_id NOT IN (
    SELECT DISTINCT us.user_id
    FROM user_subjects us
    INNER JOIN subjects s ON us.subject_id = s.id
    WHERE LOWER(s.name) IN ('oshindonga', 'oshikwanyama', 'afrikaans', 'oshiwambo', 'english', 'silozi', 'rukwangali', 'rumanyo', 'thimbukushu', 'otjiherero', 'damara/nama', 'san', 'portuguese', 'german')
);

-- Detailed breakdown by user
SELECT 
    u.id,
    u.name,
    u.email,
    u.position,
    GROUP_CONCAT(DISTINCT ug.grade_level ORDER BY ug.grade_level) as grades,
    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') as subjects
FROM users u
INNER JOIN user_grades ug ON u.id = ug.user_id
LEFT JOIN user_subjects us ON u.id = us.user_id
LEFT JOIN subjects s ON us.subject_id = s.id
WHERE ug.grade_level IN (1, 2, 3)
GROUP BY u.id, u.name, u.email, u.position
ORDER BY u.name
LIMIT 50;

-- Verify Fredelika's data specifically
SELECT 
    'Fredelika Uutsi (609)' as user,
    GROUP_CONCAT(DISTINCT ug.grade_level ORDER BY ug.grade_level) as grades,
    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') as subjects
FROM user_grades ug
LEFT JOIN user_subjects us ON ug.user_id = us.user_id
LEFT JOIN subjects s ON us.subject_id = s.id
WHERE ug.user_id = 609;
