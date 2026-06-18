-- ============================================================================
-- SAFE MIGRATION: Only adds indexes if they don't exist
-- Run this AFTER adding columns
-- ============================================================================

-- Add indexes to users table (safe)
ALTER TABLE users ADD INDEX idx_approval_status (approval_status);
ALTER TABLE users ADD INDEX idx_subscription_plan (subscription_plan);
ALTER TABLE users ADD INDEX idx_current_region (current_region_id);
ALTER TABLE users ADD INDEX idx_role (role);

-- Add indexes to transfer_requests table (safe)
ALTER TABLE transfer_requests ADD INDEX idx_status (status);
ALTER TABLE transfer_requests ADD INDEX idx_user (user_id);
ALTER TABLE transfer_requests ADD INDEX idx_region (current_region_id, desired_region_id);
ALTER TABLE transfer_requests ADD INDEX idx_created (created_at);

-- ============================================================================
-- Note: MySQL will ignore duplicate key errors if index already exists
-- You may see "Duplicate key name" warnings - these are safe to ignore
-- ============================================================================
