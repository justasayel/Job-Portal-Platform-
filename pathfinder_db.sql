

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `pathfinder_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `applicant_profiles`
--

CREATE TABLE `applicant_profiles` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `city` varchar(120) DEFAULT NULL,
  `headline` varchar(255) DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `education` text DEFAULT NULL,
  `experience` text DEFAULT NULL,
  `resume_path` varchar(255) DEFAULT NULL,
  `portfolio_url` varchar(255) DEFAULT NULL,
  `job_alert_keywords` varchar(255) DEFAULT NULL,
  `job_alert_location` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `applicant_profiles`
--

INSERT INTO `applicant_profiles` (`id`, `user_id`, `phone`, `city`, `headline`, `skills`, `education`, `experience`, `resume_path`, `portfolio_url`, `job_alert_keywords`, `job_alert_location`, `created_at`, `updated_at`) VALUES
(1, 2, '0500000000', 'Riyadh', 'Fresh CS Graduate - Cybersecurity', 'SIEM, Network Security, Linux, Python', 'BSc Computer Science - IAU (2025)', '6-month internship at SABIC (Cybersecurity trainee)', NULL, 'https://github.com/ahmed-security', 'Cybersecurity Analyst; SOC; Blue Team', 'Riyadh', '2025-11-25 21:15:30', '2025-11-25 21:15:30');

-- --------------------------------------------------------

--
-- Table structure for table `applications`
--

CREATE TABLE `applications` (
  `id` int(11) NOT NULL,
  `job_id` int(11) NOT NULL,
  `applicant_id` int(11) NOT NULL,
  `status` enum('submitted','shortlisted','interview','rejected','hired') NOT NULL DEFAULT 'submitted',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `applications`
--

INSERT INTO `applications` (`id`, `job_id`, `applicant_id`, `status`, `created_at`) VALUES
(1, 1, 2, 'submitted', '2025-11-23 10:55:34'),
(2, 1, 7, 'submitted', '2025-11-27 13:24:34'),
(3, 3, 8, 'shortlisted', '2025-11-27 13:24:34'),
(4, 4, 9, 'interview', '2025-11-27 13:24:34'),
(5, 5, 10, 'submitted', '2025-11-27 13:24:34');

-- --------------------------------------------------------

--
-- Table structure for table `companies`
--

CREATE TABLE `companies` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `contact_email` varchar(190) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'approved',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `companies`
--

INSERT INTO `companies` (`id`, `user_id`, `name`, `logo`, `website`, `contact_email`, `status`, `created_at`) VALUES
(1, 5, 'STC - Saudi Telecom Company', NULL, 'https://www.stc.com.sa', 'recruitment@stc.com.sa', 'approved', '2025-11-23 10:55:07'),
(2, 5, 'STC - Saudi Telecom Company', NULL, 'https://www.stc.com.sa', 'recruitment@stc.com.sa', 'approved', '2025-11-25 21:15:30'),
(3, 2, 'Saudi Telecom Company (STC)', '/uploads/stc.png', 'https://www.stc.com.sa', 'careers@stc.com.sa', 'approved', '2025-11-27 13:23:47'),
(4, 3, 'Saudi Aramco', '/uploads/aramco.png', 'https://www.aramco.com', 'jobs@aramco.com', 'approved', '2025-11-27 13:23:47'),
(5, 4, 'NEOM', '/uploads/neom.png', 'https://www.neom.com', 'careers@neom.com', 'approved', '2025-11-27 13:23:47'),
(6, 5, 'SABIC', '/uploads/sabic.png', 'https://www.sabic.com', 'jobs@sabic.com', 'approved', '2025-11-27 13:23:47');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` int(11) NOT NULL,
  `company_id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `location` varchar(200) NOT NULL,
  `salary_min` int(11) DEFAULT NULL,
  `salary_max` int(11) DEFAULT NULL,
  `status` enum('open','closed') NOT NULL DEFAULT 'open',
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `views` int(11) DEFAULT 0,
  `applies` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `jobs`
--

INSERT INTO `jobs` (`id`, `company_id`, `category_id`, `title`, `description`, `location`, `salary_min`, `salary_max`, `status`, `is_archived`, `created_at`, `views`, `applies`) VALUES
(1, 1, 1, 'Junior Cybersecurity Analyst', 'Monitor security alerts, support incident response, and help implement STC security policies across network and cloud environments.', 'Riyadh, Saudi Arabia', 9000, 12000, 'open', 0, '2025-11-23 10:55:07', 0, 0),
(3, 1, 1, 'Junior Cybersecurity Analyst', 'Monitor network activity, investigate alerts, assist SOC teams, and enhance overall security posture.', 'Riyadh, Saudi Arabia', 9000, 12000, 'open', 0, '2025-11-27 13:24:25', 0, 0),
(4, 1, 2, 'Backend Software Engineer', 'Develop backend APIs, maintain microservices, improve system performance, and ensure high availability.', 'Riyadh, Saudi Arabia', 13000, 19000, 'open', 0, '2025-11-27 13:24:25', 0, 0),
(5, 2, 3, 'Data Analyst', 'Analyze datasets, build dashboards, perform statistical modeling, and support decision-making teams.', 'Dhahran, Saudi Arabia', 11000, 15000, 'open', 0, '2025-11-27 13:24:25', 0, 0),
(6, 3, 1, 'Cybersecurity Engineer', 'Design security architectures, implement controls, perform penetration testing, and manage risks.', 'NEOM, Saudi Arabia', 16000, 23000, 'open', 0, '2025-11-27 13:24:25', 0, 0),
(7, 4, 2, 'Full Stack Developer', 'Develop web systems, integrate APIs, collaborate with DevOps teams, and deploy scalable applications.', 'Jubail, Saudi Arabia', 14000, 21000, 'open', 0, '2025-11-27 13:24:25', 0, 0),
(8, 5, 4, 'HR Specialist', 'Support HR operations, conduct interviews, manage employee records, and assist in onboarding.', 'Riyadh, Saudi Arabia', 8000, 11000, 'open', 0, '2025-11-27 13:24:25', 0, 0),
(9, 5, 5, 'Financial Analyst', 'Analyze financial performance, build forecasting models, prepare reports, and evaluate business KPIs.', 'Riyadh, Saudi Arabia', 9000, 13000, 'open', 0, '2025-11-27 13:24:25', 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `job_categories`
--

CREATE TABLE `job_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `job_categories`
--

