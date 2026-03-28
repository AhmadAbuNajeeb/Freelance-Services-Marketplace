-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 30, 2026 at 04:46 PM
-- Server version: 8.0.33
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `freelance_marketplace`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int NOT NULL,
  `category_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Programming` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Design` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Writing` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Marketing` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `Programming`, `Design`, `Writing`, `Marketing`) VALUES
(1, 'Web Development', 'Frontend Development', 'UI/UX Design', 'Technical Documentation', 'SEO'),
(2, 'Graphic Design', 'HTML Email Templates', 'Logo Design', 'Brand Copywriting', 'Social Media Marketing'),
(3, 'Writing & Translation', 'Python Scripting', 'Infographic Design', 'Content Writing', 'Email Marketing'),
(4, 'Digital Marketing', 'Marketing Automation Scripts', 'Ad Creative Design', 'Ad Copywriting', 'Performance Marketing'),
(5, 'Video & Animation', 'Interactive Video Coding', 'Motion Graphics', 'Video Script Writing', 'Video Promotion');

-- --------------------------------------------------------

--
-- Table structure for table `file_attachments`
--

CREATE TABLE `file_attachments` (
  `file_id` int NOT NULL,
  `order_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_filename` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_size` int NOT NULL,
  `mime_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_type` enum('requirement','deliverable','revision') COLLATE utf8mb4_unicode_ci NOT NULL,
  `upload_timestamp` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `file_attachments`
--

INSERT INTO `file_attachments` (`file_id`, `order_id`, `file_path`, `original_filename`, `file_size`, `mime_type`, `file_type`, `upload_timestamp`) VALUES
(1, 'O001', 'uploads/requirements/store_specs.pdf', 'store_specs.pdf', 245000, NULL, 'requirement', '2025-12-31 16:03:31'),
(2, 'O002', 'uploads/requirements/logo_brief.docx', 'logo_brief.docx', 120000, NULL, 'requirement', '2025-12-31 16:03:31'),
(3, 'O002', 'uploads/deliverables/logo_final.png', 'logo_final.png', 340000, NULL, 'deliverable', '2025-12-31 16:03:31'),
(4, 'O002', 'uploads/revisions/logo_revision.png', 'logo_revision.png', 360000, NULL, 'revision', '2025-12-31 16:03:31');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `client_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `freelancer_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `service_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `service_title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `delivery_time` int NOT NULL,
  `revisions_included` int NOT NULL,
  `requirements` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `special_instructions` text COLLATE utf8mb4_unicode_ci,
  `deliverable_notes` text COLLATE utf8mb4_unicode_ci,
  `status` enum('Pending','In Progress','Delivered','Completed','Revision Requested','Cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `payment_method` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `expected_delivery` date NOT NULL,
  `actual_delivery_date` datetime DEFAULT NULL,
  `preferred_deadline` date DEFAULT NULL,
  `completion_date` timestamp NULL DEFAULT NULL,
  `cancelled_date` timestamp NULL DEFAULT NULL,
  `cancellation_reason` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `client_id`, `freelancer_id`, `service_id`, `service_title`, `price`, `delivery_time`, `revisions_included`, `requirements`, `special_instructions`, `deliverable_notes`, `status`, `payment_method`, `order_date`, `expected_delivery`, `actual_delivery_date`, `preferred_deadline`, `completion_date`, `cancelled_date`, `cancellation_reason`) VALUES
