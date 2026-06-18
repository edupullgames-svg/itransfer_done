-- Add multi-phase support to the database
-- This migration adds columns and logic to properly handle teachers who teach across multiple phases

-- Step 1: Add teaching_phases column to store array of phases
ALTER TABLE `transfer_requests` 
ADD COLUMN `teaching_phases` TEXT COMMENT 'JSON array of teaching phases: ["Junior Primary", "Upper Primary"]' AFTER `notes`;

-- Step 2: Add calculated primary_phase column
ALTER TABLE `transfer_requests`
ADD COLUMN `primary_phase` VARCHAR(50) COMMENT 'Primary/dominant teaching phase' AFTER `teaching_phases`;

-- Step 3: Add phase distribution column to profiles
ALTER TABLE `profiles`
ADD COLUMN `phase_distribution` TEXT COMMENT 'JSON: {"Junior Primary": 40, "Upper Primary": 60}' AFTER `grades_taught`;

-- Step 4: Update match_scores table to include multi-phase matching
ALTER TABLE `match_scores`
ADD COLUMN `phase_overlap_count` INT DEFAULT 0 COMMENT 'Number of overlapping phases' AFTER `phase_score`,
ADD COLUMN `is_multi_phase_match` TINYINT(1) DEFAULT 0 COMMENT 'Both teachers teach multiple phases' AFTER `phase_overlap_count`;

-- Step 5: Create index for multi-phase queries
CREATE INDEX idx_teaching_phases ON transfer_requests(primary_phase);
CREATE INDEX idx_multi_phase ON match_scores(is_multi_phase_match, phase_overlap_count);

-- Step 6: Create helper function to calculate teaching phases from grades
DELIMITER $$

CREATE FUNCTION calculate_teaching_phases(grades_str VARCHAR(255))
RETURNS JSON
DETERMINISTIC
BEGIN
    DECLARE result JSON;
    DECLARE has_jp BOOLEAN DEFAULT FALSE;
    DECLARE has_up BOOLEAN DEFAULT FALSE;
    DECLARE has_js BOOLEAN DEFAULT FALSE;
    DECLARE has_ss BOOLEAN DEFAULT FALSE;
    
    -- Check for Junior Primary (Grades 0-3)
    IF grades_str REGEXP '([0-3]|Grade [0-3]|Pre-school)' THEN
        SET has_jp = TRUE;
    END IF;
    
    -- Check for Upper Primary (Grades 4-7)
    IF grades_str REGEXP '([4-7]|Grade [4-7])' THEN
        SET has_up = TRUE;
    END IF;
    
    -- Check for Junior Secondary (Grades 8-10)
    IF grades_str REGEXP '([8-9]|10|Grade [8-9]|Grade 10)' THEN
        SET has_js = TRUE;
    END IF;
    
    -- Check for Senior Secondary (Grades 11-12)
    IF grades_str REGEXP '(11|12|Grade 11|Grade 12)' THEN
        SET has_ss = TRUE;
    END IF;
    
    -- Build JSON array
    SET result = JSON_ARRAY();
    IF has_jp THEN SET result = JSON_ARRAY_APPEND(result, '$', 'Junior Primary'); END IF;
    IF has_up THEN SET result = JSON_ARRAY_APPEND(result, '$', 'Upper Primary'); END IF;
    IF has_js THEN SET result = JSON_ARRAY_APPEND(result, '$', 'Junior Secondary'); END IF;
    IF has_ss THEN SET result = JSON_ARRAY_APPEND(result, '$', 'Senior Secondary'); END IF;
    
    RETURN result;
END$$

DELIMITER ;

-- Step 7: Populate teaching_phases for existing data
UPDATE transfer_requests tr
INNER JOIN profiles p ON tr.user_id = p.user_id
SET tr.teaching_phases = calculate_teaching_phases(p.grades_taught),
    tr.primary_phase = CASE 
        WHEN p.grades_taught REGEXP '(11|12)' THEN 'Senior Secondary'
        WHEN p.grades_taught REGEXP '([8-9]|10)' THEN 'Junior Secondary'
        WHEN p.grades_taught REGEXP '([4-7])' THEN 'Upper Primary'
        ELSE 'Junior Primary'
    END
WHERE p.grades_taught IS NOT NULL;

-- Commit changes
COMMIT;