INSERT INTO `job_categories` (`id`, `name`) VALUES
(1, 'Cybersecurity'),
(2, 'Software Development'),
(3, 'Data Analysis'),
(4, 'HR'),
(5, 'Finance');

-- --------------------------------------------------------

--
-- Table structure for table `saved_jobs`
--

CREATE TABLE `saved_jobs` (
  `id` int(11) NOT NULL,
  `job_id` int(11) NOT NULL,
  `applicant_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `saved_jobs`
--

INSERT INTO `saved_jobs` (`id`, `job_id`, `applicant_id`, `created_at`) VALUES
(1, 1, 2, '2025-11-25 21:15:30');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','employer','applicant') NOT NULL DEFAULT 'applicant',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Admin', 'admin@pathfinderksa.com', 'e86f78a8a3caf0b60d8e74e5942aa6d86dc150cd3c03338aef25b7d2d7e3acc7', 'admin', '2025-11-23 10:54:57'),
(2, 'Ahmed Al Saud', 'ahmed.alsaud@applicant.sa', '9e5be6dc140eb5b05f420ae7d7b6413082cc97e6412e614d1a5a8a0658c4f6c8', 'applicant', '2025-11-23 10:55:07'),
(3, 'Reema Al Harbi', 'reema.harbi@applicant.sa', '9e5be6dc140eb5b05f420ae7d7b6413082cc97e6412e614d1a5a8a0658c4f6c8', 'applicant', '2025-11-23 10:55:07'),
(4, 'Fahad Al Qahtani', 'fahad.qahtani@applicant.sa', '9e5be6dc140eb5b05f420ae7d7b6413082cc97e6412e614d1a5a8a0658c4f6c8', 'applicant', '2025-11-23 10:55:07'),
(5, 'STC Hiring Manager', 'careers@stc.com.sa', '4fda6661a2321dd4c4ffae0f628d9f3507d002d79398a6b4d851b52a7badb59b', 'employer', '2025-11-23 10:55:07'),
(7, 'STC HR', 'hr@stc.com.sa', '4717fd64a00e8ab41983e6fe002e590a909bb7a651cf1c199f463585496ff6a6', 'employer', '2025-11-27 13:23:09'),
(8, 'Aramco HR', 'hr@aramco.com', '0be2bbd3f0d2b52fda2edbbbf0e47f699b7e366daa3599a82c54053e99e309da', 'employer', '2025-11-27 13:23:09'),
(9, 'NEOM HR', 'hr@neom.com', 'caafad505c167e4400a6259735f29c7309c0bd94aa95141e88d0d3414cd9daf2', 'employer', '2025-11-27 13:23:09'),
(10, 'SABIC HR', 'hr@sabic.com', 'ef888ea57168960f2d646a4c48f658a2a1e18e3297e5b05f218e1641bc8d0f87', 'employer', '2025-11-27 13:23:09'),
(11, 'Elm HR', 'hr@elm.sa', '85f3c62d3c6afd321ab9b6f358a38ce507f88e6961de8c8da76739ba3156d87d', 'employer', '2025-11-27 13:23:09'),
(12, 'Salem Almutairi', 'salem@applicant.com', '3e7c19576488862816f13b512cacf3e4ba97dd97243ea0bd6a2ad1642d86ba72', 'applicant', '2025-11-27 13:23:36'),
(13, 'Noura Alessa', 'noura@applicant.com', '3e7c19576488862816f13b512cacf3e4ba97dd97243ea0bd6a2ad1642d86ba72', 'applicant', '2025-11-27 13:23:36'),
(14, 'Mansour Alqahtani', 'mansour@applicant.com', '3e7c19576488862816f13b512cacf3e4ba97dd97243ea0bd6a2ad1642d86ba72', 'applicant', '2025-11-27 13:23:36');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `applicant_profiles`
--
ALTER TABLE `applicant_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `job_id` (`job_id`),
  ADD KEY `applicant_id` (`applicant_id`);

--
-- Indexes for table `companies`
--
ALTER TABLE `companies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `company_id` (`company_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `job_categories`
--
ALTER TABLE `job_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `saved_jobs`
--
ALTER TABLE `saved_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_saved` (`job_id`,`applicant_id`),
  ADD KEY `applicant_id` (`applicant_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `applicant_profiles`
--
ALTER TABLE `applicant_profiles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `applications`
--
ALTER TABLE `applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `companies`
--
ALTER TABLE `companies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `job_categories`
--
ALTER TABLE `job_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `saved_jobs`
--
ALTER TABLE `saved_jobs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `applicant_profiles`
--
ALTER TABLE `applicant_profiles`
  ADD CONSTRAINT `applicant_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `applications`
--
ALTER TABLE `applications`
  ADD CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`applicant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `companies`
--
ALTER TABLE `companies`
  ADD CONSTRAINT `companies_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `jobs`
--
ALTER TABLE `jobs`
  ADD CONSTRAINT `jobs_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `jobs_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `job_categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `saved_jobs`
--
ALTER TABLE `saved_jobs`
  ADD CONSTRAINT `saved_jobs_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `saved_jobs_ibfk_2` FOREIGN KEY (`applicant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
