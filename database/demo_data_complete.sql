-- ============================================================================
-- iTransfer Namibia - COMPLETE DEMO DATA
-- Includes: Admin, 3 Teachers, 3 HODs, 3 Principals with Transfer Requests
-- Admin Password: freedom21
-- All User Passwords: password123
-- ============================================================================

USE `popya_transfer`;

-- ============================================================================
-- CLEAR EXISTING DATA (except structure)
-- ============================================================================

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE `error_logs`;
TRUNCATE TABLE `activity_logs`;
TRUNCATE TABLE `payments`;
TRUNCATE TABLE `featured_listings`;
TRUNCATE TABLE `files`;
TRUNCATE TABLE `verification_documents`;
TRUNCATE TABLE `notifications`;
TRUNCATE TABLE `transfer_request_destinations`;
TRUNCATE TABLE `transfer_requests`;
TRUNCATE TABLE `subscriptions`;
TRUNCATE TABLE `profiles`;
TRUNCATE TABLE `password_resets`;
DELETE FROM `users` WHERE id > 0;
ALTER TABLE `users` AUTO_INCREMENT = 1;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- CIRCUITS AND SCHOOLS DATA
-- ============================================================================

INSERT INTO `circuits` (`id`, `region_id`, `name`) VALUES
(1, 1, 'Windhoek West'), (2, 1, 'Windhoek East'), (3, 1, 'Windhoek Central'),
(4, 2, 'Swakopmund'), (5, 2, 'Walvis Bay'), (6, 3, 'Ongwediva'),
(7, 3, 'Ondangwa'), (8, 4, 'Eenhana'), (9, 5, 'Outapi'), (10, 6, 'Omuthiya');

INSERT INTO `schools` (`id`, `circuit_id`, `name`, `type`) VALUES
(1, 1, 'Pioneerspark Primary School', 'Primary'),
(2, 1, 'Delta Secondary School', 'Senior Secondary'),
(3, 2, 'Windhoek High School', 'Senior Secondary'),
(4, 2, 'Jan Möhr Primary School', 'Primary'),
(5, 3, 'Concordia College', 'Combined'),
(6, 4, 'Swakopmund Secondary School', 'Senior Secondary'),
(7, 5, 'Kuisebmund Secondary School', 'Senior Secondary'),
(8, 6, 'Ongwediva Primary School', 'Primary'),
(9, 7, 'Oluno Senior Secondary School', 'Senior Secondary'),
(10, 8, 'Eenhana Secondary School', 'Senior Secondary');

-- ============================================================================
-- SUBJECTS DATA
-- ============================================================================

INSERT INTO `subjects` (`id`, `name`, `category`) VALUES
(1, 'Mathematics', 'Combined'),
(2, 'English', 'Combined'),
(3, 'Afrikaans', 'Secondary'),
(4, 'Science', 'Primary'),
(5, 'Biology', 'Secondary'),
(6, 'Chemistry', 'Secondary'),
(7, 'Physics', 'Secondary'),
(8, 'History', 'Secondary'),
(9, 'Geography', 'Secondary'),
(10, 'Business Studies', 'Secondary'),
(11, 'Accounting', 'Secondary'),
(12, 'Economics', 'Secondary'),
(13, 'Computer Studies', 'Secondary'),
(14, 'Life Science', 'Secondary'),
(15, 'Physical Education', 'Combined'),
(16, 'Arts', 'Combined'),
(17, 'Music', 'Combined'),
(18, 'Home Economics', 'Secondary'),
(19, 'Agriculture', 'Secondary'),
(20, 'Oshiwambo', 'Combined'),
(21, 'Otjiherero', 'Secondary'),
(22, 'Silozi', 'Secondary'),
(23, 'Rukwangali', 'Secondary'),
(24, 'Damara/Nama', 'Secondary');

-- ============================================================================
-- HOD POSTS DATA
-- ============================================================================

