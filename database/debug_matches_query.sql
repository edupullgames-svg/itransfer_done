-- Run this to see EXACTLY what's in match_scores and why API returns 0

-- Step 1: Count total matches
SELECT 'Total matches in match_scores' as check_name, COUNT(*) as result FROM match_scores;

-- Step 2: Check if role columns exist
SELECT 'Role columns exist' as check_name, 
       COUNT(*) as result 
FROM information_schema.COLUMNS 
WHERE TABLE_NAME = 'match_scores' 
  AND COLUMN_NAME IN ('user_a_role', 'user_b_role');

-- Step 3: Check users table for location columns
SELECT 'Users with current_school_id' as check_name, COUNT(*) as result FROM users WHERE current_school_id IS NOT NULL;
SELECT 'Users with current_circuit_id' as check_name, COUNT(*) as result FROM users WHERE current_circuit_id IS NOT NULL;
SELECT 'Users with current_region_id' as check_name, COUNT(*) as result FROM users WHERE current_region_id IS NOT NULL;

-- Step 4: Test the EXACT API query (simplified)
SELECT COUNT(*) as 'Matches returned by API query'
FROM match_scores ms
INNER JOIN users ua ON ms.user_a_id = ua.id
INNER JOIN users ub ON ms.user_b_id = ub.id
WHERE ua.role = ub.role;

-- Step 5: Show sample match with all user data
SELECT 
    ms.id,
    ms.user_a_id,
    ms.user_b_id,
    ms.total_score,
    ua.name as user_a_name,
    ua.role as user_a_role,
    ub.name as user_b_name,
    ub.role as user_b_role
FROM match_scores ms
INNER JOIN users ua ON ms.user_a_id = ua.id
INNER JOIN users ub ON ms.user_b_id = ub.id
LIMIT 5;

-- Step 6: Check for orphaned matches (users deleted but matches remain)
SELECT 'Orphaned matches (user deleted)' as check_name, COUNT(*) as result
FROM match_scores ms
LEFT JOIN users ua ON ms.user_a_id = ua.id
LEFT JOIN users ub ON ms.user_b_id = ub.id
WHERE ua.id IS NULL OR ub.id IS NULL;
