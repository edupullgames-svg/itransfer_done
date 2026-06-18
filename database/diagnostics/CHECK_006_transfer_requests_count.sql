-- Check transfer requests
SELECT 
    COUNT(*) as total_requests,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_requests,
    SUM(CASE WHEN status = 'matched' THEN 1 ELSE 0 END) as matched_requests
FROM transfer_requests;
