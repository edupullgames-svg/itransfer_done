-- Complete system health check
SELECT 'Active Transfer Requests' as metric, COUNT(*) as value
FROM transfer_requests WHERE status IN ('active', 'open', 'pending')
UNION ALL
SELECT 'Active Approved Adverts', COUNT(*)
FROM adverts 
WHERE status = 'active' 
    AND moderation_status = 'approved'
    AND start_date <= CURDATE()
    AND end_date >= CURDATE()
UNION ALL
SELECT 'Total Users', COUNT(*) FROM users
UNION ALL
SELECT 'Total Regions', COUNT(*) FROM regions
UNION ALL
SELECT 'Total Schools', COUNT(*) FROM schools;
