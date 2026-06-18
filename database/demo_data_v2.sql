-- Update users table to add 'secretary' role if not exists
ALTER TABLE `users` MODIFY COLUMN `role` ENUM('teacher','hod','principal','admin','secretary') NOT NULL DEFAULT 'teacher';

-- Insert Demo Users (Administrative Officers)
-- Passwords are all 'password123' (hashed)
INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `role`, `status`, `approval_status`, `is_verified`, `onboarding_completed`, `selected_package`, `current_school`, `created_at`) VALUES
(101, 'Selma Nambahu', 'selma.nambahu@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0812345678', 'secretary', 'active', 'approved', 1, 1, 'premium', 'Delta Secondary School', NOW()),
(102, 'James Kisting', 'james.kisting@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0813456789', 'secretary', 'active', 'approved', 1, 1, 'free', 'Kuisebmond Secondary School', NOW()),
(103, 'Ndapwa Shilongo', 'ndapwa.shilongo@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0814567890', 'secretary', 'active', 'approved', 1, 1, 'ultimate', 'Mariental High School', NOW()),
(104, 'Frans Indongo', 'frans.indongo@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0815678901', 'secretary', 'active', 'approved', 1, 1, 'premium', 'Gabriel Taapopi S.S.', NOW());

-- Insert Profiles for new users
INSERT INTO `profiles` (`user_id`, `current_school_id`, `subjects_taught`, `grades_taught`, `bio`) VALUES
(101, 1, NULL, NULL, 'Experienced school secretary looking for a transfer to the North.'),
(102, 2, NULL, NULL, 'Administrative officer with 5 years experience in finance and HR.'),
(103, 3, NULL, NULL, 'Seeking new challenges in a different region.'),
(104, 4, NULL, NULL, 'Dedicated school administrator.');

-- Insert Transfer Requests
INSERT INTO `transfer_requests` (`user_id`, `reason`, `notes`, `status`, `is_featured`, `expires_at`, `current_region_id`, `desired_region_id`) VALUES
(101, 'Family relocation to the North', 'Looking for any school in Oshana region. I have experience with SASAMS.', 'active', 1, DATE_ADD(NOW(), INTERVAL 30 DAY), 1, 3),
(102, 'Spouse transferred', 'Prefer a coastal town but open to Windhoek.', 'active', 0, DATE_ADD(NOW(), INTERVAL 14 DAY), 2, 1),
(103, 'Closer to home', 'Want to move back to the North.', 'active', 1, DATE_ADD(NOW(), INTERVAL 90 DAY), 13, 4),
(104, 'Further studies', 'Need to be in Windhoek for part-time studies.', 'active', 1, DATE_ADD(NOW(), INTERVAL 30 DAY), 3, 1);

-- Insert Transfer Request Destinations
-- Selma (Khomas -> Oshana)
INSERT INTO `transfer_request_destinations` (`request_id`, `region_id`) 
SELECT id, 3 FROM `transfer_requests` WHERE user_id = 101;

-- James (Erongo -> Khomas)
INSERT INTO `transfer_request_destinations` (`request_id`, `region_id`) 
SELECT id, 1 FROM `transfer_requests` WHERE user_id = 102;

-- Ndapwa (Hardap -> Ohangwena)
INSERT INTO `transfer_request_destinations` (`request_id`, `region_id`) 
SELECT id, 4 FROM `transfer_requests` WHERE user_id = 103;

-- Frans (Oshana -> Khomas)
INSERT INTO `transfer_request_destinations` (`request_id`, `region_id`) 
SELECT id, 1 FROM `transfer_requests` WHERE user_id = 104;
