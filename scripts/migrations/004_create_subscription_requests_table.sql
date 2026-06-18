-- Migration: Create subscription_requests table for tracking upgrade requests
-- Optional table to track the lifecycle of subscription requests

CREATE TABLE IF NOT EXISTS subscription_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    plan VARCHAR(20) NOT NULL,
    payment_id INT NULL,
    status ENUM('pending', 'payment_submitted', 'approved', 'rejected', 'cancelled') DEFAULT 'pending',
    admin_id INT NULL,
    admin_notes TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_subreq_user (user_id),
    INDEX idx_subreq_status (status),
    INDEX idx_subreq_created (created_at),
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
);