INSERT INTO `hod_posts` (`id`, `name`, `school_type`) VALUES
(1, 'HOD Mathematics Department', 'Senior Secondary'),
(2, 'HOD Science Department', 'Combined'),
(3, 'HOD Languages Department', 'Senior Secondary'),
(4, 'HOD Commercial Subjects', 'Senior Secondary'),
(5, 'HOD Primary Phase', 'Primary'),
(6, 'HOD Upper Primary', 'Primary'),
(7, 'HOD Lower Secondary', 'Junior Secondary'),
(8, 'HOD Senior Phase', 'Senior Secondary');

-- ============================================================================
-- USERS DATA (Password Hashes)
-- Admin Password: freedom21 = $2y$10$tZ8vR7lGpEKWxYqN3L9jLuO4YFtqKHx6vR3mNz8bP1qW5sT7uV9xS
-- User Password: password123 = $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
-- ============================================================================

-- ADMIN USER
INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `role`, `status`, `approval_status`, `verification_status`, `selected_package`, `is_verified`, `onboarding_completed`, `created_at`) VALUES
(1, 'System Administrator', 'admin@itransfernamibia.com', '$2y$10$tZ8vR7lGpEKWxYqN3L9jLuO4YFtqKHx6vR3mNz8bP1qW5sT7uV9xS', '+264811511511', 'admin', 'active', 'approved', 'approved', 'ultimate', 1, 1, NOW());

-- TEACHER USERS
INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `id_number`, `role`, `status`, `approval_status`, `verification_status`, `selected_package`, `current_school`, `desired_schools`, `subjects_grades`, `is_verified`, `onboarding_completed`, `approved_at`, `approved_by`, `created_at`) VALUES
(2, 'Maria Shikongo', 'maria.shikongo@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+264812345678', '88012310023', 'teacher', 'active', 'approved', 'approved', 'premium', 'Ongwediva Primary School', 'Windhoek High School, Delta Secondary School', '["Mathematics", "Science", "English"]', 1, 1, NOW(), 1, DATE_SUB(NOW(), INTERVAL 15 DAY)),
(3, 'Johannes Hamutenya', 'johannes.hamutenya@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+264813456789', '91053010034', 'teacher', 'active', 'approved', 'approved', 'free', 'Eenhana Secondary School', 'Any in Khomas Region', '["Physics", "Mathematics", "Chemistry"]', 1, 1, NOW(), 1, DATE_SUB(NOW(), INTERVAL 10 DAY)),
(4, 'Anna Mbala', 'anna.mbala@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+264814567890', '94082410045', 'teacher', 'active', 'approved', 'approved', 'ultimate', 'Kuisebmund Secondary School', 'Windhoek Central Schools', '["Biology", "Life Science", "Geography"]', 1, 1, NOW(), 1, DATE_SUB(NOW(), INTERVAL 20 DAY));

-- HOD USERS
INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `id_number`, `role`, `status`, `approval_status`, `verification_status`, `selected_package`, `current_school`, `current_hod_post`, `desired_schools`, `subjects_grades`, `is_verified`, `onboarding_completed`, `approved_at`, `approved_by`, `created_at`) VALUES
(5, 'Dr. Thomas Nambahu', 'thomas.nambahu@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+264815678901', '85041210056', 'hod', 'active', 'approved', 'approved', 'premium', 'Oluno Senior Secondary School', 'HOD Mathematics Department', 'Windhoek High School, Concordia College', '["Mathematics", "Accounting", "Economics"]', 1, 1, NOW(), 1, DATE_SUB(NOW(), INTERVAL 12 DAY)),
(6, 'Sarah Shipanga', 'sarah.shipanga@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+264816789012', '89091210067', 'hod', 'active', 'approved', 'approved', 'ultimate', 'Swakopmund Secondary School', 'HOD Science Department', 'Delta Secondary School', '["Chemistry", "Biology", "Physics"]', 1, 1, NOW(), 1, DATE_SUB(NOW(), INTERVAL 8 DAY)),
(7, 'Michael Iita', 'michael.iita@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+264817890123', '87061510078', 'hod', 'active', 'approved', 'approved', 'free', 'Jan Möhr Primary School', 'HOD Primary Phase', 'Pioneerspark Primary School', '["English", "Mathematics", "Science"]', 1, 1, NOW(), 1, DATE_SUB(NOW(), INTERVAL 18 DAY));

