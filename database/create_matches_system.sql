-- Create matches tables for teacher transfer matching system
-- This is the core matching infrastructure

-- Table: matches (stores calculated match pairs)
CREATE TABLE IF NOT EXISTS matches (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_a_id INT NOT NULL,
    user_b_id INT NOT NULL,
    match_score DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    match_type ENUM('swap', 'mutual', 'compatible') NOT NULL DEFAULT 'compatible',
    status ENUM('pending', 'active', 'expired', 'accepted', 'rejected') NOT NULL DEFAULT 'pending',
    compatibility_factors JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL,
    
    KEY idx_user_a (user_a_id),
    KEY idx_user_b (user_b_id),
    KEY idx_status (status),
    KEY idx_score (match_score),
    KEY idx_created (created_at),
    
    CONSTRAINT fk_match_user_a FOREIGN KEY (user_a_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_match_user_b FOREIGN KEY (user_b_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT unique_match_pair UNIQUE KEY (user_a_id, user_b_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: match_scores (stores detailed scoring breakdown)
CREATE TABLE IF NOT EXISTS match_scores (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_a_id INT NOT NULL,
    user_b_id INT NOT NULL,
    total_score DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    region_score DECIMAL(5,2) DEFAULT 0.00,
    school_score DECIMAL(5,2) DEFAULT 0.00,
    subject_score DECIMAL(5,2) DEFAULT 0.00,
    grade_score DECIMAL(5,2) DEFAULT 0.00,
    distance_score DECIMAL(5,2) DEFAULT 0.00,
    preference_score DECIMAL(5,2) DEFAULT 0.00,
    calculated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    KEY idx_user_a (user_a_id),
    KEY idx_user_b (user_b_id),
    KEY idx_total_score (total_score),
    KEY idx_calculated (calculated_at),
    
    CONSTRAINT fk_score_user_a FOREIGN KEY (user_a_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_score_user_b FOREIGN KEY (user_b_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: match_notifications (tracks match notifications sent to users)
CREATE TABLE IF NOT EXISTS match_notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    match_id INT NOT NULL,
    user_id INT NOT NULL,
    notification_type ENUM('new_match', 'match_expired', 'match_accepted', 'match_rejected') NOT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,
    
    KEY idx_match (match_id),
    KEY idx_user (user_id),
    KEY idx_sent (sent_at),
    
    CONSTRAINT fk_notif_match FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add indexes to existing tables for match performance
ALTER TABLE users ADD INDEX idx_current_school (current_school_id) IF NOT EXISTS;
ALTER TABLE users ADD INDEX idx_current_region (current_region_id) IF NOT EXISTS;
ALTER TABLE users ADD INDEX idx_current_circuit (current_circuit_id) IF NOT EXISTS;
ALTER TABLE users ADD INDEX idx_subjects_taught (subjects_taught(100)) IF NOT EXISTS;
ALTER TABLE users ADD INDEX idx_grades_taught (grades_taught(50)) IF NOT EXISTS;

ALTER TABLE transfer_requests ADD INDEX idx_from_school (from_school_id) IF NOT EXISTS;
ALTER TABLE transfer_requests ADD INDEX idx_to_school (to_school_id) IF NOT EXISTS;
ALTER TABLE transfer_requests ADD INDEX idx_status (status) IF NOT EXISTS;

-- Insert default match calculation settings
INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
('match_calculation_enabled', '1', 'boolean', 'Enable automatic match calculation'),
('match_expiry_days', '30', 'integer', 'Number of days before matches expire'),
('match_min_score', '60', 'integer', 'Minimum match score to show to users'),
('match_region_weight', '30', 'integer', 'Weight for region compatibility (%)'),
('match_school_weight', '25', 'integer', 'Weight for school compatibility (%)'),
('match_subject_weight', '20', 'integer', 'Weight for subject compatibility (%)'),
('match_grade_weight', '15', 'integer', 'Weight for grade level compatibility (%)'),
('match_distance_weight', '10', 'integer', 'Weight for distance proximity (%)')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
