-- Check how many adverts exist
SELECT 
    COUNT(*) as total_adverts,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_adverts,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_adverts,
    SUM(CASE WHEN moderation_status = 'approved' THEN 1 ELSE 0 END) as approved_adverts
FROM adverts;
