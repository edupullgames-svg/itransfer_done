-- ============================================================
-- COMPLETE ADVERTS SYSTEM SETUP
-- Run this FIRST if adverts table doesn't exist
-- This creates all tables, then runs migrations
-- ============================================================

-- ============================================
-- PART 1: BASE TABLES (from feature_corporate_adverts.sql)
-- ============================================

-- 1. Update Users Table: Add 'sales_admin' role and 'pre_approved' status
ALTER TABLE `users` 
MODIFY COLUMN `role` ENUM('teacher','hod','principal','admin','sales_admin','secretary') NOT NULL DEFAULT 'teacher';

ALTER TABLE `users`
MODIFY COLUMN `approval_status` ENUM('pending','pre_approved','approved','rejected') NOT NULL DEFAULT 'pending';

-- 2. Create Adverts Table
CREATE TABLE IF NOT EXISTS `adverts` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) DEFAULT NULL COMMENT 'The advertiser user ID if registered',
    `company_name` VARCHAR(255) DEFAULT NULL,
    `contact_email` VARCHAR(255) DEFAULT NULL,
    `title` VARCHAR(255) NOT NULL,
    `image_url` VARCHAR(255) NOT NULL,
    `target_url` VARCHAR(255) DEFAULT NULL,
    `placement` ENUM('hero', 'sidebar', 'footer', 'popup') NOT NULL DEFAULT 'sidebar',
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `duration_days` INT(11) NOT NULL,
    `status` ENUM('pending_payment', 'active', 'paused', 'expired', 'rejected') NOT NULL DEFAULT 'pending_payment',
    `moderation_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    `is_sponsored` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0=paid, 1=sponsored',
    `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `impressions` INT(11) DEFAULT 0,
    `clicks` INT(11) DEFAULT 0,
    `created_by` INT(11) DEFAULT NULL COMMENT 'Admin who created this',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_status` (`status`),
    KEY `idx_dates` (`start_date`, `end_date`),
    KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Create Invoices Table for Adverts
CREATE TABLE IF NOT EXISTS `invoices` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `advert_id` INT(11) NOT NULL,
    `invoice_number` VARCHAR(50) NOT NULL UNIQUE,
    `amount` DECIMAL(10, 2) NOT NULL,
    `due_date` DATE NOT NULL,
    `status` ENUM('pending', 'paid', 'cancelled', 'overdue') NOT NULL DEFAULT 'pending',
    `payment_proof_url` VARCHAR(255) DEFAULT NULL,
    `payment_date` DATETIME DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `advert_id` (`advert_id`),
    KEY `idx_status` (`status`),
    CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`advert_id`) REFERENCES `adverts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- PART 2: PRICING SYSTEM (from MIGRATION_001)
-- ============================================

