-- View sample adverts
SELECT 
    id,
    title,
    company_name,
    status,
    moderation_status,
    ad_tier,
    placement,
    start_date,
    end_date,
    image_url,
    impressions,
    clicks
FROM adverts
ORDER BY id DESC
LIMIT 10;
