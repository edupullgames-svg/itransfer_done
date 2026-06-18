-- Check sample user subscription plans
SELECT 
    id,
    name,
    email,
    subscription_plan,
    is_premium,
    created_at
FROM users
ORDER BY id DESC
LIMIT 10;
