-- STEP 1: Clear all existing phase assignments for Fredelika
DELETE FROM user_phase_assignments WHERE user_id = 609;

-- STEP 2: Insert CORRECT phase assignments based on her teaching_phases JSON
-- Upper Primary: Mathematics ONLY in grades 4, 7
INSERT INTO user_phase_assignments (user_id, phase, grade_level, subject_id)
VALUES 
(609, 'Upper Primary', 4, 13),  -- Mathematics (id=13) in Grade 4
(609, 'Upper Primary', 7, 13);  -- Mathematics (id=13) in Grade 7

-- STEP 3: Junior Secondary: Accounting ONLY in grades 8, 9
INSERT INTO user_phase_assignments (user_id, phase, grade_level, subject_id)
VALUES 
(609, 'Junior Secondary', 8, 24),  -- Accounting (id=24) in Grade 8
(609, 'Junior Secondary', 9, 24);  -- Accounting (id=24) in Grade 9

-- VERIFICATION: Check Fredelika's corrected data
SELECT 
    upa.phase,
    GROUP_CONCAT(DISTINCT upa.grade_level ORDER BY upa.grade_level) as grades,
    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name) as subjects
FROM user_phase_assignments upa
JOIN subjects s ON upa.subject_id = s.id
WHERE upa.user_id = 609
GROUP BY upa.phase
ORDER BY 
    CASE upa.phase
        WHEN 'Junior Primary' THEN 1
        WHEN 'Upper Primary' THEN 2
        WHEN 'Junior Secondary' THEN 3
        WHEN 'Senior Secondary' THEN 4
    END;
