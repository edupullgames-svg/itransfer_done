-- Complete schema for admin user detail page functionality
-- This ensures all necessary tables and columns exist
-- MySQL-compatible version using stored procedures for conditional column addition

DELIMITER $$

-- Procedure to safely add admin_notes column
DROP PROCEDURE IF EXISTS add_admin_notes_column$$
CREATE PROCEDURE add_admin_notes_column()
BEGIN
    IF NOT EXISTS (
        SELECT * FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'users' 
        AND COLUMN_NAME = 'admin_notes'
    ) THEN
        ALTER TABLE users ADD COLUMN admin_notes TEXT COMMENT 'Internal admin notes about the user';
    END IF;
END$$

-- Procedure to safely add is_flagged column
DROP PROCEDURE IF EXISTS add_is_flagged_column$$
CREATE PROCEDURE add_is_flagged_column()
BEGIN
    IF NOT EXISTS (
        SELECT * FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'users' 
        AND COLUMN_NAME = 'is_flagged'
    ) THEN
        ALTER TABLE users ADD COLUMN is_flagged TINYINT(1) DEFAULT 0 COMMENT 'Whether user is flagged for review';
    END IF;
END$$

-- Procedure to safely add flag_reason column
DROP PROCEDURE IF EXISTS add_flag_reason_column$$
CREATE PROCEDURE add_flag_reason_column()
BEGIN
    IF NOT EXISTS (
        SELECT * FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'users' 
        AND COLUMN_NAME = 'flag_reason'
    ) THEN
        ALTER TABLE users ADD COLUMN flag_reason VARCHAR(500) COMMENT 'Reason for flagging the user';
    END IF;
END$$

-- Procedure to safely add last_admin_action column
DROP PROCEDURE IF EXISTS add_last_admin_action_column$$
CREATE PROCEDURE add_last_admin_action_column()
BEGIN
    IF NOT EXISTS (
        SELECT * FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'users' 
        AND COLUMN_NAME = 'last_admin_action'
    ) THEN
        ALTER TABLE users ADD COLUMN last_admin_action DATETIME COMMENT 'Last time an admin action was performed on this user';
    END IF;
END$$

-- Procedure to safely add current_circuit_id column to transfer_requests
DROP PROCEDURE IF EXISTS add_current_circuit_id_column$$
CREATE PROCEDURE add_current_circuit_id_column()
BEGIN
    IF EXISTS (SELECT * FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'transfer_requests') THEN
        IF NOT EXISTS (
            SELECT * FROM information_schema.COLUMNS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'transfer_requests' 
            AND COLUMN_NAME = 'current_circuit_id'
        ) THEN
            ALTER TABLE transfer_requests ADD COLUMN current_circuit_id INT COMMENT 'Current circuit of the user';
        END IF;
    END IF;
END$$

-- Procedure to safely add current_school_id column to transfer_requests
DROP PROCEDURE IF EXISTS add_current_school_id_column$$
CREATE PROCEDURE add_current_school_id_column()
BEGIN
    IF EXISTS (SELECT * FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'transfer_requests') THEN
        IF NOT EXISTS (
            SELECT * FROM information_schema.COLUMNS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'transfer_requests' 
            AND COLUMN_NAME = 'current_school_id'
        ) THEN
            ALTER TABLE transfer_requests ADD COLUMN current_school_id INT COMMENT 'Current school of the user';
        END IF;
    END IF;
END$$

DELIMITER ;

-- Execute all procedures
CALL add_admin_notes_column();
CALL add_is_flagged_column();
CALL add_flag_reason_column();
CALL add_last_admin_action_column();
CALL add_current_circuit_id_column();
CALL add_current_school_id_column();

-- Drop the procedures after use
DROP PROCEDURE IF EXISTS add_admin_notes_column;
DROP PROCEDURE IF EXISTS add_is_flagged_column;
DROP PROCEDURE IF EXISTS add_flag_reason_column;
DROP PROCEDURE IF EXISTS add_last_admin_action_column;
DROP PROCEDURE IF EXISTS add_current_circuit_id_column;
DROP PROCEDURE IF EXISTS add_current_school_id_column;

-- Made admin_id nullable in all tables to support ON DELETE SET NULL
-- Create whatsapp_log table for tracking WhatsApp messages
CREATE TABLE IF NOT EXISTS whatsapp_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    admin_id INT NULL COMMENT 'Admin who sent the message (nullable for deleted admins)',
    template_id VARCHAR(100) COMMENT 'Template identifier used',
    message TEXT COMMENT 'Actual message sent',
    sent_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_admin_id (admin_id),
    INDEX idx_sent_at (sent_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create admin_todos table for task management
CREATE TABLE IF NOT EXISTS admin_todos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL COMMENT 'User this todo relates to',
    admin_id INT NULL COMMENT 'Admin who created the todo (nullable for deleted admins)',
    title VARCHAR(255) NOT NULL,
    description TEXT,
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    status ENUM('pending', 'in_progress', 'completed', 'cancelled') DEFAULT 'pending',
    due_date DATETIME,
    completed_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_admin_id (admin_id),
    INDEX idx_status (status),
    INDEX idx_due_date (due_date),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create admin_reminders table for reminder system
CREATE TABLE IF NOT EXISTS admin_reminders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL COMMENT 'User this reminder relates to',
    admin_id INT NULL COMMENT 'Admin who created the reminder (nullable for deleted admins)',
    title VARCHAR(255) NOT NULL,
    message TEXT,
    reminder_type ENUM('email', 'whatsapp', 'system') DEFAULT 'system',
    remind_at DATETIME NOT NULL,
    is_sent TINYINT(1) DEFAULT 0,
    sent_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_admin_id (admin_id),
    INDEX idx_remind_at (remind_at),
    INDEX idx_is_sent (is_sent),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ensure admin_activity_log table exists for audit trail
CREATE TABLE IF NOT EXISTS admin_activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    target_user_id INT COMMENT 'User the action was performed on',
    action_type VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50) COMMENT 'Type of entity affected (user, transfer, etc)',
    entity_id INT COMMENT 'ID of the affected entity',
    description TEXT,
    metadata JSON COMMENT 'Additional action metadata',
    ip_address VARCHAR(45),
    user_agent VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_id (admin_id),
    INDEX idx_target_user_id (target_user_id),
    INDEX idx_action_type (action_type),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (target_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add indexes for better performance using procedures
DELIMITER $$

DROP PROCEDURE IF EXISTS add_indexes$$
CREATE PROCEDURE add_indexes()
BEGIN
    -- Check and create index on admin_notes
    IF NOT EXISTS (
        SELECT * FROM information_schema.STATISTICS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'users' 
        AND INDEX_NAME = 'idx_users_admin_notes'
    ) THEN
        CREATE INDEX idx_users_admin_notes ON users(admin_notes(100));
    END IF;
    
    -- Check and create index on is_flagged
    IF NOT EXISTS (
        SELECT * FROM information_schema.STATISTICS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'users' 
        AND INDEX_NAME = 'idx_users_is_flagged'
    ) THEN
        CREATE INDEX idx_users_is_flagged ON users(is_flagged);
    END IF;
    
    -- Check and create index on last_admin_action
    IF NOT EXISTS (
        SELECT * FROM information_schema.STATISTICS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'users' 
        AND INDEX_NAME = 'idx_users_last_admin_action'
    ) THEN
        CREATE INDEX idx_users_last_admin_action ON users(last_admin_action);
    END IF;
END$$

DELIMITER ;

CALL add_indexes();
DROP PROCEDURE IF EXISTS add_indexes;
