-- ============================================
-- ROLLBACK SCRIPT (Run only if something went wrong)
-- ============================================

-- Restore from backups
DELETE FROM user_grades;
INSERT INTO user_grades SELECT * FROM user_grades_backup;

DELETE FROM user_subjects;
INSERT INTO user_subjects SELECT * FROM user_subjects_backup;

-- Drop backup tables
DROP TABLE IF EXISTS user_grades_backup;
DROP TABLE IF EXISTS user_subjects_backup;

SELECT 'Rollback Complete' as status;
