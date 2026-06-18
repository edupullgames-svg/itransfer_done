-- =================================================================
-- Migration: Admin User Detail Enhancement Schema
-- Description: Adds WhatsApp message tracking, subscription history,
--              and admin action logging for the new user-detail.php
-- Date: 2025-01-07
-- Priority: HIGH - Foundation for redesigned admin interface
-- =================================================================

-- =========================================
-- PART 1: WHATSAPP MESSAGE TRACKING
-- =========================================

CREATE TABLE IF NOT EXISTS `whatsapp_templates` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE COMMENT 'Template identifier like "reminder_create_transfer"',
  `title` VARCHAR(255) NOT NULL COMMENT 'Human-readable title',
  `message_template` TEXT NOT NULL COMMENT 'Message with {{placeholders}}',
  `category` ENUM('reminder', 'upgrade', 'notification', 'general', 'support') DEFAULT 'general',
  `is_active` TINYINT(1) DEFAULT 1,
  `usage_count` INT UNSIGNED DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  INDEX `idx_category` (`category`),
  INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='WhatsApp message templates with placeholder support';

CREATE TABLE IF NOT EXISTS `whatsapp_messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL COMMENT 'Recipient user',
  `admin_id` INT NOT NULL COMMENT 'Admin who sent the message',
  `template_id` INT UNSIGNED NULL COMMENT 'Template used (if any)',
  `template_name` VARCHAR(100) NULL COMMENT 'Template name snapshot',
  `message_text` TEXT NOT NULL COMMENT 'Final message sent',
  `phone_number` VARCHAR(20) NOT NULL COMMENT 'Recipient phone',
  `status` ENUM('sent', 'delivered', 'read', 'failed') DEFAULT 'sent',
  `sent_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `metadata` JSON NULL COMMENT 'Extra data like personalization values',
  
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`admin_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`template_id`) REFERENCES `whatsapp_templates`(`id`) ON DELETE SET NULL,
  INDEX `idx_user_sent` (`user_id`, `sent_at`),
  INDEX `idx_admin_sent` (`admin_id`, `sent_at`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='WhatsApp message history for tracking and compliance';

-- =========================================
-- PART 2: SUBSCRIPTION MANAGEMENT ENHANCEMENT
-- =========================================

-- Add subscription change tracking columns
ALTER TABLE `subscriptions`
  ADD COLUMN IF NOT EXISTS `changed_by` INT NULL COMMENT 'Admin who changed subscription',
  ADD COLUMN IF NOT EXISTS `change_reason` TEXT NULL COMMENT 'Reason for subscription change',
  ADD INDEX IF NOT EXISTS `idx_changed_by` (`changed_by`);

-- Add foreign key for changed_by if it doesn't exist
SET @fk_exists = (
  SELECT COUNT(*) 
  FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
  WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'subscriptions' 
  AND CONSTRAINT_NAME = 'fk_sub_changed_by'
);

SET @sql = IF(@fk_exists = 0,
  'ALTER TABLE subscriptions ADD CONSTRAINT fk_sub_changed_by FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL',
  'SELECT "Foreign key fk_sub_changed_by already exists" as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Create subscription history table
CREATE TABLE IF NOT EXISTS `subscription_history` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `subscription_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `old_plan` ENUM('free', 'standard', 'premium', 'ultimate') NULL,
  `new_plan` ENUM('free', 'standard', 'premium', 'ultimate') NOT NULL,
  `changed_by` INT NULL COMMENT 'Admin ID who made the change',
  `change_reason` TEXT NULL,
  `changed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `metadata` JSON NULL COMMENT 'Additional change details',
  
  FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`changed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_user_date` (`user_id`, `changed_at`),
  INDEX `idx_changed_by` (`changed_by`),
  INDEX `idx_plan_change` (`old_plan`, `new_plan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Audit trail for all subscription changes';

-- =========================================
-- PART 3: ADMIN ACTIVITY LOG
-- =========================================

