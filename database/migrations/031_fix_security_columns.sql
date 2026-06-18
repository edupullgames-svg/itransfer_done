-- =====================================================
-- FIX: Upgrade existing security tables with missing columns
-- 
-- Compatible with MySQL 5.7+ (no IF NOT EXISTS on ALTER TABLE)
-- Uses INFORMATION_SCHEMA checks via stored procedures instead.
--
-- Run this BEFORE migration 030 cleanup queries.
-- Safe to run multiple times - checks before adding.
-- =====================================================

DELIMITER //

-- -------------------------------------------------------
-- Helper: Add a column only if it does not already exist
-- -------------------------------------------------------
DROP PROCEDURE IF EXISTS add_column_if_missing//
CREATE PROCEDURE add_column_if_missing(
    IN p_table VARCHAR(64),
    IN p_column VARCHAR(64),
    IN p_definition VARCHAR(255)
)
BEGIN
    SET @col_exists = (
        SELECT COUNT(*) FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = p_table
          AND COLUMN_NAME = p_column
    );
    IF @col_exists = 0 THEN
        SET @ddl = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_column, '` ', p_definition);
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END//

-- -------------------------------------------------------
-- Helper: Add an index only if it does not already exist
-- -------------------------------------------------------
DROP PROCEDURE IF EXISTS add_index_if_missing//
CREATE PROCEDURE add_index_if_missing(
    IN p_table VARCHAR(64),
    IN p_index VARCHAR(64),
    IN p_columns VARCHAR(255)
)
BEGIN
    SET @idx_exists = (
        SELECT COUNT(*) FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = p_table
          AND INDEX_NAME = p_index
    );
    IF @idx_exists = 0 THEN
        SET @ddl = CONCAT('ALTER TABLE `', p_table, '` ADD INDEX `', p_index, '` (', p_columns, ')');
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END//

DELIMITER ;

-- =====================================================
-- 1. RATE_LIMITS - add missing expires_at column
-- Old schema: id, rate_key, ip_address, action, created_at
-- =====================================================
CALL add_column_if_missing('rate_limits', 'expires_at', 'DATETIME DEFAULT NULL AFTER action');
CALL add_index_if_missing('rate_limits', 'idx_expires', 'expires_at');
CALL add_index_if_missing('rate_limits', 'idx_rate_key_expires', 'rate_key, expires_at');

-- =====================================================
-- 2. BLOCKED_IPS - add missing blocked_by and is_permanent
-- Old schema: id, ip_address, reason, expires_at, created_at, updated_at
-- =====================================================
CALL add_column_if_missing('blocked_ips', 'blocked_by', 'INT UNSIGNED DEFAULT NULL AFTER expires_at');
CALL add_column_if_missing('blocked_ips', 'is_permanent', 'TINYINT(1) DEFAULT 0 AFTER blocked_by');
CALL add_index_if_missing('blocked_ips', 'idx_expires_at', 'expires_at');

-- =====================================================
-- 3. SECURITY_EVENTS - create if not exists
-- =====================================================
CREATE TABLE IF NOT EXISTS security_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED DEFAULT NULL,
    event_type VARCHAR(100) NOT NULL,
    details TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    request_uri VARCHAR(500) DEFAULT NULL,
    country_code CHAR(2) DEFAULT NULL,
    severity ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_event_type (event_type),
    INDEX idx_ip (ip_address),
    INDEX idx_user (user_id),
    INDEX idx_created (created_at),
    INDEX idx_severity (severity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- If security_events already existed, add any missing columns
CALL add_column_if_missing('security_events', 'request_uri', 'VARCHAR(500) DEFAULT NULL AFTER user_agent');
CALL add_column_if_missing('security_events', 'country_code', "CHAR(2) DEFAULT NULL AFTER request_uri");
CALL add_column_if_missing('security_events', 'severity', "ENUM('low','medium','high','critical') DEFAULT 'medium' AFTER country_code");

-- =====================================================
-- 4. ACTIVITY_LOGS - create if not exists
-- =====================================================
CREATE TABLE IF NOT EXISTS activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    metadata JSON DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at),
    INDEX idx_ip (ip_address)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 5. Cleanup (now safe because columns exist)
-- =====================================================
DELETE FROM rate_limits WHERE expires_at IS NOT NULL AND expires_at < NOW();
DELETE FROM blocked_ips WHERE expires_at IS NOT NULL AND expires_at < NOW() AND is_permanent = 0;

-- =====================================================
-- 6. Seed the null-address block
-- =====================================================
INSERT IGNORE INTO blocked_ips (ip_address, reason, is_permanent, created_at)
VALUES ('0.0.0.0', 'Invalid IP - test/null address', 1, NOW());

-- =====================================================
-- 7. User table indexes for phone/email lookups
-- =====================================================
CALL add_index_if_missing('users', 'idx_phone', 'phone');

-- Clean up helper procedures (optional - keep them for future migrations)
-- DROP PROCEDURE IF EXISTS add_column_if_missing;
-- DROP PROCEDURE IF EXISTS add_index_if_missing;

SELECT 'Migration 031: Security column fix completed successfully' AS status;
