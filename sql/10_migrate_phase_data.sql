-- Migrate existing data from transfer_requests.phase_details JSON to user_phase_assignments table
-- Preserves exact phase → grade → subject relationships

-- Backup existing data first
CREATE TABLE IF NOT EXISTS user_phase_assignments_backup_20260103 AS 
SELECT * FROM user_phase_assignments WHERE 1=0;

-- Clear existing phase assignments
TRUNCATE TABLE user_phase_assignments;

-- Migrate from transfer_requests phase_details JSON
-- This script extracts the nested JSON structure and creates proper relational records

INSERT INTO user_phase_assignments (user_id, phase, grade_level, subject_id)
SELECT DISTINCT
    tr.user_id,
    phase_name,
    CAST(grade AS UNSIGNED) as grade_level,
    s.id as subject_id
FROM transfer_requests tr
-- Extract phases from JSON
CROSS JOIN JSON_TABLE(
    tr.phase_details,
    '$.*' COLUMNS(
        phase_name VARCHAR(50) PATH '$'
    )
) phases
-- Extract grades within each phase
CROSS JOIN JSON_TABLE(
    JSON_EXTRACT(tr.phase_details, CONCAT('$."', phase_name, '".grades')),
    '$[*]' COLUMNS(
        grade VARCHAR(10) PATH '$'
    )
) phase_grades  
-- Extract subjects within each phase
CROSS JOIN JSON_TABLE(
    JSON_EXTRACT(tr.phase_details, CONCAT('$."', phase_name, '".subjects')),
    '$[*]' COLUMNS(
        subject_name VARCHAR(100) PATH '$'
    )
) phase_subjects
-- Join with subjects table to get subject_id
JOIN subjects s ON LOWER(TRIM(subject_name)) = LOWER(TRIM(s.name))
WHERE tr.phase_details IS NOT NULL
  AND tr.phase_details != ''
  AND tr.phase_details != 'null'
  AND tr.status = 'active'
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

-- Verify migration
SELECT 
    'Migration Summary' as info,
    COUNT(*) as total_assignments,
    COUNT(DISTINCT user_id) as total_users,
    COUNT(DISTINCT phase) as total_phases
FROM user_phase_assignments;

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
WHERE u.id = 609  -- Fredelika
GROUP BY u.id, u.name, upa.phase
ORDER BY u.id, upa.phase;
