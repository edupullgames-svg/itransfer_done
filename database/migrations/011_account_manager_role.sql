-- Add Account Manager role and profile viewing tracking
-- This migration adds the Account Manager user type and profile view tracking

-- Step 1: Add account_manager to role enum
ALTER TABLE users MODIFY COLUMN role ENUM(
    'teacher', 'hod', 'principal', 'secretary', 
    'sales_admin', 'admin', 'account_manager', 'super_admin'
) DEFAULT 'teacher';

-- Step 2: Create profile_views tracking table
CREATE TABLE IF NOT EXISTS profile_views (
    id INT AUTO_INCREMENT PRIMARY KEY,
    viewer_id INT NOT NULL,
    viewed_user_id INT NOT NULL,
    viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    view_source ENUM('match', 'email', 'direct', 'admin') DEFAULT 'direct',
    INDEX idx_viewer (viewer_id),
    INDEX idx_viewed (viewed_user_id),
    INDEX idx_viewed_at (viewed_at),
    FOREIGN KEY (viewer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (viewed_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Step 3: Add account manager specific columns
ALTER TABLE users 
ADD COLUMN date_of_birth DATE DEFAULT NULL COMMENT 'Account Manager DOB';

ALTER TABLE users 
ADD COLUMN date_employed DATE DEFAULT NULL COMMENT 'Account Manager employment date';

ALTER TABLE users 
ADD COLUMN employee_number VARCHAR(50) DEFAULT NULL COMMENT 'Account Manager employee number';

-- Separate index creation for MySQL compatibility
CREATE INDEX idx_role_status ON users(role, status);

-- Step 4: Create account_manager_permissions table
CREATE TABLE IF NOT EXISTS account_manager_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    can_approve_registrations BOOLEAN DEFAULT TRUE,
    can_manage_users BOOLEAN DEFAULT TRUE,
    can_view_reports BOOLEAN DEFAULT TRUE,
    can_manage_matches BOOLEAN DEFAULT TRUE,
    can_manage_transfers BOOLEAN DEFAULT TRUE,
    can_send_notifications BOOLEAN DEFAULT TRUE,
    can_view_payments BOOLEAN DEFAULT FALSE COMMENT 'Can view payment list but not approve',
    can_approve_payments BOOLEAN DEFAULT FALSE COMMENT 'Cannot approve payments',
    can_view_escrow BOOLEAN DEFAULT FALSE COMMENT 'Cannot view escrow',
    can_manage_financials BOOLEAN DEFAULT FALSE COMMENT 'Cannot manage any financials',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Step 5: Verification queries
SELECT 'Migration 011 completed successfully' as status;
SELECT COUNT(*) as account_managers FROM users WHERE role = 'account_manager';
SELECT COUNT(*) as profile_views_tracked FROM profile_views;
