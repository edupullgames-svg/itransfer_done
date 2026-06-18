-- =====================================================
-- SECURITY HARDENING MIGRATION
-- iTransfer Namibia - Registration & Authentication Security
-- 
-- This migration ensures all required security tables exist
-- for: rate limiting, IP blocking, security event logging,
-- and audit trail.
-- =====================================================

-- 1. Rate Limits Table (for registration/login rate limiting)
CREATE TABLE IF NOT EXISTS rate_limits (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rate_key VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    action VARCHAR(100) DEFAULT NULL,
    expires_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_rate_key (rate_key),
    INDEX idx_expires (expires_at),
    INDEX idx_rate_key_expires (rate_key, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Blocked IPs Table (for geo-blocking and abuse prevention)
CREATE TABLE IF NOT EXISTS blocked_ips (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL,
    reason TEXT DEFAULT NULL,
    expires_at DATETIME DEFAULT NULL,
    blocked_by INT UNSIGNED DEFAULT NULL,
    is_permanent TINYINT(1) DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_ip (ip_address),
    INDEX idx_expires_at (expires_at),
    INDEX idx_ip_expires (ip_address, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Security Events Table (for logging suspicious activity)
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
    INDEX idx_severity (severity),
    INDEX idx_type_created (event_type, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Activity Logs Table (ensure it exists for registration logging)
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
    INDEX idx_ip (ip_address),
    INDEX idx_user_action (user_id, action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Audit Logs Table (for admin and security audit trail)
CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT DEFAULT NULL,
    old_values JSON DEFAULT NULL,
    new_values JSON DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Password Resets Table (ensure it exists)
CREATE TABLE IF NOT EXISTS password_resets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_token (token),
    INDEX idx_user (user_id),
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Clean up expired rate limits (run periodically)
-- NOTE: If upgrading from an older schema, run 031_fix_security_columns.sql first
-- to add the expires_at column before running this cleanup.
-- DELETE FROM rate_limits WHERE expires_at IS NOT NULL AND expires_at < NOW();

-- 8. Clean up expired blocked IPs
-- DELETE FROM blocked_ips WHERE expiry IS NOT NULL AND expiry < NOW() AND is_permanent = 0;

-- 9. Seed data moved to 031_fix_security_columns.sql
-- (must run 031 first so is_permanent column exists on upgraded databases)
-- INSERT IGNORE INTO blocked_ips (ip_address, reason, is_permanent, created_at) VALUES
--     ('0.0.0.0', 'Invalid IP - test/null address', 1, NOW());

-- 10. Add phone column index if it does not exist (for duplicate phone checks)
-- Safe to run multiple times due to IF NOT EXISTS
SET @phone_index_exists = (
    SELECT COUNT(*) FROM information_schema.STATISTICS 
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND INDEX_NAME = 'idx_phone'
);

SET @sql = IF(@phone_index_exists = 0, 
    'ALTER TABLE users ADD INDEX idx_phone (phone)', 
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 11. Add email column index if it does not exist
SET @email_index_exists = (
    SELECT COUNT(*) FROM information_schema.STATISTICS 
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND INDEX_NAME = 'idx_email_unique'
);

SET @sql2 = IF(@email_index_exists = 0, 
    'ALTER TABLE users ADD UNIQUE INDEX idx_email_unique (email)', 
    'SELECT 1'
);
PREPARE stmt2 FROM @sql2;
EXECUTE stmt2;
DEALLOCATE PREPARE stmt2;

-- Done: Security hardening migration complete
SELECT 'Security hardening migration completed successfully' AS status;