('O001', 'U001', 'U003', 'S001', 'Full Stack Website Development', 800.00, 14, 3, 'Need a website for an online store.', NULL, NULL, 'In Progress', 'Credit Card', '2025-12-31 16:03:31', '2026-01-14', NULL, NULL, NULL, NULL, NULL),
('O002', 'U002', 'U004', 'S002', 'Professional Logo Design', 150.00, 5, 2, 'Logo for a startup tech company.', NULL, NULL, 'Delivered', 'PayPal', '2025-12-31 16:03:31', '2026-01-05', NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `revision_requests`
--

CREATE TABLE `revision_requests` (
  `revision_id` int NOT NULL,
  `order_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `revision_notes` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `revision_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `request_status` enum('Pending','Accepted','Rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `request_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `response_date` timestamp NULL DEFAULT NULL,
  `freelancer_response` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `revision_requests`
--

INSERT INTO `revision_requests` (`revision_id`, `order_id`, `revision_notes`, `revision_file`, `request_status`, `request_date`, `response_date`, `freelancer_response`) VALUES
(1, 'O002', 'Please adjust the color scheme and font.', NULL, 'Pending', '2025-12-31 16:03:31', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `service_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `freelancer_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subcategory` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `delivery_time` int NOT NULL,
  `revisions_included` int NOT NULL,
  `image_1` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image_2` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_3` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `featured_status` enum('Yes','No') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'No',
  `created_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`service_id`, `freelancer_id`, `title`, `category`, `subcategory`, `description`, `price`, `delivery_time`, `revisions_included`, `image_1`, `image_2`, `image_3`, `status`, `featured_status`, `created_date`) VALUES
('S001', 'U003', 'Full Stack Website Development', 'Web Development', 'Frontend & Backend', 'I will build a responsive full-stack web application.', 800.00, 14, 3, 'uploads/services/web1.jpg', 'uploads/services/web2.jpg', NULL, 'Active', 'Yes', '2025-12-31 16:03:31'),
('S002', 'U004', 'Professional Logo Design', 'Graphic Design', 'Logo Design', 'Creative and modern logo design for your business.', 150.00, 5, 2, 'uploads/services/logo1.jpg', NULL, NULL, 'Active', 'No', '2025-12-31 16:03:31'),
('S003', 'U003', 'SEO Optimization Service', 'Digital Marketing', 'SEO', 'Improve your website ranking on search engines.', 300.00, 7, 2, 'uploads/services/seo1.jpg', NULL, NULL, 'Active', 'No', '2025-12-31 16:03:31'),
('S004', 'U005', 'Mobile App UI/UX Design', 'UI/UX Design', 'Mobile Design', 'Modern and user-friendly UI/UX design for mobile applications.', 400.00, 10, 3, 'uploads/services/ui1.jpg', 'uploads/services/ui2.jpg', NULL, 'Active', 'No', '2026-01-16 16:58:48'),
('S005', 'U006', 'WordPress Website Setup', 'Web Development', 'WordPress', 'Complete WordPress installation, theme setup, and customization.', 250.00, 7, 2, 'uploads/services/wp1.jpg', NULL, NULL, 'Active', 'No', '2026-01-16 16:58:48'),
('S006', 'U007', 'Social Media Content Creation', 'Digital Marketing', 'Social Media', 'Engaging posts and captions for Instagram and Facebook.', 180.00, 5, 2, 'uploads/services/social1.jpg', 'uploads/services/social2.jpg', NULL, 'Active', 'No', '2026-01-16 16:58:48'),
('S007', 'U008', 'Business Card & Stationery Design', 'Graphic Design', 'Branding', 'Professional business card and stationery design.', 120.00, 4, 2, 'uploads/services/branding1.jpg', NULL, NULL, 'Active', 'Yes', '2026-01-16 16:58:48'),
('S008', 'U004', 'Video Editing for YouTube', 'Video & Animation', 'Video Editing', 'High-quality video editing with transitions and effects.', 350.00, 6, 2, 'uploads/services/video1.jpg', 'uploads/services/video2.jpg', NULL, 'Active', 'No', '2026-01-16 16:58:48'),
('S009', 'U009', 'Content Writing for Blogs', 'Writing & Translation', 'Blog Writing', 'SEO-friendly blog articles tailored to your niche.', 100.00, 3, 1, 'uploads/services/blog1.jpg', NULL, NULL, 'Active', 'No', '2026-01-16 16:58:48'),
('S010', 'U006', 'E-commerce Website Development', 'Web Development', 'E-commerce', 'Fully functional online store with payment integration.', 900.00, 15, 3, 'uploads/services/ecom1.jpg', 'uploads/services/ecom2.jpg', NULL, 'Active', 'No', '2026-01-16 16:58:48');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `first_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `country` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `city` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('Client','Freelancer') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `profile_photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `professional_title` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bio` text COLLATE utf8mb4_unicode_ci,
  `skills` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `years_experience` int DEFAULT NULL,
  `registration_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `first_name`, `last_name`, `email`, `password`, `phone`, `country`, `city`, `role`, `status`, `profile_photo`, `professional_title`, `bio`, `skills`, `years_experience`, `registration_date`) VALUES
('4357111378', 'Ahmad', 'Abu Najeeb', 'ahmad.r@gmail.com', '0', '7657801523', 'Canada', 'nablus', 'Client', 'Active', 'images/default-avatar.png', NULL, NULL, NULL, NULL, '2026-01-17 01:22:47'),
('4869453082', 'ttt', 'rrr', 'ttt@gmail.com', '$2y$10$LW5uPKXNJ6TZLBdXWJlVMOA/RHXyuPjjLCggji0KLO7NIAiP.V7YK', '3232323232', 'United Kingdom', 'Jerusalem', 'Client', 'Active', 'images/default-avatar.svg', NULL, NULL, NULL, NULL, '2026-01-29 14:37:40'),
('9316285778', 'rrr', 'sss', 'rrr@gmail.com', '$2y$10$MKS0H58baqoRlmUV0Li1COIVnaj0qjoej7oNOP9sWPuPQi9KOvCtm', '2212121221', 'Oman', 'ramallah', 'Freelancer', 'Active', 'uploads/profiles/9316285778/profile_photo.jpg', '3d animator', 'ke.ghlkekjjrgl.eghhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhh', 'blender,  python', 2, '2026-01-29 14:40:04'),
('U001', 'Ahmad', 'Saleh', 'ahmad@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0599000001', 'Palestine', 'Ramallah', 'Client', 'Active', 'uploads/profiles/ahmad.jpg', NULL, NULL, NULL, NULL, '2025-12-31 16:03:31'),
('U002', 'Lina', 'Hassan', 'lina@gmail.com', '$2y$10$lc9LRys/98cUCCWsqP5BaedrU3jGRotkDdF.US3htrPv1zEQrxePG', '0599000002', 'Palestine', 'Nablus', 'Client', 'Active', 'images/ceo.jpg', NULL, NULL, NULL, NULL, '2025-12-31 16:03:31'),
('U003', 'Omar', 'Khaled', 'omar@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0599000003', 'Jordan', 'Amman', 'Freelancer', 'Active', 'uploads/profiles/U003/profile_photo.jpg', 'Full Stack Web Developer', 'Experienced developer with expertise in modern web technologies. I deliver high-quality solutions that meet client requirements and exceed expectations.', 'PHP, JavaScript, MySQL, HTML, CSS', 5, '2025-12-31 16:03:31'),
('U004', 'Sara', 'Yousef', 'sara@gmail.com', '$2y$10$0S7xzQsl1c1t/e4PWOtf1enYE3NpqDFWcl87y3zzQAJLr00dMC7Ha', '0599000004', 'Egypt', 'Cairo', 'Freelancer', 'Active', NULL, 'Professional Graphic Designer', 'Creative graphic designer specializing in logos, branding, and visual identity. I bring your vision to life with stunning designs that captivate audiences.', 'Photoshop, Illustrator, Figma, Logo Design', 4, '2025-12-31 16:03:31'),
('U005', 'Yousef', 'Nasser', 'yousef@gmail.com', '$2y$10$zI8ZhTpwRPoMuhNkr74lZuN.Lpk4IyncItKXQu6MBN7Imn3XuU2k.', '0599000005', 'Palestine', 'Hebron', 'Freelancer', 'Active', 'uploads/profiles/yousef.jpg', NULL, NULL, NULL, NULL, '2026-01-16 16:58:21'),
('U006', 'Maya', 'Ali', 'maya@gmail.com', '$2y$10$aFgF1SiQTL6SnEuiwvhP1eeqFRFFvknrZWPz6AOJCiYzkbQWa59ae', '0599000006', 'Jordan', 'Irbid', 'Freelancer', 'Active', NULL, NULL, NULL, NULL, NULL, '2026-01-16 16:58:21'),
('U007', 'Khaled', 'Adel', 'khaled@gmail.com', 'hashed_pass_7', '0599000007', 'Egypt', 'Giza', 'Freelancer', 'Active', 'uploads/profiles/khaled.jpg', NULL, NULL, NULL, NULL, '2026-01-16 16:58:21'),
('U008', 'Rana', 'Salem', 'rana@gmail.com', 'hashed_pass_8', '0599000008', 'Palestine', 'Jenin', 'Freelancer', 'Active', NULL, NULL, NULL, NULL, NULL, '2026-01-16 16:58:21'),
('U009', 'Huda', 'Mahmoud', 'huda@gmail.com', 'hashed_pass_9', '0599000009', 'Jordan', 'Zarqa', 'Freelancer', 'Active', 'uploads/profiles/huda.jpg', NULL, NULL, NULL, NULL, '2026-01-16 16:58:21');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `file_attachments`
--
ALTER TABLE `file_attachments`
  ADD PRIMARY KEY (`file_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `freelancer_id` (`freelancer_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `revision_requests`
--
ALTER TABLE `revision_requests`
  ADD PRIMARY KEY (`revision_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`service_id`),
  ADD KEY `freelancer_id` (`freelancer_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `file_attachments`
--
ALTER TABLE `file_attachments`
  MODIFY `file_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `revision_requests`
--
ALTER TABLE `revision_requests`
  MODIFY `revision_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `file_attachments`
--
ALTER TABLE `file_attachments`
  ADD CONSTRAINT `file_attachments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`freelancer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`) ON DELETE RESTRICT;

--
-- Constraints for table `revision_requests`
--
ALTER TABLE `revision_requests`
  ADD CONSTRAINT `revision_requests_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE;

--
-- Constraints for table `services`
--
ALTER TABLE `services`
  ADD CONSTRAINT `services_ibfk_1` FOREIGN KEY (`freelancer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
