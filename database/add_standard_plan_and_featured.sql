-- ============================================================
-- SQL UPDATE: Add Standard Plan & Featured Post System
-- ============================================================

-- 1. Update subscriptions table to support standard plan
ALTER TABLE `subscriptions` 
MODIFY COLUMN `plan` ENUM('free', 'standard', 'premium', 'ultimate') NOT NULL DEFAULT 'free';

-- 2. Ensure featured_listings table exists
CREATE TABLE IF NOT EXISTS `featured_listings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL DEFAULT 50.00,
  `payment_method` varchar(100) DEFAULT NULL,
  `payment_reference` varchar(255) DEFAULT NULL,
  `payment_proof_url` varchar(255) DEFAULT NULL,
  `status` ENUM('pending', 'active', 'expired', 'cancelled', 'rejected') NOT NULL DEFAULT 'pending',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `request_id` (`request_id`),
  KEY `idx_status` (`status`),
  KEY `idx_dates` (`start_date`, `end_date`),
  KEY `approved_by` (`approved_by`),
  CONSTRAINT `featured_listings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `featured_listings_ibfk_2` FOREIGN KEY (`request_id`) REFERENCES `transfer_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `featured_listings_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Update payments table to track featured listing payments
ALTER TABLE `payments` 
MODIFY COLUMN `payment_type` ENUM('subscription', 'featured_listing') NOT NULL DEFAULT 'subscription';

ALTER TABLE `payments` 
MODIFY COLUMN `plan_type` ENUM('free', 'standard', 'premium', 'ultimate', 'featured') NOT NULL DEFAULT 'premium';

-- 4. Add featured post tracking columns if missing
ALTER TABLE `transfer_requests` 
ADD COLUMN IF NOT EXISTS `is_featured` TINYINT(1) DEFAULT 0 AFTER `status`,
ADD COLUMN IF NOT EXISTS `featured_until` DATETIME DEFAULT NULL AFTER `is_featured`,
ADD INDEX IF NOT EXISTS `idx_is_featured` (`is_featured`),
ADD INDEX IF NOT EXISTS `idx_featured_until` (`featured_until`);

-- 5. Insert standard plan pricing in system settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`) VALUES
('standard_plan_price', '50', 'Monthly price for Standard plan in NAD'),
('premium_plan_price', '100', 'Monthly price for Premium plan in NAD'),
('featured_listing_price', '50', 'Weekly price for Featured listing in NAD'),
('featured_listing_duration_days', '7', 'Duration of featured listing in days')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

-- 6. Create procedure to auto-expire featured listings
DELIMITER $$

CREATE PROCEDURE IF NOT EXISTS `expire_featured_listings`()
BEGIN
    -- Expire featured listings past end date
    UPDATE `featured_listings`
    SET `status` = 'expired'
    WHERE `status` = 'active' 
    AND `end_date` < CURDATE();
    
    -- Update transfer requests to remove featured flag
    UPDATE `transfer_requests` tr
    LEFT JOIN `featured_listings` fl ON tr.id = fl.request_id AND fl.status = 'active'
    SET tr.is_featured = 0, tr.featured_until = NULL
    WHERE fl.id IS NULL AND tr.is_featured = 1;
    
    -- Set featured flag for active listings
    UPDATE `transfer_requests` tr
    INNER JOIN `featured_listings` fl ON tr.id = fl.request_id
    SET tr.is_featured = 1, tr.featured_until = fl.end_date
    WHERE fl.status = 'active' AND fl.end_date >= CURDATE();
END$$

DELIMITER ;

-- 7. Add indexes for better query performance
ALTER TABLE `transfer_requests`
ADD INDEX IF NOT EXISTS `idx_created_featured` (`created_at`, `is_featured`);

-- 8. Update users table to support standard package selection
ALTER TABLE `users`
MODIFY COLUMN `selected_package` ENUM('free', 'standard', 'premium', 'ultimate') DEFAULT 'free';

COMMIT;
