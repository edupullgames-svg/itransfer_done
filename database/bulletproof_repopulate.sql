-- ============================================================
-- BULLETPROOF REPOPULATION SCRIPT
-- Does not drop tables. Safe to run multiple times.
-- Fixes missing columns automatically.
-- Inserts/Updates Demo Users.
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- 1. SAFE SCHEMA UPDATES (Handle missing columns)
-- --------------------------------------------------------

DROP PROCEDURE IF EXISTS `SafeAddColumn`;
DELIMITER //
CREATE PROCEDURE `SafeAddColumn`(
    IN tableName VARCHAR(255),
    IN colName VARCHAR(255),
    IN colDef TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT * FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = tableName 
        AND COLUMN_NAME = colName
    ) THEN
        SET @stmt = CONCAT('ALTER TABLE `', tableName, '` ADD COLUMN `', colName, '` ', colDef);
        PREPARE stmt FROM @stmt;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END //
DELIMITER ;

-- Fix Users Table
CALL SafeAddColumn('users', 'selected_package', "ENUM('free','standard','premium','ultimate') NOT NULL DEFAULT 'free'");
CALL SafeAddColumn('users', 'user_type', "VARCHAR(50) DEFAULT 'Teacher'");
CALL SafeAddColumn('users', 'current_school', "VARCHAR(255) DEFAULT NULL");

-- Fix Subscriptions Table
-- We ensure both end_date and expires_at exist to satisfy all versions of the code
CALL SafeAddColumn('subscriptions', 'start_date', "DATE DEFAULT NULL");
CALL SafeAddColumn('subscriptions', 'end_date', "DATE DEFAULT NULL");
CALL SafeAddColumn('subscriptions', 'expires_at', "DATETIME DEFAULT NULL");

-- Update Role Enum (This might warn if already exists, but usually safe to run)
-- We use a safe ALTER via procedure to avoid errors if it's the same
DROP PROCEDURE IF EXISTS `SafeUpdateRole`;
DELIMITER //
CREATE PROCEDURE `SafeUpdateRole`()
BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION BEGIN END;
    ALTER TABLE `users` MODIFY COLUMN `role` ENUM('teacher','hod','principal','admin','secretary','sales_admin') NOT NULL DEFAULT 'teacher';
END //
DELIMITER ;
CALL SafeUpdateRole();

-- --------------------------------------------------------
-- 2. INSERT / UPDATE DEMO USERS (Administrative Officers)
-- --------------------------------------------------------

INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `role`, `user_type`, `status`, `approval_status`, `is_verified`, `onboarding_completed`, `selected_package`, `current_school`, `created_at`) VALUES
(101, 'Selma Nambahu', 'selma.nambahu@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0812345678', 'secretary', 'Secretary', 'active', 'approved', 1, 1, 'premium', 'Delta Secondary School', NOW()),
(102, 'James Kisting', 'james.kisting@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0813456789', 'secretary', 'Secretary', 'active', 'approved', 1, 1, 'free', 'Kuisebmond Secondary School', NOW()),
(103, 'Ndapwa Shilongo', 'ndapwa.shilongo@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0814567890', 'secretary', 'Secretary', 'active', 'approved', 1, 1, 'ultimate', 'Mariental High School', NOW()),
(104, 'Frans Indongo', 'frans.indongo@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0815678901', 'secretary', 'Secretary', 'active', 'approved', 1, 1, 'standard', 'Oshakati Sec School', NOW()),
(105, 'Maria Shikongo', 'maria.shikongo@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0816789012', 'teacher', 'Teacher', 'active', 'approved', 1, 1, 'standard', 'Windhoek High School', NOW()),
(106, 'Thomas Nakale', 'thomas.nakale@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0817890123', 'teacher', 'Teacher', 'active', 'approved', 1, 1, 'free', 'Duinesig High School', NOW()),
(107, 'Anna Vlermuis', 'anna.vlermuis@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0818901234', 'teacher', 'Teacher', 'active', 'approved', 1, 1, 'premium', 'Keetmanshoop Secondary', NOW())
ON DUPLICATE KEY UPDATE
    role = VALUES(role),
    user_type = VALUES(user_type),
    selected_package = VALUES(selected_package),
    status = 'active',
    approval_status = 'approved';

-- --------------------------------------------------------
-- 3. INSERT SUBSCRIPTIONS (Safe Insert with Date Logic)
-- --------------------------------------------------------

-- We use NOW() for start_date and calculate end_date/expires_at
INSERT INTO `subscriptions` (`user_id`, `plan`, `status`, `start_date`, `end_date`, `expires_at`, `created_at`) VALUES
(101, 'premium', 'active', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), DATE_ADD(NOW(), INTERVAL 30 DAY), NOW()),
(102, 'free', 'active', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY), DATE_ADD(NOW(), INTERVAL 14 DAY), NOW()),
(103, 'ultimate', 'active', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 365 DAY), DATE_ADD(NOW(), INTERVAL 365 DAY), NOW()),
(104, 'standard', 'active', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), DATE_ADD(NOW(), INTERVAL 30 DAY), NOW()),
(105, 'standard', 'active', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), DATE_ADD(NOW(), INTERVAL 30 DAY), NOW()),
(106, 'free', 'active', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY), DATE_ADD(NOW(), INTERVAL 14 DAY), NOW()),
(107, 'premium', 'active', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), DATE_ADD(NOW(), INTERVAL 30 DAY), NOW())
ON DUPLICATE KEY UPDATE
    plan = VALUES(plan),
    status = 'active',
    expires_at = VALUES(expires_at);

-- --------------------------------------------------------
-- 4. CLEANUP
-- --------------------------------------------------------

DROP PROCEDURE IF EXISTS `SafeAddColumn`;
DROP PROCEDURE IF EXISTS `SafeUpdateRole`;

SET FOREIGN_KEY_CHECKS = 1;

-- DONE
