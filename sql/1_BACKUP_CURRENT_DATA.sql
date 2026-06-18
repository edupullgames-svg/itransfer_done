-- BACKUP: Create backup tables before making changes
-- Run this FIRST to protect your data

CREATE TABLE user_grades_backup_20260101 AS SELECT * FROM user_grades;
CREATE TABLE user_subjects_backup_20260101 AS SELECT * FROM user_subjects;

-- Verify backups were created
SELECT 'user_grades backup created' as status, COUNT(*) as row_count FROM user_grades_backup_20260101;
SELECT 'user_subjects backup created' as status, COUNT(*) as row_count FROM user_subjects_backup_20260101;
