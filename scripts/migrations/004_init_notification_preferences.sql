-- MIGRATION 004: Initialize preferences for existing users who don't have them
-- Run this after creating/updating notification_preferences table

INSERT INTO notification_preferences (
    user_id, 
    email_matches, 
    email_messages, 
    email_enabled, 
    push_enabled,
    notification_frequency,
    sound_enabled
)
SELECT 
    id, 
    1, 
    1, 
    1, 
    1,
    'instant',
    1
FROM users 
WHERE id NOT IN (SELECT user_id FROM notification_preferences)
AND approval_status = 'approved';

-- Log the action
SELECT CONCAT('Initialized notification preferences for ', ROW_COUNT(), ' users') AS result;
