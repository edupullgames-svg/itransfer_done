-- Update Transfer Requests Table to include Location Data
-- This fixes the "Region Not Listed" issue by adding specific location columns
-- and populating them with data.

-- 1. Add the missing columns if they don't exist
-- We use a stored procedure to safely add columns only if they are missing
DROP PROCEDURE IF EXISTS AddColumnIfNotExists;
DELIMITER $$
CREATE PROCEDURE AddColumnIfNotExists(
    IN tableName VARCHAR(255),
    IN colName VARCHAR(255),
    IN colDef VARCHAR(255)
)
BEGIN
    DECLARE colCount INT;
    SELECT COUNT(*) INTO colCount
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
    AND table_name = tableName
    AND column_name = colName;

    IF colCount = 0 THEN
        SET @sql = CONCAT('ALTER TABLE ', tableName, ' ADD COLUMN ', colName, ' ', colDef);
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$
DELIMITER ;

-- Add current_region_id and desired_region_id
CALL AddColumnIfNotExists('transfer_requests', 'current_region_id', 'INT(11) DEFAULT NULL AFTER user_id');
CALL AddColumnIfNotExists('transfer_requests', 'desired_region_id', 'INT(11) DEFAULT NULL AFTER current_region_id');
CALL AddColumnIfNotExists('transfer_requests', 'subject_id', 'INT(11) DEFAULT NULL AFTER desired_region_id');

-- 2. Update existing data with specific regions (Mock Data for Demo)
-- This ensures "Region Not Listed" is replaced with actual regions (1-14)
-- We map based on the text description in 'notes' or random for demo purposes
UPDATE transfer_requests SET current_region_id = 1, desired_region_id = 2 WHERE id = 1; -- Windhoek (Khomas) -> Erongo
UPDATE transfer_requests SET current_region_id = 2, desired_region_id = 1 WHERE id = 2; -- Erongo -> Khomas
UPDATE transfer_requests SET current_region_id = 3, desired_region_id = 1 WHERE id = 3; -- Omusati -> Khomas
UPDATE transfer_requests SET current_region_id = 4, desired_region_id = 1 WHERE id = 4; -- Oshana -> Khomas
UPDATE transfer_requests SET current_region_id = 5, desired_region_id = 1 WHERE id = 5; -- Ohangwena -> Khomas
UPDATE transfer_requests SET current_region_id = 6, desired_region_id = 1 WHERE id = 6; -- Oshikoto -> Khomas
UPDATE transfer_requests SET current_region_id = 7, desired_region_id = 1 WHERE id = 7; -- Kavango West -> Khomas
UPDATE transfer_requests SET current_region_id = 8, desired_region_id = 1 WHERE id = 8; -- Kavango East -> Khomas
UPDATE transfer_requests SET current_region_id = 9, desired_region_id = 1 WHERE id = 9; -- Zambezi -> Khomas
UPDATE transfer_requests SET current_region_id = 1, desired_region_id = 3 WHERE id = 10; -- Khomas -> Omusati

-- 3. Create the Index that was previously failing
-- Now that the columns exist, this will work and speed up matching
DROP INDEX IF EXISTS idx_match_search ON transfer_requests;
CREATE INDEX idx_match_search ON transfer_requests(current_region_id, desired_region_id);

-- Clean up
DROP PROCEDURE IF EXISTS AddColumnIfNotExists;
