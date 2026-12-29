-- ============================================================================
-- HireSwipe Phase 1 — Complete MySQL / MariaDB Database Schema & Sample Data
-- Database: hireswipe_db
-- Compatible with XAMPP (MariaDB 10.4+ / MySQL 8.0+)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `hireswipe_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `hireswipe_db`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `subscriptions`;
DROP TABLE IF EXISTS `notification_settings`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `interviews`;
DROP TABLE IF EXISTS `invitations`;
DROP TABLE IF EXISTS `applications`;
DROP TABLE IF EXISTS `candidate_swipes`;
DROP TABLE IF EXISTS `job_swipes`;
DROP TABLE IF EXISTS `jobs`;
DROP TABLE IF EXISTS `job_seeker_preferences`;
DROP TABLE IF EXISTS `company_preferences`;
DROP TABLE IF EXISTS `tickets`;
DROP TABLE IF EXISTS `job_seeker_industries`;
DROP TABLE IF EXISTS `job_seeker_profiles`;
DROP TABLE IF EXISTS `employer_profiles`;
DROP TABLE IF EXISTS `industries`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Reference Table: Industries (PDF Section 9.1 — 18 industries)
-- ----------------------------------------------------------------------------
CREATE TABLE `industries` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_industries_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Reference Table: Company Preferences (PDF Section 9.3 — 19 options)
-- ----------------------------------------------------------------------------
CREATE TABLE `company_preferences` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_company_preferences_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Users (Single account can hold both employer & job seeker profiles)
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(190) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `password_hash` VARCHAR(255) DEFAULT NULL,
  `first_name` VARCHAR(100) DEFAULT NULL,
  `last_name` VARCHAR(100) DEFAULT NULL,
  `auth_provider` ENUM('password','google') NOT NULL DEFAULT 'password',
  `google_id` VARCHAR(190) DEFAULT NULL,
  `phone_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `test_otp_code` VARCHAR(10) DEFAULT NULL,
  `test_otp_expires_at` DATETIME DEFAULT NULL,
  `active_role` ENUM('employer','job_seeker') DEFAULT NULL,
  `trial_ends_at` DATETIME NOT NULL,
  `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
  `deleted_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_phone` (`phone`),
  KEY `idx_users_google_id` (`google_id`),
  KEY `idx_users_active_role` (`active_role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Employer Profiles (One per user)
-- ----------------------------------------------------------------------------
CREATE TABLE `employer_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `company_name` VARCHAR(255) NOT NULL,
  `contact_phone` VARCHAR(30) DEFAULT NULL,
  `company_email` VARCHAR(190) DEFAULT NULL,
  `address` VARCHAR(255) NOT NULL,
  `latitude` DECIMAL(10,7) NOT NULL,
  `longitude` DECIMAL(10,7) NOT NULL,
  `industry_id` INT UNSIGNED NOT NULL,
  `position` VARCHAR(255) NOT NULL,
  `employment_type` ENUM('Full time','Part time','Internship') NOT NULL,
  `salary` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `job_detail` TEXT NOT NULL,
  `logo_path` VARCHAR(255) DEFAULT NULL,
  `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
  `deleted_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_employer_user` (`user_id`),
  KEY `idx_employer_industry` (`industry_id`),
  KEY `idx_employer_company` (`company_name`),
  CONSTRAINT `fk_employer_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_employer_industry` FOREIGN KEY (`industry_id`) REFERENCES `industries` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Job Seeker Profiles (One per user)
