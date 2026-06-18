-- =====================================================
-- ADD CORE SUBJECTS TO ALL JUNIOR PRIMARY TEACHERS
-- =====================================================
-- This script adds English + 8 core subjects to all 31 Junior Primary teachers
-- It preserves existing subjects and second language choices

-- STEP 1: Find subject IDs for core subjects
-- Run this first to verify subject IDs exist:
SELECT id, name FROM subjects 
WHERE LOWER(name) IN (
    'english', 
    'mathematics', 
    'environmental studies', 
    'life skills', 
    'religious and moral education', 
    'physical education', 
    'arts',
    'art',
    'ict'
)
ORDER BY name;

-- STEP 2: Add English to all Junior Primary teachers (if not already added)
INSERT IGNORE INTO user_subjects (user_id, subject_id, created_at)
SELECT DISTINCT 
    ug.user_id,
    (SELECT id FROM subjects WHERE LOWER(name) = 'english' LIMIT 1) as subject_id,
    NOW()
FROM user_grades ug
WHERE ug.grade_level IN (1, 2, 3)
AND ug.user_id NOT IN (
    SELECT us.user_id 
    FROM user_subjects us 
    INNER JOIN subjects s ON us.subject_id = s.id 
    WHERE LOWER(s.name) = 'english'
);

-- STEP 3: Add Mathematics to all Junior Primary teachers
INSERT IGNORE INTO user_subjects (user_id, subject_id, created_at)
SELECT DISTINCT 
    ug.user_id,
    (SELECT id FROM subjects WHERE LOWER(name) = 'mathematics' LIMIT 1) as subject_id,
    NOW()
FROM user_grades ug
WHERE ug.grade_level IN (1, 2, 3)
AND ug.user_id NOT IN (
    SELECT us.user_id 
    FROM user_subjects us 
    INNER JOIN subjects s ON us.subject_id = s.id 
    WHERE LOWER(s.name) = 'mathematics'
);

-- STEP 4: Add Environmental Studies
INSERT IGNORE INTO user_subjects (user_id, subject_id, created_at)
SELECT DISTINCT 
    ug.user_id,
    (SELECT id FROM subjects WHERE LOWER(name) = 'environmental studies' LIMIT 1) as subject_id,
    NOW()
FROM user_grades ug
WHERE ug.grade_level IN (1, 2, 3)
AND ug.user_id NOT IN (
    SELECT us.user_id 
    FROM user_subjects us 
    INNER JOIN subjects s ON us.subject_id = s.id 
    WHERE LOWER(s.name) = 'environmental studies'
);

-- STEP 5: Add Life Skills
INSERT IGNORE INTO user_subjects (user_id, subject_id, created_at)
SELECT DISTINCT 
    ug.user_id,
    (SELECT id FROM subjects WHERE LOWER(name) = 'life skills' LIMIT 1) as subject_id,
    NOW()
FROM user_grades ug
WHERE ug.grade_level IN (1, 2, 3)
AND ug.user_id NOT IN (
    SELECT us.user_id 
    FROM user_subjects us 
    INNER JOIN subjects s ON us.subject_id = s.id 
    WHERE LOWER(s.name) = 'life skills'
);

-- STEP 6: Add Religious and Moral Education
INSERT IGNORE INTO user_subjects (user_id, subject_id, created_at)
SELECT DISTINCT 
    ug.user_id,
    (SELECT id FROM subjects WHERE LOWER(name) = 'religious and moral education' LIMIT 1) as subject_id,
    NOW()
FROM user_grades ug
WHERE ug.grade_level IN (1, 2, 3)
AND ug.user_id NOT IN (
    SELECT us.user_id 
    FROM user_subjects us 
    INNER JOIN subjects s ON us.subject_id = s.id 
    WHERE LOWER(s.name) = 'religious and moral education'
);

-- STEP 7: Add Physical Education
INSERT IGNORE INTO user_subjects (user_id, subject_id, created_at)
SELECT DISTINCT 
    ug.user_id,
    (SELECT id FROM subjects WHERE LOWER(name) = 'physical education' LIMIT 1) as subject_id,
    NOW()
FROM user_grades ug
WHERE ug.grade_level IN (1, 2, 3)
AND ug.user_id NOT IN (
    SELECT us.user_id 
    FROM user_subjects us 
    INNER JOIN subjects s ON us.subject_id = s.id 
    WHERE LOWER(s.name) = 'physical education'
);

-- STEP 8: Add Arts (check both 'arts' and 'art')
INSERT IGNORE INTO user_subjects (user_id, subject_id, created_at)
SELECT DISTINCT 
    ug.user_id,
    COALESCE(
        (SELECT id FROM subjects WHERE LOWER(name) = 'arts' LIMIT 1),
        (SELECT id FROM subjects WHERE LOWER(name) = 'art' LIMIT 1)
    ) as subject_id,
    NOW()
FROM user_grades ug
WHERE ug.grade_level IN (1, 2, 3)
AND ug.user_id NOT IN (
    SELECT us.user_id 
    FROM user_subjects us 
    INNER JOIN subjects s ON us.subject_id = s.id 
    WHERE LOWER(s.name) IN ('arts', 'art')
);

-- STEP 9: Add ICT
INSERT IGNORE INTO user_subjects (user_id, subject_id, created_at)
SELECT DISTINCT 
    ug.user_id,
    (SELECT id FROM subjects WHERE LOWER(name) = 'ict' LIMIT 1) as subject_id,
    NOW()
FROM user_grades ug
WHERE ug.grade_level IN (1, 2, 3)
AND ug.user_id NOT IN (
    SELECT us.user_id 
    FROM user_subjects us 
    INNER JOIN subjects s ON us.subject_id = s.id 
    WHERE LOWER(s.name) = 'ict'
);

-- STEP 10: Add Oshindonga to 4 teachers who have NO language subject
-- (They can change it later via profile edit)
INSERT IGNORE INTO user_subjects (user_id, subject_id, created_at)
SELECT DISTINCT 
    ug.user_id,
    (SELECT id FROM subjects WHERE LOWER(name) = 'oshindonga' LIMIT 1) as subject_id,
    NOW()
FROM user_grades ug
WHERE ug.grade_level IN (1, 2, 3)
AND ug.user_id NOT IN (
    SELECT DISTINCT us.user_id 
    FROM user_subjects us 
    INNER JOIN subjects s ON us.subject_id = s.id 
    WHERE LOWER(s.name) IN (
        'oshindonga', 'oshikwanyama', 'afrikaans', 'oshiwambo', 
        'silozi', 'rukwangali', 'rumanyo', 'thimbukushu', 
        'otjiherero', 'damara/nama', 'san', 'portuguese', 'german'
    )
);

-- SUCCESS MESSAGE
SELECT 'Core subjects added successfully to all Junior Primary teachers!' as status;