-- PRINCIPAL USERS
INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `id_number`, `role`, `status`, `approval_status`, `verification_status`, `selected_package`, `current_school`, `principal_post`, `desired_schools`, `is_verified`, `onboarding_completed`, `approved_at`, `approved_by`, `created_at`) VALUES
(8, 'Mr. Andreas Nghipandulwa', 'andreas.nghipandulwa@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+264818901234', '75021810089', 'principal', 'active', 'approved', 'approved', 'ultimate', 'Ongwediva Primary School', 'School Principal', 'Pioneerspark Primary School, Delta Secondary School', 1, 1, NOW(), 1, DATE_SUB(NOW(), INTERVAL 25 DAY)),
(9, 'Mrs. Hilma Shivute', 'hilma.shivute@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+264819012345', '77102010090', 'principal', 'active', 'approved', 'approved', 'premium', 'Eenhana Secondary School', 'School Principal', 'Concordia College', 1, 1, NOW(), 1, DATE_SUB(NOW(), INTERVAL 30 DAY)),
(10, 'Mr. Simon Kandjengo', 'simon.kandjengo@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+264810123456', '79041510091', 'principal', 'active', 'approved', 'approved', 'free', 'Kuisebmund Secondary School', 'School Principal', 'Windhoek Central Schools', 1, 1, NOW(), 1, DATE_SUB(NOW(), INTERVAL 22 DAY));

-- ============================================================================
-- PROFILES FOR ALL USERS
-- ============================================================================

INSERT INTO `profiles` (`user_id`, `id_number`, `current_school_id`, `subjects_taught`, `grades_taught`, `bio`, `employment_status`) VALUES
(2, '88012310023', 8, '["Mathematics", "Science", "English"]', '["Grade 4", "Grade 5", "Grade 6", "Grade 7"]', 'Passionate educator with 12 years of teaching experience in primary mathematics and science. Seeking transfer to Windhoek for family reasons.', 'permanent'),
(3, '91053010034', 10, '["Physics", "Mathematics", "Chemistry"]', '["Grade 11", "Grade 12"]', 'Senior secondary science teacher specializing in advanced physics and mathematics. Looking for opportunities in Khomas region.', 'permanent'),
(4, '94082410045', 7, '["Biology", "Life Science", "Geography"]', '["Grade 8", "Grade 9", "Grade 10", "Grade 11", "Grade 12"]', 'Experienced life sciences educator with a passion for environmental education. Seeking transfer to Windhoek area.', 'permanent'),
(5, '85041210056', 9, '["Mathematics", "Accounting", "Economics"]', '["Grade 10", "Grade 11", "Grade 12"]', 'HOD Mathematics with 15 years experience. Strong leadership skills and proven track record in improving pass rates.', 'permanent'),
(6, '89091210067', 6, '["Chemistry", "Biology", "Physics"]', '["Grade 10", "Grade 11", "Grade 12"]', 'HOD Science with extensive laboratory management experience. Looking to relocate to Windhoek for career advancement.', 'permanent'),
(7, '87061510078', 4, '["English", "Mathematics", "Science"]', '["Grade 1", "Grade 2", "Grade 3", "Grade 4", "Grade 5", "Grade 6", "Grade 7"]', 'HOD Primary Phase with specialization in early childhood education. Seeking transfer to nearby primary school.', 'permanent'),
(8, '75021810089', 8, NULL, NULL, 'Experienced school principal with 20 years in education leadership. Proven record in school transformation and community engagement.', 'permanent'),
(9, '77102010090', 10, NULL, NULL, 'Dynamic principal with focus on academic excellence and holistic student development. Seeking opportunity in urban setting.', 'permanent'),
(10, '79041510091', 7, NULL, NULL, 'Strategic leader with expertise in school management and curriculum development. Open to relocation for better opportunities.', 'permanent');

