-- ============================================================
-- MATCH SYSTEM VERIFICATION QUERIES
-- Run these to understand why all teachers score identically
-- ============================================================

-- Query 1: Phase Distribution
-- Shows how many teachers in each teaching phase
SELECT 
  CASE 
    WHEN MAX(grade_level) <= 3 THEN 'junior_primary'
    WHEN MAX(grade_level) <= 7 THEN 'upper_primary'
    WHEN MAX(grade_level) <= 10 THEN 'junior_secondary'
    ELSE 'senior_secondary'
  END as teaching_phase,
  COUNT(DISTINCT user_id) as teacher_count,
  ROUND(COUNT(DISTINCT user_id) / (SELECT COUNT(*) FROM users WHERE role = 'teacher') * 100, 1) as percent_of_total,
  GROUP_CONCAT(DISTINCT grade_level ORDER BY grade_level) as grades_in_phase
FROM user_grades
GROUP BY teaching_phase
ORDER BY teacher_count DESC;

-- Query 2: Subject Distribution
-- Shows which subjects are most common
SELECT 
  s.name as subject_name,
  s.category,
  COUNT(DISTINCT us.user_id) as teacher_count,
  ROUND(COUNT(DISTINCT us.user_id) / (SELECT COUNT(*) FROM users WHERE role = 'teacher') * 100, 1) as percent_of_teachers
FROM user_subjects us
JOIN subjects s ON us.subject_id = s.id
GROUP BY s.id, s.name, s.category
ORDER BY teacher_count DESC
LIMIT 20;

-- Query 3: Subject Overlap Analysis
-- Shows how many teachers share each subject (high overlap = similar scores)
SELECT 
  s.name as subject_name,
  COUNT(DISTINCT us.user_id) as teachers_with_this_subject,
  ROUND(AVG(
    (SELECT COUNT(DISTINCT us2.user_id) 
     FROM user_subjects us2 
     WHERE us2.subject_id = us.subject_id)
  ), 1) as avg_teachers_per_subject
FROM user_subjects us
JOIN subjects s ON us.subject_id = s.id
GROUP BY s.id, s.name
ORDER BY teachers_with_this_subject DESC;

-- Query 4: Location Matching Potential
-- Shows which regions teachers want to move TO
SELECT 
  tr.desired_region as region,
  COUNT(*) as teachers_wanting_region,
  GROUP_CONCAT(DISTINCT tr.current_region ORDER BY tr.current_region) as coming_from_regions
FROM transfer_requests tr
JOIN users u ON tr.user_id = u.id
WHERE tr.status = 'active'
  AND u.approval_status = 'approved'
  AND u.role = 'teacher'
GROUP BY tr.desired_region
ORDER BY teachers_wanting_region DESC;

-- Query 5: Mutual Location Match Analysis
-- Shows how many potential mutual swaps exist
SELECT 
  'Total Active Transfer Requests' as metric,
  COUNT(*) as count
FROM transfer_requests tr
JOIN users u ON tr.user_id = u.id
WHERE tr.status = 'active'
  AND u.approval_status = 'approved'

UNION ALL

SELECT 
  'Potential Mutual Swaps (Region Level)' as metric,
  COUNT(*) / 2 as count
FROM transfer_requests tra
JOIN transfer_requests trb ON 
  tra.current_region = trb.desired_region 
  AND trb.current_region = tra.desired_region
  AND tra.user_id < trb.user_id
WHERE tra.status = 'active' AND trb.status = 'active';

-- Query 6: Match Score Distribution
-- Shows the clustering of scores
SELECT 
  ROUND(total_score, 0) as score_rounded,
  COUNT(*) as match_count,
  ROUND(COUNT(*) / (SELECT COUNT(*) FROM match_scores) * 100, 2) as percent_of_matches,
  AVG(phase_score) as avg_phase,
  AVG(subject_score) as avg_subject,
  AVG(location_score) as avg_location
