-- Add teaching_phase column to profiles if not exists
ALTER TABLE profiles 
ADD COLUMN IF NOT EXISTS teaching_phase VARCHAR(50) DEFAULT NULL 
AFTER grades_taught;

-- Add index for phase-based matching performance
CREATE INDEX IF NOT EXISTS idx_teaching_phase ON profiles(teaching_phase);

-- Add payment_refunds table if it doesn't exist
CREATE TABLE IF NOT EXISTS payment_refunds (
    id INT AUTO_INCREMENT PRIMARY KEY,
    payment_id INT NOT NULL,
    refund_amount DECIMAL(10,2) NOT NULL,
    reason TEXT,
    status VARCHAR(50) DEFAULT 'processed',
    processed_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_payment_id (payment_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ensure users table has necessary columns
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS subscription_plan VARCHAR(50) DEFAULT 'free' AFTER selected_package;

ALTER TABLE users 
ADD COLUMN IF NOT EXISTS is_premium TINYINT(1) DEFAULT 0 AFTER subscription_plan;

ALTER TABLE users 
ADD COLUMN IF NOT EXISTS premium_expires_at DATETIME NULL AFTER is_premium;

ALTER TABLE users 
ADD COLUMN IF NOT EXISTS payment_status VARCHAR(50) DEFAULT 'pending' AFTER premium_expires_at;