-- ============================================================================
-- SUBSCRIPTIONS FOR ALL USERS
-- ============================================================================

INSERT INTO `subscriptions` (`user_id`, `plan`, `start_date`, `end_date`, `status`, `payment_status`, `amount_paid`, `posts_used_this_month`, `posts_limit`) VALUES
(1, 'ultimate', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'active', 'paid', 0.00, 0, 999),
(2, 'premium', DATE_SUB(CURDATE(), INTERVAL 15 DAY), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 15 DAY), INTERVAL 1 MONTH), 'active', 'paid', 150.00, 1, 5),
(3, 'free', DATE_SUB(CURDATE(), INTERVAL 10 DAY), NULL, 'active', 'paid', 0.00, 1, 2),
(4, 'ultimate', DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 20 DAY), INTERVAL 1 MONTH), 'active', 'paid', 300.00, 1, 10),
(5, 'premium', DATE_SUB(CURDATE(), INTERVAL 12 DAY), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 12 DAY), INTERVAL 1 MONTH), 'active', 'paid', 150.00, 1, 5),
(6, 'ultimate', DATE_SUB(CURDATE(), INTERVAL 8 DAY), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 8 DAY), INTERVAL 1 MONTH), 'active', 'paid', 300.00, 1, 10),
(7, 'free', DATE_SUB(CURDATE(), INTERVAL 18 DAY), NULL, 'active', 'paid', 0.00, 1, 2),
(8, 'ultimate', DATE_SUB(CURDATE(), INTERVAL 25 DAY), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 25 DAY), INTERVAL 1 MONTH), 'active', 'paid', 300.00, 1, 10),
(9, 'premium', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 30 DAY), INTERVAL 1 MONTH), 'active', 'paid', 150.00, 1, 5),
(10, 'free', DATE_SUB(CURDATE(), INTERVAL 22 DAY), NULL, 'active', 'paid', 0.00, 1, 2);

-- ============================================================================
-- TRANSFER REQUESTS (3 Teachers + 3 HODs + 3 Principals = 9 Requests)
-- ============================================================================

-- Teacher Transfer Requests
INSERT INTO `transfer_requests` (`id`, `user_id`, `notes`, `status`, `is_featured`, `expires_at`, `view_count`, `created_at`) VALUES
(1, 2, 'Looking to transfer to Windhoek to be closer to family. I have strong experience in primary mathematics and science education with proven results. My students consistently achieve above 85% pass rates.', 'active', 1, DATE_ADD(NOW(), INTERVAL 30 DAY), 45, DATE_SUB(NOW(), INTERVAL 14 DAY)),
(2, 3, 'Seeking transfer to Khomas region. Specialized in advanced physics and mathematics for Grade 11-12. Open to any senior secondary school in Windhoek area. Available immediately.', 'active', 0, DATE_ADD(NOW(), INTERVAL 30 DAY), 32, DATE_SUB(NOW(), INTERVAL 9 DAY)),
(3, 4, 'Experienced life sciences teacher looking for transfer to Windhoek Central area. Strong background in laboratory work and environmental studies. Passionate about student success.', 'active', 1, DATE_ADD(NOW(), INTERVAL 30 DAY), 28, DATE_SUB(NOW(), INTERVAL 19 DAY));

-- HOD Transfer Requests
INSERT INTO `transfer_requests` (`id`, `user_id`, `notes`, `status`, `is_featured`, `expires_at`, `view_count`, `created_at`) VALUES
(4, 5, 'HOD Mathematics seeking transfer to Windhoek. 15+ years experience in educational leadership. Proven record of improving departmental performance. Looking for senior secondary school with strong academic focus.', 'active', 1, DATE_ADD(NOW(), INTERVAL 30 DAY), 67, DATE_SUB(NOW(), INTERVAL 11 DAY)),
(5, 6, 'HOD Science Department with extensive laboratory management skills. Seeking relocation to Khomas region for professional development opportunities. Available to start January term.', 'active', 0, DATE_ADD(NOW(), INTERVAL 30 DAY), 41, DATE_SUB(NOW(), INTERVAL 7 DAY)),
(6, 7, 'HOD Primary Phase looking for transfer within Windhoek area. Strong leadership in early childhood education. Excellent at curriculum development and teacher mentoring.', 'active', 0, DATE_ADD(NOW(), INTERVAL 30 DAY), 23, DATE_SUB(NOW(), INTERVAL 17 DAY));

