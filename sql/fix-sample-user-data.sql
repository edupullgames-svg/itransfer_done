-- Sample SQL to fix user data (customize based on your needs)
-- This is an EXAMPLE - you need to adjust based on actual user data

-- Example: Fix Fredelika (User ID 609) to teach Junior Primary AND Upper Primary
DELETE FROM user_grades WHERE user_id = 609;
INSERT INTO user_grades (user_id, grade_level) VALUES 
(609, 1), (609, 2), (609, 3),  -- Junior Primary
(609, 4), (609, 5), (609, 6), (609, 7);  -- Upper Primary

DELETE FROM user_subjects WHERE user_id = 609;
INSERT INTO user_subjects (user_id, subject_id) VALUES
(609, (SELECT id FROM subjects WHERE name = 'Mathematics' LIMIT 1)),
(609, (SELECT id FROM subjects WHERE name = 'English' LIMIT 1)),
(609, (SELECT id FROM subjects WHERE name = 'Science' LIMIT 1));

-- After fixing data, recalculate matches:
-- Run: php scripts/calculate-matches.php
