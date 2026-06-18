-- Check if advert_daily_stats table exists and has data
SELECT 
    COUNT(*) as total_stat_records,
    COUNT(DISTINCT advert_id) as unique_adverts_tracked,
    SUM(impressions) as total_impressions,
    SUM(clicks) as total_clicks
FROM advert_daily_stats;