FROM match_scores
GROUP BY ROUND(total_score, 0)
ORDER BY match_count DESC
LIMIT 20;

-- Query 7: Detailed Phase Score Breakdown
-- Shows why phase scores are all 40
SELECT 
  ug1.user_id as user_a,
  ug2.user_id as user_b,
  GROUP_CONCAT(DISTINCT ug1.grade_level ORDER BY ug1.grade_level) as user_a_grades,
  GROUP_CONCAT(DISTINCT ug2.grade_level ORDER BY ug2.grade_level) as user_b_grades,
  CASE 
    WHEN MAX(ug1.grade_level) <= 3 THEN 'junior_primary'
    WHEN MAX(ug1.grade_level) <= 7 THEN 'upper_primary'
    WHEN MAX(ug1.grade_level) <= 10 THEN 'junior_secondary'
    ELSE 'senior_secondary'
  END as user_a_phase,
  CASE 
    WHEN MAX(ug2.grade_level) <= 3 THEN 'junior_primary'
    WHEN MAX(ug2.grade_level) <= 7 THEN 'upper_primary'
    WHEN MAX(ug2.grade_level) <= 10 THEN 'junior_secondary'
    ELSE 'senior_secondary'
  END as user_b_phase
FROM user_grades ug1
CROSS JOIN user_grades ug2
WHERE ug1.user_id < ug2.user_id
GROUP BY ug1.user_id, ug2.user_id
HAVING user_a_phase = user_b_phase
LIMIT 50;

-- Query 8: Subject Overlap Examples
-- Shows actual subject overlap between teacher pairs
SELECT 
  us1.user_id as teacher_a,
  us2.user_id as teacher_b,
  COUNT(DISTINCT us1.subject_id) as common_subjects,
  (SELECT COUNT(DISTINCT subject_id) FROM user_subjects WHERE user_id = us1.user_id) as teacher_a_total,
  (SELECT COUNT(DISTINCT subject_id) FROM user_subjects WHERE user_id = us2.user_id) as teacher_b_total,
  GROUP_CONCAT(DISTINCT s.name ORDER BY s.name) as shared_subjects
FROM user_subjects us1
JOIN user_subjects us2 ON us1.subject_id = us2.subject_id
JOIN subjects s ON us1.subject_id = s.id
WHERE us1.user_id < us2.user_id
GROUP BY us1.user_id, us2.user_id
HAVING common_subjects >= 2
ORDER BY common_subjects DESC
LIMIT 50;

-- Query 9: Why Only 3 Unique Scores?
-- Shows the exact score combinations
SELECT 
  phase_score,
  subject_score,
  location_score,
  total_score,
  COUNT(*) as frequency,
  ROUND(COUNT(*) / (SELECT COUNT(*) FROM match_scores) * 100, 2) as percent,
  match_quality
FROM match_scores
GROUP BY phase_score, subject_score, location_score, total_score, match_quality
ORDER BY frequency DESC;

-- Query 10: Sample Matches With Full Details
-- Shows 10 random matches with complete breakdown
SELECT 
  ms.id as match_id,
  ms.user_a_id,
  ms.user_b_id,
  ua.name as teacher_a_name,
  ub.name as teacher_b_name,
  ms.phase_score,
  ms.subject_score,
  ms.location_score,
  ms.total_score,
  ms.match_quality,
  ms.is_mutual,
  tra.current_region as a_current_region,
  tra.desired_region as a_desired_region,
  trb.current_region as b_current_region,
  trb.desired_region as b_desired_region
FROM match_scores ms
JOIN users ua ON ms.user_a_id = ua.id
JOIN users ub ON ms.user_b_id = ub.id
JOIN transfer_requests tra ON ms.request_a_id = tra.id
JOIN transfer_requests trb ON ms.request_b_id = trb.id
ORDER BY RAND()
LIMIT 10;
