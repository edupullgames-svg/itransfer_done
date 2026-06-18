-- Check currently active adverts (what the API should return)
SELECT 
    id,
    title,
    company_name,
    ad_tier,
    placement,
    status,
    moderation_status,
    start_date,
    end_date,
    DATEDIFF(end_date, CURDATE()) as days_remaining
FROM adverts 
WHERE status = 'active' 
    AND (moderation_status = 'approved' OR moderation_status IS NULL OR moderation_status = 'pending')
    AND start_date <= CURDATE()
    AND end_date >= CURDATE();
