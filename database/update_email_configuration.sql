-- Update system email settings to use greetings@ for automated sending
-- Run this once to update database settings

UPDATE settings 
SET setting_value = 'greetings@itransfernamibia.com' 
WHERE setting_key IN ('smtp_user', 'from_email', 'system_email');

UPDATE settings 
SET setting_value = 'info@itransfernamibia.com' 
WHERE setting_key IN ('admin_email', 'contact_email', 'business_email');

-- If settings table doesn't have these keys, insert them
INSERT IGNORE INTO settings (setting_key, setting_value, created_at) VALUES
('smtp_user', 'greetings@itransfernamibia.com', NOW()),
('from_email', 'greetings@itransfernamibia.com', NOW()),
('admin_email', 'info@itransfernamibia.com', NOW()),
('contact_email', 'info@itransfernamibia.com', NOW());