CREATE TABLE IF NOT EXISTS `admin_activity_log` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `admin_id` INT NOT NULL,
  `target_user_id` INT NULL COMMENT 'User being acted upon',
  `action_type` VARCHAR(50) NOT NULL COMMENT 'e.g., profile_edit, status_change, delete_transfer',
  `entity_type` VARCHAR(50) NOT NULL COMMENT 'e.g., user, transfer, subscription, phase',
  `entity_id` INT NULL COMMENT 'ID of affected entity',
  `description` TEXT NOT NULL COMMENT 'Human-readable description',
  `old_value` TEXT NULL COMMENT 'Previous value (JSON or text)',
  `new_value` TEXT NULL COMMENT 'New value (JSON or text)',
  `ip_address` VARCHAR(45) NULL COMMENT 'IPv4 or IPv6',
  `user_agent` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  
  FOREIGN KEY (`admin_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`target_user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_admin_date` (`admin_id`, `created_at`),
  INDEX `idx_target_date` (`target_user_id`, `created_at`),
  INDEX `idx_action_type` (`action_type`),
  INDEX `idx_entity` (`entity_type`, `entity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Comprehensive audit trail for all admin actions';

-- =========================================
-- PART 4: USER PROFILE ENHANCEMENTS
-- =========================================

-- Add admin notes and flags to users table
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `admin_notes` TEXT NULL COMMENT 'Internal admin notes',
  ADD COLUMN IF NOT EXISTS `is_flagged` TINYINT(1) DEFAULT 0 COMMENT 'Flagged for review',
  ADD COLUMN IF NOT EXISTS `flag_reason` VARCHAR(255) NULL COMMENT 'Why user is flagged',
  ADD COLUMN IF NOT EXISTS `last_admin_action` TIMESTAMP NULL COMMENT 'Last time admin modified user',
  ADD INDEX IF NOT EXISTS `idx_flagged` (`is_flagged`);

-- Add document verification fields to files table
ALTER TABLE `files`
  ADD COLUMN IF NOT EXISTS `verification_status` ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
  ADD COLUMN IF NOT EXISTS `verified_by` INT NULL COMMENT 'Admin who verified',
  ADD COLUMN IF NOT EXISTS `verified_at` TIMESTAMP NULL,
  ADD COLUMN IF NOT EXISTS `rejection_reason` TEXT NULL,
  ADD INDEX IF NOT EXISTS `idx_verification` (`verification_status`);

SET @fk_verified = (
  SELECT COUNT(*) 
  FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
  WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'files' 
  AND CONSTRAINT_NAME = 'fk_files_verified_by'
);

SET @sql = IF(@fk_verified = 0,
  'ALTER TABLE files ADD CONSTRAINT fk_files_verified_by FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL',
  'SELECT "Foreign key fk_files_verified_by already exists" as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- =========================================
-- PART 5: SEED WHATSAPP TEMPLATES
-- =========================================

INSERT INTO `whatsapp_templates` (`name`, `title`, `message_template`, `category`) VALUES
(
  'reminder_create_transfer',
  'Remind User: Create Transfer Request',
  '{{greeting}} {{name}},

Thank you for registering on iTransfer Namibia.

We noticed that you have not yet created your transfer request.

Please log back into the website and click on CREATE TRANSFER REQUEST to enjoy the full benefits of the platform.

🌐 www.itransfernamibia.com
📞 +264814754899',
  'reminder'
),
(
  'reminder_upgrade_plan',
  'Remind User: Upgrade to Premium',
  '😊 Hello {{name}}!

You are currently on our {{current_plan}} Plan.

Upgrade today to unlock better matches, faster results, and premium features.

🚀 Upgrade now at:
{{upgrade_url}}

📞 +264814754899',
  'upgrade'
),
(
  'profile_incomplete',
  'Reminder: Complete Your Profile',
  'Hi {{name}}!

We noticed your teaching profile is incomplete.

Please add your phases, grades, and subjects to receive better transfer matches.

✏️ Complete your profile: {{profile_url}}

Need help? Contact us at +264814754899',
  'reminder'
),
(
  'document_verification_needed',
  'Action Required: Upload Documents',
  'Hello {{name}},

To proceed with your transfer request, we need you to upload the following documents:

{{missing_documents}}

📁 Upload here: {{documents_url}}

Questions? WhatsApp us at +264814754899',
  'notification'
),
(
  'match_found',
  'Great News: Transfer Match Found!',
  '🎉 Congratulations {{name}}!

We found a potential transfer match for you!

{{match_details}}

View full details and connect with your match:
{{match_url}}

iTransfer Namibia
+264814754899',
  'notification'
),
(
  'subscription_upgraded',
  'Welcome to {{new_plan}} Plan!',
  'Hello {{name}},

Your subscription has been upgraded to {{new_plan}}.

You now have access to:
{{plan_benefits}}

Enjoy your premium features!

www.itransfernamibia.com
+264814754899',
  'notification'
),
(
  'custom_message',
  'Custom Message (Admin)',
  '{{message}}',
  'general'
)
ON DUPLICATE KEY UPDATE
  title = VALUES(title),
  message_template = VALUES(message_template),
  category = VALUES(category),
  updated_at = CURRENT_TIMESTAMP;

-- =========================================
-- PART 6: VERIFICATION & REPORTING
-- =========================================

SELECT '✅ Admin User Detail schema migration completed successfully!' as status;

SELECT CONCAT('✅ Created whatsapp_templates table with ', COUNT(*), ' templates') as status
FROM whatsapp_templates;

SELECT '✅ Created whatsapp_messages tracking table' as status;
SELECT '✅ Created subscription_history audit table' as status;
SELECT '✅ Created admin_activity_log table' as status;
SELECT '✅ Enhanced users table with admin fields' as status;
SELECT '✅ Enhanced files table with verification fields' as status;

SELECT '🎯 Ready to build new user-detail.php interface!' as next_step;
