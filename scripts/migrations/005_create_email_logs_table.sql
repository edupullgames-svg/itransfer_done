-- Migration: Create email_logs table for tracking sent emails
-- Used to prevent duplicate emails and track email delivery

CREATE TABLE IF NOT EXISTS email_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    recipient VARCHAR(255) NOT NULL,
    subject VARCHAR(500) NULL,
    template VARCHAR(100) NOT NULL,
    status ENUM('sent', 'failed', 'bounced') DEFAULT 'sent',
    error_message TEXT NULL,
    sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_email_user (user_id),
    INDEX idx_email_template (template),
    INDEX idx_email_sent (sent_at),
    INDEX idx_email_recipient (recipient),
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);
