-- Add gender column to users table
ALTER TABLE `users` ADD COLUMN `gender` ENUM('Male', 'Female') NOT NULL DEFAULT 'Male' AFTER `phone`;

-- Update existing users to have a default gender (optional, but good for consistency)
UPDATE `users` SET `gender` = 'Male' WHERE `gender` IS NULL;
