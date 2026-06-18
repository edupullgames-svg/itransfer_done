-- ============================================================
-- SQL UPDATE: Enforce Strict Package Rules & Fix Demo Data
-- ============================================================

-- 1. Update Users Table to Ensure Correct ENUMs
ALTER TABLE `users` 
MODIFY COLUMN `selected_package` ENUM('free', 'standard', 'premium', 'ultimate') NOT NULL DEFAULT 'free',
MODIFY COLUMN `payment_status` ENUM('pending', 'paid', 'failed', 'exempt') NOT NULL DEFAULT 'pending';

-- 2. Update Subscriptions Table
ALTER TABLE `subscriptions` 
MODIFY COLUMN `plan` ENUM('free', 'standard', 'premium', 'ultimate') NOT NULL DEFAULT 'free';

-- 3. Update existing Free users to have correct limits
-- Set expiration for existing active transfer requests on free plan to 14 days from creation
UPDATE `transfer_requests` tr
JOIN `users` u ON tr.user_id = u.id
SET tr.expires_at = DATE_ADD(tr.created_at, INTERVAL 14 DAY)
WHERE u.selected_package = 'free' 
AND tr.status = 'active' 
AND tr.expires_at > DATE_ADD(tr.created_at, INTERVAL 14 DAY);

-- 4. Insert correct Demo Users (Administrative Officers)
-- Fixes the #1054 error by ensuring selected_package column exists first (handled by step 1)
INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `role`, `status`, `approval_status`, `is_verified`, `onboarding_completed`, `selected_package`, `current_school`, `created_at`) 
VALUES 
(101, 'Selma Nambahu', 'selma.nambahu@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0812345678', 'secretary', 'active', 'approved', 1, 1, 'premium', 'Delta Secondary School', NOW()), 
(102, 'James Kisting', 'james.kisting@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0813456789', 'secretary', 'active', 'approved', 1, 1, 'free', 'Kuisebmond Secondary School', NOW()), 
(103, 'Ndapwa Shilongo', 'ndapwa.shilongo@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0814567890', 'secretary', 'active', 'approved', 1, 1, 'ultimate', 'Mariental High School', NOW()), 
(104, 'Frans Indongo', 'frans.indongo@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0815678901', 'secretary', 'active', 'approved', 1, 1, 'standard', 'Oshakati Senior Secondary', NOW())
ON DUPLICATE KEY UPDATE 
`role` = VALUES(`role`), 
`selected_package` = VALUES(`selected_package`),
`current_school` = VALUES(`current_school`);

-- 5. Create Procedure to Auto-Expire Requests Real-Time
DELIMITER $$

DROP PROCEDURE IF EXISTS `enforce_package_limits`$$

CREATE PROCEDURE `enforce_package_limits`()
BEGIN
    -- Expire Free Plan requests older than 14 days
    UPDATE `transfer_requests` tr
    JOIN `users` u ON tr.user_id = u.id
    SET tr.status = 'expired'
    WHERE u.selected_package = 'free'
    AND tr.status = 'active'
    AND tr.created_at < DATE_SUB(NOW(), INTERVAL 14 DAY);

    -- Expire Standard/Premium requests older than 30 days (if not renewed)
    UPDATE `transfer_requests` tr
    JOIN `users` u ON tr.user_id = u.id
    SET tr.status = 'expired'
    WHERE u.selected_package IN ('standard', 'premium')
    AND tr.status = 'active'
    AND tr.created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
    AND tr.is_featured = 0; -- Featured posts follow their own expiry

    -- Ultimate Plan: No auto-expiry (handled manually or if sub cancelled)
END$$

DELIMITER ;

-- 6. Schedule Event (if events enabled on server, otherwise reliant on cron)
-- CREATE EVENT IF NOT EXISTS `daily_package_enforcement`
-- ON SCHEDULE EVERY 1 DAY
-- DO CALL enforce_package_limits();
