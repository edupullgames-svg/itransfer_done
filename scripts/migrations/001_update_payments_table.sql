-- Migration: Update payments table for subscription checkout flow
-- Run this migration to add new columns for mobile money and improved tracking

-- Add new columns to payments table if they don't exist
ALTER TABLE payments 
ADD COLUMN IF NOT EXISTS currency VARCHAR(3) DEFAULT 'NAD' AFTER amount,
ADD COLUMN IF NOT EXISTS provider VARCHAR(50) NULL AFTER payment_method,
ADD COLUMN IF NOT EXISTS mobile_number VARCHAR(20) NULL AFTER provider,
ADD COLUMN IF NOT EXISTS verified_at DATETIME NULL AFTER approved_at,
ADD COLUMN IF NOT EXISTS rejection_reason TEXT NULL AFTER admin_notes;

-- Add index for faster lookups
CREATE INDEX IF NOT EXISTS idx_payments_user_status ON payments(user_id, status);
CREATE INDEX IF NOT EXISTS idx_payments_created ON payments(created_at);
CREATE INDEX IF NOT EXISTS idx_payments_plan_type ON payments(plan_type);

-- Update status enum to include pending_verification
-- Note: MySQL doesn't support IF NOT EXISTS for MODIFY, so we handle this carefully
-- ALTER TABLE payments MODIFY COLUMN status ENUM('pending', 'pending_verification', 'approved', 'rejected', 'cancelled') DEFAULT 'pending';