CREATE TABLE IF NOT EXISTS advert_pricing (
  id INT AUTO_INCREMENT PRIMARY KEY,
  advert_type ENUM('paid', 'sponsored') NOT NULL DEFAULT 'paid',
  duration_days INT NOT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  label VARCHAR(100) NOT NULL,
  description TEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  display_order INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  UNIQUE KEY unique_active_pricing (advert_type, duration_days, is_active),
  KEY idx_type_active (advert_type, is_active),
  KEY idx_display_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO advert_pricing (advert_type, duration_days, price, label, description, display_order) VALUES
('paid', 7, 1200.00, '1 Week', 'Perfect for short-term promotions', 1),
('paid', 14, 2000.00, '2 Weeks', 'Ideal for event marketing', 2),
('paid', 30, 3500.00, '1 Month', 'Best value for monthly campaigns', 3),
('paid', 90, 9000.00, '3 Months', 'Extended visibility for major campaigns', 4),
('paid', 180, 18000.00, '6 Months', 'Half-year presence for established brands', 5),
('paid', 365, 30000.00, '1 Year', 'Annual partnership with maximum exposure', 6),
('sponsored', 7, 0.00, '1 Week', 'Weekly sponsored feature', 7),
('sponsored', 30, 0.00, '1 Month', 'Monthly partner spotlight', 8),
('sponsored', 90, 0.00, '3 Months', 'Quarterly partnership', 9),
('sponsored', 365, 0.00, '1 Year', 'Annual strategic partnership', 10)
ON DUPLICATE KEY UPDATE 
  price = VALUES(price),
  label = VALUES(label),
  description = VALUES(description),
  display_order = VALUES(display_order);

CREATE TABLE IF NOT EXISTS advert_transactions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  advert_id INT NOT NULL,
  invoice_id INT NULL,
  amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  currency VARCHAR(3) NOT NULL DEFAULT 'NAD',
  status ENUM('pending', 'paid', 'refunded', 'failed', 'cancelled') NOT NULL DEFAULT 'pending',
  payment_method VARCHAR(50) NULL,
  transaction_ref VARCHAR(255) NULL,
  payment_proof_url VARCHAR(500) NULL,
  notes TEXT NULL,
  paid_at TIMESTAMP NULL,
  refunded_at TIMESTAMP NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  FOREIGN KEY (advert_id) REFERENCES adverts(id) ON DELETE CASCADE,
  KEY idx_advert_id (advert_id),
  KEY idx_status (status),
  KEY idx_invoice_id (invoice_id),
  KEY idx_transaction_ref (transaction_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS advert_status_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  advert_id INT NOT NULL,
  old_status VARCHAR(50) NULL,
  new_status VARCHAR(50) NOT NULL,
  old_moderation_status VARCHAR(50) NULL,
  new_moderation_status VARCHAR(50) NULL,
  reason TEXT NULL,
  changed_by INT NULL,
  changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  
  FOREIGN KEY (advert_id) REFERENCES adverts(id) ON DELETE CASCADE,
  KEY idx_advert_id (advert_id),
  KEY idx_changed_at (changed_at),
  KEY idx_changed_by (changed_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS advert_daily_stats (
  id INT AUTO_INCREMENT PRIMARY KEY,
  advert_id INT NOT NULL,
  stat_date DATE NOT NULL,
  impressions INT NOT NULL DEFAULT 0,
  clicks INT NOT NULL DEFAULT 0,
  ctr DECIMAL(5,2) NULL,
  unique_viewers INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  FOREIGN KEY (advert_id) REFERENCES adverts(id) ON DELETE CASCADE,
  UNIQUE KEY unique_daily_stat (advert_id, stat_date),
  KEY idx_stat_date (stat_date),
  KEY idx_advert_date (advert_id, stat_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS advert_notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  advert_id INT NOT NULL,
  notification_type ENUM('expiry_warning', 'expired', 'approved', 'rejected', 'payment_received', 'renewal_reminder') NOT NULL,
  recipient_email VARCHAR(255) NOT NULL,
  subject VARCHAR(255) NOT NULL,
  message TEXT NOT NULL,
  status ENUM('pending', 'sent', 'failed') NOT NULL DEFAULT 'pending',
  sent_at TIMESTAMP NULL,
  scheduled_for TIMESTAMP NULL,
  attempts INT DEFAULT 0,
  last_error TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  
  FOREIGN KEY (advert_id) REFERENCES adverts(id) ON DELETE CASCADE,
  KEY idx_status (status),
  KEY idx_scheduled (scheduled_for, status),
  KEY idx_advert_type (advert_id, notification_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- PART 3: FOUNDATION ENHANCEMENTS (MIGRATION_002)
-- ============================================

-- Create stored procedures for safe column additions
DELIMITER $$

CREATE PROCEDURE IF NOT EXISTS AddColumnIfNotExists(
    IN tableName VARCHAR(128),
    IN columnName VARCHAR(128),
    IN columnDefinition TEXT
)
BEGIN
    DECLARE columnCount INT;
    
    SELECT COUNT(*) INTO columnCount
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = tableName
        AND COLUMN_NAME = columnName;
    
    IF columnCount = 0 THEN
        SET @sql = CONCAT('ALTER TABLE `', tableName, '` ADD COLUMN `', columnName, '` ', columnDefinition);
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$

-- Create procedure to safely add indexes
CREATE PROCEDURE IF NOT EXISTS AddIndexIfNotExists(
    IN tableName VARCHAR(128),
    IN indexName VARCHAR(128),
    IN indexDefinition TEXT
)
BEGIN
    DECLARE indexCount INT;
    
    SELECT COUNT(*) INTO indexCount
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = tableName
        AND INDEX_NAME = indexName;
    
    IF indexCount = 0 THEN
        SET @sql = CONCAT('ALTER TABLE `', tableName, '` ADD INDEX `', indexName, '` ', indexDefinition);
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$

DELIMITER ;

-- Add new columns to adverts table
CALL AddColumnIfNotExists('adverts', 'moderated_by', 'INT NULL COMMENT "Admin who approved/rejected"');
CALL AddColumnIfNotExists('adverts', 'moderated_at', 'TIMESTAMP NULL COMMENT "When moderation happened"');
CALL AddColumnIfNotExists('adverts', 'rejection_reason', 'TEXT NULL COMMENT "Why advert was rejected"');
CALL AddColumnIfNotExists('adverts', 'internal_notes', 'TEXT NULL COMMENT "Admin notes, not visible to client"');
CALL AddColumnIfNotExists('adverts', 'priority', 'INT DEFAULT 0 COMMENT "Display priority (higher = more prominent)"');

-- Add indexes using stored procedure instead of IF NOT EXISTS syntax
CALL AddIndexIfNotExists('adverts', 'idx_moderation', '(moderation_status, status)');
CALL AddIndexIfNotExists('adverts', 'idx_priority', '(priority DESC)');
CALL AddIndexIfNotExists('adverts', 'idx_sponsored', '(is_sponsored, status)');

CALL AddIndexIfNotExists('advert_transactions', 'idx_payment_date', '(paid_at)');

CALL AddIndexIfNotExists('invoices', 'idx_invoice_number', '(invoice_number)');
CALL AddIndexIfNotExists('invoices', 'idx_due_status', '(due_date, status)');

-- Clean up stored procedures
DROP PROCEDURE IF EXISTS AddColumnIfNotExists;
DROP PROCEDURE IF EXISTS AddIndexIfNotExists;

-- ============================================
-- VERIFICATION
-- ============================================

SELECT 
    'Setup Complete' as status,
    (SELECT COUNT(*) FROM information_schema.TABLES 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME IN ('adverts', 'invoices', 'advert_pricing', 'advert_transactions', 
                        'advert_status_history', 'advert_daily_stats', 'advert_notifications')) as tables_created,
    (SELECT COUNT(*) FROM advert_pricing WHERE is_active = 1) as pricing_tiers;

-- Show current adverts status
SELECT 
    'Status Distribution' as report,
    status,
    moderation_status,
    is_sponsored,
    COUNT(*) as count 
FROM adverts 
GROUP BY status, moderation_status, is_sponsored 
ORDER BY status, is_sponsored;

SELECT 'All tables created and migrations applied successfully!' as message;
