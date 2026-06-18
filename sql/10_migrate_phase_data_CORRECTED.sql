-- CORRECTED: Migrate phase data from profiles.teaching_phases JSON
-- This extracts the proper phase → grade → subject relationships

-- Clear any existing data first
TRUNCATE TABLE user_phase_assignments;

-- Migrate from profiles.teaching_phases JSON
INSERT INTO user_phase_assignments (user_id, phase, grade_level, subject_id)
SELECT DISTINCT
    p.user_id,
    phase_name,
    CAST(grade AS UNSIGNED) as grade_level,
    s.id as subject_id
FROM profiles p
-- Extract phase names from JSON keys
CROSS JOIN JSON_TABLE(
    p.teaching_phases,
    '$.*' COLUMNS(
        phase_name VARCHAR(50) PATH '$'
    )
) phases
-- Extract grades within each phase
CROSS JOIN JSON_TABLE(
    JSON_EXTRACT(p.teaching_phases, CONCAT('$."', phases.phase_name, '".grades')),
    '$[*]' COLUMNS(
        grade VARCHAR(10) PATH '$'
    )
) phase_grades  
-- Extract subjects within each phase
CROSS JOIN JSON_TABLE(
    JSON_EXTRACT(p.teaching_phases, CONCAT('$."', phases.phase_name, '".subjects')),
    '$[*]' COLUMNS(
        subject_name VARCHAR(100) PATH '$'
    )
) phase_subjects
-- Join with subjects table to get subject IDs
JOIN subjects s ON LOWER(TRIM(s.name)) = LOWER(TRIM(phase_subjects.subject_name))
WHERE p.teaching_phases IS NOT NULL 
  AND p.teaching_phases != ''
  AND p.teaching_phases != 'null'
  AND JSON_VALID(p.teaching_phases)
ORDER BY p.user_id, phase_name, grade_level, s.id;

-- Verify the migration for Fredelika (user_id 609)
SELECT 
    'Fredelika Phase Assignments' as verification,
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
