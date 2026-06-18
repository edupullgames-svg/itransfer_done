-- Check users and plans
SELECT 
    COUNT(*) as total_users,
    SUM(CASE WHEN plan = 'free' THEN 1 ELSE 0 END) as free_users,
    SUM(CASE WHEN plan = 'standard' THEN 1 ELSE 0 END) as standard_users,
    SUM(CASE WHEN plan = 'premium' THEN 1 ELSE 0 END) as premium_users
FROM users;
