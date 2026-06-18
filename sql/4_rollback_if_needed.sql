-- ROLLBACK: Restore from backup if something goes wrong
-- Only run this if you need to undo the changes

DELETE FROM user_grades;
DELETE FROM user_subjects;

INSERT INTO user_grades SELECT * FROM user_grades_backup_20260101;
INSERT INTO user_subjects SELECT * FROM user_subjects_backup_20260101;

SELECT 'Rollback complete' as status;
SELECT COUNT(*) as grades_restored FROM user_grades;
SELECT COUNT(*) as subjects_restored FROM user_subjects;
