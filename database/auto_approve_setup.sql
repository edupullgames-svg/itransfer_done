-- 1. Update User Table Defaults for Auto-Approval
ALTER TABLE `users` 
MODIFY COLUMN `status` enum('active','banned','pending') NOT NULL DEFAULT 'active',
MODIFY COLUMN `approval_status` enum('pending','approved','rejected') NOT NULL DEFAULT 'approved';

-- 2. Auto-approve any existing pending users (so they don't get stuck)
UPDATE `users` 
SET `status` = 'active', `approval_status` = 'approved' 
WHERE `status` = 'pending' OR `approval_status` = 'pending';

-- 3. Ensure Subscription Defaults are correct
ALTER TABLE `subscriptions`
MODIFY COLUMN `status` enum('active','expired','cancelled','pending','pending_payment') NOT NULL DEFAULT 'active';
