-- Populate user_phase_assignments from profiles.teaching_phases JSON
-- This extracts the phase-grade-subject relationships for all users

-- First, let's manually fix Fredelika (user_id = 609) as a test case
-- Her teaching_phases JSON shows:
-- Upper Primary: grades 4,7 -> Mathematics only
-- Junior Secondary: grades 8,9 -> Accounting only

-- Delete any existing assignments for Fredelika
DELETE FROM user_phase_assignments WHERE user_id = 609;

-- Insert Fredelika's correct phase assignments
-- Upper Primary - Mathematics - Grade 4
INSERT INTO user_phase_assignments (user_id, phase, grade_level, subject_id)
VALUES (609, 'Upper Primary', 4, 13);

-- Upper Primary - Mathematics - Grade 7
INSERT INTO user_phase_assignments (user_id, phase, grade_level, subject_id)
VALUES (609, 'Upper Primary', 7, 13);

-- Junior Secondary - Accounting - Grade 8
INSERT INTO user_phase_assignments (user_id, phase, grade_level, subject_id)
VALUES (609, 'Junior Secondary', 8, 24);

-- Junior Secondary - Accounting - Grade 9
INSERT INTO user_phase_assignments (user_id, phase, grade_level, subject_id)
VALUES (609, 'Junior Secondary', 9, 24);

-- Verify Fredelika's data
SELECT 
    upa.user_id,
    u.name,
    upa.phase,
    upa.grade_level,
    s.name as subject_name
FROM user_phase_assignments upa
JOIN users u ON upa.user_id = u.id
JOIN subjects s ON upa.subject_id = s.id
WHERE upa.user_id = 609
ORDER BY upa.phase, upa.grade_level, s.name;

-- Now let's populate for ALL users who have teaching_phases JSON data
-- This uses MySQL JSON functions (requires MySQL 5.7+)

-- For users with Junior Primary (Grades 1-3)
INSERT INTO user_phase_assignments (user_id, phase, grade_level, subject_id)
SELECT DISTINCT
    p.user_id,
    'Junior Primary' as phase,
    ug.grade_level,
    us.subject_id
FROM profiles p
JOIN user_grades ug ON p.user_id = ug.user_id
JOIN user_subjects us ON p.user_id = us.user_id
WHERE ug.grade_level IN (1, 2, 3)
AND p.teaching_phases IS NOT NULL
AND p.teaching_phases != ''
AND JSON_CONTAINS_PATH(p.teaching_phases, 'one', '$."Junior Primary"')
ON DUPLICATE KEY UPDATE phase = VALUES(phase);

-- For users with Upper Primary (Grades 4-7)
INSERT INTO user_phase_assignments (user_id, phase, grade_level, subject_id)
SELECT DISTINCT
    p.user_id,
    'Upper Primary' as phase,
    ug.grade_level,
    us.subject_id
FROM profiles p
JOIN user_grades ug ON p.user_id = ug.user_id
JOIN user_subjects us ON p.user_id = us.user_id
WHERE ug.grade_level IN (4, 5, 6, 7)
AND p.teaching_phases IS NOT NULL
AND p.teaching_phases != ''
AND JSON_CONTAINS_PATH(p.teaching_phases, 'one', '$."Upper Primary"')
ON DUPLICATE KEY UPDATE phase = VALUES(phase);

-- For users with Junior Secondary (Grades 8-10)
INSERT INTO user_phase_assignments (user_id, phase, grade_level, subject_id)
SELECT DISTINCT
    p.user_id,
    'Junior Secondary' as phase,
    ug.grade_level,
    us.subject_id
FROM profiles p
JOIN user_grades ug ON p.user_id = ug.user_id
JOIN user_subjects us ON p.user_id = us.user_id
WHERE ug.grade_level IN (8, 9, 10)
AND p.teaching_phases IS NOT NULL
AND p.teaching_phases != ''
AND JSON_CONTAINS_PATH(p.teaching_phases, 'one', '$."Junior Secondary"')
ON DUPLICATE KEY UPDATE phase = VALUES(phase);

-- For users with Senior Secondary (Grades 11-12)
INSERT INTO user_phase_assignments (user_id, phase, grade_level, subject_id)
SELECT DISTINCT
    p.user_id,
    'Senior Secondary' as phase,
    ug.grade_level,
    us.subject_id
FROM profiles p
JOIN user_grades ug ON p.user_id = ug.user_id
JOIN user_subjects us ON p.user_id = us.user_id
WHERE ug.grade_level IN (11, 12)
AND p.teaching_phases IS NOT NULL
AND p.teaching_phases != ''
AND JSON_CONTAINS_PATH(p.teaching_phases, 'one', '$."Senior Secondary"')
ON DUPLICATE KEY UPDATE phase = VALUES(phase);

-- Final verification: Show counts by phase
SELECT 
    phase,
    COUNT(DISTINCT user_id) as user_count,
    COUNT(*) as assignment_count
FROM user_phase_assignments
GROUP BY phase
ORDER BY phase;

-- Show sample data for verification
SELECT 
    u.id,
    u.name,
    upa.phase,
    GROUP_CONCAT(DISTINCT upa.grade_level ORDER BY upa.grade_level) as grades,
    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name) as subjects
FROM user_phase_assignments upa
JOIN users u ON upa.user_id = u.id
JOIN subjects s ON upa.subject_id = s.id
GROUP BY u.id, u.name, upa.phase
LIMIT 20;
