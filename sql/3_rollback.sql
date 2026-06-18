-- =====================================================
-- ROLLBACK SCRIPT - Only if something goes wrong
-- =====================================================

-- Restore from backup
TRUNCATE TABLE user_grades;
TRUNCATE TABLE user_subjects;

INSERT INTO user_grades SELECT * FROM user_grades_backup_20260101;
INSERT INTO user_subjects SELECT * FROM user_subjects_backup_20260101;

-- Drop backup tables
DROP TABLE IF EXISTS user_grades_backup_20260101;
DROP TABLE IF EXISTS user_subjects_backup_20260101;