-- ----------------------------------------------------------------------------
CREATE TABLE `job_seeker_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `full_name` VARCHAR(255) NOT NULL,
  `age` TINYINT UNSIGNED NOT NULL,
  `address` VARCHAR(255) NOT NULL,
  `latitude` DECIMAL(10,7) NOT NULL,
  `longitude` DECIMAL(10,7) NOT NULL,
  `nationality` VARCHAR(255) NOT NULL,
  `qualification` VARCHAR(255) NOT NULL,
  `experience_years` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `expected_salary` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `employment_type` ENUM('Full time','Half time','Casual') NOT NULL,
  `work_type` ENUM('On-site','Hybrid','Remote') DEFAULT NULL,
  `about` TEXT DEFAULT NULL,
  `profile_picture_path` VARCHAR(255) DEFAULT NULL,
  `cv_path` VARCHAR(255) DEFAULT NULL,
  `cv_original_name` VARCHAR(255) DEFAULT NULL,
  `cv_size_bytes` INT UNSIGNED DEFAULT NULL,
  `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
  `deleted_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_seeker_user` (`user_id`),
  KEY `idx_seeker_name` (`full_name`),
  KEY `idx_seeker_exp` (`experience_years`),
  KEY `idx_seeker_deleted` (`is_deleted`),
  CONSTRAINT `fk_seeker_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_seeker_exp_lt_age` CHECK (`experience_years` < `age`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Job Seeker <-> Industries (Many-to-many)
-- ----------------------------------------------------------------------------
CREATE TABLE `job_seeker_industries` (
  `job_seeker_id` INT UNSIGNED NOT NULL,
  `industry_id` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`job_seeker_id`, `industry_id`),
  KEY `idx_jsi_industry` (`industry_id`),
  CONSTRAINT `fk_jsi_seeker` FOREIGN KEY (`job_seeker_id`) REFERENCES `job_seeker_profiles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_jsi_industry` FOREIGN KEY (`industry_id`) REFERENCES `industries` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Job Seeker Preferences ("What I look for in a company" — Section 9.3)
-- ----------------------------------------------------------------------------
CREATE TABLE `job_seeker_preferences` (
  `job_seeker_id` INT UNSIGNED NOT NULL,
  `preference_id` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`job_seeker_id`, `preference_id`),
  KEY `idx_jsp_pref` (`preference_id`),
  CONSTRAINT `fk_jsp_seeker` FOREIGN KEY (`job_seeker_id`) REFERENCES `job_seeker_profiles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_jsp_pref` FOREIGN KEY (`preference_id`) REFERENCES `company_preferences` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Tickets (Work licences / certificates — up to 5 per job seeker)
-- ----------------------------------------------------------------------------
CREATE TABLE `tickets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `job_seeker_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `file_original_name` VARCHAR(255) DEFAULT NULL,
  `file_size_bytes` INT UNSIGNED DEFAULT NULL,
  `sort_order` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
  `deleted_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tickets_seeker` (`job_seeker_id`, `is_deleted`),
  CONSTRAINT `fk_tickets_seeker` FOREIGN KEY (`job_seeker_id`) REFERENCES `job_seeker_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Jobs (Soft-deletable, owned by employer profiles)
-- ----------------------------------------------------------------------------
CREATE TABLE `jobs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employer_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `position` VARCHAR(255) DEFAULT NULL,
  `employment_type` ENUM('Full time','Part time','Internship') NOT NULL,
  `job_type` ENUM('Full time','Part time','Casual','Contract','Temporary','Internship','Volunteer','Other') NOT NULL,
  `workplace_type` ENUM('On-site','Hybrid','Remote') NOT NULL,
  `experience_required` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `salary` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `address` VARCHAR(255) NOT NULL,
  `latitude` DECIMAL(10,7) NOT NULL,
  `longitude` DECIMAL(10,7) NOT NULL,
  `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
  `deleted_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_jobs_employer` (`employer_id`, `is_deleted`),
  KEY `idx_jobs_active_created` (`is_deleted`, `created_at`),
  KEY `idx_jobs_title` (`title`),
  CONSTRAINT `fk_jobs_employer` FOREIGN KEY (`employer_id`) REFERENCES `employer_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. Job Swipes (Job seeker accepts/rejects a job card — rejected never returns)
-- ----------------------------------------------------------------------------
CREATE TABLE `job_swipes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `job_seeker_id` INT UNSIGNED NOT NULL,
  `job_id` INT UNSIGNED NOT NULL,
  `action` ENUM('accepted','rejected') NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_job_swipe` (`job_seeker_id`, `job_id`),
  KEY `idx_job_swipes_job` (`job_id`),
  CONSTRAINT `fk_jswipe_seeker` FOREIGN KEY (`job_seeker_id`) REFERENCES `job_seeker_profiles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_jswipe_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. Candidate Swipes (Employer accepts/rejects a candidate card)
-- ----------------------------------------------------------------------------
CREATE TABLE `candidate_swipes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employer_id` INT UNSIGNED NOT NULL,
  `job_seeker_id` INT UNSIGNED NOT NULL,
  `job_id` INT UNSIGNED DEFAULT NULL,
  `action` ENUM('accepted','rejected') NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_candidate_swipe` (`employer_id`, `job_seeker_id`),
  KEY `idx_cswipes_seeker` (`job_seeker_id`),
  CONSTRAINT `fk_cswipe_employer` FOREIGN KEY (`employer_id`) REFERENCES `employer_profiles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cswipe_seeker` FOREIGN KEY (`job_seeker_id`) REFERENCES `job_seeker_profiles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cswipe_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. Applications & Mutual Interests
-- ----------------------------------------------------------------------------
CREATE TABLE `applications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `job_id` INT UNSIGNED NOT NULL,
  `job_seeker_id` INT UNSIGNED NOT NULL,
  `employer_id` INT UNSIGNED NOT NULL,
  `applied` TINYINT(1) NOT NULL DEFAULT 0,
  `seeker_interested` TINYINT(1) NOT NULL DEFAULT 0,
  `employer_interested` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('interested','applied','matched','rejected') NOT NULL DEFAULT 'interested',
  `is_matched` TINYINT(1) NOT NULL DEFAULT 0,
  `matched_at` DATETIME DEFAULT NULL,
  `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
  `deleted_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_application_job_seeker` (`job_id`, `job_seeker_id`),
  KEY `idx_app_employer` (`employer_id`, `applied`, `is_deleted`),
  KEY `idx_app_seeker` (`job_seeker_id`, `applied`, `is_deleted`),
  CONSTRAINT `fk_app_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_app_seeker` FOREIGN KEY (`job_seeker_id`) REFERENCES `job_seeker_profiles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_app_employer` FOREIGN KEY (`employer_id`) REFERENCES `employer_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. Invitations (Employer invites candidate to a specific job)
-- ----------------------------------------------------------------------------
CREATE TABLE `invitations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employer_id` INT UNSIGNED NOT NULL,
  `job_seeker_id` INT UNSIGNED NOT NULL,
  `job_id` INT UNSIGNED NOT NULL,
  `message` VARCHAR(500) DEFAULT NULL,
  `status` ENUM('pending','accepted','declined') NOT NULL DEFAULT 'pending',
  `responded_at` DATETIME DEFAULT NULL,
  `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
  `deleted_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invitation_unique` (`employer_id`, `job_seeker_id`, `job_id`),
  KEY `idx_inv_seeker` (`job_seeker_id`, `status`, `is_deleted`),
  KEY `idx_inv_employer` (`employer_id`, `status`, `is_deleted`),
  CONSTRAINT `fk_inv_employer` FOREIGN KEY (`employer_id`) REFERENCES `employer_profiles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_inv_seeker` FOREIGN KEY (`job_seeker_id`) REFERENCES `job_seeker_profiles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_inv_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. Interviews (Created on mutual interest OR accepted invitation)
-- ----------------------------------------------------------------------------
CREATE TABLE `interviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `job_id` INT UNSIGNED NOT NULL,
  `employer_id` INT UNSIGNED NOT NULL,
  `job_seeker_id` INT UNSIGNED NOT NULL,
  `source` ENUM('match','invitation') NOT NULL DEFAULT 'match',
  `meeting_room` VARCHAR(120) NOT NULL,
  `meeting_url` VARCHAR(255) NOT NULL,
  `scheduled_at` DATETIME DEFAULT NULL,
  `status` ENUM('scheduled','completed','cancelled') NOT NULL DEFAULT 'scheduled',
  `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
  `deleted_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_interview_unique` (`job_id`, `employer_id`, `job_seeker_id`),
  KEY `idx_int_employer` (`employer_id`, `is_deleted`),
  KEY `idx_int_seeker` (`job_seeker_id`, `is_deleted`),
  CONSTRAINT `fk_int_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_int_employer` FOREIGN KEY (`employer_id`) REFERENCES `employer_profiles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_int_seeker` FOREIGN KEY (`job_seeker_id`) REFERENCES `job_seeker_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 15. Notifications (Role-scoped in-app notifications)
-- ----------------------------------------------------------------------------
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `role` ENUM('employer','job_seeker') NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `message` VARCHAR(500) NOT NULL,
  `type` VARCHAR(60) NOT NULL,
  `related_url` VARCHAR(255) DEFAULT NULL,
  `icon_or_image` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
  `deleted_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user_role` (`user_id`, `role`, `is_deleted`, `is_read`, `created_at`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 16. Notification Settings (Persistent per-user switches — PDF J2 & J4)
-- ----------------------------------------------------------------------------
CREATE TABLE `notification_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `master_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `js_relevant_jobs` TINYINT(1) NOT NULL DEFAULT 1,
  `js_match_found` TINYINT(1) NOT NULL DEFAULT 1,
  `js_invitations` TINYINT(1) NOT NULL DEFAULT 1,
  `js_meetings` TINYINT(1) NOT NULL DEFAULT 1,
  `js_meeting_reminders` TINYINT(1) NOT NULL DEFAULT 1,
  `js_pending_invitation_reminders` TINYINT(1) NOT NULL DEFAULT 1,
  `emp_new_applicant` TINYINT(1) NOT NULL DEFAULT 1,
  `emp_match_found` TINYINT(1) NOT NULL DEFAULT 1,
  `emp_meetings` TINYINT(1) NOT NULL DEFAULT 1,
  `emp_meeting_reminders` TINYINT(1) NOT NULL DEFAULT 1,
  `emp_pending_applicant_reminders` TINYINT(1) NOT NULL DEFAULT 1,
  `promotional` TINYINT(1) NOT NULL DEFAULT 0,
  `plan_renewal` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_notif_settings_user` (`user_id`),
  CONSTRAINT `fk_notif_settings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 17. Subscriptions (14-day free trial + Monthly / Quarterly / Yearly)
-- ----------------------------------------------------------------------------
CREATE TABLE `subscriptions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `plan` ENUM('trial','monthly','quarterly','yearly') NOT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `currency` VARCHAR(10) NOT NULL DEFAULT 'AUD',
  `status` ENUM('active','expired','replaced') NOT NULL DEFAULT 'active',
  `starts_at` DATETIME NOT NULL,
  `ends_at` DATETIME NOT NULL,
  `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
  `deleted_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sub_user_status` (`user_id`, `status`, `is_deleted`),
  CONSTRAINT `fk_sub_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- REFERENCE DATA
-- ============================================================================

INSERT INTO `industries` (`id`, `name`, `description`) VALUES
(1,  'Consulting & Strategy', 'Management, business, and corporate strategy advisory.'),
(2,  'Design & Architecture', 'Graphic, UX/UI, industrial, interior, and architectural design.'),
(3,  'Education & Training', 'Schools, universities, vocational training, and coaching.'),
(4,  'Engineering', 'Civil, mechanical, electrical, structural, and systems engineering.'),
(5,  'Farming, Animal & Conservation', 'Agriculture, veterinary, wildlife, and environmental care.'),
(6,  'Government & Defence', 'Public administration, civic services, and defence operations.'),
(7,  'Healthcare & Medical', 'Hospitals, clinics, allied health, nursing, and aged care.'),
(8,  'Hospitality & Tourism', 'Hotels, restaurants, events, aviation, and travel services.'),
(9,  'Human Resources & Recruitment', 'Talent acquisition, people operations, and workplace culture.'),
(10, 'Information & Communication Technology', 'Software, cloud, cybersecurity, data, and IT infrastructure.'),
(11, 'Insurance & Superannuation', 'Risk underwriting, claims, superannuation, and wealth cover.'),
(12, 'Legal', 'Law firms, corporate counsel, compliance, and paralegal services.'),
(13, 'Manufacturing, Transport & Logistics', 'Production, warehousing, freight, supply chain, and fleet.'),
(14, 'Marketing & Communications', 'Brand, digital marketing, PR, media, and content strategy.'),
(15, 'Mining, Resources & Energy', 'Minerals, oil, gas, renewables, and site operations.'),
(16, 'Real Estate & Property', 'Commercial and residential sales, leasing, and property management.'),
(17, 'Retail & Consumer Products', 'Stores, merchandising, e-commerce, and FMCG brands.'),
(18, 'Sales', 'Account management, B2B/B2C sales, and business development.');

INSERT INTO `company_preferences` (`id`, `name`) VALUES
(1,  'Dog friendly'),
(2,  'Work from home'),
(3,  'Remote work'),
(4,  'Parental leave'),
(5,  'Upskilling'),
(6,  'Learning & development'),
(7,  'Flexible hours'),
(8,  'Growth opportunities'),
(9,  'Travel'),
(10, 'Staff discounts'),
(11, 'Social events'),
(12, 'Paid parking'),
(13, 'Great culture'),
(14, 'Woman CEO'),
(15, 'Start-up company'),
(16, 'Established company'),
(17, 'Small company'),
(18, 'Large company'),
(19, 'Gym membership');

-- ============================================================================
-- REALISTIC SAMPLE DATA
-- All sample accounts use password: Password123!
-- Hash generated with PHP password_hash('Password123!', PASSWORD_DEFAULT)
-- ============================================================================

INSERT INTO `users` (`id`, `email`, `phone`, `password_hash`, `first_name`, `last_name`, `auth_provider`, `phone_verified`, `active_role`, `trial_ends_at`, `created_at`) VALUES
(1, 'employer@hireswipe.demo',  '0412345001', '$2y$12$2Zk5imXPTEodkyTN6SgBK.fu9oC.3XHetHdseNNiZlvXp5WCOqJX.', 'Sarah',  'Jenkins',  'password', 1, 'employer',   DATE_ADD(NOW(), INTERVAL 14 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 'employer2@hireswipe.demo', '0412345002', '$2y$12$2Zk5imXPTEodkyTN6SgBK.fu9oC.3XHetHdseNNiZlvXp5WCOqJX.', 'Daniel', 'Brooks',   'password', 1, 'employer',   DATE_ADD(NOW(), INTERVAL 12 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY)),
(3, 'seeker@hireswipe.demo',    '0423456001', '$2y$12$2Zk5imXPTEodkyTN6SgBK.fu9oC.3XHetHdseNNiZlvXp5WCOqJX.', 'Liam',   'Patel',    'password', 1, 'job_seeker', DATE_ADD(NOW(), INTERVAL 14 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY)),
(4, 'seeker2@hireswipe.demo',   '0423456002', '$2y$12$2Zk5imXPTEodkyTN6SgBK.fu9oC.3XHetHdseNNiZlvXp5WCOqJX.', 'Maya',   'Chen',     'password', 1, 'job_seeker', DATE_ADD(NOW(), INTERVAL 11 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY)),
(5, 'seeker3@hireswipe.demo',   '0423456003', '$2y$12$2Zk5imXPTEodkyTN6SgBK.fu9oC.3XHetHdseNNiZlvXp5WCOqJX.', 'Noah',   'Williams', 'password', 1, 'job_seeker', DATE_ADD(NOW(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY)),
(6, 'both@hireswipe.demo',      '0434567001', '$2y$12$2Zk5imXPTEodkyTN6SgBK.fu9oC.3XHetHdseNNiZlvXp5WCOqJX.', 'Priya',  'Sharma',   'password', 1, 'employer',   DATE_ADD(NOW(), INTERVAL 13 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
(7, 'newuser@hireswipe.demo',   '0445678001', '$2y$12$2Zk5imXPTEodkyTN6SgBK.fu9oC.3XHetHdseNNiZlvXp5WCOqJX.', 'Alex',   'Rivera',   'password', 0, NULL,         DATE_ADD(NOW(), INTERVAL 14 DAY), NOW());

-- Employer Profiles
INSERT INTO `employer_profiles` (`id`, `user_id`, `company_name`, `contact_phone`, `company_email`, `address`, `latitude`, `longitude`, `industry_id`, `position`, `employment_type`, `salary`, `job_detail`, `logo_path`) VALUES
(1, 1, 'HarbourTech Solutions', '0412345001', 'careers@harbourtech.demo', '200 George St, Sydney NSW 2000, Australia', -33.8614810, 151.2072640, 10, 'Talent Acquisition Lead', 'Full time', 115000.00, 'Modern cloud software consultancy hiring full-stack engineers, QA analysts, and DevOps specialists across Sydney and remote Australia.', NULL),
(2, 2, 'BuildRight Civil Group', '0412345002', 'hr@buildright.demo', '120 Collins St, Melbourne VIC 3000, Australia', -37.8141070, 144.9693540, 4, 'HR Manager', 'Full time', 98000.00, 'Infrastructure and civil construction leader delivering urban transport, bridge upgrades, and sustainable commercial developments.', NULL),
(3, 6, 'BrightPath Marketing', '0434567001', 'hello@brightpath.demo', '150 Adelaide St, Brisbane QLD 4000, Australia', -27.4689680, 153.0251240, 14, 'Creative Director', 'Full time', 88000.00, 'Digital brand agency partnering with high-growth technology and retail companies on performance campaigns and creative storytelling.', NULL);

-- Job Seeker Profiles
INSERT INTO `job_seeker_profiles` (`id`, `user_id`, `full_name`, `age`, `address`, `latitude`, `longitude`, `nationality`, `qualification`, `experience_years`, `expected_salary`, `employment_type`, `work_type`, `about`, `profile_picture_path`, `cv_path`, `cv_original_name`, `cv_size_bytes`) VALUES
(1, 3, 'Liam Patel', 27, 'Parramatta NSW 2150, Australia', -33.8151290, 151.0011190, 'Australian', 'Bachelor of Computer Science', 5, 95000.00, 'Full time', 'Hybrid', 'Full-stack PHP and JavaScript developer passionate about clean architecture, reliable APIs, and responsive user experiences.', NULL, 'cvs/sample_liam_patel_cv.pdf', 'Liam_Patel_CV.pdf', 1142),
(2, 4, 'Maya Chen', 29, 'Southbank VIC 3006, Australia', -37.8225850, 144.9642640, 'Australian', 'Master of Civil Engineering', 6, 108000.00, 'Full time', 'On-site', 'Dedicated civil engineer experienced in structural QA, contractor coordination, and major urban roadworks projects.', NULL, 'cvs/sample_maya_chen_cv.pdf', 'Maya_Chen_CV.pdf', 1145),
(3, 5, 'Noah Williams', 31, 'Dandenong VIC 3175, Australia', -37.9874420, 145.2149510, 'New Zealander', 'Diploma of Logistics', 8, 76000.00, 'Full time', 'On-site', 'Safety-focused warehouse and fleet supervisor with strong inventory systems experience and high-risk forklift licences.', NULL, 'cvs/sample_noah_williams_cv.pdf', 'Noah_Williams_CV.pdf', 1152),
(4, 6, 'Priya Sharma', 28, 'Fortitude Valley QLD 4006, Australia', -27.4566860, 153.0352810, 'Australian', 'Bachelor of Business (Marketing)', 6, 90000.00, 'Half time', 'Remote', 'Growth marketer and brand strategist who also runs a boutique creative studio. Exploring part-time strategic advisory roles.', NULL, 'cvs/sample_priya_sharma_cv.pdf', 'Priya_Sharma_CV.pdf', 1148);

-- Job Seeker Industries
INSERT INTO `job_seeker_industries` (`job_seeker_id`, `industry_id`) VALUES
(1, 10), (1, 4), (1, 2),
(2, 4), (2, 15),
(3, 13), (3, 17),
(4, 14), (4, 18), (4, 1);

-- Job Seeker Company Preferences
INSERT INTO `job_seeker_preferences` (`job_seeker_id`, `preference_id`) VALUES
(1, 2), (1, 6), (1, 7), (1, 8), (1, 13),
(2, 5), (2, 8), (2, 12), (2, 16),
(3, 12), (3, 13), (3, 16),
(4, 3), (4, 7), (4, 14), (4, 15);

-- Tickets (Licences / Certificates — up to 5 each)
INSERT INTO `tickets` (`job_seeker_id`, `title`, `sort_order`) VALUES
(1, 'AWS Cloud Practitioner Certificate', 1),
(1, 'NSW Driver Licence (Class C)', 2),
(2, 'White Card (Construction Induction)', 1),
(2, 'First Aid & CPR Certificate', 2),
(2, 'CPEng Working Toward Accreditation', 3),
(3, 'High Risk Forklift Licence (LF)', 1),
(3, 'White Card (Construction Induction)', 2),
(3, 'Heavy Rigid Driver Licence (HR)', 3),
(4, 'Google Analytics 4 Certification', 1),
(4, 'Meta Blueprint Marketing Certificate', 2);

-- Sample Jobs (12 active jobs + 1 soft-deleted job to demonstrate soft delete)
INSERT INTO `jobs` (`id`, `employer_id`, `title`, `description`, `position`, `employment_type`, `job_type`, `workplace_type`, `experience_required`, `salary`, `address`, `latitude`, `longitude`, `is_deleted`) VALUES
(1,  1, 'PHP Full-Stack Developer',      'Build modern PHP 8 and MySQL web applications with responsive Bootstrap frontends. Collaborate closely with designers and product leads in agile sprints.', 'Senior Developer',    'Full time',  'Full time',  'Hybrid',  3, 105000.00, '200 George St, Sydney NSW 2000',     -33.8614810, 151.2072640, 0),
(2,  1, 'Frontend UI Engineer',          'Craft accessible, mobile-first interfaces using HTML5, CSS3, Bootstrap 5, and vanilla JavaScript. Experience with interactive web apps is a big plus.', 'UI Engineer',         'Full time',  'Contract',   'Remote',  2, 92000.00,  '200 George St, Sydney NSW 2000',     -33.8614810, 151.2072640, 0),
(3,  1, 'QA Automation Tester',          'Own regression testing, API validation, and release checklists for our growing suite of client recruitment platforms.',                                    'QA Analyst',          'Part time',  'Part time',  'Remote',  2, 68000.00,  '200 George St, Sydney NSW 2000',     -33.8614810, 151.2072640, 0),
(4,  1, 'Cloud Support Intern',          'Paid 6-month internship supporting Linux servers, CI/CD pipelines, and client onboarding. Mentored by senior architects.',                               'IT Intern',           'Internship', 'Internship', 'Hybrid',  0, 48000.00,  '200 George St, Sydney NSW 2000',     -33.8614810, 151.2072640, 0),
(5,  2, 'Civil Project Engineer',        'Lead roadworks and drainage packages across metro Melbourne. Coordinate subcontractors, safety documentation, and schedule milestones.',                'Project Engineer',    'Full time',  'Full time',  'On-site', 4, 112000.00, '120 Collins St, Melbourne VIC 3000', -37.8141070, 144.9693540, 0),
(6,  2, 'Site Safety Coordinator',       'Oversee WHS compliance, inductions, and daily toolbox talks for active construction sites across Victoria.',                                             'WHS Coordinator',     'Full time',  'Full time',  'On-site', 3, 94000.00,  'Dandenong VIC 3175',                 -37.9874420, 145.2149510, 0),
(7,  2, 'Warehouse & Fleet Supervisor',  'Manage depot dispatch, forklift operations, stock audits, and team rostering for heavy civil plant and equipment.',                                      'Depot Supervisor',    'Full time',  'Full time',  'On-site', 4, 82000.00,  'Dandenong VIC 3175',                 -37.9874420, 145.2149510, 0),
(8,  2, 'Graduate Structural Engineer',  'Join our structural design studio working on bridges and pedestrian overpasses with senior mentoring.',                                                  'Graduate Engineer',   'Internship', 'Temporary',  'Hybrid',  1, 72000.00,  '120 Collins St, Melbourne VIC 3000', -37.8141070, 144.9693540, 0),
(9,  3, 'Digital Marketing Specialist',  'Plan and optimize paid search, social campaigns, and email funnels for B2B SaaS and consumer clients.',                                                   'Marketing Specialist','Full time',  'Full time',  'Remote',  2, 85000.00,  '150 Adelaide St, Brisbane QLD 4000', -27.4689680, 153.0251240, 0),
(10, 3, 'Content & Copywriter',          'Write compelling web copy, case studies, social calendars, and product launch campaigns across multiple brand voices.',                                 'Copywriter',          'Part time',  'Casual',     'Remote',  1, 62000.00,  '150 Adelaide St, Brisbane QLD 4000', -27.4689680, 153.0251240, 0),
(11, 3, 'Social Media Coordinator',      'Manage Instagram, LinkedIn, and TikTok communities, coordinate creator shoots, and report on monthly engagement.',                                      'Social Coordinator',  'Part time',  'Part time',  'Hybrid',  1, 58000.00,  '150 Adelaide St, Brisbane QLD 4000', -27.4689680, 153.0251240, 0),
(12, 1, 'Database Administrator',        'Optimize MariaDB/MySQL schemas, query indexing, backups, and high-availability migrations for enterprise apps.',                                       'Senior DBA',          'Full time',  'Contract',   'Hybrid',  4, 125000.00, '200 George St, Sydney NSW 2000',     -33.8614810, 151.2072640, 0),
(13, 1, 'Legacy Systems Analyst (Archived)', 'Archived role kept in DB for soft-delete demonstration.',                                                                                          'Analyst',             'Full time',  'Full time',  'On-site', 5, 99000.00,  '200 George St, Sydney NSW 2000',     -33.8614810, 151.2072640, 1);

-- Sample Swipes & Applications
-- Liam (seeker 1) applied to Job 1 (HarbourTech) AND both sides interested => Match & Interview!
INSERT INTO `job_swipes` (`job_seeker_id`, `job_id`, `action`) VALUES
(1, 1, 'accepted'),
(2, 5, 'accepted'),
(3, 7, 'accepted');

INSERT INTO `candidate_swipes` (`employer_id`, `job_seeker_id`, `job_id`, `action`) VALUES
(1, 1, 1, 'accepted'),
(2, 2, 5, 'accepted');

INSERT INTO `applications` (`job_id`, `job_seeker_id`, `employer_id`, `applied`, `seeker_interested`, `employer_interested`, `status`, `is_matched`, `matched_at`) VALUES
(1, 1, 1, 1, 1, 1, 'matched', 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(5, 2, 2, 1, 1, 1, 'matched', 1, DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(7, 3, 2, 1, 1, 0, 'applied', 0, NULL);

-- Sample Invitations (pending, accepted, declined)
INSERT INTO `invitations` (`employer_id`, `job_seeker_id`, `job_id`, `message`, `status`, `responded_at`) VALUES
(1, 3, 12, 'Hi Noah, we liked your operations discipline — open to chatting about infrastructure support?', 'pending', NULL),
(3, 1, 9,  'Hi Liam, your tech background would be awesome for our marketing automation projects.', 'pending', NULL),
(2, 3, 6,  'We would love to interview you for Site Safety Coordinator.', 'accepted', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(3, 2, 10, 'Would you be interested in technical writing?', 'declined', DATE_SUB(NOW(), INTERVAL 1 DAY));

-- Sample Interviews (created from mutual match & accepted invitation)
INSERT INTO `interviews` (`job_id`, `employer_id`, `job_seeker_id`, `source`, `meeting_room`, `meeting_url`, `scheduled_at`, `status`) VALUES
(1, 1, 1, 'match',      'HireSwipe-Job1-LiamPatel-7a9c2e',      'https://meet.jit.si/HireSwipe-Job1-LiamPatel-7a9c2e',      DATE_ADD(NOW(), INTERVAL 2 DAY), 'scheduled'),
(5, 2, 2, 'match',      'HireSwipe-Job5-MayaChen-4b8d1f',       'https://meet.jit.si/HireSwipe-Job5-MayaChen-4b8d1f',       DATE_ADD(NOW(), INTERVAL 3 DAY), 'scheduled'),
(6, 2, 3, 'invitation', 'HireSwipe-Job6-NoahWilliams-9f3e5a',   'https://meet.jit.si/HireSwipe-Job6-NoahWilliams-9f3e5a',   DATE_ADD(NOW(), INTERVAL 1 DAY), 'scheduled');

-- Sample Notifications
INSERT INTO `notifications` (`user_id`, `role`, `title`, `message`, `type`, `related_url`, `is_read`, `created_at`) VALUES
(1, 'employer',   'New Match Found!',       'You and Liam Patel matched for PHP Full-Stack Developer. An interview link is ready.', 'match_found', 'shared/interviews.php', 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 'employer',   'Interview Scheduled',    'Your Jitsi Meet interview with Liam Patel is ready to join.', 'interview_scheduled', 'shared/interviews.php', 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 'job_seeker', 'New Match Found!',       'You matched with HarbourTech Solutions for PHP Full-Stack Developer!', 'match_found', 'shared/interviews.php', 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 'job_seeker', 'New Job Invitation',     'BrightPath Marketing invited you to apply for Digital Marketing Specialist.', 'invitation', 'job-seeker/apply.php?tab=invited', 0, DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(2, 'employer',   'New Applicant',          'Noah Williams applied to Warehouse & Fleet Supervisor.', 'new_applicant', 'employer/search.php?tab=applied', 0, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(2, 'employer',   'Invitation Accepted',    'Noah Williams accepted your invitation for Site Safety Coordinator!', 'interview_scheduled', 'shared/interviews.php', 0, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(4, 'job_seeker', 'Interview Scheduled',    'Your interview with BuildRight Civil Group for Civil Project Engineer is ready.', 'interview_scheduled', 'shared/interviews.php', 0, DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(5, 'job_seeker', 'New Job Invitation',     'HarbourTech Solutions invited you to Database Administrator.', 'invitation', 'job-seeker/apply.php?tab=invited', 0, DATE_SUB(NOW(), INTERVAL 4 HOUR));

-- Notification Settings (all users)
INSERT INTO `notification_settings` (`user_id`) VALUES (1),(2),(3),(4),(5),(6),(7);

-- Subscriptions (14-day free trial for all; Sarah has selected Yearly demo plan)
INSERT INTO `subscriptions` (`user_id`, `plan`, `price`, `currency`, `status`, `starts_at`, `ends_at`) VALUES
(1, 'yearly', 199.00, 'AUD', 'active', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_ADD(NOW(), INTERVAL 363 DAY)),
(2, 'trial',  0.00,   'AUD', 'active', DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_ADD(NOW(), INTERVAL 9 DAY)),
(3, 'trial',  0.00,   'AUD', 'active', DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_ADD(NOW(), INTERVAL 11 DAY)),
(4, 'trial',  0.00,   'AUD', 'active', DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_ADD(NOW(), INTERVAL 10 DAY)),
(5, 'trial',  0.00,   'AUD', 'active', DATE_SUB(NOW(), INTERVAL 6 DAY), DATE_ADD(NOW(), INTERVAL 8 DAY)),
(6, 'trial',  0.00,   'AUD', 'active', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 13 DAY)),
(7, 'trial',  0.00,   'AUD', 'active', NOW(), DATE_ADD(NOW(), INTERVAL 14 DAY));
