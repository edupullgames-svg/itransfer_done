-- Migration: Ensure notifications tables have all required columns

-- Add columns to notifications table
ALTER TABLE notifications
ADD COLUMN IF NOT EXISTS type VARCHAR(50) DEFAULT 'info' AFTER message,
ADD COLUMN IF NOT EXISTS action_url VARCHAR(500) NULL AFTER type,
ADD COLUMN IF NOT EXISTS metadata JSON NULL AFTER action_url;

-- Add columns to admin_notifications table  
ALTER TABLE admin_notifications
ADD COLUMN IF NOT EXISTS type VARCHAR(50) DEFAULT 'system' AFTER message,
ADD COLUMN IF NOT EXISTS related_id INT NULL AFTER type,
ADD COLUMN IF NOT EXISTS action_url VARCHAR(500) NULL AFTER related_id,
ADD COLUMN IF NOT EXISTS priority ENUM('low', 'normal', 'high', 'urgent') DEFAULT 'normal' AFTER action_url;

-- Add indexes
CREATE INDEX IF NOT EXISTS idx_notif_user_read ON notifications(user_id, is_read);
CREATE INDEX IF NOT EXISTS idx_notif_created ON notifications(created_at);
CREATE INDEX IF NOT EXISTS idx_admin_notif_read ON admin_notifications(is_read);
CREATE INDEX IF NOT EXISTS idx_admin_notif_type ON admin_notifications(type);
