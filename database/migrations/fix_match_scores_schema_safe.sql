-- ============================================================================
-- SAFE DATABASE SCHEMA FIX FOR MATCH_SCORES TABLE
-- ============================================================================
-- This migration safely adds missing columns using a stored procedure
-- It checks if columns exist before adding them
-- Run this to fix the "Unknown column 'ms.is_mutual_match'" error
-- ============================================================================

DELIMITER $$

DROP PROCEDURE IF EXISTS AddColumnIfNotExists$$

CREATE PROCEDURE AddColumnIfNotExists(
    IN tableName VARCHAR(255),
    IN columnName VARCHAR(255),
    IN columnDefinition TEXT
)
BEGIN
    DECLARE columnExists INT DEFAULT 0;
    
    SELECT COUNT(*) INTO columnExists
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = tableName
        AND COLUMN_NAME = columnName;
    
    IF columnExists = 0 THEN
        SET @sql = CONCAT('ALTER TABLE `', tableName, '` ADD COLUMN `', columnName, '` ', columnDefinition);
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
        SELECT CONCAT('✓ Added column: ', columnName) as status;
    ELSE
        SELECT CONCAT('⊗ Column already exists: ', columnName) as status;
    END IF;
END$$

DROP PROCEDURE IF EXISTS AddIndexIfNotExists$$

CREATE PROCEDURE AddIndexIfNotExists(
    IN tableName VARCHAR(255),
    IN indexName VARCHAR(255),
    IN indexDefinition TEXT
)
BEGIN
    DECLARE indexExists INT DEFAULT 0;
    
    SELECT COUNT(*) INTO indexExists
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = tableName
        AND INDEX_NAME = indexName;
    
    IF indexExists = 0 THEN
        SET @sql = CONCAT('CREATE INDEX `', indexName, '` ON `', tableName, '` ', indexDefinition);
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
        SELECT CONCAT('✓ Added index: ', indexName) as status;
    ELSE
        SELECT CONCAT('⊗ Index already exists: ', indexName) as status;
    END IF;
END$$

DELIMITER ;

-- Now safely add columns
CALL AddColumnIfNotExists(
    'match_scores',
    'is_mutual_match',
    'TINYINT(1) DEFAULT 0 COMMENT "Indicates if both users match each other"'
);

CALL AddColumnIfNotExists(
    'match_scores',
    'match_status',
    'ENUM("potential", "connected", "archived") DEFAULT "potential" COMMENT "Current status of the match"'
);

CALL AddColumnIfNotExists(
    'match_scores',
    'notified_at',
    'TIMESTAMP NULL DEFAULT NULL COMMENT "When teachers were notified about this match"'
);

CALL AddColumnIfNotExists(
    'match_scores',
    'last_calculated',
    'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT "When match score was last calculated"'
);

-- Copy existing is_mutual data to is_mutual_match (safe update)
UPDATE `match_scores` 
SET `is_mutual_match` = `is_mutual` 
WHERE `is_mutual` IS NOT NULL 
AND `is_mutual_match` = 0;

-- Add indexes safely
CALL AddIndexIfNotExists('match_scores', 'idx_is_mutual_match', '(`is_mutual_match`)');
CALL AddIndexIfNotExists('match_scores', 'idx_match_status', '(`match_status`)');
CALL AddIndexIfNotExists('match_scores', 'idx_notified_at', '(`notified_at`)');
CALL AddIndexIfNotExists('match_scores', 'idx_last_calculated', '(`last_calculated`)');
CALL AddIndexIfNotExists('match_scores', 'idx_status_score', '(`match_status`, `total_score` DESC)');
CALL AddIndexIfNotExists('match_scores', 'idx_mutual_score', '(`is_mutual_match`, `total_score` DESC)');
CALL AddIndexIfNotExists('match_scores', 'idx_users_lookup', '(`user_a_id`, `user_b_id`)');

-- Clean up procedures
DROP PROCEDURE IF EXISTS AddColumnIfNotExists;
DROP PROCEDURE IF EXISTS AddIndexIfNotExists;

-- Verify the changes
SELECT 
    '✓ Schema migration completed successfully' as message,
    COUNT(*) as total_matches,
    SUM(CASE WHEN is_mutual_match = 1 THEN 1 ELSE 0 END) as mutual_matches,
    SUM(CASE WHEN match_status = 'potential' THEN 1 ELSE 0 END) as potential_matches
FROM match_scores;