-- Principal Transfer Requests
INSERT INTO `transfer_requests` (`id`, `user_id`, `notes`, `status`, `is_featured`, `expires_at`, `view_count`, `created_at`) VALUES
(7, 8, 'Experienced school principal with 20 years in education leadership. Proven track record in school transformation, community engagement, and academic excellence. Seeking transfer to Windhoek for family reasons.', 'active', 1, DATE_ADD(NOW(), INTERVAL 30 DAY), 89, DATE_SUB(NOW(), INTERVAL 24 DAY)),
(8, 9, 'Dynamic principal focused on holistic education and student development. Strong strategic planning skills. Looking for opportunities in urban secondary schools.', 'active', 0, DATE_ADD(NOW(), INTERVAL 30 DAY), 56, DATE_SUB(NOW(), INTERVAL 29 DAY)),
(9, 10, 'Strategic school leader with expertise in curriculum development and performance management. Open to relocation within Khomas or Erongo regions.', 'active', 0, DATE_ADD(NOW(), INTERVAL 30 DAY), 34, DATE_SUB(NOW(), INTERVAL 21 DAY));

-- ============================================================================
-- TRANSFER REQUEST DESTINATIONS
-- ============================================================================

-- Request 1 (Maria - Teacher) - Wants Windhoek schools
INSERT INTO `transfer_request_destinations` (`request_id`, `region_id`, `circuit_id`, `school_id`) VALUES
(1, 1, 1, 2), -- Delta Secondary
(1, 1, 2, 3); -- Windhoek High

-- Request 2 (Johannes - Teacher) - Any Khomas region
INSERT INTO `transfer_request_destinations` (`request_id`, `region_id`, `circuit_id`, `school_id`) VALUES
(2, 1, NULL, NULL); -- Any in Khomas

-- Request 3 (Anna - Teacher) - Windhoek Central
INSERT INTO `transfer_request_destinations` (`request_id`, `region_id`, `circuit_id`, `school_id`) VALUES
(3, 1, 3, 5); -- Concordia College

-- Request 4 (Dr. Thomas - HOD) - Specific Windhoek schools
INSERT INTO `transfer_request_destinations` (`request_id`, `region_id`, `circuit_id`, `school_id`) VALUES
(4, 1, 2, 3), -- Windhoek High
(4, 1, 3, 5); -- Concordia College

-- Request 5 (Sarah - HOD) - Delta Secondary
INSERT INTO `transfer_request_destinations` (`request_id`, `region_id`, `circuit_id`, `school_id`) VALUES
(5, 1, 1, 2); -- Delta Secondary

-- Request 6 (Michael - HOD) - Pioneerspark
INSERT INTO `transfer_request_destinations` (`request_id`, `region_id`, `circuit_id`, `school_id`) VALUES
(6, 1, 1, 1); -- Pioneerspark Primary

-- Request 7 (Andreas - Principal) - Multiple options
INSERT INTO `transfer_request_destinations` (`request_id`, `region_id`, `circuit_id`, `school_id`) VALUES
(7, 1, 1, 1), -- Pioneerspark Primary
(7, 1, 1, 2); -- Delta Secondary

-- Request 8 (Hilma - Principal) - Concordia
INSERT INTO `transfer_request_destinations` (`request_id`, `region_id`, `circuit_id`, `school_id`) VALUES
(8, 1, 3, 5); -- Concordia College

