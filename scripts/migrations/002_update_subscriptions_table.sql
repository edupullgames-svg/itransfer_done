-- Migration: Ensure subscriptions table has all required columns
-- Run this migration to standardize the subscriptions table

-- Add columns if they don't exist
ALTER TABLE subscriptions
ADD COLUMN IF NOT EXISTS amount_paid DECIMAL(10,2) DEFAULT 0 AFTER plan,
ADD COLUMN IF NOT EXISTS payment_method VARCHAR(50) NULL AFTER amount_paid,
ADD COLUMN IF NOT EXISTS payment_id INT NULL AFTER payment_method,
ADD COLUMN IF NOT EXISTS cancelled_at DATETIME NULL AFTER updated_at,
ADD COLUMN IF NOT EXISTS cancellation_reason TEXT NULL AFTER cancelled_at;

-- Add foreign key for payment reference (only if not exists)
-- ALTER TABLE subscriptions ADD CONSTRAINT fk_subscription_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL;

-- Add indexes
CREATE INDEX IF NOT EXISTS idx_subscriptions_user_status ON subscriptions(user_id, status);
CREATE INDEX IF NOT EXISTS idx_subscriptions_expires ON subscriptions(end_date);
CREATE INDEX IF NOT EXISTS idx_subscriptions_plan ON subscriptions(plan);