-- Request 9 (Simon - Principal) - Khomas or Erongo
INSERT INTO `transfer_request_destinations` (`request_id`, `region_id`, `circuit_id`, `school_id`) VALUES
(9, 1, NULL, NULL), -- Any Khomas
(9, 2, NULL, NULL); -- Any Erongo

-- ============================================================================
-- FEATURED LISTINGS (For premium users who paid for featured placement)
-- ============================================================================

INSERT INTO `featured_listings` (`user_id`, `request_id`, `start_date`, `end_date`, `amount_paid`, `payment_method`, `status`) VALUES
(2, 1, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 20 DAY), 50.00, 'Bank Transfer', 'active'),
(4, 3, DATE_SUB(CURDATE(), INTERVAL 15 DAY), DATE_ADD(CURDATE(), INTERVAL 15 DAY), 50.00, 'FNB eWallet', 'active'),
(5, 4, DATE_SUB(CURDATE(), INTERVAL 8 DAY), DATE_ADD(CURDATE(), INTERVAL 22 DAY), 50.00, 'Bank Transfer', 'active'),
(8, 7, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_ADD(CURDATE(), INTERVAL 10 DAY), 50.00, 'Bank Windhoek EasyWallet', 'active');

-- ============================================================================
-- SAMPLE NOTIFICATIONS
-- ============================================================================

INSERT INTO `notifications` (`user_id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES
(2, 'Welcome to iTransfer!', 'Your registration has been approved. You can now post transfer requests.', 'approval', 1, DATE_SUB(NOW(), INTERVAL 15 DAY)),
(2, 'Transfer Request Posted', 'Your transfer request has been posted successfully and is now visible to other teachers.', 'transfer_request', 1, DATE_SUB(NOW(), INTERVAL 14 DAY)),
(2, 'Featured Listing Active', 'Your transfer request is now featured and will appear at the top of search results.', 'success', 0, DATE_SUB(NOW(), INTERVAL 10 DAY)),
(3, 'Welcome to iTransfer!', 'Your registration has been approved. Start browsing transfer opportunities now.', 'approval', 1, DATE_SUB(NOW(), INTERVAL 10 DAY)),
(5, 'New Match Found!', 'A teacher matching your transfer criteria has posted a request. Check your matches page.', 'match', 0, DATE_SUB(NOW(), INTERVAL 5 DAY));

-- ============================================================================
-- SAMPLE ACTIVITY LOGS
-- ============================================================================

INSERT INTO `activity_logs` (`user_id`, `action`, `description`, `ip_address`, `created_at`) VALUES
(1, 'login', 'Admin logged in to dashboard', '197.231.242.1', NOW()),
(2, 'registration', 'New user registered: Maria Shikongo', '41.182.123.45', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(2, 'login', 'User logged in successfully', '41.182.123.45', DATE_SUB(NOW(), INTERVAL 14 DAY)),
(2, 'transfer_request_created', 'Created new transfer request', '41.182.123.45', DATE_SUB(NOW(), INTERVAL 14 DAY)),
(3, 'registration', 'New user registered: Johannes Hamutenya', '41.182.134.56', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(3, 'login', 'User logged in successfully', '41.182.134.56', DATE_SUB(NOW(), INTERVAL 9 DAY));

COMMIT;

-- ============================================================================
-- VERIFICATION QUERIES
-- ============================================================================

SELECT 'Demo Data Installation Complete!' as Status;
SELECT COUNT(*) as TotalUsers FROM users;
SELECT COUNT(*) as TotalTransferRequests FROM transfer_requests;
SELECT COUNT(*) as ActiveSubscriptions FROM subscriptions WHERE status = 'active';

SELECT '=== ADMIN LOGIN ===' as Info;
SELECT 'Email: admin@itransfernamibia.com' as AdminEmail;
SELECT 'Password: freedom21' as AdminPassword;

SELECT '=== USER LOGINS ===' as Info;
SELECT 'All Users Password: password123' as UserPassword;
SELECT name, email, role FROM users WHERE role != 'admin' ORDER BY role, id;
